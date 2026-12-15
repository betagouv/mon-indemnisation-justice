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

    /**
     * L'ancien emplacement du test, servi par l'application React publique, redirige vers la nouvelle page.
     */
    #[DataProvider('anciennesUrls')]
    public function testAncienneUrlRedirigeVersLaNouvellePage(string $ancienneUrl): void
    {
        $this->activerPrejudices(DossierType::DELAI_DERAISONNABLE);

        $this->client->request('GET', $ancienneUrl);

        $this->assertResponseRedirects(self::URL_TEST);
    }

    public static function anciennesUrls(): array
    {
        return [
            'accueil du test' => ['/dysfonctionnement/tester-mon-eligibilite/'],
            'sans barre finale' => ['/dysfonctionnement/tester-mon-eligibilite'],
            'une étape' => ['/dysfonctionnement/tester-mon-eligibilite/1-etat-procedure'],
            'le résultat' => ['/dysfonctionnement/tester-mon-eligibilite/resultat'],
        ];
    }
}
