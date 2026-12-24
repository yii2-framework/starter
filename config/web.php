<?php

declare(strict_types=1);

use app\usecases\shared\identity\GuestIdentity;
use app\usecases\shared\view\{PhpViewRenderer, ViewRendererInterface};
use yii\caching\FileCache;
use yii\helpers\ArrayHelper;
use yii\log\FileTarget;
use yii\mail\MailerInterface;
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
            // no accounts here: every visitor is a guest, and a page for signed-in visitors answers 403.
            'identityClass' => GuestIdentity::class,
            'loginUrl' => null,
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
    // several requests, as a worker runtime does.
    'on beforeRequest' => static function (): void {
        memory_reset_peak_usage();
    },
    'params' => $params,
    'viewPath' => '@app/resources/views',
];

// extension points: an extension adds one `config/extensions/<name>.php` that returns a partial configuration, merged in
// file name order. The function keeps the variables of a file out of this one.
$load = static fn(string $file): mixed => require $file;

$files = glob(__DIR__ . '/extensions/*.php');

foreach ($files === false ? [] : $files as $file) {
    $extension = $load($file);

    if (!is_array($extension)) {
        throw new \InvalidArgumentException(
            "The '{$file}' file must return an array.",
        );
    }

    $config = ArrayHelper::merge($config, $extension);
}

if (YII_ENV !== 'dev') {
    // the debugger belongs to development only, whatever an extension declares.
    $config['bootstrap'] = array_values(
        array_filter((array) ($config['bootstrap'] ?? []), static fn(mixed $item): bool => $item !== 'debug'),
    );
    $config['modules'] = array_diff_key((array) ($config['modules'] ?? []), ['debug' => true]);
}

return $config;
