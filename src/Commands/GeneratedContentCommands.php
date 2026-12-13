<?php

declare(strict_types=1);

namespace Drupal\generated_content\Commands;

use Drupal\generated_content\GeneratedContentBatchService;
use Drupal\generated_content\GeneratedContentRepository;
use Drupal\Core\Batch\BatchBuilder;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drush\Commands\DrushCommands;

/**
 * A Drush command file for generated_content module.
 */
class GeneratedContentCommands extends DrushCommands {

  use StringTranslationTrait;

  /**
   * Constructs a new GeneratedContentCommands object.
   *
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerChannelFactory
   *   Logger service.
   */
  public function __construct(
    /**
     * Logger service.
     */
    private LoggerChannelFactoryInterface $loggerChannelFactory,
  ) {
    parent::__construct();
  }

  /**
   * Create generated content.
   *
   * @param string $entity_type
   *   Entity type.
   * @param string $bundle
   *   Entity bundle.
   * @param int|null $total
   *   Number of items to create. Omit to let the generator decide.
   *
   * @command generated-content:create-content
   *
   * @usage drush generated-content:create-content node page
   *   Create the default set of items that the node page generator defines.
   * @usage drush generated-content:create-content taxonomy_term tags 20
   *   Create 20 taxonomy_term tags items.
   *
   * @throws \InvalidArgumentException
   *   When the total is not a positive integer or no generator is registered
   *   for the entity type and bundle.
   */
  public function createContent(string $entity_type, string $bundle, ?int $total = NULL): void {
    $this->validateTotal($total);

    if (GeneratedContentRepository::getInstance()->findInfo($entity_type, $bundle) === FALSE) {
      throw new \InvalidArgumentException(sprintf('No generator is registered for entity type "%s" and bundle "%s".', $entity_type, $bundle));
    }

    $this->loggerChannelFactory->get('generated_content')->info('Generate content operations started.');

    $batch_builder = $this->buildBatch($entity_type, $bundle, $total);

    batch_set($batch_builder->toArray());
    drush_backend_batch_process();

    $this->loggerChannelFactory->get('generated_content')->info('Batch operations finished.');
  }

  /**
   * Validate the number of items to create.
   *
   * @param int|null $total
   *   Number of items to create, or NULL to let the generator decide.
   *
   * @throws \InvalidArgumentException
   *   When the total is less than 1.
   */
  protected function validateTotal(?int $total): void {
    if ($total !== NULL && $total < 1) {
      throw new \InvalidArgumentException(sprintf('The total must be a positive integer, %d given.', $total));
    }
  }

  /**
   * Build the BatchBuilder for a create-content run.
   *
   * Queues 1 GeneratedContentBatchService::processItem operation, which runs
   * the generator once with the requested total.
   *
   * @param string $entity_type
   *   Entity type.
   * @param string $bundle
   *   Entity bundle.
   * @param int|null $total
   *   Number of items to create, or NULL to let the generator decide.
   *
   * @return \Drupal\Core\Batch\BatchBuilder
   *   Configured batch builder.
   */
  protected function buildBatch(string $entity_type, string $bundle, ?int $total): BatchBuilder {
    $batch_builder = new BatchBuilder();

    $batch_builder->addOperation(GeneratedContentBatchService::class . '::processItem', [
      $entity_type,
      $bundle,
      $total,
    ]);

    return $batch_builder
      ->setTitle($this->t('Creating generated content for @entity_type @bundle', [
        '@entity_type' => $entity_type,
        '@bundle' => $bundle,
      ]))
      ->setFinishCallback(GeneratedContentBatchService::class . '::processItemFinished')
      ->setErrorMessage($this->t('Batch has encountered an error'));
  }

}
