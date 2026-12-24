---
name: yii2-framework-starter
description: Use when adopting or updating the yii2-framework/starter scaffold, resolving copied-file ownership, or adding an extension or a presentation layer to it. Not for general Yii application work unrelated to this scaffold, other scaffold providers, or developing the php-forge/scaffold plugin itself.
license: BSD-3-Clause
---

# Apply the Starter scaffold

This package is a `yii2-scaffold` provider, not a self-contained plugin installer. Inspect `composer.json`,
`scaffold.json`, `docs/scaffold.md` and the consumer's installed scaffold plugin before proposing an update. The current
package requires PHP 8.3 and Yii 22 development dependencies; do not substitute Yii 2.0 signatures.

## Preserve consumer ownership

The manifest copies `src`, `config`, `resources`, `public`, `yii` and the runtime ignore file. Test configuration and
the test front controller are excluded. Configuration, designated public assets and the runtime ignore file use
`preserve`; remaining paths use the provider's default `replace` behavior. Read the installed plugin's actual semantics
before an operation. A consumer-modified file is not automatically disposable. Inspect `scaffold-lock.json`, status and
diffs; never use force-reapply or eject as a routine repair. Those operations change ownership or overwrite files and
require scope.

## Adapt the application

The starter is a minimal base: it ships no pages, no accounts, no authorization manager and no debugger. An extension is
configured by one file per application, `config/extensions/<name>.php` and `config/console/extensions/<name>.php`,
merged with `ArrayHelper::merge()`; do not edit `config/web.php` or `config/console.php` for it, and do not copy its
classes into `src/`. The pages come from a frontend layer or from `resources/views/`; `docs/frontend-overlays.md` lists
the views.

Read the relevant standalone action under `src/usecases`, its model, config and view together. Keep CSRF, cookie
validation and mail transport contracts intact. The Composer scripts generate a cookie key in configuration and adjust
writable directories; do not run installation merely to inspect the provider. The skill bundle is distributed through
Composer metadata separately from scaffold copy paths; do not add agent configuration to the consumer's scaffold
manifest by analogy.

## Contracts that look like bugs

Do not "fix" these in the provider; they are intended.

- `config/params.php` ships an empty `cookieValidationKey`. The Composer `postInstall` script generates it in the
  consumer, and `config/web.php` throws `InvalidArgumentException` while it is empty. Do not hard-code a key or remove
  the check.
- Every page answers with an error while the project has no views. Add a frontend layer; do not add views to the
  provider.
- `user.identityClass` is `GuestIdentity`, which finds nobody, and the routes of `AccountRoutes` are `null`: the base
  has no accounts. The configuration file of an extension replaces both.
- `config/web.php` removes the `debug` module and its `bootstrap` entry unless `YII_ENV` is `dev`, after merging the
  extension files. Do not move or relax that rule.
- `config/test.php` and `public/index-test.php` are excluded from the scaffold copy on purpose; a consumer without them
  is not a broken installation.
- A `preserve` path that differs from the provider after an update is the expected result, not a failed synchronization.
- `ErrorAction` hands every error, AJAX requests included, to the bound `ViewRendererInterface`; the plain-text AJAX
  answer lives in `PhpViewRenderer`. Do not move that check back into the action: a renderer bound by a presentation
  layer must receive the error view.

## Verify

Use a disposable consumer to test missing, unchanged and locally modified files. Compare source/destination hashes and
scaffold ownership. Run existing Codeception tests appropriate to the changed action, and distinguish provider tests
from browser behavior in the consumer. Do not apply migrations or send real mail during a documentation example.

## Resolve source and scope

Use the actual checkout or installed package reference, not only composer.lock. Consult the relevant local source and
tests selectively. If guides are absent from a distribution, use matching-revision repository sources and report any
unverified revision. Loading this skill grants no installation, publication or permission changes.
