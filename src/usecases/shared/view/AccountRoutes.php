<?php

declare(strict_types=1);

namespace app\usecases\shared\view;

use yii\base\BaseObject;

/**
 * Holds the routes of the account pages the navigation links to, each the argument of `Url::to([$route])`.
 *
 * Every route is `null` by default: the application has no accounts, and the navigation shows no link to them. An
 * extension that brings accounts declares its routes for this class in the `container` section of its configuration
 * file; read them through {@see Navigation::accountRoutes()}.
 */
final class AccountRoutes extends BaseObject
{
    /**
     * Route of the account list, shown to visitors who hold {@see $indexPermission}.
     */
    public string|null $index = null;
    /**
     * Permission the account list requires; the entry is left out while none is declared.
     */
    public string|null $indexPermission = null;
    /**
     * Route of the sign-in page.
     */
    public string|null $login = null;
    /**
     * Route that signs the visitor out; it receives a `POST` request.
     */
    public string|null $logout = null;
    /**
     * Route of the registration page.
     */
    public string|null $signup = null;
}
