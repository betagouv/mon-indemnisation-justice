<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Controller;

use MonIndemnisationJustice\Dto\ActivationCompteBrisPorte;
use MonIndemnisationJustice\Dto\DemandeContactBrisPorte;
use MonIndemnisationJustice\Entity\DeclarationFDOBrisPorte;
use MonIndemnisationJustice\Entity\Usager;
use MonIndemnisationJustice\Forms\ActivationCompteBrisPorteType;
use MonIndemnisationJustice\Forms\DemandeContactBrisPorteType;
use MonIndemnisationJustice\Repository\UsagerRepository;
use MonIndemnisationJustice\Security\Authenticator\FranceConnectAuthenticator;
use MonIndemnisationJustice\Security\Oidc\OidcClient;
use MonIndemnisationJustice\Service\DossierManager;
use MonIndemnisationJustice\Service\Mailer;
use MonIndemnisationJustice\Service\UsagerManager;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

#[Route('/bris-de-porte')]
class BrisPorteController extends AbstractController
{
    /**
     * Marque si un message de contact a déjà été envoyé au cours de la session. Ce marqueur est retiré quand l'usager
     * consulte la page de bris de porte à nouveau.
     */
    public const string SESSION_MESSAGE_CONTACT_ENVOYE = 'bris_porte_message_contact_envoye';

    public function __construct(
        #[Autowire(service: 'oidc_client_france_connect')]
        protected readonly OidcClient $oidcClientFranceConnect,
        protected readonly UsagerRepository $usagerRepository,
    ) {
    }

    #[Route('', name: 'bris_porte_accueil')]
    public function accueil(): Response
    {
        return $this->redirectToRoute('bris_porte_accueil_particulier');
    }

    #[Route('/particulier', name: 'bris_porte_accueil_particulier')]
    public function accueilParticulier(Request $request): Response
    {
        $this->autoriserNouveauMessageContact($request);

        return $this->render('brisPorte/particulier.html.twig');
    }

    #[Route('/entreprise', name: 'bris_porte_accueil_entreprise')]
    public function accueilEntreprise(Request $request): Response
    {
        $this->autoriserNouveauMessageContact($request);

        return $this->render('brisPorte/entreprise.html.twig');
    }

    #[Route('/avocat', name: 'bris_porte_accueil_avocat')]
    public function accueilAvocat(Request $request): Response
    {
        $this->autoriserNouveauMessageContact($request);

        return $this->render('brisPorte/avocat.html.twig');
    }

    #[Route('/nous-contacter', name: 'bris_porte_nous_contacter', methods: ['GET', 'POST'])]
    public function nousContacter(
        Request $request,
        Mailer $mailer,
        #[Autowire(env: 'MIJ_COURRIEL_CONTACT')]
        string $adresseCourrielContact,
    ): Response {
        // Un message a déjà été envoyé durant cette session : seule la confirmation est affichée
        if ($request->getSession()->get(self::SESSION_MESSAGE_CONTACT_ENVOYE, false)) {
            return $this->render('brisPorte/nous_contacter.html.twig', ['message_envoye' => true]);
        }

        $formulaire = $this->createForm(DemandeContactBrisPorteType::class, new DemandeContactBrisPorte());
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            /** @var DemandeContactBrisPorte $demande */
            $demande = $formulaire->getData();

            // Envoi du courriel de mise en relation
            $mailer
                ->to($adresseCourrielContact)
                ->replyTo($demande->courriel, "{$demande->prenom} {$demande->nom}")
                ->subject('Mon Indemnisation Justice : demande de contact pour bris de porte')
                ->htmlTemplate('email/bris_porte_contact_mise_en_relation.html.twig', ['demande' => $demande])
                ->send();

            // / Envoi du courriel de confirmation de reçu
            $mailer
                ->to($demande->courriel, "{$demande->prenom} {$demande->nom}")
                ->subject('Mon Indemnisation Justice : votre message est pris en compte')
                ->htmlTemplate('email/bris_porte_contact_message_recu.html.twig', ['demande' => $demande])
                ->send();

            $request->getSession()->set(self::SESSION_MESSAGE_CONTACT_ENVOYE, true);

            return $this->redirectToRoute('bris_porte_nous_contacter');
        }

