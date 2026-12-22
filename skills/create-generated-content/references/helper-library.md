# The site helper library

Every plugin reaches the helper through `$this->helper`. By default that's the module's `GeneratedContentHelper`. A site can extend that class with its own methods and name the subclass in each plugin's `helper:` attribute parameter. Over time, the subclass becomes the site's library of entity builders, and each new plugin gets shorter.

## When to add a method

Add a method to the site helper class when 1 of these holds:

- 2 or more plugins need the same code, such as picks from 1 vocabulary or the same link value.
- Building a value takes more than 1 helper call, such as a paragraph, an address or a set of media items with a caption.
- The value belongs to a site concept that the base helper has no method for, such as the dates of an event or a brand color.
- A plugin's `generate()` grows past about 60 lines. Move each field's value builder into a method, so `generate()` reads as a list of fields.

Keep the code in the plugin when it's 1 call to a base helper method that 1 plugin uses, such as `staticSentence(4)` for a subtitle.

Before you add a method, search the site helper and [helper-api.md](helper-api.md) for one that already builds the value. Extend an existing method with an argument before you add a 2nd method that does nearly the same thing.

When the site helper wraps a base method for a value, call the wrapper in every plugin that needs that value. For example, when the site helper has `MysiteGeneratedContentHelper::staticTopics()`, every topics field calls that method, never `staticTerms('topics', 2)` directly.

## Create the class

Create the class once per site, in the module that holds the plugins, following `modules/generated_content_example2/src/GeneratedContentExample2Helper.php`:

```php
<?php

declare(strict_types=1);

namespace Drupal\mysite_generated_content;

use Drupal\generated_content\Helpers\GeneratedContentHelper;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\paragraphs\Entity\Paragraph;

/**
 * Builds values and entities for the site's content generators.
 */
class MysiteGeneratedContentHelper extends GeneratedContentHelper {

  /**
   * Picks static terms from the 'topics' vocabulary.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   Terms.
   */
  public static function staticTopics(?int $count = NULL): array {
    return static::staticTerms('topics', $count);
  }

  /**
   * Builds an unsaved 'text' paragraph.
   */
  public static function paragraphText(): ParagraphInterface {
    return Paragraph::create([
      'type' => 'text',
      'field_text' => ['value' => static::staticRichText(2), 'format' => 'basic_html'],
    ]);
  }

}
```

Name the class `<ModuleName>Helper` in UpperCamelCase, and put it in the module's `src/` directory. A site has 1 helper class. When an existing class extends `GeneratedContentHelper`, add to it in place of creating a 2nd class.

Then name the class in every plugin's attribute, so `$this->helper` returns it:

```php
#[GeneratedContent(id: 'mysite_generated_content_node_event', entity_type: 'node', bundle: 'event', weight: 31, configurable_total: TRUE, helper: MysiteGeneratedContentHelper::class)]
```

A plugin without the `helper:` parameter gets the base class, and the site's methods aren't on it.

## Method rules

Follow the base class conventions, so site methods and base methods read the same in a plugin:

- Make every method `public static` as the base methods are. Call other helper methods with `static::`.
- Start the name with `static` when the method returns the same value on every run, and with `random` when it doesn't. Start a builder of an unsaved entity with the entity's type, such as `paragraphText()` or `mediaImage()`.
- Return unsaved paragraphs. The host entity saves them when it saves.
- Return `NULL` or an empty array when a pick finds nothing, as the base pick methods do. The plugin decides whether to skip the field.
- Take the count as `?int $count = NULL` on methods that return several items.
- Write a docblock that says what the method returns.

When the class grows past about 20 methods, group related methods in traits, as the base class does with `GeneratedContentRandomTrait` and `GeneratedContentStaticTrait`. Keep 1 trait per concern, such as `MysiteGeneratedContentParagraphsTrait`.

## Custom asset types

When the site needs a file type that the asset generator doesn't create, such as RTF or CSV, extend `GeneratedContentAssetGenerator` and swap the service class. `modules/generated_content_example2/src/GeneratedContentExample2AssetGenerator.php` and `modules/generated_content_example2/src/GeneratedContentExample2ServiceProvider.php` show both steps.
