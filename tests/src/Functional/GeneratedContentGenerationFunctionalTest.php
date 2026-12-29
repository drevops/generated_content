<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Functional;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests content generation, regeneration and deletion in the admin form.
 *
 * @group generated_content
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentGenerationFunctionalTest extends GeneratedContentFunctionalTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'media',
    'generated_content',
    'generated_content_example1',
    'generated_content_example2',
  ];

  /**
   * Test generation and deletion of content.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Behat\Mink\Exception\ResponseTextException
   */
  public function testGenerateDelete(): void {
    $admin = $this->createUser([], NULL, TRUE);

    $this->drupalLogin($admin);

    $this->drupalGet('/admin/config/development/generated-content');

    $this->assertInfoTableItems(0, 0, 0, 0, 0, 0, 0);

    $edit = [
      'table[user__user]' => TRUE,
      'table[file__file]' => TRUE,
      'table[media__image]' => TRUE,
      'table[media__document]' => TRUE,
      'table[taxonomy_term__tags]' => TRUE,
      'table[node__page]' => TRUE,
      'table[node__article]' => TRUE,
    ];
    $this->submitForm($edit, '▶ Generate');
    $this->assertInfoTableItems(0, 70, 10, 10, 10, 3, 10);

    $this->assertSession()->pageTextContains('Created an account generated_content_editor_1@example.com');
    $this->assertSession()->pageTextContains('Created an account generated_content_editor_2@example.com');
    $this->assertSession()->pageTextContains('Created an account generated_content_editor_3@example.com');
    $this->assertSession()->pageTextContains('Created generated content entities "user" with bundle "user"');

    $this->assertSession()->pageTextContains('Created file "Demo_static_jpg_file_1');
    $this->assertSession()->pageTextContains('Created file "Demo_static_jpg_file_2');
    $this->assertSession()->pageTextContains('Created file "Demo_static_jpg_file_3');
    $this->assertSession()->pageTextContains('Created file "Demo_static_jpg_file_4');
    $this->assertSession()->pageTextContains('Created file "Demo_static_jpg_file_5');
    $this->assertSession()->pageTextContains('Created file "Demo_static_jpg_file_6');
    $this->assertSession()->pageTextContains('Created file "Demo_static_jpg_file_7');
    $this->assertSession()->pageTextContains('Created file "Demo_static_jpg_file_8');
    $this->assertSession()->pageTextContains('Created file "Demo_static_jpg_file_9');
    $this->assertSession()->pageTextContains('Created file "Demo_static_jpg_file_10');

    $this->assertSession()->pageTextContains('Created file "Demo_static_png_file_1');
    $this->assertSession()->pageTextContains('Created file "Demo_static_png_file_2');
    $this->assertSession()->pageTextContains('Created file "Demo_static_png_file_3');
    $this->assertSession()->pageTextContains('Created file "Demo_static_png_file_4');
    $this->assertSession()->pageTextContains('Created file "Demo_static_png_file_5');
    $this->assertSession()->pageTextContains('Created file "Demo_static_png_file_6');
    $this->assertSession()->pageTextContains('Created file "Demo_static_png_file_7');
    $this->assertSession()->pageTextContains('Created file "Demo_static_png_file_8');
    $this->assertSession()->pageTextContains('Created file "Demo_static_png_file_9');
    $this->assertSession()->pageTextContains('Created file "Demo_static_png_file_10');

    $this->assertSession()->pageTextContains('Created file "Demo_static_pdf_file_1');
    $this->assertSession()->pageTextContains('Created file "Demo_static_pdf_file_2');
    $this->assertSession()->pageTextContains('Created file "Demo_static_pdf_file_3');
    $this->assertSession()->pageTextContains('Created file "Demo_static_pdf_file_4');
    $this->assertSession()->pageTextContains('Created file "Demo_static_pdf_file_5');
    $this->assertSession()->pageTextContains('Created file "Demo_static_pdf_file_6');
    $this->assertSession()->pageTextContains('Created file "Demo_static_pdf_file_7');
    $this->assertSession()->pageTextContains('Created file "Demo_static_pdf_file_8');
    $this->assertSession()->pageTextContains('Created file "Demo_static_pdf_file_9');
    $this->assertSession()->pageTextContains('Created file "Demo_static_pdf_file_10');

    $this->assertSession()->pageTextContains('Created file "Demo_static_docx_file_1');
    $this->assertSession()->pageTextContains('Created file "Demo_static_docx_file_2');
    $this->assertSession()->pageTextContains('Created file "Demo_static_docx_file_3');
    $this->assertSession()->pageTextContains('Created file "Demo_static_docx_file_4');
    $this->assertSession()->pageTextContains('Created file "Demo_static_docx_file_5');
    $this->assertSession()->pageTextContains('Created file "Demo_static_docx_file_6');
    $this->assertSession()->pageTextContains('Created file "Demo_static_docx_file_7');
    $this->assertSession()->pageTextContains('Created file "Demo_static_docx_file_8');
    $this->assertSession()->pageTextContains('Created file "Demo_static_docx_file_9');
    $this->assertSession()->pageTextContains('Created file "Demo_static_docx_file_10');

    $this->assertSession()->pageTextContains('Created media Image "Demo static Image media 1');
    $this->assertSession()->pageTextContains('Created media Image "Demo random Image media 2');
    $this->assertSession()->pageTextContains('Created media Image "Demo static Image media 3');
    $this->assertSession()->pageTextContains('Created media Image "Demo random Image media 4');
    $this->assertSession()->pageTextContains('Created media Image "Demo static Image media 5');
    $this->assertSession()->pageTextContains('Created media Image "Demo random Image media 6');
    $this->assertSession()->pageTextContains('Created media Image "Demo static Image media 7');
    $this->assertSession()->pageTextContains('Created media Image "Demo random Image media 8');
    $this->assertSession()->pageTextContains('Created media Image "Demo static Image media 9');
    $this->assertSession()->pageTextContains('Created media Image "Demo random Image media 10');
    $this->assertSession()->pageTextContains('Created generated content entities "media" with bundle "image"');

    $this->assertSession()->pageTextContains('Created media Document "Demo random Document media 1');
    $this->assertSession()->pageTextContains('Created media Document "Demo random Document media 2');
    $this->assertSession()->pageTextContains('Created media Document "Demo random Document media 3');
    $this->assertSession()->pageTextContains('Created media Document "Demo random Document media 4');
    $this->assertSession()->pageTextContains('Created media Document "Demo random Document media 5');
    $this->assertSession()->pageTextContains('Created media Document "Demo random Document media 6');
    $this->assertSession()->pageTextContains('Created media Document "Demo random Document media 7');
    $this->assertSession()->pageTextContains('Created media Document "Demo random Document media 8');
    $this->assertSession()->pageTextContains('Created media Document "Demo random Document media 9');
    $this->assertSession()->pageTextContains('Created media Document "Demo random Document media 10 ');
    $this->assertSession()->pageTextContains('Created generated content entities "media" with bundle "document"');

    $this->assertSession()->pageTextContains('Created "tags" term "Generated term 1"');
    $this->assertSession()->pageTextContains('Created "tags" term "Generated term 2"');
    $this->assertSession()->pageTextContains('Created "tags" term "Generated term 3"');
    $this->assertSession()->pageTextContains('Created "tags" term "Generated term 4"');
    $this->assertSession()->pageTextContains('Created "tags" term "Generated term 5"');
    $this->assertSession()->pageTextContains('Created "tags" term "Generated term 6"');
    $this->assertSession()->pageTextContains('Created "tags" term "Generated term 7"');
    $this->assertSession()->pageTextContains('Created "tags" term "Generated term 8"');
    $this->assertSession()->pageTextContains('Created "tags" term "Generated term 9"');
    $this->assertSession()->pageTextContains('Created "tags" term "Generated term 10"');
    $this->assertSession()->pageTextContains('Created generated content entities "taxonomy_term" with bundle "tags"');

    $this->assertSession()->pageTextContains('Created "page" node "Demo Page, default values"');
    $this->assertSession()->pageTextContains('Created "page" node "Demo Page, Body"');
    $this->assertSession()->pageTextContains('Created "page" node "Demo Page, Body, Unpublished"');
    $this->assertSession()->pageTextContains('Created generated content entities "node" with bundle "page"');

    $this->assertSession()->pageTextContains('Created "article" node "Generated article');
    $this->assertSession()->pageTextContains('Created generated content entities "node" with bundle "article"');

    $edit = [
      'table[user__user]' => TRUE,
      'table[file__file]' => TRUE,
      'table[media__image]' => TRUE,
      'table[media__document]' => TRUE,
      'table[taxonomy_term__tags]' => TRUE,
      'table[node__page]' => TRUE,
      'table[node__article]' => TRUE,
    ];
    $this->submitForm($edit, '✖ Delete');
    $this->assertInfoTableItems(0, 0, 0, 0, 0, 0, 0);

    $this->assertSession()->pageTextContains('Removed all generated content entities "user" in bundle "user"');
    $this->assertSession()->pageTextContains('Removed all generated content entities "file" in bundle "file"');
    $this->assertSession()->pageTextContains('Removed all generated content entities "media" in bundle "image"');
    $this->assertSession()->pageTextContains('Removed all generated content entities "media" in bundle "document"');
    $this->assertSession()->pageTextContains('Removed all generated content entities "taxonomy_term" in bundle "tags"');
    $this->assertSession()->pageTextContains('Removed all generated content entities "node" in bundle "page"');
    $this->assertSession()->pageTextContains('Removed all generated content entities "node" in bundle "article"');
    $this->assertSession()->pageTextContains('7 items processed.');
  }

  /**
   * Test regeneration of content.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Behat\Mink\Exception\ResponseTextException
   */
  public function testRegenerate(): void {
    $admin = $this->createUser([], NULL, TRUE);

    $this->drupalLogin($admin);

    $this->drupalGet('/admin/config/development/generated-content');

    $edit = [
      'table[taxonomy_term__tags]' => TRUE,
      'table[node__page]' => TRUE,
    ];
    $this->submitForm($edit, '▶ Generate');
    $this->assertInfoTableItems(0, 0, 0, 0, 10, 3, 0);

    // Regenerate the same items.
    $edit = [
      'table[taxonomy_term__tags]' => TRUE,
      'table[node__page]' => TRUE,
    ];
    $this->submitForm($edit, '⟳ Regenerate');
    $this->assertInfoTableItems(0, 0, 0, 0, 10, 3, 0);

    $this->assertSession()->pageTextContains('Removed all generated content entities "taxonomy_term" in bundle "tags"');
    $this->assertSession()->pageTextContains('Removed all generated content entities "node" in bundle "page"');
    $this->assertSession()->pageTextContains('Created generated content entities "taxonomy_term" with bundle "tags"');
    $this->assertSession()->pageTextContains('Created generated content entities "node" with bundle "page"');
  }

  /**
   * Test that the Total field sets how many items a generator creates.
   *
   * @throws \Behat\Mink\Exception\ElementNotFoundException
   * @throws \Behat\Mink\Exception\ExpectationException
   * @throws \Behat\Mink\Exception\ResponseTextException
   */
  public function testTotal(): void {
    $admin = $this->createUser([], NULL, TRUE);

    $this->drupalLogin($admin);

    $this->drupalGet('/admin/config/development/generated-content');

    // Only example2 tags declares configurable_total: TRUE.
    $this->assertSession()->fieldExists('totals[taxonomy_term__tags]');
    $this->assertSession()->fieldNotExists('totals[node__page]');
    $this->assertSession()->fieldNotExists('totals[user__user]');

    $edit = [
      'table[taxonomy_term__tags]' => TRUE,
      'totals[taxonomy_term__tags]' => '4',
    ];
    $this->submitForm($edit, '▶ Generate');
    $this->assertInfoTableItems(0, 0, 0, 0, 4, 0, 0);

    $edit = [
      'table[taxonomy_term__tags]' => TRUE,
      'totals[taxonomy_term__tags]' => '2',
    ];
    $this->submitForm($edit, '⟳ Regenerate');
    $this->assertInfoTableItems(0, 0, 0, 0, 2, 0, 0);

    // An empty total uses the generator default.
    $edit = [
      'table[taxonomy_term__tags]' => TRUE,
      'totals[taxonomy_term__tags]' => '',
    ];
    $this->submitForm($edit, '⟳ Regenerate');
    $this->assertInfoTableItems(0, 0, 0, 0, 10, 0, 0);

    // A total below 1 fails validation and creates nothing.
    $edit = [
      'table[taxonomy_term__tags]' => TRUE,
      'totals[taxonomy_term__tags]' => '0',
    ];
    $this->submitForm($edit, '⟳ Regenerate');
    $this->assertSession()->pageTextContains('The total for taxonomy_term tags must be a whole number of 1 or more.');
    $this->assertInfoTableItems(0, 0, 0, 0, 10, 0, 0);

    // A fractional total is rejected on a row that runs.
    $this->drupalGet('/admin/config/development/generated-content');
    $edit = [
      'table[taxonomy_term__tags]' => TRUE,
      'totals[taxonomy_term__tags]' => '2.5',
    ];
    $this->submitForm($edit, '⟳ Regenerate');
    $this->assertSession()->pageTextContains('The total for taxonomy_term tags must be a whole number of 1 or more.');
    $this->assertInfoTableItems(0, 0, 0, 0, 10, 0, 0);

    // An invalid total on a row that does not run is not validated. The page
    // is reloaded because the failed submission keeps the tags row selected.
    $this->drupalGet('/admin/config/development/generated-content');
    $edit = [
      'table[node__page]' => TRUE,
      'totals[taxonomy_term__tags]' => '-0.5',
    ];
    $this->submitForm($edit, '▶ Generate');
    $this->assertSession()->pageTextNotContains('must be a whole number');
    $this->assertInfoTableItems(0, 0, 0, 0, 10, 3, 0);

    // Delete does not validate totals, even a value that is not a number.
    $edit = [
      'table[taxonomy_term__tags]' => TRUE,
      'totals[taxonomy_term__tags]' => 'abc',
    ];
    $this->submitForm($edit, '✖ Delete');
    $this->assertSession()->pageTextNotContains('must be a number');
    $this->assertInfoTableItems(0, 0, 0, 0, 0, 3, 0);
  }

  /**
   * Test that buttons process all items when nothing is selected.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Behat\Mink\Exception\ResponseTextException
   */
  public function testNoSelectionProcessesAll(): void {
    $admin = $this->createUser([], NULL, TRUE);

    $this->drupalLogin($admin);

    $this->drupalGet('/admin/config/development/generated-content');
    $this->assertInfoTableItems(0, 0, 0, 0, 0, 0, 0);

    // Generate with no selection should process all items.
    $this->submitForm([], '▶ Generate');
    $this->assertInfoTableItems(0, 70, 10, 10, 10, 3, 10);

    // Delete with no selection should process all items.
    $this->submitForm([], '✖ Delete');
    $this->assertInfoTableItems(0, 0, 0, 0, 0, 0, 0);

    // Regenerate with no selection should process all items.
    // First generate content to have something to regenerate.
    $this->submitForm([], '▶ Generate');
    $this->assertInfoTableItems(0, 70, 10, 10, 10, 3, 10);

    $this->submitForm([], '⟳ Regenerate');
    $this->assertInfoTableItems(0, 70, 10, 10, 10, 3, 10);
  }

  /**
   * Test that buttons do nothing when no selected generator is registered.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Behat\Mink\Exception\ResponseTextException
   */
  public function testUnregisteredSelection(): void {
    $admin = $this->createUser([], NULL, TRUE);

    $this->drupalLogin($admin);

    $this->drupalGet('/admin/config/development/generated-content');
    $this->submitForm(['table[file__file]' => TRUE], '▶ Generate');
    $this->assertInfoTableItems(0, 70, 0, 0, 0, 0, 0);

    $module_installer = $this->container->get('module_installer');

    foreach (['▶ Generate', '✖ Delete', '⟳ Regenerate'] as $button) {
      $module_installer->install(['generated_content_example2']);
      $this->drupalGet('/admin/config/development/generated-content');
      $module_installer->uninstall(['generated_content_example2']);

      $this->submitForm(['table[node__page]' => TRUE, 'table[node__article]' => TRUE], $button);
      $this->assertSession()->pageTextContains('The selected generators are no longer available. Nothing was generated or deleted.');
      $this->assertSession()->pageTextNotContains('items processed');
      $this->assertInfoTableItems(0, 70, 0, NULL, NULL, NULL, NULL);
    }
  }

}
