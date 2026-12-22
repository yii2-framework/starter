# Presentation customization

`starter` includes a complete PHP presentation layer:

- `PhpViewRenderer` resolves route-qualified templates below `resources/views/`.
- `resources/views/layouts/main.php` supplies the document layout and partials.
- site and user views generate semantic HTML through UI Awesome components.
- `YiiFormModel` adapts Yii model metadata and validation errors to the field components.

No CSS framework, JavaScript runtime, or asset build pipeline is imposed. A consumer can style the semantic markup, take
ownership of individual views, or replace the renderer.

## Customize the bundled PHP views

Edit a file below `resources/views/` for application-specific markup. These files use scaffold `replace` mode:

- unmodified files can receive provider updates;
- modified files are detected and skipped;
- ejected files are no longer tracked.

Review and take ownership of a view explicitly:

```bash
vendor/bin/scaffold diff resources/views/site/home.php
vendor/bin/scaffold eject resources/views/site/home.php --yes
```

Add styles and scripts through an application-owned asset bundle or build pipeline. The base package does not assume a
specific frontend framework.

## View contract

A presentation layer overrides a template by shipping a file with the same path, so the paths below are a contract: a
rename, a new template or a removed one is a breaking change, and a test in this package fails until it is made on
purpose.

| View                             | Parameters                                                     |
| -------------------------------- | -------------------------------------------------------------- |
| `site/about`                     | None.                                                          |
| `site/contact`                   | `ContactForm $model`.                                          |
| `site/error`                     | `Throwable $exception`, `string $message`, `string $name`.     |
| `site/home`                      | None.                                                          |
| `user/index`                     | `ActiveDataProvider $dataProvider`, `UserSearch $searchModel`. |
| `user/login`                     | `LoginForm $model`.                                            |
| `user/request-password-reset`    | `PasswordResetRequestForm $model`.                             |
| `user/resend-verification-email` | `ResendVerificationEmailForm $model`.                          |
| `user/reset-password`            | `ResetPasswordForm $model`, `string $token`.                   |
| `user/signup`                    | `SignupForm $model`.                                           |
| `user/verify-email`              | `VerifyEmailForm $model`, `string $token`.                     |

Each view is `resources/views/<name>.php`. The layout is made of four files below `resources/views/layouts/`:

| File                   | Role                                                                              |
| ---------------------- | --------------------------------------------------------------------------------- |
| `main.php`             | Document skeleton; receives `string $content` and includes the three files below. |
| `head.php`             | `<head>`: charset, viewport, title and the assets registered in the view.         |
| `component/menu.php`   | Main navigation and the logout form.                                              |
| `component/alerts.php` | Flash messages.                                                                   |

The two components only draw. What they show is decided in `src/`, so a layer that replaces them keeps the same entries
and rules without copying them:

- `app\usecases\shared\view\Navigation::items($user)` returns the label and route of every entry the visitor may follow,
  and `Navigation::canLogout($user)` whether to offer the logout form, which posts to
  `Navigation::accountRoutes()->logout` with the CSRF token.
- `Navigation::accountRoutes()` returns the `index`, `login`, `logout` and `signup` routes. Read them from there instead
  of writing `/user/login`: a layer can [point them at another module](configuration.md#extension-points).
- `app\usecases\shared\view\FlashMessages::collect($session)` returns the pending messages grouped as `success`, `error`
  and `errors` (the validation messages of a form).

The mail templates below `resources/mail/` (`emailVerify-*`, `passwordResetToken-*` and their two layouts) are part of
the same contract.

## Replace the renderer

Standalone actions depend on `app\usecases\shared\view\ViewRendererInterface`, not directly on Yii PHP views. A consumer
can implement that interface for another response strategy and change the DI binding in `config/web.php`:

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

The interface accepts route-qualified names such as `site/about` and `user/login`, an associative parameter array, and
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
        "yii2-framework/starter": "^0.1",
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

An alternate provider may replace views, add assets, and bind a renderer. It should avoid duplicating authentication,
mail, persistence, and routing logic already owned by `src/usecases/`.

Consult the [scaffold provider documentation][providers] before publishing an additional provider.

## Next steps

- [Installation guide](installation.md)
- [Configuration reference](configuration.md)
- [Scaffold workflow](scaffold.md)
- [Dependency policy](dependencies.md)
- [Testing and quality](testing.md)

[providers]: https://github.com/php-forge/scaffold/blob/main/docs/providers.md
