<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Controller;

use MonIndemnisationJustice\Dto\ActivationCompteBrisPorte;
use MonIndemnisationJustice\Entity\DeclarationFDOBrisPorte;
use MonIndemnisationJustice\Entity\TestEligibiliteBrisPorte;
use MonIndemnisationJustice\Entity\Usager;
use MonIndemnisationJustice\Forms\ActivationCompteBrisPorteType;
use MonIndemnisationJustice\Repository\DeclarationFDOBrisPorteRepository;
use MonIndemnisationJustice\Security\Authenticator\FranceConnectAuthenticator;
use MonIndemnisationJustice\Security\Oidc\OidcClient;
use MonIndemnisationJustice\Service\DossierManager;
use MonIndemnisationJustice\Service\UsagerManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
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
        DeclarationFDOBrisPorteRepository $declarationFDOBrisPorteRepository,
        UsagerManager $usagerManager,
        DossierManager $dossierManager,
        CsrfTokenManagerInterface $csrfTokenManager,
        ValidatorInterface $validator,
        #[Autowire(service: 'oidc_client_france_connect')]
        OidcClient $oidcClientFranceConnect,
        Security $security,
    ): Response {
        if (!preg_match('/^[a-f0-9]{32}$/', $reference)) {
            // TODO compter la tentative pour le rate limiter
            return $this->redirectToRoute('bris_porte_accueil');
        }

        /** @var DeclarationFDOBrisPorte $declaration */
        $declaration = $declarationFDOBrisPorteRepository->findARattacher($reference);
        $courriel = $declaration?->getCoordonneesRequerant()?->getCourriel();

        if (null === $declaration || $declaration->estAttribuee() || null === $courriel || !filter_var($courriel, FILTER_VALIDATE_EMAIL)) {
            // TODO compter la tentative pour le rate limiter
            return $this->redirectToRoute('bris_porte_accueil');
        }

        // Si un usager est actuellement connecté
        if ($security->getUser() instanceof Usager) {
            /** @var Usager $usager */
            $usager = $security->getUser();
            // Si l'adresse courriel ne correspond pas, on renvoie vers la page d'accueil des bris de porte
            // TODO afficher un message d'erreur le jour où on met en place la vérification du code postal avec rate limiter
            if ($usager->getCourriel() !== $courriel) {
                return $this->redirectToRoute('bris_porte_accueil');
            }
            // On crée le dossier pour l'usager
            $dossierManager->creerDepuisDeclaration($declaration, $usager);

            return $this->redirectToRoute('requerant_react');

        }

        // Portée en session le temps de l'aller-retour vers FranceConnect : FranceConnectAuthenticator vérifiera que
        // l'identité obtenue correspond à celle de cette déclaration.
        FranceConnectAuthenticator::definirContexteOrigine($request, FranceConnectAuthenticator::ORIGINE_DECLARATION_FDO_BRIS_PORTE, (string) $declaration->getId());

        $formulaire = $this->createForm(ActivationCompteBrisPorteType::class, new ActivationCompteBrisPorte());
        $formulaire->handleRequest($request);
        $erreurs = [];

        if ($formulaire->isSubmitted()) {
            if ($formulaire->isValid()) {
                /** @var ActivationCompteBrisPorte $activation */
                $activation = $formulaire->getData();

                $usager = Usager::creerDepuisDeclaration($declaration);

                // TODO supprimer cette vérification lorsque les cas seront pris en charge en amont
                // La validation du courriel (valide, unique) est portée par l'entité
                $violations = $validator->validate($usager);
                if (count($violations) > 0) {
                    $erreurs['formulaire'] = $violations->get(0)->getMessage();
                } else {
                    $usagerManager->activer($usager, $activation->motDePasse);


                    // Un message éphémère (ne survit pas au refresh) s'affiche pour expliquer que le compte doit être finalisé en cliquant sur le lien d'activation
                    return $this->render(
                        'brisPorte/finaliser_la_creation.html.twig',
                        [
                            'email' => $usager->getEmail(),
                        ]
                    );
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
                'url_france_connect' => $oidcClientFranceConnect->buildAuthorizeUrl($request, 'securite_usager_inscription'),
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
}
