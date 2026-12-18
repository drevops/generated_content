<?php

declare(strict_types=1);

namespace Drupal\generated_content\EventSubscriber;

use Drupal\Core\Config\ConfigEvents;
use Drupal\Core\Config\StorageTransformEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Removes the module from the module list of exported configuration.
 */
class GeneratedContentConfigExportSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      ConfigEvents::STORAGE_TRANSFORM_EXPORT => 'onExportTransform',
    ];
  }

  /**
   * Removes 'generated_content' from the module list of 'core.extension'.
   *
   * @param \Drupal\Core\Config\StorageTransformEvent $event
   *   The export storage transform event.
   */
  public function onExportTransform(StorageTransformEvent $event): void {
    $storage = $event->getStorage();
    $extension = $storage->read('core.extension');

    if (!is_array($extension) || !isset($extension['module']) || !is_array($extension['module'])) {
      return;
    }

    if (!array_key_exists('generated_content', $extension['module'])) {
      return;
    }

    unset($extension['module']['generated_content']);

    $storage->write('core.extension', $extension);
  }

}
