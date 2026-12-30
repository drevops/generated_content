# Threat model: Generated Content (Drupal module `generated_content`)
<!-- threat-model-format: 1 -->

## System
Generated Content is a contributed Drupal 11 and 12 module, published on Drupal.org and through Composer as `drupal/generated_content`. It runs developer-written generator plugins to create, track, delete and regenerate placeholder entities and managed files on a site.

It runs inside 1 site owner's Drupal installation (single-tenant). It is reached through 1 admin form, 1 Drush command, a `hook_modules_installed()` trigger driven by environment variables, and helper APIs that generator plugins call. It adds no route that an anonymous visitor can reach.

Sites enable it in development, staging and visual-regression environments, not on production sites that hold real user content (assumed). The 2 example submodules under `modules/` ship in the distribution archive and are enabled only on demand (assumed).

`tests/`, `scripts/`, `.github/`, the root `LICENSE`, the lint configs, the CSpell word list, the npm and Composer dev files and `patches/` are export-ignored in `.gitattributes` and do not ship. The `Deploy` workflow mirrors this GitHub repository to Drupal.org over SSH. Whether the Drupal.org project has security advisory coverage, which decides the reporting channel in `SECURITY.md`, is not in the repository (assumed).

## Principals
- P1 Site user without `generate content`: an authenticated account such as a content editor, or a visitor on a site with open registration or uploads (assumed). Controls: entities they create, entity labels, usernames, and the names of managed files they upload into the directories that file field settings allow. Trusted for: nothing in this module.
- P2 External GitHub contributor: opens pull requests from forks. Controls: pull request code, branch names and titles. Trusted for: nothing; their code runs only in the read-only `Test` jobs.
- P3 Upstream supply chain: authors of the GitHub Actions, of `drevops/eddy-tooling` and of the Composer packages that CI resolves without a lock file, and the Renovate bot that proposes updates. Controls: code that CI runs. Trusted for: the reviewed, pinned version only (assumed).
- P4 Site administrator with `generate content`: a role granted the restricted permission. Controls: row selection, the per-row `totals` values and the triggering button on the admin form. Trusted for: creating, deleting and regenerating tracked content in any volume (assumed).
- P5 Site operator: shell and deployment access to the site. Controls: Drush arguments `entity_type`, `bundle` and `total`; environment variables `GENERATED_CONTENT_CREATE` and `GENERATED_CONTENT_ITEMS`; module install and uninstall; configuration export, and import through Config Ignore. Trusted for: everything on the site.
- P6 Generator developer: writes plugins, helper and asset generator subclasses, `hook_generated_content_plugin_alter()` implementations and variation `.inc` files. Controls: every option passed to `GeneratedContentAssetGenerator::generate()` (`filename`, `extension`, `directory`, `use_existing`, `content`), variation paths and log message text. Trusted for: running arbitrary PHP on the site.
- P7 Maintainer: maintain or admin role on the GitHub repository. Controls: pushes to the major branches that match `[0-9]+.x`, such as `2.x`, version tags, repository secrets and variables. Trusted for: releasing to Drupal.org.

## Assets
- A1 Entities and user accounts that the module did not generate: losing them through Delete, Regenerate, uninstall or a generator is data loss on the owner's site.
- A2 User-uploaded managed files: a file that the asset generator reuses appears in new places, on generated entities. The module doesn't track a reused file, so Delete and Regenerate keep it unless it's already tracked.
- A3 The administrator's session on admin pages: the messenger copy of every `GeneratedContentLogger::log()` message renders as markup.
- A4 `DEPLOY_SSH_KEY` and the other deploy secrets: push access to the Drupal.org project repository.
- A5 Integrity of the code on Drupal.org: the branches and version tags that every site installing the module pulls.
- A6 Site availability during a run: generation volume ties up PHP workers, the database and disk.

