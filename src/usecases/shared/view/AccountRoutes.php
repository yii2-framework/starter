<?php

declare(strict_types=1);

namespace app\usecases\shared\view;

use yii\base\BaseObject;

/**
 * Holds the routes of the account pages the navigation links to, each the argument of `Url::to([$route])`.
 *
 * A layer that replaces the account pages declares other values for this class in a `config/container/` file; read them
 * through {@see Navigation::accountRoutes()}.
 */
final class AccountRoutes extends BaseObject
{
    /**
     * Route of the account list, shown to visitors with the `viewUsers` permission.
     */
    public string $index = '/user/index';
    /**
     * Route of the sign-in page.
     */
    public string $login = '/user/login';
    /**
     * Route that signs the visitor out; it receives a `POST` request.
     */
    public string $logout = '/user/logout';
    /**
     * Route of the registration page.
     */
    public string $signup = '/user/signup';
}
