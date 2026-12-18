<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Unit;

use Drupal\Core\Config\ConfigEvents;
use Drupal\Core\Config\MemoryStorage;
use Drupal\Core\Config\StorageTransformEvent;
use Drupal\generated_content\EventSubscriber\GeneratedContentConfigExportSubscriber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the GeneratedContentConfigExportSubscriber event subscriber.
 *
 * @group generated_content
 *
 * @covers \Drupal\generated_content\EventSubscriber\GeneratedContentConfigExportSubscriber
 */
#[Group('generated_content')]
class GeneratedContentConfigExportSubscriberTest extends GeneratedContentUnitTestBase {

  /**
   * Tests that the subscriber listens to the export transform event.
   */
  public function testGetSubscribedEvents(): void {
    $this->assertSame([ConfigEvents::STORAGE_TRANSFORM_EXPORT => 'onExportTransform'], GeneratedContentConfigExportSubscriber::getSubscribedEvents());
  }

  /**
   * Tests onExportTransform() with various storage contents.
   *
   * @param array<string, array<mixed>> $config
   *   Configuration to prime the export storage with, keyed by name.
   * @param array<string, array<mixed>|false> $expected
   *   Expected configuration in the storage after the transform, keyed by
   *   name. FALSE means the configuration does not exist.
   *
   * @dataProvider dataProviderOnExportTransform
   */
  #[DataProvider('dataProviderOnExportTransform')]
  public function testOnExportTransform(array $config, array $expected): void {
    $storage = new MemoryStorage();

    foreach ($config as $name => $data) {
      $storage->write($name, $data);
    }

    (new GeneratedContentConfigExportSubscriber())->onExportTransform(new StorageTransformEvent($storage));

    foreach ($expected as $name => $data) {
      $this->assertSame($data, $storage->read($name), sprintf('Configuration "%s" matches.', $name));
    }
  }

  /**
   * Data provider for testOnExportTransform().
   *
   * @return array<string, array<mixed>>
   *   Provider data.
   */
  public static function dataProviderOnExportTransform(): array {
    return [
      'module is removed from core.extension' => [
        ['core.extension' => ['module' => ['generated_content' => 0, 'node' => 0, 'user' => 0]]],
        ['core.extension' => ['module' => ['node' => 0, 'user' => 0]]],
      ],
      'core.extension without the module is unchanged' => [
        ['core.extension' => ['module' => ['node' => 0, 'user' => 0]]],
        ['core.extension' => ['module' => ['node' => 0, 'user' => 0]]],
      ],
      'sibling keys and module weights are preserved' => [
        ['core.extension' => ['module' => ['system' => 0, 'generated_content' => 5, 'standard' => 1000], 'theme' => ['stark' => 0], 'profile' => 'standard']],
        ['core.extension' => ['module' => ['system' => 0, 'standard' => 1000], 'theme' => ['stark' => 0], 'profile' => 'standard']],
      ],
      'other configuration is unchanged' => [
        ['core.extension' => ['module' => ['generated_content' => 0]], 'system.site' => ['name' => 'Site', 'mail' => 'a@example.com'], 'core.extension.backup' => ['module' => ['generated_content' => 0]]],
        ['core.extension' => ['module' => []], 'system.site' => ['name' => 'Site', 'mail' => 'a@example.com'], 'core.extension.backup' => ['module' => ['generated_content' => 0]]],
      ],
      'missing core.extension is not created' => [
        ['system.site' => ['name' => 'Site']],
        ['core.extension' => FALSE, 'system.site' => ['name' => 'Site']],
      ],
      'core.extension without a module list is unchanged' => [
        ['core.extension' => ['theme' => ['stark' => 0]]],
        ['core.extension' => ['theme' => ['stark' => 0]]],
      ],
      'core.extension with a non-array module list is unchanged' => [
        ['core.extension' => ['module' => 'generated_content']],
        ['core.extension' => ['module' => 'generated_content']],
      ],
    ];
  }

}