## Wanted
- W1 A path that runs `eddy-deploy` or exposes `DEPLOY_SSH_KEY` for anything other than a maintainer's push: a fork pull request, a non-version tag, a tag off the default branch, a stale commit that rewinds a branch, or unreviewed code executing in the deploy job (assumed). Where: S7. Why: the key publishes code to every site that installs the module.
- W2 Delete, Regenerate, uninstall or a generator deletes or adopts an entity or managed file that the module did not create, including a user upload reused through the `use_existing` URI match (assumed). Where: S3, S4, S5. Why: the loss is irreversible on the owner's site.
- W3 A user without `generate content` triggers generation, deletion or regeneration, or reaches a batch operation of this module (assumed). Where: S1, S2. Why: the permission is the only gate on A1.
- W4 Text that a P1 user controls (entity label, file name, username) reaches the messenger through `GeneratedContentLogger::log()` without escaping (assumed). Where: S4, S5. Why: an administrator views the message as markup.
- W5 Form, Drush or environment input that selects a class, callable or file outside the registered generators, or a total that bypasses validation (assumed). Where: S1, S2, S3. Why: generators are the only code these inputs should reach.
- W6 A third-party action, package or patch that CI runs at an unpinned version in a job that holds a write token or a secret (assumed). Where: S7. Why: it is the path from P3 to A4 and A5.

## Not wanted

## Validation
- V1 A finding names the principal, the entry point (form button, Drush command, environment variable, hook or workflow trigger), and each step from input to sink with file and symbol.
- V2 A data-loss finding shows the entity or file that the module did not create, the step that adds it to the `generated_content` table or deletes it, and any site configuration the step needs, such as a file field's upload directory.
- V3 A CI finding names the event and the actor who can cause it, and the step where code or data they control runs while a secret or a write token is present.
- V4 A finding that needs `generate content` or shell access states that it does; those principals are trusted for volume and content choices (assumed).
- V5 Check with `ahoy test-unit`, `ahoy test-kernel` and `ahoy test-functional`; functional tests need the server from `ahoy start`. Asset reuse is covered by `tests/src/Kernel/GeneratedContentAssetGeneratorTest.php` `testGenerateUseExisting()`, the form by `tests/src/Kernel/GeneratedContentFormTest.php` and the Drush command by `tests/src/Unit/GeneratedContentCommandsTest.php`.

## Surfaces
### S1 Admin generation form
- paths: `src/Form/**`, `src/GeneratedContentBatch.php`, `generated_content.routing.yml`, `generated_content.permissions.yml`, `generated_content.links.menu.yml`, `generated_content.libraries.yml`, `css/**`
- reached by: P4; P1 only if the permission check fails
- input: selected `table` row keys, `totals[<entity_type>__<bundle>]` values and the triggering button name; the `label` of each generator definition, which P6 sets
- invariants:
  - I1 The route `/admin/config/development/generated-content` requires `generate content`, and the permission is `restrict access: TRUE`. Enforced: `generated_content.routing.yml` `_permission`, `generated_content.permissions.yml`.
  - I2 Submitted rows act only on generators returned by `GeneratedContentRepository::getInfo()`; a posted key that names no registered generator is ignored. When every selected row names an unregistered generator, no operation starts and the form shows a warning. An empty selection applies the button to all registered generators. Enforced: `src/Form/GeneratedContentForm.php` `collectSelectedInfo()`, `submitForm()`.
  - I3 A submitted total reaches a generator only when the generator declares `configurable_total`, and Generate and Regenerate reject a value that is not a whole number of 1 or more. Enforced: `src/Form/GeneratedContentForm.php` `validateForm()`, `collectSelectedInfo()`.
  - I4 Only the `generate`, `delete` and `regenerate` buttons start an operation. Enforced: `src/Form/GeneratedContentForm.php` `submitForm()`.
  - I5 Batch operations name only the fixed callbacks `GeneratedContentBatch::createSingle`, `removeSingle` and `finished`. Enforced: `src/GeneratedContentBatch.php` `set()`.
  - I36 The form shows a generator label as escaped plain text. Enforced: `src/Form/GeneratedContentForm.php` `buildForm()`.
- sinks: `batch_set()` that runs plugin `generate()`; `GeneratedContentRepository::removeSingle()` that deletes tracked entities

