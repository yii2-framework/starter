<?php

declare(strict_types=1);

use yii\caching\FileCache;
use yii\console\controllers\{MigrateController, ServeController};
use yii\log\FileTarget;
use yii\rbac\PhpManager;

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'app-console',
    'aliases' => [
        '@app/migrations' => dirname(__DIR__) . '/src/migrations',
        '@npm' => dirname(__DIR__) . '/node_modules',
        '@tests' => dirname(__DIR__) . '/tests',
    ],
    'basePath' => dirname(__DIR__),
    'components' => [
        'authManager' => [
            'class' => PhpManager::class,
        ],
        'cache' => [
            'class' => FileCache::class,
        ],
        'db' => $db,
        'log' => [
            'targets' => [
                [
                    'class' => FileTarget::class,
                    'levels' => ['error', 'warning'],
                    // `$_SERVER` holds the process environment in console commands; keep it out of the log.
                    'logVars' => [],
                ],
            ],
        ],
    ],
    'controllerMap' => [
        'migrate' => [
            'class' => MigrateController::class,
            'migrationNamespaces' => [
                'app\\migrations',
            ],
            'migrationPath' => null,
        ],
        'serve' => [
            'class' => ServeController::class,
            'docroot' => '@app/public',
        ],
    ],
    'controllerNamespace' => 'app\\commands',
    // `./yii help` lists the files of this directory; without it Yii looks in `commands/` of the project root.
    'controllerPath' => dirname(__DIR__) . '/src/commands',
    'params' => $params,
];

// extension points: every `config/console/<section>/*.php` returns an array that is merged key by key, in file name
// order. The fragments of `config/web.php` do not apply here.
$sections = [
    'aliases',
    'components',
    'controllerMap',
];

foreach ($sections as $section) {
    $files = glob(__DIR__ . "/console/{$section}/*.php");

    foreach ($files === false ? [] : $files as $file) {
        $fragment = require $file;

        if (!is_array($fragment)) {
            throw new \InvalidArgumentException(
                "The '{$file}' file must return an array.",
            );
        }

        $config[$section] = array_replace_recursive($config[$section], $fragment);
    }
}

return $config;
