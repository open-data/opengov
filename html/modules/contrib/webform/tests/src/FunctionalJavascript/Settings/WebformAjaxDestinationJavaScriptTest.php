<?php

namespace Drupal\Tests\webform\FunctionalJavascript\Settings;

use Drupal\Component\Serialization\Json;
use Drupal\Tests\webform\FunctionalJavascript\WebformWebDriverTestBase;
use Drupal\webform\Entity\Webform;

/**
 * Tests Ajax destination validation.
 *
 * @group webform_javascript
 */
class WebformAjaxDestinationJavaScriptTest extends WebformWebDriverTestBase {

  /**
   * Tests that Ajax destinations cannot execute JavaScript.
   */
  public function testAjaxDestinationJavaScript(): void {
    $assert_session = $this->assertSession();
    $webform = Webform::create([
      'id' => 'test_ajax_destination',
      'title' => 'Test Ajax destination',
      'elements' => "textfield:\n  '#type': textfield",
    ]);
    $webform->save();
    $destination_path = base_path() . 'webform/test_ajax_destination';
    $wait_for_destination = sprintf(
      'window.location.pathname === %s && window.location.search === ""',
      Json::encode($destination_path)
    );

    // Check that an unsafe destination is not executed.
    $this->drupalGet('/webform/test_ajax_destination', [
      'query' => [
        '_webform_dialog' => 1,
        'destination' => 'javascript:void(window.webformDestinationExecuted=true)',
      ],
    ]);
    $this->getSession()->executeScript('window.webformDestinationExecuted = false');
    $this->submitForm(['textfield' => 'blocked'], 'Submit');
    $this->assertNotNull($assert_session->waitForElement('css', '.webform-confirmation'));
    $this->assertFalse((bool) $this->getSession()->evaluateScript(
      'window.webformDestinationExecuted === true'
    ));
    $assert_session->addressEquals('/webform/test_ajax_destination/confirmation');

    // Check that an external destination does not navigate away from the site.
    $this->drupalGet('/webform/test_ajax_destination', [
      'query' => [
        '_webform_dialog' => 1,
        'destination' => ' //example.invalid/elsewhere',
      ],
    ]);
    $this->submitForm(['textfield' => 'blocked external'], 'Submit');
    $this->assertNotNull($assert_session->waitForElement('css', '.webform-confirmation'));
    $assert_session->addressEquals('/webform/test_ajax_destination/confirmation');

    // Check that a legitimate internal destination is followed.
    $this->drupalGet('/webform/test_ajax_destination', [
      'query' => [
        '_webform_dialog' => 1,
        'destination' => $destination_path,
      ],
    ]);
    $this->submitForm(['textfield' => 'allowed'], 'Submit');
    $this->assertTrue((bool) $this->getSession()->wait(10000, $wait_for_destination));
    $assert_session->addressEquals($webform->toUrl());

    // Drupal destinations also support relative paths.
    $this->drupalGet('/webform/test_ajax_destination', [
      'query' => [
        '_webform_dialog' => 1,
        'destination' => 'webform/test_ajax_destination',
      ],
    ]);
    $this->submitForm(['textfield' => 'allowed relative'], 'Submit');
    $this->assertTrue((bool) $this->getSession()->wait(10000, $wait_for_destination));
    $assert_session->addressEquals($webform->toUrl());

    // A URL configured by the webform builder may point to an external site.
    $webform->setSetting('ajax', TRUE);
    $webform->setSetting('confirmation_type', 'url');
    $webform->setSetting('confirmation_url', 'https://example.invalid/confirmation');
    $webform->setSetting('confirmation_exclude_token', TRUE);
    $webform->save();
    $this->drupalGet('/webform/test_ajax_destination');
    $this->getSession()->executeScript(<<<'JS'
window.webformRedirectUrl = null;
Drupal.AjaxCommands.prototype.redirect = function (ajax, response) {
  window.webformRedirectUrl = response.url;
};
JS
    );
    $this->submitForm(['textfield' => 'configured external'], 'Submit');
    $assert_session->assertWaitOnAjaxRequest();
    $this->assertSame(
      'https://example.invalid/confirmation',
      $this->getSession()->evaluateScript('window.webformRedirectUrl')
    );
  }

}
