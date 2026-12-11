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
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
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
    public function __construct(
        protected readonly DeclarationFDOBrisPorteRepository $declarationFDOBrisPorteRepository,
        #[Autowire(service: 'oidc_client_france_connect')]
        protected readonly OidcClient $oidcClientFranceConnect,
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
     * opérationnelle de la part d'un agent des FDO (lien du courriel d'invitation).
     *
     * Elle ne fait qu'aiguiller :
     * * un usager déjà connecté avec le courriel de la déclaration se voit créer le dossier ;
     * * une invitation déjà utilisée dont le compte reste à activer renvoie vers la finalisation ;
     * * sinon, le requérant est invité à créer son compte (ou à se connecter, depuis la page d'inscription).
     *
     * Ici, on fait le choix délibéré de ne pas utiliser de `MapEntity` pour l'instance de la déclaration associée à la
     * référénce donnée pour pouvoir, à terme, contrôler le nombre de tentatives effectuées et ainsi appliquer un _rate
     * limit_.
     *
     * Idem avec la `$reference` pour laquelle aucun `requirement` n'est défini sur la route puisqu'on souhaite intégrer
     * toutes les tentatives au quota de l'utilisateur courant.
     */
    #[Route('/invitation/{reference}', name: 'bris_porte_demarrer_depuis_declaration_fdo', methods: ['GET'])]
    public function demarrerDepuisDeclarationFDO(string $reference, DossierManager $dossierManager, Security $security): Response
    {
        $declaration = $this->chargerDeclarationARattacher($reference);

        if (null === $declaration) {
            // Invitation déjà utilisée, mais dont le compte reste à activer
            if (null !== $this->chargerUsagerAActiver($reference)) {
                return $this->redirectToRoute('bris_porte_invitation_finalisation', ['reference' => $reference]);
            }

            // TODO compter la tentative pour le rate limiter
            return $this->redirectToRoute('bris_porte_accueil');
        }

        // Si un usager est actuellement connecté
        if (($usager = $security->getUser()) instanceof Usager) {
            // Si l'adresse courriel ne correspond pas, on renvoie vers la page d'accueil des bris de porte
            // TODO afficher un message d'erreur le jour où on met en place la vérification du code postal avec rate limiter
            if (strtolower($usager->getCourriel()) !== strtolower($declaration->getCoordonneesRequerant()->getCourriel())) {
                return $this->redirectToRoute('bris_porte_accueil');
            }
            // On crée le dossier pour l'usager
            $dossierManager->creerDepuisDeclaration($declaration, $usager);

            return $this->redirectToRoute('requerant_react');
        }

        return $this->redirectToRoute('bris_porte_invitation_inscription', ['reference' => $reference]);
    }

    /**
     * Création du compte à partir de l'invitation : seul un mot de passe est demandé, l'identifiant étant le courriel
     * de la déclaration. En cas de succès, le dossier est créé et le requérant doit encore activer son compte via le
     * lien reçu par courriel.
     */
    #[Route('/invitation/{reference}/inscription', name: 'bris_porte_invitation_inscription', methods: ['GET', 'POST'])]
    public function inscriptionDepuisDeclarationFDO(
        Request $request,
        string $reference,
        UsagerManager $usagerManager,
        DossierManager $dossierManager,
        CsrfTokenManagerInterface $csrfTokenManager,
        ValidatorInterface $validator,
    ): Response {
        if (null === ($declaration = $this->chargerDeclarationARattacher($reference))) {
            return $this->redirectToRoute('bris_porte_demarrer_depuis_declaration_fdo', ['reference' => $reference]);
        }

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
                    $dossierManager->creerDepuisDeclaration($declaration, $usager);

                    return $this->redirectToRoute('bris_porte_invitation_finalisation', ['reference' => $reference]);
                }
            } else {
                foreach ($formulaire->getErrors(true) as $erreur) {
                    // Les erreurs sans champ d'origine (jeton CSRF notamment) portent sur le formulaire entier
                    $erreurs[$erreur->getOrigin()?->getName() ?: 'formulaire'] ??= $erreur->getMessage();
                }
            }
        }

        return $this->afficherInvitation($request, $declaration, 'inscription', [
            'token' => $csrfTokenManager->getToken(ActivationCompteBrisPorteType::class)->getValue(),
            'erreurs' => (object) $erreurs,
        ], empty($erreurs) ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * Connexion d'un requérant ayant déjà un compte associé au courriel de la déclaration.
     *
     * Le formulaire est soumis à l'authentificateur `form_login` du pare-feu requérant (throttling, vérification du
     * compte...) : en cas de succès, il redirige vers l'invitation, qui crée alors le dossier pour l'usager connecté ;
     * en cas d'échec, il revient sur cette page.
     */
    #[Route('/invitation/{reference}/connexion', name: 'bris_porte_invitation_connexion', methods: ['GET'])]
    public function connexionDepuisDeclarationFDO(
        Request $request,
        string $reference,
        CsrfTokenManagerInterface $csrfTokenManager,
        AuthenticationUtils $authenticationUtils,
    ): Response {
        if (null === ($declaration = $this->chargerDeclarationARattacher($reference))) {
            return $this->redirectToRoute('bris_porte_demarrer_depuis_declaration_fdo', ['reference' => $reference]);
        }

        $erreurConnexion = $authenticationUtils->getLastAuthenticationError();
        $erreurs = [];

        if ($erreurConnexion instanceof TooManyLoginAttemptsAuthenticationException) {
            $erreurs['formulaire'] = 'Trop de tentatives de connexion, veuillez attendre quelques minutes avant de ré-essayer';
        } elseif ($erreurConnexion instanceof BadCredentialsException) {
            $erreurs['formulaire'] = 'Identifiants invalides';
        } elseif (null !== $erreurConnexion) {
            $erreurs['formulaire'] = $erreurConnexion->getMessage();
        }

        return $this->afficherInvitation($request, $declaration, 'connexion', [
            'token' => $csrfTokenManager->getToken('authenticate')->getValue(),
            'erreurs' => (object) $erreurs,
            'routes' => [
                'connexion' => $this->generateUrl('securite_connexion_requerant'),
                'succes' => $this->generateUrl('bris_porte_demarrer_depuis_declaration_fdo', ['reference' => $reference]),
                'echec' => $this->generateUrl('bris_porte_invitation_connexion', ['reference' => $reference]),
                'motDePasseOublie' => $this->generateUrl('securite_connexion'),
            ],
        ]);
    }

    /**
     * Message invitant le requérant à activer son compte via le lien reçu par courriel. Il reste affiché (y compris
     * après rafraîchissement) tant que l'usager du dossier créé depuis la déclaration n'a pas activé son compte.
     */
    #[Route('/invitation/{reference}/finalisation', name: 'bris_porte_invitation_finalisation', methods: ['GET'])]
    public function finalisationDepuisDeclarationFDO(string $reference): Response
    {
        if (null === ($usager = $this->chargerUsagerAActiver($reference))) {
            return $this->redirectToRoute('bris_porte_demarrer_depuis_declaration_fdo', ['reference' => $reference]);
        }

        return $this->render('brisPorte/finaliser_la_creation.html.twig', [
            'email' => $usager->getCourriel(),
        ]);
    }

    /**
     * Page d'invitation (inscription ou connexion) : le stepper et FranceConnect sont portés par le template, le
     * formulaire par l'application React.
     */
    protected function afficherInvitation(Request $request, DeclarationFDOBrisPorte $declaration, string $formulaire, array $react, int $statut = Response::HTTP_OK): Response
    {
        $reference = $declaration->getReference();
        $courriel = $declaration->getCoordonneesRequerant()->getCourriel();

        // Portée en session le temps de l'aller-retour vers FranceConnect : FranceConnectAuthenticator vérifiera que
        // l'identité obtenue correspond à celle de cette déclaration.
        FranceConnectAuthenticator::definirContexteOrigine($request, FranceConnectAuthenticator::ORIGINE_DECLARATION_FDO_BRIS_PORTE, (string) $declaration->getId());

        return $this->render(
            'brisPorte/demarrer_depuis_declaration_fdo.html.twig',
            [
                'formulaire' => $formulaire,
                'identifiant' => $courriel,
                'url_france_connect' => $this->oidcClientFranceConnect->buildAuthorizeUrl($request, 'securite_usager_inscription'),
                'erreur_france_connect' => $request->getSession()->getFlashBag()->get('erreur_identification')[0] ?? null,
                'react' => array_replace_recursive([
                    'formulaire' => $formulaire,
                    'identifiant' => $courriel,
                    'routes' => [
                        'cgu' => $this->generateUrl('public_cgu'),
                        'inscription' => $this->generateUrl('bris_porte_invitation_inscription', ['reference' => $reference]),
                        'connexion' => $this->generateUrl('bris_porte_invitation_connexion', ['reference' => $reference]),
                    ],
                ], $react),
            ],
            new Response(status: $statut),
        );
    }

    /**
     * Déclaration soumise, non encore rattachée à un dossier et dont le courriel du requérant est valide.
     */
    protected function chargerDeclarationARattacher(string $reference): ?DeclarationFDOBrisPorte
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $reference)) {
            return null;
        }

        $declaration = $this->declarationFDOBrisPorteRepository->findARattacher($reference);
        $courriel = $declaration?->getCoordonneesRequerant()?->getCourriel();

        if (null === $declaration || null === $courriel || !filter_var($courriel, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return $declaration;
    }

    /**
     * Usager du dossier créé depuis la déclaration, s'il n'a pas encore activé son compte.
     */
    protected function chargerUsagerAActiver(string $reference): ?Usager
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $reference)) {
            return null;
        }

        $usager = $this->declarationFDOBrisPorteRepository->findOneBy(['reference' => $reference])?->getDossier()?->getUsager();

        return null !== $usager && !$usager->estVerifieCourriel() ? $usager : null;
    }
}
