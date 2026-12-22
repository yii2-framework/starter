# Configuration reference

All configuration and RBAC files copied to consumers use scaffold `preserve` mode. They are created when missing and are
not overwritten by later provider updates.

## Database configuration

`config/db.php` defaults to SQLite:

```php
return [
    'class' => \yii\db\Connection::class,
    'dsn' => 'sqlite:' . dirname(__DIR__) . '/runtime/db.sqlite',
    'attributes' => [PDO::ATTR_TIMEOUT => 10],
    'on afterOpen' => static function (\yii\base\Event $event): void { /* WAL and foreign keys for SQLite */ },
];
```

The file prepares SQLite for several PHP processes that read and write the same database, such as PHP-FPM children or
worker runtimes:

- `PDO::ATTR_TIMEOUT` makes a connection wait up to 10 seconds for a lock held by another process instead of failing
  with `database is locked`.
- The `afterOpen` handler switches the database to write-ahead logging (`PRAGMA journal_mode = WAL`) with
  `PRAGMA synchronous = NORMAL`, so readers continue while one process writes. The mode is stored in the database file,
  and SQLite creates `db.sqlite-wal` and `db.sqlite-shm` next to it, so `runtime/` must be writable.
- The same handler runs `PRAGMA foreign_keys = ON`: SQLite does not enforce foreign keys unless each connection asks for
  it.
- The handler runs only for the `sqlite` driver; with another DSN it does nothing and can be removed.

Configure the `dsn`, credentials, and driver options required by the target database. Both the web and console
applications use this file, so migrations and web requests share the same connection.

`config/db.php` uses scaffold `preserve` mode: an existing project keeps its own file, so copy these settings by hand to
get them.

The provider-only `config/test_db.php` uses a separate SQLite database at `tests/support/data/test.sqlite`.

## Logging

`config/web.php` and `config/console.php` write `error` and `warning` messages to `runtime/logs/app.log`. Yii appends
the request context to each message, and by default that context holds `$_GET`, `$_POST`, `$_FILES`, `$_COOKIE`,
`$_SESSION` and `$_SERVER`. Both files narrow it with `logVars`:

- The web target logs only `$_SERVER['REQUEST_METHOD']` and `$_SERVER['HTTP_USER_AGENT']`. Submitted values such as
  passwords, cookies, the session and the request URI, which can carry a reset token, stay out of the log.
- The console target logs no context: in a console command `$_SERVER` is the process environment.

Add an entry to `logVars` when you need another value, for example `'_SERVER.REMOTE_ADDR'`. Both files use scaffold
`preserve` mode: an existing project keeps its own files, so copy the `logVars` setting by hand to get it.

## Session

`config/web.php` turns on `useStrictMode` for the `session` component. PHP then accepts only session IDs it issued
itself: when a request arrives with an unknown ID, it starts a session under a new one. Without it, an attacker can hand
a visitor an ID of their choice and wait for that visitor to sign in (session fixation).

The file uses scaffold `preserve` mode: an existing project keeps its own, so add the setting by hand to get it:

```php
'session' => [
    'useStrictMode' => true,
],
```

## Peak memory per request

`config/web.php` calls `memory_reset_peak_usage()` in a `beforeRequest` handler. Under PHP-FPM every request starts a
new process state and the call changes nothing. In a process that serves several requests, such as a worker runtime, the
peak would otherwise be the highest value since the process started; with the reset, `memory_get_peak_usage()`, the
debug toolbar and the logs report the peak of the current request.

## Application parameters

`config/params.php` is loaded by the web and console applications.

| Key                                    | Default                  | Purpose                                                                         |
| -------------------------------------- | ------------------------ | ------------------------------------------------------------------------------- |
| `admin.email`                          | `admin@example.com`      | Email used by the administrator seed migration.                                 |
| `admin.password`                       | `admin`                  | Password used by the administrator seed migration. Replace it before migration. |
| `admin.username`                       | `admin`                  | Username used by the administrator seed migration.                              |
| `adminEmail`                           | `admin@example.com`      | Recipient for contact messages.                                                 |
| `cookieValidationKey`                  | Generated during install | Secret used to sign request cookies. `config/web.php` rejects an empty value.   |
| `senderEmail`                          | `noreply@example.com`    | Sender address for application mail.                                            |
| `senderName`                           | `Example.com mailer`     | Sender display name for application mail.                                       |
| `supportEmail`                         | `support@example.com`    | Support address used by account workflows.                                      |
| `user.emailVerificationTokenExpire`    | `86400`                  | Verification-token lifetime in seconds.                                         |
| `user.passwordMinLength`               | `8`                      | Minimum password length for signup and password reset.                          |
| `user.passwordResetTokenExpire`        | `3600`                   | Password-reset-token lifetime in seconds.                                       |
| `user.resendVerificationEmailCooldown` | `60`                     | Delay between verification-email resend requests, in seconds.                   |

## Web application

`config/web.php` configures:

- `actionNamespace` as `app\usecases`, allowing routes such as `site/home` to resolve standalone action classes.
- `user.identityClass` as `app\usecases\shared\user\User`.
- `yii\rbac\PhpManager` using the preserved files under `rbac/`.
- `site/error` as the standalone error action, which renders every error, AJAX requests included, through the bound view
  renderer.
