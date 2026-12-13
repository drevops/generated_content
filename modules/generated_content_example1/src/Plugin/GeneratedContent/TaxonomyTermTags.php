<?php

declare(strict_types=1);

namespace Drupal\generated_content_example1\Plugin\GeneratedContent;

use Drupal\generated_content\Attribute\GeneratedContent;
use Drupal\generated_content\Plugin\GeneratedContent\GeneratedContentPluginBase;

/**
 * Generates taxonomy term tags entities.
 */
#[GeneratedContent(id: 'example1_taxonomy_term_tags', entity_type: 'taxonomy_term', bundle: 'tags', weight: 11)]
class TaxonomyTermTags extends GeneratedContentPluginBase {

  /**
   * {@inheritdoc}
   */
  public function generate(): array {
    // Returns no terms: the generated_content_example2 plugin for the same
    // entity type and bundle replaces this one when both modules are enabled.
    return [];
  }

}
