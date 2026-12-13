<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\generated_content\GeneratedContentBatchService;
use Drupal\Core\Batch\BatchBuilder;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\generated_content\Commands\GeneratedContentCommands;

/**
 * Tests the GeneratedContentCommands Drush command.
 *
 * The createContent() entry point calls global batch_set() and
 * drush_backend_batch_process(), which can only be exercised in a
 * Functional environment. The total validation and the BatchBuilder
 * construction are the testable surface and are covered here via the
 * protected validateTotal() and buildBatch() methods.
 *
 * @group generated_content
 *
 * @covers \Drupal\generated_content\Commands\GeneratedContentCommands
 */
#[Group('generated_content')]
class GeneratedContentCommandsTest extends GeneratedContentUnitTestBase {

  /**
   * Tests that the constructor wires the logger factory.
   */
  public function testConstructorWiresLoggerFactory(): void {
    $logger_factory = $this->createStub(LoggerChannelFactoryInterface::class);
    $commands = new GeneratedContentCommands($logger_factory);

    $this->assertSame($logger_factory, self::getProtectedValue($commands, 'loggerChannelFactory'));
  }

  /**
   * Tests that buildBatch() queues a single operation with the total.
   *
   * @param int|null $total
   *   Total items requested.
   *
   * @dataProvider dataProviderBuildBatchOperation
   */
  #[DataProvider('dataProviderBuildBatchOperation')]
  public function testBuildBatchOperation(?int $total): void {
    $array = $this->callBuildBatch('user', 'user', $total);

    $this->assertCount(1, $array['operations']);

    [$callback, $args] = $array['operations'][0];
    $this->assertSame(GeneratedContentBatchService::class . '::processItem', $callback);
    $this->assertSame(['user', 'user', $total], $args);
  }

  /**
   * Data provider for testBuildBatchOperation().
   *
   * @return array<string, array<int|null>>
   *   Provider data.
   */
  public static function dataProviderBuildBatchOperation(): array {
    return [
      'no total' => [NULL],
      'one item' => [1],
      'fifty items' => [50],
      'one hundred items' => [100],
      'one thousand items' => [1000],
    ];
  }

  /**
   * Tests that buildBatch() wires finish callback and error message.
   */
  public function testBuildBatchCallbacksAndMessages(): void {
    $array = $this->callBuildBatch('node', 'article', 10);

    $this->assertSame(GeneratedContentBatchService::class . '::processItemFinished', $array['finished']);
    $this->assertNotEmpty((string) $array['error_message']);
    $this->assertSame('Creating generated content for node article', (string) $array['title']);
  }

  /**
   * Tests validateTotal().
   *
   * @param int|null $total
   *   Total items requested.
   * @param string|null $expected_exception
   *   Expected exception message, or NULL when the total is valid.
   *
   * @dataProvider dataProviderValidateTotal
   */
  #[DataProvider('dataProviderValidateTotal')]
  public function testValidateTotal(?int $total, ?string $expected_exception): void {
    $commands = new GeneratedContentCommands($this->createStub(LoggerChannelFactoryInterface::class));

    if ($expected_exception !== NULL) {
      $this->expectException(\InvalidArgumentException::class);
      $this->expectExceptionMessage($expected_exception);
    }

    self::callProtectedMethod($commands, 'validateTotal', [$total]);

    if ($expected_exception === NULL) {
      $this->addToAssertionCount(1);
    }
  }

  /**
   * Data provider for testValidateTotal().
   *
   * @return array<string, array<int|string|null>>
   *   Provider data.
   */
  public static function dataProviderValidateTotal(): array {
    return [
      'no total' => [NULL, NULL],
      'one item' => [1, NULL],
      'many items' => [500, NULL],
      'zero items' => [0, 'The total must be a positive integer, 0 given.'],
      'negative items' => [-5, 'The total must be a positive integer, -5 given.'],
    ];
  }

  /**
   * Build a Commands instance and call buildBatch().
   *
   * @param string $entity_type
   *   Entity type.
   * @param string $bundle
   *   Bundle.
   * @param int|null $total
   *   Total.
   *
   * @return array<mixed>
   *   The BatchBuilder->toArray() output.
   */
  protected function callBuildBatch(string $entity_type, string $bundle, ?int $total): array {
    $commands = new GeneratedContentCommands($this->createStub(LoggerChannelFactoryInterface::class));

    $translation = $this->createStub(TranslationInterface::class);
    $translation->method('translateString')->willReturnCallback(static fn($translatable): string => strtr((string) $translatable->getUntranslatedString(), $translatable->getArguments()));
    $commands->setStringTranslation($translation);

    $builder = self::callProtectedMethod($commands, 'buildBatch', [$entity_type, $bundle, $total]);
    $this->assertInstanceOf(BatchBuilder::class, $builder);

    return $builder->toArray();
  }

}