- pretty URLs without the entry-script name.
- CSRF validation and a required cookie validation key.
- `ViewRendererInterface` with the bundled `PhpViewRenderer` implementation.
- `MailerInterface` as a singleton Symfony Mailer adapter using templates under `resources/mail`.

The default mailer uses file transport and writes messages below `runtime/`. Replace that development setting with a
real transport before production.

When `YII_ENV=dev`, the debug module is bootstrapped. The debug package is a runtime dependency because the shipped
configuration references its module class.

### Extension points

`config/web.php` is extended with files, not edited. Each file returns an array:

| Directory            | Joins                    | Example                                                |
| -------------------- | ------------------------ | ------------------------------------------------------ |
| `config/bootstrap/`  | the `bootstrap` list     | `[Bootstrap::class]`                                   |
| `config/components/` | the `components` section | `['user' => ['identityClass' => Identity::class]]`     |
| `config/container/`  | the `container` section  | `['definitions' => [Interface::class => Impl::class]]` |
| `config/modules/`    | the `modules` section    | `['api' => ['class' => Module::class]]`                |

- The items of a `config/bootstrap/` file are appended to the list, after the ones `config/web.php` declares: a class
  that implements `yii\base\BootstrapInterface`, a component ID or a module ID.
- The files of a directory are read in file name order. `components`, `container` and `modules` are merged key by key: a
  later file changes one key of a definition and keeps the others.
- A file that does not return an array stops the application with an `InvalidArgumentException` that names it.
- The directories are optional, and the starter ships none. A scaffold layer adds its own file there, for example a
  worker runtime that binds the PSR-17 factories in `config/container/psr.php`, so no layer ships a second
  `config/web.php`.
- `config/modules/debug.php` changes the debug module, its class included, only when `YII_ENV=dev`; in any other
  environment the `debug` module is removed whatever a file declares.
- These directories apply to the web application only; the console application has [its own](#console-extension-points).

The account links of the navigation are the properties of `app\usecases\shared\view\AccountRoutes`: `index`, `login`,
`logout` and `signup`. A file in `config/container/` points them at another module:

```php
use app\usecases\shared\view\AccountRoutes;

return [
    'definitions' => [
        AccountRoutes::class => ['login' => '/account/login', 'signup' => '/account/register'],
    ],
];
```

`user.loginUrl`, the page a guest is redirected to, is a component setting: change it in `config/components/`.

## Console application

`config/console.php` provides:

- `app\commands` as the controller namespace, and `src/commands/` as the directory whose commands `./yii` lists.
- `app\migrations` as the migration namespace.
- the same database, cache, RBAC, and parameter configuration used by the application.
- `./yii serve` with `public/` as its document root.

### Console extension points

`config/console.php` is extended in the same way, from directories of its own. Each file returns an array that is merged
key by key, in file name order:

| Directory                       | Joins                       | Example                                        |
| ------------------------------- | --------------------------- | ---------------------------------------------- |
| `config/console/aliases/`       | the `aliases` section       | `['@reports' => '/srv/reports']`               |
| `config/console/components/`    | the `components` section    | `['mailer' => ['class' => Mailer::class]]`     |
| `config/console/controllerMap/` | the `controllerMap` section | `['report' => ['class' => Controller::class]]` |

A file that adds a migration namespace to `./yii migrate` uses the namespace as the key too. Items without a key would
take the place of `app\migrations`, and of the namespaces of other files:

```php
return [
    'migrate' => [
        'migrationNamespaces' => ['vendor\package\migrations' => 'vendor\package\migrations'],
    ],
];
```

## Test application

`config/test.php` is isolated from the normal application configuration. It uses the test database, disables CSRF for
test requests, captures mail through file transport, and binds the same PHP view renderer used by the application.

`public/index-test.php` is fail-closed: it returns `404` unless the process environment contains `YII_ENV=test`, and it
then accepts only loopback clients. These test files and `config/test_db.php` are excluded from consumer scaffolds; they
exist only for this package's test suite.

## RBAC

Yii `PhpManager` reads these preserved files:

- `rbac/items.php` for roles and permissions.
- `rbac/rules.php` for serialized rule definitions.
- `rbac/assignments.php` for user assignments.

Applications may edit these files or replace the `authManager` component with another Yii RBAC backend.

## Mail and views

Mail templates under `resources/mail/` and page templates under `resources/views/` use `replace` mode. An unmodified
template receives provider updates; a consumer-modified template is skipped. Use `scaffold eject` when the application
should own a template permanently.

## Production checklist

- [ ] Set `YII_ENV=prod`; `public/index.php` otherwise defaults to the development environment.
- [ ] Use a generated, private `cookieValidationKey`.
- [ ] Replace the default administrator credentials before applying the seed migration.
- [ ] Configure a production database and restrict its credentials.
- [ ] Replace file mail transport with the required production transport.
- [ ] Set valid administrator, sender, and support email addresses.
- [ ] Add application-specific rate limits and abuse controls to public form endpoints.
- [ ] Review RBAC roles and assignments.
- [ ] Keep `runtime/` and `public/assets/` writable only by the required service account.
- [ ] Run migrations, tests, static analysis, and `composer audit` during deployment validation.

## Next steps

- [Installation guide](installation.md)
- [Scaffold workflow](scaffold.md)
- [Presentation customization](frontend-overlays.md)
- [Dependency policy](dependencies.md)
- [Testing and quality](testing.md)
