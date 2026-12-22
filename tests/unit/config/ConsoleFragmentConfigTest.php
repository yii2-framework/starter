<?php

declare(strict_types=1);

namespace app\tests\unit\config;

use app\tests\support\ConfigCopy;
use Codeception\Test\Unit;
use InvalidArgumentException;
use Yii;
use yii\caching\FileCache;
use yii\console\Application;
use yii\console\controllers\{HelpController, MigrateController, ServeController};

/**
 * Unit tests for the extension points of `config/console.php`: the files under `config/console/aliases/`,
 * `config/console/components/` and `config/console/controllerMap/` that a layer ships join the configuration.
 */
final class ConsoleFragmentConfigTest extends Unit
{
    use ConfigCopy;

    public function testAliasAndComponentFragmentsAreMergedInFileNameOrderOverTheConfiguration(): void
    {
        $this->writeConfig(
            'console/aliases/b.php',
            "<?php\n\nreturn ['@order' => '/b', '@b' => '/b'];\n",
        );
        $this->writeConfig(
            'console/aliases/a.php',
            "<?php\n\nreturn ['@order' => '/a'];\n",
        );
        $this->writeConfig(
            'console/components/a.php',
            "<?php\n\nreturn ['cache' => ['keyPrefix' => 'a']];\n",
        );

        $config = $this->loadConfig('console.php');

        self::assertSame(
            [
                '@app/migrations' => dirname($this->configDirectory) . '/src/migrations',
                '@npm' => dirname($this->configDirectory) . '/node_modules',
                '@tests' => dirname($this->configDirectory) . '/tests',
                '@order' => '/b',
                '@b' => '/b',
            ],
            $config['aliases'] ?? null,
            'The aliases of the file should stay, and the later file name should win.',
        );

        $components = $config['components'] ?? null;

        self::assertIsArray(
            $components,
            'The configuration should keep its components section.',
        );
        self::assertSame(
            ['class' => FileCache::class, 'keyPrefix' => 'a'],
            $components['cache'] ?? null,
            'A fragment should change one key of a component and keep the others.',
        );
    }

    public function testCommandsOfTheApplicationAreListedWithTheOnesOfTheControllerMap(): void
    {
        $application = Yii::$app;

        // the copy has no `src/`; the commands are the ones of this repository.
        $config = $this->loadConfig('console.php');

        self::assertSame(
            dirname($this->configDirectory) . '/src/commands',
            $config['controllerPath'] ?? null,
            'The directory should be the one of the application classes.',
        );

        $config['basePath'] = dirname(__DIR__, 3);

        $config['controllerPath'] = "{$config['basePath']}/src/commands";

        try {
            $console = new Application($config);
            $commands = (new HelpController('help', $console))->getCommands();
        } finally {
            Yii::$app = $application;
        }

        foreach (['hello', 'migrate', 'serve'] as $command) {
            self::assertContains(
                $command,
                $commands,
                "The '{$command}' command should be listed.",
            );
        }
    }

    public function testMigrationNamespacesOfSeveralFragmentsJoinTheOneOfTheApplication(): void
    {
        $this->writeConfig(
            'console/controllerMap/a.php',
            <<<'PHP'
            <?php

            return [
                'accounts' => 'vendor\a\AccountController',
                'migrate' => ['migrationNamespaces' => ['vendor\a\migration' => 'vendor\a\migration']],
            ];
            PHP,
        );
        $this->writeConfig(
            'console/controllerMap/b.php',
            <<<'PHP'
            <?php

            return ['migrate' => ['migrationNamespaces' => ['vendor\b\migration' => 'vendor\b\migration']]];
            PHP,
        );

        self::assertSame(
            [
                'migrate' => [
                    'class' => MigrateController::class,
                    'migrationNamespaces' => [
                        'app\\migrations',
                        'vendor\a\migration' => 'vendor\a\migration',
                        'vendor\b\migration' => 'vendor\b\migration',
                    ],
                    'migrationPath' => null,
                ],
                'serve' => [
                    'class' => ServeController::class,
                    'docroot' => '@app/public',
                ],
                'accounts' => 'vendor\a\AccountController',
            ],
            $this->loadConfig('console.php')['controllerMap'] ?? null,
            'Every namespace should be kept, the one of the application first, and the new command added.',
        );
    }

    public function testThrowInvalidArgumentExceptionWhenFragmentDoesNotReturnAnArray(): void
    {
        $this->writeConfig('console/aliases/broken.php', "<?php\n\nreturn '@broken';\n");

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "/console/aliases/broken.php' file must return an array.",
        );

        $this->loadConfig('console.php');
    }

    public function testWebFragmentsDoNotApplyToTheConsole(): void
    {
        $expected = $this->loadConfig('console.php');

        $this->writeConfig(
            'components/user.php',
            "<?php\n\nreturn ['user' => ['loginUrl' => ['/a/login']]];\n",
        );
        $this->writeConfig(
            'modules/api.php',
            "<?php\n\nreturn ['api' => ['class' => 'app\\\\Module']];\n",
        );

        self::assertSame(
            array_map(array_keys(...), array_filter($expected, is_array(...))),
            array_map(array_keys(...), array_filter($this->loadConfig('console.php'), is_array(...))),
            'No section of the console should gain an entry from a web fragment.',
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
