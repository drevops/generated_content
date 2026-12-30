<?php

declare(strict_types=1);

namespace Drupal\generated_content;

use Drupal\Component\Utility\SortArray;
use Drupal\Core\Database\Connection;
use Drupal\Core\Database\Statement\FetchAs;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\DependencyInjection\DependencySerializationTrait;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\generated_content\Plugin\GeneratedContent\GeneratedContentPluginManager;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Utility\Error;
use Drupal\file\FileInterface;
use Drupal\generated_content\Helpers\GeneratedContentAssetGenerator;
use Drupal\user\EntityOwnerInterface;
use Psr\Log\LogLevel;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Repository class to manage generated content items.
 *
 * @package \Drupal\generated_content
 */
class GeneratedContentRepository implements ContainerInjectionInterface {

  use DependencySerializationTrait;

  /**
   * The repository singleton instances keyed by class name.
   *
   * @var array<string, \Drupal\generated_content\GeneratedContentRepository>
   */
  protected static array $instances = [];

  /**
   * Array of discovered information about entities.
   *
   * @var array<mixed>
   */
  protected array $info = [];

  /**
   * The entities.
   *
   * @var array<mixed>
   */
  protected array $entities;

  /**
   * GeneratedContentRepository constructor.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function __construct(
    /**
     * Messenger service.
     */
    protected MessengerInterface $messenger,
    /**
     * Entity type manager service.
     */
    protected EntityTypeManagerInterface $entityTypeManager,
    /**
     * Logger channel.
     */
    protected LoggerChannelInterface $loggerChannel,
    /**
     * Database connection.
     */
    protected Connection $database,
    /**
     * Container.
     */
    protected ContainerInterface $container,
    /**
     * Plugin manager.
     */
    protected GeneratedContentPluginManager $pluginManager,
    /**
     * Progress logger.
     */
    protected GeneratedContentLogger $logger,
  ) {
    $this->entities = $this->loadEntities();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    // @phpstan-ignore new.static
    return new static(
      $container->get('messenger'),
      $container->get('entity_type.manager'),
      $container->get('logger.channel.generated_content'),
      $container->get('database'),
      $container,
      $container->get('plugin.manager.generated_content'),
      $container->get('generated_content.logger'),
    );
  }

  /**
   * Get the repository instance.
   *
   * @return static
   *   The repository.
   */
  public static function getInstance(): static {
    if (empty(self::$instances[static::class])) {
      /** @var static $instance */
      $instance = \Drupal::service('class_resolver')
        ->getInstanceFromDefinition(static::class);
      self::$instances[static::class] = $instance;
    }

    /** @var static $instance */
    $instance = self::$instances[static::class];

    return $instance;
  }

  /**
   * Reset singleton instance.
   *
   * @return static
   *   A new singleton instance.
   */
  public function reset(): static {
    self::$instances = [];

    return static::getInstance();
  }

  /**
   * Get information about entities.
   *
   * @param bool $reset
   *   Flag to reset previously collected information.
   *
   * @return array<mixed>
   *   Array of information about entities.
   */
  public function getInfo(bool $reset = FALSE): array {
    if ($this->info === [] || $reset) {
      $this->info = $this->collectInfo();
    }

    return $this->info;
  }

  /**
   * Find info for provided entity type and bundle.
   *
   * @param string $entity_type
   *   Entity type.
   * @param string|null $bundle
   *   Bundle.
   *
   * @return bool|mixed
   *   Array of info about an entity or FALSE if no such entity was found.
   */
  public function findInfo(string $entity_type, ?string $bundle = NULL) {
    $bundle = $bundle ?: $entity_type;

    foreach ($this->getInfo() as $item) {
      if ($item['entity_type'] == $entity_type && $item['bundle'] == $bundle) {
        return $item;
      }
    }

    return FALSE;
  }

  /**
   * Process creation of specified entities.
   *
   * @param array<mixed> $filter
   *   (optional) Multi-dimensional array of filtered items to process.
   *   The First level key is an entity type and the second is a bundle. Value
   *   is a boolean TRUE.
   * @param bool $clear_caches
   *   Flag to clear caches after all items were created.
   *
   * @return int
   *   Number of created items.
   */
  public function createEntities(array $filter = [], bool $clear_caches = TRUE): int {
    $info = $this->getInfo();

    $total = 0;
    foreach ($info as $item) {
      if ($filter !== [] && empty($filter[$item['entity_type']][$item['bundle']])) {
        continue;
      }
      $total += $this->createSingle($item);
    }

    if ($clear_caches) {
      $this->clearCaches();
    }

    $this->logger->log('Created all generated content.');

    return $total;
  }

  /**
   * Process creation of specified entities in a batch.
   *
   * @param array<mixed>|null $info
   *   Info.
   */
  public function createBatch(?array $info = NULL): void {
    $info = $info ?: $this->getInfo();
    // Every info item needs to be set only once.
    GeneratedContentBatch::set('create', $info, 1);
  }

  /**
   * Process single entity definition.
   *
   * @param array<mixed> $info
   *   Entity definition information.
   * @param array<mixed> $configuration
   *   (optional) Configuration passed to the generator plugin, such as
   *   'total'.
   */
  public function createSingle(array $info, array $configuration = []): ?int {
    /** @var \Drupal\generated_content\Plugin\GeneratedContent\GeneratedContentPluginInterface $plugin */
    $plugin = $this->pluginManager->createInstance($info['#plugin_id'], $configuration);
    $entities = $plugin->generate();
    $this->logger->log(sprintf('Created generated content entities "%s" with bundle "%s".', $info['entity_type'], $info['bundle']));
    $this->addEntities($entities, $info['#tracking']);
    $total = count($entities);
    unset($entities);

    return $total;
  }

  /**
   * Process removal of specified entities.
   *
   * @param array<mixed>|null $info
   *   Info.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function remove(?array $info = NULL): void {
    $info = $info ?: $this->getInfo();

    foreach ($info as $item) {
      $this->removeSingle($item);
    }

    $this->entities = $this->loadEntities();

    $this->clearCaches();
    $this->messenger->addMessage('Removed all generated content.');
  }

  /**
   * Remove specified generated content entities.
   *
   * @param array<mixed>|null $info
   *   Info.
   */
  public function removeBatch(?array $info = NULL): void {
    $info = $info ?: $this->getInfo();
    GeneratedContentBatch::set('remove', $info, 1);
  }

  /**
   * Process regeneration of specified entities in a batch.
   *
   * @param array<mixed>|null $info
   *   Info.
   */
  public function regenerateBatch(?array $info = NULL): void {
    $info = $info ?: $this->getInfo();
    GeneratedContentBatch::set('regenerate', $info, 1);
  }

  /**
   * Cleanup content.
   *
   * @param array<mixed> $info
   *   Info.
   */
  public function removeSingle(array $info): void {
    $this->removeTrackedEntities($info['entity_type'], $info['bundle']);
    $this->messenger->addMessage(sprintf('Removed all generated content entities "%s" in bundle "%s"', $info['entity_type'], $info['bundle']));
  }

  /**
   * Remove all tracked entities, regardless of the generator that created them.
   */
  public function removeAll(): void {
    $this->removeTrackedEntities();
    $this->clearCaches();
  }

  /**
   * Check if the repository is empty.
   *
   * @return bool
   *   TRUE if there are no entities in the repository.
   */
  public function isEmpty(): bool {
    return $this->database->select('generated_content')->countQuery()->execute()->fetchField() == 0;
  }

  /**
   * Clear all required caches.
   */
  public function clearCaches(): void {
    $caches = [
      'data',
      'dynamic_page_cache',
      'entity',
      'page',
      'render',
    ];

    foreach ($caches as $cache_id) {
      try {
        /** @var \Drupal\Core\Cache\CacheBackendInterface $cache */
        $cache = $this->container->get('cache.' . $cache_id);
        $cache->deleteAll();
      }
      catch (\Exception) {
        // Noop.
      }
    }
  }

  /**
   * Collect information about entities to process.
   *
   * @return array<mixed>
   *   Array of information records about each entity type and bundle.
   */
  protected function collectInfo(): array {
    $definitions = $this->pluginManager->getDefinitions();
    $available = [];

    foreach ($definitions as $id => $definition) {
      $entity_type = $definition['entity_type'];
      $bundle = $definition['bundle'];
      $key = $entity_type . '__' . $bundle;
      $available[$key] = [
        'entity_type' => $entity_type,
        'bundle' => $bundle,
        '#plugin_id' => $id,
        '#tracking' => $definition['tracking'] ?? TRUE,
        '#configurable_total' => $definition['configurable_total'] ?? FALSE,
        '#weight' => $definition['weight'] ?? 0,
        '#module' => $definition['provider'],
        '#label' => $definition['label'] ?? NULL,
      ];
    }

    uasort($available, SortArray::sortByWeightProperty(...));

    return $available;
  }

  /**
   * Load all entities from the database.
   *
   * @param bool $load_entities
   *   Load full entities or not.
   *
   * @return array<mixed>
   *   Entities, or tracked entity IDs when $load_entities is FALSE, keyed by
   *   entity type, bundle and entity ID. A bundle whose tracked entities no
   *   longer exist holds an empty array of entities.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function loadEntities(bool $load_entities = TRUE): array {
    $result = [];
    $data = $this->database
      ->select('generated_content', 'gc')
      ->fields('gc')
      ->execute()
      ->fetchAll(FetchAs::Associative);

    foreach ($data as $item) {
      $result[$item['entity_type']][$item['bundle']][$item['entity_id']] = $item['entity_id'];
    }

    if (!$load_entities) {
      return $result;
    }

    $entity_type_manager = $this->entityTypeManager;
    foreach ($result as $entity_type_id => $bundles) {
      foreach ($bundles as $bundle_id => $entity_ids) {
        $result[$entity_type_id][$bundle_id] = $entity_type_manager
          ->getStorage((string) $entity_type_id)
          ->loadMultiple($entity_ids);
      }
    }

    return $result;
  }

  /**
   * Add a generated content entity to the repository.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity.
   * @param string|null $entity_type
   *   Override entity type with a custom value.
   * @param string|null $bundle
   *   Override bundle with a custom value.
   * @param bool $tracking
   *   Whether to track the entities.
   */
  protected function addEntity(EntityInterface $entity, ?string $entity_type = NULL, ?string $bundle = NULL, bool $tracking = TRUE): void {
    $entity_type = $entity_type ?: $entity->getEntityTypeId();
    $bundle = $bundle ?: $entity->bundle();

    $this->entities[$entity_type][$bundle][$entity->id()] = $entity;
    if ($tracking) {
      $this->trackEntity($entity);
    }
  }

  /**
   * Add multiple generated content entities to the repository.
   *
   * @param \Drupal\Core\Entity\EntityInterface[] $entities
   *   The array of entities.
   * @param bool $tracking
   *   Whether to track the entities.
   */
  public function addEntities(array $entities, bool $tracking = TRUE): void {
    foreach ($entities as $entity) {
      $this->addEntity($entity, NULL, NULL, $tracking);
    }
  }

  /**
   * Add multiple generated content entities to the repository without tracking.
   *
   * Used to update in-memory entities without writing them to DB.
   *
   * @param \Drupal\Core\Entity\EntityInterface[] $entities
   *   The array of entities.
   */
  public function addEntitiesNoTracking(array $entities): void {
    foreach ($entities as $entity) {
      $this->addEntity($entity, NULL, NULL, FALSE);
    }
  }

  /**
   * Get generated content entities.
   *
   * @param string|null $entity_type
   *   Entity type ID, eg. node or taxonomy_term.
   * @param string|null $bundle
   *   Bundle, eg. page, landing_page.
   * @param bool $reset
   *   Flag to reset internal cache.
   *
   * @return array<mixed>
   *   The list of entities. Tracked entities that do not exist when the list is
   *   loaded from the database are left out.
   */
  public function getEntities(?string $entity_type = NULL, ?string $bundle = NULL, bool $reset = FALSE): array {
    if ($this->entities === [] || $reset) {
      $this->entities = $this->loadEntities();
    }

    if (!$entity_type) {
      return $this->entities;
    }

    if (!isset($this->entities[$entity_type])) {
      return [];
    }

    if (!$bundle) {
      return $this->entities[$entity_type];
    }

    return $this->entities[$entity_type][$bundle] ?? [];
  }

  /**
   * Track the entity permanently in the generated content table.
   *
   * A reused file that the module did not create is not tracked.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity.
   */
  protected function trackEntity(EntityInterface $entity): void {
    if ($entity instanceof FileInterface && GeneratedContentAssetGenerator::isReusedFile($entity)) {
      return;
    }

    try {
      $data = [
        'entity_type' => $entity->getEntityTypeId(),
        'bundle' => $entity->bundle(),
        'entity_id' => $entity->id(),
      ];
      $this->database->merge('generated_content')
        ->keys($data)
        ->updateFields($data)
        ->execute();
    }
    catch (\Exception $exception) {
      // @codeCoverageIgnoreStart
      $this->loggerChannel->log(LogLevel::ERROR, Error::DEFAULT_ERROR_MESSAGE, Error::decodeException($exception));
      // @codeCoverageIgnoreEnd
    }
  }

  /**
   * Remove all tracked entities.
   *
   * @param string|null $entity_type
   *   Entity type.
   * @param string|null $bundle
   *   Bundle.
   * @param string|int|null $entity_id
   *   Entity id.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   *   When untracked content can't be kept. No tracked entity is deleted then.
   */
  protected function removeTrackedEntities(?string $entity_type = NULL, ?string $bundle = NULL, $entity_id = NULL): void {
    $bundle = $bundle ?: $entity_type;

    try {
      if (!$this->database->schema()->tableExists('generated_content')) {
        return;
      }

      $query = $this->database->select('generated_content', 'gc')
        ->fields('gc');

      if ($entity_type) {
        $query->condition('entity_type', $entity_type);
      }
      if ($bundle) {
        $query->condition('bundle', $bundle);
      }
      if ($entity_id) {
        $query->condition('entity_id', $entity_id);
      }

      $query = $query->execute();

      $results = $query->fetchAll(FetchAs::Associative);
    }
    catch (\Exception $exception) {
      // @codeCoverageIgnoreStart
      $this->loggerChannel->log(LogLevel::ERROR, Error::DEFAULT_ERROR_MESSAGE, Error::decodeException($exception));

      return;
      // @codeCoverageIgnoreEnd
    }

    // A failure must reach the caller, so it creates no replacements for the
    // tracked entities that remain.
    $this->detachUntrackedTerms($this->filterEntityIds($results, 'taxonomy_term'));
    $this->reassignUntrackedContent($this->filterEntityIds($results, 'user'));

    foreach ($results as $result) {
      try {
        $entity = $this->entityTypeManager->getStorage($result['entity_type'])
          ->load($result['entity_id']);
        if ($entity) {
          $entity->delete();
          unset($this->entities[$result['entity_type']][$result['bundle']][$result['entity_id']]);
        }
      }
      catch (\Exception $exception) {
        // @codeCoverageIgnoreStart
        $this->loggerChannel->log(LogLevel::ERROR, Error::DEFAULT_ERROR_MESSAGE, Error::decodeException($exception));
        // @codeCoverageIgnoreEnd
      }
    }
  }

  /**
   * Get the entity IDs of one entity type from tracking table rows.
   *
   * @param array<mixed> $rows
   *   Rows of the tracking table.
   * @param string $entity_type
   *   Entity type.
   *
   * @return array<int|string>
   *   Entity IDs.
   */
  protected function filterEntityIds(array $rows, string $entity_type): array {
    return array_column(array_filter($rows, fn(array $row): bool => $row['entity_type'] === $entity_type), 'entity_id');
  }

  /**
   * Get the entity IDs that have no row in the tracking table.
   *
   * @param string $entity_type
   *   Entity type.
   * @param array<int|string> $entity_ids
   *   Entity IDs to check.
   *
   * @return array<int|string>
   *   Untracked entity IDs.
   */
  protected function getUntrackedIds(string $entity_type, array $entity_ids): array {
    $tracked_ids = $this->database->select('generated_content', 'gc')
      ->fields('gc', ['entity_id'])
      ->condition('entity_type', $entity_type)
      ->execute()
      ->fetchCol();

    return array_diff($entity_ids, $tracked_ids);
  }

  /**
   * Remove terms from the parents of their untracked child terms.
   *
   * Core deletes a term together with its last parent. A child term with no
   * other parent moves to the root of the vocabulary.
   *
   * @param array<int|string> $term_ids
   *   IDs of the terms to remove from the parents.
   */
  protected function detachUntrackedTerms(array $term_ids): void {
    if ($term_ids === []) {
      return;
    }

    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $child_ids = $storage->getQuery()->accessCheck(FALSE)->condition('parent', $term_ids, 'IN')->execute();

    /** @var \Drupal\taxonomy\TermInterface $child */
    foreach ($storage->loadMultiple($this->getUntrackedIds('taxonomy_term', $child_ids)) as $child) {
      $child->get('parent')->filter(fn($item): bool => !in_array($item->target_id, $term_ids));
      // Content moderation forces a new revision unless the entity is syncing.
      $child->setNewRevision(FALSE);
      $child->setSyncing(TRUE);
      $child->save();
    }
  }

  /**
   * Reassign untracked nodes and comments of users to the anonymous user.
   *
   * Core deletes the nodes, node revisions and comments of a deleted user.
   *
   * @param array<int|string> $user_ids
   *   IDs of the users that own the content.
   */
  protected function reassignUntrackedContent(array $user_ids): void {
    if ($user_ids === []) {
      return;
    }

    foreach (['node', 'comment'] as $entity_type) {
      if (!$this->entityTypeManager->hasDefinition($entity_type)) {
        continue;
      }

      $storage = $this->entityTypeManager->getStorage($entity_type);
      $query = $storage->getQuery()->accessCheck(FALSE)->condition('uid', $user_ids, 'IN');

      if ($storage->getEntityType()->isRevisionable()) {
        // The result is keyed by revision ID.
        $revision_ids = array_keys($this->getUntrackedIds($entity_type, $query->allRevisions()->execute()));
        $entities = $storage->loadMultipleRevisions($revision_ids);
      }
      else {
        $entities = $storage->loadMultiple($this->getUntrackedIds($entity_type, $query->execute()));
      }

      foreach ($entities as $entity) {
        $this->reassignOwner($entity, $user_ids);
      }
    }
  }

  /**
   * Reassign the translations of an entity to the anonymous user.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity, or 1 of its revisions.
   * @param array<int|string> $user_ids
   *   IDs of the owners to replace.
   */
  protected function reassignOwner(EntityInterface $entity, array $user_ids): void {
    if (!$entity instanceof ContentEntityInterface) {
      return;
    }

    foreach (array_keys($entity->getTranslationLanguages()) as $langcode) {
      $translation = $entity->getTranslation($langcode);

      if ($translation instanceof EntityOwnerInterface && in_array($translation->getOwnerId(), $user_ids)) {
        $translation->setOwnerId(0);
      }
    }

    if ($entity->getEntityType()->isRevisionable()) {
      $entity->setNewRevision(FALSE);
    }

    $entity->setSyncing(TRUE);
    $entity->save();
  }

}
