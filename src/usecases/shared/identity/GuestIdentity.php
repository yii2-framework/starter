<?php

declare(strict_types=1);

namespace app\usecases\shared\identity;

use yii\web\IdentityInterface;

/**
 * Identity class of an application without accounts: it finds no identity, so every visitor is a guest.
 *
 * The `user` component needs an identity class to exist, and layouts and access filters read that component. A session
 * that names an account, such as one of another application on the same host, is signed out. An extension that brings
 * accounts replaces the class in its configuration file.
 */
abstract class GuestIdentity implements IdentityInterface
{
    public static function findIdentity($id): null
    {
        return null;
    }

    public static function findIdentityByAccessToken($token, $type = null): null
    {
        return null;
    }
}
