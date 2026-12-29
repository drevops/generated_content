<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use Drupal\generated_content\Form\GeneratedContentForm;
use Drupal\generated_content\GeneratedContentRepository;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the requirements that the example modules declare.
 *
 * Only the modules that every site has are installed up front, so each example
 * module has to bring in the rest through its own dependencies.
 *
 * @group generated_content
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentExampleModulesInstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
  }

  /**
   * Tests that an example module installs what its generators use.
   *
   * @param string $module
   *   Example module.
   * @param string[] $expected
   *   Modules expected to be installed with it.
   */
  #[DataProvider('dataProviderInstall')]
  public function testInstall(string $module, array $expected): void {
    \Drupal::service('module_installer')->install([$module]);

    $this->assertSame([], array_diff($expected, array_keys(\Drupal::moduleHandler()->getModuleList())));

    // The page links to a route of each entity type that has a generator.
    $form = \Drupal::formBuilder()->getForm(GeneratedContentForm::class);
    $this->assertArrayHasKey('taxonomy_term__tags', $form['table']);
  }

  /**
   * Data provider for testInstall().
   *
   * @return array<string, array{string, string[]}>
   *   Example module and the modules it uses.
   */
  public static function dataProviderInstall(): array {
    return [
      'example 1' => ['generated_content_example1', ['generated_content', 'file', 'image', 'media', 'taxonomy', 'user']],
      'example 2' => ['generated_content_example2', ['generated_content', 'file', 'media', 'node', 'path', 'taxonomy', 'text']],
    ];
  }

  /**
   * Tests that an example module supports the same core as the main module.
   */
  #[DataProvider('dataProviderCoreVersionRequirement')]
  public function testCoreVersionRequirement(string $module): void {
    $info = \Drupal::service('extension.list.module')->getAllAvailableInfo();

    $this->assertSame($info['generated_content']['core_version_requirement'], $info[$module]['core_version_requirement']);
  }

  /**
   * Data provider for testCoreVersionRequirement().
   *
   * @return array<string, array{string}>
   *   Example module.
   */
  public static function dataProviderCoreVersionRequirement(): array {
    return [
      'example 1' => ['generated_content_example1'],
      'example 2' => ['generated_content_example2'],
    ];
  }

  /**
   * Tests generated pages and the uninstallation of the main module.
   */
  public function testGenerateAndUninstall(): void {
    \Drupal::service('module_installer')->install(['generated_content_example1', 'generated_content_example2']);
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();

    $total = GeneratedContentRepository::getInstance()->createEntities(['node' => ['page' => TRUE]]);

    $this->assertSame(3, $total);
    $nodes = Node::loadMultiple();
    $this->assertCount(3, $nodes);
    $this->assertSame('/generated-content/page/Demo-Page-default-values', reset($nodes)->get('path')->alias);

    \Drupal::service('module_installer')->uninstall(['generated_content']);

    $installed = array_keys(\Drupal::moduleHandler()->getModuleList());
    $this->assertSame([], array_intersect(['generated_content', 'generated_content_example1', 'generated_content_example2'], $installed));
    \Drupal::entityTypeManager()->getStorage('node')->resetCache();
    $this->assertSame([], Node::loadMultiple());
  }

}
