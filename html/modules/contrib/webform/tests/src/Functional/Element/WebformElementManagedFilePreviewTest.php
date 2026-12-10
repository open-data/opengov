<?php

namespace Drupal\Tests\webform\Functional\Element;

use Drupal\file\Entity\File;
use Drupal\node\Entity\Node;
use Drupal\webform\Entity\Webform;

/**
 * Test for webform element managed file preview.
 *
 * @group webform
 */
class WebformElementManagedFilePreviewTest extends WebformElementManagedFileTestBase {

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['file', 'image', 'webform', 'webform_node', 'webform_share'];

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = ['test_element_managed_file_prev'];

  /**
   * Test image file upload.
   */
  public function testImageFileUpload(): void {
    global $base_url;

    $assert_session = $this->assertSession();

    // Check that anonymous users can not preview files.
    $this->drupalGet('/webform/test_element_managed_file_prev/test');
    $assert_session->responseContains('<span data-drupal-selector="edit-webform-image-file-file-1-filename" class="file file--mime-image-gif file--image">webform_image_file.gif</span>');
    $assert_session->responseContains('<span data-drupal-selector="edit-webform-audio-file-file-3-filename" class="file file--mime-audio-mpeg file--audio">webform_audio_file.mp3</span>');
    $assert_session->responseContains('<span data-drupal-selector="edit-webform-video-file-file-5-filename" class="file file--mime-video-mp4 file--video">webform_video_file.mp4</span>');
    $assert_session->responseContains('<span data-drupal-selector="edit-webform-document-file-file-7-filename" class="file file--mime-text-plain file--text">webform_document_file.txt</span>');

    // Login admin user.
    $this->drupalLogin($this->rootUser);

    // Check that authenticated users can preview files.
    $this->drupalGet('/webform/test_element_managed_file_prev/test');

    $assert_session->responseContains('<div class="webform-managed-file-preview webform-image-file-preview js-form-wrapper form-wrapper" data-drupal-selector="edit-webform-image-file-file-9-filename" id="edit-webform-image-file-file-9-filename">');
    $assert_session->responseContains('<a href="' . $base_url . '/system/files/webform/test_element_managed_file_prev/_sid_/webform_image_file_0.gif" class="js-webform-image-file-modal webform-image-file-modal">');

    $assert_session->responseContains('<div class="webform-managed-file-preview webform-audio-file-preview js-form-wrapper form-wrapper" data-drupal-selector="edit-webform-audio-file-file-11-filename" id="edit-webform-audio-file-file-11-filename">');
    $assert_session->responseContains('<source src="' . $base_url . '/system/files/webform/test_element_managed_file_prev/_sid_/webform_audio_file_0.mp3" type="audio/mpeg">');

    $assert_session->responseContains('<div class="webform-managed-file-preview webform-video-file-preview js-form-wrapper form-wrapper" data-drupal-selector="edit-webform-video-file-file-13-filename" id="edit-webform-video-file-file-13-filename">');
    $assert_session->responseContains('<source src="' . $base_url . '/system/files/webform/test_element_managed_file_prev/_sid_/webform_video_file_0.mp4" type="video/mp4">');

    $assert_session->responseContains('<div class="webform-managed-file-preview webform-document-file-preview js-form-wrapper form-wrapper" data-drupal-selector="edit-webform-document-file-file-15-filename" id="edit-webform-document-file-file-15-filename">');
    $assert_session->responseContains($base_url . '/system/files/webform/test_element_managed_file_prev/_sid_/webform_document_file_0.txt');

    // Check that a private file from another form cannot be previewed.
    $applicant = $this->drupalCreateUser();
    $builder = $this->drupalCreateUser([
      'create webform',
      'edit own webform',
      'access webform overview',
      'create webform content',
      'edit own webform content',
    ]);

    $application = Webform::create([
      'id' => 'job_application',
      'title' => 'Job application',
      'elements' => "resume:\n  '#type': webform_document_file\n  '#title': Resume\n  '#uri_scheme': private\n  '#file_extensions': txt\n",
    ]);
    $application->save();

    file_put_contents($this->files[0]->uri, 'private preview marker');
    $this->drupalLogin($applicant);
    $this->postSubmission($application, [
      'files[resume]' => \Drupal::service('file_system')->realpath($this->files[0]->uri),
    ]);
    $file = File::load($this->getLastFileId());
    $this->assertNotNull($file);
    $this->assertStringStartsWith('private://', $file->getFileUri());
    $private_contents = base64_encode(file_get_contents($file->getFileUri()));

    $survey = Webform::create([
      'id' => 'builder_survey',
      'title' => 'Builder survey',
      'uid' => $builder->id(),
      'elements' => "docs:\n  '#type': webform_document_file\n  '#title': Docs\n  '#file_preview': data\n  '#file_extensions': txt\n",
    ]);
    $survey->setSetting('share', TRUE);
    $survey->save();
    $query = ['_webform_variant[docs]' => $file->id()];

    $this->drupalLogin($builder);
    $this->drupalGet($file->createFileUrl(FALSE));
    $assert_session->statusCodeEquals(403);
    $this->drupalLogout();
    $this->drupalGet('/webform/builder_survey/share', ['query' => $query]);
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains($private_contents);

    $this->drupalLogin($builder);
    $this->drupalGet('/webform/builder_survey', ['query' => $query]);
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains($private_contents);

    // A builder can also supply a file ID through a node's default data.
    $node = Node::create([
      'type' => 'webform',
      'title' => 'Builder survey node',
      'uid' => $builder->id(),
      'status' => 1,
      'webform' => [
        'target_id' => $survey->id(),
        'default_data' => 'docs: ' . $file->id(),
        'status' => 1,
      ],
    ]);
    $node->save();

    $this->drupalGet($node->toUrl());
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains($private_contents);

    $this->drupalLogout();
    $this->drupalGet($node->toUrl());
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains($private_contents);

    // Anonymous ownership of a temporary file does not authorize default data
    // to restore it without the upload token.
    $file->setTemporary();
    $file->setOwnerId(0);
    $file->save();
    $this->drupalGet($node->toUrl());
    $assert_session->statusCodeEquals(200);
    $assert_session->responseNotContains($private_contents);
  }

}
