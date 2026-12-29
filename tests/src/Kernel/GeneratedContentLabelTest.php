<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\generated_content\GeneratedContentRepository;

/**
 * Tests the '#label' info key.
 *
 * @group generated_content
 *
 * @covers \Drupal\generated_content\GeneratedContentRepository
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentLabelTest extends GeneratedContentKernelTestBase {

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
    'generated_content_label_test',
  ];

  /**
   * Tests getInfo() exposes the label of the plugin definition.
   *
   * @param string $entity_type
   *   Entity type.
   * @param string $bundle
   *   Bundle.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|string|null $expected
   *   Expected label.
   *
   * @dataProvider dataProviderGetInfoLabel
   */
  #[DataProvider('dataProviderGetInfoLabel')]
  public function testGetInfoLabel(string $entity_type, string $bundle, TranslatableMarkup|string|null $expected): void {
    $info = GeneratedContentRepository::getInstance()->findInfo($entity_type, $bundle);

    $this->assertIsArray($info);
    $this->assertArrayHasKey('#label', $info);
    $this->assertEquals($expected, $info['#label']);
  }

  /**
   * Data provider for testGetInfoLabel().
   *
   * @return array<string, array<mixed>>
   *   Provider data.
   */
  public static function dataProviderGetInfoLabel(): array {
    return [
      'label from the attribute' => ['taxonomy_term', 'tags', new TranslatableMarkup('Demo tags')],
      'label from the alter hook' => ['user', 'user', '<em>Altered</em> label'],
      'no label' => ['node', 'page', NULL],
    ];
  }

}
