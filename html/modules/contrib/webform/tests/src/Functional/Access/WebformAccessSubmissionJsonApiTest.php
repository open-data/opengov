<?php

namespace Drupal\Tests\webform\Functional\Access;

use Drupal\Component\Serialization\Json;
use Drupal\Tests\basic_auth\Traits\BasicAuthTestTrait;
use Drupal\Tests\webform\Functional\WebformBrowserTestBase;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;

/**
 * Tests for webform submission JSON:API access.
 *
 * @group webform
 */
class WebformAccessSubmissionJsonApiTest extends WebformBrowserTestBase {

  use BasicAuthTestTrait;

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['webform', 'jsonapi', 'basic_auth'];

  /**
   * Tests JSON:API submission and field access varies per user.
   */
  public function testSubmissionCollectionAccessCacheContexts(): void {
    $assert_session = $this->assertSession();
    $webform = Webform::load('contact');
    $access_rules = $webform->getAccessRules();
    $access_rules['view_own']['roles'] = ['authenticated'];
    $access_rules['update_own']['roles'] = ['authenticated'];

    $first_account_password = $this->randomMachineName();
    $second_account_password = $this->randomMachineName();
    $first_account = $this->drupalCreateUser([
      'access content',
      'edit own webform submission',
    ], NULL, FALSE, ['pass' => $first_account_password]);
    $second_account = $this->drupalCreateUser(['access content'], NULL, FALSE, ['pass' => $second_account_password]);
    $webform->setAccessRules($access_rules)->save();

    $first_submission = $this->createSubmission($webform, $first_account->id());
    $second_submission = $this->createSubmission($webform, $second_account->id());
    $first_submission->set('notes', 'Private administrator note');
    $first_submission->set('remote_addr', '192.0.2.10');
    $first_submission->save();

    // Check that the submitter cannot access the administrative notes route.
    $this->drupalLogin($first_account);
    $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $first_submission->id() . '/notes');
    $assert_session->statusCodeEquals(403);
    $this->drupalLogout();

    // Check that the first account can only see its own submission.
    $first_submissions = $this->getJsonApiSubmissions($first_account->getAccountName(), $first_account_password);
    $assert_session->statusCodeEquals(200);
    $this->assertSame([$first_submission->uuid()], array_column($first_submissions, 'id'));

    // Check that the collection omits administrative fields.
    $this->assertSame([], array_values(array_intersect(
      ['notes', 'remote_addr', 'token'],
      array_keys($first_submissions[0]['attributes'])
    )));
    $this->assertArrayHasKey('serial', $first_submissions[0]['attributes']);
    $this->assertArrayHasKey('created', $first_submissions[0]['attributes']);

    // Check that the individual resource omits administrative fields.
    $this->basicAuthGet('/jsonapi/webform_submission/contact/' . $first_submission->uuid(), $first_account->getAccountName(), $first_account_password);
    $assert_session->statusCodeEquals(200);
    $attributes = Json::decode($this->getSession()->getPage()->getContent())['data']['attributes'];
    $this->assertSame([], array_values(array_intersect(
      ['notes', 'remote_addr', 'token'],
      array_keys($attributes)
    )));

    // Check that the second account can only see its own submission.
    $second_submissions = $this->getJsonApiSubmissions($second_account->getAccountName(), $second_account_password);
    $assert_session->statusCodeEquals(200);
    $this->assertSame([$second_submission->uuid()], array_column($second_submissions, 'id'));
    $this->assertArrayNotHasKey('notes', $second_submissions[0]['attributes']);

    // Check that staff can read administrative fields.
    $staff_password = $this->randomMachineName();
    $staff = $this->drupalCreateUser([
      'view any webform submission',
      'edit any webform submission',
    ], NULL, FALSE, ['pass' => $staff_password]);
    $this->basicAuthGet('/jsonapi/webform_submission/contact/' . $first_submission->uuid(), $staff->getAccountName(), $staff_password);
    $assert_session->statusCodeEquals(200);
    $staff_attributes = Json::decode($this->getSession()->getPage()->getContent())['data']['attributes'];
    $this->assertSame('Private administrator note', $staff_attributes['notes']);
    $this->assertSame('192.0.2.10', $staff_attributes['remote_addr']);
    $this->assertSame($first_submission->getToken(), $staff_attributes['token']);

    // A token for enabled update and delete operations must not reach viewers
    // who cannot perform both operations on the submission.
    $webform->setSetting('token_view', TRUE)
      ->setSetting('token_update', TRUE)
      ->setSetting('token_delete', TRUE)
      ->save();
    $viewer_password = $this->randomMachineName();
    $viewer = $this->drupalCreateUser([
      'access content',
      'view any webform submission',
    ], NULL, FALSE, ['pass' => $viewer_password]);
    $viewer_submissions = $this->getJsonApiSubmissions($viewer->getAccountName(), $viewer_password);
    $assert_session->statusCodeEquals(200);
    $this->assertArrayNotHasKey('token', $viewer_submissions[0]['attributes']);

