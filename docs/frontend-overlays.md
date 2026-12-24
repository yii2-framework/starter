# Presentation customization

`starter` ships no pages, so it is not a complete application on its own: until a frontend layer or the project provides
the views, every page answers with an error. It ships what the pages of any frontend need:

- `ViewRendererInterface`, the contract between the actions and the pages;
- `PhpViewRenderer`, the default implementation, which renders the PHP templates below `resources/views/`;
- `Navigation`, `AccountRoutes` and `FlashMessages`, which decide what a layout shows.

The layers of [`yii2-framework/starter-frontend`][frontend] provide the pages with Bootstrap, or with Inertia and React
or Vue. No CSS framework, JavaScript runtime, or asset build pipeline is imposed.

## Write the views yourself

A project without a frontend layer writes the views of the [contract](#view-contract) and one layout. A layout and a
page are enough to see the home page:

```php
<?php // resources/views/layouts/main.php

use app\usecases\shared\view\Navigation;
use yii\helpers\Html;

/** @var string $content */
?>
<!DOCTYPE html>
<html lang="en">
    <body>
        <nav>
            <?php foreach (Navigation::items(Yii::$app->user) as $item): ?>
                <?= Html::a($item['label'], [$item['route']]) ?>
            <?php endforeach ?>
        </nav>
        <main><?= $content ?></main>
    </body>
</html>
```

```php
<?php // resources/views/site/home.php ?>
<h1>Home</h1>
```

## View contract

The actions render these views, so a frontend provides all of them. The names and the parameters are a contract: a
rename, a new view or a removed one is a breaking change.

| View           | Parameters                                                 |
| -------------- | ---------------------------------------------------------- |
| `site/about`   | None.                                                      |
| `site/contact` | `ContactForm $model`.                                      |
| `site/error`   | `Throwable $exception`, `string $message`, `string $name`. |
| `site/home`    | None.                                                      |

With `PhpViewRenderer`, each view is `resources/views/<name>.php`, and `resources/views/layouts/main.php` is the layout:
it receives `string $content` and may include any other file. The directory is the `viewPath` of the application, which
`config/web.php` sets.

The layout only draws. What it shows is decided in `src/`, so every frontend has the same entries and rules without
copying them:

- `app\usecases\shared\view\Navigation::items($user)` returns the label and route of every entry the visitor may follow.
  An account entry is in the list only when an extension [declares its route](configuration.md#account-links).
- `Navigation::canLogout($user)` tells whether to offer the logout form, which posts to
  `Navigation::accountRoutes()->logout` with the CSRF token. It is `false` for a guest, and for everyone while no logout
  route is declared.
- `Navigation::accountRoutes()` returns the `index`, `login`, `logout` and `signup` routes, each `null` while no
  extension declares it. A layout that draws a link outside of `items()` checks the route first, and never writes
  `/account/login` itself.
- `app\usecases\shared\view\FlashMessages::collect($session)` returns the pending messages grouped as `success`, `error`
  and `errors` (the validation messages of a form).

The pages of an extension, such as the account forms, belong to the extension and are not part of this contract.

## Replace the renderer

Standalone actions depend on `app\usecases\shared\view\ViewRendererInterface`, not directly on Yii PHP views. A consumer
can implement that interface for another response strategy and change the DI binding in a file of its own, such as
`config/extensions/frontend.php`:

```php
use app\presentation\ApplicationViewRenderer;
use app\usecases\shared\view\ViewRendererInterface;

return [
    'container' => [
        'definitions' => [
            ViewRendererInterface::class => ApplicationViewRenderer::class,
        ],
    ],
];
```

The interface accepts route-qualified names such as `site/about` and `site/contact`, an associative parameter array, and
returns either a string or `yii\web\Response`. Business workflows, redirects, validation, and access rules remain in the
standalone actions.

The error action renders `site/error` through the bound renderer for every request, AJAX requests included, with the
parameters listed in the view contract. A replacement renderer therefore decides how its client receives an error, and
has to accept `site/error` for any request. The bundled `PhpViewRenderer` answers `site/error` for an AJAX request
(`X-Requested-With: XMLHttpRequest`) with the plain-text summary `<name>: <message>`, for example
`Not Found (#404): Page not found.`, without template or layout; it renders every other view, and `site/error` for any
other request, inside the layout. A replacement renderer that wants the same answer for AJAX requests implements it.

## Compose another scaffold provider

A separate provider can contribute a complete presentation layer. Declare it after `starter` so it has precedence for
overlapping destinations:

```json
{
    "require": {
        "yii2-framework/starter": "^0.2",
        "vendor/application-presentation": "^1.0"
    },
    "extra": {
        "scaffold": {
            "allowed-packages": [
                "yii2-framework/starter",
                "vendor/application-presentation"
            ]
        }
    }
}
```

A frontend provider ships views and assets, and may bind a renderer. It should avoid duplicating the validation, mail
and routing logic already owned by `src/usecases/`.

Consult the [scaffold provider documentation][providers] before publishing an additional provider.

## Next steps

- [Installation guide](installation.md)
- [Configuration reference](configuration.md)
- [Scaffold workflow](scaffold.md)
- [Dependency policy](dependencies.md)
- [Testing and quality](testing.md)

[frontend]: https://github.com/yii2-framework/starter-frontend
[providers]: https://github.com/php-forge/scaffold/blob/main/docs/providers.md
