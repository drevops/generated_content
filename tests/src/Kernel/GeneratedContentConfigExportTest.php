<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that configuration exports leave out the module.
 *
 * @group generated_content
 *
 * @covers \Drupal\generated_content\EventSubscriber\GeneratedContentConfigExportSubscriber
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentConfigExportTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'file',
    'generated_content',
  ];

  /**
   * Tests the export storage against the active storage.
   */
  public function testExportStorageExcludesModule(): void {
    $this->container->get('module_installer')->install(['node']);

    $active = $this->container->get('config.storage')->read('core.extension');
    $this->assertIsArray($active);
    $this->assertArrayHasKey('generated_content', $active['module']);

    $expected = $active;
    unset($expected['module']['generated_content']);

    $exported = $this->container->get('config.storage.export')->read('core.extension');
    $this->assertSame($expected, $exported);
    $this->assertArrayHasKey('node', $exported['module']);

    // The export storage is a copy, so the active storage keeps the module.
    $active_after = $this->container->get('config.storage')->read('core.extension');
    $this->assertIsArray($active_after);
    $this->assertArrayHasKey('generated_content', $active_after['module']);
  }

}
