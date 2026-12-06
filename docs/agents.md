# AI assistance

The package owns [yii2-framework-starter](../skills/yii2-framework-starter/SKILL.md). Use its workflow for this
package's actual installed revision, not a similarly named repository. The canonical source is `skills/`; checkout
discovery aliases are relative links, not separately edited copies.

## Installation

### Automatic Composer installation

Composer metadata declares `extra.skills.source`, but Composer alone does not register a skill in a consumer's client.
Use the documentation site's
[one-time Composer setup](https://yii2-framework.github.io/docs/project/ai-agents/#composer-installation) only after
reviewing the installed synchronizer, explicitly trusting `yii2-framework/starter` and selecting project destinations.

```bash
composer install
composer skills:show
```

With that setup, verify `composer skills:show`; use `composer skills:update` for manual synchronization when configured.
Do not add a synchronizer as a runtime dependency merely to use this guide. A source checkout already has its aliases.

### Optional npx installation

Optional installation from a verified local source uses the pinned installer:

```bash
npx skills@1.7.2 add /absolute/path/to/starter --list
npx skills@1.7.2 add /absolute/path/to/starter --skill yii2-framework-starter --agent claude-code codex opencode
```

List the source first. Use a published source only after verifying that revision includes the skill. Keep project scope;
installation may require separate approval. A copied installation must be refreshed after package updates.

## Discovery and activation

Codex uses `.agents/skills/yii2-framework-starter/` and explicit `$yii2-framework-starter`; Claude Code uses
`.claude/skills/yii2-framework-starter/` and `/yii2-framework-starter`. OpenCode supports the shared discovery paths and
its native skill tool. Check the installed client's behavior and duplicate names in a fresh session. Copilot support
must be verified with its installed client, not inferred from a successful model response. Listing a skill is not
activation.

## Example prompts

Explicit Codex invocation (adapt the invocation for the selected client):

```text
$yii2-framework-starter
Explain how to update a starter consumer with one modified config file and one unmodified action. Show read-only ownership checks and expected preservation without forcing files.
```

Natural selection test, without naming the skill:

```text
A starter update skipped my edited config file. How do I inspect ownership and keep my changes?
```

Expected verification: Check preserve/replace behavior against scaffold.json and a disposable consumer; no real
overwrite.

Use an unrelated task as a negative selection control in a fresh isolated session. Record native load/tool evidence,
then execute the resulting checks against the inspected source. A manually read skill or supplied-context model answer
is not evidence of native activation. Do not run examples against production data or publish private evaluation traces.

## Verification status

These prompts are reproducible usage examples, not a claim that a particular client/model executed them. Validate
structure, actual distribution bytes, consumer installation, discovery, activation and behavioral results separately.
Use the package's existing test/static commands after inspecting their side effects. Record unavailable dependencies,
PHP versions and browser checks instead of treating them as passing.

[Back to README](../README.md)
