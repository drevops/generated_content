<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use Drupal\generated_content\GeneratedContentRepository;
use Drupal\generated_content\Helpers\GeneratedContentHelper;

/**
 * Tests getInstance() returns correct subclass instances.
 *
 * @group generated_content
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentGetInstanceTest extends GeneratedContentKernelTestBase {

  /**
   * Test that Helper::getInstance() returns instance of the called class.
   */
  public function testHelperGetInstanceReturnsSubclass(): void {
    $parent = GeneratedContentHelper::getInstance();
    $this->assertSame(GeneratedContentHelper::class, $parent::class);

    $child = GeneratedContentHelperTestSubclass::getInstance();
    $this->assertSame(GeneratedContentHelperTestSubclass::class, $child::class);

    // Calling parent again should still return parent instance.
    $this->assertSame($parent, GeneratedContentHelper::getInstance());
  }

  /**
   * Test that Repository::getInstance() returns instance of the called class.
   */
  public function testRepositoryGetInstanceReturnsSubclass(): void {
    $parent = GeneratedContentRepository::getInstance();
    $this->assertSame(GeneratedContentRepository::class, $parent::class);

    $child = GeneratedContentRepositoryTestSubclass::getInstance();
    $this->assertSame(GeneratedContentRepositoryTestSubclass::class, $child::class);
  }

}

/**
 * Test subclass of GeneratedContentHelper.
 */
class GeneratedContentHelperTestSubclass extends GeneratedContentHelper {

  /**
   * Custom method to verify the subclass is used.
   */
  public static function customMethod(): string {
    return 'subclass';
  }

}

/**
 * Test subclass of GeneratedContentRepository.
 */
class GeneratedContentRepositoryTestSubclass extends GeneratedContentRepository {

  /**
   * Custom method to verify the subclass is used.
   */
  public function customMethod(): string {
    return 'subclass';
  }

}
