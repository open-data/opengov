<?php

namespace Drupal\Tests\webform\Functional\Settings;

use Drupal\Tests\webform\Functional\WebformBrowserTestBase;
use Drupal\webform\Entity\Webform;

/**
 * Tests for webform submission form previous.
 *
 * @group webform
 */
class WebformSettingsPreviousTest extends WebformBrowserTestBase {

  /**
   * Test webform submission form previous submission(s).
   */
  public function testPrevious(): void {
    global $base_path;

    $assert_session = $this->assertSession();

    $this->drupalLogin($this->rootUser);

    $webform = Webform::load('contact');

    /* ********************************************************************** */
    // Previous submission message.
    /* ********************************************************************** */

    // Create single submission.
    $sid_1 = $this->postSubmissionTest($webform);

    // Check default global previous submission message.
    $this->drupalGet('/webform/contact');
    $assert_session->responseContains("You have already submitted this webform. <a href=\"{$base_path}webform/contact/submissions/{$sid_1}\">View your previous submission</a>.");

    // Check custom global previous submission message.
    $this->config('webform.settings')
      ->set('settings.default_previous_submission_message', '{default_previous_submission}')
      ->save();
    $this->drupalGet('/webform/contact');
    $assert_session->responseContains('{default_previous_submission}');

    // Check custom webform previous submission message.
    $webform
      ->setSetting('previous_submission_message', '{custom_previous_submission}')
      ->save();
    $this->drupalGet('/webform/contact');
    $assert_session->responseContains('{custom_previous_submission}');

    /* ********************************************************************** */
    // Previous submissions message.
    /* ********************************************************************** */

    // Create second submission.
    $this->postSubmissionTest($webform);

    // Check default global previous submissions message.
    $this->drupalGet('/webform/contact');
    $assert_session->responseContains("You have already submitted this webform. <a href=\"{$base_path}webform/contact/submissions\">View your previous submissions</a>.");

    // Check custom global previous submissions message.
    $this->config('webform.settings')
      ->set('settings.default_previous_submissions_message', '{default_previous_submissions}')
      ->save();
    $this->drupalGet('/webform/contact');
    $assert_session->responseContains('{default_previous_submissions}');

    // Check custom webform previous submissions message.
    $webform
      ->setSetting('previous_submissions_message', '{custom_previous_submissions}')
      ->save();
    $this->drupalGet('/webform/contact');
    $assert_session->responseContains('{custom_previous_submissions}');

    /* ********************************************************************** */
    // Previous submission message markup.
    /* ********************************************************************** */

    $builder = $this->drupalCreateUser(['create webform', 'edit own webform']);
    $visitor = $this->drupalCreateUser(['view own webform submission']);

    $this->drupalLogin($builder);
    $this->drupalGet('/admin/structure/webform/add');
    $this->submitForm(['id' => 'message_markup', 'title' => 'Message markup'], 'Save');

    $webform = Webform::load('message_markup');
    $webform->setElements(['name' => ['#type' => 'textfield', '#title' => 'Name']])->save();

    $this->drupalLogin($visitor);
    $this->drupalGet('/webform/message_markup');
    $this->submitForm(['name' => 'Visitor'], 'Submit');

    $this->drupalLogin($builder);
    $this->drupalGet('/admin/structure/webform/manage/message_markup/settings/submissions');

    // Check the builder can edit the previous submission message.
    $assert_session->statusCodeEquals(200);
    $this->submitForm([
      'previous_submission_message[value][value]' => 'Previous submission <a href="#">View it</a> <img src=x onerror="window.webformXssExecuted = true">',
    ], 'Save');

    $this->drupalLogin($visitor);
    $this->drupalGet('/webform/message_markup');

    // Check the previous submission message and link are rendered.
    $assert_session->statusCodeEquals(200);
    $assert_session->responseContains('Previous submission');
    $assert_session->responseContains('View it</a>');
    $assert_session->elementExists('css', 'a[href^="' . $base_path . 'webform/message_markup/submissions/"]');

    // Check unsafe markup is filtered.
    $assert_session->responseNotContains('<img src=x onerror="window.webformXssExecuted = true">');
  }

}
