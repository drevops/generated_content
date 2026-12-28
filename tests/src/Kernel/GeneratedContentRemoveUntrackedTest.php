<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use Drupal\comment\Entity\Comment;
use Drupal\comment\Tests\CommentTestTrait;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\file\FileInterface;
use Drupal\generated_content\GeneratedContentRepository;
use Drupal\generated_content\Helpers\GeneratedContentAssetGenerator;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\TermInterface;
use Drupal\Tests\content_moderation\Traits\ContentModerationTestTrait;
use Drupal\Tests\generated_content\Traits\GeneratedContentTestFileTrait;
use Drupal\Tests\generated_content\Traits\GeneratedContentTestTermTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that removing tracked entities keeps the untracked ones.
 *
 * @group generated_content
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentRemoveUntrackedTest extends GeneratedContentKernelTestBase {

  use CommentTestTrait;
  use ContentModerationTestTrait;
  use GeneratedContentTestFileTrait;
  use GeneratedContentTestTermTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'comment',
    'content_moderation',
    'field',
    'filter',
    'image',
    'taxonomy',
    'text',
    'workflows',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->fileSetUp();
    $this->termSetUp();
    $this->installEntitySchema('comment');
    $this->installSchema('comment', ['comment_entity_statistics']);
    $this->installConfig(['comment']);
  }

  /**
   * Tests that untracked child terms are kept.
   */
  public function testUntrackedChildTerms(): void {
    $parent = $this->createTerm();
    $tracked_child = $this->createTerm([$parent]);
    $other_parent = $this->createTerm();
    $child = $this->createTerm([$parent]);
    $grandchild = $this->createTerm([$tracked_child]);
    $shared_child = $this->createTerm([$parent, $other_parent]);

    $repository = GeneratedContentRepository::getInstance();
    $repository->addEntities([$parent, $tracked_child]);
    $repository->removeAll();

    $this->assertEntitiesDeleted('taxonomy_term', [$parent, $tracked_child]);
    $this->assertEntitiesExist('taxonomy_term', [$other_parent, $child, $grandchild, $shared_child]);
    $this->assertSame([0], $this->getParentIds($child));
    $this->assertSame([0], $this->getParentIds($grandchild));
    $this->assertSame([(int) $other_parent->id()], $this->getParentIds($shared_child));
  }

  /**
   * Tests that a kept child term gets no new revision when it is moderated.
   */
  public function testUntrackedModeratedChildTerm(): void {
    $this->installEntitySchema('content_moderation_state');
    $this->installConfig(['content_moderation']);
    $this->addEntityTypeAndBundleToWorkflow($this->createEditorialWorkflow(), 'taxonomy_term', $this->vids[0]);

    $parent = $this->createTerm();
    $child = $this->createTerm([$parent]);
    $child->set('moderation_state', 'published')->save();
    $default_revision_id = $child->getRevisionId();
    $child->set('moderation_state', 'draft')->save();
    $draft_revision_id = $child->getRevisionId();
    $this->assertNotSame($default_revision_id, $draft_revision_id);

    $repository = GeneratedContentRepository::getInstance();
    $repository->addEntities([$parent]);
    $repository->removeAll();

    $this->assertEntitiesDeleted('taxonomy_term', [$parent]);
    $this->assertEntitiesExist('taxonomy_term', [$child]);
    $this->assertSame([0], $this->getParentIds($child));

    /** @var \Drupal\taxonomy\TermStorageInterface $storage */
    $storage = $this->container->get('entity_type.manager')->getStorage('taxonomy_term');
    $this->assertEquals($default_revision_id, Term::load($child->id())?->getRevisionId());
    $this->assertEquals($draft_revision_id, $storage->getLatestRevisionId($child->id()));
  }

  /**
   * Tests that a failure to keep untracked content stops the removal.
   */
  public function testFailedReassignment(): void {
    [$user] = array_values($this->prepareUsers(1));
    $node = $this->createNode((int) $user->id());

    $repository = new class(
      $this->container->get('messenger'),
      $this->container->get('entity_type.manager'),
      $this->container->get('logger.channel.generated_content'),
      $this->container->get('database'),
      $this->container,
      $this->container->get('plugin.manager.generated_content'),
      $this->container->get('generated_content.logger'),
    ) extends GeneratedContentRepository {

      /**
       * {@inheritdoc}
       */
      protected function reassignOwner(EntityInterface $entity, array $user_ids): void {
        throw new EntityStorageException('The node is not saved.');
      }

    };
    $repository->addEntities([$user]);

    try {
      $repository->removeSingle(['entity_type' => 'user', 'bundle' => 'user']);
      $this->fail('The failure reaches the caller.');
    }
    catch (EntityStorageException $exception) {
      $this->assertSame('The node is not saved.', $exception->getMessage());
    }

    $this->assertEntitiesExist('user', [$user]);
    $this->assertEntitiesExist('node', [$node]);
    $this->assertFalse($repository->isEmpty());
    $this->assertSame([], $this->container->get('messenger')->all());
  }

  /**
   * Tests that untracked content of tracked users is kept.
   */
  public function testUntrackedContentOfTrackedUsers(): void {
    $this->addDefaultCommentField('node', $this->nodeTypes[0]);

    [$tracked_user, $other_user] = array_values($this->prepareUsers(2));

    $tracked_node = $this->createNode((int) $tracked_user->id());
    $node = $this->createNode((int) $tracked_user->id());

    // The first revision belongs to the tracked user, the second does not.
    $revised_node = $this->createNode((int) $tracked_user->id());
    $first_revision_id = $revised_node->getRevisionId();
    $revised_node->setNewRevision();
    $revised_node->setOwnerId((int) $other_user->id());
    $revised_node->save();

    $comment = Comment::create([
      'comment_type' => 'comment',
      'entity_type' => 'node',
      'entity_id' => $revised_node->id(),
      'field_name' => 'comment',
      'uid' => $tracked_user->id(),
      'subject' => 'Untracked',
    ]);
    $comment->save();

    $repository = GeneratedContentRepository::getInstance();
    $repository->addEntities([$tracked_user, $tracked_node]);
    $repository->removeSingle(['entity_type' => 'user', 'bundle' => 'user']);

    $this->assertEntitiesDeleted('user', [$tracked_user]);
    $this->assertEntitiesDeleted('node', [$tracked_node]);
    $this->assertEntitiesExist('user', [$other_user]);
    $this->assertEntitiesExist('node', [$node, $revised_node]);
    $this->assertEntitiesExist('comment', [$comment]);

    $this->assertSame(0, (int) Node::load($node->id())?->getOwnerId());
    $this->assertSame((int) $other_user->id(), (int) Node::load($revised_node->id())?->getOwnerId());
    $this->assertSame(0, (int) Comment::load($comment->id())?->getOwnerId());

    /** @var \Drupal\node\NodeStorageInterface $node_storage */
    $node_storage = $this->container->get('entity_type.manager')->getStorage('node');
    $first_revision = $node_storage->loadRevision($first_revision_id);
    $this->assertInstanceOf(NodeInterface::class, $first_revision);
    $this->assertSame(0, (int) $first_revision->getOwnerId());
    $this->assertFalse($first_revision->isDefaultRevision());
  }

  /**
   * Tests that a reused file is deleted only when the module created it.
   *
   * @param bool $is_managed
   *   Whether a managed file exists at the destination.
   * @param bool $is_on_disk
   *   Whether the existing file is on the disk.
   * @param bool $use_existing
   *   Value of the 'use_existing' option.
   * @param bool $expected_deleted
   *   Whether the returned file is expected to be deleted.
   *
   * @dataProvider dataProviderReusedFile
   */
  #[DataProvider('dataProviderReusedFile')]
  public function testReusedFile(bool $is_managed, bool $is_on_disk, bool $use_existing, bool $expected_deleted): void {
    $uri = 'public://shared/testfile.txt';

    if ($is_managed) {
      $directory = 'public://shared';
      $file_system = $this->container->get('file_system');
      $file_system->prepareDirectory($directory, $file_system::CREATE_DIRECTORY);
      $this->container->get('file.repository')->writeData('existing', $uri);

      if (!$is_on_disk) {
        unlink($uri);
      }
    }

    $first = $this->generateFile($use_existing);
    // The second call finds the file that the first one returned.
    $second = $this->generateFile(TRUE);
    $this->assertSame($first->id(), $second->id());

    $repository = GeneratedContentRepository::getInstance();
    $repository->addEntities([$second]);
    $this->assertSame([$second->id() => $second], $repository->getEntities('file', 'file'));

    $repository->removeAll();

    if ($expected_deleted) {
      $this->assertEntitiesDeleted('file', [$second]);

      return;
    }

    $this->assertEntitiesExist('file', [$second]);
    $this->assertFileExists($uri);
  }

  /**
   * Data provider for testReusedFile().
   *
   * @return array<string, array<bool>>
   *   Test data.
   */
  public static function dataProviderReusedFile(): array {
    return [
      'created file' => [FALSE, FALSE, TRUE, TRUE],
      'existing file' => [TRUE, TRUE, TRUE, FALSE],
      'existing file, missing on disk, no reuse' => [TRUE, FALSE, FALSE, FALSE],
    ];
  }

  /**
   * Tests that a reused file that is already tracked is deleted.
   */
  public function testReusedTrackedFile(): void {
    $file = $this->container->get('file.repository')->writeData('existing', 'public://testfile.txt');
    $repository = GeneratedContentRepository::getInstance();
    $repository->addEntities([$file]);

    $generator = $this->container->get('generated_content.asset_generator');
    $reused = $generator->generate(GeneratedContentAssetGenerator::ASSET_TYPE_TXT, ['directory' => 'public://', 'filename' => 'testfile']);
    $this->assertSame($file->id(), $reused->id());
    $repository->addEntities([$reused]);

    $repository->removeAll();

    $this->assertEntitiesDeleted('file', [$file]);
  }

  /**
   * Generate a file at a fixed destination.
   */
  protected function generateFile(bool $use_existing): FileInterface {
    /** @var \Drupal\generated_content\Helpers\GeneratedContentAssetGenerator $generator */
    $generator = $this->container->get('generated_content.asset_generator');

    return $generator->generate(GeneratedContentAssetGenerator::ASSET_TYPE_TXT, [
      'directory' => 'public://shared',
      'filename' => 'testfile',
      'use_existing' => $use_existing,
    ]);
  }

  /**
   * Create a term with the given parents.
   *
   * @param \Drupal\taxonomy\TermInterface[] $parents
   *   Parent terms.
   */
  protected function createTerm(array $parents = []): TermInterface {
    $term = Term::create([
      'vid' => $this->vids[0],
      'name' => $this->randomMachineName(),
      'parent' => array_map(static fn(TermInterface $parent): int => (int) $parent->id(), $parents),
    ]);
    $term->save();

    return $term;
  }

  /**
   * Create a node with the given owner.
   */
  protected function createNode(int $owner_id): NodeInterface {
    $node = Node::create(['type' => $this->nodeTypes[0], 'title' => $this->randomMachineName(), 'uid' => $owner_id]);
    $node->save();

    return $node;
  }

  /**
   * Get the stored parent IDs of a term.
   *
   * @return int[]
   *   Parent IDs.
   */
  protected function getParentIds(TermInterface $term): array {
    $parents = Term::load($term->id())?->get('parent')->getValue() ?? [];

    return array_map(intval(...), array_column($parents, 'target_id'));
  }

}
