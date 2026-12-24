<?php

namespace MonIndemnisationJustice\Tests\Controller\Requerant;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Controller\Requerant\InformationsPersonnellesController;
use MonIndemnisationJustice\Entity\Personne;
use MonIndemnisationJustice\Entity\Usager;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @internal
 */
#[CoversClass(InformationsPersonnellesController::class)]
class InformationsPersonnellesControllerTest extends WebTestCase
{
    private const string URL = '/requerant/informations-personnelles';

    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    /**
     * ETQ usager sans informations personnelles, la page affiche mon compte et ma déconnexion, mais pas la navigation
     * du site public, et transmet mon courriel au formulaire.
     */
    public function testAffichePageAvecEnTeteDeLUsager(): void
    {
        $usager = new Usager()
            ->setEmail('nouvel.usager@courriel.fr')
            ->setPersonne(new Personne()->setCourriel('nouvel.usager@courriel.fr'))
            ->setPassword('x');
        $this->em->persist($usager);
        $this->em->flush();
        $this->client->loginUser($usager, 'requerant');

        $this->client->request('GET', self::URL);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#react-app');
        $this->assertSelectorTextContains('.fr-header__tools-links', 'Mon compte');
        $this->assertSelectorTextContains('.fr-header__tools-links', 'Se déconnecter');
        $this->assertSelectorTextNotContains('.fr-header__tools-links', 'Se connecter');
        $this->assertSelectorNotExists('#fr-header-main-navigation');
        $this->assertStringContainsString('nouvel.usager@courriel.fr', $this->client->getResponse()->getContent());
    }

    public function testRedirigeUnVisiteurVersLaConnexion(): void
    {
        $this->client->request('GET', self::URL);

        $this->assertResponseRedirects('http://localhost/connexion');
    }
}
