<?php

declare(strict_types=1);

namespace app\usecases\shared\view;

use Yii;
use yii\web\User;

/**
 * Decides which entries the main navigation shows to a visitor, so a layout only has to draw them.
 *
 * Every presentation layer reads the same entries and the same access rules from here instead of repeating them.
 */
final class Navigation
{
    /**
     * Returns the account routes an extension declares in the container for {@see AccountRoutes}; each one is `null`
     * when no extension declares it.
     */
    public static function accountRoutes(): AccountRoutes
    {
        return Yii::$container->get(AccountRoutes::class);
    }

    /**
     * Returns whether the visitor is signed in and the layout has to offer the logout form, which posts to
     * {@see AccountRoutes::$logout}.
     *
     * @param User $user User component of the current request.
     *
     * @return bool `true` for a signed-in visitor when the logout route is declared, `false` otherwise.
     */
    public static function canLogout(User $user): bool
    {
        return self::accountRoutes()->logout !== null && $user->isGuest === false;
    }

    /**
     * Returns the entries the visitor may follow, in display order. An account entry is left out while its route is not
     * declared.
     *
     * @param User $user User component of the current request.
     *
     * @return list<array{label: string, route: string}> Label and route of each entry; the route is the argument of
     * `Url::to([$route])`.
     */
    public static function items(User $user): array
    {
        $routes = self::accountRoutes();

        $items = [
            [
                'label' => 'About',
                'route' => '/site/about',
            ],
            [
                'label' => 'Contact',
                'route' => '/site/contact',
            ],
        ];

        if ($routes->signup !== null && $user->isGuest) {
            $items[] = [
                'label' => 'Sign up',
                'route' => $routes->signup,
            ];
        }

        if ($routes->login !== null && $user->isGuest) {
            $items[] = [
                'label' => 'Login',
                'route' => $routes->login,
            ];
        }

        $mayList = $routes->indexPermission !== null && !$user->isGuest && $user->can($routes->indexPermission);

        if ($routes->index !== null && $mayList) {
            $items[] = [
                'label' => 'Users',
                'route' => $routes->index,
            ];
        }

        return $items;
    }
}