        // Un formulaire soumis mais invalide est automatiquement rendu avec le statut 422
        return $this->render('brisPorte/nous_contacter.html.twig', ['form' => $formulaire, 'message_envoye' => false]);
    }

    #[Route('/tester-mon-eligibilite', name: 'bris_porte_tester_eligibilite', methods: ['GET'])]
    public function testerMonEligibilite(Request $request): Response
    {
        return $this->render(
            'brisPorte/tester_mon_eligibilite.html.twig',
        );
    }

    /**
     * Invitation à déposer suite à la déclaration de bris de porte d'un agent des FDO (lien depuis le courriel d'invitation).
     *
     * Elle ne fait qu'aiguiller :
     * * un usager déjà connecté avec la même adresse courriel de la déclaration crée un nouveau dossier ;
     * * sinon, le requérant est invité à se connecter s'il a déjà un compte avec cette adresse, ou à le créer.
     */
    #[Route('/invitation/{reference}', name: 'bris_porte_invitation', methods: ['GET'])]
    public function demarrer(
        string $reference,
        #[MapEntity(mapping: ['reference' => 'reference'])]
        ?DeclarationFDOBrisPorte $declaration,
        DossierManager $dossierManager,
        Security $security,
    ): Response {
        if (!$this->estInvitationOuverte($declaration)) {
            throw $this->refuserInvitation();
        }

        // Si un usager est actuellement connecté
        if ($security->getUser() instanceof Usager) {
            /** @var Usager $usager */
            $usager = $security->getUser();
            // Si l'adresse courriel ne correspond pas, on renvoie vers la page d'accueil des bris de porte
            // TODO afficher un message d'erreur le jour où on met en place la vérification du code postal avec rate limiter
            if (strtolower($usager->getCourriel()) !== strtolower($declaration->getCoordonneesRequerant()->getCourriel())) {
                return $this->redirectToRoute('bris_porte_accueil');
            }
            // On crée le dossier pour l'usager
            $dossierManager->creerDepuisDeclaration($declaration, $usager);

            return $this->redirectToRoute('requerant_react');
        }

        // Le requérant se connecte à son compte s'il en a déjà un, sinon il le crée
        return $this->redirectToRoute(
            $this->aDejaUnCompte($declaration) ? 'bris_porte_invitation_connexion' : 'bris_porte_invitation_inscription',
            ['reference' => $reference]
        );
    }

    /**
     * Création du compte à partir de l'invitation : seul un mot de passe est demandé, l'identifiant étant le courriel
     * de la déclaration. En cas de succès, le dossier est créé et le requérant doit encore activer son compte via le
     * lien reçu par courriel.
     */
    #[Route('/invitation/{reference}/inscription', name: 'bris_porte_invitation_inscription', methods: ['GET', 'POST'])]
    public function inscription(
        Request $request,
        string $reference,
        #[MapEntity(mapping: ['reference' => 'reference'])]
        ?DeclarationFDOBrisPorte $declaration,
        UsagerManager $usagerManager,
        DossierManager $dossierManager,
        CsrfTokenManagerInterface $csrfTokenManager,
    ): Response {
        if (!$this->estInvitationOuverte($declaration)) {
            throw $this->refuserInvitation();
        }

        // Un compte existe déjà avec l'adresse courriel de la déclaration : il n'y a plus qu'à s'y connecter
        if ($this->aDejaUnCompte($declaration)) {
            return $this->redirectToRoute('bris_porte_invitation_connexion', ['reference' => $reference]);
        }

        $formulaire = $this->createForm(ActivationCompteBrisPorteType::class, new ActivationCompteBrisPorte());
        $formulaire->handleRequest($request);
        $erreurs = [];

        if ($formulaire->isSubmitted()) {
            if ($formulaire->isValid()) {
                /** @var ActivationCompteBrisPorte $activation */
                $activation = $formulaire->getData();

                $usager = Usager::creerDepuisDeclaration($declaration);
                $usagerManager->activer($usager, $activation->motDePasse);
                $dossierManager->creerDepuisDeclaration($declaration, $usager);

                return $this->redirectToRoute('bris_porte_invitation_finalisation', ['reference' => $reference]);
            }
            foreach ($formulaire->getErrors(true) as $erreur) {
                // Les erreurs sans champ d'origine (jeton CSRF notamment) portent sur le formulaire entier
                $erreurs[$erreur->getOrigin()?->getName() ?: 'formulaire'] ??= $erreur->getMessage();
            }

        }

        // Indiquer à FranceConnect que le contexte d'origine est l'invitation à déposer suite à une déclaration FDO
        FranceConnectAuthenticator::definirContexteOrigine($request, $declaration);
        $courriel = $declaration->getCoordonneesRequerant()->getCourriel();

        return $this->render(
            'brisPorte/invitation/inscription.html.twig',
            [
                'identifiant' => $courriel,
                'url_france_connect' => $this->oidcClientFranceConnect->buildAuthorizeUrl($request, 'securite_usager_inscription'),
                'erreur_france_connect' => $request->getSession()->getFlashBag()->get('erreur_identification')[0] ?? null,
                'react' => [
                    'identifiant' => $courriel,
                    'token' => $csrfTokenManager->getToken(ActivationCompteBrisPorteType::class)->getValue(),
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
     * Connexion d'un requérant déjà inscrit avec l'adresse courriel associée à la déclaration.
     */
    #[Route('/invitation/{reference}/connexion', name: 'bris_porte_invitation_connexion', methods: ['GET'])]
    public function connexion(
        Request $request,
        string $reference,
        #[MapEntity(mapping: ['reference' => 'reference'])]
        ?DeclarationFDOBrisPorte $declaration,
        CsrfTokenManagerInterface $csrfTokenManager,
        AuthenticationUtils $authenticationUtils,
    ): Response {
        if (!$this->estInvitationOuverte($declaration)) {
            throw $this->refuserInvitation();
        }

        // Aucun compte avec l'adresse courriel de la déclaration : il faut le créer
        if (!$this->aDejaUnCompte($declaration)) {
            return $this->redirectToRoute('bris_porte_invitation_inscription', ['reference' => $reference]);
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

        // Indiquer à FranceConnect que le contexte d'origine est l'invitation à déposer suite à une déclaration FDO
        FranceConnectAuthenticator::definirContexteOrigine($request, $declaration);
        $courriel = $declaration->getCoordonneesRequerant()->getCourriel();

        return $this->render('brisPorte/invitation/connexion.html.twig', [
            'identifiant' => $courriel,
            'url_france_connect' => $this->oidcClientFranceConnect->buildAuthorizeUrl($request, 'securite_usager_inscription'),
            'erreur_france_connect' => $request->getSession()->getFlashBag()->get('erreur_identification')[0] ?? null,
            'react' => [
                'identifiant' => $courriel,
                'token' => $csrfTokenManager->getToken('authenticate')->getValue(),
                'erreurs' => (object) $erreurs,
                'routes' => [
                    'authentification' => $this->generateUrl('securite_connexion_requerant'),
                    'succes' => $this->generateUrl('bris_porte_invitation', ['reference' => $reference]),
                    'echec' => $this->generateUrl('bris_porte_invitation_connexion', ['reference' => $reference]),
                    'motDePasseOublie' => $this->generateUrl('securite_connexion'),
                ],
            ],
        ]);
    }

    /**
     * Message invitant le requérant à activer son compte via le lien reçu par courriel. C'est la seule page de
     * l'invitation qui reste accessible une fois celle-ci utilisée : elle reste affichée (y compris après
     * rafraîchissement) tant que l'usager du dossier créé depuis la déclaration n'a pas activé son compte.
     */
    #[Route('/invitation/{reference}/finalisation', name: 'bris_porte_invitation_finalisation', methods: ['GET'])]
    public function finalisation(
        string $reference,
        #[MapEntity(mapping: ['reference' => 'reference'])]
        ?DeclarationFDOBrisPorte $declaration,
    ): Response {
        if (null === $declaration) {
            throw $this->refuserInvitation();
        }

        $usager = $declaration->getDossier()?->getUsager();

        // Invitation pas encore utilisée : rien à finaliser
        if (null === $usager) {
            return $this->redirectToRoute('bris_porte_invitation', ['reference' => $reference]);
        }

        // Compte déjà activé : il n'y a plus qu'à se connecter
        if ($usager->estVerifieCourriel()) {
            return $this->redirectToRoute('securite_connexion');
        }

        return $this->render('brisPorte/finaliser_la_creation.html.twig', [
            'email' => $usager->getCourriel(),
        ]);
    }

    /**
     * Retire le marqueur d'envoi d'un message de contact : le formulaire « Nous contacter » est de nouveau proposé.
     */
    protected function autoriserNouveauMessageContact(Request $request): void
    {
        $request->getSession()->remove(self::SESSION_MESSAGE_CONTACT_ENVOYE);
    }

    /**
     * Une invitation est ouverte tant que la déclaration est soumise, n'a pas encore été utilisée (rattachée à un
     * dossier) et porte un courriel valide pour le requérant.
     *
     * @phpstan-assert-if-true DeclarationFDOBrisPorte $declaration
     */
    protected function estInvitationOuverte(?DeclarationFDOBrisPorte $declaration): bool
    {
        $courriel = $declaration?->getCoordonneesRequerant()?->getCourriel();

        return null !== $declaration
            && !$declaration->estBrouillon()
            && !$declaration->estAttribuee()
            && null !== $courriel
            && false !== filter_var($courriel, FILTER_VALIDATE_EMAIL);
    }

    /**
     * Un compte usager existe-t-il déjà avec l'adresse courriel de la déclaration ? Détermine, des pages d'inscription et
     * de connexion, celle qui est proposée au requérant.
     */
    protected function aDejaUnCompte(DeclarationFDOBrisPorte $declaration): bool
    {
        return null !== $this->usagerRepository->findOneBy(['email' => $declaration->getCoordonneesRequerant()->getCourriel()]);
    }

    /**
     * Refus d'une invitation inconnue, déjà utilisée ou inexploitable : 404.
     *
     * TODO compter la tentative erronée via un _rate limiter_ (par adresse IP), et refuser d'emblée les clients ayant
     * épuisé leur quota
     */
    protected function refuserInvitation(): NotFoundHttpException
    {
        return $this->createNotFoundException("Cette invitation n'existe pas ou n'est plus valide.");
    }
}