### S2 Drush command and batch service
- paths: `src/Commands/**`, `src/GeneratedContentBatchService.php`, `drush.services.yml`
- reached by: P5
- input: `entity_type`, `bundle` and the optional `total` of `drush generated-content:create-content`
- invariants:
  - I6 `createContent()` rejects a total below 1, and an entity type and bundle pair with no registered generator, before it queues a batch. Enforced: `src/Commands/GeneratedContentCommands.php` `validateTotal()`, `createContent()`.
  - I7 The batch callback resolves the generator again with `findInfo()` and throws when none is registered. Enforced: `src/GeneratedContentBatchService.php` `processItem()`.
  - I8 The queued operation and finish callbacks are fixed `GeneratedContentBatchService` methods. Enforced: `src/Commands/GeneratedContentCommands.php` `buildBatch()`.
- sinks: `GeneratedContentRepository::createSingle()` that runs plugin `generate()`

### S3 Install hooks and tracked-content removal
- paths: `generated_content.module`, `generated_content.install`, `src/GeneratedContentRepository.php`
- reached by: P5, and P4 through S1
- input: `GENERATED_CONTENT_CREATE`, `GENERATED_CONTENT_ITEMS`, the list of installed modules and the rows in the `generated_content` table
- invariants:
  - I9 Install-time generation runs only when `GENERATED_CONTENT_CREATE` is set, the install is not a configuration sync, an installed module provides generators or is `generated_content`, and the tracking table is empty. Enforced: `generated_content.module` `generated_content_modules_installed()`, `src/GeneratedContentRepository.php` `isEmpty()`.
  - I10 `GENERATED_CONTENT_ITEMS` is parsed only into `entity_type` and `bundle` pairs that filter the registered generators. Enforced: `generated_content.module` `_generated_content_parse_cli_items()`, `src/GeneratedContentRepository.php` `createEntities()`.
  - I11 Deleting any entity removes its tracking row, so a later entity that reuses the ID is not treated as generated. Enforced: `generated_content.module` `generated_content_entity_delete()`.
  - I12 Entities of a generator with `tracking: FALSE` are kept in memory only and are never written to the tracking table. Enforced: `src/GeneratedContentRepository.php` `addEntity()`, `collectInfo()`.
- sinks: `$entity->delete()` in `removeTrackedEntities()`; `trackEntity()`, which marks an entity for later deletion; `clearCaches()`

### S4 Generation helpers, asset files and logging
- paths: `src/Helpers/**`, `src/GeneratedContentLogger.php`, `generated_content.services.yml`, `assets/**`
- reached by: P6 directly; P1 indirectly through existing managed files and real entities that the helpers pick or adopt
- input: asset generator options, variation directory paths, log message text, and the existing `file` entities and real entities on the site
- invariants:
  - I13 With `use_existing` on (the default), `generate()` reuses only a managed file whose `uri` equals `<directory>/<filename>` exactly, with trailing slashes trimmed from `directory`; the default is `public://generated_content/<name>`. A reused file that the module did not create is never added to the tracking table. Enforced: `src/Helpers/GeneratedContentAssetGenerator.php` `generate()`, `findFileByUri()`, `isReusedFile()`; `src/GeneratedContentRepository.php` `trackEntity()`.
  - I14 Static assets come only from files with an allowed extension in the module's `assets/` directory or in directories that a subclass returns from `getAssetsDirs()`. Enforced: `src/Helpers/GeneratedContentAssetGenerator.php` `loadAssets()`, `getAssetsExtensions()`, `generatorStaticFile()`.
  - I15 Generated content is staged in `temporary://` and stored through `FileRepositoryInterface::writeData()` as a managed file. Enforced: `src/Helpers/GeneratedContentAssetGenerator.php` `createTempFile()`, `generate()`.
  - I16 A generator from `generatorMap()` runs only if it is callable or an existing method of the current class; otherwise `generate()` throws. Enforced: `src/Helpers/GeneratedContentAssetGenerator.php` `generate()`.
  - I17 Log messages are stripped of tags before the watchdog channel and the Drush console; the messenger copy keeps its markup, so callers escape interpolated values. Enforced: `src/GeneratedContentLogger.php` `log()`.
- sinks: `writeData()` and `prepareDirectory()` on a computed URI; adoption of an existing managed file by URI, which a user upload matches only when an administrator sets a file field's upload directory to the same directory, a case narrower than a filename match and controlled by admin configuration; `require_once` of `*.inc` files and `call_user_func()` of `<prefix>*` functions in `GeneratedContentVariationTrait::variationFetchAll()`; `Url::fromUserInput()` in `GeneratedContentHelper::saveMenuTree()`; the messenger markup in `GeneratedContentLogger::log()`

