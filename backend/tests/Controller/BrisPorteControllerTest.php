<?php

namespace MonIndemnisationJustice\Tests\Controller;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\Challenge;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\SolveChallengeOptions;
use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Controller\BrisPorteController;
use MonIndemnisationJustice\DataFixtures\FDOFixture;
use MonIndemnisationJustice\Entity\DeclarationFDOBrisPorte;
use MonIndemnisationJustice\Entity\Usager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Les déclarations utilisées sont celles, à la référence connue d'avance, que `FDOFixture` charge en environnement de
 * test.
 *
 * @internal
 */
#[CoversClass(BrisPorteController::class)]
class BrisPorteControllerTest extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    public function setUp(): void
    {
        $this->client = self::createClient(['debug' => 0]);
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    /**
     * ETQ visiteur invité, le lien d'invitation me redirige vers la création de mon compte.
     */
    public function testDemarrerRedirigeVersInscription(): void
    {
        $reference = FDOFixture::REFERENCE_INVITATION_ACTIVATION_COURRIEL;

        $this->client->request('GET', "/bris-de-porte/invitation/{$reference}");

        $this->assertResponseRedirects("/bris-de-porte/invitation/{$reference}/inscription", 302);
    }

    /**
     * ETQ visiteur invité ayant déjà un compte avec le courriel de la déclaration, le lien d'invitation me redirige vers
     * la connexion.
     */
    public function testDemarrerRedirigeVersConnexion(): void
    {
        $reference = FDOFixture::REFERENCE_INVITATION_CONNEXION;

        $this->client->request('GET', "/bris-de-porte/invitation/{$reference}");

        $this->assertResponseRedirects("/bris-de-porte/invitation/{$reference}/connexion", 302);
    }

    /**
     * ETQ visiteur invité sans compte, la page de connexion me renvoie vers la création de mon compte.
     */
    public function testConnexionSansCompte(): void
    {
        $reference = FDOFixture::REFERENCE_INVITATION_ACTIVATION_COURRIEL;

        $this->client->request('GET', "/bris-de-porte/invitation/{$reference}/connexion");

        $this->assertResponseRedirects("/bris-de-porte/invitation/{$reference}/inscription", 302);
    }

    /**
     * ETQ visiteur, une référence invalide, à l'ancien format (code de 6 caractères) ou au bon format mais inconnue doit
     * aboutir à une 404, quelle que soit la page de l'invitation demandée.
     */
    #[DataProvider('donneesReferencesInvalides')]
    public function testDemarrerKoReferenceInvalide(string $reference, string $page): void
    {
        $this->client->request('GET', "/bris-de-porte/invitation/{$reference}{$page}");

        $this->assertResponseStatusCodeSame(404);
    }

    public static function donneesReferencesInvalides(): \Generator
    {
        foreach (['inconnue' => 'NONNON', 'ancien_format' => 'G286QC', 'inconnue_meme_format' => str_repeat('a', 32)] as $cas => $reference) {
            foreach (['', '/inscription', '/connexion', '/finalisation'] as $page) {
                yield "{$cas}{$page}" => [$reference, $page];
            }
        }
    }

    /**
     * ETQ visiteur invité, la page d'inscription affiche le formulaire d'activation : seul le courriel (l'identifiant,
     * en lecture seule) est affiché ; les autres informations de la déclaration ne le sont pas.
     */
    public function testInscriptionOk(): void
    {
        $declaration = $this->getDeclaration(FDOFixture::REFERENCE_INVITATION_ACTIVATION_COURRIEL);

        $this->client->request('GET', "/bris-de-porte/invitation/{$declaration->getReference()}/inscription");

        $this->assertResponseIsSuccessful();
        $reactArgs = $this->getReactArgs();
        $this->assertSelectorTextContains('h2.fr-h4', 'Activer mon compte');
        $this->assertSelectorExists('script[src*="inscription"]');
        $this->assertNotEmpty($reactArgs['token']);
        $this->assertSame($declaration->getCoordonneesRequerant()->getCourriel(), $reactArgs['identifiant']);
        $this->assertEmpty($reactArgs['erreurs']);
        $this->assertArrayNotHasKey('nom', $reactArgs);
        $this->assertArrayNotHasKey('prenom', $reactArgs);
        $this->assertArrayNotHasKey('telephone', $reactArgs);
    }

    /**
     * ETQ visiteur invité ayant déjà un compte avec le courriel de la déclaration, la page d'inscription me renvoie vers
     * la connexion, y compris à la soumission du formulaire.
     */
    public function testInscriptionCompteExistant(): void
    {
        $reference = FDOFixture::REFERENCE_INVITATION_CONNEXION;

        foreach (['GET', 'POST'] as $methode) {
            $this->client->request($methode, "/bris-de-porte/invitation/{$reference}/inscription");

            $this->assertResponseRedirects("/bris-de-porte/invitation/{$reference}/connexion", 302);
        }
    }

    /**
     * ETQ visiteur invité, activer mon compte crée le compte avec les informations de la déclaration et le mot de passe
     * choisi, ainsi que le dossier, puis me redirige vers la page de finalisation, qui reste accessible tant que mon
     * compte n'est pas activé.
     */
    public function testInscriptionActivationOk(): void
    {
        $reference = FDOFixture::REFERENCE_INVITATION_ACTIVATION_COURRIEL;
        $courriel = $this->getDeclaration($reference)->getCoordonneesRequerant()->getCourriel();

        $this->soumettreActivation($reference, [
            'motDePasse' => 'P4$sword',
            'confirmation' => 'P4$sword',
            'cguOk' => '1',
        ]);

        $this->assertResponseRedirects("/bris-de-porte/invitation/{$reference}/finalisation", 302);

        $this->em->clear();
        $usager = $this->em->getRepository(Usager::class)->findOneBy(['email' => $courriel]);
        $this->assertNotNull($usager);
        $this->assertFalse($usager->estVerifieCourriel());
        $this->assertTrue(self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($usager, 'P4$sword'));
        $this->assertSame($usager->getId(), $this->getDeclaration($reference)->getDossier()?->getUsager()->getId());

        // La page de finalisation survit au rafraîchissement...
        foreach ([1, 2] as $_) {
            $this->client->request('GET', "/bris-de-porte/invitation/{$reference}/finalisation");
            $this->assertResponseIsSuccessful();
            $this->assertSelectorTextContains('b', $courriel);
        }

        // ... alors que les autres pages de l'invitation, désormais utilisée, sont introuvables
        foreach (['', '/inscription', '/connexion'] as $page) {
            $this->client->request('GET', "/bris-de-porte/invitation/{$reference}{$page}");
            $this->assertResponseStatusCodeSame(404);
        }

        // Une fois le compte activé, elle n'est plus accessible
        $this->em->clear();
        $usager = $this->em->getRepository(Usager::class)->findOneBy(['email' => $courriel]);
        $usager->setVerifieCourriel();
        $this->em->flush();

        $this->client->request('GET', "/bris-de-porte/invitation/{$reference}/finalisation");
        $this->assertResponseRedirects('/connexion', 302);
    }

    /**
     * ETQ visiteur invité, la page de finalisation d'une invitation pas encore utilisée me renvoie vers l'invitation.
     */
    public function testFinalisationInvitationNonUtilisee(): void
    {
        $reference = FDOFixture::REFERENCE_INVITATION_ACTIVATION_COURRIEL;

        $this->client->request('GET', "/bris-de-porte/invitation/{$reference}/finalisation");

        $this->assertResponseRedirects("/bris-de-porte/invitation/{$reference}", 302);
    }

    /**
     * ETQ visiteur invité, une saisie invalide doit ré-afficher le formulaire avec l'erreur associée au bon champ, sans
     * créer de compte.
     */
    #[DataProvider('donneesActivationKo')]
    public function testInscriptionActivationKo(array $donnees, string $champEnErreur, bool $jetonValide = true): void
    {
        $reference = FDOFixture::REFERENCE_INVITATION_ACTIVATION_COURRIEL;
        $courriel = $this->getDeclaration($reference)->getCoordonneesRequerant()->getCourriel();

        $this->soumettreActivation($reference, $donnees, $jetonValide);

        $this->assertResponseStatusCodeSame(422);
        $this->assertArrayHasKey($champEnErreur, $this->getReactArgs()['erreurs']);
        $this->em->clear();
        $this->assertNull($this->em->getRepository(Usager::class)->findOneBy(['email' => $courriel]));
    }

    public static function donneesActivationKo(): array
    {
        return [
            'confirmation_differente' => [['motDePasse' => 'P4$sword', 'confirmation' => 'Autre1234$'], 'confirmation'],
            'mot_de_passe_trop_court' => [['motDePasse' => 'P4$s', 'confirmation' => 'P4$s'], 'motDePasse'],
            'mot_de_passe_sans_caractere_special' => [['motDePasse' => 'P4ssword', 'confirmation' => 'P4ssword'], 'motDePasse'],
            'mot_de_passe_vide' => [['motDePasse' => '', 'confirmation' => ''], 'motDePasse'],
            'jeton_csrf_invalide' => [['motDePasse' => 'P4$sword', 'confirmation' => 'P4$sword'], 'formulaire', false],
        ];
    }

    /**
     * ETQ visiteur invité ayant déjà un compte, la page de connexion me propose de me connecter avec le courriel de la
     * déclaration, via l'authentificateur du pare-feu requérant.
     */
    public function testConnexionOk(): void
    {
        $declaration = $this->getDeclaration(FDOFixture::REFERENCE_INVITATION_CONNEXION);
        $reference = $declaration->getReference();

        $this->client->request('GET', "/bris-de-porte/invitation/{$reference}/connexion");

        $this->assertResponseIsSuccessful();
        $reactArgs = $this->getReactArgs();
        $this->assertSelectorTextContains('h2.fr-h4', 'Me connecter à mon compte');
        $this->assertSelectorExists('script[src*="connexion"]');
        $this->assertNotEmpty($reactArgs['token']);
        $this->assertSame($declaration->getCoordonneesRequerant()->getCourriel(), $reactArgs['identifiant']);
        $this->assertSame('/connexion-requerant', $reactArgs['routes']['authentification']);
        $this->assertSame("/bris-de-porte/invitation/{$reference}", $reactArgs['routes']['succes']);
        $this->assertSame("/bris-de-porte/invitation/{$reference}/connexion", $reactArgs['routes']['echec']);
    }

    /**
     * ETQ visiteur invité ayant déjà un compte, me connecter rattache la déclaration à un nouveau dossier et m'amène
     * dans mon espace ; un mauvais mot de passe me ramène sur la page de connexion de l'invitation, avec une erreur.
     */
    public function testConnexionAuthentification(): void
    {
        $reference = FDOFixture::REFERENCE_INVITATION_CONNEXION;
        $courriel = $this->getDeclaration($reference)->getCoordonneesRequerant()->getCourriel();

        $this->soumettreConnexion($reference, 'motDePasseInv4lide');
        $this->assertResponseRedirects("/bris-de-porte/invitation/{$reference}/connexion", 302);
        $this->client->followRedirect();
        $this->assertSame('Identifiants invalides', $this->getReactArgs()['erreurs']['formulaire'] ?? null);
        $this->assertFalse($this->getDeclaration($reference)->estAttribuee());

        $this->soumettreConnexion($reference, 'P4ssword');
        $this->assertResponseRedirects("/bris-de-porte/invitation/{$reference}", 302);
        $this->client->followRedirect();
        $this->assertResponseRedirects('/requerant', 302);

        $this->em->clear();
        $this->assertSame($courriel, $this->getDeclaration($reference)->getDossier()?->getUsager()->getCourriel());
    }

    /**
     * ETQ visiteur, une demande de contact valide est envoyée par courriel à l'équipe, avec mon adresse en réponse.
     */
    public function testNousContacterOk(): void
    {
        $this->soumettreNousContacter(self::donneesNousContacterValides());

        $this->assertResponseRedirects('/bris-de-porte/nous-contacter', 302);
        $this->assertEmailCount(2);
        $miseEnRelation = $this->getMailerMessage(0);
        $this->assertEmailAddressContains($miseEnRelation, 'To', self::getContainer()->getParameter('PRECONTENTIEUX_COURRIEL_EQUIPE'));
        $this->assertEmailAddressContains($miseEnRelation, 'Reply-To', 'camille.martin@courriel.fr');
        $this->assertEmailHtmlBodyContains($miseEnRelation, '12 rue de la Paix, 75002 Paris');
        $this->assertEmailAddressContains($this->getMailerMessage(1), 'To', 'camille.martin@courriel.fr');

        $this->client->followRedirect();
        $this->assertSelectorTextContains('.fr-alert--success', 'Votre message a bien été envoyé');
        $this->assertSelectorNotExists('form[data-validation-dsfr]');
    }

    /**
     * ETQ visiteur ayant déjà envoyé un message, la confirmation reste affichée et aucun nouvel envoi n'est possible.
     */
    public function testNousContacterDejaEnvoye(): void
    {
        $this->soumettreNousContacter(self::donneesNousContacterValides());

        // La confirmation persiste (ce n'est pas un message flash)
        $this->client->request('GET', '/bris-de-porte/nous-contacter');
        $this->client->request('GET', '/bris-de-porte/nous-contacter');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.fr-alert--success', 'Votre message a bien été envoyé');
        $this->assertSelectorNotExists('form[data-validation-dsfr]');

        // Une nouvelle soumission est ignorée
        $this->client->request('POST', '/bris-de-porte/nous-contacter', self::donneesNousContacterValides());
        $this->assertResponseIsSuccessful();
        $this->assertEmailCount(0);
    }

    /**
     * ETQ visiteur ayant déjà envoyé un message, repasser par la page d'accueil de ma catégorie me permet d'en écrire un nouveau.
     */
    #[DataProvider('donneesAccueilsCategories')]
    public function testNousContacterApresAccueil(string $accueil): void
    {
        $this->soumettreNousContacter(self::donneesNousContacterValides());

        $this->client->request('GET', $accueil);
        $this->client->request('GET', '/bris-de-porte/nous-contacter');
        $this->assertSelectorExists('form[data-validation-dsfr]');
        $this->assertSelectorNotExists('.fr-alert--success');
    }

    public static function donneesAccueilsCategories(): array
    {
        return [
            'particulier' => ['/bris-de-porte/particulier'],
            'entreprise' => ['/bris-de-porte/entreprise'],
            'avocat' => ['/bris-de-porte/avocat'],
        ];
    }

    /**
     * ETQ visiteur, une demande de contact invalide ré-affiche le formulaire avec l'erreur DSFR sur le bon champ, sans envoi.
     */
    #[DataProvider('donneesNousContacterKo')]
    public function testNousContacterKo(array $donnees, string $champEnErreur, bool $jetonValide = true): void
    {
        $this->soumettreNousContacter([...self::donneesNousContacterValides(), ...$donnees], $jetonValide);

        $this->assertResponseStatusCodeSame(422);
        $this->assertEmailCount(0);
        if ('formulaire' === $champEnErreur) {
            $this->assertSelectorExists('form .fr-alert--error');
        } elseif ('altcha' === $champEnErreur) {
            $this->assertSelectorExists('.fr-input-group--error altcha-widget');
            $this->assertSelectorTextContains('#altcha-erreur', 'Veuillez confirmer que vous n’êtes pas un robot');
        } else {
            $this->assertSelectorExists(".fr-input-group--error #{$champEnErreur}.fr-input--error");
            $this->assertNotEmpty(trim($this->client->getCrawler()->filter("#{$champEnErreur}-erreur")->text()));
        }
    }

    public static function donneesNousContacterKo(): array
    {
        return [
            'date_vide' => [['dateIntervention' => ''], 'dateIntervention'],
            'date_future' => [['dateIntervention' => new \DateTimeImmutable('+1 week')->format('Y-m-d')], 'dateIntervention'],
            'adresse_vide' => [['adresseIntervention' => ''], 'adresseIntervention'],
            'nom_vide' => [['nom' => ''], 'nom'],
            'prenom_vide' => [['prenom' => ''], 'prenom'],
            'courriel_invalide' => [['courriel' => 'pas-un-courriel'], 'courriel'],
            'telephone_invalide' => [['telephone' => '12345'], 'telephone'],
            'message_trop_court' => [['message' => 'Trop court'], 'message'],
            'jeton_csrf_invalide' => [[], 'formulaire', false],
            'altcha_absent' => [['altcha' => ''], 'altcha'],
            'altcha_invalide' => [['altcha' => base64_encode('{"challenge":{},"solution":{}}')], 'altcha'],
        ];
    }

    /**
     * ETQ robot, une solution ALTCHA déjà utilisée ne permet pas d'envoyer un nouveau message.
     */
    public function testNousContacterKoAltchaRejoue(): void
    {
        $altcha = $this->resoudreAltcha();
        $this->soumettreNousContacter([...self::donneesNousContacterValides(), 'altcha' => $altcha]);
        $this->assertResponseRedirects('/bris-de-porte/nous-contacter', 302);

        // Le marqueur d'envoi est retiré, mais la solution, elle, a été consommée
        $this->client->request('GET', '/bris-de-porte/particulier');
        $this->soumettreNousContacter([...self::donneesNousContacterValides(), 'altcha' => $altcha]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('#altcha-erreur', 'Veuillez confirmer que vous n’êtes pas un robot');
    }

    /**
     * Le challenge ALTCHA est signé et expire.
     */
    public function testChallengeAltcha(): void
    {
        $this->client->request('GET', '/api/public/altcha/challenge');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Cache-Control', 'no-store, private');
        $challenge = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertNotEmpty($challenge['signature']);
        $this->assertSame('PBKDF2/SHA-256', $challenge['parameters']['algorithm']);
        $this->assertGreaterThan(time(), $challenge['parameters']['expiresAt']);
    }

    protected function getDeclaration(string $reference): DeclarationFDOBrisPorte
    {
        $declaration = $this->em->getRepository(DeclarationFDOBrisPorte::class)->findOneBy(['reference' => $reference]);

        $this->assertNotNull($declaration?->getCoordonneesRequerant()?->getCourriel(), "La déclaration {$reference} doit être chargée par FDOFixture");

        return $declaration;
    }

    /**
     * Affiche le formulaire d'inscription (pour obtenir le jeton CSRF), puis le soumet avec les données fournies.
     */
    protected function soumettreActivation(string $reference, array $donnees, bool $jetonValide = true): void
    {
        $url = "/bris-de-porte/invitation/{$reference}/inscription";
        $this->client->request('GET', $url);
        $token = $jetonValide ? $this->getReactArgs()['token'] : 'jeton-invalide';

        $this->client->request('POST', $url, ['_token' => $token, ...$donnees]);
    }

    /**
     * Affiche le formulaire de connexion, puis soumet à l'authentificateur les données qu'il porte.
     */
    protected function soumettreConnexion(string $reference, string $motDePasse): void
    {
        $this->client->request('GET', "/bris-de-porte/invitation/{$reference}/connexion");
        $reactArgs = $this->getReactArgs();

        $this->client->request('POST', $reactArgs['routes']['authentification'], [
            '_csrf_token' => $reactArgs['token'],
            '_username' => $reactArgs['identifiant'],
            '_password' => $motDePasse,
            '_target_path' => $reactArgs['routes']['succes'],
            '_failure_path' => $reactArgs['routes']['echec'],
        ]);
    }

    protected function getReactArgs(): array
    {
        return json_decode(trim($this->client->getCrawler()->filter('#react-arguments')->first()->text()), true);
    }

    protected static function donneesNousContacterValides(): array
    {
        return [
            'dateIntervention' => new \DateTimeImmutable('-3 days')->format('Y-m-d'),
            'adresseIntervention' => '12 rue de la Paix, 75002 Paris',
            'nom' => 'Martin',
            'prenom' => 'Camille',
            'courriel' => 'camille.martin@courriel.fr',
            'telephone' => '06 12 34 56 78',
            'message' => "Ma porte a été enfoncée lors d'une perquisition à la mauvaise adresse.",
        ];
    }

    /**
     * Affiche le formulaire de contact (pour obtenir le jeton CSRF), puis le soumet avec les données fournies.
     */
    protected function soumettreNousContacter(array $donnees, bool $jetonValide = true): void
    {
        $crawler = $this->client->request('GET', '/bris-de-porte/nous-contacter');
        $this->assertSelectorExists('altcha-widget[name="altcha"][challenge="/api/public/altcha/challenge"]');
        $jeton = $jetonValide ? $crawler->filter('input[name="_token"]')->attr('value') : 'jeton-invalide';

        $this->client->request('POST', '/bris-de-porte/nous-contacter', [
            '_token' => $jeton,
            'altcha' => \array_key_exists('altcha', $donnees) ? null : $this->resoudreAltcha(),
            ...$donnees,
        ]);
    }

    /**
     * Résout un challenge ALTCHA (rendu trivial en environnement de test, cf. `phpunit.xml.dist`) comme le ferait le
     * widget, et renvoie la charge utile à soumettre.
     */
    protected function resoudreAltcha(): string
    {
        $this->client->request('GET', '/api/public/altcha/challenge');
        $challenge = Challenge::fromArray(json_decode($this->client->getResponse()->getContent(), true));
        $solution = new Altcha()->solveChallenge(new SolveChallengeOptions(algorithm: new Pbkdf2(), challenge: $challenge));

        return new Payload($challenge, $solution)->toBase64();
    }
}
