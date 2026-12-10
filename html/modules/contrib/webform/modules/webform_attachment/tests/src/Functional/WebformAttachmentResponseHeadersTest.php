<?php

namespace Drupal\Tests\webform_attachment\Functional;

use Drupal\Tests\webform\Functional\WebformBrowserTestBase;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;

// cspell:ignore shtm xhtm Müller Cller nosniff
/**
 * Tests webform attachment response headers.
 *
 * @group webform_attachment
 */
class WebformAttachmentResponseHeadersTest extends WebformBrowserTestBase {

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['token', 'webform_attachment'];

  /**
   * Tests attachment disposition without changing file contents.
   */
  public function testAttachmentDisposition(): void {
    $builder = $this->createUser([
      'access content',
      'create webform',
      'edit own webform',
    ]);
    $reviewer = $this->createUser([
      'access content',
      'view any webform submission',
    ]);

    $this->drupalLogin($reviewer);
    $cases = [
      'html', 'htm', 'shtml', 'shtm', 'xhtml', 'xht', 'xhtm', 'hta',
      'xml', 'svg', 'atom', 'txt', 'txt_download', 'pdf', 'pdf_download',
      'png', 'backslash', 'percent', 'space',
    ];
    foreach ($cases as $extension) {
      $attachment_name = match ($extension) {
        'html' => 'Müller-50%.html',
        'txt_download' => 'report.txt',
        'pdf_download' => 'report.pdf',
        'backslash' => 'a\\b.html',
        'percent' => '%',
        'space' => 'Quarterly report.html',
        default => 'report.' . $extension,
      };
      $webform = Webform::create([
        'id' => 'test_attachment_' . $extension,
        'title' => 'Test attachment response headers',
        'uid' => $builder->id(),
        'elements' => "webform_attachment_token:\n"
          . "  '#type': webform_attachment_token\n"
          . "  '#title': Report\n"
          . "  '#filename': '$attachment_name'\n"
          . "  '#template': '<script>alert(\"Hello\");</script><h1>Quarterly report</h1>'\n"
          . "  '#display_on': both\n"
          . (str_ends_with($extension, '_download') ? "  '#download': true\n" : ''),
      ]);
      $webform->save();

      $submission = WebformSubmission::create([
        'webform_id' => $webform->id(),
        'uid' => $builder->id(),
        'data' => [],
      ]);
      $submission->save();

      $filename = $extension === 'html' ? 'requested.html' : 'report.' . $extension;
      $this->drupalGet('/webform/' . $webform->id() . '/submissions/'
        . $submission->id()
        . '/attachment/webform_attachment_token/' . $filename);

      // Check that the reviewer can access the attachment.
      $this->assertSession()->statusCodeEquals(200);
      $this->assertSession()->responseContains('<h1>Quarterly report</h1>');
      $this->assertSession()->responseContains('<script>alert("Hello");</script>');
      // Check that HTML retains its content type.
      if (in_array($extension, ['html', 'htm', 'shtml', 'backslash'], TRUE)) {
        $this->assertStringStartsWith(
          'text/html', $this->getSession()->getResponseHeader('Content-Type')
        );
      }
      if (in_array($extension, ['pdf', 'pdf_download'], TRUE)) {
        $this->assertStringStartsWith(
          'application/pdf', $this->getSession()->getResponseHeader('Content-Type')
        );
      }

      // Check that the generated attachment name is used, not the route name.
      $disposition = $this->getSession()->getResponseHeader('Content-Disposition');
      $force_download = in_array($extension, [
        'html', 'htm', 'shtml', 'shtm', 'xhtml', 'xht', 'xhtm',
        'hta', 'xml', 'svg', 'atom', 'txt_download', 'pdf_download',
        'backslash', 'percent', 'space',
      ], TRUE);
      $this->assertStringStartsWith($force_download ? 'attachment;' : 'inline;', $disposition);
      if ($extension === 'html') {
        $this->assertStringContainsString('filename=Muller-50.html', $disposition);
        $this->assertStringContainsString("filename*=utf-8''M%C3%BCller-50%25.html", $disposition);
      }
      elseif ($extension === 'percent') {
        $this->assertStringContainsString('filename=attachment', $disposition);
        $this->assertStringContainsString("filename*=utf-8''%25", $disposition);
      }
      elseif ($extension === 'space') {
        $this->assertStringContainsString('filename=Quarterly-report.html', $disposition);
        $this->assertStringContainsString("filename*=utf-8''Quarterly%20report.html", $disposition);
      }
      elseif ($extension === 'backslash') {
        $this->assertStringContainsString('filename=ab.html', $disposition);
      }
      else {
        $this->assertStringContainsString('filename=' . $attachment_name, $disposition);
      }

      // Check that browsers do not sniff a different content type.
      $this->assertSame(
        'nosniff', $this->getSession()->getResponseHeader('X-Content-Type-Options')
      );
    }
  }

}
