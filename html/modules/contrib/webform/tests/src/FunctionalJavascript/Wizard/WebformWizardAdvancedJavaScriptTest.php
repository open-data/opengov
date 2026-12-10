<?php

namespace Drupal\Tests\webform\FunctionalJavascript\Wizard;

use Drupal\Tests\webform\FunctionalJavascript\WebformWebDriverTestBase;

/**
 * Tests multiple elements on every page of the advanced wizard.
 *
 * @group webform_javascript
 */
class WebformWizardAdvancedJavaScriptTest extends WebformWebDriverTestBase {

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = ['test_form_wizard_advanced'];

  /**
   * Tests adding, removing, and sorting rows across wizard pages.
   */
  public function testMultipleRowsAcrossPages(): void {
    $this->drupalGet('/webform/test_form_wizard_advanced');
    $page = $this->getSession()->getPage();
    $assert_session = $this->assertSession();

    // Check that the information page starts with its configured name.
    $this->assertSame('Alice', $page->findField('names[items][0][_item_]')->getValue());

    // Add a second name, move it above the default, then continue to contact.
    $page->pressButton('Add');
    $assert_session->assertWaitOnAjaxRequest();
    $page->fillField('names[items][1][_item_]', 'Bob');
    $names = $page->find('css', '#names_table');
    if ($toggle = $names->findButton('Show row weights')) {
      $toggle->press();
    }
    $page->fillField('names[items][0][weight]', '1');
    $page->fillField('names[items][1][weight]', '0');
    $page->pressButton('Next >');
    $assert_session->waitForText('Contact points');

    // Check that the contact page starts with its configured contact point.
    $this->assertSame('home', $page->findField('contact_points[items][0][type][select]')->getValue());
    $this->assertSame('212-555-0101', $page->findField('contact_points[items][0][number]')->getValue());

    // Add two contact points, remove the mobile row, then return to names.
    $page->pressButton('Add');
    $assert_session->assertWaitOnAjaxRequest();
    $page->selectFieldOption('contact_points[items][1][type][select]', 'mobile');
    $page->fillField('contact_points[items][1][number]', '212-555-0102');
    $page->pressButton('Add');
    $assert_session->assertWaitOnAjaxRequest();
    $page->selectFieldOption('contact_points[items][2][type][select]', '_other_');
    $page->fillField('contact_points[items][2][type][other]', 'Pager');
    $page->fillField('contact_points[items][2][number]', '212-555-0103');
    $page->pressButton('contact_points_table_remove_1');
    $assert_session->assertWaitOnAjaxRequest();
    $page->pressButton('< Previous');
    $assert_session->waitForText('Names');

    // Check that the added name remains before the default after navigation.
    $this->assertSame('Bob', $page->findField('names[items][0][_item_]')->getValue());
    $this->assertSame('Alice', $page->findField('names[items][1][_item_]')->getValue());

    // Revisit contact points before advancing to the feedback page.
    $page->pressButton('Next >');
    $assert_session->waitForText('Contact points');

    // Check that the removed row stays gone and the remaining pairs survive.
    $this->assertSame('home', $page->findField('contact_points[items][0][type][select]')->getValue());
    $this->assertSame('212-555-0101', $page->findField('contact_points[items][0][number]')->getValue());
    $this->assertSame('_other_', $page->findField('contact_points[items][1][type][select]')->getValue());
    $this->assertSame('Pager', $page->findField('contact_points[items][1][type][other]')->getValue());
    $this->assertSame('212-555-0103', $page->findField('contact_points[items][1][number]')->getValue());
    $page->pressButton('Next >');
    $assert_session->waitForText('Feedback topics');

    // Check that the feedback page starts with its configured topic.
    $this->assertSame('Design', $page->findField('feedback_topics[items][0][_item_]')->getValue());

    // Add another feedback topic and open the submission preview.
    $page->pressButton('Add');
    $assert_session->assertWaitOnAjaxRequest();
    $page->fillField('feedback_topics[items][1][_item_]', 'Support');
    $page->pressButton('Preview');
    $assert_session->waitForText('Design');

    // Check that preview includes the newly added feedback topic.
    $assert_session->pageTextContains('Support');

    // Return to feedback from preview to exercise another wizard rebuild.
    $page->pressButton('< Previous');
    $assert_session->waitForText('Feedback topics');

    // Check that both feedback topics survive a return from preview.
    $this->assertSame('Design', $page->findField('feedback_topics[items][0][_item_]')->getValue());
    $this->assertSame('Support', $page->findField('feedback_topics[items][1][_item_]')->getValue());

    // Reopen preview and submit the completed wizard.
    $page->pressButton('Preview');
    $assert_session->waitForText('Design');
    $page->pressButton('Submit');
    $assert_session->waitForElement('css', '.webform-confirmation');
    $submissions = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->loadByProperties(['webform_id' => 'test_form_wizard_advanced']);

    // Check that submission stores the rows from every wizard page.
    $this->assertCount(1, $submissions);
    $data = reset($submissions)->getData();
    $this->assertSame(['Bob', 'Alice'], $data['names']);
    $this->assertEquals([
      ['type' => 'home', 'number' => '212-555-0101'],
      ['type' => 'Pager', 'number' => '212-555-0103'],
    ], $data['contact_points']);
    $this->assertSame(['Design', 'Support'], $data['feedback_topics']);
  }

}
