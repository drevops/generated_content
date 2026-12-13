<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\generated_content\GeneratedContentBatchService;
use Drupal\generated_content\GeneratedContentRepository;
use Drupal\taxonomy\Entity\Vocabulary;

/**
 * Tests the GeneratedContentBatchService static batch callbacks.
 *
 * @group generated_content
 *
 * @covers \Drupal\generated_content\GeneratedContentBatchService
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentBatchServiceTest extends GeneratedContentKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'file',
    'field',
    'filter',
    'text',
    'taxonomy',
    'generated_content',
    'generated_content_example2',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('taxonomy_term');
    Vocabulary::create(['vid' => 'tags', 'name' => 'Tags'])->save();
  }

  /**
   * Tests that create() returns an instance built from the container.
   */
  public function testCreate(): void {
    $service = GeneratedContentBatchService::create($this->container);

    $this->assertInstanceOf(GeneratedContentBatchService::class, $service);
    $this->assertInstanceOf(ContainerInjectionInterface::class, $service);
  }

  /**
   * Tests that processItem() creates the requested number of items.
   *
   * @param int|null $total
   *   Total items requested.
   * @param int $expected_count
   *   Expected number of created terms.
   *
   * @dataProvider dataProviderProcessItem
   */
  #[DataProvider('dataProviderProcessItem')]
  public function testProcessItem(?int $total, int $expected_count): void {
    $context = [];

    GeneratedContentBatchService::processItem('taxonomy_term', 'tags', $total, $context);

    $this->assertSame($expected_count, (int) $this->container->get('entity_type.manager')->getStorage('taxonomy_term')->getQuery()->accessCheck(FALSE)->count()->execute());
    $this->assertCount($expected_count, GeneratedContentRepository::getInstance()->getEntities('taxonomy_term', 'tags', TRUE));
    $this->assertSame($expected_count, $context['results']['count']);
    $this->assertSame(sprintf('Created %d taxonomy_term tags items.', $expected_count), $context['message']);
  }

  /**
   * Data provider for testProcessItem().
   *
   * @return array<string, array<int|null>>
   *   Provider data.
   */
  public static function dataProviderProcessItem(): array {
    return [
      'no total uses the generator default' => [NULL, 10],
      'one item' => [1, 1],
      'fewer items than the default' => [3, 3],
      'more items than the default' => [12, 12],
    ];
  }

  /**
   * Tests that processItem() adds to the count of earlier operations.
   */
  public function testProcessItemAccumulatesResults(): void {
    $context = ['results' => ['count' => 2]];

    GeneratedContentBatchService::processItem('taxonomy_term', 'tags', 3, $context);

    $this->assertSame(5, $context['results']['count']);
  }

  /**
   * Tests that processItem() throws for an unknown entity type and bundle.
   */
  public function testProcessItemUnknownGenerator(): void {
    $context = [];

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('No generator is registered for entity type "node" and bundle "unknown".');

    GeneratedContentBatchService::processItem('node', 'unknown', 1, $context);
  }

  /**
   * Tests processItemFinished() clears caches only on success.
   *
   * @param bool $success
   *   Success flag.
   * @param bool $expect_cleared
   *   Whether the seeded cache entry should be cleared.
   *
   * @dataProvider dataProviderProcessItemFinished
   */
  #[DataProvider('dataProviderProcessItemFinished')]
  public function testProcessItemFinished(bool $success, bool $expect_cleared): void {
    $cache = $this->container->get('cache.data');
    $cache->set('generated_content_test_key', 'seeded');
    $this->assertNotFalse($cache->get('generated_content_test_key'));

    GeneratedContentBatchService::processItemFinished($success, [], []);

    if ($expect_cleared) {
      $this->assertFalse($cache->get('generated_content_test_key'));
    }
    else {
      $hit = $cache->get('generated_content_test_key');
      $this->assertNotFalse($hit);
      $this->assertSame('seeded', $hit->data);
    }
  }

  /**
   * Data provider for testProcessItemFinished().
   *
   * @return array<string, array<mixed>>
   *   Provider data.
   */
  public static function dataProviderProcessItemFinished(): array {
    return [
      'success clears caches' => [TRUE, TRUE],
      'failure leaves caches intact' => [FALSE, FALSE],
    ];
  }

}
