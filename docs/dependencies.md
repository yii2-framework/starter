# Dependency policy

Dependencies are divided by whether generated applications need them at runtime or only this provider repository needs
them for development.

## Runtime dependencies

| Package group                | Purpose                                                                                                                                                                         |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `php-forge/scaffold`         | Composer plugin that applies this provider and its layers to a project and provides `vendor/bin/scaffold`. Required here so a project names neither the plugin nor its version. |
| `yiisoft/yii2`               | Web and console application framework, standalone actions, Active Record, validation, and dependency injection.                                                                 |
| `yiisoft/yii2-symfonymailer` | Mailer implementation used by the contact page.                                                                                                                                 |

A package that only an extension needs, such as the debugger or the accounts, is not required here: the layer that
configures it brings the requirement.

Direct requirements are retained when the repository references their public symbols. This avoids relying on a
transitive dependency that could disappear from another package's implementation details.

## Development dependencies

| Package group                                                                  | Purpose                                                                                   |
| ------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------- |
| Codeception core, modules, and Verify                                          | Unit and acceptance tests, Yii integration, filesystem assertions, and fluent assertions. |
| `maglnet/composer-require-checker`                                             | Detects missing direct runtime requirements.                                              |
| `php-forge/baseline` and `php-forge/coding-standard`                           | Shared repository files, ECS rules, and Rector configuration.                             |
| PHPStan core, extension installer, strict rules, and `yii2-extensions/phpstan` | Maximum-level static analysis with Yii-aware types.                                       |

`codeception/lib-innerbrowser` is intentionally not declared directly. The repository does not reference its API, and
`codeception/module-yii2` already supplies it transitively for the test environment.

## Compatibility constraints

- PHP `>=8.3` is the supported floor and must remain compatible with the CI matrix.
- Yii currently uses the `^22.0@dev` development line.
- The scaffold plugin is required at `^0.7.2`, where a provider puts its layers in groups and a group can take several
  layers.
- `maglnet/composer-require-checker` is intentionally constrained to `~4.17.0`. This is the newest reviewed line that
  preserves the PHP 8.3 floor without adding an `ext-sodium` platform requirement. Reassess the pin when the platform
  matrix changes.

Constraints should not be widened or upgraded solely to silence `composer outdated`. Verify minimum PHP support,
required extensions, and the full test matrix first.

## Audit commands

Run the following after changing dependencies and during regular maintenance:

```bash
composer validate --strict
composer check-platform-reqs
composer audit
composer outdated --direct
composer licenses
composer check-dependencies
```

Interpret the results separately:

- `audit` reports known advisories and abandoned packages for the resolved dependency graph.
- `outdated --direct` identifies available releases but does not establish compatibility.
- `licenses` exposes the full transitive license set for legal review.
- `check-dependencies` finds symbols used without a corresponding direct runtime declaration. Its configuration scans
  `src/`, production configuration, entry points, mail layouts, and the console entry point, because the package has no
  `autoload` section for the tool to read. Provider-only test configuration remains covered by PHPStan and the test
  suite.

## Lock-file policy

This provider repository does not commit `composer.lock`, which allows CI to test the supported constraint range.
Consumer applications should commit their own `composer.lock` because they deploy a concrete dependency graph.

## License review

The currently resolved graph contains `ezyang/htmlpurifier` under `LGPL-2.1-or-later` through Yii. All other currently
resolved packages report MIT or BSD 3-Clause metadata. Consumers must run `composer licenses` against their own lock
file and perform the legal review appropriate to how the application is distributed; Composer metadata is not legal
advice.

## Next steps

- [Installation guide](installation.md)
- [Configuration reference](configuration.md)
- [Scaffold workflow](scaffold.md)
- [Presentation customization](frontend-overlays.md)
- [Testing and quality](testing.md)
