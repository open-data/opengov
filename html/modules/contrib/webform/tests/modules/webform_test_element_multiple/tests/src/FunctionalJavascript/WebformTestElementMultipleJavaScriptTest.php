<?php

namespace Drupal\Tests\webform_test_element_multiple\FunctionalJavascript;

use Drupal\FunctionalJavascriptTests\WebDriverTestBase;

/**
 * Captures multiple element values across AJAX operations.
 *
 * @group webform
 * @group webform_test_element_multiple
 */
class WebformTestElementMultipleJavaScriptTest extends WebDriverTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['webform_test_element_multiple'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Compares AJAX add and remove with ordinary final submission.
   */
  public function testDiagnosticAjax(): void {
    $this->drupalLogin($this->drupalCreateUser(['administer webform']));
    foreach (['hidden', 'access', 'value'] as $mode) {
      $this->drupalGet('/webform_test_element_multiple', ['query' => ['mode' => $mode]]);

      // Each mode starts with original rows, not the previous saved submission.
      $this->getSession()->getPage()->pressButton('Reset');

      // Check that the normal Reset redirect finishes before editing the form.
      $this->assertNotEmpty($this->assertSession()->waitForText('Saved diagnostic values have been cleared.'));
      $page = $this->getSession()->getPage();
      $page->fillField('multiple[items][0][label]', 'Alpha edited');

      // Append a blank row while the original first row has an unsaved edit.
      $page->pressButton('multiple_table_add');

      // Check that AJAX refreshed the trace without discarding the visible edit.
      $this->assertSession()->assertWaitOnAjaxRequest();
      $this->assertStringContainsString('ajax response', $this->traceText());
      $this->assertSession()->fieldValueEquals('multiple[items][0][label]', 'Alpha edited');

      // Remove the appended blank row without changing the original two rows.
      $page->pressButton('multiple_table_remove_2');

      // Check that the removal callback refreshed diagnostics and removed the row.
      $this->assertSession()->assertWaitOnAjaxRequest();
      $this->assertStringContainsString('ajax response', $this->traceText());
      $this->assertSession()->fieldNotExists('multiple[items][2][label]');

      // Reverse row weights, the values that tabledrag would submit on sorting.
      if ($toggle = $page->findButton('Show row weights')) {
        $toggle->press();
      }
      $page->fillField('multiple[items][0][weight]', '1');
      $page->fillField('multiple[items][1][weight]', '0');
      $page->pressButton('Submit diagnostics');

      // Check that the normal submit completes before inspecting its trace.
      $this->assertTrue($page->waitFor(10, function () {
        return str_contains($this->traceText(), '"stage": "submit"');
      }));
      $trace = json_decode($this->traceText(), TRUE);

      // Check that submitting rebuilds the diagnostic form.
      $this->assertContains('rebuild', array_column($trace, 'stage'));
      $submit = array_values(array_filter($trace, fn($entry) => $entry['stage'] === 'submit'))[0];

      // Check that sorting moves Beta and its own marker together.
      $this->assertSame('Beta', $submit['values']['multiple'][0]['label']);
      $this->assertSame('marker-beta', $submit['values']['multiple'][0]['marker'], $mode);

      // The immediate rebuild must show the same sorted order as submission.
      $this->assertSession()->fieldValueEquals('multiple[items][0][label]', 'Beta');
      $this->assertSession()->fieldValueEquals('multiple[items][1][label]', 'Alpha edited');

      // Insert after Alpha using its current input index. The AJAX handler must
      // apply the submitted weights before it reindexes the rebuilt rows.
      $page->pressButton('multiple_table_add_1');

      // Check that the rebuilt rows keep Beta first and insert after Alpha.
      $this->assertSession()->assertWaitOnAjaxRequest();
      $this->assertSession()->fieldValueEquals('multiple[items][0][label]', 'Beta');
      $this->assertSession()->fieldValueEquals('multiple[items][1][label]', 'Alpha edited');
      $this->assertSession()->fieldValueEquals('multiple[items][2][label]', '');
      $page->pressButton('multiple_table_remove_1');

      // Check that removing Alpha preserves Beta's sorted position.
      $this->assertSession()->assertWaitOnAjaxRequest();
      $this->assertSession()->fieldValueEquals('multiple[items][0][label]', 'Beta');

      // Populate the inserted row without assigning it an existing row's marker.
      $page->fillField('multiple[items][1][label]', 'New row');
      $page->pressButton('Submit diagnostics');

      // Check that the latest submission contains the newly populated row.
      $this->assertTrue($page->waitFor(10, function () {
        $trace = json_decode($this->traceText(), TRUE);
        $submits = array_values(array_filter($trace, fn($entry) => $entry['stage'] === 'submit'));
        $last = end($submits);
        return $last && in_array('New row', array_column($last['values']['multiple'], 'label'), TRUE);
      }));
      $trace = json_decode($this->traceText(), TRUE);
      $submits = array_values(array_filter($trace, fn($entry) => $entry['stage'] === 'submit'));
      $values = end($submits)['values'];
      $beta = array_values(array_filter($values['multiple'], fn($row) => $row['label'] === 'Beta'))[0];
      $new = array_values(array_filter($values['multiple'], fn($row) => $row['label'] === 'New row'))[0];

      // Check that the surviving original row retains its own protected marker.
      $this->assertSame('marker-beta', $beta['marker']);

      // Check that the inserted row never inherits the removed row's marker.
      $this->assertEmpty($new['marker']);

    }
  }

  /**
   * Reads the raw trace even when its optional details widget is collapsed.
   */
  protected function traceText(): string {
    $html = $this->getSession()->getPage()->find('css', '#multiple-debug-trace')?->getHtml() ?? '[]';
    return html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
  }

}
