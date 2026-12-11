<?php

namespace MonIndemnisationJustice\Tests\Controller;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Controller\BrisPorteController;
use MonIndemnisationJustice\Entity\DeclarationFDOBrisPorte;
use MonIndemnisationJustice\Entity\Usager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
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
     * ETQ visiteur invité, le lien affiche directement le formulaire d'activation de compte, sans redirection. Seul le
     * courriel (l'identifiant, en lecture seule) est affiché ; les autres informations de la déclaration ne le sont
     * pas.
     */
    public function testDemarrerDepuisDeclarationFDOOk(): void
    {
        $declaration = $this->getDeclarationNonAttribueeAvecCourriel();
        $coordonneesRequerant = $declaration->getCoordonneesRequerant();

        $this->client->request('GET', "/bris-de-porte/invitation/{$declaration->getReference()}");

        $this->assertResponseIsSuccessful();
        $reactArgs = $this->getReactArgs();
        $this->assertNotEmpty($reactArgs['token']);
        $this->assertSame($coordonneesRequerant->getCourriel(), $reactArgs['identifiant']);
        $this->assertEmpty($reactArgs['erreurs']);
        $this->assertArrayNotHasKey('inscription', $reactArgs);
        $this->assertArrayNotHasKey('nom', $reactArgs);
        $this->assertArrayNotHasKey('prenom', $reactArgs);
        $this->assertArrayNotHasKey('telephone', $reactArgs);
    }

    public function testDemarrerDepuisDeclarationFDOKoReferenceInconnue(): void
    {
        $this->client->request('GET', '/bris-de-porte/invitation/NONNON');

        $this->assertResponseRedirects('', 302);
    }

    /**
     * ETQ visiteur, un lien d'invitation à l'ancien format (code de 6 caractères) ne doit plus être accepté.
     */
    public function testDemarrerDepuisDeclarationFDOKoAncienFormatDeCode(): void
    {
        $this->client->request('GET', '/bris-de-porte/invitation/G286QC');

        $this->assertResponseRedirects('/bris-de-porte', 302);
    }

    /**
     * ETQ visiteur, un code au bon format mais qui ne correspond à aucune déclaration doit être refusé, y compris à la
     * soumission du formulaire.
     */
    public function testDemarrerDepuisDeclarationFDOKoCodeInconnuDeMemeFormat(): void
    {
        foreach ([Request::METHOD_GET, Request::METHOD_POST] as $method) {
            $this->client->request($method, '/bris-de-porte/invitation/'.str_repeat('a', 32));

            $this->assertResponseRedirects('/bris-de-porte', 302);
        }
    }

    /**
     * ETQ visiteur invité, activer mon compte crée le compte avec les informations de la déclaration (jamais celles du
     * formulaire, puisqu'il n'y en a pas), avec le mot de passe choisi, puis me redirige vers la page de finalisation.
     */
    public function testDemarrerDepuisDeclarationFDOActivationOk(): void
    {
        $declaration = $this->getDeclarationNonAttribueeAvecCourriel();
        $courriel = $declaration->getCoordonneesRequerant()->getCourriel();

        $this->soumettreActivation($declaration, [
            'motDePasse' => 'P4$sword',
            'confirmation' => 'P4$sword',
            'cguOk' => '1',
        ]);

        $this->assertResponseRedirects('/bris-de-porte/finaliser-la-creation', 302);
        $this->em->clear();
        $usager = $this->em->getRepository(Usager::class)->findOneBy(['email' => $courriel]);
        $this->assertNotNull($usager);
        $this->assertTrue(self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($usager, 'P4$sword'));
    }

    /**
     * ETQ visiteur invité, une saisie invalide doit ré-afficher le formulaire avec l'erreur associée au bon champ, sans
     * créer de compte.
     */
    #[DataProvider('donneesActivationKo')]
    public function testDemarrerDepuisDeclarationFDOActivationKo(array $donnees, string $champEnErreur, bool $jetonValide = true): void
    {
        $declaration = $this->getDeclarationNonAttribueeAvecCourriel();
        $courriel = $declaration->getCoordonneesRequerant()->getCourriel();

        $this->soumettreActivation($declaration, $donnees, $jetonValide);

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

    protected function getDeclarationNonAttribueeAvecCourriel(): DeclarationFDOBrisPorte
    {
        // Une déclaration de fixture avec des coordonnées requérant (donc un courriel), pas encore attribuée à un dossier
        $declaration = $this->em->getRepository(DeclarationFDOBrisPorte::class)
            ->createQueryBuilder('d')
            ->andWhere('d.coordonneesRequerant IS NOT NULL')
            ->andWhere('d.brisPorte IS NULL')
            ->andWhere('d.dateSoumission IS NOT NULL')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        $this->assertNotNull($declaration?->getCoordonneesRequerant()?->getCourriel(), 'La déclaration de fixture doit avoir un courriel requérant');

        return $declaration;
    }

    /**
     * Affiche le formulaire d'activation (pour obtenir le jeton CSRF), puis le soumet avec les données fournies.
     */
    protected function soumettreActivation(DeclarationFDOBrisPorte $declaration, array $donnees, bool $jetonValide = true): void
    {
        $url = "/bris-de-porte/invitation/{$declaration->getReference()}";
        $this->client->request('GET', $url);
        $token = $jetonValide ? $this->getReactArgs()['token'] : 'jeton-invalide';

        $this->client->request('POST', $url, ['_token' => $token, ...$donnees]);
    }

    protected function getReactArgs(): array
    {
        return json_decode(trim($this->client->getCrawler()->filter('#react-arguments')->first()->text()), true);
    }
}
