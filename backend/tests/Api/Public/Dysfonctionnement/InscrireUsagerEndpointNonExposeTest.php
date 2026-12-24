<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Tests\Api\Public\Dysfonctionnement;

use MonIndemnisationJustice\Api\Public\Dysfonctionnement\InscrireUsagerEndpoint;
use MonIndemnisationJustice\Tests\Controller\PrejudiceControllerTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dans une classe dédiée car le registre des fonctionnalités ne peut être remplacé qu'une fois par test.
 */
#[CoversClass(InscrireUsagerEndpoint::class)]
class InscrireUsagerEndpointNonExposeTest extends PrejudiceControllerTestCase
{
    public function testEndpointNonExposeSansLePrejudice(): void
    {
        $this->activerPrejudices('SCELLE');

        $this->client->request(
            'POST',
            '/api/public/dysfonctionnement/inscription',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['profil' => 'particulier']),
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }
}
