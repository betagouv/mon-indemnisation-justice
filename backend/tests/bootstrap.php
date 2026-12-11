<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (class_exists(Dotenv::class) && is_file($dotenvFile = __DIR__.'/../.env.test')) {
    (new Dotenv())->load($dotenvFile);
}

// En cas d'échec d'une assertion sur la réponse (`assertResponseIsSuccessful`, `assertResponseStatusCodeSame`...),
// n'afficher que la ligne de statut et les en-têtes, sans le corps (page HTML complète). En mode debug, l'exception
// à l'origine d'une erreur reste lisible via les en-têtes `X-Debug-Exception` et `X-Debug-Exception-File`.
// Pour retrouver le corps ponctuellement : passer `verbose: true` à l'assertion concernée.
Symfony\Bundle\FrameworkBundle\Test\WebTestCase::setBrowserKitAssertionsAsVerbose(false);
