<?php

namespace Drupal\Tests\webform\Functional\Handler;

use Drupal\Tests\webform\Functional\WebformBrowserTestBase;

/**
 * Tests access to custom settings in the settings handler.
 *
 * @group webform
 */
class WebformHandlerSettingsAccessTest extends WebformBrowserTestBase {

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['webform', 'webform_ui'];

  /**
   * Tests that a builder cannot add arbitrary form attributes.
   */
  public function testCustomSettingsAccess(): void {
    $assert_session = $this->assertSession();
    $builder = $this->drupalCreateUser([
      'create webform',
      'edit own webform',
    ]);

    $this->drupalLogin($builder);
    $this->drupalGet('/admin/structure/webform/add');
    $this->submitForm(['id' => 'settings_access', 'title' => 'Settings access'], 'Save');

    // A builder can add the handler for ordinary settings.
    $this->drupalGet('/admin/structure/webform/manage/settings_access/handlers/add/settings');
    $assert_session->statusCodeEquals(200);
    $this->submitForm(['handler_id' => 'settings'], 'Save');
    $assert_session->responseContains('The webform handler was successfully added.');

    $this->drupalGet('/admin/structure/webform/manage/settings_access/handlers/settings/edit');
    $assert_session->statusCodeEquals(200);
    $assert_session->fieldNotExists('settings[custom]');

    // A forged custom setting must not change attributes on the public form.
    $submit_xpath = $assert_session->buttonExists('Save')->getXpath();
    /** @var \Behat\Mink\Driver\BrowserKitDriver<object, object> $driver */
    $driver = $this->getSession()->getDriver();
    $client = $driver->getClient();
    $form = $client->getCrawler()->filterXPath($submit_xpath)->form();
    $post = $form->getPhpValues();
    $post['settings']['custom'] = "form_attributes:\n  data-settings-access: unsafe-marker\n";
    $client->request($form->getMethod(), $form->getUri(), $post);

    $this->drupalLogout();
    $this->drupalGet('/webform/settings_access');
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains('data-settings-access="unsafe-marker"');

    // A source editor may set custom settings.
    $source_editor = $this->drupalCreateUser([
      'edit any webform',
      'edit webform source',
    ]);
    $this->drupalLogin($source_editor);
    $this->drupalGet('/admin/structure/webform/manage/settings_access/handlers/settings/edit');
    $assert_session->fieldExists('settings[custom]');
    $this->submitForm([
      'settings[custom]' => "form_attributes:\n  data-existing-setting: preserved\n",
    ], 'Save');

    // Editing ordinary handler settings must retain existing custom settings.
    $this->drupalLogin($builder);
    $this->drupalGet('/admin/structure/webform/manage/settings_access/handlers/settings/edit');
    $assert_session->fieldNotExists('settings[custom]');
    $this->submitForm([], 'Save');

    $this->drupalLogout();
    $this->drupalGet('/webform/settings_access');
    $assert_session->responseContains('data-existing-setting="preserved"');
  }

}
