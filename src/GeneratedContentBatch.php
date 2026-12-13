<?php

declare(strict_types=1);

namespace Drupal\generated_content;

/**
 * Batch processing for generated content items.
 *
 * @package Drupal\generated_content
 *
 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
 */
class GeneratedContentBatch {

  /**
   * Queue a batch that creates, removes or regenerates the given info items.
   *
   * @param string $op
   *   Operation: 'create', 'remove' or 'regenerate'.
   * @param array<mixed> $info_items
   *   Info items.
   * @param int $total
   *   Number of calls each operation takes to finish.
   */
  public static function set(string $op, array $info_items, int $total): void {
    $batch = [
      'title' => t('Processing generated content'),
      'operations' => [],
      'finished' => GeneratedContentBatch::class . '::finished',
    ];

    if ($op === 'regenerate') {
      foreach ($info_items as $info_item) {
        $batch['operations'][] = [
          GeneratedContentBatch::class . '::removeSingle',
          [$info_item, $total],
        ];
      }
      foreach ($info_items as $info_item) {
        $batch['operations'][] = [
          GeneratedContentBatch::class . '::createSingle',
          [$info_item, $total],
        ];
      }
    }
    else {
      foreach ($info_items as $info_item) {
        $batch['operations'][] = [
          $op === 'create' ? GeneratedContentBatch::class . '::createSingle' : GeneratedContentBatch::class . '::removeSingle',
          [$info_item, $total],
        ];
      }
    }

    batch_set($batch);
  }

  /**
   * Create single item batch callback.
   *
   * @param array<mixed> $info_item
   *   Info item. An optional '#total' key is passed to the generator as its
   *   'total' configuration value.
   * @param int $total
   *   Total.
   * @param array<mixed> $context
   *   Context.
   */
  public static function createSingle(array $info_item, int $total, array &$context): void {
    $context['sandbox']['count'] ??= 0;
    // Results are shared by all operations in the batch, so the sandbox
    // reset at the start of each operation must not clear them.
    $context['results']['count'] ??= 0;

    $repository = GeneratedContentRepository::getInstance();
    $repository->createSingle($info_item, isset($info_item['#total']) ? ['total' => $info_item['#total']] : []);

    $context['sandbox']['count'] += 1;
    $context['results']['count'] += 1;
    $context['finished'] = $context['sandbox']['count'] / $total;

    $context['message'] = t('Creating @entity_type @bundle items', [
      '@entity_type' => $info_item['entity_type'],
      '@bundle' => $info_item['bundle'],
    ]);
  }

  /**
   * Remove single item batch callback.
   *
   * @param array<mixed> $info_item
   *   Info item.
   * @param int $total
   *   Total.
   * @param array<mixed> $context
   *   Context.
   */
  public static function removeSingle(array $info_item, int $total, array &$context): void {
    $context['sandbox']['count'] ??= 0;
    $context['results']['count'] ??= 0;

    $repository = GeneratedContentRepository::getInstance();
    $repository->removeSingle($info_item);

    $context['sandbox']['count'] += 1;
    $context['results']['count'] += 1;
    $context['finished'] = $context['sandbox']['count'] / $total;

    $context['message'] = t('Deleting @entity_type @bundle items', [
      '@entity_type' => $info_item['entity_type'],
      '@bundle' => $info_item['bundle'],
    ]);
  }

  /**
   * Finish batch callback.
   *
   * @param bool $success
   *   Success or not.
   * @param array<mixed> $results
   *   Results.
   * @param array<mixed> $operations
   *   Operations.
   */
  public static function finished(bool $success, array $results, array $operations): void {
    // The 'success' parameter means no fatal PHP errors were detected. All
    // other error management should be handled using 'results'.
    $message = t('Finished with an error.');
    if ($success) {
      $repository = GeneratedContentRepository::getInstance();
      $repository->clearCaches();

      $message = \Drupal::translation()->formatPlural(
        $results['count'],
        'One item processed.', '@count items processed.'
      );
    }

    \Drupal::messenger()->addMessage($message);
  }

}
