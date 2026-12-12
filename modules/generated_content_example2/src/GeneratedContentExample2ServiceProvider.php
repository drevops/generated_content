<?php

declare(strict_types=1);

namespace Drupal\generated_content_example2;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;

/**
 * Example of asset generator service replacement with an extending class.
 *
 * @package Drupal\generated_content_example2
 */
class GeneratedContentExample2ServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    if ($container->hasDefinition('generated_content.asset_generator')) {
      $definition = $container->getDefinition('generated_content.asset_generator');
      $definition->setClass('Drupal\generated_content_example2\GeneratedContentExample2AssetGenerator');
    }
  }

}
