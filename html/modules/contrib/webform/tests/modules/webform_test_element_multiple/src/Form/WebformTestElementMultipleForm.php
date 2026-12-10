<?php

namespace Drupal\webform_test_element_multiple\Form;

use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Element;
use Drupal\Core\State\StateInterface;
use Drupal\Core\Url;
use Drupal\webform\Element\WebformMultiple;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides an isolated multiple element diagnostic harness.
 */
class WebformTestElementMultipleForm extends FormBase {

  /**
   * State key for the last saved diagnostic submission.
   */
  protected const STATE_KEY = 'webform_test_element_multiple.submitted_values';

  /**
   * Constructs a diagnostic form with persistent state storage.
   */
  public function __construct(protected StateInterface $state) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('state'));
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'webform_test_element_multiple';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $mode = $this->getRequest()->query->get('mode', 'visible');
    $mode = in_array($mode, ['visible', 'hidden', 'access', 'value'], TRUE) ? $mode : 'visible';
    $form['#prefix'] = '<div id="multiple-debug">';
    $form['#suffix'] = '</div>';
    $form['description'] = [
      '#type' => 'details',
      '#title' => $this->t('How the diagnostics work'),
      '#open' => FALSE,
      'purpose' => [
        '#markup' => '<p>' . $this->t('Use this form to follow labels and markers through WebformMultiple row operations, validation, submission, and AJAX rebuilds. The original rows are Alpha / marker-alpha and Beta / marker-beta.') . '</p>',
      ],
      'modes' => [
        '#theme' => 'item_list',
        '#title' => $this->t('Marker modes'),
        '#items' => [
          $this->t('Visible: both label and marker are editable textfields. This is the default mode.'),
          $this->t('Hidden: the marker is a hidden input. It is submitted by the browser and can be changed by client input.'),
          $this->t('Access: the marker is a textfield with #access: FALSE. No marker input should render, and client input must not replace its server value.'),
          $this->t('Value: the marker is a server-only value element. No marker input should render, and its server value must be preserved.'),
        ],
      ],
      'actions' => [
        '#theme' => 'item_list',
        '#title' => $this->t('Try the form'),
        '#items' => [
          $this->t('Start with Reset if you want the original Alpha and Beta rows.'),
          $this->t('Edit a visible field, upload a file, insert or append rows, and remove an existing row. AJAX operations refresh the form and diagnostics.'),
          $this->t('Drag rows or use Show row weights to change their order, then click Submit diagnostics. Sorting is applied during validation.'),
          $this->t('Check that each original marker stays with its label after sorting or removing rows. New rows should not inherit another row’s marker.'),
        ],
      ],
      'saved' => [
        '#theme' => 'item_list',
        '#title' => $this->t('Saved values and Reset'),
        '#items' => [
          $this->t('Submit diagnostics displays the processed submission as a YAML warning and saves it in Drupal State. These shared site values become the defaults on later visits and when switching modes.'),
          $this->t('Row operations do not save Drupal State. Mode links start a fresh trace while keeping the saved submission.'),
          $this->t('Reset deletes this form’s saved State entry and reloads the current mode with the original defaults and a fresh trace.'),
        ],
      ],
      'trace' => [
        '#theme' => 'item_list',
        '#title' => $this->t('Read the diagnostics'),
        '#items' => [
          $this->t('The summary identifies the last action, latest callback, request type, and rebuild status. The row table compares default and resolved marker values and access.'),
          $this->t('The callback timeline lists the newest entry first. Expand Details to see the triggering button and submit callbacks, raw browser input, processed form-state values, and marker properties as YAML.'),
          $this->t('Raw input is what the browser sent. Processed values are what Form API holds at that stage. Marker properties show type, access, default value, resolved value, and parent paths.'),
          $this->t('Not every callback runs for every action. Missing values before child processing are not necessarily lost values; compare later build, validation, and submit entries. A false parent callback input means default-value handling.'),
          $this->t('All processed values and the raw JSON trace are available in separate collapsed panels. Values are escaped for display. Only the latest 100 trace entries are kept in form state; they are separate from the submission saved in Drupal State.'),
        ],
      ],
    ];
    $form['mode'] = [
      '#type' => 'container',
      'current' => ['#markup' => $this->t('Current mode: @mode', ['@mode' => $mode])],
      'links' => ['#theme' => 'item_list', '#items' => []],
    ];
    $modes = [
      'visible' => $this->t('Visible textfields (?mode=visible)'),
      'hidden' => $this->t('Hidden marker input (?mode=hidden)'),
      'access' => $this->t('Inaccessible marker textfield (?mode=access)'),
      'value' => $this->t('Server-only marker value (?mode=value)'),
    ];
    foreach ($modes as $key => $label) {
      $form['mode']['links']['#items'][] = [
        '#type' => 'link',
        '#title' => $label,
        '#url' => Url::fromRoute('webform_test_element_multiple.form', [], ['query' => ['mode' => $key]]),
      ];
    }
    $marker = ['#type' => 'textfield', '#title' => $this->t('Marker')];
    if ($mode === 'access') {
      $marker['#access'] = FALSE;
    }
    elseif (in_array($mode, ['hidden', 'value'], TRUE)) {
      $marker['#type'] = $mode;
    }
    $saved = $this->state->get(static::STATE_KEY, []);
    $form['multiple'] = [
      '#type' => 'webform_multiple',
      '#title' => $this->t('Diagnostic rows'),
      '#debug_mode' => $mode,
      '#header' => TRUE,
      '#empty_items' => 0,
      '#element' => [
        'label' => ['#type' => 'textfield', '#title' => $this->t('Label')],
        'marker' => $marker,
        'attachment' => ['#type' => 'managed_file', '#title' => $this->t('Attachment')],
      ],
      '#default_value' => $saved['multiple'] ?? [
        ['label' => 'Alpha', 'marker' => 'marker-alpha'],
        ['label' => 'Beta', 'marker' => 'marker-beta'],
      ],
      '#value_callback' => [static::class, 'traceValue'],
      '#process' => [
        [WebformMultiple::class, 'processWebformMultiple'],
        [static::class, 'processExperiment'],
      ],
      '#element_validate' => [[static::class, 'traceElement']],
    ];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit diagnostics'),
      '#button_type' => 'primary',
    ];
    $form['actions']['reset'] = [
      '#type' => 'submit',
      '#value' => $this->t('Reset'),
      '#limit_validation_errors' => [],
      '#submit' => ['::resetForm'],
    ];
    $form['#after_build'][] = [static::class, 'afterBuild'];
    static::record($form_state->isRebuilding() ? 'rebuild' : 'build', $form_state);
    return $form;
  }

  /**
   * Traces the unmodified production parent value callback.
   */
  public static function traceValue(array &$element, mixed $input, FormStateInterface $form_state): array {
    $output = WebformMultiple::valueCallback($element, $input, $form_state);
    static::record('parent value callback', $form_state, ['input' => $input, 'output' => $output]);
    return $output;
  }

  /**
   * Traces processed rows and includes diagnostics in AJAX responses.
   */
  public static function processExperiment(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    static::replaceAjax($element);
    static::record('after multiple process', $form_state, ['rows' => static::rows($element)]);
    return $element;
  }

  /**
   * Includes diagnostics in the same AJAX replacement as the widget.
   */
  protected static function replaceAjax(array &$element): void {
    if (isset($element['#ajax'])) {
      $element['#ajax']['callback'] = [static::class, 'ajax'];
      $element['#ajax']['wrapper'] = 'multiple-debug';
    }
    foreach (Element::children($element) as $key) {
      static::replaceAjax($element[$key]);
    }
  }

  /**
   * Returns only relevant row properties, avoiding callbacks and objects.
   */
  protected static function rows(array $element): array {
    $rows = [];
    foreach (Element::children($element['items']) as $delta) {
      $marker = $element['items'][$delta]['_hidden_']['marker'] ?? $element['items'][$delta]['marker'] ?? [];
      $rows[$delta] = array_intersect_key($marker, array_flip([
        '#type', '#access', '#parents', '#array_parents', '#default_value', '#value',
      ]));
    }
    return $rows;
  }

  /**
   * Records resolved children after core form processing.
   */
  public static function afterBuild(array $form, FormStateInterface $form_state): array {
    static::record('after build', $form_state, ['rows' => static::rows($form['multiple'])]);
    return static::display($form, $form_state);
  }

  /**
   * Records values after production multiple element validation.
   */
  public static function traceElement(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    static::record('element validate', $form_state, ['rows' => static::rows($element)]);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    static::record('form validate', $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    static::record('submit', $form_state);
    $values = array_intersect_key($form_state->getValues(), array_flip(['multiple']));
    $this->state->set(static::STATE_KEY, $values);
    $this->messenger()->addWarning($this->t('Submitted values (saved in State):<pre>@values</pre>', [
      '@values' => Yaml::encode($values),
    ]));
    // Rebuild from the saved submission, not input indexed by the old row order.
    $form_state->setUserInput([]);
    $form_state->set(WebformMultiple::getStorageKey($form['multiple'], 'row_defaults'), NULL);
    $form_state->setRebuild();
  }

  /**
   * Clears saved values and starts a fresh form in the current mode.
   */
  public function resetForm(array &$form, FormStateInterface $form_state): void {
    $this->state->delete(static::STATE_KEY);
    $this->messenger()->addStatus($this->t('Saved diagnostic values have been cleared.'));
    $form_state->setRedirect('webform_test_element_multiple.form', [], [
      'query' => ['mode' => $form['multiple']['#debug_mode']],
    ]);
  }

  /**
   * Returns the full diagnostic form for AJAX operations.
   */
  public static function ajax(array &$form, FormStateInterface $form_state): array {
    static::record('ajax response', $form_state);
    return static::display($form, $form_state);
  }

  /**
   * Stores bounded request history without persisting diagnostics globally.
   */
  protected static function record(string $stage, FormStateInterface $form_state, array $extra = []): void {
    $trace = $form_state->get('multiple_debug_trace') ?? [];
    $button = $form_state->getTriggeringElement();
    $input = $form_state->getUserInput();
    $request = \Drupal::request();
    $callbacks = [];
    foreach ($button['#submit'] ?? [] as $callback) {
      if (is_array($callback)) {
        $callbacks[] = (is_object($callback[0]) ? get_class($callback[0]) : $callback[0]) . '::' . $callback[1] . '()';
      }
      elseif (is_string($callback)) {
        $callbacks[] = $callback;
      }
    }
    $trace[] = [
      'trigger_callbacks' => $callbacks,
      'stage' => $stage,
      'transport' => $request->isXmlHttpRequest() || $request->query->get('_wrapper_format') === 'drupal_ajax' ? 'AJAX' : $request->getMethod(),
      'trigger_label' => isset($button['#title']) ? (string) $button['#title'] : (isset($button['#value']) ? (string) $button['#value'] : NULL),
      'requested_trigger' => $input['_triggering_element_name'] ?? $input['op'] ?? NULL,
      'rebuilding' => $form_state->isRebuilding(),
      'trigger' => $form_state->getTriggeringElement()['#name'] ?? NULL,
      'raw' => array_intersect_key($form_state->getUserInput(), array_flip(['multiple'])),
      'values' => array_intersect_key($form_state->getValues(), array_flip(['multiple'])),
    ] + $extra;
    $form_state->set('multiple_debug_trace', array_slice($trace, -100));
  }

  /**
   * Converts render labels and other objects to safe, readable scalar values.
   */
  protected static function readableData(mixed $value): mixed {
    if (is_array($value)) {
      return array_map([static::class, 'readableData'], $value);
    }
    if ($value instanceof \Stringable) {
      return (string) $value;
    }
    return is_object($value) ? get_class($value) : $value;
  }

  /**
   * Builds an escaped YAML value display with a human-readable heading.
   */
  protected static function yamlBlock(string $title, mixed $values): array {
    return [
      '#type' => 'item',
      '#title' => $title,
      'data' => [
        '#type' => 'html_tag',
        '#tag' => 'pre',
        'text' => ['#plain_text' => Yaml::encode(static::readableData($values))],
      ],
    ];
  }

  /**
   * Displays a readable callback timeline with expandable diagnostic payloads.
   */
  protected static function display(array $form, FormStateInterface $form_state): array {
    $trace = $form_state->get('multiple_debug_trace') ?? [];
    $stages = [
      'build' => ['Build form', 'buildForm()', 'Creates the form and its initial defaults.'],
      'rebuild' => ['Rebuild form', 'buildForm()', 'Creates the form again after a submit or row operation.'],
      'parent value callback' => ['Resolve parent value', 'traceValue() → WebformMultiple::valueCallback()', 'Records the parent callback input and output before child inputs are processed.'],
      'after multiple process' => ['Build rows', 'processExperiment()', 'Records marker definitions after WebformMultiple creates the rows. Child values may not be resolved yet.'],
      'after build' => ['Children processed', 'afterBuild()', 'Core has processed child input and defaults. Validation has not run yet.'],
      'element validate' => ['Validate multiple rows', 'traceElement()', 'Records row values after WebformMultiple validation.'],
      'form validate' => ['Validate form', 'validateForm()', 'Records form-state values during form validation.'],
      'submit' => ['Submit form', 'submitForm()', 'Records final submitted values and requests a rebuild.'],
      'ajax response' => ['Return AJAX response', 'ajax()', 'Returns the rebuilt form and refreshes this diagnostic panel.'],
    ];
    $values = array_intersect_key($form_state->getValues(), array_flip(['multiple']));
    $latest = end($trace) ?: [];
    $last_action = NULL;
    foreach (array_reverse($trace) as $entry) {
      if (!empty($entry['trigger_label']) || !empty($entry['requested_trigger'])) {
        $last_action = $entry['trigger_label'] ?? $entry['requested_trigger'];
        break;
      }
    }
    $form['diagnostics'] = [
      '#type' => 'container',
      '#weight' => 100,
      '#attributes' => ['id' => 'multiple-debug-diagnostics'],
      'heading' => ['#markup' => '<h2>' . t('Diagnostics') . '</h2>'],
      'summary' => [
        '#theme' => 'item_list',
        '#items' => [
          t('Last action: @action', ['@action' => $last_action ?? 'Initial page load — no button clicked']),
          t('Latest callback: @callback', ['@callback' => $stages[$latest['stage'] ?? 'build'][1]]),
          t('Request: @request. Rebuilding: @rebuilding.', ['@request' => $latest['transport'] ?? 'GET', '@rebuilding' => !empty($latest['rebuilding']) ? 'Yes' : 'No']),
        ],
      ],
      'guide' => [
        '#markup' => '<p>' . t('Read the callback timeline from the bottom up: the newest entry is first. Raw input is what the browser sent; processed values are what Form API currently holds; marker properties show the field definition and resolved value. A missing value before child processing is not necessarily a lost value. Expand Details to compare these snapshots. A dash means the callback has not identified a triggering button yet.') . '</p>',
      ],
      'rows' => [
        '#type' => 'table',
        '#input' => FALSE,
        '#caption' => t('Current row values after the latest build'),
        '#header' => [t('Row'), t('Label'), t('Default marker'), t('Resolved marker'), t('Access')],
        '#empty' => t('No rows.'),
      ],
      'values' => [
        '#type' => 'details',
        '#title' => t('All processed values (YAML)'),
        '#open' => FALSE,
        'values' => static::yamlBlock('Form-state values for the current build', $values),
      ],
      'timeline' => [
        '#type' => 'table',
        '#input' => FALSE,
        '#caption' => t('Callback timeline — newest first'),
        '#header' => [t('Step'), t('Event / callback'), t('Triggered by'), t('Request / rebuild'), t('Data tracked')],
        '#attributes' => ['id' => 'multiple-debug-timeline'],
      ],
      'raw' => [
        '#type' => 'details',
        '#title' => t('Raw diagnostic data (JSON)'),
        '#open' => FALSE,
        'current' => [
          '#type' => 'html_tag',
          '#tag' => 'pre',
          '#attributes' => ['id' => 'multiple-debug-current'],
          'text' => ['#plain_text' => json_encode($values, JSON_PRETTY_PRINT)],
        ],
        'trace' => [
          '#type' => 'html_tag',
          '#tag' => 'pre',
          '#attributes' => ['id' => 'multiple-debug-trace'],
          'text' => ['#plain_text' => json_encode($trace, JSON_PRETTY_PRINT)],
        ],
      ],
    ];
    foreach (static::rows($form['multiple']) as $delta => $marker) {
      $form['diagnostics']['rows'][$delta] = [
        'row' => ['#plain_text' => (string) ($delta + 1)],
        'label' => ['#plain_text' => (string) ($form['multiple']['items'][$delta]['label']['#value'] ?? '')],
        'default' => ['#plain_text' => array_key_exists('#default_value', $marker) ? (string) $marker['#default_value'] : 'Not set'],
        'resolved' => ['#plain_text' => array_key_exists('#value', $marker) ? (string) $marker['#value'] : 'Not resolved yet'],
        'access' => ['#plain_text' => ($marker['#access'] ?? TRUE) === FALSE ? 'Denied (#access: FALSE)' : 'Allowed'],
      ];
    }
    foreach (array_reverse($trace, TRUE) as $index => $entry) {
      [$title, $callback, $explanation] = $stages[$entry['stage']];
      $tracked = ['Browser input', 'Form-state values'];
      if (array_key_exists('rows', $entry)) {
        $tracked[] = 'Marker properties';
      }
      if (array_key_exists('output', $entry)) {
        $tracked[] = 'Parent callback input / output';
      }
      $row = [
        'step' => ['#plain_text' => (string) ($index + 1)],
        'event' => [
          'title' => ['#type' => 'html_tag', '#tag' => 'strong', 'text' => ['#plain_text' => $title]],
          'callback' => ['#type' => 'html_tag', '#tag' => 'div', 'text' => ['#plain_text' => $callback]],
        ],
        'trigger' => ['#plain_text' => $entry['trigger_label'] ?? $entry['requested_trigger'] ?? '—'],
        'request' => ['#plain_text' => ($entry['transport'] ?? 'GET') . ' / ' . (!empty($entry['rebuilding']) ? 'Rebuild' : 'Not rebuilding')],
        'data' => [
          'summary' => ['#plain_text' => implode(', ', $tracked)],
          'details' => [
            '#type' => 'details',
            '#title' => t('Details'),
            '#open' => FALSE,
            'explanation' => ['#plain_text' => $explanation],
            'raw' => static::yamlBlock('Raw browser input', $entry['raw']),
            'values' => static::yamlBlock('Processed form-state values', $entry['values']),
            'trigger' => static::yamlBlock('Triggering button', [
              'label' => $entry['trigger_label'] ?? NULL,
              'name' => $entry['trigger'],
              'requested_trigger' => $entry['requested_trigger'] ?? NULL,
              'submit_callbacks' => $entry['trigger_callbacks'] ?? [],
            ]),
          ],
        ],
      ];
      if (array_key_exists('rows', $entry)) {
        $row['data']['details']['markers'] = static::yamlBlock('Marker properties: type, access, defaults, values and parent paths', $entry['rows']);
      }
      if (array_key_exists('output', $entry)) {
        $row['data']['details']['input'] = static::yamlBlock('Parent value callback input (false means use defaults)', $entry['input']);
        $row['data']['details']['output'] = static::yamlBlock('Parent value callback output', $entry['output']);
      }
      $form['diagnostics']['timeline'][$index] = $row;
    }
    return $form;
  }

}
