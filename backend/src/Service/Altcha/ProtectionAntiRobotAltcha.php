<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Service\Altcha;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\Challenge;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\VerifySolutionOptions;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Protection anti-robots par preuve de travail ALTCHA (https://altcha.org) : génère les challenges résolus par le
 * widget `<altcha-widget>` côté navigateur, puis vérifie la solution soumise avec le formulaire.
 *
 * La vérification de la bibliothèque est sans état : une solution reste valide jusqu'à l'expiration de son challenge.
 * Pour qu'un challenge ne serve qu'une fois, sa signature est conservée dans un pool de cache en base de données
 * (partagé entre les instances) jusqu'à son expiration.
 */
class ProtectionAntiRobotAltcha
{
    /** Durée de validité d'un challenge, en secondes */
    public const int DUREE_VALIDITE = 600;

    private readonly Altcha $altcha;
    private readonly Pbkdf2 $algorithme;

    public function __construct(
        #[Autowire('%kernel.secret%')]
        string $secret,
        #[Autowire(service: 'cache.altcha')]
        private readonly CacheItemPoolInterface $challengesUtilises,
        #[Autowire(env: 'int:ALTCHA_COUT')]
        private readonly int $cout,
        #[Autowire(env: 'int:ALTCHA_COMPTEUR_MAX')]
        private readonly int $compteurMax,
        private readonly LoggerInterface $logger,
    ) {
        // Clé de signature dédiée, dérivée du secret applicatif
        $this->altcha = new Altcha(hmacSignatureSecret: hash_hmac('sha256', 'altcha', $secret));
        $this->algorithme = new Pbkdf2();
    }

    public function creerChallenge(): Challenge
    {
        return $this->altcha->createChallenge(new CreateChallengeOptions(
            algorithm: $this->algorithme,
            cost: $this->cout,
            counter: random_int(intdiv($this->compteurMax, 2), $this->compteurMax),
            expiresAt: time() + self::DUREE_VALIDITE,
        ));
    }

    /**
     * Vérifie la solution (charge utile encodée en base64 par le widget) et la consomme : une même solution soumise
     * une seconde fois est refusée.
     */
    public function verifier(?string $chargeUtile): bool
    {
        if (null === $chargeUtile || '' === $chargeUtile) {
            return false;
        }

        try {
            $payload = Payload::fromBase64($chargeUtile);
            $resultat = $this->altcha->verifySolution(new VerifySolutionOptions(payload: $payload, algorithm: $this->algorithme));
        } catch (\InvalidArgumentException) {
            return false;
        }

        if (!$resultat->verified || null === $payload->challenge->signature) {
            return false;
        }

        // Anti-rejeu : la signature est unique par challenge
        $element = $this->challengesUtilises->getItem(hash('sha256', $payload->challenge->signature));
        if ($element->isHit()) {
            return false;
        }

        $expiration = (int) ceil((float) ($payload->challenge->parameters->expiresAt ?? time() + self::DUREE_VALIDITE));
        if (!$this->challengesUtilises->save($element->set(true)->expiresAt(new \DateTimeImmutable("@{$expiration}")))) {
            // La solution reste acceptée, mais pourra être rejouée jusqu'à son expiration
            $this->logger->error("La signature d'un challenge ALTCHA utilisé n'a pas pu être enregistrée");
        }

        return true;
    }
}
