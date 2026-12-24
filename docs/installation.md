# Installation guide

This guide creates a new Yii2 application from `yii2-framework/starter`. The starter is the base of an application, not
a complete one: it ships no pages and no accounts. A frontend layer brings the pages, and each extension arrives as a
layer with one configuration file.

## Requirements

- PHP `8.3` or later with ctype support, the extensions required by Yii, and the selected database driver. On PHP 8.6
  add `--ignore-platform-req=php` to the Composer commands: `ezyang/htmlpurifier` 4.19, required by Yii 22.0, allows PHP
  up to 8.5.
- Composer `2.10` or later.
- SQLite for the default database configuration, or another Yii-supported database configured before migration.

The package is a scaffold provider. The scaffold plugin copies application files into the project root; the copied files
are not hidden behind a framework installer or generator.

## 1. Create `composer.json`

Create an empty directory and add this root package manifest:

```json
{
    "name": "my-company/my-app",
    "type": "project",
    "description": "A Yii2 application based on yii2-framework/starter.",
    "license": "proprietary",
    "minimum-stability": "dev",
    "prefer-stable": true,
    "require": {
        "php": ">=8.3",
        "yii2-framework/starter": "^0.2"
    },
    "autoload": {
        "psr-4": {
            "app\\": "src"
        }
    },
    "extra": {
        "scaffold": {
            "allowed-packages": [
                "yii2-framework/starter"
            ]
        },
        "yii\\composer\\Installer::postCreateProject": {
            "setPermission": [
                {
                    "runtime": "0775",
                    "public/assets": "0775",
                    "yii": "0755"
                }
            ]
        },
        "yii\\composer\\Installer::postInstall": {
            "generateCookieValidationKey": [
                "config/params.php"
            ]
        }
    },
    "config": {
        "allow-plugins": {
            "php-forge/scaffold": true,
            "yiisoft/yii2-composer": true
        }
    },
    "scripts": {
        "post-create-project-cmd": [
            "yii\\composer\\Installer::postCreateProject",
            "yii\\composer\\Installer::postInstall"
        ],
        "post-install-cmd": [
            "yii\\composer\\Installer::postInstall"
        ],
        "post-update-cmd": [
            "yii\\composer\\Installer::postInstall"
        ]
    }
}
```

Important entries:

| Entry                                    | Reason                                                                                                                           |
| ---------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| `minimum-stability` and `prefer-stable`  | The application and Yii constraints currently resolve development branches while preferring stable transitive packages.          |
| `autoload.psr-4.app\\`                   | Loads the scaffolded classes from the root `src/` directory. The provider does not autoload its own copy under `vendor/`.        |
| `allow-plugins` for `php-forge/scaffold` | The starter requires the scaffold plugin, so the project does not name it or its version; the project only authorizes it to run. |
| `extra.scaffold.allowed-packages`        | Explicitly authorizes this provider to write into the project root.                                                              |
| `allow-plugins`                          | Explicitly authorizes the scaffold and Yii Composer plugins.                                                                     |
| Yii installer callbacks                  | Set initial permissions and generate a non-empty cookie validation key.                                                          |

## 2. Install dependencies and apply the scaffold

```bash
composer install
```

The first install creates `src/`, `config/`, `resources/`, `public/`, `runtime/`, `yii`, and `scaffold-lock.json`.

Inspect the result:

```bash
vendor/bin/scaffold providers
vendor/bin/scaffold status
```

Commit `composer.lock` and `scaffold-lock.json` in the consumer application. They lock dependency resolution and
scaffold state independently.

When no lock file exists, `composer install` resolves dependencies through the update lifecycle. The `post-update-cmd`
callback therefore generates the cookie validation key on the first install; `post-install-cmd` covers later locked
installs. The callback leaves an existing non-empty key unchanged.

## 3. Add a frontend

The actions render views that the starter does not ship. Add a frontend layer, for example the Bootstrap one:

```bash
composer require yii2-framework/starter-frontend
vendor/bin/scaffold add yii2-framework/starter-frontend --layer=bootstrap --yes
composer update
```

Or write the [views of the contract](frontend-overlays.md#write-the-views-yourself) in the project. Other layers are
added [in the same way](scaffold.md#adding-a-layer).

## 4. Configure the application

1. Confirm that `cookieValidationKey` in `config/params.php` is non-empty.
2. Choose the database in `config/db.php`. The default is SQLite, in `runtime/db.sqlite`.
3. Configure mail delivery if the application must send real messages.

The configuration files use scaffold `preserve` mode, so subsequent installs do not overwrite these values.

The starter ships no migration. Once the project or a layer adds one, apply it with:

```bash
./yii migrate
```

## 5. Start a local server

```bash
php -S localhost:8080 -t public public/router.php
```

Alternatively:

```bash
./yii serve --router=public/router.php
```

The router sends application requests to `public/index.php` and lets the PHP server return existing static files.

## Next steps

- [Configuration reference](configuration.md)
- [Scaffold workflow](scaffold.md)
- [Presentation customization](frontend-overlays.md)
- [Dependency policy](dependencies.md)
- [Testing and quality](testing.md)
