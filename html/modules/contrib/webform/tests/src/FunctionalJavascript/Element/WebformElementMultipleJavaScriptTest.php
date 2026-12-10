<?php

namespace Drupal\Tests\webform\FunctionalJavascript\Element;

use Drupal\Tests\webform\FunctionalJavascript\WebformWebDriverTestBase;
use Drupal\webform\Entity\Webform;

/**
 * Tests multiple element row operations and access through AJAX rebuilds.
 *
 * @group webform_javascript
 */
class WebformElementMultipleJavaScriptTest extends WebformWebDriverTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $testWebforms = ['test_element_multiple'];

  /**
   * Checks edited and protected values survive AJAX add, insert, remove and sort.
   */
  public function testMultipleAjax(): void {
    $key = 'webform_multiple_elements_hidden_table';
    $webform = Webform::load('test_element_multiple');
    $this->drupalGet($webform->toUrl());
    $page = $this->getSession()->getPage();
    $this->assertProtectedInputsAbsent($key);
    $page->fillField($key . '[items][0][first_name]', 'John edited');

    // Insert after the first existing row, keeping Jane's values with Jane.
    $page->pressButton($key . '_table_add_0');
    $this->assertSession()->assertWaitOnAjaxRequest();
    $this->assertSession()->fieldValueEquals($key . '[items][0][first_name]', 'John edited');
    $this->assertSession()->fieldValueEquals($key . '[items][1][first_name]', '');
    $this->assertSession()->fieldValueEquals($key . '[items][2][first_name]', 'Jane');
    $page->fillField($key . '[items][1][first_name]', 'Inserted');
    $page->pressButton($key . '_table_remove_3');
    $this->assertSession()->assertWaitOnAjaxRequest();
    $this->assertSession()->fieldNotExists($key . '[items][3][first_name]');

    // Append, populate, then remove an original row rather than only blank rows.
    $page->pressButton($key . '_table_add');
    $this->assertSession()->assertWaitOnAjaxRequest();
    $this->assertSession()->fieldValueEquals($key . '[items][3][first_name]', '');
    $page->fillField($key . '[items][3][first_name]', 'Appended');
    $page->pressButton($key . '_table_remove_0');
    $this->assertSession()->assertWaitOnAjaxRequest();
    $this->assertSession()->fieldValueEquals($key . '[items][0][first_name]', 'Inserted');
    $this->assertSession()->fieldValueEquals($key . '[items][1][first_name]', 'Jane');
    $this->assertSession()->fieldValueEquals($key . '[items][2][first_name]', 'Appended');
    $this->assertProtectedInputsAbsent($key);

    // Table weights are the submitted ordering contract used by tabledrag.
    $widget = $page->find('css', '#' . $key . '_table');
    if ($toggle = $widget->findButton('Show row weights')) {
      $toggle->press();
    }
    $page->fillField($key . '[items][0][weight]', '2');
    $page->fillField($key . '[items][1][weight]', '0');
    $page->fillField($key . '[items][2][weight]', '1');

    // Force two more AJAX rebuilds after changing weights before final submit.
    $page->pressButton($key . '_table_add');
    $this->assertSession()->assertWaitOnAjaxRequest();
    $page->pressButton($key . '_table_remove_3');
    $this->assertSession()->assertWaitOnAjaxRequest();
    $this->assertProtectedInputsAbsent($key);
    $page->pressButton('Submit');
    $message = $this->assertSession()->waitForElement('css', '[data-drupal-messages] [aria-label="Warning message"]');
    $this->assertNotNull($message);
    $this->assertTrue($message->isVisible());
    $this->assertStringContainsString('Submitted values are:', $message->getText());
    // Assert the displayed YAML message, preserving whitespace inside <pre>.
    $this->assertStringContainsString("webform_multiple_elements_hidden_table:
  - first_name: Jane
    id: jane
    last_name: Doe
  - first_name: Appended
    id: ''
    last_name: ''
  - first_name: Inserted
    id: ''
    last_name: ''", html_entity_decode($message->find('css', 'pre')->getHtml()));
  }

  /**
   * Checks that adding again preserves a newly added item's sorted position.
   */
  public function testMultipleDefaultOrder(): void {
    $key = 'webform_multiple_default';
    $this->drupalGet('/webform/test_element_multiple');
    $page = $this->getSession()->getPage();
    $page->fillField($key . '[items][3][_item_]', 'Four');
    $page->pressButton($key . '_table_add');
    $this->assertSession()->assertWaitOnAjaxRequest();
    $widget = $page->find('css', '#' . $key . '_table');
    if ($toggle = $widget->findButton('Show row weights')) {
      $toggle->press();
    }

    // Move the newly populated fourth row above the original first row.
    foreach ([1, 2, 3, 0, 4] as $index => $weight) {
      $page->fillField($key . '[items][' . $index . '][weight]', (string) $weight);
    }
    $page->pressButton($key . '_table_add');

    // Check that the AJAX rebuild keeps the submitted order immediately.
    $this->assertSession()->assertWaitOnAjaxRequest();
    foreach (['Four', 'One', 'Two', 'Three'] as $index => $value) {
      $this->assertSession()->fieldValueEquals($key . '[items][' . $index . '][_item_]', $value);
    }
    $page->pressButton($key . '_table_add_0');

    // Check that insertion happens after the moved row, not its former index.
    $this->assertSession()->assertWaitOnAjaxRequest();
    $this->assertSession()->fieldValueEquals($key . '[items][0][_item_]', 'Four');
    $this->assertSession()->fieldValueEquals($key . '[items][1][_item_]', '');
    $this->assertSession()->fieldValueEquals($key . '[items][2][_item_]', 'One');
    $page->fillField($key . '[items][1][_item_]', 'Inserted');
    $page->pressButton($key . '_table_remove_2');

    // Check that removing an original row preserves the moved and inserted rows.
    $this->assertSession()->assertWaitOnAjaxRequest();
    foreach (['Four', 'Inserted', 'Two', 'Three'] as $index => $value) {
      $this->assertSession()->fieldValueEquals($key . '[items][' . $index . '][_item_]', $value);
    }
    $page->pressButton('Submit');
    $message = $this->assertSession()->waitForElement('css', '[data-drupal-messages] [aria-label="Warning message"]');

    // Check that final submitted YAML has the same order as the rebuilt widget.
    $this->assertNotNull($message);
    $this->assertStringContainsString("webform_multiple_default:
  - Four
  - Inserted
  - Two
  - Three", html_entity_decode($message->find('css', 'pre')->getHtml()));
  }

  /**
   * Checks that keyed AJAX rows keep empty keys until the user supplies them.
   */
  public function testMultipleKeyDefaults(): void {
    $key = 'webform_multiple_key';
    $this->drupalGet('/webform/test_element_multiple');
    $page = $this->getSession()->getPage();
    $page->pressButton($key . '_table_add');

    // Check that append preserves associative keys and leaves the new key blank.
    $this->assertSession()->assertWaitOnAjaxRequest();
    $this->assertSession()->fieldValueEquals($key . '[items][0][value]', 'one');
    $this->assertSession()->fieldValueEquals($key . '[items][1][value]', 'two');
    $this->assertSession()->fieldValueEquals($key . '[items][3][value]', '');
    $page->pressButton($key . '_table_add_0');

    // Check that insertion also creates a blank key, not a numeric row index.
    $this->assertSession()->assertWaitOnAjaxRequest();
    $this->assertSession()->fieldValueEquals($key . '[items][1][value]', '');
    $this->assertSession()->fieldValueEquals($key . '[items][2][value]', 'two');
    $widget = $page->find('css', '#' . $key . '_table');
    if ($toggle = $widget->findButton('Show row weights')) {
      $toggle->press();
    }
    $page->fillField($key . '[items][0][weight]', '2');
    $page->fillField($key . '[items][2][weight]', '0');
    $page->pressButton($key . '_table_add');

    // Check that sorting and another append keep empty and original keys distinct.
    $this->assertSession()->assertWaitOnAjaxRequest();
    $this->assertSession()->fieldValueEquals($key . '[items][0][value]', 'two');
    $this->assertSession()->fieldValueEquals($key . '[items][2][value]', 'one');
    foreach ([1, 3, 4, 5] as $index) {
      $this->assertSession()->fieldValueEquals($key . '[items][' . $index . '][value]', '');
    }
    $page->pressButton('Submit');
    $message = $this->assertSession()->waitForElement('css', '[data-drupal-messages] [aria-label="Warning message"]');

    // Check that displayed YAML contains only the two original keys, in order.
    $this->assertNotNull($message);
    $this->assertStringContainsString("webform_multiple_key:
  two:
    text: Two
    score: '2'
  one:
    text: One
    score: '1'", html_entity_decode($message->find('css', 'pre')->getHtml()));
  }

  /**
   * Checks denied and value fields are never converted to rendered hidden input.
   */
  protected function assertProtectedInputsAbsent(string $key): void {
    foreach (['id', 'last_name'] as $name) {
      $this->assertSession()->elementNotExists('css', '#' . $key . '_table input[name$="[' . $name . ']"]');
    }
  }

}
