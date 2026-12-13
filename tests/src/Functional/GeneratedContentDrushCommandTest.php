<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Functional;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use Drush\TestTraits\DrushTestTrait;

/**
 * Test Drush command.
 *
 * @group generated_content
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentDrushCommandTest extends GeneratedContentFunctionalTestBase {

  use DrushTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'generated_content_example2',
    'generated_content',
  ];

  /**
   * Test generated content drush command.
   */
  public function testGeneratedContentDrushCommand(): void {
    $this->drush('generated-content:create-content', ['node', 'page', '3']);
    $output = $this->getSimplifiedErrorOutput();
    $this->assertStringContainsString('Created generated content entities "node" with bundle "page"', $output);
  }

  /**
   * Test that the total sets the number of items a generator creates.
   */
  public function testGeneratedContentDrushCommandTotal(): void {
    $this->drush('generated-content:create-content', ['taxonomy_term', 'tags', '3']);
    $this->assertSame(3, $this->countTerms());

    // A total above 50 runs the generator once.
    $this->drush('generated-content:create-content', ['taxonomy_term', 'tags', '60']);
    $this->assertSame(63, $this->countTerms());

    // Without a total, the generator creates its default set.
    $this->drush('generated-content:create-content', ['taxonomy_term', 'tags']);
    $this->assertSame(73, $this->countTerms());
  }

  /**
   * Test that the command rejects invalid arguments.
   */
  public function testGeneratedContentDrushCommandInvalidArguments(): void {
    $this->drush('generated-content:create-content', ['taxonomy_term', 'tags', '0'], [], NULL, NULL, 1);
    $this->assertStringContainsString('The total must be a positive integer, 0 given.', $this->getErrorOutput());

    $this->drush('generated-content:create-content', ['node', 'unknown', '1'], [], NULL, NULL, 1);
    $this->assertStringContainsString('No generator is registered for entity type "node" and bundle "unknown".', $this->getErrorOutput());

    $this->assertSame(0, $this->countTerms());
  }

  /**
   * Count the taxonomy terms in storage.
   */
  protected function countTerms(): int {
    $storage = $this->container->get('entity_type.manager')->getStorage('taxonomy_term');
    $storage->resetCache();

    return (int) $storage->getQuery()->accessCheck(FALSE)->count()->execute();
  }

}
