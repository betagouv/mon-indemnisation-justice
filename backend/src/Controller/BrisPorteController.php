<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Controller;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Dto\ActivationCompteBrisPorte;
use MonIndemnisationJustice\Entity\DeclarationFDOBrisPorte;
use MonIndemnisationJustice\Entity\TestEligibiliteBrisPorte;
use MonIndemnisationJustice\Entity\Usager;
use MonIndemnisationJustice\Forms\ActivationCompteBrisPorteType;
use MonIndemnisationJustice\Security\Oidc\OidcClient;
use MonIndemnisationJustice\Service\ConstructeurUsagerDepuisDeclaration;
use MonIndemnisationJustice\Service\Mailer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class PreInscription
{
    public function __construct(
        public ?TestEligibiliteBrisPorte $testEligibilite = null,
        public ?DeclarationFDOBrisPorte $declarationErreurOperationnelle = null,
        public ?Usager $requerant = null,
    ) {
    }
}

#[Route('/bris-de-porte')]
class BrisPorteController extends AbstractController
{
    public const CLEF_SESSION_TEST_ELIGIBILITE = 'testEligibilite';
    public const CLEF_SESSION_PREINSCRIPTION = 'preinscription';
    public const CLEF_SESSION_INVITATION_FRANCE_CONNECT = 'invitation_france_connect';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $userPasswordHasher,
        private readonly Mailer $mailer,
        #[Autowire(service: 'oidc_client_france_connect')]
        protected readonly OidcClient $oidcClientFranceConnect,
        private readonly ConstructeurUsagerDepuisDeclaration $constructeurUsagerDepuisDeclaration,
    ) {
    }

    #[Route('', name: 'bris_porte_accueil')]
    public function accueil(): Response
    {
        return $this->render('bris-de-porte.html.twig');
    }

    #[Route('/tester-mon-eligibilite', name: 'bris_porte_tester_eligibilite', methods: ['GET'])]
    public function testerMonEligibilite(Request $request): Response
    {
        return $this->render(
            'brisPorte/tester_mon_eligibilite.html.twig',
        );
    }

    /**
     * Route depuis laquelle atterrissent les requérants qui sont invités à déposer suite à la déclaration d'erreur
     * opérationnelle de la part d'un agent des FDO. Les informations du requérant sont déjà connues (saisies par
     * l'agent) : seul un mot de passe est demandé pour activer son compte, dont l'identifiant est le courriel de la
     * déclaration.
     *
     * Ici, on fait le choix délibéré de ne pas utiliser de `MapEntity` pour l'instance de la déclaration associée à la
     * référénce donnée pour pouvoir, à terme, contrôler le nombre de tentatives effectuées et ainsi appliquer un _rate
     * limit_.
     *
     * Idem avec la `$reference` pour laquelle aucun `requirement` n'est défini sur la route puisqu'on souhaite intégrer
     * toutes les tentatives au quota de l'utilisateur courant.
     */
    #[Route('/invitation/{reference}', name: 'bris_porte_demarrer_depuis_declaration_fdo', methods: ['GET', 'POST'])]
    public function demarrerDepuisDeclarationFDO(
        Request $request,
        string $reference,
        CsrfTokenManagerInterface $csrfTokenManager,
        ValidatorInterface $validator,
    ): Response {
        if (!preg_match('/^[a-f0-9]{32}$/', $reference)) {
            // TODO compter la tentative pour le rate limiter
            return $this->redirectToRoute('bris_porte_accueil');
        }

        $declaration = $this->entityManager->getRepository(DeclarationFDOBrisPorte::class)->findARattacher($reference);
        $courriel = $declaration?->getCoordonneesRequerant()?->getCourriel();

        if (null === $declaration || null === $courriel) {
            // TODO compter la tentative pour le rate limiter
            return $this->redirectToRoute('bris_porte_accueil');
        }

        // TODO s'assurer que l'adresse courriel est valide
        // TODO vérifier qu'un usager et connecté et, si même courriel, on attribue le dossier, sinon page d'accueil espace requérant
        // TODO vérifier qu'un compte usager avec cette adresse courriel existe et, le cas échéant, rediriger vers la mire de connexion

        // Portée en session le temps de l'aller-retour vers FranceConnect : FranceConnectAuthenticator vérifiera que
        // l'identité obtenue correspond à celle de cette déclaration.
        $request->getSession()->set(self::CLEF_SESSION_INVITATION_FRANCE_CONNECT, $reference);

        $formulaire = $this->createForm(ActivationCompteBrisPorteType::class, new ActivationCompteBrisPorte());
        $formulaire->handleRequest($request);
        $erreurs = [];

        if ($formulaire->isSubmitted()) {
            if ($formulaire->isValid()) {
                /** @var ActivationCompteBrisPorte $activation */
                $activation = $formulaire->getData();
                $usager = $this->constructeurUsagerDepuisDeclaration->construire($declaration);

                // La validation du courriel (valide, unique) est portée par l'entité
                $violations = $validator->validate($usager);
                if (count($violations) > 0) {
                    $erreurs['formulaire'] = $violations->get(0)->getMessage();
                } else {
                    $this->activerCompte($request, $usager, $activation->motDePasse);

                    return $this->redirectToRoute('bris_porte_finaliser_la_creation');
                }
            } else {
                foreach ($formulaire->getErrors(true) as $erreur) {
                    // Les erreurs sans champ d'origine (jeton CSRF notamment) portent sur le formulaire entier
                    $erreurs[$erreur->getOrigin()?->getName() ?: 'formulaire'] ??= $erreur->getMessage();
                }
            }
        }

        // Pas de redirection : l'URL de l'invitation reste affichée, et porte elle-même le lien avec la déclaration.
        return $this->render(
            'brisPorte/demarrer_depuis_declaration_fdo.html.twig',
            [
                'identifiant' => $courriel,
                'url_france_connect' => $this->oidcClientFranceConnect->buildAuthorizeUrl($request, 'securite_usager_inscription'),
                'erreur_france_connect' => $request->getSession()->getFlashBag()->get('erreur_identification')[0] ?? null,
                'react' => [
                    'token' => $csrfTokenManager->getToken(ActivationCompteBrisPorteType::class)->getValue(),
                    'identifiant' => $courriel,
                    'erreurs' => (object) $erreurs,
                    'routes' => [
                        'cgu' => $this->generateUrl('public_cgu'),
                    ],
                ],
            ],
            new Response(status: empty($erreurs) ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY),
        );
    }

    /**
     * Enregistre le compte du requérant avec le mot de passe choisi, et lui envoie le courriel d'activation.
     */
    protected function activerCompte(Request $request, Usager $usager, string $motDePasse): void
    {
        $usager->setPassword($this->userPasswordHasher->hashPassword($usager, $motDePasse));
        $usager->genererJetonVerification();

        $this->entityManager->persist($usager);
        $this->entityManager->flush();

        $preinscription = $this->getPreinscription($request);
        $preinscription->requerant = $usager;
        $this->setPreinscription($request, $preinscription);

        $this->mailer
            ->toRequerant($usager)
            ->subject("Activation de votre compte sur l'application Mon Indemnisation Justice")
            ->htmlTemplate('email/inscription_a_finaliser.html.twig', [
                'usager' => $usager,
            ])
            ->send();
    }

    /**
     * La création de compte hors invitation n'est plus proposée : cette page est vouée à disparaître.
     */
    #[Route(path: '/creation-de-compte', name: 'bris_porte_creation_de_compte', methods: ['GET'])]
    public function creationDeCompte(Request $request): Response
    {
        if ($this->getUser() instanceof Usager) {
            return $this->redirectToRoute('requerant_home_index');
        }

        $preinscription = $this->getPreinscription($request);

        if (null !== $preinscription->requerant) {
            return $this->redirectToRoute('bris_porte_finaliser_la_creation');
        }

        if (null === $preinscription->testEligibilite) {
            return $this->redirectToRoute('bris_porte_tester_eligibilite');
        }

        return $this->render('brisPorte/creation_de_compte.html.twig');
    }

    #[Route(path: '/tester-adresse-courriel', name: 'bris_porte_tester_adresse_courriel', methods: ['POST'], format: 'json')]
    public function testerAdresseCourrielJson(Request $request): Response
    {
        $adresse = $request->getPayload()->get('adresse');

        if (!filter_var($adresse, FILTER_VALIDATE_EMAIL)) {
            return new JsonResponse("{$adresse} n'est pas une adresse courriel valide", Response::HTTP_BAD_REQUEST);
        }

        $existant = $this->entityManager->getRepository(Usager::class)->findOneBy(['email' => $adresse]);

        return new JsonResponse(['disponible' => null === $existant], Response::HTTP_OK);
    }

    #[Route(path: '/finaliser-la-creation', name: 'bris_porte_finaliser_la_creation')]
    public function finaliserLaCreation(Request $request): Response
    {
        $preinscription = $this->getPreinscription($request);

        if (null === $preinscription->requerant) {
            if (null === $preinscription->testEligibilite) {
                return $this->redirectToRoute('bris_porte_tester_eligibilite');
            }

            return $this->redirectToRoute('bris_porte_creation_de_compte');
        }

        return $this->render(
            'brisPorte/finaliser_la_creation.html.twig',
            [
                'email' => $preinscription->requerant->getEmail(),
            ]
        );
    }

    protected function getPreinscription(Request $request): PreInscription
    {
        $session = $request->getSession()->get(self::CLEF_SESSION_PREINSCRIPTION, []);

        return new PreInscription(
            testEligibilite: $this->chargerEntite(TestEligibiliteBrisPorte::class, @$session['testEligibilite'] ?? $request->getSession()->get(self::CLEF_SESSION_TEST_ELIGIBILITE)),
            declarationErreurOperationnelle: $this->chargerEntite(DeclarationFDOBrisPorte::class, @$session['declarationErreurOperationnelle']),
            requerant: $this->chargerEntite(Usager::class, @$session['requerant']),
        );
    }

    protected function setPreinscription(Request $request, PreInscription $preinscription): void
    {
        $request->getSession()->set(self::CLEF_SESSION_PREINSCRIPTION, [
            'testEligibilite' => $preinscription->testEligibilite?->id,
            'declarationErreurOperationnelle' => $preinscription->declarationErreurOperationnelle?->getId(),
            'requerant' => $preinscription->requerant?->getId(),
        ]);
    }

    protected function chargerEntite(string $class, mixed $id = null): ?object
    {
        return $id ? $this->entityManager->getRepository($class)->find($id) : null;
    }
}
