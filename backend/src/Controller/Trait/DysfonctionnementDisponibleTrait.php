<?php

namespace MonIndemnisationJustice\Controller\Trait;

/**
 * Détermine si les routes `/dysfonctionnement/...` sont exposées dans l'environnement courant. Les routes
 * elles-mêmes portent l'attribut Symfony `env: [...]` pour ce même gardant (voir `PublicController`) ; ce trait sert
 * uniquement à afficher ou masquer les liens correspondants dans les gabarits Twig (voir `HomeController`).
 */
trait DysfonctionnementDisponibleTrait
{

    private const array ENABLE_ENVIRONMENTS = ['dev', 'test', 'ci', 'develop'];

    private function dysfonctionnementDisponible(): bool
    {
        return in_array(
            $this->getParameter('kernel.environment'),
            self::ENABLE_ENVIRONMENTS,
            true
        );
    }

    private function scelleeDisponible(): bool
    {
        return in_array(
            $this->getParameter('kernel.environment'),
            self::ENABLE_ENVIRONMENTS,
            true
        );
    }
}
