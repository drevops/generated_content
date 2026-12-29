<?php

declare(strict_types=1);

namespace Drupal\generated_content_label_test\Hook;

use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for the Generated Content Label Test module.
 */
class GeneratedContentLabelTestHooks {

  /**
   * Implements hook_generated_content_plugin_alter().
   */
  #[Hook('generated_content_plugin_alter')]
  public function generatedContentPluginAlter(array &$definitions): void {
    $definitions['label_test_user_user']['label'] = '<em>Altered</em> label';
  }

}
