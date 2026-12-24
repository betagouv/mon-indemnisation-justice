<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Tests\Controller;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Controller\InscriptionController;
use MonIndemnisationJustice\Entity\Usager;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @internal
 */
#[CoversClass(InscriptionController::class)]
class InscriptionControllerTest extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    /**
     * ETQ usager, en cliquant sur le lien de mon courriel d'activation, mon courriel est vérifié et la page de
     * connexion m'indique que mon compte est validé.
     */
    public function testActivationAvecUnJetonValide(): void
    {
        $usager = $this->em->getRepository(Usager::class)->findOneBy(['email' => 'raquelrandt@courriel.fr']);
        $usager->genererJetonVerification();
        $jeton = $usager->getJetonVerification();
        $this->em->flush();

        $this->client->request('GET', "/inscription/validation-du-compte/{$jeton}");
        $this->assertResponseRedirects('/connexion');

        $this->em->clear();
        $usager = $this->em->getRepository(Usager::class)->findOneBy(['email' => 'raquelrandt@courriel.fr']);
        $this->assertTrue($usager->estVerifieCourriel());
        $this->assertNull($usager->getJetonVerification());

        $this->client->followRedirect();
        $this->assertSelectorTextContains('.fr-alert--success', 'Votre compte est validé');
    }

    /**
     * ETQ usager, un lien d'activation inconnu ne valide rien et n'affiche aucun message de succès.
     */
    public function testActivationAvecUnJetonInconnu(): void
    {
        $this->client->request('GET', '/inscription/validation-du-compte/jetonInconnu');
        $this->assertResponseRedirects('/connexion');

        $this->client->followRedirect();
        $this->assertSelectorNotExists('.fr-alert--success');
    }
}
