<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use Drupal\generated_content\GeneratedContentRepository;

/**
 * Tests repository singleton.
 *
 * @group generated_content
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentRepositoryTest extends GeneratedContentKernelTestBase {

  /**
   * Test singleton instance.
   */
  public function testSingleton(): void {
    $repository1 = GeneratedContentRepository::getInstance();
    $repository2 = GeneratedContentRepository::getInstance();

    $this->assertSame($repository1, $repository2);

    $repository1->reset();
    // Getting an instance after a reset renews the singleton instance.
    $repository3 = GeneratedContentRepository::getInstance();
    $this->assertNotSame($repository1, $repository3);
  }

  /**
   * Test for addEntities() and getEntities() methods for tracked entities.
   */
  public function testAddEntitiesGetEntitiesTracked(): void {
    $repository = GeneratedContentRepository::getInstance();

    $nodes = $this->prepareNodes(5, NULL, TRUE);
    $users = $this->prepareUsers(5);
    $repository->addEntities($nodes);
    $repository->addEntities($users);

    $expected = [
      'node' => [
        $this->nodeTypes[0] => $this->replaceEntitiesWithIds($nodes),
      ],
      'user' => [
        'user' => $this->replaceEntitiesWithIds($users),
      ],
    ];

    $actual_entities = $this->replaceEntitiesWithIds($repository->getEntities());

    $this->assertSame($expected, $actual_entities);

    $actual_entities = $this->replaceEntitiesWithIds($repository->getEntities('node'));
    $this->assertSame($expected['node'], $actual_entities);
    $actual_entities = $this->replaceEntitiesWithIds($repository->getEntities('user'));
    $this->assertSame($expected['user'], $actual_entities);

    $actual_entities = $this->replaceEntitiesWithIds($repository->getEntities('node', $this->nodeTypes[0]));

    $this->assertSame($expected['node'][$this->nodeTypes[0]], $actual_entities);

    // Negative tests.
    $actual_entities = $repository->getEntities($this->randomString());
    $this->assertSame([], $actual_entities);

    $actual_entities = $repository->getEntities('node', $this->randomString());
    $this->assertSame([], $actual_entities);

    // Cache reset.
    $actual_entities = $this->replaceEntitiesWithIds($repository->getEntities(NULL, NULL, TRUE));

    $this->assertSame($expected, $actual_entities);
  }

  /**
   * Test for addEntities() and getEntities() methods for not tracked entities.
   */
  public function testAddEntitiesGetEntitiesNotTracked(): void {
    $repository = GeneratedContentRepository::getInstance();

    $nodes = $this->prepareNodes(5, NULL, TRUE);
    $users = $this->prepareUsers(5);
    $nodes_tracked = array_slice($nodes, 0, 2, TRUE);
    $nodes_not_tracked = array_slice($nodes, 2, 3, TRUE);

    $repository->addEntities($nodes_tracked);
    $repository->addEntities($nodes_not_tracked, FALSE);
    $repository->addEntities($users);

    $expected_all = [
      'node' => [
        $this->nodeTypes[0] => $this->replaceEntitiesWithIds($nodes),
      ],
      'user' => [
        'user' => $this->replaceEntitiesWithIds($users),
      ],
    ];

    $expected_tracked = [
      'node' => [
        $this->nodeTypes[0] => $this->replaceEntitiesWithIds($nodes_tracked),
      ],
      'user' => [
        'user' => $this->replaceEntitiesWithIds($users),
      ],
    ];

    // Non-tracked items are still stored in internal cache.
    $actual_entities = $repository->getEntities();
    $actual_entities = $this->replaceEntitiesWithIds($actual_entities);

    $this->assertSame($expected_all, $actual_entities);

    // Reload repository from the DB. This should refresh internal cache.
    $actual_entities = $repository->getEntities(NULL, NULL, TRUE);
    $actual_entities = $this->replaceEntitiesWithIds($actual_entities);

    $this->assertSame($expected_tracked, $actual_entities);

    $actual_entities = $repository->getEntities('node');
    $actual_entities = $this->replaceEntitiesWithIds($actual_entities);
    $this->assertSame($expected_tracked['node'], $actual_entities);

    $actual_entities = $repository->getEntities('user');
    $actual_entities = $this->replaceEntitiesWithIds($actual_entities);
    $this->assertSame($expected_tracked['user'], $actual_entities);

    $actual_entities = $repository->getEntities('node', $this->nodeTypes[0]);
    $actual_entities = $this->replaceEntitiesWithIds($actual_entities);

    $this->assertSame($expected_tracked['node'][$this->nodeTypes[0]], $actual_entities);

    // Negative tests.
    $actual_entities = $repository->getEntities($this->randomString());
    $actual_entities = $this->replaceEntitiesWithIds($actual_entities);
    $this->assertSame([], $actual_entities);

    $actual_entities = $repository->getEntities('node', $this->randomString());
    $actual_entities = $this->replaceEntitiesWithIds($actual_entities);
    $this->assertSame([], $actual_entities);
  }

  /**
   * Test that removeSingle() prunes the removed entities from the cache.
   */
  public function testRemoveSinglePrunesInMemoryCache(): void {
    $repository = GeneratedContentRepository::getInstance();

    $bundle_removed = $this->nodeTypes[0];
    $bundle_kept = $this->nodeTypes[1];

    $nodes = $this->prepareNodes(2, [$bundle_removed, $bundle_kept]);
    $repository->addEntities(array_merge(array_values($nodes[$bundle_removed]), array_values($nodes[$bundle_kept])));

    // Both bundles are present in the in-memory cache after tracking.
    $this->assertSame($this->replaceEntitiesWithIds($nodes[$bundle_removed]), $this->replaceEntitiesWithIds($repository->getEntities('node', $bundle_removed)));
    $this->assertSame($this->replaceEntitiesWithIds($nodes[$bundle_kept]), $this->replaceEntitiesWithIds($repository->getEntities('node', $bundle_kept)));

    $repository->removeSingle([
      'entity_type' => 'node',
      'bundle' => $bundle_removed,
      '#plugin_id' => 'p',
      '#tracking' => TRUE,
      '#weight' => 0,
      '#module' => 'm',
    ]);

    // The removed bundle is pruned from the in-memory cache without a DB
    // reload, while the untouched bundle remains intact.
    $this->assertSame([], $repository->getEntities('node', $bundle_removed));
    $this->assertSame($this->replaceEntitiesWithIds($nodes[$bundle_kept]), $this->replaceEntitiesWithIds($repository->getEntities('node', $bundle_kept)));
  }

}