### S5 Generator plugins and example submodules
- paths: `src/Plugin/GeneratedContent/**`, `src/Attribute/**`, `modules/**`
- reached by: P6 (code), P4 and P5 through the `total` configuration, P1 through the existing data that generators read, overwrite or delete
- install: enabling an example submodule also installs `generated_content` and the core modules it lists; enabling modules is a P5 action, and generation on install follows I9
- input: plugin definitions and `hook_generated_content_plugin_alter()`, the `total` configuration value, and the existing roles, users and files on the site
- invariants:
  - I18 Only classes with the `#[GeneratedContent]` attribute under a module's `Plugin/GeneratedContent` namespace that implement `GeneratedContentPluginInterface` are registered. Enforced: `src/Plugin/GeneratedContent/GeneratedContentPluginManager.php` `__construct()`.
  - I19 The helper class named in a definition is used only if it is a subclass of `GeneratedContentHelper`. Enforced: `src/Plugin/GeneratedContent/GeneratedContentPluginBase.php` `resolveHelper()`.
  - I20 `getTotal()` returns the configured total only when it is a positive integer, and the generator default otherwise. Enforced: `src/Plugin/GeneratedContent/GeneratedContentPluginBase.php` `getTotal()`.
  - I21 The example user generator creates no account for the `anonymous`, `authenticated` or `administrator` roles, and never changes or deletes an existing account. Enforced: `modules/generated_content_example1/src/Plugin/GeneratedContent/User.php` `generate()`.
- sinks: entity `save()` in generators; service replacement of `generated_content.asset_generator` in `GeneratedContentExample2ServiceProvider::alter()`

### S6 Configuration export filter
- paths: `src/EventSubscriber/**`, `generated_content.module`
- reached by: P5
- input: the export storage that core passes to `config.transform.export` subscribers on exports that read `config.storage.export`: `drush config:export` and the full export archive; the single-item export form reads `config.storage` and is not filtered
- invariants:
  - I22 The export transform changes only `core.extension` in the export storage and removes only the `generated_content` key from its `module` list. Enforced: `src/EventSubscriber/GeneratedContentConfigExportSubscriber.php` `onExportTransform()`.
  - I23 The Config Ignore integration adds only `core.extension:module.generated_content`. Enforced: `generated_content.module` `generated_content_config_ignore_settings_alter()`.
- sinks: exported configuration files

### S7 CI, release and deployment pipeline
- paths: `.github/**`, `scripts/eddy-tooling`, `composer.json`, `renovate.json`
- reached by: P2, P3, P7
- input: pull request and push contents, branch and tag names, `workflow_run` event fields, and upstream action and package releases
- invariants:
  - I24 Every workflow sets top-level `permissions: {}` and grants each job only the scopes it names. Enforced: `.github/workflows/*.yml` `permissions`.
  - I25 The deploy job runs only after a successful `Test` run triggered by a `push` whose head repository is this repository. Enforced: `.github/workflows/deploy.yml` `jobs.deploy.if`.
  - I26 A tag deploys only when it points at the tested commit, matches `^[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.-]+)?$` and is on the default branch or a major branch such as `2.x`; a branch deploys only while the tested commit is still its tip. A run of the default branch, or of the branch that `DEPLOY_BRANCH` names, fails when `DEPLOY_BRANCH` names another existing branch of the repository. Enforced: `eddy-deploy` of `drevops/eddy-tooling` `resolve_deploy_ref()`, with the ref, commit and default branch that `.github/workflows/deploy.yml` step `Deploy to Remote` passes.
  - I27 Every checkout sets `persist-credentials: false`, and every third-party action is pinned to a full commit SHA. Enforced: `.github/workflows/*.yml` `uses:`.
  - I28 Renovate waits 3 days after a release before it proposes an update, and proposes no major update. A Docker image release without a timestamp skips the wait. Enforced: `renovate.json` `minimumReleaseAge`, `packageRules`.
  - I29 The author-assignment job, which holds `pull-requests: write`, skips pull requests from forks and from `renovate[bot]`. Enforced: `.github/workflows/assign-author.yml` `jobs.assign-author.if`.
  - I30 The `audit-code` job runs on pull requests, forks included, and analyzes the code with CodeQL in `build-mode: none` and with a digest-pinned Semgrep image, without executing it. Enforced: `.github/workflows/audit.yml` `jobs.audit-code`.
  - I31 The `audit-repository` job, which holds `id-token: write` and `security-events: write`, never runs on `pull_request` or in a fork, and runs only on the default branch. Enforced: `.github/workflows/audit.yml` `jobs.audit-repository.if`.
  - I32 Renovate merges digest and minor updates without review, including the `SEMGREP_IMAGE` digest in `audit.yml` through its `custom.regex` manager. Updates to the actions of `assign-author.yml`, `deploy.yml` and `draft-release-notes.yml`, and to `scorecard-action`, go in a separate group with automerge off. Enforced: `renovate.json` `packageRules`, `customManagers`.
  - I33 `scripts/eddy-tooling` stops before Composer runs when `composer.dev.json` declares a remote patch for `drevops/eddy-tooling` without a `sha256` key of 64 lowercase hexadecimal characters. A `file://` path counts as local. Enforced: `scripts/eddy-tooling` `manifest()`, `unpinned_patches()`, `is_remote()`.
