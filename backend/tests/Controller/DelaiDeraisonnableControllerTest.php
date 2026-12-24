<?php

namespace MonIndemnisationJustice\Tests\Controller;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Controller\DelaiDeraisonnableController;
use MonIndemnisationJustice\Entity\DossierType;
use MonIndemnisationJustice\Entity\Usager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(DelaiDeraisonnableController::class)]
class DelaiDeraisonnableControllerTest extends PrejudiceControllerTestCase
{
    private const string URL_TEST = '/delai-deraisonnable/tester-mon-eligibilite';
    private const string URL_CREATION_COMPTE = '/delai-deraisonnable/creation-de-compte';

    /**
     * @return array<string, mixed>
     */
    private function argumentsReact(): array
    {
        return json_decode($this->client->getCrawler()->filter('#react-arguments')->text(), true);
    }

    /**
     * ETQ visiteur non connecté, je peux accéder au test d'éligibilité de délai déraisonnable.
     */
    public function testVisiteurAccedeAuTestDEligibilite(): void
    {
        $this->activerPrejudices(DossierType::DELAI_DERAISONNABLE);

        $this->client->request('GET', self::URL_TEST);

        $this->assertResponseIsSuccessful();
        $this->assertCount(1, $this->client->getCrawler()->filter('#react-app'));
        $this->assertFalse($this->argumentsReact()['connecte']);
    }

    /**
     * ETQ requérant connecté, je peux accéder au test d'éligibilité, et la page indique que mon test peut être enregistré.
     */
    public function testRequerantConnecteAccedeAuTestDEligibilite(): void
    {
        $this->activerPrejudices(DossierType::DELAI_DERAISONNABLE);

        $usager = self::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Usager::class)
            ->findOneBy(['email' => 'raquelrandt@courriel.fr']);
        $this->client->loginUser($usager, 'requerant');

        $this->client->request('GET', self::URL_TEST);

        $this->assertResponseIsSuccessful();
        $this->assertTrue($this->argumentsReact()['connecte']);
    }

    /**
     * ETQ visiteur non connecté, je peux accéder à la page de création de compte, qui reçoit le nécessaire pour
     * s'inscrire.
     */
    public function testVisiteurAccedeALaCreationDeCompte(): void
    {
        $this->activerPrejudices(DossierType::DELAI_DERAISONNABLE);

        $this->client->request('GET', self::URL_CREATION_COMPTE);

        $this->assertResponseIsSuccessful();
        $this->assertCount(1, $this->client->getCrawler()->filter('#react-app'));

        $arguments = $this->argumentsReact();
        $this->assertNotEmpty($arguments['jetonCsrf']);
        $this->assertSame('/api/public/dysfonctionnement/inscription', $arguments['routes']['inscription']);
        $this->assertSame('/connexion', $arguments['routes']['connexion']);
    }

    /**
     * ETQ requérant déjà connecté, je suis redirigé vers mon espace plutôt que de créer un compte.
     */
    public function testRequerantConnecteEstRedirigeDepuisLaCreationDeCompte(): void
    {
        $this->activerPrejudices(DossierType::DELAI_DERAISONNABLE);

        $usager = self::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Usager::class)
            ->findOneBy(['email' => 'raquelrandt@courriel.fr']);
        $this->client->loginUser($usager, 'requerant');

        $this->client->request('GET', self::URL_CREATION_COMPTE);

        $this->assertResponseRedirects('/requerant');
    }

    public function testCreationDeCompteNonExposeeSansLePrejudice(): void
    {
        $this->activerPrejudices('SCELLE');

        $this->client->request('GET', self::URL_CREATION_COMPTE);

        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * Le test n'est pas exposé tant que le préjudice de délai déraisonnable n'est pas activé.
     */
    #[DataProvider('prejudicesInactifs')]
    public function testTestDEligibiliteNonExposeSansLePrejudice(string $prejudicesActifs): void
    {
        $this->activerPrejudices($prejudicesActifs);

        $this->client->request('GET', self::URL_TEST);

        $this->assertResponseStatusCodeSame(404);
    }

    public static function prejudicesInactifs(): array
    {
        return [
            'aucun préjudice' => [''],
            'scellés seuls' => ['SCELLE'],
        ];
    }
}
