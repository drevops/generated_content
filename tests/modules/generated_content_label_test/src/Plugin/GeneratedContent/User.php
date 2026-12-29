<?php

declare(strict_types=1);

namespace Drupal\generated_content_label_test\Plugin\GeneratedContent;

use Drupal\generated_content\Attribute\GeneratedContent;
use Drupal\generated_content\Plugin\GeneratedContent\GeneratedContentPluginBase;

/**
 * Generates no users. The label comes from the definition alter hook.
 */
#[GeneratedContent(id: 'label_test_user_user', entity_type: 'user', bundle: 'user', weight: 2)]
class User extends GeneratedContentPluginBase {

  /**
   * {@inheritdoc}
   */
  public function generate(): array {
    return [];
  }

}
