<div align="center">
  <a href="" rel="noopener">
  <img width=200px height=200px src="https://placehold.jp/000000/ffffff/200x200.png?text=Generated+Content&css=%7B%22border-radius%22%3A%22%20100px%22%7D" alt="Generated Content"></a>
</div>

<h1 align="center">Programmatically generate content for Drupal.</h1>

<div align="center">

[![GitHub Issues](https://img.shields.io/github/issues/drevops/generated_content.svg)](https://github.com/drevops/generated_content/issues)
[![GitHub Pull Requests](https://img.shields.io/github/issues-pr/drevops/generated_content.svg)](https://github.com/drevops/generated_content/pulls)
[![Test](https://github.com/drevops/generated_content/actions/workflows/test.yml/badge.svg)](https://github.com/drevops/generated_content/actions/workflows/test.yml)
[![codecov](https://codecov.io/gh/drevops/generated_content/graph/badge.svg)](https://codecov.io/gh/drevops/generated_content)
![GitHub release (latest by date)](https://img.shields.io/github/v/release/drevops/generated_content)
![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-orange.svg)
![Renovate](https://img.shields.io/badge/renovate-enabled-green?logo=renovatebot)

![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4.svg)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4.svg)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4.svg)
![Drupal 11](https://img.shields.io/badge/Drupal-^11.4-006AA9.svg)
![Drupal 12](https://img.shields.io/badge/Drupal-12-004B7A.svg)

</div>

---

Drupal.org module page: https://www.drupal.org/project/generated_content

## User stories

    As a site owner
    I want to see generated content before I have content
    So that I can see how my site looks

    As a Drupal developer
    I want to control what is put into generated content
    So that I have control over what is being generated

    As a Drupal developer
    I want to have a list of pre-generated pages with URLs
    So that I can use them for Visual Regression testing during site releases

## Installation

    composer require drupal/generated_content

## How it works

1. Each content generator is a plugin: a PHP class in your module's `src/Plugin/GeneratedContent/` directory with a `#[GeneratedContent]` attribute. The attribute names the entity type and bundle the generator creates.
2. A helper class generates random and static content for your generators. You can extend it with helpers for your own site.
3. The module tracks generated entities in a repository, so a generator can reference entities from an earlier one, such as Articles that use generated Tags.
4. To generate content from the UI, open `/admin/config/development/generated-content`. The page needs the `generate content` permission. Select the generators to run, or select none to run all of them, then click **Generate**, **Delete** or **Regenerate**. **Delete** and **Regenerate** remove only tracked entities. A generator with `configurable_total: TRUE` in its attribute gets a **Total** field. **Generate** and **Regenerate** pass the value to the generator, which reads it with `$this->getTotal($default)`.
5. To generate content with Drush, pass the entity type, the bundle and an optional total:

       drush generated-content:create-content {entity_type} {bundle} [{total}]

   The command runs the generator once. A generator reads `{total}` with `$this->getTotal($default)`, which returns `{total}` when it's set and `$default` when it's omitted. The [tags example](#example-to-generate-tags) uses it. Other generators ignore `{total}` and create their own set of entities.
6. To generate content when a module is installed, set the `GENERATED_CONTENT_CREATE` environment variable to `1`. Generation runs when the installed module provides generators, or is Generated Content itself. It runs only while no generated content is tracked yet, and skips installs during configuration synchronization. To run only some generators, list them in the `GENERATED_CONTENT_ITEMS` environment variable as comma-separated `{entity_type}-{bundle}` values:

       # Generate all items in my_module module when it is enabled.
       GENERATED_CONTENT_CREATE=1 drush pm-enable my_module

       # Generate only selected items in my_module module when it is enabled.
       GENERATED_CONTENT_CREATE=1 GENERATED_CONTENT_ITEMS=media-image,taxonomy_term-tags,node-page drush pm-enable my_module

See [example module 1](modules/generated_content_example1) and [example module 2](modules/generated_content_example2) for extensive examples.

The module supports `hook_generated_content_plugin_alter()` to alter plugin definitions at runtime.

With the [Config Filter](https://www.drupal.org/project/config_filter) module enabled, configuration exports leave `generated_content` out of the module list in `core.extension`. The [Config Ignore](https://www.drupal.org/project/config_ignore) module ignores the same entry.

## Difference with Devel Generate

Devel Generate and Generated Content create content in different ways. Devel Generate creates random placeholder content, users and taxonomy terms for testing and development. You set how many entities of each type it creates, and their content is random.

Generated Content creates the specific content your generators define, and produces the same content on every run. That consistency matters for tasks such as Visual Regression testing.

Generated Content runs the generators you write. The example modules show how to write them.

## Example to generate Tags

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

## Generator attribute

The `#[GeneratedContent]` attribute takes these parameters:

| Parameter | Required | Default | Description |
|---|---|---|---|
| `id` | Yes | None | Plugin ID of the generator. |
| `entity_type` | Yes | None | Entity type the generator creates, such as `node`. |
| `bundle` | Yes | None | Bundle the generator creates, such as `page`. |
| `weight` | No | `0` | Run order. Generators with a lower weight run first. |
| `tracking` | No | `TRUE` | If `TRUE`, the module records the generated entities in its tracking table. If `FALSE`, it keeps them in memory for the current run only, so **Delete** and **Regenerate** leave them in place. |
| `label` | No | None | Label of the generator. |
| `helper` | No | `GeneratedContentHelper` | Helper class that `$this->helper` returns. The class extends `GeneratedContentHelper`. |
| `configurable_total` | No | `FALSE` | If `TRUE`, the generation page shows a **Total** field for the generator. Set it only when `generate()` calls `$this->getTotal()`. |

Write 1 generator per entity type and bundle. When 2 generators share both, only 1 of them runs.

## Generation helper

`GeneratedContentHelper` is a singleton class. It provides:

1. Random and static scalar values, such as sentences, names, paragraphs, rich text, dates, email addresses and URLs.
2. Random and static files of different types, generated on the fly or copied from bundled assets.
3. Random and static picks from the generated users, nodes, terms, media items and files.
4. Random picks from existing entities that the module didn't generate.
5. Random and static picks from the allowed values of a list field.
6. Taxonomy term trees and menu link trees built from nested arrays.
7. Token replacement in strings.
8. Variations: sets of field values for creating many nodes in bulk.

### Extend the generation helper

See example of class extension: [`modules/generated_content_example2/src/GeneratedContentExample2Helper.php`](modules/generated_content_example2/src/GeneratedContentExample2Helper.php)

See example of class usage: [`modules/generated_content_example2/src/Plugin/GeneratedContent/NodeArticle.php`](modules/generated_content_example2/src/Plugin/GeneratedContent/NodeArticle.php)

To add asset types, replace the `generated_content.asset_generator` service with a subclass of `GeneratedContentAssetGenerator`, as [`modules/generated_content_example2/src/GeneratedContentExample2ServiceProvider.php`](modules/generated_content_example2/src/GeneratedContentExample2ServiceProvider.php) shows.

## Random vs Static content

Random content fills entities so the site looks populated. If your deployments enable the generator modules on a fresh database each time, random content changes on every deployment.

Static content stays the same between deployments, so every page and its alias stay the same too. Visual Regression testing during a release depends on this: the tool compares pages with known aliases in 2 environments and reports the differences.

## Roadmap

1. Add more random and static generators.
2. [Suggest yours](https://www.drupal.org/project/issues/generated_content).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for local development, building the site, checking coding standards and running the tests. Maintainers release new versions as [RELEASING.md](RELEASING.md) describes.

## Security

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes.

---
_This repository was created using the [Eddy](https://github.com/drevops/eddy) project template_
