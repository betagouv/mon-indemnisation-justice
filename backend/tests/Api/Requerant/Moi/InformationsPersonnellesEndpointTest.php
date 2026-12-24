<?php

namespace MonIndemnisationJustice\Tests\Api\Requerant\Moi;

use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Api\Requerant\Moi\EnregistrerInformationsPersonnellesEndpoint;
use MonIndemnisationJustice\Entity\Civilite;
use MonIndemnisationJustice\Entity\Personne;
use MonIndemnisationJustice\Entity\Usager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @internal
 */
#[CoversClass(EnregistrerInformationsPersonnellesEndpoint::class)]
class InformationsPersonnellesEndpointTest extends WebTestCase
{
    private const string URL = '/api/requerant/informations-personnelles';

    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    private function usagerSansIdentite(): Usager
    {
        $usager = new Usager()
            ->setEmail('nouvel.usager@courriel.fr')
            ->setPersonne(new Personne()->setCourriel('nouvel.usager@courriel.fr'))
            ->setPassword('x');
        $this->em->persist($usager);
        $this->em->flush();

        $this->client->loginUser($usager, 'requerant');

        return $usager;
    }

    private function enregistrer(array $payload): void
    {
        $this->client->request('POST', self::URL, content: json_encode($payload));
    }

    private function payloadValide(array $modifications = []): array
    {
        return array_merge([
            'civilite' => 'MME',
            'nomNaissance' => 'Quella',
            'nomUsage' => 'Randt',
            'prenoms' => 'Raquel Anne Marie',
            'telephone' => '06 21 43 65 87',
            'indicatifTelephone' => '+33',
            'telephoneFixe' => '01 23 45 67 89',
        ], $modifications);
    }

    private function rechargerPersonne(): Personne
    {
        $this->em->clear();

        return $this->em->getRepository(Usager::class)->findOneBy(['email' => 'nouvel.usager@courriel.fr'])->getPersonne();
    }

    public function testEnregistreLesInformationsPersonnelles(): void
    {
        $this->usagerSansIdentite();

        $this->enregistrer($this->payloadValide());
        $this->assertResponseIsSuccessful();

        $personne = $this->rechargerPersonne();
        $this->assertSame(Civilite::MME, $personne->getCivilite());
        $this->assertSame('Quella', $personne->getNomNaissance());
        $this->assertSame('Randt', $personne->getNom());
        $this->assertSame('Raquel', $personne->getPrenom());
        $this->assertSame('Anne', $personne->getPersonnePhysique()->getPrenom2());
        $this->assertSame('Marie', $personne->getPersonnePhysique()->getPrenom3());
        $this->assertSame('06 21 43 65 87', $personne->getTelephone());
        $this->assertSame('+33', $personne->getIndicatifTelephone());
        $this->assertSame('01 23 45 67 89', $personne->getTelephoneFixe());
    }

    /**
     * Sans nom d'usage, le nom reprend le nom de naissance ; les champs facultatifs peuvent rester vides.
     */
    public function testSansNomUsageLeNomEstLeNomDeNaissance(): void
    {
        $this->usagerSansIdentite();

        $this->enregistrer($this->payloadValide([
            'nomUsage' => '',
            'telephone' => null,
            'indicatifTelephone' => null,
            'telephoneFixe' => '',
        ]));
        $this->assertResponseIsSuccessful();

        $personne = $this->rechargerPersonne();
        $this->assertSame('Quella', $personne->getNom());
        $this->assertSame('Quella', $personne->getNomNaissance());
        $this->assertNull($personne->getTelephone());
        $this->assertNull($personne->getTelephoneFixe());
        $this->assertTrue($personne->estIdentifiee());
    }

    public static function payloadsInvalides(): iterable
    {
        yield 'civilité absente' => [['civilite' => null], 'civilite'];
        yield 'civilité inconnue' => [['civilite' => 'X'], 'civilite'];
        yield 'nom de naissance vide' => [['nomNaissance' => ' '], 'nomNaissance'];
        yield 'prénom vide' => [['prenoms' => ''], 'prenoms'];
        yield 'mobile invalide' => [['telephone' => 'abc'], 'telephone'];
        yield 'indicatif invalide' => [['indicatifTelephone' => '33'], 'indicatifTelephone'];
        yield 'fixe invalide' => [['telephoneFixe' => '12'], 'telephoneFixe'];
    }

    #[DataProvider('payloadsInvalides')]
    public function testRejetteUnePayloadInvalide(array $modifications, string $champEnErreur): void
    {
        $this->usagerSansIdentite();

        $this->enregistrer($this->payloadValide($modifications));

        $this->assertResponseStatusCodeSame(400);
        $erreurs = json_decode($this->client->getResponse()->getContent(), true)['erreurs'];
        $this->assertArrayHasKey($champEnErreur, $erreurs);
        $this->assertFalse($this->rechargerPersonne()->estIdentifiee());
    }

    /**
     * Pour un compte FranceConnect, l'identité fournie par FranceConnect n'est pas modifiable.
     */
    public function testIdentiteFranceConnectNonModifiable(): void
    {
        $usager = $this->usagerSansIdentite();
        $usager->setSub('sub-france-connect');
        $usager->getPersonne()->setCivilite(Civilite::M)->setNom('Dupont')->setNomNaissance('Dupont')->setPrenom('Jean');
        $this->em->flush();

        $this->enregistrer($this->payloadValide());
        $this->assertResponseIsSuccessful();

        $personne = $this->rechargerPersonne();
        $this->assertSame('Dupont', $personne->getNom());
        $this->assertSame('Jean', $personne->getPrenom());
        $this->assertSame(Civilite::M, $personne->getCivilite());
        $this->assertSame('+33', $personne->getIndicatifTelephone());
    }

    public function testRefuseUnVisiteur(): void
    {
        $this->enregistrer($this->payloadValide());
        $this->assertResponseRedirects('http://localhost/connexion');
    }
}
