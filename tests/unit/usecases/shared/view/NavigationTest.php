<?php

declare(strict_types=1);

namespace app\tests\unit\usecases\shared\view;

use app\usecases\shared\user\User as Identity;
use app\usecases\shared\view\{AccountRoutes, Navigation, PhpViewRenderer};
use Codeception\Test\Unit;
use Yii;
use yii\web\User;

/**
 * Unit tests for {@see Navigation} choosing the entries of the main navigation for a visitor.
 */
final class NavigationTest extends Unit
{
    public function testAccountEntriesFollowTheRoutesDeclaredInTheContainer(): void
    {
        $this->declareRoutes();

        self::assertSame(
            [
                [
                    'label' => 'About',
                    'route' => '/site/about',
                ],
                [
                    'label' => 'Contact',
                    'route' => '/site/contact',
                ],
                [
                    'label' => 'Sign up',
                    'route' => '/account/register',
                ],
                [
                    'label' => 'Login',
                    'route' => '/account/login',
                ],
            ],
            Navigation::items($this->user(guest: true, permissions: [])),
            'The entries of a guest should link to the declared routes.',
        );
        self::assertContains(
            ['label' => 'Users', 'route' => '/account/admin'],
            Navigation::items($this->user(guest: false, permissions: ['viewUsers'])),
            'The users entry should link to the declared route.',
        );
    }

    public function testGuestSeesThePublicEntriesAndTheAccountEntries(): void
    {
        $user = $this->user(guest: true, permissions: ['viewUsers']);

        self::assertSame(
            [
                [
                    [
                        'label' => 'About',
                        'route' => '/site/about',
                    ],
                    [
                        'label' => 'Contact',
                        'route' => '/site/contact',
                    ],
                    [
                        'label' => 'Sign up',
                        'route' => '/user/signup',
                    ],
                    [
                        'label' => 'Login',
                        'route' => '/user/login',
                    ],
                ],
                false,
            ],
            [
                Navigation::items($user),
                Navigation::canLogout($user),
            ],
            'A guest should see the public and the account entries, and no logout.',
        );
    }

    public function testMenuPostsTheLogoutFormToTheDeclaredRoute(): void
    {
        $this->declareRoutes();

        $_SERVER['REQUEST_URI'] = '/site/home';
        $_SERVER['SERVER_NAME'] = 'localhost';

        Yii::$app->user->setIdentity(new Identity(['id' => 1]));

        self::assertStringContainsString(
            'action="/account/logout"',
            (new PhpViewRenderer())->render('site/home', []),
            'The logout form should post to the declared route.',
        );
    }

    public function testSignedInVisitorSeesTheUsersEntryOnlyWithThePermission(): void
    {
        $member = $this->user(guest: false, permissions: []);
        $admin = $this->user(guest: false, permissions: ['viewUsers']);

        $public = [
            [
                'label' => 'About',
                'route' => '/site/about',
            ],
            [
                'label' => 'Contact',
                'route' => '/site/contact',
            ],
        ];

        self::assertSame(
            [
                $public,
                true,
                [...$public, ['label' => 'Users', 'route' => '/user/index']],
                true,
            ],
            [
                Navigation::items($member),
                Navigation::canLogout($member),
                Navigation::items($admin),
                Navigation::canLogout($admin),
            ],
            "Only a signed-in visitor with 'viewUsers' should see the users entry; both should get the logout.",
        );
    }

    protected function _after(): void
    {
        Yii::$container->clear(AccountRoutes::class);
    }

    /**
     * Declares the account routes the way a `config/container/` file does.
     */
    private function declareRoutes(): void
    {
        Yii::$container->setDefinitions(
            [
                AccountRoutes::class => [
                    'index' => '/account/admin',
                    'login' => '/account/login',
                    'logout' => '/account/logout',
                    'signup' => '/account/register',
                ],
            ],
        );
    }

    /**
     * Returns a user component that answers from the given state instead of the session and the RBAC storage.
     *
     * @param list<string> $permissions Permissions the visitor holds.
     */
    private function user(bool $guest, array $permissions): User
    {
        return new class ($guest, $permissions) extends User {
            /**
             * @param list<string> $permissions Permissions the visitor holds.
             */
            public function __construct(private readonly bool $guest, private readonly array $permissions)
            {
                parent::__construct(['identityClass' => Identity::class, 'enableSession' => false]);
            }

            /**
             * @param array<array-key, mixed> $params Rule parameters, not used.
             */
            public function can($permissionName, $params = [], $allowCaching = true): bool
            {
                return in_array($permissionName, $this->permissions, true);
            }

            public function getIsGuest(): bool
            {
                return $this->guest;
            }
        };
    }
}
