<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Tests\Api\Public\Dysfonctionnement;

use MonIndemnisationJustice\Tests\Controller\PrejudiceControllerTestCase;
use MonIndemnisationJustice\Api\Public\Dysfonctionnement\SauvegarderTestEligibiliteDysfonctionnementEndpoint;
use MonIndemnisationJustice\Entity\DossierType;
use MonIndemnisationJustice\Entity\PreuvesDiligenceType;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Dans une classe de test dédiée (et non dans SauvegarderTestEligibiliteDysfonctionnementEndpointTest,
 * dont les autres tests se connectent par défaut) pour avoir un client réellement anonyme dès le départ.
 */
#[CoversClass(SauvegarderTestEligibiliteDysfonctionnementEndpoint::class)]
class SauvegarderTestEligibiliteDysfonctionnementEndpointAnonymeTest extends PrejudiceControllerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les routes `/dysfonctionnement/*` ne sont exposées que si le préjudice correspondant est actif
        $this->activerPrejudices(DossierType::DELAI_DERAISONNABLE, DossierType::LOGEMENT_SOUS_SCELLE);
    }

    public function testRejetteUnAppelAnonyme(): void
    {
        $this->client->request(
            'PUT',
            '/api/public/dysfonctionnement/test-eligibilite',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'procedureTerminee' => true,
                'dateDecision' => '2023-06-15',
                'aUneActionContentieuse' => false,
                'typesDecision' => ['jugement_premiere_instance'],
                'piecesProcedure' => ['acte_introductif', 'ecritures'],
                'preuvesDiligences' => PreuvesDiligenceType::AVEC_JUSTIFICATIFS,
            ]),
        );

        $this->assertFalse($this->client->getResponse()->isSuccessful());
    }
}
