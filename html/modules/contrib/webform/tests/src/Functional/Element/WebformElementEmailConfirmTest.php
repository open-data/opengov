<?php

namespace Drupal\Tests\webform\Functional\Element;

use Drupal\webform\Entity\Webform;

/**
 * Tests for email_confirm element.
 *
 * @group webform
 */
class WebformElementEmailConfirmTest extends WebformElementBrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['webform', 'webform_ui'];

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = ['test_element_email_confirm'];

  /**
   * Test email_confirm element.
   */
  public function testEmailConfirm(): void {
    $assert_session = $this->assertSession();

    $this->drupalGet('/webform/test_element_email_confirm');

    // Check basic email confirm.
    $assert_session->responseContains('<fieldset id="edit-email-confirm-basic" class="webform-email-confirm--wrapper fieldgroup form-composite webform-composite-hidden-title js-webform-type-webform-email-confirm webform-type-webform-email-confirm js-form-item form-item js-form-wrapper form-wrapper">');
    $assert_session->responseContains('<span class="visually-hidden fieldset-legend">email_confirm_basic</span>');
    $assert_session->responseContains('<div class="js-webform-type-email webform-type-email js-form-item form-item form-type-email js-form-type-email form-item-email-confirm-basic-mail-1 js-form-item-email-confirm-basic-mail-1">');
    $assert_session->responseContains('<label for="edit-email-confirm-basic-mail-1">email_confirm_basic</label>');
    $assert_session->responseContains('<input data-drupal-selector="edit-email-confirm-basic-mail-1" class="webform-email form-email" type="email" id="edit-email-confirm-basic-mail-1" name="email_confirm_basic[mail_1]" value="" size="60" maxlength="254" />');
    $assert_session->responseContains('<div class="js-webform-type-email webform-type-email js-form-item form-item form-type-email js-form-type-email form-item-email-confirm-basic-mail-2 js-form-item-email-confirm-basic-mail-2">');
    $assert_session->responseContains('<label for="edit-email-confirm-basic-mail-2">Confirm email</label>');
    $assert_session->responseContains('<input data-drupal-selector="edit-email-confirm-basic-mail-2" class="webform-email-confirm form-email" type="email" id="edit-email-confirm-basic-mail-2" name="email_confirm_basic[mail_2]" value="" size="60" maxlength="254" />');

    // Check advanced email confirm w/ custom label.
    $assert_session->responseContains('<fieldset id="edit-email-confirm-advanced" class="webform-email-confirm--wrapper fieldgroup form-composite webform-composite-hidden-title js-webform-type-webform-email-confirm webform-type-webform-email-confirm js-form-item form-item js-form-wrapper form-wrapper">');
    $assert_session->responseContains('<span class="visually-hidden fieldset-legend">Email address</span>');
    $assert_session->responseContains('<div class="js-webform-type-email webform-type-email js-form-item form-item form-type-email js-form-type-email form-item-email-confirm-advanced-mail-1 js-form-item-email-confirm-advanced-mail-1">');
    $assert_session->responseContains('<label for="edit-email-confirm-advanced-mail-1">Email address</label>');
    $assert_session->responseContains('<input data-drupal-selector="edit-email-confirm-advanced-mail-1" aria-describedby="edit-email-confirm-advanced-mail-1--description" class="webform-email form-email" type="email" id="edit-email-confirm-advanced-mail-1" name="email_confirm_advanced[mail_1]" value="" size="60" maxlength="254" placeholder="Enter email address" />');
    $assert_session->responseContains('<div id="edit-email-confirm-advanced-mail-1--description" class="webform-element-description">Please make sure to review your email address</div>');
    $assert_session->responseContains('<div class="js-webform-type-email webform-type-email js-form-item form-item form-type-email js-form-type-email form-item-email-confirm-advanced-mail-2 js-form-item-email-confirm-advanced-mail-2">');
    $assert_session->responseContains('<label for="edit-email-confirm-advanced-mail-2">Please confirm your email address</label>');
    $assert_session->responseContains('<input data-drupal-selector="edit-email-confirm-advanced-mail-2" aria-describedby="edit-email-confirm-advanced-mail-2--description" class="webform-email-confirm form-email" type="email" id="edit-email-confirm-advanced-mail-2" name="email_confirm_advanced[mail_2]" value="" size="60" maxlength="254" placeholder="Enter confirmation email address" />');
    $assert_session->responseContains('<div id="edit-email-confirm-advanced-mail-2--description" class="webform-element-description">Please make sure to review your confirmation email address</div>');

    // Check flexbox.
    $assert_session->responseContains('<div data-drupal-selector="edit-email-confirm-flexbox-flexbox" class="webform-flexbox js-webform-flexbox js-form-wrapper form-wrapper" id="edit-email-confirm-flexbox-flexbox"><div class="webform-flex webform-flex--1"><div class="webform-flex--container">');

    // Check inline title.
    $assert_session->responseContains('<fieldset id="edit-email-confirm-inline" class="webform-email-confirm--wrapper fieldgroup form-composite webform-composite-hidden-title js-webform-type-webform-email-confirm webform-type-webform-email-confirm js-form-item form-item js-form-wrapper form-wrapper">');
    $assert_session->responseContains('<div class="webform-element--title-inline js-webform-type-email webform-type-email js-form-item form-item form-type-email js-form-type-email form-item-email-confirm-inline-mail-1 js-form-item-email-confirm-inline-mail-1">');
    $assert_session->responseContains('<div class="webform-element--title-inline js-webform-type-email webform-type-email js-form-item form-item form-type-email js-form-type-email form-item-email-confirm-inline-mail-2 js-form-item-email-confirm-inline-mail-2">');

    // Check flexbox submit.
    $this->drupalGet('/webform/test_element_email_confirm');
    $edit = [
      'email_confirm_flexbox[mail_1]' => 'example01@example.com',
      'email_confirm_flexbox[mail_2]' => 'example02@example.com',
    ];
    $this->submitForm($edit, 'Submit');
    $assert_session->responseContains('The specified email addresses do not match.');

    $this->drupalGet('/webform/test_element_email_confirm');
    $edit = [
      'email_confirm_flexbox[mail_1]' => 'example@example.com',
      'email_confirm_flexbox[mail_2]' => 'example@example.com',
    ];
    $this->submitForm($edit, 'Submit');
    $assert_session->responseContains("email_confirm_basic: ''
email_confirm_advanced: ''
email_confirm_pattern: ''
email_confirm_required: example@example.com
email_confirm_flexbox: example@example.com");

    // Check email confirm invalid email addresses.
    $this->drupalGet('/webform/test_element_email_confirm');
    $edit = [
      'email_confirm_advanced[mail_1]' => 'Not a valid email address',
      'email_confirm_advanced[mail_2]' => 'Not a valid email address, again',
    ];
    $this->submitForm($edit, 'Submit');
    $assert_session->responseContains('The email address <em class="placeholder">Not a valid email address</em> is not valid.');
    $assert_session->responseContains('The email address <em class="placeholder">Not a valid email address, again</em> is not valid.');

    // Check email confirm non-matching email addresses.
    $this->drupalGet('/webform/test_element_email_confirm');
    $edit = [
      'email_confirm_advanced[mail_1]' => 'example01@example.com',
      'email_confirm_advanced[mail_2]' => 'example02@example.com',
    ];
    $this->submitForm($edit, 'Submit');
    $assert_session->responseContains('The specified email addresses do not match.');

    // Check email confirm matching email addresses.
    $this->drupalGet('/webform/test_element_email_confirm');
    $edit = [
      'email_confirm_advanced[mail_1]' => 'example@example.com',
      'email_confirm_advanced[mail_2]' => 'example@example.com',
    ];
    $this->submitForm($edit, 'Submit');
    $assert_session->responseNotContains('<li class="messages__item">The specified email addresses do not match.</li>');
    $assert_session->responseContains('email_confirm_advanced: example@example.com');

    // Check email confirm empty confirm email address.
    $this->drupalGet('/webform/test_element_email_confirm');
    $edit = [
      'email_confirm_advanced[mail_1]' => '',
      'email_confirm_advanced[mail_2]' => '',
    ];
    $this->submitForm($edit, 'Submit');
    $assert_session->responseNotContains('<li class="messages__item">Confirm Email field is required.</li>');
  }

  /**
   * Tests that unsafe confirmation properties are rejected and removed.
   */
  public function testUntrustedConfirmPropertiesAreRejected(): void {
    $builder = $this->drupalCreateUser([
      'access content',
      'access webform overview',
      'create webform',
      'edit own webform',
      'edit webform source',
    ]);
    $this->drupalLogin($builder);

    $this->drupalGet('/admin/structure/webform/add');
    $this->submitForm([
      'id' => 'test_email_confirm_composite',
      'title' => 'Test email confirm composite',
    ], 'Save');

    $this->drupalGet('/admin/structure/webform/manage/test_email_confirm_composite/element/add/webform_custom_composite');
    $this->submitForm([
      'key' => 'composite',
      'properties[element][elements][items][0][key]' => 'email_confirm',
      'properties[element][elements][items][0][type]' => 'webform_email_confirm',
      'properties[element][elements][items][0][title]' => 'Email confirmation',
      'title' => 'Composite',
    ], 'Save');

    $this->drupalGet('/admin/structure/webform/manage/test_email_confirm_composite/element/composite/edit');
    $this->assertSession()->statusCodeEquals(200);

    $field = 'properties[element][elements][items][0][custom]';
    $custom = $this->getSession()->getPage()->findField($field);
    $this->assertNotNull($custom);
    $custom->setValue("confirm__placeholder: 'Repeat email'\n");
    $this->submitForm([], 'Save');

    $webform = Webform::load('test_email_confirm_composite');
    $elements = $webform->getElementsDecoded();
    $this->assertSame('Repeat email', $elements['composite']['#element']['email_confirm']['#confirm__placeholder']);

    $this->drupalGet('/admin/structure/webform/manage/test_email_confirm_composite/element/composite/edit');
    $custom = $this->getSession()->getPage()->findField($field);
    $this->assertNotNull($custom);
    $custom->setValue("confirm__machine_name:\n  exists: untrusted_callback\nconfirm__webform_plugin_id: textfield\nconfirm__propsAlter: [untrusted_callback]\nconfirm__slotsAlter: [untrusted_callback]\n");
    $this->submitForm([], 'Save');
    $this->assertSession()->pageTextContains('Element contains ignored/unsupported properties');

    $webform = Webform::load('test_email_confirm_composite');
    $elements = $webform->getElementsDecoded();
    $this->assertSame('Repeat email', $elements['composite']['#element']['email_confirm']['#confirm__placeholder']);

    // Existing configuration is filtered when the webform is initialized.
    $elements['composite']['#element']['email_confirm'] += [
      '#confirm__machine_name' => ['exists' => 'untrusted_callback'],
      '#confirm__webform_plugin_id' => 'textfield',
      '#confirm__propsAlter' => ['untrusted_callback'],
      '#confirm__slotsAlter' => ['untrusted_callback'],
    ];
    $webform->setElements($elements);
    $webform->save();
    $this->assertArrayHasKey('#confirm__machine_name', $webform->getElementsDecoded()['composite']['#element']['email_confirm']);
    $initialized = $webform->getElementsInitialized();
    $this->assertSame('webform_custom_composite', $initialized['composite']['#webform_plugin_id']);
    $email_confirm = $initialized['composite']['#element']['email_confirm'];
    $this->assertSame('Repeat email', $email_confirm['#confirm__placeholder']);
    foreach (['machine_name', 'webform_plugin_id', 'propsAlter', 'slotsAlter'] as $property) {
      $this->assertArrayNotHasKey("#confirm__$property", $email_confirm);
    }

    $this->drupalLogout();
    $this->drupalGet('/webform/test_email_confirm_composite');
    $this->assertSession()->statusCodeEquals(200);
  }

}
