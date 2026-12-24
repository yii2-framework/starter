<?php

declare(strict_types=1);

use app\usecases\shared\identity\GuestIdentity;
use app\usecases\shared\view\{PhpViewRenderer, ViewRendererInterface};
use app\tests\support\MailerBootstrap;
use yii\caching\FileCache;
use yii\symfonymailer\{Mailer, Message};
use yii\web\JsonParser;

/** @phpstan-var array<string, mixed> $params */
$params = require __DIR__ . '/params.php';

return [
    'id' => 'app-test',
    'basePath' => dirname(__DIR__),
    'bootstrap' => [
        MailerBootstrap::class,
    ],
    // the starter ships no views: these stand in for the ones of a frontend layer.
    'viewPath' => '@app/tests/support/data/views',
    'components' => [
        'assetManager' => [
            'basePath' => __DIR__ . '/../public/assets',
        ],
        'cache' => [
            'class' => FileCache::class,
        ],
        'mailer' => [
            'class' => Mailer::class,
            'messageClass' => Message::class,
            'useFileTransport' => true,
            'viewPath' => '@app/resources/mail',
        ],
        'request' => [
            'cookieValidationKey' => 'test',
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => JsonParser::class,
            ],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
        ],
        'user' => [
            'identityClass' => GuestIdentity::class,
            'loginUrl' => null,
        ],
    ],
    'container' => [
        'definitions' => [
            ViewRendererInterface::class => PhpViewRenderer::class,
        ],
    ],
    'actionNamespace' => 'app\\usecases',
    'defaultRoute' => 'site/home',
    'language' => 'en-US',
    'params' => $params,
];
