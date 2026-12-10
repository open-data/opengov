<?php

namespace Drupal\Tests\webform_test_element_multiple\Functional;

use Behat\Mink\Driver\BrowserKitDriver;
use Drupal\Component\Serialization\Yaml;
use Drupal\file\Entity\File;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\TestFileCreationTrait;

/**
 * Captures multiple element diagnostics without changing production behavior.
 *
 * @group webform
 * @group webform_test_element_multiple
 */
class WebformTestElementMultipleTest extends BrowserTestBase {

  use TestFileCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['webform_test_element_multiple'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Checks submission, forged input, reset, and file upload across row rebuilds.
   */
  public function testMultipleDiagnostics(): void {
    $this->drupalGet('/webform_test_element_multiple');

    // Check that anonymous visitors cannot access the diagnostic form.
    $this->assertSession()->statusCodeEquals(403);
    $this->drupalLogin($this->drupalCreateUser(['administer webform']));
    $this->drupalGet('/webform_test_element_multiple');

    // Check that the default mode exposes the marker and links to other modes.
    $this->assertSession()->fieldValueEquals('multiple[items][0][marker]', 'marker-alpha');
    $this->assertSession()->linkByHrefExists('/webform_test_element_multiple?mode=access');

    // Exercise each marker definition through the same ordinary submit path.
    foreach (['visible', 'hidden', 'access', 'value'] as $mode) {
      $this->drupalGet('/webform_test_element_multiple', ['query' => ['mode' => $mode]]);
      $initial = json_decode($this->getSession()->getPage()->find('css', '#multiple-debug-trace')->getText(), TRUE);
      $resolved = array_values(array_filter($initial, fn($entry) => $entry['stage'] === 'after build'))[0];

      // Check that core resolves the original marker before validation runs.
      $this->assertSame('marker-alpha', $resolved['rows'][0]['#value']);
      if (in_array($mode, ['access', 'value'], TRUE)) {

        // Check that protected markers are not exposed as editable fields.
        $this->assertSession()->fieldNotExists('multiple[items][0][_hidden_][marker]');
      }

      // Change only the label; marker preservation must not require posted input.
      $this->submitForm(['multiple[items][0][label]' => 'Alpha edited'], 'Submit diagnostics');
      $trace = json_decode($this->getSession()->getPage()->find('css', '#multiple-debug-trace')->getText(), TRUE);
      $submit = array_values(array_filter($trace, fn($entry) => $entry['stage'] === 'submit'))[0];

      // Check that visible input reaches the submit callback.
      $this->assertSame('Alpha edited', $submit['values']['multiple'][0]['label']);

      // Check that the marker survives, including modes with no marker input.
      $expected = 'marker-alpha';
      $this->assertSame($expected, $submit['values']['multiple'][0]['marker'], $mode);
    }

    // Clear the previous submissions before testing supplied input.
    $this->submitForm([], 'Reset');

    // Demonstrate whether supplied markers influence inaccessible children.
    foreach (['access', 'value'] as $mode) {
      $this->drupalGet('/webform_test_element_multiple', ['query' => ['mode' => $mode]]);
      $page = $this->getSession()->getPage();

      // Keep the form metadata so this exercises normal browser access checks.
      $input = [];
      foreach (['form_id', 'form_build_id', 'form_token'] as $key) {
        $input[$key] = $page->find('css', 'input[name="' . $key . '"]')->getValue();
      }
      $input['op'] = 'Submit diagnostics';

      // Supply both marker paths and a row the server never built.
      $input['multiple']['items'] = [
        ['label' => 'Alpha', 'weight' => 0, 'marker' => 'client-marker', '_hidden_' => ['marker' => 'client-marker']],
        ['label' => 'Beta', 'weight' => 1],
        99 => ['label' => 'Forged row', '_hidden_' => ['marker' => 'client-marker']],
      ];
      $driver = $this->getSession()->getDriver();

      // Check that the driver supports posting fields absent from rendered HTML.
      $this->assertInstanceOf(BrowserKitDriver::class, $driver);

      // Bypass field-filling helpers to send the deliberately supplied values.
      $driver->getClient()->request('POST', $this->getSession()->getCurrentUrl(), $input);
      $trace = json_decode($this->getSession()->getPage()->find('css', '#multiple-debug-trace')->getText(), TRUE);
      $submit = array_values(array_filter($trace, fn($entry) => $entry['stage'] === 'submit'))[0];

      // Check that client markers cannot replace protected server values.
      $this->assertSame('marker-alpha', $submit['values']['multiple'][0]['marker']);

      // Check that the extra client-supplied row is not accepted.
      $this->assertCount(2, $submit['values']['multiple']);
    }

    // Start the saved-defaults scenario with the original rows.
    $this->submitForm([], 'Reset');
    $this->drupalGet('/webform_test_element_multiple');

    // Save values that differ from the built-in defaults.
    $this->submitForm([
      'multiple[items][0][label]' => 'Saved label',
      'multiple[items][0][marker]' => 'saved-marker',
    ], 'Submit diagnostics');
    $this->drupalGet('/webform_test_element_multiple');

    // Check that a fresh request loads State rather than the original defaults.
    $this->assertSession()->fieldValueEquals('multiple[items][0][label]', 'Saved label');
    $this->assertSession()->fieldValueEquals('multiple[items][0][marker]', 'saved-marker');

    // Reset from another mode to exercise shared State and mode preservation.
    $this->drupalGet('/webform_test_element_multiple', ['query' => ['mode' => 'access']]);
    $this->submitForm([], 'Reset');

    // Check that Reset confirms the deletion and keeps the selected mode.
    $this->assertSession()->pageTextContains('Saved diagnostic values have been cleared.');
    $this->assertSession()->addressEquals('/webform_test_element_multiple?mode=access');
    $this->drupalGet('/webform_test_element_multiple');

    // Check that another fresh request restores both original row values.
    $this->assertSession()->fieldValueEquals('multiple[items][0][label]', 'Alpha');
    $this->assertSession()->fieldValueEquals('multiple[items][0][marker]', 'marker-alpha');
    $state = \Drupal::state();

    // Discard the test process cache before reading State changed by HTTP.
    $state->resetCache();

    // Check that Reset deleted the State entry, rather than only hiding it.
    $this->assertNull($state->get('webform_test_element_multiple.submitted_values'));

    // Upload a file while adding rows, then submit its retained file ID.
    $file = $this->getTestFiles('text')[0];
    $this->submitForm([
      'files[multiple_items_0_attachment]' => \Drupal::service('file_system')->realpath($file->uri),
    ], 'multiple_table_add');
    $this->assertSession()->pageTextContains($file->filename);

    $this->submitForm([], 'multiple_table_add');
    $this->assertSession()->pageTextContains($file->filename);

    $this->submitForm([], 'Submit diagnostics');
    $trace = json_decode($this->getSession()->getPage()->find('css', '#multiple-debug-trace')->getText(), TRUE);
    $submissions = array_values(array_filter($trace, fn($entry) => $entry['stage'] === 'submit'));
    $this->assertNotEmpty($submissions);
    $fid = end($submissions)['values']['multiple'][0]['attachment'];
    $this->assertGreaterThan(0, $fid);
    $this->assertSame($file->filename, File::load($fid)->getFilename());
  }

  /**
   * Checks that a sorted submission and its immediate rebuild show the same rows.
   */
  public function testSortedSubmitRebuild(): void {
    $this->drupalLogin($this->drupalCreateUser(['administer webform']));

    foreach (['visible', 'access', 'value'] as $mode) {
      $this->drupalGet('/webform_test_element_multiple', ['query' => ['mode' => $mode]]);
      $this->submitForm([], 'Reset');
      $this->drupalGet('/webform_test_element_multiple', ['query' => ['mode' => $mode]]);

      // Submitted weights put Beta before Alpha without changing either marker.
      $this->submitForm([
        'multiple[items][0][weight]' => '1',
        'multiple[items][1][weight]' => '0',
      ], 'Submit diagnostics');

      $trace = json_decode($this->getSession()->getPage()->find('css', '#multiple-debug-trace')->getText(), TRUE);
      $submits = array_values(array_filter($trace, fn($entry) => $entry['stage'] === 'submit'));
      $submitted = end($submits)['values']['multiple'];
      $this->assertSame(['Beta', 'Alpha'], array_column($submitted, 'label'), $mode);
      $this->assertSame(['marker-beta', 'marker-alpha'], array_column($submitted, 'marker'), $mode);
      $message = $this->getSession()->getPage()->find('css', '[data-drupal-messages] pre');
      $this->assertNotNull($message, $mode);
      $yaml = html_entity_decode($message->getHtml(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
      $this->assertSame($submitted, Yaml::decode($yaml)['multiple'], $mode);

      // The rebuilt widget must show those submitted rows in the same order.
      $this->assertSession()->fieldValueEquals('multiple[items][0][label]', 'Beta');
      $this->assertSession()->fieldValueEquals('multiple[items][1][label]', 'Alpha');
      $resolved = array_values(array_filter($trace, fn($entry) => $entry['stage'] === 'after build'));
      $rows = end($resolved)['rows'];
      if (array_key_exists('#default_value', $rows[0])) {
        $this->assertSame('marker-beta', $rows[0]['#default_value'], $mode);
      }
      $this->assertSame('marker-beta', $rows[0]['#value'], $mode);
      if (array_key_exists('#default_value', $rows[1])) {
        $this->assertSame('marker-alpha', $rows[1]['#default_value'], $mode);
      }
      $this->assertSame('marker-alpha', $rows[1]['#value'], $mode);

      // A separate request must load the same sorted defaults from State.
      $this->drupalGet('/webform_test_element_multiple', ['query' => ['mode' => $mode]]);
      $this->assertSession()->fieldValueEquals('multiple[items][0][label]', 'Beta');
      $this->assertSession()->fieldValueEquals('multiple[items][1][label]', 'Alpha');
    }
  }

}
