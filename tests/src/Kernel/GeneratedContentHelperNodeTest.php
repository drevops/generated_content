<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use Drupal\generated_content\GeneratedContentRepository;
use Drupal\generated_content\Helpers\GeneratedContentHelper;
use Drupal\node\NodeInterface;

/**
 * Tests node* helpers in GeneratedContentHelper class.
 *
 * @group generated_content
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentHelperNodeTest extends GeneratedContentKernelTestBase {

  /**
   * Modules to enable.
   *
   * @var string[]
   */
  protected static $modules = [
    'field',
    'text',
    'taxonomy',
  ];

  /**
   * Tests the randomNode() method.
   */
  public function testRandomNode(): void {
    $helper = GeneratedContentHelper::getInstance();

    $actual_node = $helper::randomNode();
    $this->assertNULL($actual_node);

    $nodes = $this->prepareNodes(5);
    $nodes_merged = array_merge($nodes[$this->nodeTypes[0]], $nodes[$this->nodeTypes[1]], $nodes[$this->nodeTypes[2]]);

    $repository = GeneratedContentRepository::getInstance();
    $repository->addEntities($nodes_merged);

    $actual_node = $helper::randomNode();
    $this->assertTrue(in_array($actual_node->id(), $this->replaceEntitiesWithIds($nodes_merged)));

    $actual_node = $helper::randomNode($this->nodeTypes[0]);
    $this->assertTrue(in_array($actual_node->id(), $this->replaceEntitiesWithIds($nodes_merged)));
    $actual_node = $helper::randomNode($this->nodeTypes[1]);
    $this->assertTrue(in_array($actual_node->id(), $this->replaceEntitiesWithIds($nodes_merged)));
    $actual_node = $helper::randomNode($this->nodeTypes[2]);
    $this->assertTrue(in_array($actual_node->id(), $this->replaceEntitiesWithIds($nodes_merged)));

    $actual_node = $helper::randomNode($this->randomString());
    $this->assertNull($actual_node);
  }

  /**
   * Tests the randomNodes() method.
   */
  public function testRandomNodes(): void {
    $helper = GeneratedContentHelper::getInstance();

    $actual_nodes = $helper::randomNodes();
    $this->assertSame([], $actual_nodes);

    $nodes = $this->prepareNodes(5);
    $nodes_merged = array_merge($nodes[$this->nodeTypes[0]], $nodes[$this->nodeTypes[1]], $nodes[$this->nodeTypes[2]]);

    $repository = GeneratedContentRepository::getInstance();
    $repository->addEntities($nodes_merged);

    $actual_nodes = $helper::randomNodes();
    $this->assertCount(5, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes_merged)));

    $actual_nodes = $helper::randomNodes(NULL, 2);
    $this->assertCount(2, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes_merged)));

    $actual_nodes = $helper::randomNodes(NULL, 20);
    $this->assertCount(15, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes_merged)));

    $actual_nodes = $helper::randomNodes($this->nodeTypes[0]);
    $this->assertCount(5, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[0]])));

    $actual_nodes = $helper::randomNodes($this->nodeTypes[0], 2);
    $this->assertCount(2, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[0]])));

    $actual_nodes = $helper::randomNodes($this->nodeTypes[0], 20);
    $this->assertCount(5, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[0]])));
  }

  /**
   * Tests the randomRealNode() method.
   */
  public function testRandomRealNode(): void {
    $helper = GeneratedContentHelper::getInstance();

    // Assert that no node is returned when none exist.
    $actual_node = $helper::randomRealNode();
    $this->assertNull($actual_node);

    $nodes = $this->prepareNodes(5);
    $nodes_merged = array_merge($nodes[$this->nodeTypes[0]], $nodes[$this->nodeTypes[1]], $nodes[$this->nodeTypes[2]]);

    $nodes_in_repository = array_slice($nodes_merged, 0, 7, TRUE);
    $nodes_not_in_repository = array_slice($nodes_merged, 7, 8, TRUE);

    $repository = GeneratedContentRepository::getInstance();
    $repository->addEntities($nodes_in_repository);

    $this->assertTrue(in_array($helper::randomRealNode()->id(), $this->replaceEntitiesWithIds($nodes_not_in_repository)));
    $this->assertTrue(in_array($helper::randomRealNode()->id(), $this->replaceEntitiesWithIds($nodes_not_in_repository)));
    $this->assertTrue(in_array($helper::randomRealNode()->id(), $this->replaceEntitiesWithIds($nodes_not_in_repository)));
    $this->assertTrue(in_array($helper::randomRealNode()->id(), $this->replaceEntitiesWithIds($nodes_not_in_repository)));
    $this->assertTrue(in_array($helper::randomRealNode()->id(), $this->replaceEntitiesWithIds($nodes_not_in_repository)));
    $this->assertFalse(in_array($helper::randomRealNode()->id(), $this->replaceEntitiesWithIds($nodes_in_repository)));
    $this->assertFalse(in_array($helper::randomRealNode()->id(), $this->replaceEntitiesWithIds($nodes_in_repository)));
    $this->assertFalse(in_array($helper::randomRealNode()->id(), $this->replaceEntitiesWithIds($nodes_in_repository)));
    $this->assertFalse(in_array($helper::randomRealNode()->id(), $this->replaceEntitiesWithIds($nodes_in_repository)));
    $this->assertFalse(in_array($helper::randomRealNode()->id(), $this->replaceEntitiesWithIds($nodes_in_repository)));
  }

  /**
   * Tests the randomRealNodes() method.
   */
  public function testRandomRealNodes(): void {
    $helper = GeneratedContentHelper::getInstance();

    $actual_nodes = $helper::randomRealNodes();
    $this->assertSame([], $actual_nodes);

    $nodes = $this->prepareNodes(5);
    $nodes_merged = array_merge($nodes[$this->nodeTypes[0]], $nodes[$this->nodeTypes[1]], $nodes[$this->nodeTypes[2]]);

    $nodes_in_repository = array_slice($nodes_merged, 0, 7, TRUE);
    $nodes_not_in_repository = array_slice($nodes_merged, 7, 8, TRUE);

    $repository = GeneratedContentRepository::getInstance();
    $repository->addEntities($nodes_in_repository);

    $actual_nodes = $helper::randomRealNodes();
    $this->assertCount(5, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes_not_in_repository)));
    $this->assertCount(0, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes_in_repository)));

    $actual_nodes = $helper::randomRealNodes(NULL, 2);
    $this->assertCount(2, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes_not_in_repository)));

    $actual_nodes = $helper::randomRealNodes(NULL, 10);
    $this->assertCount(8, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes_not_in_repository)));

    $actual_nodes = $helper::randomRealNodes($this->nodeTypes[0]);
    $this->assertCount(0, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[0]])));
    $actual_nodes = $helper::randomRealNodes($this->nodeTypes[1]);
    $this->assertCount(3, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[1]])));
    $actual_nodes = $helper::randomRealNodes($this->nodeTypes[2]);
    $this->assertCount(5, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[2]])));

    $actual_nodes = $helper::randomRealNodes($this->nodeTypes[0], 2);
    $this->assertCount(0, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[0]])));
    $actual_nodes = $helper::randomRealNodes($this->nodeTypes[1], 2);
    $this->assertCount(2, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[1]])));
    $actual_nodes = $helper::randomRealNodes($this->nodeTypes[2], 2);
    $this->assertCount(2, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[2]])));

    $actual_nodes = $helper::randomRealNodes($this->nodeTypes[0], 20);
    $this->assertCount(0, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[0]])));
    $actual_nodes = $helper::randomRealNodes($this->nodeTypes[1], 20);
    $this->assertCount(3, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[1]])));
    $actual_nodes = $helper::randomRealNodes($this->nodeTypes[2], 20);
    $this->assertCount(5, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $this->replaceEntitiesWithIds($nodes[$this->nodeTypes[2]])));
  }

  /**
   * Tests that the helpers never pick a tracked node that does not exist.
   */
  public function testMissingNodes(): void {
    [$bundle_missing, $bundle_filled] = $this->nodeTypes;

    [$generated_node, $real_node] = array_values($this->prepareNodes(2, [$bundle_filled], TRUE));
    GeneratedContentRepository::getInstance()->addEntities([$generated_node]);
    $this->trackMissingEntities('node', $bundle_missing, 2);
    GeneratedContentRepository::getInstance()->reset();

    $helper = GeneratedContentHelper::getInstance();
    $helper->reset();

    $this->assertNull($helper::randomNode($bundle_missing));
    $this->assertSame([], $helper::randomNodes($bundle_missing));
    $this->assertNull($helper::staticNode($bundle_missing));
    $this->assertSame([], $helper::staticNodes($bundle_missing));

    foreach ([$helper::randomNodes(), $helper::staticNodes(), $helper::randomNodes($bundle_filled), $helper::staticNodes($bundle_filled)] as $nodes) {
      $this->assertEquals([$generated_node->id()], array_map(fn(NodeInterface $node): int|string|null => $node->id(), array_values($nodes)));
    }

    $this->assertSame([], $helper::randomRealNodes($bundle_missing));
    $this->assertEquals([$real_node->id()], array_keys($helper::randomRealNodes(NULL, NULL)));
    $this->assertEquals([$real_node->id()], array_keys($helper::randomRealNodes($bundle_filled, NULL)));
  }

  /**
   * Tests the staticNode() method.
   */
  public function testStaticNode(): void {
    $helper = GeneratedContentHelper::getInstance();

    // Assert that no node is returned when none exist.
    $actual_node = $helper::staticNode();
    $this->assertNull($actual_node);

    $nodes = $this->prepareNodes(3);
    $nodes_merged = array_merge($nodes[$this->nodeTypes[0]], $nodes[$this->nodeTypes[1]], $nodes[$this->nodeTypes[2]]);

    $repository = GeneratedContentRepository::getInstance();
    $repository->addEntities($nodes_merged);

    $ids = $this->replaceEntitiesWithIds($nodes_merged);
    $this->assertSame($helper::staticNode()->id(), array_values($ids)[0]);
    $this->assertSame($helper::staticNode()->id(), array_values($ids)[1]);
    $this->assertSame($helper::staticNode()->id(), array_values($ids)[2]);
    $this->assertSame($helper::staticNode()->id(), array_values($ids)[3]);
    $this->assertSame($helper::staticNode()->id(), array_values($ids)[4]);
    $this->assertSame($helper::staticNode()->id(), array_values($ids)[5]);
    $this->assertSame($helper::staticNode()->id(), array_values($ids)[6]);
    $this->assertSame($helper::staticNode()->id(), array_values($ids)[7]);
    $this->assertSame($helper::staticNode()->id(), array_values($ids)[8]);
    $this->assertSame($helper::staticNode()->id(), array_values($ids)[0]);

    $this->assertSame($helper::staticNode($this->nodeTypes[0])->id(), array_values($ids)[0]);
    $this->assertSame($helper::staticNode($this->nodeTypes[0])->id(), array_values($ids)[1]);
    $this->assertSame($helper::staticNode($this->nodeTypes[0])->id(), array_values($ids)[2]);
    $this->assertSame($helper::staticNode($this->nodeTypes[0])->id(), array_values($ids)[0]);
    $this->assertSame($helper::staticNode($this->nodeTypes[1])->id(), array_values($ids)[3]);
    $this->assertSame($helper::staticNode($this->nodeTypes[1])->id(), array_values($ids)[4]);
    $this->assertSame($helper::staticNode($this->nodeTypes[1])->id(), array_values($ids)[5]);
    $this->assertSame($helper::staticNode($this->nodeTypes[1])->id(), array_values($ids)[3]);
    $this->assertSame($helper::staticNode($this->nodeTypes[2])->id(), array_values($ids)[6]);
    $this->assertSame($helper::staticNode($this->nodeTypes[2])->id(), array_values($ids)[7]);
    $this->assertSame($helper::staticNode($this->nodeTypes[2])->id(), array_values($ids)[8]);
    $this->assertSame($helper::staticNode($this->nodeTypes[2])->id(), array_values($ids)[6]);
  }

  /**
   * Tests the staticNodes() method.
   */
  public function testStaticNodes(): void {
    $helper = GeneratedContentHelper::getInstance();

    $actual_nodes = $helper::staticNodes();
    $this->assertSame([], $actual_nodes);

    $nodes = $this->prepareNodes(3);
    $nodes_merged = array_merge($nodes[$this->nodeTypes[0]], $nodes[$this->nodeTypes[1]], $nodes[$this->nodeTypes[2]]);

    $repository = GeneratedContentRepository::getInstance();
    $repository->addEntities($nodes_merged);

    $ids = array_values($this->replaceEntitiesWithIds($nodes_merged));

    $actual_nodes = $helper::staticNodes();
    $this->assertCount(9, array_intersect($this->replaceEntitiesWithIds($actual_nodes), $ids));

    $helper->reset();

    $actual_nodes = $helper::staticNodes(NULL, 10);
    $this->assertSame(array_values($this->replaceEntitiesWithIds($actual_nodes)), array_merge($ids, [$ids[0]]));

    $helper->reset();

    $actual_nodes = $helper::staticNodes($this->nodeTypes[0], 1);
    $this->assertSame(array_values($this->replaceEntitiesWithIds($actual_nodes)), [$ids[0]]);
    $actual_nodes = $helper::staticNodes($this->nodeTypes[0], 1);
    $this->assertSame(array_values($this->replaceEntitiesWithIds($actual_nodes)), [$ids[1]]);
    $actual_nodes = $helper::staticNodes($this->nodeTypes[0], 1);
    $this->assertSame(array_values($this->replaceEntitiesWithIds($actual_nodes)), [$ids[2]]);
    $actual_nodes = $helper::staticNodes($this->nodeTypes[0], 1);
    $this->assertSame(array_values($this->replaceEntitiesWithIds($actual_nodes)), [$ids[0]]);

    $helper->reset();

    $actual_nodes = $helper::staticNodes($this->nodeTypes[0], 4);
    $this->assertSame(array_values($this->replaceEntitiesWithIds($actual_nodes)), [$ids[0], $ids[1], $ids[2], $ids[0]]);

    $actual_nodes = $helper::staticNodes($this->nodeTypes[1], 4);
    $this->assertSame(array_values($this->replaceEntitiesWithIds($actual_nodes)), [$ids[3], $ids[4], $ids[5], $ids[3]]);

    $actual_nodes = $helper::staticNodes(NULL, 10);
    $this->assertSame(array_values($this->replaceEntitiesWithIds($actual_nodes)), array_merge($ids, [$ids[0]]));
  }

}
