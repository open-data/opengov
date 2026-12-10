<?php

namespace Drupal\Tests\webform_submission_export_import\Functional;

use Drupal\webform\Entity\Webform;

/**
 * Webform submission export/import access test.
 *
 * @group webform_submission_import_export
 */
class WebformSubmissionImportExportAccessTest extends WebformSubmissionImportExportTestBase {

  /**
   * Test submission export/import access controls.
   */
  public function testAccessControls(): void {
    $assert_session = $this->assertSession();
    $upload_url = '/admin/structure/webform/manage/test_submission_export_import/results/upload';

    // Check that submission edit access is not enough to upload imports.
    $account = $this->drupalCreateUser(['edit any webform submission']);
    $this->drupalLogin($account);
    $this->drupalGet($upload_url);
    $assert_session->statusCodeEquals(403);

    // Check that the dedicated permission grants access to upload imports.
    $account = $this->drupalCreateUser([
      'edit any webform submission',
      'access webform submission export import',
    ]);
    $this->drupalLogin($account);
    $this->drupalGet($upload_url);
    $assert_session->statusCodeEquals(200);
  }

  /**
   * Tests access to the import-compatible submission download.
   */
  public function testExportAccessControls(): void {
    $assert_session = $this->assertSession();
    $download_url = '/admin/structure/webform/manage/test_submission_export_import/results/download';
    $query = [
      'download' => 1,
      'exporter' => 'webform_submission_export_import',
    ];

    // The dedicated permission allows the import-compatible export.
    $account = $this->drupalCreateUser([
      'access content',
      'view any webform submission',
      'access webform submission export import',
    ]);
    $this->drupalLogin($account);
    $this->drupalGet($download_url);
    $assert_session->statusCodeEquals(200);
    $assert_session->elementExists('css', 'select[name="exporter"] option[value="webform_submission_export_import"]');
    $this->drupalGet($download_url, ['query' => $query]);
    $assert_session->statusCodeEquals(200);

    // Submission viewers must not receive the import-compatible export.
    $account = $this->drupalCreateUser([
      'access content',
      'view any webform submission',
    ]);
    $this->drupalLogin($account);
    $this->drupalGet($download_url);
    $assert_session->statusCodeEquals(200);
    $assert_session->elementNotExists('css', 'select[name="exporter"] option[value="webform_submission_export_import"]');
    $this->drupalGet($download_url, ['query' => ['download' => 1, 'exporter' => 'delimited']]);
    $assert_session->statusCodeEquals(200);

    // A saved restricted selection must not block the ordinary export form.
    $webform = Webform::load('test_submission_export_import');
    $webform->setState('results.export', ['exporter' => 'webform_submission_export_import']);
    $this->drupalGet($download_url);
    $assert_session->statusCodeEquals(200);
    $assert_session->fieldValueEquals('exporter', 'delimited');
    $assert_session->elementNotExists('css', 'select[name="exporter"] option[value="webform_submission_export_import"]');

    $this->drupalGet($download_url, ['query' => $query]);
    $assert_session->statusCodeEquals(403);
  }

}