    $staff_submissions = $this->getJsonApiSubmissions($staff->getAccountName(), $staff_password);
    $assert_session->statusCodeEquals(200);
    $this->assertArrayNotHasKey('token', $staff_submissions[0]['attributes']);
    $this->basicAuthGet('/jsonapi/webform_submission/contact/' . $first_submission->uuid(), $staff->getAccountName(), $staff_password);
    $assert_session->statusCodeEquals(200);
    $attributes = Json::decode($this->getSession()->getPage()->getContent())['data']['attributes'];
    $this->assertArrayNotHasKey('token', $attributes);
    $this->assertSame('Private administrator note', $attributes['notes']);

    $full_access_password = $this->randomMachineName();
    $full_access = $this->drupalCreateUser([
      'view any webform submission',
      'edit any webform submission',
      'delete any webform submission',
    ], NULL, FALSE, ['pass' => $full_access_password]);
    $full_access_submissions = $this->getJsonApiSubmissions($full_access->getAccountName(), $full_access_password);
    $assert_session->statusCodeEquals(200);
    $full_access_attributes = array_column($full_access_submissions, 'attributes', 'id');
    $this->assertSame($first_submission->getToken(), $full_access_attributes[$first_submission->uuid()]['token']);

    // Once token deletion is disabled, update access is sufficient again.
    $webform->setSetting('token_delete', FALSE)->save();
    $staff_submissions = $this->getJsonApiSubmissions($staff->getAccountName(), $staff_password);
    $assert_session->statusCodeEquals(200);
    $this->assertSame($first_submission->getToken(), $staff_submissions[0]['attributes']['token']);

    // Check that only staff can edit administrative fields.
    $this->assertFalse($first_submission->get('notes')->access('edit', $first_account));
    $this->assertTrue($first_submission->get('notes')->access('edit', $staff));

    $this->config('jsonapi.settings')->set('read_only', FALSE)->save();
    $path = '/jsonapi/webform_submission/contact/' . $first_submission->uuid();
    $document = [
      'data' => [
        'type' => 'webform_submission--contact',
        'id' => $first_submission->uuid(),
        'attributes' => ['notes' => 'Changed administrator note'],
      ],
    ];
    $options = [
      'auth' => [$first_account->getAccountName(), $first_account_password],
      'headers' => ['Content-Type' => 'application/vnd.api+json', 'Accept' => 'application/vnd.api+json'],
      'body' => Json::encode($document),
      'http_errors' => FALSE,
    ];

    // Check that a submitter's PATCH cannot change administrative notes.
    $response = $this->getHttpClient()->request('PATCH', $this->buildUrl($path), $options);
    $this->assertSame(403, $response->getStatusCode());
    \Drupal::entityTypeManager()->getStorage('webform_submission')->resetCache([$first_submission->id()]);
    $this->assertSame('Private administrator note', WebformSubmission::load($first_submission->id())->getNotes());

    // Check that staff can update administrative notes through JSON:API.
    $options['auth'] = [$staff->getAccountName(), $staff_password];
    $response = $this->getHttpClient()->request('PATCH', $this->buildUrl($path), $options);
    $this->assertSame(200, $response->getStatusCode());
    \Drupal::entityTypeManager()->getStorage('webform_submission')->resetCache([$first_submission->id()]);
    $this->assertSame('Changed administrator note', WebformSubmission::load($first_submission->id())->getNotes());
  }

  /**
   * Creates a contact webform submission owned by a user.
   *
   * @param \Drupal\webform\Entity\Webform $webform
   *   The webform.
   * @param int $user_id
   *   The submission owner ID.
   *
   * @return \Drupal\webform\Entity\WebformSubmission
   *   The saved webform submission.
   */
  protected function createSubmission(Webform $webform, int $user_id): WebformSubmission {
    $webform_submission = WebformSubmission::create([
      'webform_id' => $webform->id(),
      'uid' => $user_id,
      'data' => [
        'name' => $this->randomString(),
        'email' => $this->randomMachineName() . '@example.com',
        'subject' => $this->randomString(),
        'message' => $this->randomString() . ' ' . $this->randomString(),
      ],
    ]);
    $webform_submission->save();

    return $webform_submission;
  }

  /**
   * Gets JSON:API webform submissions for a basic auth account.
   *
   * @param string $account_name
   *   The account name.
   * @param string $password
   *   The account password.
   *
   * @return array
   *   The submissions returned by the JSON:API collection.
   */
  protected function getJsonApiSubmissions(string $account_name, string $password): array {
    $content = $this->basicAuthGet('/jsonapi/webform_submission/contact', $account_name, $password);
    $document = Json::decode($content);

    return $document['data'];
  }

}
