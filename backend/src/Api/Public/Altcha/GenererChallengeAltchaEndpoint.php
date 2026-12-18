<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Api\Public\Altcha;

use MonIndemnisationJustice\Service\Altcha\ProtectionAntiRobotAltcha;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Challenge ALTCHA à résoudre par le widget `<altcha-widget>` des formulaires publics.
 */
#[Route('/api/public/altcha/challenge', name: 'api_public_altcha_challenge', methods: ['GET'], format: 'json')]
class GenererChallengeAltchaEndpoint
{
    public function __construct(
        private readonly ProtectionAntiRobotAltcha $protectionAltcha,
    ) {
    }

    public function __invoke(): JsonResponse
    {
        $reponse = JsonResponse::fromJsonString($this->protectionAltcha->creerChallenge()->toJson());
        // Un challenge ne doit jamais être servi depuis un cache
        $reponse->headers->set('Cache-Control', 'no-store');

        return $reponse;
    }
}
