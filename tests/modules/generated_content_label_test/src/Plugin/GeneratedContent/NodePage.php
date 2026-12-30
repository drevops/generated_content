<?php

declare(strict_types=1);

namespace Drupal\generated_content_label_test\Plugin\GeneratedContent;

use Drupal\generated_content\Attribute\GeneratedContent;
use Drupal\generated_content\Plugin\GeneratedContent\GeneratedContentPluginBase;

/**
 * Generates no pages, and has no label.
 */
#[GeneratedContent(id: 'label_test_node_page', entity_type: 'node', bundle: 'page', weight: 3)]
class NodePage extends GeneratedContentPluginBase {

  /**
   * {@inheritdoc}
   */
  public function generate(): array {
    return [];
  }

}
