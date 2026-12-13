<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use Drupal\generated_content\GeneratedContentRepository;

/**
 * Tests that uninstalling the module deletes tracked generated content.
 *
 * @group generated_content
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentUninstallTest extends GeneratedContentKernelTestBase {

  /**
   * Tests that tracked entities are deleted and untracked ones are kept.
   */
  public function testUninstallRemovesTrackedEntities(): void {
    $repository = GeneratedContentRepository::getInstance();

    $tracked_nodes = $this->prepareNodes(3, NULL, TRUE);
    $tracked_users = $this->prepareUsers(2);
    $untracked_nodes = $this->prepareNodes(2, NULL, TRUE);
    $repository->addEntities($tracked_nodes);
    $repository->addEntities($tracked_users);
    $repository->addEntitiesNoTracking($untracked_nodes);

    $this->container->get('module_installer')->uninstall(['generated_content']);

    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('generated_content'));
    $this->assertFalse(\Drupal::database()->schema()->tableExists('generated_content'));
    $this->assertEntitiesDeleted('node', $tracked_nodes);
    $this->assertEntitiesDeleted('user', $tracked_users);
    $this->assertEntitiesExist('node', $untracked_nodes);
  }

  /**
   * Tests that uninstalling with no tracked content does not fail.
   */
  public function testUninstallWithEmptyRepository(): void {
    $nodes = $this->prepareNodes(2, NULL, TRUE);

    $this->container->get('module_installer')->uninstall(['generated_content']);

    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('generated_content'));
    $this->assertEntitiesExist('node', $nodes);
  }

}
