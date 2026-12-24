# Configuration reference

All configuration files copied to consumers use scaffold `preserve` mode. They are created when missing and are not
overwritten by later provider updates.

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
peak would otherwise be the highest value since the process started; with the reset, `memory_get_peak_usage()` reports
the peak of the current request.

## Application parameters

`config/params.php` is loaded by the web and console applications.

| Key                   | Default                  | Purpose                                                                       |
| --------------------- | ------------------------ | ----------------------------------------------------------------------------- |
| `adminEmail`          | `admin@example.com`      | Recipient for contact messages.                                               |
| `cookieValidationKey` | Generated during install | Secret used to sign request cookies. `config/web.php` rejects an empty value. |
| `senderEmail`         | `noreply@example.com`    | Sender address for application mail.                                          |
| `senderName`          | `Example.com mailer`     | Sender display name for application mail.                                     |
| `supportEmail`        | `support@example.com`    | Support address a frontend shows to visitors.                                 |

## Web application

`config/web.php` configures:

- `actionNamespace` as `app\usecases`, allowing routes such as `site/home` to resolve standalone action classes.
- `user.identityClass` as `app\usecases\shared\identity\GuestIdentity`, which finds no identity: every visitor is a
  guest, and an access filter that needs a signed-in visitor answers `403`.
- `site/error` as the standalone error action, which renders every error, AJAX requests included, through the bound view
  renderer.
- pretty URLs without the entry-script name.
- CSRF validation and a required cookie validation key.
- `ViewRendererInterface` with the bundled `PhpViewRenderer` implementation.
- `MailerInterface` as a singleton Symfony Mailer adapter, whose templates and layouts live under `resources/mail`.

The default mailer uses file transport and writes messages below `runtime/`. Replace that development setting with a
real transport before production.

It configures no accounts, no authorization manager and no debugger. Each of them is an extension that arrives with a
file of its own.

### Extension points

An extension is configured by one file for the web application, `config/extensions/<name>.php`; nobody edits
`config/web.php` for it. The file returns a partial Yii configuration with any section the extension needs:

```php
use app\modules\api\Module;
use app\usecases\shared\view\AccountRoutes;

return [
    'bootstrap' => ['api'],
    'components' => [
        'user' => ['loginUrl' => ['/account/login']],
    ],
    'container' => [
        'definitions' => [
            AccountRoutes::class => ['login' => '/account/login', 'logout' => '/account/logout'],
        ],
    ],
    'modules' => [
        'api' => ['class' => Module::class],
    ],
];
```

- The files are merged in file name order, over `config/web.php`, with `yii\helpers\ArrayHelper::merge()`: the items of
  a list, such as `bootstrap`, are appended, and a value with a key replaces the earlier one.
- `new yii\helpers\ReplaceArrayValue([...])` replaces a list instead of adding to it, for example the `loginUrl` another
  file set, and `new yii\helpers\UnsetArrayValue()` removes an entry.
- A file that does not return an array stops the application with an `InvalidArgumentException` that names it.
- The variables of a file stay in it: it does not see the ones of `config/web.php` and cannot change them. A file that
  needs a parameter reads `config/params.php` itself.
- The directory is optional, and the starter ships none. A scaffold layer adds its file there, so no layer ships a
  second `config/web.php`.
- The module with the ID `debug` and its `bootstrap` entry are removed unless `YII_ENV` is `dev`, whatever a file
  declares, so the debugger does not run in production. The rule goes by that ID: keep it for the debugger.
- These files apply to the web application only; the console application has [its own](#console-extension-points).

### Account links

The properties of `app\usecases\shared\view\AccountRoutes` are the only place that tells the navigation where the
account pages are. Each one is `null` by default, and the navigation shows an entry only when its route is declared, as
in the example above:

| Property          | Entry                                                                         |
| ----------------- | ----------------------------------------------------------------------------- |
| `index`           | The account list, for signed-in visitors who hold `indexPermission`.          |
| `indexPermission` | The permission the account list requires; without one the entry is not shown. |
| `login`           | The sign-in page, for guests.                                                 |
| `logout`          | The sign-out form of a signed-in visitor, sent as `POST`.                     |
| `signup`          | The registration page, for guests.                                            |

The page a guest is redirected to is a setting of the `user` component, `loginUrl`. The permission is checked with the
`authManager` component, which the file of the extension declares too.

## Console application

`config/console.php` provides:

- `app\commands` as the controller namespace, and `src/commands/` as the directory whose commands `./yii` lists.
- `app\migrations` as the migration namespace, in `src/migrations/`. The starter ships no migration;
  `./yii migrate/create 'app\migrations\CreateNoteTable'` creates the directory with the first one.
- the same database, cache, and parameter configuration used by the web application.
- `./yii serve` with `public/` as its document root.

### Console extension points

The console application is extended in the same way and with the same merge rules, by one file of its own:
`config/console/extensions/<name>.php`. An extension that brings a command and a migration returns:

```php
use vendor\package\console\ReportController;

return [
    'controllerMap' => [
        'migrate' => [
            'migrationNamespaces' => ['vendor\package\migrations'],
        ],
        'report' => ReportController::class,
    ],
];
```

The namespace is appended to the list, after `app\migrations`, so `./yii migrate` applies the migrations of both.

## Test application

`config/test.php` is isolated from the normal application configuration. It disables CSRF for test requests, captures
mail through file transport, and binds the same PHP view renderer used by the application, which reads the stand-in
views of `tests/support/data/views/`.

`public/index-test.php` is fail-closed: it returns `404` unless the process environment contains `YII_ENV=test`, and it
then accepts only loopback clients. These test files are excluded from consumer scaffolds; they exist only for this
package's test suite.

## Mail and views

The two layouts under `resources/mail/layouts/` wrap the mail templates an application or an extension composes; the
contact page sends plain text and needs none. They use `replace` mode: an unmodified file receives provider updates; a
consumer-modified file is skipped. Use `scaffold eject` when the application should own a file permanently.

The page templates under `resources/views/` come from a [frontend layer](frontend-overlays.md).

## Production checklist

- [ ] Set `YII_ENV=prod`; `public/index.php` otherwise defaults to the development environment.
- [ ] Use a generated, private `cookieValidationKey`.
- [ ] Configure a production database and restrict its credentials.
- [ ] Replace file mail transport with the required production transport.
- [ ] Set valid administrator, sender, and support email addresses.
- [ ] Add application-specific rate limits and abuse controls to public form endpoints.
- [ ] Review the settings each file under `config/extensions/` brings.
- [ ] Keep `runtime/` and `public/assets/` writable only by the required service account.
- [ ] Run migrations, tests, static analysis, and `composer audit` during deployment validation.

## Next steps

- [Installation guide](installation.md)
- [Scaffold workflow](scaffold.md)
- [Presentation customization](frontend-overlays.md)
- [Dependency policy](dependencies.md)
- [Testing and quality](testing.md)
