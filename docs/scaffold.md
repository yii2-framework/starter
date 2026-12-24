# Scaffold workflow

The [`php-forge/scaffold`][scaffold] Composer plugin applies this provider to a consumer project and records the result
in `scaffold-lock.json`.

## Provider manifest

The root `scaffold.json` declares the complete public file set:

```json
{
    "copy": [
        "src",
        "config",
        "resources",
        "public",
        "yii",
        "runtime/.gitignore"
    ],
    "exclude": [
        "config/test.php",
        "public/index-test.php"
    ],
    "modes": {
        "config/*.php": "preserve",
        "public/assets/.gitignore": "preserve",
        "public/images/**": "preserve",
        "runtime/.gitignore": "preserve"
    }
}
```

Only declared, non-excluded paths are copied. Provider test configuration and its test web entry point remain in this
repository alongside metadata, development configuration, documentation, and tests.

The classes under `src/` are copied, not autoloaded from `vendor/`: the `autoload` section of the consumer project maps
`app\` to its own `src/`, so a class deleted from the project no longer exists for it.

## File modes

This provider uses two modes:

| Mode       | Behavior during Composer scaffold application                                                                                                      |
| ---------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| `replace`  | Writes a missing file and updates a tracked file when its current hash still matches the lock. A consumer-modified file is skipped with a warning. |
| `preserve` | Writes only when the destination does not exist. An existing file is never overwritten by automatic application.                                   |

The preserved paths contain configuration, public images, and writable-directory placeholders. Other application code
and templates default to `replace`.

The plugin also supports `append` and `prepend`; this provider does not use them. See the upstream [file-mode
reference][modes] for their contracts.

### What to expect from an update

| Paths                                               | Mode       | After `composer update`                                                                   |
| --------------------------------------------------- | ---------- | ----------------------------------------------------------------------------------------- |
| `src/**`, `resources/**`, `public/index.php`, `yii` | `replace`  | Updated while you have not edited the file. An edited file is skipped and reported.       |
| `config/*.php`, `public/images/**`                  | `preserve` | Never updated. A fix to one of them arrives as a note in the changelog, to apply by hand. |

- Editing a `replace` file is a decision to maintain it: from then on it stops receiving fixes, and
  `vendor/bin/scaffold status` reports it as `modified`, or as `conflict` once the provider changes it too. Run
  `vendor/bin/scaffold diff <file>` to see what you are missing, `reapply <file> --force` to take the provider version
  back, or `eject <file> --yes` to keep yours for good.
- The plugin does not merge a provider change into a file you edited.
- A `preserve` file you edited does not fail `vendor/bin/scaffold status --exit-code`; `config/params.php` is edited
  from the first install, because the Yii installer writes the cookie validation key into it.

### Updating an application created with `0.1`

Version `0.2` reads the configuration of extensions from `config/extensions/` and `config/console/extensions/`. An
application created with `0.1` keeps its own `config/web.php` and `config/console.php`, which are `preserve` files and
still read the old section directories, so the files a layer adds stay unread until both are taken again:

```bash
composer require yii2-framework/starter:^0.2
vendor/bin/scaffold diff config/web.php                  # shows your changes, to apply them again afterwards
vendor/bin/scaffold diff config/console.php
vendor/bin/scaffold reapply config/web.php --force
vendor/bin/scaffold reapply config/console.php --force
vendor/bin/scaffold prune                                # lists the files that no package ships anymore
vendor/bin/scaffold prune --force
```

- Apply your own settings again from the two `diff` outputs. `config/params.php` is not touched, so the cookie
  validation key stays.
- A file of your own in `config/bootstrap/`, `config/container/` or `config/modules/`, the three directories `0.1` read
  for the web application, is not read anymore and is in neither `diff`. Move each one to `config/extensions/<name>.php`
  and return its array under the key of its section: `return ['modules' => [...]];` for a file that was in
  `config/modules/`. The console application of `0.1` read no such directory.
- The merge of `container` and `modules` changed with the move; the one of `bootstrap` did not, its items were and are
  appended. Inside the other two, `0.1` replaced the items of a list by position and `0.2` appends them, as Yii's
  `ArrayHelper::merge()` does. Where a moved file repeats such a list that another file or `config/web.php` also
  declares, check the result, and wrap the list in `new yii\helpers\ReplaceArrayValue([...])` to replace it whole; see
  [Extension points](configuration.md#extension-points). Do not wrap a `bootstrap` list: it would drop the entries the
  base declares.
- Between the first command and the two `reapply`, the pages fail: the old `config/web.php` names classes that are gone.
- `prune --force` deletes the account pages, model, migrations and views of `0.1` you did not edit; the `user` table
  stays. Accounts and the debugger now come from layers, and the pages from a frontend layer: update those packages in
  the same `composer require`.

## Lock file

`scaffold-lock.json` records each destination, provider, source path, mode, and content hash. Consumer applications
should commit it next to `composer.lock`.

The two lock files serve different purposes:

- `composer.lock` fixes dependency versions.
- `scaffold-lock.json` fixes copied-file ownership and detects local drift.

## Inspection commands

```bash
vendor/bin/scaffold providers
vendor/bin/scaffold status
vendor/bin/scaffold diff src/usecases/site/ContactAction.php
```

`status` reports each tracked path with a state such as `synced`, `modified`, `outdated`, `conflict`, `missing` or
`orphan`; the upstream [console reference][console] defines all of them. `diff` shows what applying the provider would
change in a destination.

## Reapply or take ownership

Force a tracked file back to the provider version:

```bash
vendor/bin/scaffold reapply src/usecases/site/ContactAction.php --force
```

Without `--force`, reapply skips consumer-modified `replace` files. A `preserve` file also requires `--force` before an
existing destination can be overwritten.

Stop tracking a file without deleting it:

```bash
vendor/bin/scaffold eject src/usecases/site/HomeAction.php --yes
```

After ejection, the application owns the file and future provider operations do not update it.

## Provider updates

Use this sequence after changing the provider constraint:

```bash
composer update yii2-framework/starter php-forge/scaffold --with-dependencies
vendor/bin/scaffold status
```

Review every warning and diff before forcing a file. Do not overwrite application modifications merely to make status
output clean.

## Adding a layer

A layer is another scaffold provider that adds to this one. It declares `extends` on `yii2-framework/starter`, so it is
applied after it wherever the project lists it. There are two kinds:

- a frontend layer owns the pages of one UI technology; the starter ships none, so a complete application has one. The
  [view contract](frontend-overlays.md#view-contract) lists what it provides;
- any other layer only wires a package: it brings the Composer requirement and one configuration file per application,
  `config/extensions/<name>.php` for the web and `config/console/extensions/<name>.php` for the console, which the
  starter [merges by itself](configuration.md#extension-points). The code stays in `vendor/`.

Require it and add it:

```bash
composer require vendor/application-layer
vendor/bin/scaffold add vendor/application-layer        # shows what changes in composer.json
vendor/bin/scaffold add vendor/application-layer --yes  # applies it and writes the files
```

`vendor/bin/scaffold remove vendor/application-layer --yes` takes it out again: the files only the layer shipped stay on
disk as orphans, and its configuration stays active, until `vendor/bin/scaffold prune --force`.

## Layer packages

`layers.json`, in the root of this package, lists the packages that offer layers for it, in the order a tool should
offer them:

```json
{
    "packages": [
        "yii2-framework/starter-frontend",
        "yii2-framework/starter-runtime",
        "yii2-framework/starter-extensions"
    ]
}
```

- It holds package names only. A tool such as [`yii2-framework/installer`][installer] requires each one without a
  version, so Composer picks the newest release that is compatible with the installed starter; each package declares
  that compatibility in its own `require`.
- The layers of a package, their summaries, the tools they need and the recommended one are declared in that package's
  `scaffold.json`, not here.
- Scaffold does not read this file, and a project that adds a layer by hand does not need it.

## Uninstalling

Remove the provider from `require` and `extra.scaffold.allowed-packages`, then run `composer update`. Review the
remaining application files manually; removing the package does not imply that consumer-owned code should be deleted.

## Next steps

- [Installation guide](installation.md)
- [Configuration reference](configuration.md)
- [Presentation customization](frontend-overlays.md)
- [Dependency policy](dependencies.md)
- [Testing and quality](testing.md)

[console]: https://github.com/php-forge/scaffold/blob/main/docs/console.md
[installer]: https://github.com/yii2-framework/installer
[modes]: https://github.com/php-forge/scaffold/blob/main/docs/modes.md
[scaffold]: https://github.com/php-forge/scaffold
