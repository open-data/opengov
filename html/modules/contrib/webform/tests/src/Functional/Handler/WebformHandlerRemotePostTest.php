<?php

namespace Drupal\Tests\webform\Functional\Handler;

use Drupal\file\Entity\File;
use Drupal\Tests\webform\Functional\WebformBrowserTestBase;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\webform\WebformInterface;

/**
 * Tests for remote post webform handler functionality.
 *
 * @group webform
 */
class WebformHandlerRemotePostTest extends WebformBrowserTestBase {

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['file', 'webform', 'webform_test_handler_remote_post'];

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = [
    'test_handler_remote_post',
    'test_handler_remote_put',
    'test_handler_remote_get',
    'test_handler_remote_post_file',
    'test_handler_remote_post_cast',
  ];

  /**
   * Test remote post handler.
   */
  public function testRemotePostHandler(): void {
    global $base_url;

    $assert_session = $this->assertSession();

    /** @var \Drupal\webform\WebformInterface $webform */
    $webform = Webform::load('test_handler_remote_post');
    $completed_url = $webform->getHandler('remote_post')->getSetting('completed_url');
    $custom_options = $webform->getHandler('remote_post')->getSetting('custom_options');

    $webform_editor = $this->drupalCreateUser(['edit any webform']);
    $remote_post_urls_administrator = $this->drupalCreateUser([
      'edit any webform',
      'administer webform remote post urls',
    ]);

    // Check that a webform editor cannot add a remote post handler.
    $this->drupalLogin($webform_editor);
    $this->drupalGet('/admin/structure/webform/manage/test_handler_remote_post/handlers/add');
    $assert_session->responseNotContains('Remote HTTP Operations');

    // Check that a webform editor cannot edit remote post URLs.
    $this->drupalGet('/admin/structure/webform/manage/test_handler_remote_post/handlers/remote_post/edit');
    $assert_session->fieldNotExists('settings[completed_url]');
    $assert_session->fieldNotExists('settings[custom_options]');
    $assert_session->fieldNotExists('settings[debug]');
    $assert_session->responseContains($completed_url);
    $assert_session->responseContains('You do not have permission to edit remote post URLs. Contact an administrator for access.');
    $submit_xpath = $assert_session->buttonExists('Save')->getXpath();
    $client = $this->getSession()->getDriver()->getClient();
    $form = $client->getCrawler()->filterXPath($submit_xpath)->form();
    $post = $form->getPhpValues();
    $post['settings']['completed_url'] = 'https://example.com/forged';
    $post['settings']['custom_options'] = 'proxy: https://example.com/forged';
    $post['settings']['debug'] = 0;
    $client->request($form->getMethod(), $form->getUri(), $post);
    $this->container->get('entity_type.manager')->getStorage('webform')->resetCache(['test_handler_remote_post']);
    $webform = Webform::load('test_handler_remote_post');
    $this->assertSame($completed_url, $webform->getHandler('remote_post')->getSetting('completed_url'));
    $this->assertSame($custom_options, $webform->getHandler('remote_post')->getSetting('custom_options'));
    $this->assertTrue((bool) $webform->getHandler('remote_post')->getSetting('debug'));

    // Editors can still save handlers containing previously stored options.
    $webform->getHandler('remote_post')->setSetting('custom_options', 'proxy: stored');
    $webform->save();
    $this->drupalGet('/admin/structure/webform/manage/test_handler_remote_post/handlers/remote_post/edit');
    $this->submitForm([], 'Save');
    $this->container->get('entity_type.manager')->getStorage('webform')->resetCache(['test_handler_remote_post']);
    $webform = Webform::load('test_handler_remote_post');
    $this->assertSame('proxy: stored', $webform->getHandler('remote_post')->getSetting('custom_options'));
    $webform->getHandler('remote_post')->setSetting('custom_options', $custom_options);
    $webform->save();

    // Check that a remote post URLs administrator can edit remote post URLs.
    $this->drupalLogin($remote_post_urls_administrator);
    $this->drupalGet('/admin/structure/webform/manage/test_handler_remote_post/handlers/add');
    $assert_session->responseContains('Remote HTTP Operations');
    $this->drupalGet('/admin/structure/webform/manage/test_handler_remote_post/handlers/remote_post/edit');
    $assert_session->fieldExists('settings[completed_url]');
    $assert_session->fieldExists('settings[custom_options]');
    $assert_session->fieldExists('settings[debug]');
    $assert_session->responseNotContains('You do not have permission to edit remote post URLs. Contact an administrator for access.');

    // Check that supported options save and unsupported options do not.
    foreach (["form_params:\n  extra: permitted", "json:\n  extra: permitted", 'stream: true'] as $supported_options) {
      $this->submitForm(['settings[custom_options]' => $supported_options], 'Save');
      $this->container->get('entity_type.manager')->getStorage('webform')->resetCache(['test_handler_remote_post']);
      $webform = Webform::load('test_handler_remote_post');
      $this->assertSame($supported_options, $webform->getHandler('remote_post')->getSetting('custom_options'));
      $this->drupalGet('/admin/structure/webform/manage/test_handler_remote_post/handlers/remote_post/edit');
    }
    $valid_custom_options = $webform->getHandler('remote_post')->getSetting('custom_options');

    foreach (['sink', 'save_to', 'proxy', 'curl', 'handler', 'stream_context', 'debug', 'on_headers', 'on_stats', 'on_trailers', 'progress', 'unsupported_option'] as $option) {
      $this->drupalGet('/admin/structure/webform/manage/test_handler_remote_post/handlers/remote_post/edit');
      $this->submitForm(['settings[custom_options]' => "$option: rejected"], 'Save');
      $assert_session->pageTextContains('Unsupported custom options:');
      $assert_session->pageTextContains($option);
      $this->container->get('entity_type.manager')->getStorage('webform')->resetCache(['test_handler_remote_post']);
      $webform = Webform::load('test_handler_remote_post');
      $this->assertSame($valid_custom_options, $webform->getHandler('remote_post')->getSetting('custom_options'));
    }

    $this->drupalGet('/admin/structure/webform/manage/test_handler_remote_post/handlers/remote_post/edit');
    $this->submitForm(['settings[custom_options]' => "allow_redirects:\n  max: 2\n  on_redirect: rejected"], 'Save');
    $assert_session->pageTextContains('Unsupported custom options: allow_redirects.on_redirect.');
    $this->container->get('entity_type.manager')->getStorage('webform')->resetCache(['test_handler_remote_post']);
    $webform = Webform::load('test_handler_remote_post');
    $this->assertSame($valid_custom_options, $webform->getHandler('remote_post')->getSetting('custom_options'));

    // An error in another field must not skip custom options validation.
    $this->drupalGet('/admin/structure/webform/manage/test_handler_remote_post/handlers/remote_post/edit');
    $this->submitForm([
      'settings[custom_data]' => 'invalid: [',
      'settings[custom_options]' => 'proxy: rejected',
    ], 'Save');
    $assert_session->pageTextContains('Custom data is not valid.');
    $assert_session->pageTextContains('Unsupported custom options: proxy.');

    $webform->getHandler('remote_post')->setSetting('custom_options', $custom_options);
    $webform->save();

    $this->drupalLogin($this->rootUser);

    // Check that a webform administrator can edit remote post URLs.
    $this->drupalGet('/admin/structure/webform/manage/test_handler_remote_post/handlers/remote_post/edit');
    $assert_session->fieldExists('settings[completed_url]');
    $assert_session->fieldExists('settings[custom_options]');
    $assert_session->responseNotContains('You do not have permission to edit remote post URLs. Contact an administrator for access.');

    /* ********************************************************************** */
    // POST.
    /* ********************************************************************** */

    $webform = Webform::load('test_handler_remote_post');

    // Previously stored options must be filtered before reaching the client.
    $webform->getHandler('remote_post')->setSetting('custom_options', $custom_options . "\nsink: blocked-sink\nsave_to: blocked-save-to\nproxy: blocked-proxy\ncurl: blocked-curl\nhandler: blocked-handler\nstream_context: blocked-stream-context\ndebug: blocked-debug\non_headers: blocked-on-headers\non_stats: blocked-on-stats\non_trailers: blocked-on-trailers\nprogress: blocked-progress\nallow_redirects:\n  max: 2\n  on_redirect: blocked-on-redirect\n");
    $webform->save();

    // Check 'completed' operation.
    $sid = $this->postSubmission($webform);
    $webform_submission = WebformSubmission::load($sid);

    // Check POST response.
    $assert_session->responseContains("method: post
status: success
message: &#039;Processed completed request.&#039;
options:
  headers:
    Accept-Language: en
    custom_header: &#039;true&#039;");
    $assert_session->responseContains("allow_redirects:\n    max: 2");
    foreach (['blocked-sink', 'blocked-save-to', 'blocked-proxy', 'blocked-curl', 'blocked-handler', 'blocked-stream-context', 'blocked-debug', 'blocked-on-headers', 'blocked-on-stats', 'blocked-on-trailers', 'blocked-progress', 'blocked-on-redirect'] as $blocked_value) {
      $assert_session->responseNotContains($blocked_value);
    }
    $webform->getHandler('remote_post')->setSetting('custom_options', $custom_options);
    $webform->save();

    $assert_session->responseContains("form_params:
  custom_completed: true
  custom_data: true
  response_type: &#039;200&#039;
  first_name: John
  last_name: Smith");
    $assert_session->responseContains('This is a custom 200 success message.');

    // Check confirmation number is set via the
    // [webform:handler:remote_post:completed:confirmation_number] token.
    $assert_session->responseContains('Your confirmation number is ' . $webform_submission->getElementData('confirmation_number') . '.');

    // Check custom header.
    $assert_session->responseContains('{&quot;headers&quot;:{&quot;Accept-Language&quot;:&quot;en&quot;,&quot;custom_header&quot;:&quot;true&quot;}');

    // Sleep for 1 second to make sure submission timestamp is updated.
    sleep(1);

    // Check 'updated' operation.
    $this->drupalGet("admin/structure/webform/manage/test_handler_remote_post/submission/$sid/edit");
    $this->submitForm([], 'Save');
    $assert_session->responseContains("form_params:
  custom_updated: true
  custom_data: true
  response_type: &#039;200&#039;
  first_name: John
  last_name: Smith");
    $assert_session->responseContains('Processed updated request.');

    // Check 'deleted`' operation.
    $this->drupalGet("admin/structure/webform/manage/test_handler_remote_post/submission/$sid/delete");
    $this->submitForm([], 'Delete');
    $assert_session->responseContains("form_params:
  custom_deleted: true
  custom_data: true
  first_name: John
  last_name: Smith
  response_type: &#039;200&#039;");
    $assert_session->responseContains('Processed deleted request.');

    // Switch anonymous user.
    $this->drupalLogout();

    // Check 'draft' operation.
    $this->postSubmission($webform, [], 'Save Draft');
    $assert_session->responseContains("form_params:
  custom_draft_created: true
  custom_data: true
  response_type: &#039;200&#039;
  first_name: John
  last_name: Smith");
    $assert_session->responseContains('Processed draft_created request.');

    // Login root user.
    $this->drupalLogin($this->rootUser);

    // Check 'convert' operation.
    $assert_session->responseContains("form_params:
  custom_converted: true
  custom_data: true
  first_name: John
  last_name: Smith
  response_type: &#039;200&#039;");
    $assert_session->responseContains('Processed converted request.');
    $assert_session->responseNotContains('Unable to process this submission. Please contact the site administrator.');

    // Check excluded data.
    $webform->getHandler('remote_post')
      ->setSetting('excluded_data', [
        'last_name' => 'last_name',
      ]);
    $webform->save();
    $sid = $this->postSubmission($webform);
    $assert_session->responseContains('first_name: John');
    $assert_session->responseNotContains('last_name: Smith');
    $assert_session->responseContains("sid: &#039;$sid&#039;");
    $assert_session->responseNotContains('Unable to process this submission. Please contact the site administrator.');

    // Check elements are displayed (a.k.a. '#access': false).
    $webform->getHandler('remote_post')
      ->setSetting('excluded_data', [])
      ->setSetting('check_access', TRUE);
    $webform->setElementProperties(
      'last_name',
      ['#access' => FALSE] + $webform->getElement('last_name'),
    );
    $webform->save();
    $sid = $this->postSubmission($webform);
    $assert_session->responseContains('first_name: John');
    $assert_session->responseNotContains('last_name: Smith');

    // Check 200 Success Error.
    $this->postSubmission($webform, ['response_type' => 200]);
    $assert_session->responseContains('This is a custom 200 success message.');
    $assert_session->responseContains('Processed completed request.');

    $handler = $webform->getHandler('remote_post');
    $messages = $handler->getSetting('messages');
    foreach ($messages as &$message) {
      if ((int) $message['code'] === 200) {
        $message['message'] = 'This is a response token [webform:handler:remote_post:unsafe_markup]';
      }
    }
    unset($message);
    $handler
      ->setSetting('completed_custom_data', "custom_completed: true\nunsafe_markup: '<em>Allowed handler response markup</em><img src=x onerror=unsafeHandlerResponse()>'")
      ->setSetting('messages', $messages);
    $webform->save();

    /** @var \Drupal\webform\WebformTokenManagerInterface $token_manager */
    $token_manager = \Drupal::service('webform.token_manager');
    $token_data = [
      'webform_handler' => [
        'remote_post' => [
          'unsafe_markup' => '<em>Allowed handler response markup</em><img src=x onerror=unsafeHandlerResponse()>',
        ],
      ],
    ];

    // Check that unsafe remote post response token markup is filtered directly.
    $token_result = $token_manager->replaceNoRenderContext('[webform:handler:remote_post:unsafe_markup]', $webform, $token_data);
    $this->assertStringContainsString('<em>Allowed handler response markup</em>', (string) $token_result);
    $this->assertStringNotContainsString('onerror=unsafeHandlerResponse()', (string) $token_result);

    // Check that unsafe remote post response token markup is filtered.
    $this->postSubmission($webform, ['response_type' => 200]);
    $assert_session->responseContains('This is a response token <em>Allowed handler response markup</em>');
    $assert_session->responseNotContains('This is a response token <em>Allowed handler response markup</em><img src="x" onerror=unsafeHandlerResponse()>');

    foreach ($messages as &$message) {
      if ((int) $message['code'] === 200) {
        $message['message'] = 'This is a custom 200 success message.';
      }
    }
    unset($message);
    $webform->getHandler('remote_post')
      ->setSetting('completed_custom_data', "custom_completed: true")
      ->setSetting('messages', $messages);
    $webform->save();

    // Check 500 Internal Server Error.
    $this->postSubmission($webform, ['response_type' => '500']);
    $assert_session->responseNotContains('Processed completed request.');
    $assert_session->responseContains('Failed to process completed request.');
    $assert_session->responseContains('Unable to process this submission. Please contact the site administrator.');

    // Check RequestException.
    $this->postSubmission($webform, ['response_type' => 'RequestException']);
    $assert_session->responseContains('This is a RequestException message.');
    $assert_session->responseNotContains('Processed completed request.');
    $assert_session->responseContains('Unable to process this submission. Please contact the site administrator.');

    // Check ConnectException.
    $this->postSubmission($webform, ['response_type' => 'ConnectException']);
    $assert_session->responseContains('This is a ConnectException message.');
    $assert_session->responseNotContains('Processed completed request.');
    $assert_session->responseContains('Unable to process this submission. Please contact the site administrator.');

    // Check default custom response message.
    $handler = $webform->getHandler('remote_post');
    $handler->setSetting('message', 'This is a custom response message');
    $webform->save();
    $this->postSubmission($webform, ['response_type' => '500']);
    $assert_session->responseContains('Failed to process completed request.');
    $assert_session->responseNotContains('Unable to process this submission. Please contact the site administrator.');
    $assert_session->responseContains('This is a custom response message');

    // Check 201 Completed with no custom message.
    $this->postSubmission($webform, ['response_type' => '201']);

    $assert_session->responseNotContains('Processed created request.');
    $assert_session->responseNotContains('This is a custom 404 not found message.');

    // Check 404 Not Found with custom message.
    $this->postSubmission($webform, ['response_type' => '404']);
    $assert_session->responseContains('File not found');
    $assert_session->responseNotContains('Unable to process this submission. Please contact the site administrator.');
    $assert_session->responseContains('This is a custom 404 not found message.');

    // Check 401 Unauthorized with custom message and token.
    $this->postSubmission($webform, ['response_type' => '401']);
    $assert_session->responseContains('Unauthorized');
    $assert_session->responseNotContains('Unable to process this submission. Please contact the site administrator.');
    $assert_session->responseContains('This is a message token <strong>Unauthorized to process completed request.</strong>');

    // Check 405 Method Not Allowed with custom message and token.
    $this->postSubmission($webform, ['response_type' => '405']);
    $assert_session->responseContains('Method Not Allowed');
    $assert_session->responseNotContains('Unable to process this submission. Please contact the site administrator.');
    $assert_session->responseContains('This is a array token <strong>[webform:handler:remote_post:options]</strong>');

    // Disable saving of results.
    $webform->setSetting('results_disabled', TRUE);
    $webform->save();

    // Check confirmation number when results disabled.
    $sid = $this->postSubmission($webform);
    $this->assertNull($sid);

    // Get confirmation number from JSON packet.
    preg_match('/&quot;confirmation_number&quot;:&quot;([a-zA-Z0-9]+)&quot;/', $this->getSession()->getPage()->getContent(), $match);
    $assert_session->responseContains('Your confirmation number is ' . $match[1] . '.');

    // Set remote post error URL to homepage.
    $handler = $webform->getHandler('remote_post');
    $handler->setSetting('error_url', $webform->toUrl('canonical', ['query' => ['error' => '1']])->toString());
    $webform->save();

    // Check 404 Not Found with custom error uri.
    $this->postSubmission($webform, ['response_type' => '404']);
    $assert_session->responseContains('This is a custom 404 not found message.');
    $assert_session->addressEquals($webform->toUrl('canonical', ['query' => ['error' => '1']])->setAbsolute()->toString());

    /* ********************************************************************** */
    // PUT.
    /* ********************************************************************** */

    /** @var \Drupal\webform\WebformInterface $webform */
    $webform = Webform::load('test_handler_remote_put');

    $this->postSubmission($webform);

    // Check PUT response.
    $assert_session->responseContains("method: put
status: success
message: &#039;Processed completed request.&#039;
options:
  headers:
    custom_header: &#039;true&#039;
  form_params:
    custom_completed: true
    custom_data: true
    response_type: &#039;200&#039;
    first_name: John
    last_name: Smith");

    /* ********************************************************************** */
    // GET.
    /* ********************************************************************** */

    /** @var \Drupal\webform\WebformInterface $webform */
    $webform = Webform::load('test_handler_remote_get');

    $this->postSubmission($webform);

    // Check GET response.
    $assert_session->responseContains("method: get
status: success
message: &#039;Processed completed request.&#039;
options:
  headers:
    custom_header: &#039;true&#039;");

    // Check request URL contains query string.
    $assert_session->responseContains("http://webform-test-handler-remote-post/completed?custom_completed=1&amp;custom_data=1&amp;response_type=200&amp;first_name=John&amp;last_name=Smith");

    // Check response data.
    $assert_session->responseContains("message: &#039;Processed completed request.&#039;");

    // Get confirmation number from JSON packet.
    preg_match('/&quot;confirmation_number&quot;:&quot;([a-zA-Z0-9]+)&quot;/', $this->getSession()->getPage()->getContent(), $match);
    $assert_session->responseContains('Your confirmation number is ' . $match[1] . '.');

    /* ********************************************************************** */
    // POST File.
    /* ********************************************************************** */

    /** @var \Drupal\webform\WebformInterface $webform */
    $webform = Webform::load('test_handler_remote_post_file');

    $sid = $this->postSubmissionTest($webform);
    $webform_submission = WebformSubmission::load($sid);

    $file_data = $webform_submission->getElementData('file');
    $file = File::load($file_data);
    $file_id = $file->id();
    $file_uuid = $file->uuid();

    $files_data = $webform_submission->getElementData('files');
    $file = File::load(reset($files_data));
    $files_id = $file->id();
    $files_uuid = $file->uuid();

    // Check the file name, uri, and data is appended to form params.
    $assert_session->responseContains("form_params:
  file: 1
  files:
    - 2
  _file:
    id: $file_id
    name: file.txt
    uri: &#039;private://webform/test_handler_remote_post_file/$sid/file.txt&#039;
    mime: text/plain
    uuid: $file_uuid
    data: dGhpcyBpcyBhIHNhbXBsZSB0eHQgZmlsZQppdCBoYXMgdHdvIGxpbmVzCg==
  _files:
    -
      id: $files_id
      name: files.txt
      uri: &#039;private://webform/test_handler_remote_post_file/$sid/files.txt&#039;
      mime: text/plain
      uuid: $files_uuid
      data: dGhpcyBpcyBhIHNhbXBsZSB0eHQgZmlsZQppdCBoYXMgdHdvIGxpbmVzCg==");

    // Check the file data is NOT appended to form params.
    $handler = $webform->getHandler('remote_post');
    $handler->setSetting('file_data', FALSE);
    $webform->save();
    $this->drupalGet("/admin/structure/webform/manage/test_handler_remote_post_file/submission/$sid/edit");
    $this->submitForm([], 'Save');
    $assert_session->responseContains("form_params:
  file: 1
  files:
    - 2
  _file:
    id: $file_id
    name: file.txt
    uri: &#039;private://webform/test_handler_remote_post_file/$sid/file.txt&#039;
    mime: text/plain
    uuid: $file_uuid
  _files:
    -
      id: $files_id
      name: files.txt
      uri: &#039;private://webform/test_handler_remote_post_file/$sid/files.txt&#039;
      mime: text/plain
      uuid: $files_uuid");

    /* ********************************************************************** */
    // POST cast.
    /* ********************************************************************** */

    /** @var \Drupal\webform\WebformInterface $webform */
    $webform = Webform::load('test_handler_remote_post_cast');

    $this->postSubmission($webform);

    $assert_session->responseContains("form_params:
  boolean_true: true
  integer: 100
  float: 100.01
  checkbox: false
  number: &#039;&#039;
  number_multiple: {  }
  custom_composite:
    -
      textfield: &#039;&#039;
      checkbox: false
      number: 0.0");

    $edit = [
      'checkbox' => TRUE,
      'number' => '10',
      'number_multiple[items][0][_item_]' => '10.5',
      'custom_composite[items][0][textfield]' => 'text',
      'custom_composite[items][0][checkbox]' => TRUE,
      'custom_composite[items][0][number]' => '20.5',
    ];
    $this->postSubmission($webform, $edit);
    $assert_session->responseContains("form_params:
  boolean_true: true
  integer: 100
  float: 100.01
  checkbox: true
  number: 10.0
  number_multiple:
    - 10.5
  custom_composite:
    -
      textfield: text
      checkbox: true
      number: 20.5");

    /* ********************************************************************** */
    // POST error.
    /* ********************************************************************** */

    /** @var \Drupal\webform\WebformInterface $webform */
    $webform = Webform::load('test_handler_remote_post_error');

    $this->postSubmission($webform);

    $this->assertEquals($base_url . '/error_url', $this->getUrl());

    // Check that submitter input remains literal while configured tokens resolve.
    $owner = $this->drupalCreateUser();
    $submitter = $this->drupalCreateUser([
      'edit own webform submission',
      'view own webform submission',
    ]);

    $webform = Webform::load('test_handler_remote_post');
    $webform->setSetting('results_disabled', FALSE);
    $webform->setSetting('draft', WebformInterface::DRAFT_AUTHENTICATED);
    $webform->setSetting('form_prepopulate', TRUE);
    $webform->setOwnerId($owner->id());
    $webform->setElementProperties('staff_note', [
      '#type' => 'value',
      '#value' => 'private-marker',
      '#private' => TRUE,
    ]);
    $response_token = '[webform:handler:remote_post:completed:confirmation_number]';
    $webform->setElementProperties('confirmation_number', [
      '#title' => 'Confirmation number',
      '#type' => 'textfield',
      '#default_value' => 'Reference: ' . $response_token . ' for [webform:title]',
    ]);
    $webform->getHandler('remote_post')
      ->setSetting('messages', [
        [
          'code' => 200,
          'message' => 'Echo: [webform:handler:remote_post:options:form_params:first_name]',
        ],
      ]);
    $webform->save();

    $this->drupalLogin($submitter);
    $input = $response_token . ' '
      . '[webform:author:mail] '
      . '[webform_submission:values:staff_note]';
    $sid = $this->postSubmission($webform, ['first_name' => $input]);

    // Check that the configured default resolves and submitted text does not.
    $this->assertNotEmpty($sid);
    $submission = WebformSubmission::load($sid);
    $this->assertSame($input, $submission->getElementData('first_name'));
    $this->assertStringStartsWith('Reference: ', $submission->getElementData('confirmation_number'));
    $this->assertStringNotContainsString($response_token, $submission->getElementData('confirmation_number'));
    $this->assertStringContainsString(' for ' . $webform->label(), $submission->getElementData('confirmation_number'));

    // Check that outbound data and the reflected response keep the input literal.
    $this->assertSession()->responseContains('first_name: &#039;' . $input . '&#039;');
    $this->assertSession()->responseContains('Echo: ' . $input);

    // Check that an edited default value remains literal.
    $edited_default = 'Edited ' . $response_token;
    $sid = $this->postSubmission($webform, ['confirmation_number' => $edited_default]);
    $this->assertNotEmpty($sid);
    $submission = WebformSubmission::load($sid);
    $this->assertSame($edited_default, $submission->getElementData('confirmation_number'));

    // Check that loading a draft does not expand its submitted value.
    $draft_sid = $this->postSubmission($webform, ['first_name' => $input], 'Save Draft');
    $this->assertNotEmpty($draft_sid);
    $this->drupalGet('/webform/' . $webform->id());
    $this->assertSession()->fieldValueEquals('first_name', $input);
    $this->submitForm([], 'Submit');
    $this->assertSame($input, $this->loadSubmission($draft_sid)->getElementData('first_name'));

    // Check that editing a submission leaves submitted tokens literal.
    $this->drupalGet("/webform/{$webform->id()}/submissions/$sid/edit");
    $this->assertSession()->fieldValueEquals('confirmation_number', $edited_default);

    // Check that URL prepopulation leaves tokens literal on a new form.
    $this->drupalGet('/webform/' . $webform->id(), ['query' => ['first_name' => $input]]);
    $this->assertSession()->fieldValueEquals('first_name', $input);
  }

}
