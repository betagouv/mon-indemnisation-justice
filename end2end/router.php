<?php

/*
 * Routeur pour le serveur web intégré de PHP, utilisé en CI pour les tests end-to-end (évite d'installer le Symfony CLI) :
 *
 *   php -S 127.0.0.1:8000 -t public ../end2end/router.php
 *
 * Les fichiers existant sous `public/` (build Vite, DSFR, ...) sont servis tels quels, toutes les autres requêtes
 * passent par le front controller de Symfony.
 */

if (is_file($_SERVER['DOCUMENT_ROOT'].parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

// Le serveur intégré ne recopie pas les variables d'environnement dans `$_SERVER`, et `$_ENV` reste vide lorsque
// `variables_order` ne contient pas `E` (cas du php.ini de production, utilisé notamment par `setup-php` en CI)
$_SERVER += getenv();
$_SERVER['SCRIPT_FILENAME'] = $_SERVER['DOCUMENT_ROOT'].DIRECTORY_SEPARATOR.'index.php';
$_SERVER['SCRIPT_NAME'] = DIRECTORY_SEPARATOR.'index.php';
$_SERVER['PHP_SELF'] = DIRECTORY_SEPARATOR.'index.php';

require $_SERVER['SCRIPT_FILENAME'];
