<?php

namespace Drupal\Tests\webform\Functional\Exporter;

use Drupal\Tests\webform\Functional\WebformBrowserTestBase;
use Drupal\webform\Entity\Webform;

/**
 * Tests HTML table export title escaping.
 *
 * @group webform
 */
class WebformTableExporterTitleEscapingTest extends WebformBrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['webform'];

  /**
   * Tests that a webform title stays text in the exported HTML document.
   */
  public function testTitleEscaping(): void {
    $webform = Webform::create([
      'id' => 'table_export_title',
      'title' => 'Test </title><img src=x onerror="window.webformXssExecuted=true">',
      'elements' => "name:\n  '#type': textfield\n  '#title': Name\n",
    ]);
    $webform->save();

    $reviewer = $this->drupalCreateUser(['view any webform submission']);
    $this->drupalLogin($reviewer);
    $this->drupalGet('/admin/structure/webform/manage/table_export_title/results/download', [
      'query' => ['download' => 0, 'exporter' => 'table'],
    ]);

    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseHeaderContains('Content-Type', 'text/html');
    $this->assertSession()->responseNotContains('</title><img src=x onerror=');
    $this->assertSession()->responseContains('&lt;/title&gt;&lt;img');
  }

}
