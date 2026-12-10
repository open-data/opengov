<?php

namespace Drupal\Tests\webform\Functional\Element;

use Drupal\node\Entity\Node;
use Drupal\Tests\webform\Functional\WebformBrowserTestBase;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;

/**
 * Tests access to entities referenced by a submission.
 *
 * @group webform
 */
class WebformEntityReferenceAccessTest extends WebformBrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['node', 'webform'];

  /**
   * Tests that a submission does not expose an inaccessible entity.
   */
  public function testReferencedEntityAccess(): void {
    $this->drupalCreateContentType(['type' => 'article']);
    $nodes = [];
    foreach (['default', 'link', 'label', 'text', 'multiple'] as $format) {
      $nodes[$format] = Node::create([
        'type' => 'article',
        'title' => "Unpublished $format reference marker",
        'status' => 0,
      ]);
      $nodes[$format]->save();
    }

    $webform = Webform::create([
      'id' => 'reference_access',
      'title' => 'Reference access',
      'elements' => "default_reference:\n  '#type': webform_entity_select\n  '#title': Default reference\n  '#target_type': node\n  '#format': default\nlink_reference:\n  '#type': webform_entity_select\n  '#title': Link reference\n  '#target_type': node\n  '#format': link\nlabel_reference:\n  '#type': webform_entity_select\n  '#title': Label reference\n  '#target_type': node\n  '#format': label\ntext_reference:\n  '#type': webform_entity_select\n  '#title': Text reference\n  '#target_type': node\n  '#format': text\nmultiple_reference:\n  '#type': webform_entity_checkboxes\n  '#title': Multiple reference\n  '#target_type': node\n",
    ]);
    $webform->save();
    $submission = WebformSubmission::create([
      'webform_id' => $webform->id(),
      'data' => [
        'default_reference' => $nodes['default']->id(),
        'link_reference' => $nodes['link']->id(),
        'label_reference' => $nodes['label']->id(),
        'text_reference' => $nodes['text']->id(),
        'multiple_reference' => [$nodes['multiple']->id()],
      ],
    ]);
    $submission->save();

    $allowed_viewer = $this->drupalCreateUser([
      'access content',
      'view any webform submission',
      'bypass node access',
    ]);
    $submission_path = "/admin/structure/webform/manage/reference_access/submission/{$submission->id()}";
    $this->drupalLogin($allowed_viewer);
    $this->drupalGet($submission_path);
    $this->assertSession()->statusCodeEquals(200);
    foreach ($nodes as $format => $node) {
      $this->assertSession()->responseContains("Unpublished $format reference marker");
    }
    $this->getExport($webform, ['entity_reference_items' => 'id,title,url']);
    $this->assertSession()->responseContains('Unpublished default reference marker');
    $this->assertSession()->responseContains('Unpublished multiple reference marker');

    $viewer = $this->drupalCreateUser(['access content', 'view any webform submission']);
    $this->drupalLogin($viewer);
    $this->drupalGet($nodes['default']->toUrl('canonical'));
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalGet($submission_path);
    $this->assertSession()->statusCodeEquals(200);
    foreach ($nodes as $format => $node) {
      $this->assertSession()->responseNotContains("Unpublished $format reference marker");
    }

    // Export options from the URL cannot reveal inaccessible references.
    $export_options = [
      [],
      ['webform_entity_reference_view' => 1],
      ['access_check' => 0],
      ['exporter' => 'table', 'webform_entity_reference_view' => 1],
    ];
    foreach ($export_options as $options) {
      $this->getExport($webform, $options + ['entity_reference_items' => 'id,title,url']);
      $this->assertSession()->statusCodeEquals(200);
      foreach ($nodes as $format => $node) {
        $this->assertSession()->responseNotContains("Unpublished $format reference marker");
        $this->assertSession()->responseNotContains($node->toUrl('canonical', ['absolute' => TRUE])->toString());
      }
    }

    // Drush exports deliberately disable access checking for site operators.
    /** @var \Drupal\webform\WebformSubmissionExporterInterface $exporter */
    $exporter = \Drupal::service('webform_submission.exporter');
    $exporter->setWebform($webform);
    $exporter->setSourceEntity(NULL);
    $exporter->setExporter(['access_check' => FALSE] + $exporter->getDefaultExportOptions());
    $account_switcher = \Drupal::service('account_switcher');
    $account_switcher->switchTo($viewer);
    try {
      $exporter->generate();
      $export_path = $exporter->getExportFilePath();
      $contents = file_get_contents($export_path);
      $this->assertStringContainsString('Unpublished default reference marker', $contents);
      $this->assertStringContainsString('Unpublished multiple reference marker', $contents);
    }
    finally {
      $account_switcher->switchBack();
      if (isset($export_path)) {
        @unlink($export_path);
      }
    }
  }

}
