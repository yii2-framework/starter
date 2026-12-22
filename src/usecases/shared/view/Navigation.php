<?php

declare(strict_types=1);

namespace app\usecases\shared\view;

use Yii;
use yii\web\User;

/**
 * Decides which entries the main navigation shows to a visitor, so a layout only has to draw them.
 *
 * A presentation layer that replaces `layouts/component/menu.php` keeps the same entries and the same access rules
 * without repeating them.
 */
final class Navigation
{
    /**
     * Returns the account routes of the application: the ones of the starter, or the ones a layer declares in the
     * container for {@see AccountRoutes}.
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
     * @return bool `true` for a signed-in visitor, `false` for a guest.
     */
    public static function canLogout(User $user): bool
    {
        return $user->isGuest === false;
    }

    /**
     * Returns the entries the visitor may follow, in display order.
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

        if ($user->isGuest) {
            $items[] = [
                'label' => 'Sign up',
                'route' => $routes->signup,
            ];
            $items[] = [
                'label' => 'Login',
                'route' => $routes->login,
            ];

            return $items;
        }

        if ($user->can('viewUsers')) {
            $items[] = [
                'label' => 'Users',
                'route' => $routes->index,
            ];
        }

        return $items;
    }
}
