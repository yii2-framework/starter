<?php

declare(strict_types=1);

use yii\caching\FileCache;
use yii\console\controllers\{MigrateController, ServeController};
use yii\helpers\ArrayHelper;
use yii\log\FileTarget;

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

// extension points: an extension adds one `config/console/extensions/<name>.php` that returns a partial configuration,
// merged in file name order. The function keeps the variables of a file out of this one.
$load = static fn(string $file): mixed => require $file;

$files = glob(__DIR__ . '/console/extensions/*.php');

foreach ($files === false ? [] : $files as $file) {
    $extension = $load($file);

    if (!is_array($extension)) {
        throw new \InvalidArgumentException(
            "The '{$file}' file must return an array.",
        );
    }

    $config = ArrayHelper::merge($config, $extension);
}

return $config;
