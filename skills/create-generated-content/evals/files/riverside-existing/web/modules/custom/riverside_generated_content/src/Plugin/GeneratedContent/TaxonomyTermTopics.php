<?php

declare(strict_types=1);

namespace Drupal\riverside_generated_content\Plugin\GeneratedContent;

use Drupal\generated_content\Attribute\GeneratedContent;
use Drupal\generated_content\Plugin\GeneratedContent\GeneratedContentPluginBase;
use Drupal\riverside_generated_content\RiversideGeneratedContentHelper;

/**
 * Generates a tree of 'topics' terms.
 */
#[GeneratedContent(id: 'riverside_generated_content_taxonomy_term_topics', entity_type: 'taxonomy_term', bundle: 'topics', weight: 15, helper: RiversideGeneratedContentHelper::class)]
class TaxonomyTermTopics extends GeneratedContentPluginBase {

  /**
   * {@inheritdoc}
   */
  public function generate(): array {
    $terms = $this->helper::saveTermTree('topics', [
      'Arts' => ['Music', 'Theatre'],
      'Community' => ['Volunteering', 'Sport'],
      'Environment' => [],
    ]);

    foreach ($terms as $term) {
      $this->helper::log('Created "%s" term "%s" [ID: %s]', $term->bundle(), $term->toLink()->toString(), $term->id());
    }

    return array_values($terms);
  }

}
