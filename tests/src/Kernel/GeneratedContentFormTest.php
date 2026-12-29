<?php

declare(strict_types=1);

namespace Drupal\Tests\generated_content\Kernel;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\Core\Form\FormState;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Render\Element;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\generated_content\Form\GeneratedContentForm;
use Drupal\generated_content\GeneratedContentRepository;

/**
 * Tests the GeneratedContentForm admin form.
 *
 * @group generated_content
 *
 * @covers \Drupal\generated_content\Form\GeneratedContentForm
 */
#[Group('generated_content')]
#[RunTestsInSeparateProcesses]
class GeneratedContentFormTest extends GeneratedContentKernelTestBase {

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
  ];

  /**
   * Tests getFormId() returns a stable identifier.
   */
  public function testGetFormId(): void {
    $form = $this->buildFormInstance();

    $this->assertSame('generated_content_form', $form->getFormId());
  }

  /**
   * Tests create() returns a configured form instance.
   */
  public function testCreate(): void {
    $form = GeneratedContentForm::create($this->container);

    $this->assertSame(GeneratedContentForm::class, $form::class);
  }

  /**
   * Tests buildForm() with no plugins shows the empty state and no buttons.
   */
  public function testBuildFormEmpty(): void {
    $form_array = [];
    $form_state = new FormState();

    $form = $this->buildFormInstance();
    $built = $form->buildForm($form_array, $form_state);

    $this->assertArrayHasKey('table', $built);
    $this->assertSame('table', $built['table']['#type']);
    $this->assertTrue($built['table']['#tableselect']);
    $this->assertSame([], Element::children($built['table']));
    $this->assertArrayNotHasKey('totals_description', $built);
    $this->assertArrayNotHasKey('generate', $built);
    $this->assertArrayNotHasKey('delete', $built);
    $this->assertArrayNotHasKey('regenerate', $built);
    $this->assertNotEmpty((string) $built['table']['#empty']);
  }

  /**
   * Tests buildForm() with plugins exposes the action buttons.
   */
  public function testBuildFormWithPlugins(): void {
    $repository = $this->createStub(GeneratedContentRepository::class);
    $repository->method('getInfo')->willReturn([
      'user__user' => [
        'entity_type' => 'user',
        'bundle' => 'user',
        '#weight' => 1,
        '#tracking' => TRUE,
        '#module' => 'test',
        '#plugin_id' => 'test_user',
      ],
    ]);
    $repository->method('getEntities')->willReturn([1, 2]);

    $form = new GeneratedContentForm($repository);
    $form->setStringTranslation($this->container->get('string_translation'));

    $form_array = [];
    $form_state = new FormState();
    $built = $form->buildForm($form_array, $form_state);

    $this->assertArrayHasKey('table', $built);
    $this->assertSame(['user__user'], Element::children($built['table']));
    $this->assertSame('2', $built['table']['user__user']['count']['#markup']);
    $this->assertSame('', $built['table']['user__user']['total']['#markup']);
    $this->assertArrayNotHasKey('totals_description', $built);
    $this->assertArrayNotHasKey('#attached', $built);
    $this->assertArrayHasKey('actions_description', $built);
    $this->assertArrayHasKey('generate', $built);
    $this->assertArrayHasKey('delete', $built);
    $this->assertArrayHasKey('regenerate', $built);
    $this->assertSame('generate', $built['generate']['#name']);
    $this->assertSame('delete', $built['delete']['#name']);
    $this->assertSame('regenerate', $built['regenerate']['#name']);
  }

  /**
   * Tests that the created count leaves out entities that do not exist.
   */
  public function testBuildFormCountMissing(): void {
    [$bundle_missing, $bundle_mixed] = $this->nodeTypes;

    GeneratedContentRepository::getInstance()->addEntities($this->prepareNodes(2, [$bundle_mixed], TRUE));
    $this->trackMissingEntities('node', $bundle_missing, 3);
    $this->trackMissingEntities('node', $bundle_mixed, 1);

    $repository = GeneratedContentRepository::getInstance()->reset();
    self::setProtectedValue($repository, 'info', [
      'node__' . $bundle_missing => self::infoItem('node', $bundle_missing, FALSE),
      'node__' . $bundle_mixed => self::infoItem('node', $bundle_mixed, FALSE),
    ]);

    $built = $this->buildFormInstance()->buildForm([], new FormState());

    $this->assertSame('0', $built['table']['node__' . $bundle_missing]['count']['#markup']);
    $this->assertSame('2', $built['table']['node__' . $bundle_mixed]['count']['#markup']);
  }

  /**
   * Tests buildForm() adds a Total field only for configurable generators.
   */
  public function testBuildFormConfigurableTotal(): void {
    $repository = $this->createStub(GeneratedContentRepository::class);
    $repository->method('getInfo')->willReturn([
      'taxonomy_term__tags' => self::infoItem('taxonomy_term', 'tags', TRUE),
      'user__user' => self::infoItem('user', 'user', FALSE),
    ]);
    $repository->method('getEntities')->willReturn([]);

    $form = new GeneratedContentForm($repository);
    $form->setStringTranslation($this->container->get('string_translation'));

    $form_array = [];
    $built = $form->buildForm($form_array, new FormState());

    $total = $built['table']['taxonomy_term__tags']['total'];
    $this->assertSame('number', $total['#type']);
    $this->assertArrayNotHasKey('#min', $total);
    $this->assertSame('any', $total['#step']);
    $this->assertSame(['totals', 'taxonomy_term__tags'], $total['#parents']);
    $this->assertSame(['generated-content-total'], $total['#attributes']['class']);
    $this->assertContains('generated_content/admin', $built['#attached']['library']);
    $this->assertSame('Total for taxonomy_term tags', (string) $total['#title']);

    $this->assertSame('', $built['table']['user__user']['total']['#markup']);
    $this->assertArrayHasKey('totals_description', $built);

    $this->assertSame([['table']], $built['delete']['#limit_validation_errors']);
    $this->assertSame(['::submitForm'], $built['delete']['#submit']);
    $this->assertSame('formnovalidate', $built['delete']['#attributes']['formnovalidate']);
    $this->assertArrayNotHasKey('#limit_validation_errors', $built['generate']);
    $this->assertArrayNotHasKey('#limit_validation_errors', $built['regenerate']);
  }

  /**
   * Tests buildForm() adds the Generator column only when a label is set.
   *
   * @param array<string, mixed> $tags_info
   *   Info values to add to the tags generator.
   * @param array<string, mixed> $user_info
   *   Info values to add to the user generator.
   * @param string[]|null $expected
   *   Expected HTML of the label cells of both rows, or NULL when the table has
   *   no Generator column.
   *
   * @dataProvider dataProviderBuildFormLabel
   */
  #[DataProvider('dataProviderBuildFormLabel')]
  public function testBuildFormLabel(array $tags_info, array $user_info, ?array $expected): void {
    $repository = $this->createStub(GeneratedContentRepository::class);
    $repository->method('getInfo')->willReturn([
      'taxonomy_term__tags' => $tags_info + self::infoItem('taxonomy_term', 'tags', TRUE),
      'user__user' => $user_info + self::infoItem('user', 'user', FALSE),
    ]);
    $repository->method('getEntities')->willReturn([]);

    $form = new GeneratedContentForm($repository);
    $form->setStringTranslation($this->container->get('string_translation'));

    $built = $form->buildForm([], new FormState());

    $header = ['Entity', 'Bundle', 'Weight', 'Tracking', 'Module', 'Total', 'Created count'];
    $columns = ['entity_type', 'bundle', 'weight', 'tracking', 'module', 'total', 'count'];
    if ($expected !== NULL) {
      array_splice($header, 2, 0, ['Generator']);
      array_splice($columns, 2, 0, ['label']);
    }

    $this->assertSame($header, array_map(strval(...), $built['table']['#header']));
    $this->assertSame(['taxonomy_term__tags', 'user__user'], Element::children($built['table']));

    foreach (Element::children($built['table']) as $index => $key) {
      $this->assertSame($columns, Element::children($built['table'][$key]));

      if ($expected !== NULL) {
        $this->assertSame($expected[$index], (string) $this->container->get('renderer')->renderInIsolation($built['table'][$key]['label']));
      }
    }
  }

  /**
   * Data provider for testBuildFormLabel().
   *
   * @return array<string, array<mixed>>
   *   Provider data.
   */
  public static function dataProviderBuildFormLabel(): array {
    return [
      'info without the label key' => [[], [], NULL],
      'null labels' => [['#label' => NULL], ['#label' => NULL], NULL],
      'empty labels' => [['#label' => ''], ['#label' => ''], NULL],
      'translatable label beside info without the label key' => [['#label' => new TranslatableMarkup('Demo tags')], [], ['Demo tags', '']],
      'string label beside a null label' => [['#label' => NULL], ['#label' => 'Demo users'], ['', 'Demo users']],
      'label that is a zero' => [['#label' => '0'], [], ['0', '']],
      'labels with HTML' => [
        ['#label' => '<script>alert(1)</script> & <em>tags</em>'],
        ['#label' => new TranslatableMarkup('<em>Demo</em> users')],
        ['&lt;script&gt;alert(1)&lt;/script&gt; &amp; &lt;em&gt;tags&lt;/em&gt;', '&lt;em&gt;Demo&lt;/em&gt; users'],
      ],
    ];
  }

  /**
   * Tests validateForm() rejects totals below 1 only for rows that run.
   *
   * @param string $button
   *   Triggering button name.
   * @param array<string, string|int> $selected
   *   Selected rows, keyed by row key.
   * @param array<string, string> $totals
   *   Submitted totals, keyed by row key.
   * @param string[] $expected_errors
   *   Expected error element names.
   *
   * @dataProvider dataProviderValidateForm
   */
  #[DataProvider('dataProviderValidateForm')]
  public function testValidateForm(string $button, array $selected, array $totals, array $expected_errors): void {
    $repository = $this->createStub(GeneratedContentRepository::class);
    $repository->method('getInfo')->willReturn([
      'taxonomy_term__tags' => self::infoItem('taxonomy_term', 'tags', TRUE),
      'node__page' => self::infoItem('node', 'page', TRUE),
      'user__user' => self::infoItem('user', 'user', FALSE),
    ]);

    $form = new GeneratedContentForm($repository);
    $form->setStringTranslation($this->container->get('string_translation'));

    $form_state = new FormState();
    $form_state->setValue('table', $selected);
    $form_state->setValue('totals', $totals);
    $form_state->setTriggeringElement(['#name' => $button]);

    $form_array = [];
    $form->validateForm($form_array, $form_state);

    $this->assertSame($expected_errors, array_keys($form_state->getErrors()));

    foreach ($form_state->getErrors() as $error) {
      $this->assertStringContainsString('must be a whole number of 1 or more', (string) $error);
    }
  }

  /**
   * Data provider for testValidateForm().
   *
   * @return array<string, array<mixed>>
   *   Provider data.
   */
  public static function dataProviderValidateForm(): array {
    return [
      'valid total' => ['generate', ['taxonomy_term__tags' => 'taxonomy_term__tags'], ['taxonomy_term__tags' => '5'], []],
      'empty total' => ['generate', ['taxonomy_term__tags' => 'taxonomy_term__tags'], ['taxonomy_term__tags' => ''], []],
      'zero total on a selected row' => ['generate', ['taxonomy_term__tags' => 'taxonomy_term__tags'], ['taxonomy_term__tags' => '0'], ['totals][taxonomy_term__tags']],
      'negative total on regenerate' => ['regenerate', ['taxonomy_term__tags' => 'taxonomy_term__tags'], ['taxonomy_term__tags' => '-2'], ['totals][taxonomy_term__tags']],
      'fractional total on a selected row' => ['generate', ['taxonomy_term__tags' => 'taxonomy_term__tags'], ['taxonomy_term__tags' => '2.5'], ['totals][taxonomy_term__tags']],
      'non-numeric total on a selected row' => ['generate', ['taxonomy_term__tags' => 'taxonomy_term__tags'], ['taxonomy_term__tags' => 'abc'], ['totals][taxonomy_term__tags']],
      'total with surrounding spaces' => ['generate', ['taxonomy_term__tags' => 'taxonomy_term__tags'], ['taxonomy_term__tags' => ' 4 '], []],
      'fractional total on an unselected row' => ['generate', ['node__page' => 'node__page', 'taxonomy_term__tags' => 0], ['taxonomy_term__tags' => '-0.5', 'node__page' => '3'], []],
      'zero total on an unselected row' => ['generate', ['node__page' => 'node__page', 'taxonomy_term__tags' => 0], ['taxonomy_term__tags' => '0', 'node__page' => '3'], []],
      'zero totals with no selection' => ['generate', [], ['taxonomy_term__tags' => '0', 'node__page' => '0'], ['totals][taxonomy_term__tags', 'totals][node__page']],
      'zero total on a non-configurable row' => ['generate', ['user__user' => 'user__user'], ['user__user' => '0'], []],
      'zero total on delete' => ['delete', ['taxonomy_term__tags' => 'taxonomy_term__tags'], ['taxonomy_term__tags' => '0'], []],
    ];
  }

  /**
   * Tests submitForm() passes totals only for configurable generators.
   *
   * @param string $button
   *   Triggering button name.
   * @param non-empty-string $expected_method
   *   Repository method that must be invoked.
   * @param array<string, string> $selected
   *   Selected rows, keyed by row key.
   * @param array<string, string> $totals
   *   Submitted totals, keyed by row key.
   * @param array<string, int|null> $expected
   *   Expected '#total' per queued item, keyed by row key, in queue order.
   *
   * @dataProvider dataProviderSubmitFormTotals
   */
  #[DataProvider('dataProviderSubmitFormTotals')]
  public function testSubmitFormTotals(string $button, string $expected_method, array $selected, array $totals, array $expected): void {
    $repository = $this->createMock(GeneratedContentRepository::class);
    $repository->method('getInfo')->willReturn([
      'taxonomy_term__tags' => self::infoItem('taxonomy_term', 'tags', TRUE),
      'user__user' => self::infoItem('user', 'user', FALSE),
    ]);

    $queued = NULL;
    $repository->expects($this->once())
      ->method($expected_method)
      ->willReturnCallback(static function (array $info) use (&$queued): void {
        $queued = $info;
      });

    $form = new GeneratedContentForm($repository);

    $form_state = new FormState();
    $form_state->setValue('table', $selected);
    $form_state->setValue('totals', $totals);
    $form_state->setTriggeringElement(['#name' => $button]);

    $form_array = [];
    $form->submitForm($form_array, $form_state);

    $this->assertIsArray($queued);
    $actual = [];
    foreach ($queued as $item) {
      $actual[$item['entity_type'] . '__' . $item['bundle']] = $item['#total'] ?? NULL;
    }
    $this->assertSame($expected, $actual);
  }

  /**
   * Data provider for testSubmitFormTotals().
   *
   * @return array<string, array<mixed>>
   *   Provider data.
   */
  public static function dataProviderSubmitFormTotals(): array {
    return [
      'total set on a configurable row' => [
        'generate', 'createBatch',
        ['taxonomy_term__tags' => 'taxonomy_term__tags', 'user__user' => 0],
        ['taxonomy_term__tags' => '5'],
        ['taxonomy_term__tags' => 5],
      ],
      'empty total uses the generator default' => [
        'generate', 'createBatch',
        ['taxonomy_term__tags' => 'taxonomy_term__tags'],
        ['taxonomy_term__tags' => ''],
        ['taxonomy_term__tags' => NULL],
      ],
      'total on a non-configurable row is ignored' => [
        'generate', 'createBatch',
        ['user__user' => 'user__user'],
        ['user__user' => '5'],
        ['user__user' => NULL],
      ],
      'no selection applies totals to all rows' => [
        'generate', 'createBatch',
        [],
        ['taxonomy_term__tags' => '7'],
        ['taxonomy_term__tags' => 7, 'user__user' => NULL],
      ],
      'regenerate passes totals' => [
        'regenerate', 'regenerateBatch',
        ['taxonomy_term__tags' => 'taxonomy_term__tags'],
        ['taxonomy_term__tags' => '3'],
        ['taxonomy_term__tags' => 3],
      ],
      'unregistered row beside a registered row is skipped' => [
        'delete', 'removeBatch',
        ['node__removed' => 'node__removed', 'user__user' => 'user__user', 'taxonomy_term__tags' => 0],
        [],
        ['user__user' => NULL],
      ],
      'missing totals value' => [
        'delete', 'removeBatch',
        ['taxonomy_term__tags' => 'taxonomy_term__tags'],
        [],
        ['taxonomy_term__tags' => NULL],
      ],
    ];
  }

  /**
   * Tests submitForm() dispatches each button to the matching repository call.
   *
   * @param string $button
   *   Triggering button name.
   * @param non-empty-string $expected_method
   *   Repository method that must be invoked.
   *
   * @dataProvider dataProviderSubmitFormDispatch
   */
  #[DataProvider('dataProviderSubmitFormDispatch')]
  public function testSubmitFormDispatch(string $button, string $expected_method): void {
    $info_item = [
      'entity_type' => 'user',
      'bundle' => 'user',
      '#weight' => 1,
      '#tracking' => TRUE,
      '#module' => 'test',
      '#plugin_id' => 'test_user',
    ];

    $repository = $this->createMock(GeneratedContentRepository::class);
    $repository->method('getInfo')->willReturn(['user__user' => $info_item]);
    $repository->method('findInfo')->willReturn($info_item);
    $repository->expects($this->once())
      ->method($expected_method)
      ->with([$info_item]);

    $form = new GeneratedContentForm($repository);

    $form_state = new FormState();
    $form_state->setValue('table', ['user__user' => 'user__user']);
    $form_state->setTriggeringElement(['#name' => $button]);

    $form_array = [];
    $form->submitForm($form_array, $form_state);
  }

  /**
   * Data provider for testSubmitFormDispatch().
   *
   * @return array<string, array{string, non-empty-string}>
   *   Provider data.
   */
  public static function dataProviderSubmitFormDispatch(): array {
    return [
      'generate button calls createBatch' => ['generate', 'createBatch'],
      'delete button calls removeBatch' => ['delete', 'removeBatch'],
      'regenerate button calls regenerateBatch' => ['regenerate', 'regenerateBatch'],
    ];
  }

  /**
   * Tests submitForm() starts no batch when no selected row is registered.
   *
   * @param string $button
   *   Triggering button name.
   *
   * @dataProvider dataProviderSubmitFormUnregisteredSelection
   */
  #[DataProvider('dataProviderSubmitFormUnregisteredSelection')]
  public function testSubmitFormUnregisteredSelection(string $button): void {
    $repository = $this->createMock(GeneratedContentRepository::class);
    $repository->method('getInfo')->willReturn(['user__user' => self::infoItem('user', 'user', FALSE)]);
    $repository->expects($this->never())->method('createBatch');
    $repository->expects($this->never())->method('removeBatch');
    $repository->expects($this->never())->method('regenerateBatch');

    $form = new GeneratedContentForm($repository);

    $form_state = new FormState();
    $form_state->setValue('table', ['node__removed' => 'node__removed', 'media__removed' => 'media__removed', 'user__user' => 0]);
    $form_state->setTriggeringElement(['#name' => $button]);

    $form_array = [];
    $form->submitForm($form_array, $form_state);

    $warnings = $this->container->get('messenger')->messagesByType(MessengerInterface::TYPE_WARNING);
    $this->assertSame(['The selected generators are no longer available. Nothing was generated or deleted.'], array_map(strval(...), $warnings));
  }

  /**
   * Data provider for testSubmitFormUnregisteredSelection().
   *
   * @return array<string, array{string}>
   *   Provider data.
   */
  public static function dataProviderSubmitFormUnregisteredSelection(): array {
    return [
      'generate' => ['generate'],
      'delete' => ['delete'],
      'regenerate' => ['regenerate'],
    ];
  }

  /**
   * Tests submitForm() with an unknown button name is a no-op.
   */
  public function testSubmitFormUnknownButton(): void {
    $repository = $this->createMock(GeneratedContentRepository::class);
    $repository->method('getInfo')->willReturn([]);
    $repository->expects($this->never())->method('createBatch');
    $repository->expects($this->never())->method('removeBatch');
    $repository->expects($this->never())->method('regenerateBatch');

    $form = new GeneratedContentForm($repository);
    $form_state = new FormState();
    $form_state->setValue('table', []);
    $form_state->setTriggeringElement(['#name' => 'cancel']);

    $form_array = [];
    $form->submitForm($form_array, $form_state);
  }

  /**
   * Tests entityInfoToLink() for each supported entity type.
   *
   * @param string $entity_type
   *   Entity type.
   * @param string|null $bundle
   *   Bundle.
   * @param string $must_contain
   *   Substring the returned link/string must include.
   *
   * @dataProvider dataProviderEntityInfoToLink
   */
  #[DataProvider('dataProviderEntityInfoToLink')]
  public function testEntityInfoToLink(string $entity_type, ?string $bundle, string $must_contain): void {
    $form = $this->buildFormInstance();
    $result = (string) self::callProtectedMethod($form, 'entityInfoToLink', [$entity_type, $bundle]);

    $this->assertStringContainsString($must_contain, $result);
  }

  /**
   * Data provider for testEntityInfoToLink().
   *
   * @return array<string, array<mixed>>
   *   Provider data.
   */
  public static function dataProviderEntityInfoToLink(): array {
    return [
      'node entity-only renders as label' => ['node', NULL, 'node'],
      'node with bundle renders bundle' => ['node', 'page', 'page'],
      'file path link' => ['file', NULL, 'file'],
      'media path link' => ['media', NULL, 'media'],
      'media with bundle renders bundle' => ['media', 'image', 'image'],
      'taxonomy term entity-only renders entity label' => ['taxonomy_term', NULL, 'taxonomy_term'],
      'user collection link' => ['user', NULL, 'user'],
      'unknown entity type passes through' => ['custom', NULL, 'custom'],
    ];
  }

  /**
   * Build an info item as GeneratedContentRepository::getInfo() returns it.
   *
   * @param string $entity_type
   *   Entity type.
   * @param string $bundle
   *   Bundle.
   * @param bool $configurable_total
   *   Whether the generator accepts a total.
   *
   * @return array<string, mixed>
   *   Info item.
   */
  protected static function infoItem(string $entity_type, string $bundle, bool $configurable_total): array {
    return [
      'entity_type' => $entity_type,
      'bundle' => $bundle,
      '#weight' => 1,
      '#tracking' => TRUE,
      '#configurable_total' => $configurable_total,
      '#module' => 'test',
      '#plugin_id' => 'test_' . $bundle,
    ];
  }

  /**
   * Build a real GeneratedContentForm wired against the container.
   */
  protected function buildFormInstance(): GeneratedContentForm {
    return GeneratedContentForm::create($this->container);
  }

}
