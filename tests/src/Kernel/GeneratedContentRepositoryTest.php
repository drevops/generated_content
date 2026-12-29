<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\generated_content\GeneratedContentRepository;
use Drupal\node\NodeInterface;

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

  /**
   * Test that getEntities() leaves out tracked entities that do not exist.
   *
   * @param array<int, array{int, int}> $counts
   *   Numbers of existing and missing nodes, one pair per bundle.
   *
   * @dataProvider dataProviderGetEntitiesMissing
   */
  #[DataProvider('dataProviderGetEntitiesMissing')]
  public function testGetEntitiesMissing(array $counts): void {
    $repository = GeneratedContentRepository::getInstance();

    $expected_ids = [];
    $tracked_ids = [];
    foreach ($counts as $index => [$existing, $missing]) {
      $bundle = $this->nodeTypes[$index];
      $nodes = $this->prepareNodes($existing, [$bundle], TRUE);
      $repository->addEntities($nodes);

      $expected_ids[$bundle] = array_keys($nodes);
      $tracked_ids[$bundle] = [...$expected_ids[$bundle], ...array_keys($this->trackMissingEntities('node', $bundle, $missing))];
    }

    // The constructor fills a new instance from the tracking table.
    $this->assertNodesByBundle($expected_ids, $repository->reset()->getEntities('node'));

    $entities = $repository->getEntities(NULL, NULL, TRUE);
    $this->assertSame(['node'], array_keys($entities));
    $this->assertNodesByBundle($expected_ids, $entities['node']);
    $this->assertNodesByBundle($expected_ids, $repository->getEntities('node'));

    foreach (array_keys($expected_ids) as $bundle) {
      $this->assertNodesByBundle([$bundle => $expected_ids[$bundle]], [$bundle => $repository->getEntities('node', $bundle)]);
    }

    // Without loading, the result holds the IDs from the tracking table.
    $rows = self::callProtectedMethod($repository, 'loadEntities', [FALSE]);
    $this->assertSame(['node'], array_keys($rows));
    $this->assertCount(count($tracked_ids), $rows['node']);
    foreach ($tracked_ids as $bundle => $ids) {
      $this->assertEquals(array_combine($ids, $ids), $rows['node'][$bundle]);
      $this->assertContainsOnlyString($rows['node'][$bundle]);
    }
  }

  /**
   * Data provider for testGetEntitiesMissing().
   *
   * @return array<string, array{array<int, array{int, int}>}>
   *   Provider data.
   */
  public static function dataProviderGetEntitiesMissing(): array {
    return [
      'none missing' => [[[2, 0]]],
      '1 missing, none left' => [[[0, 1]]],
      'all missing' => [[[0, 3]]],
      'some missing' => [[[2, 3]]],
      '1 empty and 1 filled bundle' => [[[0, 2], [2, 0]]],
      'all bundles empty' => [[[0, 2], [0, 1]]],
    ];
  }

  /**
   * Test that removal works when some tracked entities do not exist.
   */
  public function testRemoveMissing(): void {
    [$bundle_mixed, $bundle_missing] = $this->nodeTypes;

    $nodes = $this->prepareNodes(2, [$bundle_mixed], TRUE);
    GeneratedContentRepository::getInstance()->addEntities($nodes);
    $this->trackMissingEntities('node', $bundle_mixed, 1);
    $this->trackMissingEntities('node', $bundle_missing, 1);

    $repository = GeneratedContentRepository::getInstance()->reset();
    $repository->remove([
      ['entity_type' => 'node', 'bundle' => $bundle_mixed],
      ['entity_type' => 'node', 'bundle' => $bundle_missing],
    ]);

    $this->assertEntitiesDeleted('node', $nodes);
    $this->assertSame([], $repository->getEntities('node', $bundle_mixed));
    $this->assertSame([], $repository->getEntities('node', $bundle_missing));

    $tracked_ids = $this->container->get('database')->select('generated_content', 'gc')->fields('gc', ['entity_id'])->execute()->fetchCol();
    $this->assertSame([], array_intersect(array_keys($nodes), $tracked_ids));
  }

  /**
   * Assert that a list holds only the expected nodes, keyed by bundle and ID.
   *
   * @param array<string, int[]> $expected_ids
   *   Expected node IDs, keyed by bundle.
   * @param array<mixed> $actual
   *   Actual nodes, keyed by bundle and ID.
   */
  protected function assertNodesByBundle(array $expected_ids, array $actual): void {
    $this->assertEqualsCanonicalizing(array_keys($expected_ids), array_keys($actual));

    foreach ($expected_ids as $bundle => $ids) {
      $this->assertSame($ids, array_keys($actual[$bundle]));
      $this->assertContainsOnlyInstancesOf(NodeInterface::class, $actual[$bundle]);

      foreach ($actual[$bundle] as $id => $node) {
        $this->assertEquals($id, $node->id());
      }
    }
  }

}
