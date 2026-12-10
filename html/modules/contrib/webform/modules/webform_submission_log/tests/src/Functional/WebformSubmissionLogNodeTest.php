<?php

namespace Drupal\Tests\webform_submission_log\Functional;

use Drupal\Tests\webform_node\Functional\WebformNodeBrowserTestBase;
use Drupal\Tests\webform_submission_log\Traits\WebformSubmissionLogTrait;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\webform_access\Entity\WebformAccessGroup;
use Drupal\webform_access\Entity\WebformAccessType;

/**
 * Tests for webform node submission log.
 *
 * @group webform_submission_log
 */
class WebformSubmissionLogNodeTest extends WebformNodeBrowserTestBase {

  use WebformSubmissionLogTrait;

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['block', 'webform', 'webform_access', 'webform_node', 'webform_submission_log'];

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = ['test_submission_log'];

  /**
   * Tests webform submission log.
   */
  public function testSubmissionLog(): void {
    global $base_path;

    $assert_session = $this->assertSession();

    $node = $this->createWebformNode('test_submission_log');
    $nid = $node->id();

    $sid = $this->postNodeSubmission($node);
    $submission = WebformSubmission::load($sid);
    $log = $this->getLastSubmissionLog();
    $this->assertEquals($log->lid, 1);
    $this->assertEquals($log->sid, 1);
    $this->assertEquals($log->uid, 0);
    $this->assertEquals($log->handler_id, '');
    $this->assertEquals($log->operation, 'submission created');
    $this->assertEquals($log->message, '@title created.');
    $this->assertEquals($log->variables, ['@title' => $submission->label()]);
    $this->assertEquals($log->webform_id, 'test_submission_log');
    $this->assertEquals($log->entity_type, 'node');
    $this->assertEquals($log->entity_id, $node->id());

    // Login.
    $this->drupalLogin($this->rootUser);

    // Check webform node results log table has record.
    $this->drupalGet("node/$nid/webform/results/log");
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains('No log messages available.');
    $assert_session->responseContains('<a href="' . $base_path . 'node/' . $nid . '/webform/submission/' . $sid . '/log">' . $sid . '</a>');
    $assert_session->responseContains($this->t('@title created.', ['@title' => $submission->label()]));

    // Check webform node submission log tab.
    $this->drupalGet("node/$nid/webform/submission/$sid/log");
    $assert_session->statusCodeEquals(200);

    // Check that a source-scoped group only grants access to its node's log.
    $webform = Webform::load('test_submission_log');
    $node_b = $this->createWebformNode($webform->id(), ['title' => 'Other source']);

    $sid_b = $this->postNodeSubmission($node_b);
    $sid_bare = $this->postSubmission($webform);
    $other_webform = $webform->createDuplicate();
    $other_webform->set('id', 'test_submission_log_other');
    $other_webform->save();
    $other_submission = WebformSubmission::create([
      'webform_id' => $other_webform->id(),
      'entity_type' => 'node',
      'entity_id' => $nid,
    ]);
    $other_submission->save();
    $sid_other_webform = $other_submission->id();

    $owner = $this->drupalCreateUser([
      'access content',
      'access webform submission log',
      'view webform submissions own node',
    ]);
    $node->setOwnerId($owner->id());
    $node->save();

    $member = $this->drupalCreateUser([
      'access content',
      'access webform submission log',
    ]);
    WebformAccessType::create([
      'id' => 'log_reader',
      'label' => 'Log reader',
    ])->save();
    $group = WebformAccessGroup::create([
      'id' => 'log_readers',
      'type' => 'log_reader',
      'label' => 'Log readers',
      'permissions' => ['view_any'],
    ]);
    $group->addEntityId('node', $nid, 'webform', $webform->id());
    $group->addUserId($member->id());
    $group->save();

    $this->drupalLogin($member);

    $log_path = '/admin/structure/webform/manage/' . $webform->id() . '/results/log';
    // Check that the unqualified webform log is denied.
    $this->drupalGet($log_path);
    $assert_session->statusCodeEquals(403);

    // Check that the node log contains only the allowed submission.
    $this->drupalGet('/node/' . $nid . '/webform/results/log');
    $assert_session->statusCodeEquals(200);
    $assert_session->responseContains('>' . $sid . '</a>');
    $assert_session->responseNotContains('>' . $sid_b . '</a>');
    $assert_session->responseNotContains('>' . $sid_bare . '</a>');

    // Check that the submission log route enforces the same node scope.
    $this->drupalGet('/node/' . $nid . '/webform/submission/' . $sid . '/log');
    $assert_session->statusCodeEquals(200);
    $this->drupalGet('/node/' . $nid . '/webform/submission/' . $sid_b . '/log');
    $assert_session->statusCodeEquals(403);
    $this->drupalGet('/node/' . $nid . '/webform/submission/' . $sid_bare . '/log');
    $assert_session->statusCodeEquals(403);
    $this->drupalGet('/node/' . $nid . '/webform/submission/' . $sid_other_webform . '/log');
    $assert_session->statusCodeEquals(403);

    // Check that the source query filters log rows to the allowed node.
    $this->drupalGet($log_path, [
      'query' => [
        'source_entity_type' => 'node',
        'source_entity_id' => $nid,
      ],
    ]);
    $assert_session->statusCodeEquals(200);
    $assert_session->responseContains('>' . $sid . '</a>');
    $assert_session->responseNotContains('>' . $sid_b . '</a>');
    $assert_session->responseNotContains('>' . $sid_bare . '</a>');

    // Check the node owner's own-node permission without an access group.
    $this->drupalLogin($owner);
    $this->drupalGet('/node/' . $nid . '/webform/submission/' . $sid . '/log');
    $assert_session->statusCodeEquals(200);
    $this->drupalGet('/node/' . $nid . '/webform/submission/' . $sid_b . '/log');
    $assert_session->statusCodeEquals(403);

    // A submission without a source still has a log on its admin route.
    $this->drupalLogin($this->rootUser);
    $this->drupalGet('/admin/structure/webform/manage/' . $webform->id() . '/submission/' . $sid_bare . '/log');
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains('No log messages available.');
  }

}
