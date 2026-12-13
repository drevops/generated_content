<?php

declare(strict_types=1);

namespace Drupal\generated_content;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Batch callbacks that create generated content per entity type and bundle.
 *
 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
 */
class GeneratedContentBatchService implements ContainerInjectionInterface {

  use StringTranslationTrait;

  /**
   * Class constructor.
   *
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The core messenger service.
   */
  public function __construct(
    /**
     * Drupal\Core\Messenger\MessengerInterface definition.
     */
    protected MessengerInterface $messenger,
  ) {
  }

  /**
   * {@inheritDoc}
   */
  public static function create(ContainerInterface $container): GeneratedContentBatchService {
    // @phpstan-ignore-next-line
    return new static(
      $container->get('messenger')
    );
  }

  /**
   * Batch process callback.
   *
   * @param string $entity_type
   *   Entity type.
   * @param string $bundle
   *   Bundle.
   * @param int|null $total
   *   Number of items to generate, or NULL to let the generator decide.
   * @param array<mixed> $context
   *   Context.
   *
   * @throws \InvalidArgumentException
   *   When no generator is registered for the entity type and bundle.
   */
  public static function processItem(string $entity_type, string $bundle, ?int $total, array &$context): void {
    $repository = GeneratedContentRepository::getInstance();

    $info = $repository->findInfo($entity_type, $bundle);
    if (!is_array($info)) {
      throw new \InvalidArgumentException(sprintf('No generator is registered for entity type "%s" and bundle "%s".', $entity_type, $bundle));
    }

    $configuration = $total === NULL ? [] : ['total' => $total];
    $count = (int) $repository->createSingle($info, $configuration);

    $context['results']['count'] = ($context['results']['count'] ?? 0) + $count;
    $context['message'] = strtr('Created @count @entity_type @bundle items.', [
      '@count' => $count,
      '@entity_type' => $entity_type,
      '@bundle' => $bundle,
    ]);
  }

  /**
   * Batch Finished callback.
   *
   * @param bool $success
   *   Success of the operation.
   * @param array<mixed> $results
   *   Array of results for post processing.
   * @param array<mixed> $operations
   *   Array of operations.
   */
  public static function processItemFinished(bool $success, array $results, array $operations): void {
    if ($success) {
      $repository = GeneratedContentRepository::getInstance();
      $repository->clearCaches();
    }
  }

}
