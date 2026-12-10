<?php

namespace Drupal\Tests\webform\Functional\Element;

use Behat\Mink\Driver\BrowserKitDriver;
use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormState;
use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Entity\Webform;

/**
 * Tests for webform element multiple.
 *
 * @group webform
 */
class WebformElementMultipleTest extends WebformElementBrowserTestBase {

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = [
    'test_element_multiple',
    'test_element_multiple_header',
  ];

  /**
   * Tests multiple element.
   */
  public function testMultiple(): void {
    $assert_session = $this->assertSession();

    /* ********************************************************************** */
    // Processing.
    /* ********************************************************************** */

    $webform = Webform::load('test_element_multiple');

    // Check processing for all elements.
    $this->drupalGet('/webform/test_element_multiple');
    $this->submitForm([], 'Submit');
    $assert_session->responseContains("webform_multiple_default:
  - One
  - Two
  - Three
webform_multiple_no_sorting:
  - One
  - Two
  - Three
webform_multiple_no_operations:
  - One
  - Two
  - Three
webform_multiple_no_add_more:
  - One
  - Two
  - Three
webform_multiple_no_add_more_input:
  - One
  - Two
  - Three
webform_multiple_custom_label:
  - One
  - Two
  - Three
webform_multiple_required:
  - One
  - Two
  - Three
webform_multiple_required_parent:
  - One
  - Two
  - Three
webform_multiple_email_five:
  - example@example.com
  - test@test.com
webform_multiple_datelist: {  }
webform_multiple_name_composite:
  - title: ''
    first: John
    middle: ''
    last: Smith
    suffix: ''
    degree: ''
  - title: ''
    first: Jane
    middle: ''
    last: Doe
    suffix: ''
    degree: ''
webform_multiple_elements_name_item:
  - first_name: John
    last_name: Smith
  - first_name: Jane
    last_name: Doe
webform_multiple_elements_name_table:
  - first_name: John
    last_name: Smith
  - first_name: Jane
    last_name: Doe
webform_multiple_options:
  - value: one
    text: One
  - value: two
    text: Two
webform_multiple_key:
  one:
    text: One
    score: '1'
  two:
    text: Two
    score: '2'
webform_multiple_elements_hidden_table:
  - first_name: John
    id: john
    last_name: Smith
  - first_name: Jane
    id: jane
    last_name: Doe
webform_multiple_elements_flattened:
  - value: one
    text: One
    description: 'This is the number 1.'
  - value: two
    text: Two
    description: 'This is the number 2.'
webform_multiple_no_items: {  }
webform_multiple_custom_attributes: {  }");

    /* ********************************************************************** */
    // Rendering.
    /* ********************************************************************** */

    $this->drupalGet('/webform/test_element_multiple');

    // Check first tr.
    $assert_session->responseContains('<tr class="draggable" data-drupal-selector="edit-webform-multiple-default-items-0">');
    $assert_session->responseContains('<td><div class="js-form-item form-item form-type-textfield js-form-type-textfield form-item-webform-multiple-default-items-0--item- js-form-item-webform-multiple-default-items-0--item- form-no-label">');
    $assert_session->responseContains('<label for="edit-webform-multiple-default-items-0-item-" class="visually-hidden">Item value</label>');
    $assert_session->responseContains('<input data-drupal-selector="edit-webform-multiple-default-items-0-item-" type="text" id="edit-webform-multiple-default-items-0-item-" name="webform_multiple_default[items][0][_item_]" value="One" size="60" maxlength="128" placeholder="Enter value…" class="form-text" />');
    $assert_session->responseContains('<td class="webform-multiple-table--weight"><div class="webform-multiple-table--weight js-form-item form-item form-type-number js-form-type-number form-item-webform-multiple-default-items-0-weight js-form-item-webform-multiple-default-items-0-weight form-no-label">');
    $assert_session->responseContains('<label for="edit-webform-multiple-default-items-0-weight" class="visually-hidden">Item weight</label>');
    $assert_session->responseContains('<input class="webform-multiple-sort-weight form-number" data-drupal-selector="edit-webform-multiple-default-items-0-weight" type="number" id="edit-webform-multiple-default-items-0-weight" name="webform_multiple_default[items][0][weight]" value="0" step="1" size="10" />');
    $assert_session->responseContains('<td class="webform-multiple-table--operations webform-multiple-table--operations-two"><input data-drupal-selector="edit-webform-multiple-default-items-0-operations-add" formnovalidate="formnovalidate" type="image" id="edit-webform-multiple-default-items-0-operations-add" name="webform_multiple_default_table_add_0"');
    $assert_session->responseContains('<input data-drupal-selector="edit-webform-multiple-default-items-0-operations-remove" formnovalidate="formnovalidate" type="image" id="edit-webform-multiple-default-items-0-operations-remove" name="webform_multiple_default_table_remove_0"');

    // Check that sorting is disabled.
    $assert_session->responseNotContains('<tr class="draggable" data-drupal-selector="edit-webform-multiple-no-sorting-items-0">');
    $assert_session->responseContains('<tr data-drupal-selector="edit-webform-multiple-no-sorting-items-0">');

    // Check that add more is removed.
    $assert_session->fieldValueEquals('webform_multiple_no_operations[add][more_items]', '1');
    $assert_session->buttonNotExists('webform_multiple_no_add_more_table_add');
    $assert_session->fieldNotExists('webform_multiple_no_add_more[add][more_items]');

    // Check that add more input is removed.
    $assert_session->buttonExists('webform_multiple_no_add_more_input_table_add');
    $assert_session->fieldNotExists('webform_multiple_no_add_more_input[add][more_items]');

    // Check custom labels.
    $assert_session->responseContains('<input data-drupal-selector="edit-webform-multiple-custom-label-add-submit" formnovalidate="formnovalidate" type="submit" id="edit-webform-multiple-custom-label-add-submit" name="webform_multiple_custom_label_table_add" value="{add_more_button_label}" class="button js-form-submit form-submit" />');
    $assert_session->responseContains('<span class="field-suffix">{add_more_input_label}</span>');

    // Check that operations is disabled.
    $assert_session->responseNotContains('data-drupal-selector="edit-webform-multiple-no-operations-items-0-operations-remove"');

    // Check no items message.
    $assert_session->responseContains('No items entered. Please add items below.');

    // Check that required does not include any empty elements.
    $assert_session->fieldExists('webform_multiple_required[items][2][_item_]');
    $assert_session->fieldNotExists('webform_multiple_required[items][3][_item_]');

    // Check custom label, wrapper, and element attributes.
    $assert_session->responseContains('<div class="custom-ajax" id="webform_multiple_custom_attributes_table">');
    $assert_session->responseContains('<div class="custom-table-wrapper webform-multiple-table">');
    $assert_session->responseContains('<table class="custom-table responsive-enabled" data-drupal-selector="edit-webform-multiple-custom-attributes-items" id="edit-webform-multiple-custom-attributes-items" data-striping="1">');
    $assert_session->responseContains('<th class="custom-label webform_multiple_custom_attributes-table--textfield webform-multiple-table--textfield">textfield</th>');
    $assert_session->responseContains('<label class="custom-label visually-hidden"');
    $assert_session->responseContains('<div class="custom-wrapper js-webform-type-textfield webform-type-textfield js-form-item form-item form-type-textfield js-form-type-textfield form-item-webform-multiple-custom-attributes-items-0-textfield js-form-item-webform-multiple-custom-attributes-items-0-textfield form-no-label">');
    $assert_session->responseContains('<input class="custom-element form-text"');

    /* ********************************************************************** */
    // Parent required values.
    /* ********************************************************************** */

    $required_key = 'webform_multiple_required_parent';
    $this->drupalGet($webform->toUrl());
    $this->submitForm([$required_key . '[items][0][_item_]' => 'One edited'], 'Submit');
    $data = Yaml::decode(html_entity_decode($this->getSession()->getPage()->find('css', 'pre')->getHtml()));

    // Check that a required widget accepts edited input with optional children.
    $this->assertSame(['One edited', 'Two', 'Three'], $data[$required_key]);
    $this->drupalGet($webform->toUrl());
    $edit = [];
    foreach (range(0, 2) as $index) {
      $edit[$required_key . '[items][' . $index . '][_item_]'] = '';
    }
    $this->submitForm($edit, 'Submit');

    // Check that clearing every row still fails the parent's required check.
    $assert_session->pageTextContains($required_key . ' field is required.');

    // Exercise Form API directly so Webform plugins cannot mask validation order.
    $required_form = new class extends FormBase {

      /**
       * {@inheritdoc}
       */
      public function getFormId(): string {
        return 'webform_multiple_required_parent_test';
      }

      /**
       * {@inheritdoc}
       */
      public function buildForm(array $form, FormStateInterface $form_state): array {
        $form['rows'] = [
          '#type' => 'webform_multiple',
          '#title' => 'Required rows',
          '#required' => TRUE,
          '#empty_items' => 0,
          '#element' => ['#type' => 'textfield'],
        ];
        return $form;
      }

      /**
       * {@inheritdoc}
       */
      public function submitForm(array &$form, FormStateInterface $form_state): void {
        $form_state->set('processed_submission', TRUE);
      }

    };
    foreach (['Populated', '0', ''] as $value) {
      $form_state = (new FormState())->setValues(['rows' => ['items' => [['_item_' => $value]]]]);
      $this->container->get('form_builder')->submitForm($required_form, $form_state);
      if ($value === '') {

        // Check that direct Form API submission rejects empty required rows.
        $this->assertArrayHasKey('rows', $form_state->getErrors());
        $this->assertNull($form_state->get('processed_submission'));
      }
      else {

        // Check that populated values, including string zero, reach submission.
        $this->assertFalse($form_state->hasAnyErrors());
        $this->assertTrue($form_state->get('processed_submission'));
        $this->assertSame([$value], $form_state->getValue('rows'));
      }
    }

    /* ********************************************************************** */
    // Keyed row defaults.
    /* ********************************************************************** */

    $keyed_key = 'webform_multiple_key';
    $this->drupalGet($webform->toUrl());

    // Check that original associative defaults still populate their key fields.
    $assert_session->fieldValueEquals($keyed_key . '[items][0][value]', 'one');
    $assert_session->fieldValueEquals($keyed_key . '[items][1][value]', 'two');
    $this->submitForm([], $keyed_key . '_table_add');

    // Check that an appended row does not use its numeric index as its key.
    $assert_session->fieldValueEquals($keyed_key . '[items][3][value]', '');
    $this->submitForm([], $keyed_key . '_table_add_0');

    // Check that insertion leaves its key blank and preserves the original keys.
    $assert_session->fieldValueEquals($keyed_key . '[items][1][value]', '');
    $assert_session->fieldValueEquals($keyed_key . '[items][2][value]', 'two');
    $this->submitForm([], 'Submit');
    $data = Yaml::decode(html_entity_decode($this->getSession()->getPage()->find('css', 'pre')->getHtml()));

    // Check that untouched blank rows do not create submitted keyed entries.
    $this->assertSame([
      'one' => ['text' => 'One', 'score' => '1'],
      'two' => ['text' => 'Two', 'score' => '2'],
    ], $data[$keyed_key]);

    /* ********************************************************************** */
    // Access.
    /* ********************************************************************** */

    $key = 'webform_multiple_elements_hidden_table';
    $this->drupalGet($webform->toUrl());
    foreach (['id', 'last_name'] as $name) {
      $this->assertSession()->elementNotExists('css', '#' . $key . '_table input[name$="[' . $name . ']"]');
    }
    $this->submitForm([
      $key . '[items][0][first_name]' => 'John edited',
      $key . '[items][0][weight]' => '1',
      $key . '[items][1][weight]' => '0',
    ], 'Submit');
    $data = Yaml::decode(html_entity_decode($this->getSession()->getPage()->find('css', 'pre')->getHtml()));
    $this->assertSame([
      ['first_name' => 'Jane', 'id' => 'jane', 'last_name' => 'Doe'],
      ['first_name' => 'John edited', 'id' => 'john', 'last_name' => 'Smith'],
    ], $data[$key]);

    // Supplied input cannot override inaccessible or server-only values.
    $this->drupalGet($webform->toUrl());
    $driver = $this->getSession()->getDriver();
    $this->assertInstanceOf(BrowserKitDriver::class, $driver);
    $input = $driver->getClient()->getCrawler()->filter('form.webform-submission-form')->form()->getPhpValues();
    $input['op'] = 'Submit';
    $input[$key]['items'][0]['first_name'] = 'Edited visible value';
    $input[$key]['items'][0]['_hidden_'] = ['id' => 'changed-id', 'last_name' => 'Changed surname'];
    // Direct column aliases and unknown rows must not bypass child processing.
    $input[$key]['items'][0]['id'] = 'changed-id';
    $input[$key]['items'][0]['last_name'] = 'Changed surname';
    $input[$key]['items'][99] = ['first_name' => 'Unexpected row', 'id' => 'unknown'];
    $driver->getClient()->request('POST', $this->getSession()->getCurrentUrl(), $input);
    $data = Yaml::decode(html_entity_decode($this->getSession()->getPage()->find('css', 'pre')->getHtml()));
    $this->assertSame([
      ['first_name' => 'Edited visible value', 'id' => 'john', 'last_name' => 'Smith'],
      ['first_name' => 'Jane', 'id' => 'jane', 'last_name' => 'Doe'],
    ], $data[$key]);

    // Granting access makes the same textfield editable and its input effective.
    $element = $webform->getElementDecoded($key);
    $element['#element']['last_name']['#access'] = TRUE;
    $webform->setElementProperties($key, $element)->save();
    $this->drupalGet($webform->toUrl());
    $this->assertSession()->fieldValueEquals($key . '[items][0][last_name]', 'Smith');
    $this->submitForm([$key . '[items][0][last_name]' => 'Updated surname'], 'Submit');
    $data = Yaml::decode(html_entity_decode($this->getSession()->getPage()->find('css', 'pre')->getHtml()));
    $this->assertSame('Updated surname', $data[$key][0]['last_name']);
    $this->assertSame('john', $data[$key][0]['id']);

    // Restore the fixture's access setting for the remaining checks.
    $element['#element']['last_name']['#access'] = FALSE;
    $webform->setElementProperties($key, $element)->save();

    /* ********************************************************************** */
    // Validation.
    /* ********************************************************************** */

    // Check unique #key validation.
    $this->drupalGet('/webform/test_element_multiple');
    $edit = ['webform_multiple_key[items][1][value]' => 'one'];
    $this->submitForm($edit, 'Submit');
    $assert_session->responseContains('The <em class="placeholder">Option value</em> \'one\' is already in use. It must be unique.');

    /* ********************************************************************** */
    // Processing.
    /* ********************************************************************** */

    // Check populated 'webform_multiple_default'.
    $assert_session->fieldValueEquals('webform_multiple_default[items][0][_item_]', 'One');
    $assert_session->fieldValueEquals('webform_multiple_default[items][1][_item_]', 'Two');
    $assert_session->fieldValueEquals('webform_multiple_default[items][2][_item_]', 'Three');
    $assert_session->fieldValueEquals('webform_multiple_default[items][3][_item_]', '');
    $assert_session->fieldNotExists('webform_multiple_default[items][4][_item_]');

    // Check adding empty after one.
    $this->submitForm($edit, 'webform_multiple_default_table_add_0');
    $assert_session->fieldValueEquals('webform_multiple_default[items][0][_item_]', 'One');
    $assert_session->fieldValueEquals('webform_multiple_default[items][1][_item_]', '');
    $assert_session->fieldValueNotEquals('webform_multiple_default[items][1][_item_]', 'Two');
    $assert_session->fieldValueEquals('webform_multiple_default[items][2][_item_]', 'Two');
    $assert_session->fieldValueEquals('webform_multiple_default[items][3][_item_]', 'Three');

    // Check removing empty after one.
    $this->submitForm($edit, 'webform_multiple_default_table_remove_1');
    $assert_session->fieldValueEquals('webform_multiple_default[items][0][_item_]', 'One');
    $assert_session->fieldValueEquals('webform_multiple_default[items][1][_item_]', 'Two');
    $assert_session->fieldValueEquals('webform_multiple_default[items][2][_item_]', 'Three');

    // Check adding 'four' and 1 more option.
    $edit = ['webform_multiple_default[items][3][_item_]' => 'Four'];
    $this->submitForm($edit, 'webform_multiple_default_table_add');
    $assert_session->fieldValueEquals('webform_multiple_default[items][3][_item_]', 'Four');
    $assert_session->fieldValueEquals('webform_multiple_default[items][4][_item_]', '');

    // Check add 10 more rows.
    $edit = ['webform_multiple_default[add][more_items]' => 10];
    $this->submitForm($edit, 'webform_multiple_default_table_add');
    $assert_session->fieldValueEquals('webform_multiple_default[items][14][_item_]', '');
    $assert_session->fieldNotExists('webform_multiple_default[items][15][_item_]');

    // Check remove 'one' options.
    $this->submitForm($edit, 'webform_multiple_default_table_remove_0');
    $assert_session->fieldNotExists('webform_multiple_default[items][14][_item_]');
    $assert_session->fieldValueNotEquals('webform_multiple_default[items][0][_item_]', 'One');
    $assert_session->fieldValueEquals('webform_multiple_default[items][0][_item_]', 'Two');
    $assert_session->fieldValueEquals('webform_multiple_default[items][1][_item_]', 'Three');
    $assert_session->fieldValueEquals('webform_multiple_default[items][2][_item_]', 'Four');

    // Add one options to 'webform_multiple_no_items'.
    $this->submitForm($edit, 'webform_multiple_no_items_table_add');
    $assert_session->responseNotContains('No items entered. Please add items below.');
    $assert_session->fieldExists('webform_multiple_no_items[items][0][_item_]');

    // Check no items message is never displayed when #required.
    $webform->setElementProperties('webform_multiple_no_items', [
      '#type' => 'webform_multiple',
      '#title' => 'webform_multiple_no_items',
      '#required' => TRUE,
    ]);
    $webform->save();
    $this->drupalGet('/webform/test_element_multiple');
    $assert_session->responseNotContains('No items entered. Please add items below.');
    $this->submitForm($edit, 'webform_multiple_default_table_remove_0');
    $assert_session->responseNotContains('No items entered. Please add items below.');

    /* ********************************************************************** */
    // Header.
    /* ********************************************************************** */

    $this->drupalGet('/webform/test_element_multiple_header');

    // Check #header property as string.
    $assert_session->responseContains('<th colspan="5">{webform_multiple_basic_header_string}</th>');

    // Check #header_label property.
    $assert_session->responseContains('<th colspan="5">{webform_multiple_basic_header_label}</th>');

    // Check #header property as string with elements.
    $assert_session->responseContains('<th colspan="6">{webform_multiple_elements_header_string}</th>');

    // Check #header property set to true.
    $assert_session->responseContains('<th class="webform_multiple_elements_header_true-table--handle webform-multiple-table--handle">');
    $assert_session->responseContains('<th class="webform_multiple_elements_header_true-table--textfield webform-multiple-table--textfield">');
    $assert_session->responseContains('<th class="webform_multiple_elements_header_true-table--email webform-multiple-table--email">');
    $assert_session->responseContains('<th class="webform_multiple_elements_header_true-table--weight webform-multiple-table--weight">');
    $assert_session->responseContains('<th class="webform_multiple_elements_header_true-table--operations webform-multiple-table--operations">');

    // Check #header property set to custom array of header string.
    $assert_session->responseContains('<th>{textfield_custom}</th>');
    $assert_session->responseContains('<th>{email_custom}</th>');

    // Check #header property set to true with header label.
    $assert_session->responseContains('<th colspan="6">{webform_multiple_elements_header_true_label}</th>');

    // Check #header property set to false with header label.
    $assert_session->responseContains('<th colspan="5">{webform_multiple_elements_header_false_label}</th>');
  }

}
