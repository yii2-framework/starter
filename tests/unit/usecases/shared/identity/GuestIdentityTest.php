<?php

declare(strict_types=1);

namespace app\tests\unit\usecases\shared\identity;

use app\tests\support\ConfigCopy;
use app\usecases\shared\identity\GuestIdentity;
use Codeception\Test\Unit;
use Yii;
use yii\web\{ForbiddenHttpException, User};

/**
 * Unit tests for {@see GuestIdentity} behind the `user` component of `config/web.php`.
 */
final class GuestIdentityTest extends Unit
{
    use ConfigCopy;

    public function testNoAccessTokenNamesAnIdentity(): void
    {
        self::assertNull(
            $this->user()->loginByAccessToken('token'),
            'A token must not sign anyone in.',
        );
    }

    public function testSessionThatNamesAnAccountBelongsToAGuestAndLosesTheAccount(): void
    {
        $user = $this->user();

        $session = Yii::$app->getSession();

        // PHP shares session files and cookies between the applications of one host, whatever their port.
        $session->set($user->idParam, 1);

        self::assertTrue(
            $user->getIsGuest(),
            'The visitor should be a guest.',
        );
        self::assertFalse(
            $session->has($user->idParam),
            'The account should leave the session.',
        );
    }

    public function testThrowForbiddenHttpExceptionWhenAPageNeedsASignedInVisitor(): void
    {
        $_SERVER['REQUEST_URI'] = '/';
        $_SERVER['SERVER_NAME'] = 'localhost';

        $this->expectException(ForbiddenHttpException::class);
        $this->expectExceptionMessage(
            'Login Required',
        );

        $this->user()->loginRequired();
    }

    protected function _after(): void
    {
        unset($_SERVER['REQUEST_URI'], $_SERVER['SERVER_NAME']);

        Yii::$app->getSession()->destroy();

        $this->removeConfig();
    }

    protected function _before(): void
    {
        $this->copyConfig();
    }

    /**
     * Returns the `user` component `config/web.php` describes.
     */
    private function user(): User
    {
        /** @var array{components: array{user: array<string, mixed>}} $config */
        $config = $this->loadConfig('web.php');

        return new User($config['components']['user']);
    }
}
