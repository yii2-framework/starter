<?php

declare(strict_types=1);

use app\usecases\shared\user\User;
use app\usecases\shared\view\{PhpViewRenderer, ViewRendererInterface};
use yii\caching\FileCache;
use yii\log\FileTarget;
use yii\mail\MailerInterface;
use yii\rbac\PhpManager;
use yii\symfonymailer\{Mailer, Message};
use yii\web\JsonParser;

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

if (!is_array($params)) {
    throw new \InvalidArgumentException("The 'config/params.php' file must return an array.");
}

$cookieValidationKey = $params['cookieValidationKey'] ?? null;

if (!is_string($cookieValidationKey) || $cookieValidationKey === '') {
    throw new \InvalidArgumentException("The 'cookieValidationKey' application parameter must be configured.");
}

$config = [
    'id' => 'app',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'components' => [
        'authManager' => [
            'class' => PhpManager::class,
        ],
        'cache' => [
            'class' => FileCache::class,
        ],
        'db' => $db,
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'log' => [
            'targets' => [
                [
                    'class' => FileTarget::class,
                    'levels' => [
                        'error',
                        'warning',
                    ],
                    // log only the request values needed for diagnosis: the default context includes `$_POST` (form
                    // passwords), `$_COOKIE`, `$_SESSION` and `$_SERVER`, which holds the process environment under
                    // `php -S` and worker runtimes. The request URI stays out too: it can carry a reset token.
                    'logVars' => [
                        '_SERVER.REQUEST_METHOD',
                        '_SERVER.HTTP_USER_AGENT',
                    ],
                ],
            ],
            'traceLevel' => YII_DEBUG ? 3 : 0,
        ],
        'mailer' => MailerInterface::class,
        'request' => [
            'cookieValidationKey' => $cookieValidationKey,
            'parsers' => [
                'application/json' => JsonParser::class,
            ],
        ],
        'session' => [
            // reject a session ID the server did not issue, so an attacker cannot fix the ID a visitor will use.
            'useStrictMode' => true,
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
        ],
        'user' => [
            'enableAutoLogin' => true,
            'identityClass' => User::class,
            'loginUrl' => ['/user/login'],
        ],
    ],
    'container' => [
        'definitions' => [
            ViewRendererInterface::class => PhpViewRenderer::class,
        ],
        'singletons' => [
            MailerInterface::class => [
                'class' => Mailer::class,
                'messageClass' => Message::class,
                'useFileTransport' => true,
                'viewPath' => '@app/resources/mail',
            ],
        ],
    ],
    'actionNamespace' => 'app\\usecases',
    'defaultRoute' => 'site/home',
    // reset the peak memory counter, so `memory_get_peak_usage()` covers this request also in a process that serves
    // several requests, as a worker runtime does; the debug toolbar and the logs read that counter.
    'on beforeRequest' => static function (): void {
        memory_reset_peak_usage();
    },
    'params' => $params,
    'viewPath' => '@app/resources/views',
];

if (YII_ENV === 'dev') {
    $config['bootstrap'][] = 'debug';
    $config['modules'] = [
        'debug' => [
            'class' => \yii\debug\Module::class,
            // uncomment the following to add your IP if you are not connecting from localhost.
            //'allowedIPs' => ['127.0.0.1', '::1'],
        ],
    ];
}

// extension points: a layer adds a file instead of editing this one. Every `config/bootstrap/*.php`,
// `config/components/*.php`, `config/container/*.php` and `config/modules/*.php` returns an array that joins, in file
// name order, the section with the same name: the items of `bootstrap` are appended, the others are merged key by key.
$sections = [
    'bootstrap',
    'components',
    'container',
    'modules',
];

foreach ($sections as $section) {
    $files = glob(__DIR__ . "/{$section}/*.php");

    foreach ($files === false ? [] : $files as $file) {
        $fragment = require $file;

        if (!is_array($fragment)) {
            throw new \InvalidArgumentException(
                "The '{$file}' file must return an array.",
            );
        }

        $config[$section] = $section === 'bootstrap'
            ? [...$config[$section], ...array_values($fragment)]
            : array_replace_recursive($config[$section] ?? [], $fragment);
    }
}

if (YII_ENV !== 'dev') {
    // the debugger belongs to development only, also when a fragment configures it.
    unset($config['modules']['debug']);
}

return $config;
