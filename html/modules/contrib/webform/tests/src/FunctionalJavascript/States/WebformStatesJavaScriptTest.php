<?php

namespace Drupal\Tests\webform\FunctionalJavascript\States;

use Behat\Mink\Element\DocumentElement;
use Drupal\Component\Serialization\Json;
use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\webform\FunctionalJavascript\WebformWebDriverTestBase;
use Drupal\webform\Entity\Webform;
use Drupal\webform\WebformInterface;

/**
 * Tests Webform's client-side states selector handling.
 *
 * @group webform_javascript
 */
class WebformStatesJavaScriptTest extends WebformWebDriverTestBase {

  /**
   * Tests that stored HTML selectors cannot execute in client-side states.
   */
  public function testHtmlSelectors(): void {
    $unsafe_selector = '<img src=x onerror="window.webformStatesSelectorExecuted = true">';
    $page = $this->openWebformWithSelector($unsafe_selector, 'test_states_html_selector');

    // Check that the HTML selector cannot create an element or run its handler.
    $this->assertFalse($this->getSession()->wait(1000, 'window.webformStatesSelectorExecuted === true'));

    // Check that valid states still work alongside the HTML selector.
    $this->assertFalse($page->findField('edit-valid')->isVisible());
    $page->checkField('edit-source');
    $this->assertTrue($page->findField('edit-valid')->isVisible());

    $trailing_selector = ' ' . $unsafe_selector . ' trailing text';
    $page = $this->openWebformWithSelector($trailing_selector, 'test_states_html_trailing');

    // Check that HTML with leading whitespace and trailing text is blocked.
    $this->assertFalse($this->getSession()->wait(1000, 'window.webformStatesSelectorExecuted === true'));
    $this->assertFalse($page->findField('edit-valid')->isVisible());
    $page->checkField('edit-source');
    $this->assertTrue($page->findField('edit-valid')->isVisible());
  }

  /**
   * Opens a webform with an HTML selector already stored in its states.
   */
  protected function openWebformWithSelector(string $selector, string $id): DocumentElement {
    $elements = [
      'source' => [
        '#type' => 'checkbox',
        '#title' => 'Source',
      ],
      'unsafe' => [
        '#type' => 'textfield',
        '#title' => 'Unsafe',
        '#states' => ['visible' => [$selector => ['filled' => TRUE]]],
      ],
      'valid' => [
        '#type' => 'textfield',
        '#title' => 'Valid',
        '#states' => ['visible' => [':input[name="source"]' => ['checked' => TRUE]]],
      ],
    ];
    $webform = Webform::create([
      'id' => $id,
      'title' => 'HTML states selectors',
      'status' => WebformInterface::STATUS_OPEN,
      'elements' => Yaml::encode($elements),
    ]);
    $webform->save();

    // Check that the HTML selector remains stored in the existing form.
    $this->assertArrayHasKey($selector, $webform->getElement('unsafe')['#states']['visible']);

    $this->drupalGet('/webform/' . $webform->id());
    $page = $this->getSession()->getPage();
    $unsafe = $page->findField('edit-unsafe');

    // Check that the HTML selector reaches the browser's states settings.
    $this->assertNotNull($unsafe);
    $this->assertNotNull($page->findField('edit-valid'));
    $states = Json::decode($unsafe->getAttribute('data-drupal-states'));
    $this->assertArrayHasKey($selector, $states['visible']);
    return $page;
  }

}
