<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Functional;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the 'Generator' column of the admin form.
 *
 * @group generated_content
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentLabelFunctionalTest extends GeneratedContentFunctionalTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'generated_content',
    'generated_content_label_test',
  ];

  /**
   * Tests that labels show as text and that the row controls keep working.
   */
  public function testGeneratorColumn(): void {
    $admin = $this->createUser([], NULL, TRUE);

    $this->drupalLogin($admin);

    $this->drupalGet('/admin/config/development/generated-content');

    $this->assertSession()->elementTextEquals('xpath', '//table/thead/tr/th[4]', 'Generator');
    $this->assertRow(1, ['taxonomy_term', 'tags', 'Demo tags', '1', 'Enabled', 'generated_content_label_test', NULL, '0']);
    $this->assertRow(2, ['user', 'user', '<em>Altered</em> label', '2', 'Enabled', 'generated_content_label_test', '', '0']);
    $this->assertRow(3, ['node', 'page', '', '3', 'Enabled', 'generated_content_label_test', '', '0']);
    $this->assertSession()->elementNotExists('css', 'table em');
    $this->assertSession()->elementExists('xpath', '//table/tbody/tr[1]/td[8]//input[@name="totals[taxonomy_term__tags]"]');

    $edit = [
      'table[taxonomy_term__tags]' => TRUE,
      'totals[taxonomy_term__tags]' => '4',
    ];
    $this->submitForm($edit, '▶ Generate');
    $this->assertSession()->pageTextContains('One item processed.');
    $this->assertRow(1, ['taxonomy_term', 'tags', 'Demo tags', '1', 'Enabled', 'generated_content_label_test', NULL, '4']);

    $this->submitForm(['table[taxonomy_term__tags]' => TRUE], '✖ Delete');
    $this->assertRow(1, ['taxonomy_term', 'tags', 'Demo tags', '1', 'Enabled', 'generated_content_label_test', NULL, '0']);
  }

  /**
   * Assert the text of the cells after the checkbox in a table row.
   *
   * @param int $row
   *   Row number, starting from 1.
   * @param array<string|null> $expected
   *   Expected cell texts. A NULL skips the cell.
   */
  protected function assertRow(int $row, array $expected): void {
    $this->assertSession()->elementsCount('xpath', sprintf('//table/tbody/tr[%d]/td', $row), count($expected) + 1);

    foreach ($expected as $index => $text) {
      if ($text !== NULL) {
        $this->assertSession()->elementTextEquals('xpath', sprintf('//table/tbody/tr[%d]/td[%d]', $row, $index + 2), $text);
      }
    }
  }

}
