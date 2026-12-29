<div align="center">
  <a href="https://www.drupal.org/project/generated_content" rel="noopener">
  <img width=200px height=200px src="logo.png" alt="Generated Content logo"></a>
</div>

<h1 align="center">Generated Content</h1>

<div align="center">

[![GitHub Issues](https://img.shields.io/github/issues/drevops/generated_content.svg)](https://github.com/drevops/generated_content/issues)
[![GitHub Pull Requests](https://img.shields.io/github/issues-pr/drevops/generated_content.svg)](https://github.com/drevops/generated_content/pulls)
[![Build, test and deploy](https://github.com/drevops/generated_content/actions/workflows/test.yml/badge.svg)](https://github.com/drevops/generated_content/actions/workflows/test.yml)
[![codecov](https://codecov.io/gh/drevops/generated_content/graph/badge.svg)](https://codecov.io/gh/drevops/generated_content)
![GitHub release (latest by date)](https://img.shields.io/github/v/release/drevops/generated_content)
![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-orange.svg)
![Renovate](https://img.shields.io/badge/renovate-enabled-green?logo=renovatebot)
[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/drevops/generated_content/badge)](https://scorecard.dev/viewer/?uri=github.com/drevops/generated_content)
[![OpenSSF Best Practices](https://www.bestpractices.dev/projects/18463/badge)](https://www.bestpractices.dev/projects/18463)

![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4.svg)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4.svg)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4.svg)
![Drupal 11](https://img.shields.io/badge/Drupal-^11.4-006AA9.svg)
![Drupal 12](https://img.shields.io/badge/Drupal-12-004B7A.svg)

[![Vortex Ecosystem](https://img.shields.io/badge/%F0%9F%8C%80-Vortex%20Ecosystem-2C5A68?style=for-the-badge&labelColor=65ACBC)](https://github.com/drevops/vortex)

</div>

---

**Generated Content** lets Drupal developers create a site's content from code, so a site looks populated before real content exists. You write a generator plugin for each entity type and bundle, and you control what each one creates. Static content stays the same on every run, which gives Visual Regression tests a list of pages with known URLs to compare between releases.

## Features

- **Generator plugins** - Control exactly what each entity type and bundle gets, with 1 plugin class per pair.
- **Random and static content** - Fill a site with random values, or with values that stay the same between deployments.
- **Generation helper** - Build field values, files, term trees, menu trees and node variations from a helper class you can extend.
- **Tracked entities** - Delete or regenerate only the content the module created, and reference earlier generated entities in later generators.
- **3 ways to run** - Generate content from an administration page, a Drush command or a module install.
- **Agent skill** - Let a coding agent write the generators for every bundle on your site, with references between them resolved.

## Installation

```bash
composer require drupal/generated_content
drush pm:install generated_content
```

The [Drupal.org project page](https://www.drupal.org/project/generated_content) lists every release.

## Post-installation

1. Grant the **Generate content** permission to the roles that run generators.
2. Add a generator plugin to a custom module, as [Example generator for tags](#example-generator-for-tags) shows.
3. Open **Configuration > Development > Generated content** at `/admin/config/development/generated-content` and click **Generate**.

### How generators work

1. Each content generator is a plugin: a PHP class in your module's `src/Plugin/GeneratedContent/` directory with a `#[GeneratedContent]` attribute. The attribute names the entity type and bundle the generator creates.
2. A helper class generates random and static content for your generators. You can extend it with helpers for your own site.
3. The module tracks generated entities in a repository, so a generator can reference entities from an earlier one, such as Articles that use generated Tags.

Write 1 generator per entity type and bundle. When 2 generators share both, only 1 of them runs.

### Generate from the administration page

The page at `/admin/config/development/generated-content` needs the `generate content` permission. Select 1 or more generators, or select none to apply the button to all of them, then click **Generate**, **Delete** or **Regenerate**. **Delete** and **Regenerate** remove only tracked entities, and they keep the untracked content that depends on a removed term or user:

- Child terms of a removed term move to the root of the vocabulary, unless they have another parent.
- Nodes and comments of a removed user move to the anonymous user.

Uninstalling Generated Content deletes every tracked entity and keeps untracked content in the same way.

A generator with `configurable_total: TRUE` in its attribute gets a **Total** field. **Generate** and **Regenerate** pass the value to the generator, which reads it with `$this->getTotal($default)`.

### Generate with Drush

Pass the entity type, the bundle and an optional total:

```bash
drush generated-content:create-content {entity_type} {bundle} [{total}]
```

The command runs the generator once. A generator reads `{total}` with `$this->getTotal($default)`, which returns `{total}` when it's set and `$default` when it's omitted. The [tags example](#example-generator-for-tags) uses it. Other generators ignore `{total}` and create their own set of entities.

### Generate on module install

To generate content when a module is installed, set the `GENERATED_CONTENT_CREATE` environment variable to `1`. Generation starts when the installed module provides generators, or is Generated Content itself. It runs the generators of every enabled module. It starts only while no generated content is tracked yet, and skips installs during configuration synchronization.

To run only some generators, list them in the `GENERATED_CONTENT_ITEMS` environment variable as comma-separated `{entity_type}-{bundle}` values:

```bash
# Run every generator on the site when my_module is installed.
GENERATED_CONTENT_CREATE=1 drush pm:install my_module

# Run only the listed generators when my_module is installed.
GENERATED_CONTENT_CREATE=1 GENERATED_CONTENT_ITEMS=media-image,taxonomy_term-tags,node-page drush pm:install my_module
```

### Example generator for tags

```php
<?php

declare(strict_types=1);

namespace Drupal\my_module\Plugin\GeneratedContent;

use Drupal\Core\Link;
use Drupal\generated_content\Attribute\GeneratedContent;
use Drupal\generated_content\Plugin\GeneratedContent\GeneratedContentPluginBase;
use Drupal\taxonomy\Entity\Term;

#[GeneratedContent(id: 'my_module_taxonomy_term_tags', entity_type: 'taxonomy_term', bundle: 'tags', weight: 12, configurable_total: TRUE)]
class TaxonomyTermTags extends GeneratedContentPluginBase {

  public function generate(): array {
    $total_terms_count = $this->getTotal(10);

    $terms = [];

    for ($i = 0; $i < $total_terms_count; $i++) {
      $term = Term::create([
        'vid' => 'tags',
        'name' => 'Generated term ' . ($i + 1),
      ]);

      $term->save();

      $terms[] = $term;

      $this->helper::log(
        'Created "%s" term "%s" [ID: %s] %s',
        $term->bundle(),
        $term->toLink()->toString(),
        $term->id(),
        Link::createFromRoute('Edit', 'entity.taxonomy_term.edit_form', ['taxonomy_term' => $term->id()])->toString()
      );
    }

    return $terms;
  }

}
```

### Generator attribute

The `#[GeneratedContent]` attribute takes these parameters:

| Parameter | Required | Default | Description |
|---|---|---|---|
| `id` | Yes | None | Plugin ID of the generator. |
| `entity_type` | Yes | None | Entity type the generator creates, such as `node`. |
| `bundle` | Yes | None | Bundle the generator creates, such as `page`. |
| `weight` | No | `0` | Run order. Generators with a lower weight run first. |
| `tracking` | No | `TRUE` | If `TRUE`, the module records the generated entities in its tracking table. If `FALSE`, it keeps them in memory for the current run only, so **Delete** and **Regenerate** leave them in place. |
| `label` | No | None | Name of the generator, as a `TranslatableMarkup` object. The generation page shows it as plain text in a **Generator** column, which appears when at least 1 generator has a label. |
| `helper` | No | `GeneratedContentHelper` | Helper class that `$this->helper` returns. A custom class extends `GeneratedContentHelper`. |
| `configurable_total` | No | `FALSE` | If `TRUE`, the generation page shows a **Total** field for the generator. Set it only when `generate()` calls `$this->getTotal()`. |

To alter plugin definitions at runtime, implement `hook_generated_content_plugin_alter()`.

### Generation helper

`GeneratedContentHelper` is a singleton class. It provides:

1. Random and static text, such as sentences, names, paragraphs and rich text. Dates, email addresses and URLs are random only.
2. Random and static files of different types, generated on the fly or copied from bundled assets. When a managed file already exists at the destination, the helper returns that file. **Delete** and **Regenerate** keep it unless it's already tracked.
3. Random and static picks from the generated users, nodes, terms, media items and files.
4. Picks from existing entities that the module didn't generate. These picks are random.
5. Random and static picks from the allowed values of a list field.
6. Taxonomy term trees and menu link trees built from nested arrays.
7. Token replacement in strings.
8. Variations: sets of field values for creating many nodes in bulk.

To extend the helper, subclass it as [`GeneratedContentExample2Helper.php`](modules/generated_content_example2/src/GeneratedContentExample2Helper.php) does, and name the subclass in the `helper` attribute parameter as [`NodeArticle.php`](modules/generated_content_example2/src/Plugin/GeneratedContent/NodeArticle.php) does.

To add asset types, replace the `generated_content.asset_generator` service with a subclass of `GeneratedContentAssetGenerator`, as [`GeneratedContentExample2ServiceProvider.php`](modules/generated_content_example2/src/GeneratedContentExample2ServiceProvider.php) shows.

### Random and static content

Random content fills entities so the site looks populated. If your deployments generate content on a fresh database each time, random content changes on every deployment.

Static content stays the same between deployments, so every page and its alias stay the same too. Visual Regression testing during a release depends on this: the tool compares pages with known aliases in 2 environments and reports the differences.

### Configuration export

`drush config:export` and the full export archive leave `generated_content` out of the module list in `core.extension`. The module removes the entry on core's configuration export event, so it needs no other module. The single-item export form reads the active configuration, so it still lists the module. When the [Config Ignore](https://www.drupal.org/project/config_ignore) module is installed, it ignores the same entry.

Modules that depend on Generated Content, such as the example modules, stay in the exported module list. A configuration import can then stop with a dependency error. To leave out these modules too, list them with `generated_content` in `settings.php` before you export:

```php
$settings['config_exclude_modules'] = ['generated_content', 'my_module'];
```

The export then also leaves out the configuration that depends on these modules.

## Additional requirements

None.

## Recommended modules

None.

## Similar projects

- [Devel Generate](https://www.drupal.org/project/devel) - Creates random placeholder content, users and taxonomy terms in the amounts you set, where Generated Content creates the specific content your generators define.
- [Default Content](https://www.drupal.org/project/default_content) - Ships content exported to files with a module or profile, where Generated Content builds its content from code on each run.

## Supporting this project

- [GitHub Sponsors](https://github.com/sponsors/drevops) - Sponsor the development of Generated Content.

## Community documentation

- [Example module 1](modules/generated_content_example1) - Generators for files, image media and users.
- [Example module 2](modules/generated_content_example2) - Generators for pages, articles, document media and tags, with a custom helper, a custom asset type and node variations.

## Agent skill

The module ships an agent skill, [`create-generated-content`](skills/create-generated-content/SKILL.md), that writes generator plugins for your site. An agent that follows it reads your site's bundles and fields, writes 1 plugin per bundle, and orders the plugins so referenced entities exist first. It keeps value builders that several plugins share in 1 helper class. Before it writes anything, it asks whether to generate every bundle with 20 items each, or only the bundles and counts you pick.

The skill uses the `SKILL.md` format that Claude Code, Codex and other coding agents read. The commands in this section use `web/modules/contrib/generated_content`, the module's path on a site with a `web` document root. When your site's path differs, find it from your project root and use it in place of that path:

```bash
find . -name generated_content.info.yml -not -path '*/node_modules/*'
```

Make the skill available to your agent in 1 of these ways:

- For Claude Code, link the skill into `.claude/skills/` from your project root:

    ```bash
    mkdir -p .claude/skills
    ln -s ../../web/modules/contrib/generated_content/skills/create-generated-content .claude/skills/create-generated-content
    ```

- For an agent that loads skills from `.agents/skills/`, run the same commands with `.agents/skills` in place of `.claude/skills`.
- For any other agent, add this line to your project's `AGENTS.md`:

    ```markdown
    When asked to generate content for the site, follow web/modules/contrib/generated_content/skills/create-generated-content/SKILL.md.
    ```

Then ask the agent to generate content for your site. The skill's [evals](skills/create-generated-content/evals/README.md) measure how well an agent follows it.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for local development, building the site, checking coding standards, running the tests and submitting a change. Maintainers release new versions as [RELEASING.md](RELEASING.md) describes.

## Security

Generated Content creates content from the generator code you write and from its bundled asset files. The module's logger writes each `$this->helper::log()` message to 3 places:

- The watchdog log and the Drush console get the message with its HTML tags stripped.
- Drupal's status messages render the message as HTML, so escape every value you interpolate into it, such as an entity label. `$entity->toLink()->toString()` escapes the label.

`variationFetchAll()` includes the `*.inc` files in the directory you pass and calls the functions whose names start with the prefix you pass, so point it only at your own module's files.

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes.

---
_This repository was created using the [Eddy](https://github.com/drevops/eddy) project template_
