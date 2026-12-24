<?php

declare(strict_types=1);

namespace app\tests\unit\config;

use app\tests\provider\ExtensionConfigProvider;
use app\tests\support\ConfigCopy;
use app\usecases\shared\identity\GuestIdentity;
use app\usecases\shared\view\{PhpViewRenderer, ViewRendererInterface};
use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use InvalidArgumentException;
use yii\helpers\ArrayHelper;
use yii\mail\MailerInterface;

/**
 * Unit tests for the extension point of `config/web.php`: each file under `config/extensions/` is a partial
 * configuration that joins the one of the application, so no layer has to replace the file itself.
 *
 * {@see ExtensionConfigProvider} for test case data providers.
 */
final class ExtensionConfigTest extends Unit
{
    use ConfigCopy;

    public function testConfigurationWithoutExtensionsDeclaresNoModuleAndNoAccounts(): void
    {
        $config = $this->loadConfig('web.php');

        self::assertDirectoryDoesNotExist(
            "{$this->configDirectory}/extensions",
            'The directory should not be needed.',
        );
        self::assertSame(
            [
                ['log'],
                [ViewRendererInterface::class => PhpViewRenderer::class],
                [
                    'identityClass' => GuestIdentity::class,
                    'loginUrl' => null,
                ],
                [],
            ],
            [
                $config['bootstrap'] ?? null,
                ArrayHelper::getValue($config, 'container.definitions'),
                ArrayHelper::getValue($config, 'components.user'),
                $config['modules'] ?? [],
            ],
            'The configuration should be the one of the file.',
        );
    }

    /**
     * @param list<string> $bootstrap Expected `bootstrap` list.
     * @param list<string> $modules Expected module IDs.
     */
    #[DataProvider(ExtensionConfigProvider::class . '::environments')]
    public function testDebuggerOfAnExtensionRunsInDevelopmentOnly(
        string $environment,
        array $bootstrap,
        array $modules,
    ): void {
        $this->writeConfig(
            'extensions/debug.php',
            <<<'PHP'
            <?php

            return [
                'bootstrap' => ['debug', 'api'],
                'modules' => ['debug' => ['class' => 'yii\debug\Module'], 'api' => ['class' => 'app\Api']],
            ];
            PHP,
        );
        // `YII_ENV` is a constant, so each value needs a process of its own.
        $this->writeConfig(
            'environment.php',
            <<<'PHP'
            <?php

            define('YII_ENV', $argv[1]);
            define('YII_DEBUG', false);

            require $argv[2];

            $config = require __DIR__ . '/web.php';

            echo json_encode([$config['bootstrap'], array_keys($config['modules'])]);
            PHP,
        );

        $arguments = [
            PHP_BINARY,
            '-d',
            'display_errors=0',
            "{$this->configDirectory}/environment.php",
            $environment,
            dirname(__DIR__, 3) . '/vendor/autoload.php',
        ];

        self::assertSame(
            json_encode([$bootstrap, $modules]),
            exec(implode(' ', array_map(escapeshellarg(...), $arguments))),
            'The bootstrap list and the modules should follow the environment.',
        );
    }

    public function testExtensionsAreMergedInFileNameOrderOverTheConfiguration(): void
    {
        $this->writeConfig(
            'extensions/b.php',
            <<<'PHP'
            <?php

            return [
                'bootstrap' => ['app\B', 'log'],
                'components' => ['user' => ['loginUrl' => new \yii\helpers\ReplaceArrayValue(['/b/login'])]],
                'container' => ['definitions' => ['order' => 'b']],
                'params' => ['senderName' => 'B'],
            ];
            PHP,
        );
        $this->writeConfig(
            'extensions/a.php',
            <<<'PHP'
            <?php

            return [
                'aliases' => ['@a' => '/a'],
                'bootstrap' => ['app\A'],
                'components' => [
                    'errorHandler' => new \yii\helpers\UnsetArrayValue(),
                    'user' => ['identityClass' => 'app\Identity', 'loginUrl' => ['/a/login']],
                ],
                'container' => [
                    'definitions' => ['order' => 'a'],
                    'singletons' => [\yii\mail\MailerInterface::class => ['useFileTransport' => false]],
                ],
                'modules' => ['a' => ['class' => 'app\Module']],
            ];
            PHP,
        );

        $config = $this->loadConfig('web.php');

        $components = $config['components'] ?? null;

        self::assertIsArray(
            $components,
            'The configuration should keep its components section.',
        );
        self::assertSame(
            [
                [
                    'log',
                    'app\A',
                    'app\B',
                    'log',
                ],
                ['@a' => '/a'],
                ['a' => ['class' => 'app\Module']],
                [
                    'cookieValidationKey' => 'test-key',
                    'senderName' => 'B',
                ],
            ],
            [
                $config['bootstrap'] ?? null,
                $config['aliases'] ?? null,
                $config['modules'] ?? null,
                $config['params'] ?? null,
            ],
            'Lists should append, and sections the file does not declare should be added.',
        );
        self::assertSame(
            [
                'identityClass' => 'app\Identity',
                'loginUrl' => ['/b/login'],
            ],
            $components['user'] ?? null,
            'The later file should replace one key and keep the others.',
        );
        self::assertArrayNotHasKey(
            'errorHandler',
            $components,
            'A file should be able to remove an entry.',
        );
        self::assertSame(
            [ViewRendererInterface::class => PhpViewRenderer::class, 'order' => 'b'],
            ArrayHelper::getValue($config, 'container.definitions'),
            'The later file name should win.',
        );

        $mailer = ArrayHelper::getValue($config, ['container', 'singletons', MailerInterface::class]);

        self::assertIsArray(
            $mailer,
            'The mailer definition should stay an array.',
        );
        self::assertSame(
            [false, '@app/resources/mail'],
            [$mailer['useFileTransport'] ?? null, $mailer['viewPath'] ?? null],
            'One key of a definition should change and the others stay.',
        );
    }

    public function testThrowInvalidArgumentExceptionWhenExtensionDoesNotReturnAnArray(): void
    {
        $this->writeConfig('extensions/broken.php', "<?php\n\nreturn 'api';\n");

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "/extensions/broken.php' file must return an array.",
        );

        $this->loadConfig('web.php');
    }

    public function testVariablesOfAnExtensionDoNotReachTheConfiguration(): void
    {
        $this->writeConfig(
            'extensions/a.php',
            "<?php\n\n\$config = \$load = ['aliases' => ['@a' => '/a']];\n\nreturn \$config;\n",
        );
        $this->writeConfig(
            'extensions/b.php',
            "<?php\n\nreturn ['aliases' => ['@b' => '/b']];\n",
        );

        $config = $this->loadConfig('web.php');

        self::assertSame(
            ['app', ['@a' => '/a', '@b' => '/b']],
            [$config['id'] ?? null, $config['aliases'] ?? null],
            "A variable named like one of 'web.php' should change nothing.",
        );
    }

    protected function _after(): void
    {
        $this->removeConfig();
    }

    protected function _before(): void
    {
        $this->copyConfig();
    }
}
