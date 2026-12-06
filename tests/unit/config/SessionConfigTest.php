<?php

declare(strict_types=1);

namespace app\tests\unit\config;

use app\tests\support\ConfigCopy;
use Codeception\Test\Unit;
use yii\web\Session;

/**
 * Unit tests for the session component of `config/web.php`: PHP rejects a session ID the server did not issue.
 *
 * @since 0.1
 */
final class SessionConfigTest extends Unit
{
    use ConfigCopy;

    /**
     * Value of `session.use_strict_mode` before the test, restored after it.
     */
    private string $strictMode = '';

    public function testSessionRejectsIdsTheServerDidNotIssue(): void
    {
        /** @var array{components: array{session?: array<string, mixed>}} $config */
        $config = $this->loadConfig('web.php');

        ini_set('session.use_strict_mode', '0');

        $session = new Session($config['components']['session'] ?? []);

        self::assertTrue(
            $session->getUseStrictMode(),
            "The session component should turn 'session.use_strict_mode' on.",
        );
    }

    protected function _after(): void
    {
        ini_set('session.use_strict_mode', $this->strictMode);

        $this->removeConfig();
    }

    protected function _before(): void
    {
        $this->strictMode = (string) ini_get('session.use_strict_mode');

        $this->copyConfig();
    }
}
