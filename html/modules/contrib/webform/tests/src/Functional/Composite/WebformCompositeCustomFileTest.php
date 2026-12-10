<?php

namespace Drupal\Tests\webform\Functional\Composite;

use Drupal\file\Entity\File;
use Drupal\Tests\webform\Functional\Element\WebformElementManagedFileTestBase;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;

/**
 * Tests for custom composite element.
 *
 * @group webform
 */
class WebformCompositeCustomFileTest extends WebformElementManagedFileTestBase {

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = ['test_composite_custom_file'];

  /**
   * Test custom composite element.
   */
  public function testCustom(): void {
    $assert_session = $this->assertSession();

    $webform = Webform::load('test_composite_custom_file');

    $first_file = $this->files[0];

    /* ********************************************************************** */

    // Upload file while adding a new row to the composite element.
    $this->drupalGet('webform/test_composite_custom_file');
    $edit = [
      'webform_custom_composite_file[items][0][_item_][textfield]' => '{textfield}',
      'files[webform_custom_composite_file_items_0__item__managed_file]' => \Drupal::service('file_system')->realpath($first_file->uri),
    ];
    $this->submitForm($edit, 'webform_custom_composite_file_table_add');

    // Check that file was uploaded.
    $assert_session->responseContains(basename($first_file->uri));

    // Add another empty row and check that file is still uploaded and attached.
    $this->submitForm([], 'webform_custom_composite_file_table_add');
    $assert_session->responseContains(basename($first_file->uri));

    // Submit the file and the text field.
    $this->submitForm([], 'Submit');
    $sid = $this->getLastSubmissionId($webform);

    $webform_submission = WebformSubmission::load($sid);

    $fid = $this->getLastFileId();
    /** @var \Drupal\file\FileInterface $file */
    $file = File::load($fid);

    // Check the composite file is attached to the email.
    $assert_session->responseContains('<label>Attachments</label>');
    $assert_session->responseContains('<strong><a href="' . $file->createFileUrl(FALSE) . '">' . $file->getFileName() . '</a></strong> (text/plain) - 1 KB');

    // Check file permanent.
    $this->assertTrue($file->isPermanent());

    // Check file upload.
    $element_data = $webform_submission->getElementData('webform_custom_composite_file');
    $this->assertEquals($element_data[0]['managed_file'], $fid, 'Test file was upload to the current submission');

    // Check test file file usage.
    $this->assertSame(['webform' => ['webform_submission' => [$sid => '1']]], $this->fileUsage->listUsage($file), 'The file has 1 usage.');

    // Check test file uploaded file path.
    $this->assertEquals($file->getFileUri(), 'private://webform/test_composite_custom_file/' . $sid . '/' . $first_file->filename);

    // Check that test file exists.
    $this->assertFileExists($file->getFileUri());

    // Login as root user.
    $this->drupalLogin($this->rootUser);

    // Check that the file exists on the submission edit form.
    $this->drupalGet("/admin/structure/webform/manage/test_composite_custom_file/submission/$sid/edit");
    $assert_session->linkExists($file->getFileName());

    // Check that test file still exists as more items are be added to the
    // composite element.
    $this->submitForm([], 'webform_custom_composite_file_table_add');
    $assert_session->linkExists($file->getFileName());

    // Add a second file, then reorder the rows. Each saved file must follow
    // its row, even when its index changes.
    $second_file = $this->files[1];
    $edit_url = "/admin/structure/webform/manage/test_composite_custom_file/submission/$sid/edit";
    $this->submitForm([
      'webform_custom_composite_file[items][1][_item_][textfield]' => 'second',
      'files[webform_custom_composite_file_items_1__item__managed_file]' =>
        \Drupal::service('file_system')->realpath($second_file->uri),
    ], 'webform_custom_composite_file_table_add');
    $second_fid = $this->getLastFileId();
    $assert_session->linkExists($second_file->filename);
    $this->submitForm([], 'Save');
    // The browser request updates the submission in a separate PHP process.
    \Drupal::entityTypeManager()->getStorage('webform_submission')->resetCache([$sid]);
    $webform_submission = WebformSubmission::load($sid);
    $this->assertSame([(int) $fid, (int) $second_fid], array_map(
      static fn ($row) => (int) $row['managed_file'],
      $webform_submission->getElementData('webform_custom_composite_file')
    ));
    $this->drupalGet($edit_url);
    $this->submitForm([
      'webform_custom_composite_file[items][0][weight]' => 1,
      'webform_custom_composite_file[items][1][weight]' => 0,
    ], 'Save');
    \Drupal::entityTypeManager()->getStorage('webform_submission')->resetCache([$sid]);
    $webform_submission = WebformSubmission::load($sid);
    $element_data = $webform_submission->getElementData('webform_custom_composite_file');
    $this->assertSame([(int) $second_fid, (int) $fid], array_map(
      static fn ($row) => (int) $row['managed_file'],
      $element_data
    ));
    $this->drupalGet($edit_url);
    $assert_session->linkExists($file->getFileName());
    $assert_session->linkExists($second_file->filename);

    // A file saved in another composite element cannot be reused here.
    $foreign_file = File::create([
      'uri' => $this->files[2]->uri,
      'filename' => basename($this->files[2]->uri),
      'uid' => 0,
      'status' => 1,
    ]);
    $foreign_file->save();
    $webform_submission->setElementData('webform_custom_composite_file_advanced', [
      ['managed_file' => $foreign_file->id(), 'textfield' => 'other element'],
    ]);
    $webform_submission->save();
    $this->drupalGet($edit_url);
    $this->getSession()->getPage()->find('css',
      'input[name="webform_custom_composite_file[items][0][_item_][managed_file][fids]"]'
    )->setValue((string) $foreign_file->id());
    $this->submitForm([], 'webform_custom_composite_file_table_add');
    $assert_session->responseContains('The uploaded file is invalid.');

    // Query text replaces the composite while query file IDs are discarded.
    $webform->setSetting('form_prepopulate', TRUE);
    $webform->save();
    $this->drupalGet($edit_url, [
      'query' => [
        'webform_custom_composite_file' => [
          ['managed_file' => $foreign_file->id(), 'textfield' => 'query text'],
        ],
      ],
    ]);
    $assert_session->linkNotExists($file->getFileName());
    $assert_session->linkNotExists($second_file->filename);
    $assert_session->fieldValueEquals(
      'webform_custom_composite_file[items][0][_item_][textfield]',
      'query text'
    );

    $this->submitForm([], 'Save');
    \Drupal::entityTypeManager()->getStorage('webform_submission')->resetCache([$sid]);
    $webform_submission = WebformSubmission::load($sid);
    $saved_rows = $webform_submission->getElementData('webform_custom_composite_file');
    $this->assertEmpty($saved_rows[0]['managed_file'] ?? NULL);
    $this->assertSame('query text', $saved_rows[0]['textfield']);
  }

}
