<?php

namespace Drupal\Tests\webform\Functional\Element;

use Behat\Mink\Driver\BrowserKitDriver;
use Drupal\webform\Entity\Webform;

/**
 * Tests for composite element (builder).
 *
 * @group webform
 */
class WebformElementCompositeTest extends WebformElementBrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['webform', 'webform_ui'];

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = [
    'test_element_composite',
    'test_element_composite_wrapper',
  ];

  /**
   * Test composite (builder).
   */
  public function testComposite(): void {
    $assert_session = $this->assertSession();

    /* ********************************************************************** */
    // Builder.
    /* ********************************************************************** */

    $webform = Webform::load('test_element_composite');

    // Check processing for user who can't edit source.
    $this->postSubmission($webform);
    $assert_session->responseContains("webform_element_composite_basic:
  first_name:
    '#type': textfield
    '#required': true
    '#title': 'First name'
  last_name:
    '#type': textfield
    '#required': true
    '#title': 'Last name'
webform_element_composite_advanced:
  first_name:
    '#type': textfield
    '#title': 'First name'
  last_name:
    '#type': textfield
    '#title': 'Last name'
  sex:
    '#type': select
    '#options':
      Male: Male
      Female: Female
    '#title': Sex
  martial_status:
    '#type': webform_select_other
    '#options': marital_status
    '#title': 'Martial status'
  employment_status:
    '#type': webform_select_other
    '#options': employment_status
    '#title': 'Employment status'
  age:
    '#type': number
    '#title': Age
    '#field_suffix': ' yrs. old'
    '#min': 1
    '#max': 125");

    // Check processing for user who can edit source.
    $this->drupalLogin($this->rootUser);
    $this->postSubmission($webform);
    $assert_session->responseContains("webform_element_composite_basic:
  first_name:
    '#type': textfield
    '#required': true
    '#title': 'First name'
  last_name:
    '#type': textfield
    '#required': true
    '#title': 'Last name'
webform_element_composite_advanced:
  first_name:
    '#type': textfield
    '#title': 'First name'
  last_name:
    '#type': textfield
    '#title': 'Last name'
  sex:
    '#type': select
    '#options':
      Male: Male
      Female: Female
    '#title': Sex
  martial_status:
    '#type': webform_select_other
    '#options': marital_status
    '#title': 'Martial status'
  employment_status:
    '#type': webform_select_other
    '#options': employment_status
    '#title': 'Employment status'
  age:
    '#type': number
    '#title': Age
    '#field_suffix': ' yrs. old'
    '#min': 1
    '#max': 125");

    /* ********************************************************************** */
    // Wrapper.
    /* ********************************************************************** */

    $this->drupalGet('/webform/test_element_composite_wrapper');

    // Check fieldset wrapper.
    $assert_session->responseContains('<fieldset data-drupal-selector="edit-radios-wrapper-fieldset" id="edit-radios-wrapper-fieldset--wrapper" class="radios--wrapper fieldgroup form-composite webform-composite-visible-title required js-webform-type-radios webform-type-radios js-form-item form-item js-form-wrapper form-wrapper">');

    // Check fieldset wrapper with hidden title.
    $assert_session->responseContains('<fieldset data-drupal-selector="edit-radios-wrapper-fieldset-hidden-title" id="edit-radios-wrapper-fieldset-hidden-title--wrapper" class="radios--wrapper fieldgroup form-composite webform-composite-hidden-title required js-webform-type-radios webform-type-radios js-form-item form-item js-form-wrapper form-wrapper">');

    // Check form element wrapper.
    $assert_session->responseContains('<div class="js-webform-type-radios webform-type-radios js-form-item form-item form-type-radios js-form-type-radios form-item-radios-wrapper-form-element js-form-item-radios-wrapper-form-element">');

    // Check container wrapper.
    $assert_session->responseContains('<div data-drupal-selector="edit-radios-wrapper-container" id="edit-radios-wrapper-container--wrapper" class="radios--wrapper fieldgroup form-composite js-form-wrapper form-wrapper">');

    // Check radios 'aria-describedby' with wrapper description.
    $this->assertSession()->elementExists('xpath', '//fieldset[@id = "edit-radios-wrapper-fieldset-description--wrapper"][@aria-describedby = "edit-radios-wrapper-fieldset-description--wrapper--description"]');
    $this->assertSession()->elementExists('xpath', '//fieldset[@id = "edit-radios-wrapper-fieldset-description--wrapper"]//div[@id = "edit-radios-wrapper-fieldset-description--wrapper--description"][text() = "This is a description"]');
    $this->assertSession()->elementExists('xpath', '//fieldset[@id = "edit-radios-wrapper-fieldset-description--wrapper"]//input[@id = "edit-radios-wrapper-fieldset-description-one"][not(@aria-describedby)]');

    // Check wrapper with #states.
    $assert_session->responseContains('<fieldset data-drupal-selector="edit-states-fieldset" class="js-webform-states-hidden radios--wrapper fieldgroup form-composite webform-composite-visible-title js-webform-type-radios webform-type-radios js-form-item form-item js-form-wrapper form-wrapper" id="edit-states-fieldset--wrapper" data-drupal-states="{&quot;visible&quot;:{&quot;.webform-submission-test-element-composite-wrapper-add-form :input[name=\u0022states_checkbox\u0022]&quot;:{&quot;checked&quot;:true}}}">');
    $assert_session->responseContains('<div class="js-webform-states-hidden js-form-item js-webform-type-radios webform-type-radios form-item form-type-radios js-form-type-radios form-item-states-form-item js-form-item-states-form-item" data-drupal-states="{&quot;visible&quot;:{&quot;.webform-submission-test-element-composite-wrapper-add-form :input[name=\u0022states_checkbox\u0022]&quot;:{&quot;checked&quot;:true}}}">');
    $assert_session->responseContains('<div data-drupal-selector="edit-states-container" class="js-webform-states-hidden radios--wrapper fieldgroup form-composite js-form-wrapper form-wrapper" id="edit-states-container--wrapper" data-drupal-states="{&quot;visible&quot;:{&quot;.webform-submission-test-element-composite-wrapper-add-form :input[name=\u0022states_checkbox\u0022]&quot;:{&quot;checked&quot;:true}}}">');

    // Below tests are only failing on Drupal.org and pass locally.
    // Check radios 'aria-describedby' with individual descriptions.
    // phpcs:disable
    // $assert_session->responseContains('<input data-drupal-selector="edit-radios-wrapper-fieldset-element-descriptions-one" aria-describedby="edit-radios-wrapper-fieldset-element-descriptions-one--description" type="radio" id="edit-radios-wrapper-fieldset-element-descriptions-one" name="radios_wrapper_fieldset_element_descriptions" value="One" class="form-radio" />');
    // $assert_session->responseContains('<div id="edit-radios-wrapper-fieldset-element-descriptions-one--description" class="webform-element-description">This is a radio description</div>');
    // phpcs:enable
  }

  /**
   * Tests that a limited webform owner cannot persist custom properties.
   */
  public function testCustomPropertiesRequireSourcePermission(): void {
    $account = $this->drupalCreateUser([
      'access content',
      'access webform overview',
      'create webform',
      'edit own webform',
      'view own webform submission',
    ]);
    $this->drupalLogin($account);

    // Create and own the webform through the UI.
    $this->drupalGet('/admin/structure/webform/add');
    $this->submitForm([
      'id' => 'test_composite_security',
      'title' => 'Test composite security',
    ], 'Save');

    // Add the composite through the UI.
    $this->drupalGet('/admin/structure/webform/manage/test_composite_security/element/add/webform_custom_composite');
    $this->submitForm([
      'key' => 'composite',
      'properties[element][elements][items][0][key]' => 'textfield',
      'properties[element][elements][items][0][type]' => 'textfield',
      'properties[element][elements][items][0][title]' => 'Textfield',
      'title' => 'Composite',
    ], 'Save');

    $this->drupalGet('/admin/structure/webform/manage/test_composite_security/element/composite/edit');
    $assert_session = $this->assertSession();
    $assert_session->statusCodeEquals(200);

    $field = 'properties[element][elements][items][0][custom]';
    // Check that restricted editors have no client-side custom property field.
    $assert_session->responseNotContains('name="' . $field . '"');

    // Check that a forged submission cannot introduce custom properties.
    $driver = $this->getSession()->getDriver();
    $this->assertInstanceOf(BrowserKitDriver::class, $driver);
    $input = $driver->getClient()->getCrawler()->filter('form')->form()->getPhpValues();
    $input['op'] = 'Save';
    $input['properties']['element']['elements']['items'][0]['custom'] = "attributes:\n  onmouseover: alert('webform-security')\n";
    // Check that a forged raw property key cannot bypass the custom field.
    $input['properties']['element']['elements']['items'][0]['attributes']['onfocus'] = "alert('webform-security-raw')";
    $driver->getClient()->request('POST', $this->getSession()->getCurrentUrl(), $input);

    $webform = Webform::load('test_composite_security');
    $elements = $webform->getElementsDecoded();

    $this->drupalLogout();
    $this->drupalGet('/webform/test_composite_security');
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains('onmouseover="alert(');
    $assert_session->responseNotContains('onfocus="alert(');

    $this->assertArrayNotHasKey('onmouseover', $elements['composite']['#element']['textfield']['#attributes'] ?? []);
    $this->assertArrayNotHasKey('onfocus', $elements['composite']['#element']['textfield']['#attributes'] ?? []);

    // Check that a restricted editor retains existing trusted custom settings.
    $elements['composite']['#element']['textfield']['#attributes']['data-preserved'] = 'yes';
    $webform->setElements($elements)->save();
    $this->drupalLogin($account);
    $this->drupalGet('/admin/structure/webform/manage/test_composite_security/element/composite/edit');
    $this->submitForm([], 'Save');
    $webform = Webform::load('test_composite_security');
    $elements = $webform->getElementsDecoded();
    $this->assertSame('yes', $elements['composite']['#element']['textfield']['#attributes']['data-preserved'] ?? NULL);
  }

}
