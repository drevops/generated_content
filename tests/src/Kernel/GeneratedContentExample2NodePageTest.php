<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\generated_content_example2\Plugin\GeneratedContent\NodePage;
use Drupal\node\NodeInterface;

/**
 * Tests the example2 NodePage plugin.
 *
 * @group generated_content
 *
 * @covers \Drupal\generated_content_example2\Plugin\GeneratedContent\NodePage
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentExample2NodePageTest extends GeneratedContentKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'file',
    'taxonomy',
    'generated_content',
    'generated_content_example1',
    'generated_content_example2',
  ];

  /**
   * Tests that variationToFields() replaces disallowed alias characters.
   */
  #[DataProvider('dataProviderVariationToFieldsAlias')]
  public function testVariationToFieldsAlias(string $title, string $expected): void {
    /** @var \Drupal\generated_content_example2\Plugin\GeneratedContent\NodePage $plugin */
    $plugin = $this->container->get('plugin.manager.generated_content')->createInstance('example2_node_page');
    $this->assertInstanceOf(NodePage::class, $plugin);

    $node = $this->createMock(NodeInterface::class);
    $node->expects($this->once())->method('setTitle')->with($title);
    $node->expects($this->once())->method('set')->with('path', ['pathauto' => FALSE, 'alias' => $expected]);

    $plugin->variationToFields($node, ['title' => $title, 'alias' => '/generated-content/page/{title}']);
  }

  /**
   * Data provider for testVariationToFieldsAlias().
   *
   * @return array<string, array{string, string}>
   *   Title and expected alias.
   */
  public static function dataProviderVariationToFieldsAlias(): array {
    return [
      'allowed characters only' => ['Demo-Page-1', '/generated-content/page/Demo-Page-1'],
      'space' => ['Demo Page', '/generated-content/page/Demo-Page'],
      'comma and space' => ['Demo Page, Body', '/generated-content/page/Demo-Page-Body'],
      'slash' => ['Demo/Page', '/generated-content/page/Demo-Page'],
      'non-ASCII' => ['Démo Page', '/generated-content/page/D-mo-Page'],
    ];
  }

}
