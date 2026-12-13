<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\generated_content\GeneratedContentBatch;
use Drupal\generated_content\GeneratedContentRepository;
use Drupal\taxonomy\Entity\Vocabulary;

/**
 * Tests the 'configurable_total' attribute and the '#total' info key.
 *
 * @group generated_content
 *
 * @covers \Drupal\generated_content\GeneratedContentRepository
 * @covers \Drupal\generated_content\GeneratedContentBatch
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentConfigurableTotalTest extends GeneratedContentKernelTestBase {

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
   * Tests getInfo() exposes the 'configurable_total' attribute value.
   */
  public function testGetInfoConfigurableTotal(): void {
    $repository = GeneratedContentRepository::getInstance();

    // example2 tags declares configurable_total: TRUE.
    $configurable = $repository->findInfo('taxonomy_term', 'tags');
    $this->assertIsArray($configurable);
    $this->assertTrue($configurable['#configurable_total']);

    // example2 node page does not declare it.
    $default = $repository->findInfo('node', 'page');
    $this->assertIsArray($default);
    $this->assertFalse($default['#configurable_total']);
  }

  /**
   * Tests createSingle() passes '#total' to the generator.
   *
   * @param int|null $total
   *   The '#total' info value, or NULL to leave it unset.
   * @param int $expected_count
   *   Expected number of created terms.
   *
   * @dataProvider dataProviderCreateSingleTotal
   */
  #[DataProvider('dataProviderCreateSingleTotal')]
  public function testCreateSingleTotal(?int $total, int $expected_count): void {
    $info = GeneratedContentRepository::getInstance()->findInfo('taxonomy_term', 'tags');
    $this->assertIsArray($info);

    if ($total !== NULL) {
      $info['#total'] = $total;
    }

    $context = [];
    GeneratedContentBatch::createSingle($info, 1, $context);

    $count = $this->container->get('entity_type.manager')->getStorage('taxonomy_term')->getQuery()->accessCheck(FALSE)->count()->execute();
    $this->assertSame($expected_count, (int) $count);
  }

  /**
   * Data provider for testCreateSingleTotal().
   *
   * @return array<string, array<int|null>>
   *   Provider data.
   */
  public static function dataProviderCreateSingleTotal(): array {
    return [
      'no total uses the generator default' => [NULL, 10],
      'total below the default' => [4, 4],
      'total above the default' => [15, 15],
    ];
  }

}
