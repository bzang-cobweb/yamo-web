<?php

use Illuminate\Filesystem\Filesystem;

/*
 * Chaque exécution des tests a ses propres disques simulés : Storage::fake() suffixe son dossier
 * (storage/framework/testing/disks/<disque>_test_<jeton>) par le jeton de ParallelTesting. Hors exécution
 * parallèle, ce jeton n'existe pas et deux exécutions simultanées (deux sessions dans le même conteneur)
 * se vidaient mutuellement le même dossier. Le jeton ne sert qu'à ce suffixe tant que LARAVEL_PARALLEL_TESTING
 * n'est pas posé ; une exécution parallèle garde celui de son processus.
 */

require __DIR__.'/../vendor/autoload.php';

if (empty($_SERVER['TEST_TOKEN'])) {
    $_SERVER['TEST_TOKEN'] = 'run'.getmypid();

    register_shutdown_function(static function (): void {
        foreach (glob(__DIR__.'/../storage/framework/testing/disks/*_test_'.$_SERVER['TEST_TOKEN'], GLOB_ONLYDIR) ?: [] as $directory) {
            (new Filesystem)->deleteDirectory($directory);
        }
    });
}
