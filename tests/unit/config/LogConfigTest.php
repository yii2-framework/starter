<?php

declare(strict_types=1);

namespace app\tests\unit\config;

use Codeception\Test\Unit;
use ReflectionMethod;
use yii\log\FileTarget;

/**
 * Unit tests for the log targets of `config/web.php` and `config/console.php`: the context appended to a logged
 * message holds only the request values needed for diagnosis, never submitted values or the process environment.
 */
final class LogConfigTest extends Unit
{
    /**
     * Absolute path of the temporary directory that holds a copy of the configuration files.
     */
    private string $directory = '';

    public function testConsoleTargetLogsNoContext(): void
    {
        $_SERVER['STARTER_SECRET'] = 'environment-secret';

        self::assertSame(
            '',
            $this->context('console.php'),
            'The console target should append no context to a logged message.',
        );
    }

    public function testWebTargetLogsOnlyTheRequestValuesNeededForDiagnosis(): void
    {
        $_POST['password'] = 'form-secret';
        $_COOKIE['session'] = 'cookie-secret';
        $_SERVER['STARTER_SECRET'] = 'environment-secret';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/user/reset-password?token=uri-secret';
        $_SERVER['HTTP_USER_AGENT'] = 'starter-test';

        $context = $this->context('web.php');

        self::assertSame(
            [true, true, false, false, false, false],
            [
                str_contains($context, "'REQUEST_METHOD' => 'POST'"),
                str_contains($context, "'HTTP_USER_AGENT' => 'starter-test'"),
                str_contains($context, 'uri-secret'),
                str_contains($context, 'form-secret'),
                str_contains($context, 'cookie-secret'),
                str_contains($context, 'environment-secret'),
            ],
            'The web target should log the method and the user agent, and no token, submitted or environment value.',
        );
    }

    protected function _after(): void
    {
        unset(
            $_POST['password'],
            $_COOKIE['session'],
            $_SERVER['STARTER_SECRET'],
            $_SERVER['REQUEST_METHOD'],
            $_SERVER['REQUEST_URI'],
            $_SERVER['HTTP_USER_AGENT'],
        );

        foreach (['console.php', 'db.php', 'params.php', 'web.php'] as $file) {
            if (is_file("{$this->directory}/{$file}")) {
                unlink("{$this->directory}/{$file}");
            }
        }

        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    protected function _before(): void
    {
        $this->directory = sys_get_temp_dir() . '/starter-config-' . bin2hex(random_bytes(6));

        mkdir($this->directory);

        $source = dirname(__DIR__, 3) . '/config';

        // the files are loaded from a copy next to parameters with a cookie key, which `web.php` requires and the
        // file of this repository leaves empty for the Yii installer to fill.
        foreach (['console.php', 'db.php', 'web.php'] as $file) {
            copy("{$source}/{$file}", "{$this->directory}/{$file}");
        }

        file_put_contents(
            "{$this->directory}/params.php",
            "<?php\n\nreturn ['cookieValidationKey' => 'test-key'];\n",
        );
    }

    /**
     * Returns the context the first log target of a configuration file appends to a logged message.
     */
    private function context(string $file): string
    {
        /** @var array{components: array{log: array{targets: list<array<string, mixed>>}}} $config */
        $config = require "{$this->directory}/{$file}";

        $settings = $config['components']['log']['targets'][0] ?? [];

        self::assertNotSame(
            [],
            $settings,
            'The configuration should declare a log target.',
        );

        unset($settings['class']);

        $target = new FileTarget([...$settings, 'logFile' => "{$this->directory}/app.log"]);

        $context = (new ReflectionMethod($target, 'getContextMessage'))->invoke($target);

        self::assertIsString(
            $context,
            'The context should be a string.',
        );

        return $context;
    }
}
