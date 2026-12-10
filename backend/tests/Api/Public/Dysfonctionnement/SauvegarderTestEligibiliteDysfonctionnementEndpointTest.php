<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Tests\Api\Public\Dysfonctionnement;

use MonIndemnisationJustice\Tests\Controller\PrejudiceControllerTestCase;
use Doctrine\ORM\EntityManagerInterface;
use MonIndemnisationJustice\Api\Public\Dysfonctionnement\SauvegarderTestEligibiliteDysfonctionnementEndpoint;
use MonIndemnisationJustice\Entity\DossierType;
use MonIndemnisationJustice\Entity\PreuvesDiligenceType;
use MonIndemnisationJustice\Entity\TestEligibiliteDysfonctionnement;
use MonIndemnisationJustice\Entity\Usager;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(SauvegarderTestEligibiliteDysfonctionnementEndpoint::class)]
class SauvegarderTestEligibiliteDysfonctionnementEndpointTest extends PrejudiceControllerTestCase
{
    protected EntityManagerInterface $em;

    private const PAYLOAD_ELIGIBLE = [
        'procedureTerminee' => true,
        'dateDecision' => '2023-06-15',
        'aUneActionContentieuse' => false,
        'typesDecision' => ['jugement_premiere_instance'],
        'piecesProcedure' => ['acte_introductif', 'ecritures'],
        'preuvesDiligences' => PreuvesDiligenceType::AVEC_JUSTIFICATIFS,
    ];

    public function setUp(): void
    {
        parent::setUp();

        // Les routes `/dysfonctionnement/*` ne sont exposées que si le préjudice correspondant est actif
        $this->activerPrejudices(DossierType::DELAI_DERAISONNABLE, DossierType::LOGEMENT_SOUS_SCELLE);

        $this->em = self::getContainer()->get(EntityManagerInterface::class);

        // L'accès à cet endpoint requiert désormais un usager connecté (cf. PublicController::react()
        // qui bloque l'accès anonyme au test d'éligibilité) ; on se connecte par défaut pour ne pas
        // dupliquer ce login dans chaque test, sauf celui qui vérifie explicitement le rejet anonyme.
        $usager = $this->em->getRepository(Usager::class)->findOneBy(['email' => 'raquelrandt@courriel.fr']);
        $this->client->loginUser($usager, 'requerant');
    }

    public function testCreerUnNouveauTestSansSession(): void
    {
        $this->put(self::PAYLOAD_ELIGIBLE);

        $this->assertTrue($this->client->getResponse()->isSuccessful());

        $donnees = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $donnees);
        $this->assertTrue($donnees['estEligible']);

        $test = $this->em->getRepository(TestEligibiliteDysfonctionnement::class)->find($donnees['id']);
        $this->assertNotNull($test);
        $this->assertEquals(['jugement_premiere_instance'], $test->typesDecision);
    }

    public function testAccepteMultiplesTypesDecision(): void
    {
        $this->put([
            ...self::PAYLOAD_ELIGIBLE,
            'typesDecision' => ['jugement_premiere_instance', 'arret_cour_appel'],
        ]);

        $this->assertTrue($this->client->getResponse()->isSuccessful());
        $donnees = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($donnees['estEligible']);
    }

    public function testMettreAJourUnTestExistantEnSession(): void
    {
        $testExistant = TestEligibiliteDysfonctionnement::fromArray([
            ...self::PAYLOAD_ELIGIBLE,
            'dateDecision' => new \DateTimeImmutable(self::PAYLOAD_ELIGIBLE['dateDecision']),
        ]);
        $this->em->persist($testExistant);
        $this->em->flush();

        $this->initializeSession([SauvegarderTestEligibiliteDysfonctionnementEndpoint::CLEF_SESSION => $testExistant->id]);

        // initializeSession() crée une toute nouvelle session (distincte de celle que setUp() a pu
        // amorcer via loginUser()) : sans ce second login, la requête qui suit n'est plus authentifiée.
        $usager = $this->em->getRepository(Usager::class)->findOneBy(['email' => 'raquelrandt@courriel.fr']);
        $this->client->loginUser($usager, 'requerant');

        $this->put([
            ...self::PAYLOAD_ELIGIBLE,
            'preuvesDiligences' => PreuvesDiligenceType::PAS_DE_DEMARCHE,
        ]);

        $this->assertTrue($this->client->getResponse()->isSuccessful());

        $donnees = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals($testExistant->id, $donnees['id'], "L'id doit être le même : le test existant est mis à jour");
        $this->assertFalse($donnees['estEligible']);

        $this->em->clear();
        $test = $this->em->getRepository(TestEligibiliteDysfonctionnement::class)->find($testExistant->id);
        $this->assertEquals(PreuvesDiligenceType::PAS_DE_DEMARCHE, $test->preuvesDiligences);
    }

    public function testRetourneNonEligibleSiCritereManquant(): void
    {
        $this->put([
            ...self::PAYLOAD_ELIGIBLE,
            'aUneActionContentieuse' => true,
        ]);

        $this->assertTrue($this->client->getResponse()->isSuccessful());
        $donnees = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($donnees['estEligible']);
    }

    public function testErreurValidationSiPayloadIncomplet(): void
    {
        $this->put([
            'procedureTerminee' => true,
            // dateDecision manquante
            'aUneActionContentieuse' => false,
            'typesDecision' => ['jugement_premiere_instance'],
            'piecesProcedure' => ['acte_introductif'],
            'preuvesDiligences' => PreuvesDiligenceType::SANS_JUSTIFICATIF,
        ]);

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $this->client->getResponse()->getStatusCode());
    }

    public function testErreurValidationSiTableauVideDePieces(): void
    {
        $this->put([
            ...self::PAYLOAD_ELIGIBLE,
            'piecesProcedure' => [],
        ]);

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $this->client->getResponse()->getStatusCode());
    }

    public function testErreurValidationSiAucuneEnTypesDecision(): void
    {
        $this->put([
            ...self::PAYLOAD_ELIGIBLE,
            'typesDecision' => ['aucune'],
        ]);

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $this->client->getResponse()->getStatusCode());
    }

    public function testErreurValidationSiAucuneEnPiecesProcedure(): void
    {
        $this->put([
            ...self::PAYLOAD_ELIGIBLE,
            'piecesProcedure' => ['aucune'],
        ]);

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $this->client->getResponse()->getStatusCode());
    }

    private function put(array $payload): void
    {
        $this->client->request(
            'PUT',
            '/api/public/dysfonctionnement/test-eligibilite',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload),
        );
    }

    private function initializeSession(array $values): void
    {
        $session = $this->client->getContainer()->get('session.factory')->createSession();
        foreach ($values as $key => $value) {
            $session->set($key, $value);
        }
        $session->save();

        $domains = array_unique(array_map(
            fn (Cookie $cookie) => $cookie->getName() === $session->getName() ? $cookie->getDomain() : '',
            $this->client->getCookieJar()->all()
        )) ?: [''];

        foreach ($domains as $domain) {
            $this->client->getCookieJar()->set(new Cookie($session->getName(), $session->getId(), null, null, $domain));
        }
    }
}
