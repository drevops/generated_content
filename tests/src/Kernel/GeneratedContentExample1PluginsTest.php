<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use Drupal\Core\Entity\EntityInterface;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use Drupal\generated_content_example1\Plugin\GeneratedContent\TaxonomyTermTags;
use Drupal\generated_content_example1\Plugin\GeneratedContent\User;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User as UserEntity;

/**
 * Tests the example1 plugins that are not exercised elsewhere.
 *
 * The example1 TaxonomyTermTags plugin is an intentional empty
 * placeholder - the README notes that example2 takes precedence and
 * actually generates terms. This test pins the placeholder's
 * behaviour so it stays empty.
 *
 * @group generated_content
 *
 * @covers \Drupal\generated_content_example1\Plugin\GeneratedContent\TaxonomyTermTags
 * @covers \Drupal\generated_content_example1\Plugin\GeneratedContent\User
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentExample1PluginsTest extends GeneratedContentKernelTestBase {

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
  ];

  /**
   * Tests that example1 TaxonomyTermTags::generate() returns an empty array.
   */
  public function testTaxonomyTermTagsGenerateIsEmpty(): void {
    /** @var \Drupal\generated_content\Plugin\GeneratedContent\GeneratedContentPluginManager $manager */
    $manager = $this->container->get('plugin.manager.generated_content');

    $plugin = $manager->createInstance('example1_taxonomy_term_tags');

    $this->assertInstanceOf(TaxonomyTermTags::class, $plugin);
    $this->assertSame([], $plugin->generate());
  }

  /**
   * Tests that the plugin exposes the expected metadata.
   */
  public function testTaxonomyTermTagsMetadata(): void {
    /** @var \Drupal\generated_content\Plugin\GeneratedContent\GeneratedContentPluginManager $manager */
    $manager = $this->container->get('plugin.manager.generated_content');

    /** @var \Drupal\generated_content_example1\Plugin\GeneratedContent\TaxonomyTermTags $plugin */
    $plugin = $manager->createInstance('example1_taxonomy_term_tags');

    $this->assertSame('taxonomy_term', $plugin->getEntityType());
    $this->assertSame('tags', $plugin->getBundle());
    $this->assertSame(11, $plugin->getWeight());
    $this->assertTrue($plugin->getTracking());
  }

  /**
   * Tests that User::generate() keeps the existing accounts and their content.
   */
  public function testUserGenerateKeepsExistingAccounts(): void {
    Role::create(['id' => 'editor', 'label' => 'Editor'])->save();

    $with_role = UserEntity::create(['name' => 'generated_editor_1@example.com', 'mail' => 'first@example.com', 'roles' => ['editor']]);
    $with_role->save();
    $without_role = UserEntity::create(['name' => 'generated_editor_2@example.com', 'mail' => 'second@example.com']);
    $without_role->save();
    $node = Node::create(['type' => $this->nodeTypes[0], 'title' => 'Authored', 'uid' => $with_role->id()]);
    $node->save();

    $plugin = $this->container->get('plugin.manager.generated_content')->createInstance('example1_user_user');
    $this->assertInstanceOf(User::class, $plugin);

    $users = $plugin->generate();

    $this->assertEntitiesExist('user', [$with_role, $without_role]);
    $this->assertEntitiesExist('node', [$node]);
    $this->assertSame(['generated_editor_1@example.com', 'generated_editor_3@example.com'], array_map(static fn(EntityInterface $user) => $user->label(), $users));
    $this->assertSame($with_role->id(), $users[0]->id());

    $unchanged = UserEntity::load($without_role->id());
    $this->assertInstanceOf(UserEntity::class, $unchanged);
    $this->assertFalse($unchanged->hasRole('editor'));

    // A second run finds the accounts of the first run and adds none.
    $ids = array_map(static fn(EntityInterface $user): int => (int) $user->id(), $users);
    $this->assertSame($ids, array_map(static fn(EntityInterface $user): int => (int) $user->id(), $plugin->generate()));
  }

}
