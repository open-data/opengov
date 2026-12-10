<?php

namespace Drupal\Tests\webform\Functional\Element;

use Drupal\user\Entity\Role;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;

/**
 * Tests text format access during webform element prepopulation.
 *
 * @group webform
 */
class WebformElementPrepopulateTextFormatTest extends WebformElementBrowserTestBase {

  /**
   * Tests that prepopulation cannot select an unavailable text format.
   */
  public function testTextFormatPrepopulateAccess(): void {
    $assert_session = $this->assertSession();

    $this->createFilters();
    Role::load('anonymous')->grantPermission($this->basicHtmlFilter->getPermissionName())->save();

    $text_format_webform = Webform::create([
      'id' => 'text_format_prepopulate_access',
      'title' => 'Text format prepopulate access',
      'elements' => "body:\n  '#type': text_format\n  '#title': Body\n  '#prepopulate': true\n",
    ]);
    $text_format_webform->save();

    $this->drupalLogin($this->rootUser);
    $this->drupalGet('/webform/text_format_prepopulate_access');
    // Check that the new webform is available before anonymous prepopulation.
    $assert_session->statusCodeEquals(200);
    $this->drupalLogout();

    $marker = '<img src="x" onerror="window.webformXssExecuted=true">';
    $this->drupalGet('/webform/text_format_prepopulate_access', [
      'query' => ['body' => ['value' => $marker, 'format' => 'full_html']],
    ]);
    // Check that the text is prepopulated without blocking the form.
    $assert_session->statusCodeEquals(200);
    $assert_session->fieldValueEquals('body[value]', $marker);
    $this->submitForm([], 'Submit');

    $restricted_sid = $this->getLastSubmissionId($text_format_webform);
    $restricted_submission = WebformSubmission::load($restricted_sid);
    // Check that the text is saved without the unavailable format.
    $this->assertNotEmpty($restricted_sid);
    $this->assertSame($marker, $restricted_submission->getElementData('body')['value']);
    $this->assertNotSame('full_html', $restricted_submission->getElementData('body')['format'] ?? NULL);

    $this->drupalLogin($this->rootUser);
    $this->drupalGet("/admin/structure/webform/manage/text_format_prepopulate_access/submission/$restricted_sid");
    // Check that the administrator's view does not render the unfiltered text.
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains($marker);
    $this->drupalLogout();

    $allowed_markup = '<strong>Allowed format</strong>';
    $this->drupalGet('/webform/text_format_prepopulate_access', [
      'query' => ['body' => ['value' => $allowed_markup, 'format' => 'basic_html']],
    ]);
    // Check that a format available to the visitor remains selected.
    $assert_session->fieldValueEquals('body[value]', $allowed_markup);
    $this->submitForm([], 'Submit');

    $allowed_sid = $this->getLastSubmissionId($text_format_webform);
    $allowed_submission = WebformSubmission::load($allowed_sid);
    // Check that the permitted format and text are stored together.
    $this->assertNotEmpty($allowed_sid);
    $this->assertSame($allowed_markup, $allowed_submission->getElementData('body')['value']);
    $this->assertSame('basic_html', $allowed_submission->getElementData('body')['format']);

    $text_format_webform->setElements([
      'body' => [
        '#type' => 'text_format',
        '#title' => 'Body',
        '#prepopulate' => TRUE,
        '#allowed_formats' => ['plain_text'],
      ],
    ]);
    $text_format_webform->save();

    $this->drupalGet('/webform/text_format_prepopulate_access', [
      'query' => ['body' => ['value' => $allowed_markup, 'format' => 'basic_html']],
    ]);
    // Check that the element's allowed-formats setting overrides user access.
    $assert_session->fieldValueEquals('body[value]', $allowed_markup);
    $this->submitForm([], 'Submit');

    $excluded_sid = $this->getLastSubmissionId($text_format_webform);
    $excluded_submission = WebformSubmission::load($excluded_sid);
    // Check that an element-excluded format is not stored.
    $this->assertNotEmpty($excluded_sid);
    $this->assertSame($allowed_markup, $excluded_submission->getElementData('body')['value']);
    $this->assertNotSame('basic_html', $excluded_submission->getElementData('body')['format'] ?? NULL);
  }

}
