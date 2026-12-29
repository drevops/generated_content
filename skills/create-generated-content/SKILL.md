---
name: create-generated-content
description: Use when a Drupal site that has the Generated Content module (drupal/generated_content) needs generator plugins that fill its content types, vocabularies, media types and users with generated content - for demos, local development or visual regression testing. Triggers include "generate content for the site", "create generated content plugins", "cover all content types with generated content", "add a generator for the event content type" or "populate the site with demo content". Discovers the site's bundles and fields, resolves entity references, keeps a reusable helper class, and writes 1 plugin per entity type and bundle.
license: GPL-2.0-or-later
metadata:
  module: generated_content
---

# Create generated content

This skill writes [Generated Content](https://www.drupal.org/project/generated_content) generator plugins in a Drupal site, so every bundle the site provides gets content. It works with any coding agent: the steps use plain shell commands and file edits, and every question to the user has a fallback for agents with no question tool.

Work through the steps in order. Each step names the reference file to read for it. Read each reference when you reach its step.

## Step 1: Find the module and its examples

The module ships 2 example modules whose plugins show every pattern this skill uses. Find the module's directory:

```bash
find . -name generated_content.info.yml -not -path '*/node_modules/*'
```

On a running site, `drush php:eval "echo \Drupal::service('extension.list.module')->getPath('generated_content');"` gives the same path. Run Drush the way the project runs it, such as through `ahoy drush`, `ddev drush`, `lando drush` or `vendor/bin/drush`; the project's `AGENTS.md` or `README.md` usually says which.

Every path in this skill that starts with `src/` or `modules/` is relative to that directory. [references/examples.md](references/examples.md) maps each example plugin to the pattern it shows. Read the examples it names before writing a plugin of the same kind.

When the module isn't in the codebase, stop and tell the user to install it with `composer require drupal/generated_content`.

## Step 2: Ask how to build

Before you discover anything or write any file, ask the user which build they want. Put the question exactly once, with these 2 options:

1. **Autonomous** - generate every bundle the site provides, 20 items per bundle, with no further questions.
2. **Manual** - you list the bundles you find, and the user picks which ones to generate and how many items each gets.

How to ask depends on the agent:

- An agent with a structured question tool (a multiple-choice prompt) uses it, with **Autonomous** as the first option.
- Any other agent asks in plain text with the 2 numbered options, ends its turn and waits for the reply.
- An agent running without a user (a headless or CI run, or a task that says not to ask) takes **Autonomous** and says so in the first line of its output. When its only output is a final report, that line opens the report.

Skip the question only when the request already answers it. "Generate 5 articles and 3 events" is a manual build with the selection made. "Cover every content type, don't ask" is an autonomous build.

In a manual build, ask the selection question after Step 3, when you can list the bundles. Show each bundle with its entity type, its item count (20 unless the user says otherwise) and the bundles it references, so the user sees what a selection depends on.

## Step 3: Discover the content model

Read [references/discovery.md](references/discovery.md). Collect, for each bundle:

- the entity type and bundle machine name, and its label
- every field: its name, type, cardinality, required flag and settings. The settings hold the allowed values, the reference targets, the text formats and the media source field
- whether the bundle is moderated by a workflow, and whether it has a path alias field

Cover these entity types when the site has them: `user`, `file`, `media`, `taxonomy_term`, `node`, `block_content` and `menu_link_content`. Paragraph types are collected too, but they never get a plugin of their own (see Step 4). Treat any other content entity type with bundles the same way as `node`.

Also find what already exists:

- Search the custom code for `#[GeneratedContent(` and the older `@GeneratedContent(` annotation. When 2 plugins share an entity type and bundle, only 1 of them runs. A bundle that already has a plugin keeps it, and you extend that plugin in place of writing a 2nd one.
- Search for a class that extends `GeneratedContentHelper`. That is the site's helper library (Step 5).

## Step 4: Resolve references and order the plugins

Read [references/references-and-weights.md](references/references-and-weights.md). It covers:

- the reference graph, built from every `entity_reference`, `entity_reference_revisions`, `image` and `file` field
- weights: a plugin runs after every plugin whose entities it references, so referenced bundles get a lower `weight`
- references to bundles outside the selection, self-references, cycles between bundles and paragraphs built inside their host's plugin

In a manual build, a selected bundle can reference a bundle the user left out. Tell the user, and offer 2 choices: add that bundle to the selection, or fill the field with the site's existing entities through the `randomReal*()` helpers. An autonomous build selects every bundle, so it never hits this case.

## Step 5: Plan the helper library

Read [references/helper-library.md](references/helper-library.md) and [references/helper-api.md](references/helper-api.md).

The module's `GeneratedContentHelper` already builds values, files, term trees, menu trees and picks of generated entities. Call it first. Add a method to the site's helper class only when `helper-library.md` says to. In short, add one when 2 or more plugins need the same code, or when a value takes more than 1 helper call, such as a paragraph or an address.

When the site has no helper class and you need one, create it following `modules/generated_content_example2/src/GeneratedContentExample2Helper.php`. When it has one, read its methods first and call them wherever they build a value a field needs, then add new methods to it. Never create a 2nd helper class.

## Step 6: Write the plugins

Write into the module that already holds the site's generators. When there is none, create `<prefix>_generated_content` in the site's custom modules directory. `<prefix>` is the prefix the site's other custom modules share. When they share none, use the project name: the part after the `/` in the `name` of the project's `composer.json`, in lowercase with hyphens turned into underscores. Without a `composer.json`, use the project directory's name. The `mysite` names in this skill are placeholders, so never name a module after them. Its `.info.yml` depends on `generated_content:generated_content` and on every module that provides a bundle or field type the plugins use.

Write 1 plugin per entity type and bundle, in `src/Plugin/GeneratedContent/`, named `<EntityType><Bundle>.php` in UpperCamelCase, such as `NodeArticle.php` or `TaxonomyTermTopics.php`. When the bundle has the entity type's name, as `user` and `file` do, use the entity type alone: `User.php` and `File.php`. Each plugin:

- has a `#[GeneratedContent]` attribute with a unique `id` (`<module>_<entity_type>_<bundle>`), the `entity_type`, the `bundle`, the `weight` from Step 4, `configurable_total: TRUE` and `helper:` naming the site's helper class. Leave `helper:` out when the site has no helper class. Add `label: new TranslatableMarkup('...')` only when the user wants a name for the generator in the **Generator** column of the generation page
- extends `GeneratedContentPluginBase` and reads its count with `$this->getTotal(<count>)`, where `<count>` is 20 in an autonomous build and the user's number in a manual one
- fills every field of the bundle that a site would show, and every required field, with the values [references/field-values.md](references/field-values.md) gives for its type
- sets a title or name that says what the item is and where it came from, such as `Demo article 3`, so editors can tell generated content from real content
- sets `moderation_state` to a state of the workflow, such as `published`, when a workflow moderates the bundle. The skeleton below assumes that no workflow moderates its `event` bundle, so it leaves `moderation_state` out
- calls `$this->helper::log()` once per entity with a link to it, as the example plugins do, using `$entity->toLink()->toString()` so the label is escaped. A file entity has no page and `toLink()` throws on it, so a `file` plugin links to the file URL as `modules/generated_content_example1/src/Plugin/GeneratedContent/File.php` does
- returns every entity it created and saved, and only those. An existing account that a `user` plugin with `tracking: FALSE` returns for reuse is the 1 exception
- never deletes or changes an entity it finds by name, title or path. A match doesn't prove that the plugin created the entity, so keep it and skip the item

The plugin skeleton:

```php
<?php

declare(strict_types=1);

namespace Drupal\mysite_generated_content\Plugin\GeneratedContent;

use Drupal\Core\Link;
use Drupal\generated_content\Attribute\GeneratedContent;
use Drupal\generated_content\Plugin\GeneratedContent\GeneratedContentPluginBase;
use Drupal\mysite_generated_content\MysiteGeneratedContentHelper;
use Drupal\node\Entity\Node;

/**
 * Generates event node entities.
 */
#[GeneratedContent(id: 'mysite_generated_content_node_event', entity_type: 'node', bundle: 'event', weight: 40, configurable_total: TRUE, helper: MysiteGeneratedContentHelper::class)]
class NodeEvent extends GeneratedContentPluginBase {

  /**
   * {@inheritdoc}
   */
  public function generate(): array {
    $total = $this->getTotal(20);

    $nodes = [];

    for ($i = 0; $i < $total; $i++) {
      $node = Node::create([
        'type' => 'event',
        'title' => sprintf('Demo event %s', $i + 1),
        'status' => TRUE,
      ]);

      $node->set('body', ['value' => $this->helper::staticRichText(3), 'format' => 'basic_html']);
      $node->set('field_venue', $this->helper::staticNode('venue'));
      $node->set('field_topics', $this->helper::staticTerms('topics', 2));
      $node->save();

      $this->helper::log('Created "%s" node "%s" [ID: %s] %s', $node->bundle(), $node->toLink()->toString(), $node->id(), Link::createFromRoute('Edit', 'entity.node.edit_form', ['node' => $node->id()])->toString());

      $nodes[] = $node;
    }

    return $nodes;
  }

}
```

Some bundles need a fixed set of distinct items in place of a count, such as landing pages that each show a different component. Build those with variations, as `modules/generated_content_example2/src/Plugin/GeneratedContent/NodePage.php` does. Leave `configurable_total` out of their attribute, because `getTotal()` controls nothing there.

Follow the site's coding standards for everything else, and run its linter on the new module if the project has one.

## Step 7: Verify

On a running site:

1. Enable the module and rebuild caches so the plugins are discovered: `drush pm:install <module>`, then `drush cache:rebuild`.
2. Run each plugin in weight order: `drush generated-content:create-content <entity_type> <bundle> <count>`. A plugin that throws usually sets a field value of the wrong shape. The module tracks a plugin's entities only after `generate()` returns, so the entities saved before the error stay on the site untracked, and **Delete** can't find them. Fix the value, then delete those entities before you run the plugin again. Find them by the title pattern the plugin uses, such as `Demo event`. When you can't tell them apart from real content, list them in the report for manual cleanup.
3. Count the created entities per bundle with `drush sql:query "SELECT entity_type, bundle, COUNT(*) FROM generated_content GROUP BY entity_type, bundle"` and compare the counts with the plan. `user` plugins with `tracking: FALSE` don't appear in that table.
4. Load 1 entity per bundle with `drush php:eval`. Check that each reference field holds entities of the target bundle, and call `$entity->validate()`. Saving runs no field validation, so an empty required field shows up only here. Report each violation's property path and message, and treat any violation as a failed check.
5. Open or fetch 1 generated page per node bundle and check that it renders without errors.

When there is no running site, or Drush can't reach it, skip these checks, run `php -l` on every file you wrote, and say which checks were skipped.

## Step 8: Report

End with a summary the user can act on:

- the mode, and every bundle with its plugin file, weight and item count
- bundles left out and why (no fields worth filling, out of the selection, an existing plugin kept)
- each reference field and how it's filled: from a generated bundle, from existing content or left empty to break a cycle
- methods added to the helper class
- the verification results, or the checks skipped
- how to run it again: the administration page at `/admin/config/development/generated-content`, `drush generated-content:create-content` or `GENERATED_CONTENT_CREATE=1` when enabling the module
