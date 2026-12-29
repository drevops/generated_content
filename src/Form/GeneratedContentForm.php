<?php

declare(strict_types=1);

namespace Drupal\generated_content\Form;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\generated_content\GeneratedContentRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Admin form to provision generated-content items.
 *
 * @package Drupal\generated_content\Form
 */
class GeneratedContentForm extends FormBase implements ContainerInjectionInterface {

  /**
   * GeneratedContentForm constructor.
   */
  public function __construct(
    /**
     * The generated content repository instance.
     */
    protected GeneratedContentRepository $repository,
  ) {
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): GeneratedContentForm {
    // @phpstan-ignore-next-line
    return new static(
      GeneratedContentRepository::getInstance()
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'generated_content_form';
  }

  /**
   * {@inheritdoc}
   *
   * @phpstan-ignore-next-line
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $info = $this->repository->getInfo();
    $has_labels = array_filter(array_column($info, '#label'), static fn($label): bool => (string) $label !== '') !== [];

    $form['table'] = [
      '#type' => 'table',
      '#tableselect' => TRUE,
      '#header' => [
        $this->t('Entity'),
        $this->t('Bundle'),
        ...($has_labels ? [$this->t('Generator')] : []),
        $this->t('Weight'),
        $this->t('Tracking'),
        $this->t('Module'),
        $this->t('Total'),
        $this->t('Created count'),
      ],
      '#empty' => $this->t('No generated content implementations found. To get started, create a plugin class in <code>src/Plugin/GeneratedContent/</code> in your module using the <code>#[GeneratedContent]</code> attribute.'),
    ];

    $has_configurable_total = FALSE;
    foreach ($info as $item) {
      $key = $item['entity_type'] . '__' . $item['bundle'];

      $form['table'][$key] = [
        'entity_type' => ['#markup' => $this->entityInfoToLink($item['entity_type'])],
        'bundle' => ['#markup' => $this->entityInfoToLink($item['entity_type'], $item['bundle'])],
        ...($has_labels ? ['label' => ['#plain_text' => (string) ($item['#label'] ?? '')]] : []),
        'weight' => ['#markup' => (string) $item['#weight']],
        'tracking' => ['#markup' => $item['#tracking'] ? $this->t('Enabled') : $this->t('Disabled')],
        'module' => ['#markup' => $item['#module']],
        'total' => ['#markup' => ''],
        'count' => ['#markup' => (string) count($this->repository->getEntities($item['entity_type'], $item['bundle']))],
      ];

      if (!empty($item['#configurable_total'])) {
        $has_configurable_total = TRUE;
        // The row checkbox value lives at 'table[<key>]', so the total needs
        // its own parents to avoid overwriting it.
        $form['table'][$key]['total'] = [
          '#type' => 'number',
          '#title' => $this->t('Total for @entity_type @bundle', [
            '@entity_type' => $item['entity_type'],
            '@bundle' => $item['bundle'],
          ]),
          '#title_display' => 'invisible',
          // Whole-number and minimum checks run in validateForm() for the rows
          // that run, so a total on another row does not block the submission.
          '#step' => 'any',
          '#attributes' => ['class' => ['generated-content-total']],
          '#placeholder' => $this->t('Default'),
          '#parents' => ['totals', $key],
        ];
      }
    }

    if ($has_configurable_total) {
      $form['#attached']['library'][] = 'generated_content/admin';

      $form['totals_description'] = [
        '#type' => 'markup',
        '#markup' => '<p>' . $this->t('Set a total to choose how many items a generator creates on <em>Generate</em> and <em>Regenerate</em>. Leave it empty to use the generator default.') . '</p>',
      ];
    }

    if ($info !== []) {
      $form['actions_description'] = [
        '#type' => 'markup',
        '#markup' => '<p>' . $this->t('Select items to process or leave empty to process all items.') . '</p>',
      ];

      $form['generate'] = [
        '#type' => 'submit',
        '#name' => 'generate',
        '#value' => $this->t('▶ Generate'),
      ];

      $form['delete'] = [
        '#type' => 'submit',
        '#name' => 'delete',
        '#value' => $this->t('✖ Delete'),
        // Delete does not use the totals, so it skips their validation. Core
        // honours #limit_validation_errors only on a button with #submit.
        '#limit_validation_errors' => [['table']],
        '#submit' => ['::submitForm'],
        '#attributes' => ['formnovalidate' => 'formnovalidate'],
      ];

      $form['regenerate'] = [
        '#type' => 'submit',
        '#name' => 'regenerate',
        '#value' => $this->t('⟳ Regenerate'),
      ];
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   *
   * @phpstan-ignore-next-line
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $button_name = $form_state->getTriggeringElement()['#name'] ?? NULL;
    if (!in_array($button_name, ['generate', 'regenerate'], TRUE)) {
      return;
    }

    $totals = (array) $form_state->getValue('totals', []);

    foreach ($this->collectSelectedInfo($form_state) as $key => $item) {
      $value = trim((string) ($totals[$key] ?? ''));
      if (empty($item['#configurable_total']) || $value === '') {
        continue;
      }

      if (!ctype_digit($value) || (int) $value < 1) {
        $form_state->setErrorByName('totals][' . $key, $this->t('The total for @entity_type @bundle must be a whole number of 1 or more.', [
          '@entity_type' => $item['entity_type'],
          '@bundle' => $item['bundle'],
        ]));
      }
    }
  }

  /**
   * {@inheritdoc}
   *
   * @phpstan-ignore-next-line
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $info = array_values($this->collectSelectedInfo($form_state));

    // The repository processes all generators when it receives an empty array.
    if ($info === [] && $this->getSelectedRows($form_state) !== []) {
      $this->messenger()->addWarning($this->t('The selected generators are no longer available. Nothing was generated or deleted.'));

      return;
    }

    $triggering_element = $form_state->getTriggeringElement();
    $button_name = $triggering_element['#name'];
    if ($button_name === 'generate') {
      $this->repository->createBatch($info);
    }
    elseif ($button_name === 'delete') {
      $this->repository->removeBatch($info);
    }
    elseif ($button_name === 'regenerate') {
      $this->repository->regenerateBatch($info);
    }
  }

  /**
   * Collect the info items to process, with their submitted totals.
   *
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   *
   * @return array<string, array<mixed>>
   *   Info items keyed by row key, in weight order. All items are returned
   *   when no row is selected, and none when no selected row names a registered
   *   generator. Items of generators with a configurable total carry the
   *   submitted value in '#total'.
   */
  protected function collectSelectedInfo(FormStateInterface $form_state): array {
    $selected = $this->getSelectedRows($form_state);
    $totals = (array) $form_state->getValue('totals', []);

    $info = [];
    foreach ($this->repository->getInfo() as $key => $item) {
      if ($selected !== [] && empty($selected[$key])) {
        continue;
      }

      $value = trim((string) ($totals[$key] ?? ''));
      if (!empty($item['#configurable_total']) && ctype_digit($value)) {
        $item['#total'] = (int) $value;
      }

      $info[$key] = $item;
    }

    return $info;
  }

  /**
   * Get the submitted table rows that are selected.
   *
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   *
   * @return array<mixed>
   *   Selected rows keyed by row key, including rows that name no registered
   *   generator.
   */
  protected function getSelectedRows(FormStateInterface $form_state): array {
    return array_filter((array) $form_state->getValue('table'));
  }

  /**
   * Get link for specific entity_type and optional bundle.
   *
   * Entity types declare the routes of their collection pages in different
   * ways, so the link is inferred from the entity type and bundle.
   *
   * @param string $entity_type
   *   Entity type.
   * @param string $bundle
   *   Optional bundle. If provided, the link is more specific.
   *
   * @return \Drupal\Core\GeneratedLink|string
   *   Link to the entity collection or originally passed value if there is no
   *   internal mapping for this entity_type/bundle.
   */
  protected function entityInfoToLink($entity_type, $bundle = NULL) {
    $collection_route = NULL;
    $route_params = [];
    $path = NULL;
    $query = [];

    switch ($entity_type) {
      case 'node':
        $collection_route = 'system.admin_content';
        $query = $bundle ? ['type' => $bundle] : $query;
        break;

      case 'file':
        $path = '/admin/content/files';
        break;

      case 'media':
        $path = '/admin/content/media';
        $query = $bundle ? ['type' => $bundle] : $query;
        break;

      case 'taxonomy_term':
        $collection_route = $bundle ? 'entity.taxonomy_vocabulary.overview_form' : 'entity.taxonomy_vocabulary.collection';
        $route_params = $bundle ? ['taxonomy_vocabulary' => $bundle] : $route_params;
        break;

      case 'user':
        $collection_route = 'entity.user.collection';
        break;
    }

    $label = $bundle ?: $entity_type;

    if ($collection_route) {
      return Link::createFromRoute($label, $collection_route, $route_params, ['query' => $query])->toString();
    }

    if ($path) {
      return Link::fromTextAndUrl($label, Url::fromUserInput($path, ['query' => $query]))->toString();
    }

    return $label;
  }

}