- sinks: `vendor/bin/eddy-deploy` pushing over SSH with `DEPLOY_SSH_KEY`; `./scripts/eddy-tooling` running `composer update` in jobs that hold `GITHUB_TOKEN` and, in the deploy job, the deploy secrets; `vendor/bin/eddy-lint-spell` installing CSpell from the tooling's npm lock file in the lint job, whose npm cache is restored and saved only on `push`; `release-drafter` with `contents: write`; the Codecov upload with `CODECOV_TOKEN`; the SARIF uploads to code scanning with `security-events: write`; the Scorecard publish with `id-token: write`

### S8 Agent skills
- paths: `skills/**`
- reached by: P6, through the coding agent they run on a consumer site
- input: the skill's instructions, references, eval prompts and fixtures; none of it is code that Drupal runs. `SKILL.md` and the references ship in the distribution archive; `skills/*/evals` is export-ignored and does not
- invariants:
  - I34 The eval fixture module under `skills/create-generated-content/evals/files/` never reaches a consumer site, and in a development build it is never discovered as a Drupal module, because extension discovery skips directories named `files`. Enforced: `.gitattributes` `skills/*/evals export-ignore`, core `RecursiveExtensionFilterCallback::$skippedFolders`.
  - I35 The skill's guidance keeps W2 and W4: plugins log entity links through `toLink()->toString()`, references to bundles outside the selection read existing entities with `randomReal*()` and never track or delete them, and menu links use `/node/<id>` paths of generated entities. Enforced: `skills/create-generated-content/SKILL.md` Step 6, `skills/create-generated-content/references/references-and-weights.md`; module paths and helper methods the skill names are checked by `tests/src/Unit/GeneratedContentSkillsTest.php`.
- sinks: the generator plugins an agent writes, which are P6 code

## Global invariants
- G1 Delete, Regenerate and uninstall delete only entities whose `entity_type`, `bundle` and `entity_id` are rows in the `generated_content` table. Untracked child terms of a removed term, and untracked nodes, node revisions and comments of a removed user, are kept. Core still removes what is attached to a removed entity, such as the comments on a node and the menu links to it. Enforced: `src/GeneratedContentRepository.php` `removeTrackedEntities()`, `detachUntrackedTerms()`, `reassignUntrackedContent()`, `removeSingle()`, `removeAll()`; `generated_content.install` `generated_content_uninstall()`.
- G2 Every generation path resolves generators from plugin definitions through `getInfo()` or `findInfo()`; no form, Drush or environment input names a class, callable or file. Enforced: `src/Form/GeneratedContentForm.php` `collectSelectedInfo()`, `src/Commands/GeneratedContentCommands.php` `createContent()`, `src/GeneratedContentBatchService.php` `processItem()`, `src/GeneratedContentRepository.php` `createEntities()`.
- G3 Repository secrets reach only the deploy job and the Codecov step; other jobs get only `GITHUB_TOKEN` with the scopes their `permissions` grant. Enforced: `.github/workflows/deploy.yml` `env`, `.github/workflows/test.yml` step `Upload coverage report to Codecov`.
