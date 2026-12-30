<?php

declare(strict_types=1);

namespace Drupal\generated_content_label_test\Plugin\GeneratedContent;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\generated_content\Attribute\GeneratedContent;
use Drupal\generated_content\Plugin\GeneratedContent\GeneratedContentPluginBase;
use Drupal\taxonomy\Entity\Term;

/**
 * Generates tags, with a label in the attribute.
 */
#[GeneratedContent(id: 'label_test_taxonomy_term_tags', entity_type: 'taxonomy_term', bundle: 'tags', weight: 1, label: new TranslatableMarkup('Demo tags'), configurable_total: TRUE)]
class TaxonomyTermTags extends GeneratedContentPluginBase {

  /**
   * {@inheritdoc}
   */
  public function generate(): array {
    $terms = [];

    for ($i = 0; $i < $this->getTotal(2); $i++) {
      $term = Term::create(['vid' => 'tags', 'name' => 'Label test term ' . ($i + 1)]);
      $term->save();

      $terms[] = $term;
    }

    return $terms;
  }

}
