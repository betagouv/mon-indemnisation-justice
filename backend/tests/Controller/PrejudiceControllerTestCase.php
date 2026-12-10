<?php

namespace MonIndemnisationJustice\Tests\Controller;

use MonIndemnisationJustice\Entity\DossierType;
use MonIndemnisationJustice\Service\CollecteurEvenementBrevo;
use MonIndemnisationJustice\Service\RegistreFonctionnalites;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class PrejudiceControllerTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    /**
     * Remplace le registre des fonctionnalités par un registre n'activant que les préjudices donnés (en plus du bris
     * de porte, toujours actif). Les chaînes sont interprétées comme la variable `MIJ_PREJUDICES_ACTIFS`.
     *
     * Doit être appelé avant que le registre ne soit instancié, donc avant la première requête.
     */
    protected function activerPrejudices(string|DossierType ...$prejudices): void
    {
        $container = static::getContainer();

        $container->set(RegistreFonctionnalites::class, new RegistreFonctionnalites(
            $container->get(CollecteurEvenementBrevo::class),
            $container->getParameter('kernel.environment'),
            implode(',', array_map(
                fn (string|DossierType $prejudice) => $prejudice instanceof DossierType ? $prejudice->value : $prejudice,
                $prejudices
            )),
        ));
    }
}
