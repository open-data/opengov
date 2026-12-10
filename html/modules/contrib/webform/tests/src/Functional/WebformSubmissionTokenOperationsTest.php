<?php

namespace Drupal\Tests\webform\Functional;

use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;

/**
 * Tests for operations on a webform submission using a tokenized URL.
 *
 * @group webform
 */
class WebformSubmissionTokenOperationsTest extends WebformBrowserTestBase {

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['token'];

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = ['test_token_operations'];

  /**
   * Test operations on a webform submission using a tokenized URL.
   */
  public function testTokenOperationsTest(): void {
    $assert_session = $this->assertSession();

    $normal_user = $this->drupalCreateUser();

    $webform = Webform::load('test_token_operations');

    $token_operations = ['view', 'update', 'delete'];

    // Post test submission.
    $sid = $this->postSubmission($webform, ['textfield' => 'test']);
    /** @var \Drupal\webform\WebformSubmissionInterface $webform_submission */
    $webform_submission = WebformSubmission::load($sid);

    /* ********************************************************************** */

    // Check confirmation page's operations (view, update, & delete) token URLs.
    foreach ($token_operations as $token_operation) {
      $token_url = $webform_submission->getTokenUrl($token_operation);
      $link_label = $token_url->setAbsolute(FALSE)->toString();
      $link_url = $token_url->setAbsolute(TRUE)->toString();
      $assert_session->responseContains('<a href="' . $link_url . '">' . $link_label . '</a>');
    }

    /* ********************************************************************** */
    /* View */
    /* ********************************************************************** */

    // Check token view access allowed.
    $this->drupalLogin($normal_user);
    $this->drupalGet($webform_submission->getTokenUrl('view'));
    $assert_session->statusCodeEquals(200);
    $assert_session->responseContains('Submission information');
    $assert_session->responseContains('<label>textfield</label>');

    // Check that the 'Delete submission' link has token appended to it.
    $assert_session->linkByHrefExists($webform_submission->getTokenUrl('delete')->setAbsolute(FALSE)->toString());

    // Check token view access denied.
    $webform->setSetting('token_view', FALSE)->save();
    $this->drupalLogin($normal_user);
    $this->drupalGet($webform_submission->getTokenUrl('view'));
    $assert_session->statusCodeEquals(403);
    $assert_session->responseNotContains('Submission information');
    $assert_session->responseNotContains('<label>textfield</label>');

    /* ********************************************************************** */
    /* Update */
    /* ********************************************************************** */

    // Check token update access allowed.
    $this->drupalLogin($normal_user);
    $this->drupalGet($webform_submission->getTokenUrl('update'));
    $assert_session->statusCodeEquals(200);
    $assert_session->responseContains('Submission information');
    $assert_session->fieldValueEquals('textfield', $webform_submission->getElementData('textfield'));

    // Check token update does not load the submission.
    $webform->setSetting('token_update', FALSE)->save();
    $this->drupalLogin($normal_user);
    $this->drupalGet($webform_submission->getTokenUrl('update'));
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains('Submission information');
    $assert_session->fieldValueNotEquals('textfield', $webform_submission->getElementData('textfield'));

    /* ********************************************************************** */
    /* Delete */
    /* ********************************************************************** */

    // Check token delete access allowed.
    $this->drupalLogin($normal_user);
    $this->drupalGet($webform_submission->getTokenUrl('delete'));
    $assert_session->statusCodeEquals(200);

    // Check token delete access denied.
    $webform->setSetting('token_delete', FALSE)->save();
    $this->drupalLogin($normal_user);
    $this->drupalGet($webform_submission->getTokenUrl('delete'));
    $assert_session->statusCodeEquals(403);

    /* ********************************************************************** */
    /* Anonymous */
    /* ********************************************************************** */

    // Logout and switch to anonymous user.
    $this->drupalLogout();

    // Set access to authenticated only and reenabled tokenized URL.
    $access = $webform->getAccessRules();
    $access['create']['roles'] = ['authenticated'];
    $webform->setAccessRules($access);
    $webform
      ->setSetting('token_view', TRUE)
      ->setSetting('token_update', TRUE)
      ->setSetting('token_delete', TRUE)
      ->save();

    // Check that access is denied for anonymous user.
    $this->drupalGet('/webform/test_token_operations');
    $assert_session->statusCodeEquals(403);

    // Check token operations are allowed for anonymous user.
    foreach ($token_operations as $token_operation) {
      $this->drupalGet($webform_submission->getTokenUrl($token_operation));
      $assert_session->statusCodeEquals(200);
    }

    /* ********************************************************************** */
    /* Action token links */
    /* ********************************************************************** */

    $viewer = $this->drupalCreateUser(['access content', 'view any webform submission']);
    $this->drupalLogin($viewer);

    // Check that a view-only user cannot edit or delete the submission.
    $this->drupalGet("/webform/{$webform->id()}/submissions/$sid/edit");
    $assert_session->statusCodeEquals(403);
    $this->drupalGet("/webform/{$webform->id()}/submissions/$sid/delete");
    $assert_session->statusCodeEquals(403);

    // A view-only user must not discover the shared token through any link.
    $this->drupalGet("/admin/structure/webform/manage/{$webform->id()}/submission/$sid");
    $assert_session->statusCodeEquals(200);
    $assert_session->responseContains('Submission information');
    $assert_session->linkByHrefNotExists($webform_submission->getTokenUrl('view')->setAbsolute(FALSE)->toString());
    $assert_session->linkByHrefNotExists($webform_submission->getTokenUrl('update')->setAbsolute(FALSE)->toString());
    $assert_session->linkByHrefNotExists($webform_submission->getTokenUrl('delete')->setAbsolute(FALSE)->toString());

    // A matching token still allows the recipient to use enabled operations.
    $this->drupalGet($webform_submission->getTokenUrl('view'));
    foreach ($token_operations as $token_operation) {
      $assert_session->linkByHrefExists($webform_submission->getTokenUrl($token_operation)->setAbsolute(FALSE)->toString());
    }

    $editor = $this->drupalCreateUser([
      'access content',
      'view any webform submission',
      'edit any webform submission',
    ]);
    $this->drupalLogin($editor);

    // Edit access alone must not disclose a token that also allows deletion.
    $this->drupalGet("/admin/structure/webform/manage/{$webform->id()}/submission/$sid");
    foreach ($token_operations as $token_operation) {
      $assert_session->linkByHrefNotExists($webform_submission->getTokenUrl($token_operation)->setAbsolute(FALSE)->toString());
    }

    $export_path = "/admin/structure/webform/manage/{$webform->id()}/results/download";
    $this->drupalGet($export_path);
    $assert_session->statusCodeEquals(200);
    $assert_session->fieldExists('excluded_columns[tableselect][sid]');
    $assert_session->fieldNotExists('excluded_columns[tableselect][token]');

    $user_with_delete_access = $this->drupalCreateUser([
      'access content',
      'view any webform submission',
      'delete any webform submission',
    ]);
    $this->drupalLogin($user_with_delete_access);

    // Delete access alone must not disclose a token that also allows editing.
    $this->drupalGet("/admin/structure/webform/manage/{$webform->id()}/submission/$sid");
    foreach ($token_operations as $token_operation) {
      $assert_session->linkByHrefNotExists($webform_submission->getTokenUrl($token_operation)->setAbsolute(FALSE)->toString());
    }

    // Request the token column explicitly, bypassing the form's selection.
    $this->drupalGet($export_path, [
      'query' => [
        'download' => 0,
        'excluded_columns' => 'uuid,webform_id',
      ],
    ]);
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains($webform_submission->getToken());

    $full_access_user = $this->drupalCreateUser([
      'access content',
      'view any webform submission',
      'edit any webform submission',
      'delete any webform submission',
    ]);
    $this->drupalLogin($full_access_user);

    // Full access allows all enabled token links.
    $this->drupalGet("/admin/structure/webform/manage/{$webform->id()}/submission/$sid");
    foreach ($token_operations as $token_operation) {
      $assert_session->linkByHrefExists($webform_submission->getTokenUrl($token_operation)->setAbsolute(FALSE)->toString());
    }

    $this->drupalGet($export_path);
    $assert_session->fieldExists('excluded_columns[tableselect][token]');
    $this->drupalGet($export_path, [
      'query' => [
        'download' => 0,
        'excluded_columns' => 'uuid,webform_id',
      ],
    ]);
    $assert_session->statusCodeEquals(200);
    $assert_session->responseContains($webform_submission->getToken());

    // Access is required only for operations whose token setting is enabled.
    $webform->setSetting('token_update', FALSE)->setSetting('token_delete', FALSE)->save();
    $this->drupalLogin($viewer);
    $this->drupalGet("/admin/structure/webform/manage/{$webform->id()}/submission/$sid");
    $assert_session->linkByHrefExists($webform_submission->getTokenUrl('view')->setAbsolute(FALSE)->toString());
    $assert_session->linkByHrefNotExists($webform_submission->getTokenUrl('update')->setAbsolute(FALSE)->toString());
    $assert_session->linkByHrefNotExists($webform_submission->getTokenUrl('delete')->setAbsolute(FALSE)->toString());
    $webform->setSetting('token_update', TRUE)->setSetting('token_delete', TRUE)->save();

    /* ********************************************************************** */
    /* Submission-specific update token */
    /* ********************************************************************** */

    $this->drupalLogin($normal_user);
    $second_sid = $this->postSubmission($webform, ['textfield' => 'second']);
    $this->drupalLogout();

    $this->drupalGet($webform_submission->getTokenUrl('update'));
    $assert_session->statusCodeEquals(200);
    $assert_session->fieldValueEquals('textfield', 'test');
    $this->submitForm(['textfield' => 'changed'], 'Save');

    \Drupal::entityTypeManager()->getStorage('webform_submission')->resetCache();
    $this->assertSame('changed', WebformSubmission::load($sid)->getElementData('textfield'));
    $this->assertSame('second', WebformSubmission::load($second_sid)->getElementData('textfield'));

    $this->drupalGet("/webform/{$webform->id()}/submissions/$second_sid/edit", [
      'query' => ['token' => $webform_submission->getToken()],
    ]);
    $assert_session->statusCodeEquals(403);
  }

}
