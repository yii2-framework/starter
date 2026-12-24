<?php

declare(strict_types=1);

namespace app\tests\unit\usecases\shared\view;

use app\usecases\shared\identity\GuestIdentity;
use app\usecases\shared\view\{AccountRoutes, Navigation};
use Codeception\Test\Unit;
use Yii;
use yii\web\User;

/**
 * Unit tests for {@see Navigation} choosing the entries of the main navigation for a visitor.
 */
final class NavigationTest extends Unit
{
    /**
     * Entries every visitor sees.
     */
    private const array PUBLIC = [
        ['label' => 'About', 'route' => '/site/about'],
        ['label' => 'Contact', 'route' => '/site/contact'],
    ];
    /**
     * Account routes as an extension declares them.
     */
    private const array ROUTES = [
        'index' => '/account/admin',
        'indexPermission' => 'accounts.view',
        'login' => '/account/login',
        'logout' => '/account/logout',
        'signup' => '/account/register',
    ];

    public function testAccountEntriesOfAGuestFollowTheDeclaredRoutes(): void
    {
        $this->declareRoutes(self::ROUTES);

        $guest = $this->user(guest: true, permissions: ['accounts.view']);

        self::assertSame(
            [
                ...self::PUBLIC,
                [
                    'label' => 'Sign up',
                    'route' => '/account/register',
                ],
                [
                    'label' => 'Login',
                    'route' => '/account/login',
                ],
            ],
            Navigation::items($guest),
            'The public entries should come first, then the ones of a guest.',
        );
        self::assertFalse(
            Navigation::canLogout($guest),
            'A guest should get no logout.',
        );
    }

    public function testAccountEntryIsLeftOutWhileItsRouteIsNotDeclared(): void
    {
        $this->declareRoutes(['login' => '/account/login']);

        $member = $this->user(guest: false, permissions: ['accounts.view']);

        self::assertSame(
            [
                ...self::PUBLIC,
                [
                    'label' => 'Login',
                    'route' => '/account/login',
                ],
            ],
            Navigation::items($this->user(guest: true, permissions: [])),
            'A guest should see the declared entry only.',
        );
        self::assertSame(
            self::PUBLIC,
            Navigation::items($member),
            'A signed-in visitor should see no account list.',
        );
        self::assertFalse(
            Navigation::canLogout($member),
            'No logout should be offered without its route.',
        );
    }

    public function testApplicationWithoutAccountsShowsThePublicEntriesOnly(): void
    {
        self::assertSame(
            [
                'index' => null,
                'indexPermission' => null,
                'login' => null,
                'logout' => null,
                'signup' => null,
            ],
            get_object_vars(Navigation::accountRoutes()),
            'No account route should be declared by default.',
        );

        foreach ([true, false] as $guest) {
            $user = $this->user(guest: $guest, permissions: ['accounts.view']);

            self::assertSame(
                self::PUBLIC,
                Navigation::items($user),
                'No entry should link to an account page.',
            );
            self::assertFalse(
                Navigation::canLogout($user),
                'No logout should be offered.',
            );
        }
    }

    public function testSignedInVisitorSeesTheUsersEntryOnlyWithThePermission(): void
    {
        $this->declareRoutes(self::ROUTES);

        $member = $this->user(guest: false, permissions: []);
        $admin = $this->user(guest: false, permissions: ['accounts.view']);

        self::assertSame(
            [
                self::PUBLIC,
                true,
                [
                    ...self::PUBLIC,
                    [
                        'label' => 'Users',
                        'route' => '/account/admin',
                    ],
                ],
                true,
            ],
            [
                Navigation::items($member),
                Navigation::canLogout($member),
                Navigation::items($admin),
                Navigation::canLogout($admin),
            ],
            'Only a signed-in visitor with the declared permission should see the users entry; both get the logout.',
        );
    }

    public function testUsersEntryIsLeftOutWhileNoPermissionIsDeclared(): void
    {
        $this->declareRoutes([...self::ROUTES, 'indexPermission' => null]);

        self::assertSame(
            self::PUBLIC,
            Navigation::items($this->user(guest: false, permissions: ['accounts.view'])),
            'A route without a permission should not offer the account list.',
        );
    }

    protected function _after(): void
    {
        Yii::$container->clear(AccountRoutes::class);
    }

    /**
     * Declares the account routes the way the configuration file of an extension does.
     *
     * @param array<string, string|null> $routes Routes and the list permission, keyed by property name.
     */
    private function declareRoutes(array $routes): void
    {
        Yii::$container->setDefinitions([AccountRoutes::class => $routes]);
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
                parent::__construct(['identityClass' => GuestIdentity::class, 'enableSession' => false]);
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
