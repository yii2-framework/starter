<!-- markdownlint-disable MD041 -->
<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_dark.svg">
        <source media="(prefers-color-scheme: light)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg">
        <img src="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg" alt="Yii Framework" width="80%">
    </picture>
    <h1 align="center">Starter</h1>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/yii2-framework/starter/actions/workflows/build.yml">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-framework/starter/build.yml?style=for-the-badge&logo=github&label=Build" alt="Build">
    </a>
    <a href="https://codecov.io/github/yii2-framework/starter" target="_blank">
        <img src="https://img.shields.io/codecov/c/github/yii2-framework/starter.svg?style=for-the-badge&logo=codecov&logoColor=white&label=Coverage" alt="Coverage">
    </a>
    <a href="https://github.com/yii2-framework/starter/actions/workflows/static.yml">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-framework/starter/static.yml?style=for-the-badge&logo=github&label=PHPStan" alt="PHPStan">
    </a>
</p>

`yii2-framework/starter` is the minimal base of a Yii2 application: standalone web actions, a contact page with mail,
console tooling, a prepared SQLite connection, and secure web entry points. Everything else, such as the pages, the
accounts or the debugger, arrives as a layer, and the application configures itself from the files the layers bring.

<picture>
    <source media="(max-width: 767px)" srcset="https://raw.githubusercontent.com/yii2-framework/starter/main/docs/svgs/features-mobile.svg">
    <img src="https://raw.githubusercontent.com/yii2-framework/starter/main/docs/svgs/features.svg" alt="Feature overview" style="width: 100%;">
</picture>

## How it works

This package has Composer type `yii2-scaffold`. The [`php-forge/scaffold`][scaffold] plugin copies the paths declared in
`scaffold.json` into the consumer project. The resulting files belong to the consumer and can be inspected, customized,
or ejected from scaffold tracking.

The scaffold distinguishes between two modes used by this provider:

- `replace`: updates an unmodified file and skips a file changed by the consumer.
- `preserve`: creates a missing file but never overwrites an existing one.

See the [scaffold workflow](https://github.com/yii2-framework/starter/blob/main/docs/scaffold.md) for update and
ownership commands.

## Requirements

- PHP `>=8.3`. On PHP 8.6 add `--ignore-platform-req=php` to the Composer commands until `ezyang/htmlpurifier`, a
  requirement of Yii 22.0, allows it.
- Composer `^2.10`.
- Yii `^22.0@dev`.
- The scaffold plugin `^0.7.2`, which this package requires; the project only allows it to run.

## Quick start

The [installer](https://github.com/yii2-framework/installer) creates a project from this package with one command and
offers the layers of [`yii2-framework/starter-frontend`](https://github.com/yii2-framework/starter-frontend) and
[`yii2-framework/starter-runtime`](https://github.com/yii2-framework/starter-runtime). On Linux x86-64 its binary
contains PHP and Composer:

```bash
curl -fsSL https://raw.githubusercontent.com/yii2-framework/installer/main/install.sh | sh
yii-installer new my-app
```

To write the project by hand instead, create an empty project directory with this `composer.json`:

```json
{
    "name": "my-company/my-app",
    "type": "project",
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

Install it, add the pages with a frontend layer, and start the application:

```bash
composer install
composer require yii2-framework/starter-frontend
vendor/bin/scaffold add yii2-framework/starter-frontend --layer=bootstrap --yes
composer update
php -S localhost:8080 -t public public/router.php
```

Open `http://localhost:8080`. Without a frontend layer the project has no views, and every page answers with an error.

## What is included

```text
src/
├── commands/                 Console command example
└── usecases/
    ├── shared/               CSRF filter, guest identity, navigation, flash messages, and view renderer
    └── site/                 Home, about, contact, and error actions
config/                       Web, console, database, and application parameters
resources/mail/layouts/       HTML and text mail layouts
public/                       Web entry point, router, images, and asset directory
runtime/.gitignore            Runtime directory placeholder
yii                           Console entry point
```

It is not a complete application on its own:

- The pages come from a frontend layer, or from the project. See
  [presentation customization](https://github.com/yii2-framework/starter/blob/main/docs/frontend-overlays.md).
- An extension comes with one file for the web, `config/extensions/<name>.php`, and one for the console,
  `config/console/extensions/<name>.php`. The starter merges the files it finds, so nobody edits `config/web.php`. See
  [extension points](https://github.com/yii2-framework/starter/blob/main/docs/configuration.md#extension-points).

## Security before deployment

The default SQLite database and file-based mail transport are development conveniences. Complete the
[production checklist](https://github.com/yii2-framework/starter/blob/main/docs/configuration.md#production-checklist)
before exposing a generated application.

## Documentation

Practical guides for installing, configuring, updating and testing an application generated from this scaffold.

- 📚 [Installation guide](https://github.com/yii2-framework/starter/blob/main/docs/installation.md)
- ⚙️ [Configuration reference](https://github.com/yii2-framework/starter/blob/main/docs/configuration.md)
- 🧱 [Scaffold workflow](https://github.com/yii2-framework/starter/blob/main/docs/scaffold.md)
- 🎨 [Presentation customization](https://github.com/yii2-framework/starter/blob/main/docs/frontend-overlays.md)
- 📦 [Dependency policy](https://github.com/yii2-framework/starter/blob/main/docs/dependencies.md)
- 🧪 [Testing and quality](https://github.com/yii2-framework/starter/blob/main/docs/testing.md)

## AI assistance

AI agents: read the [documentation index](https://yii2-framework.github.io/docs/llms.txt) and fetch the Markdown version
of a page by appending `index.md` to its URL. The
[AI agents guide](https://yii2-framework.github.io/docs/project/ai-agents/) covers skill installation, client setup and
verification.

- 🤖 [`yii2-framework-starter` skill](https://github.com/yii2-framework/starter/blob/main/docs/agents.md): adopting and
  updating the scaffold, copied-file ownership, and adding extensions and a presentation layer.
- 🧭 [`yii2-framework` skill](https://yii2-framework.github.io/docs/guide/skills/yii2-framework/): Yii 22.0 application
  conventions.

The hosted documentation covers Yii 22.0. If it does not match the installed revision or is unavailable, use the
[repository guides](#documentation), the [skill source](skills/yii2-framework-starter/SKILL.md), the source PHPDoc and
the [changelog](CHANGELOG.md).

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.3-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.3/en.php)
[![Yii 22.0.x](https://img.shields.io/badge/22.0.x-0073AA.svg?style=for-the-badge&logo=yii&logoColor=white)](https://github.com/yiisoft/yii2/tree/22.0)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/yii2-framework/starter/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/yii2-framework/starter/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/yii2-framework/starter/actions/workflows/quality.yml)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/yii2-framework/starter/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/yii2-framework/starter)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/yii2-framework/starter/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/yii2-framework/starter/actions/workflows/security.yml)

## Built with AI

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-D97757.svg?style=for-the-badge&logo=claude&logoColor=white)](https://claude.com/claude-code)
[![Built with Codex](https://img.shields.io/badge/Built%20with-Codex-10A37F.svg?style=for-the-badge&logo=openaigym&logoColor=white)](https://openai.com/codex)
[![Reviewed by CodeRabbit](https://img.shields.io/badge/Reviewed%20by-CodeRabbit-FF570A.svg?style=for-the-badge&logo=coderabbit&logoColor=white)](https://www.coderabbit.ai)

## License

This package is released under the [BSD 3-Clause License](LICENSE).

[scaffold]: https://github.com/php-forge/scaffold
