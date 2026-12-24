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
use yii\helpers\ArrayHelper;

/**
 * Unit tests for the extension point of `config/console.php`: each file under `config/console/extensions/` is a partial
 * configuration that joins the one of the console application.
 */
final class ConsoleExtensionConfigTest extends Unit
{
    use ConfigCopy;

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

    public function testExtensionsAreMergedInFileNameOrderOverTheConfiguration(): void
    {
        $this->writeConfig(
            'console/extensions/b.php',
            "<?php\n\nreturn ['aliases' => ['@order' => '/b', '@b' => '/b']];\n",
        );
        $this->writeConfig(
            'console/extensions/a.php',
            "<?php\n\nreturn ['aliases' => ['@order' => '/a'], 'components' => ['cache' => ['keyPrefix' => 'a']]];\n",
        );

        $config = $this->loadConfig('console.php');

        $root = dirname($this->configDirectory);

        self::assertSame(
            [
                '@app/migrations' => "{$root}/src/migrations",
                '@npm' => "{$root}/node_modules",
                '@tests' => "{$root}/tests",
                '@order' => '/b',
                '@b' => '/b',
            ],
            $config['aliases'] ?? null,
            'The aliases of the file should stay, and the later file name should win.',
        );
        self::assertSame(
            [
                'class' => FileCache::class,
                'keyPrefix' => 'a',
            ],
            ArrayHelper::getValue($config, 'components.cache'),
            'One key of a component should change and the others stay.',
        );
    }

    public function testMigrationNamespacesOfSeveralExtensionsJoinTheOneOfTheApplication(): void
    {
        $this->writeConfig(
            'console/extensions/a.php',
            <<<'PHP'
            <?php

            return [
                'controllerMap' => [
                    'account' => 'vendor\a\AccountController',
                    'migrate' => ['migrationNamespaces' => ['vendor\a\migration']],
                ],
            ];
            PHP,
        );
        $this->writeConfig(
            'console/extensions/b.php',
            <<<'PHP'
            <?php

            return ['controllerMap' => ['migrate' => ['migrationNamespaces' => ['vendor\b\migration']]]];
            PHP,
        );

        self::assertSame(
            [
                'migrate' => [
                    'class' => MigrateController::class,
                    'migrationNamespaces' => ['app\\migrations', 'vendor\a\migration', 'vendor\b\migration'],
                    'migrationPath' => null,
                ],
                'serve' => [
                    'class' => ServeController::class,
                    'docroot' => '@app/public',
                ],
                'account' => 'vendor\a\AccountController',
            ],
            $this->loadConfig('console.php')['controllerMap'] ?? null,
            'Every namespace should be kept, the one of the application first, and the new command added.',
        );
    }

    public function testThrowInvalidArgumentExceptionWhenExtensionDoesNotReturnAnArray(): void
    {
        $this->writeConfig('console/extensions/broken.php', "<?php\n\nreturn '@broken';\n");

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "/console/extensions/broken.php' file must return an array.",
        );

        $this->loadConfig('console.php');
    }

    public function testVariablesOfAnExtensionDoNotReachTheConfiguration(): void
    {
        $this->writeConfig(
            'console/extensions/a.php',
            "<?php\n\n\$config = ['aliases' => ['@a' => '/a']];\n\nreturn \$config;\n",
        );

        self::assertSame(
            'app-console',
            $this->loadConfig('console.php')['id'] ?? null,
            "A variable named like one of 'console.php' should change nothing.",
        );
    }

    public function testWebExtensionsDoNotApplyToTheConsole(): void
    {
        $expected = $this->loadConfig('console.php');

        $this->writeConfig(
            'extensions/api.php',
            "<?php\n\nreturn ['modules' => ['api' => ['class' => 'app\\\\Module']]];\n",
        );

        self::assertSame(
            array_keys($expected),
            array_keys($this->loadConfig('console.php')),
            'The console should gain no section from a web extension.',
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
