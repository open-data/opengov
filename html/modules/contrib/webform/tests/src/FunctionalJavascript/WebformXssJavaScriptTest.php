<?php

namespace Drupal\Tests\webform\FunctionalJavascript;

/**
 * Tests webform XSS JavaScript.
 *
 * @group webform_javascript
 */
class WebformXssJavaScriptTest extends WebformWebDriverTestBase {

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = [
    'test_element_description',
  ];

  /**
   * Tests HTML filtering and safe browser navigation.
   */
  public function testFilterAndNavigation(): void {
    $this->drupalGet('/webform/test_element_description');
    $this->assertSession()->waitForElement('css', '.js-webform-tooltip-element');

    // Check that default editor-supported tags and safe attributes are preserved.
    $filtered_markup = $this->filterHtml('<h2 id="heading">Heading</h2><blockquote cite="https://www.drupal.org">Quote</blockquote><ol start="2" reversed type="A"><li><strong>Bold</strong> <em>italic</em> <sub>sub</sub> <sup>sup</sup> <a href="https://www.drupal.org" hreflang="en">Drupal</a></li></ol>');
    $this->assertEquals('<h2>Heading</h2><blockquote>Quote</blockquote><ol start="2" reversed=""><li><strong>Bold</strong> <em>italic</em> <sub>sub</sub> <sup>sup</sup> <a href="https://www.drupal.org">Drupal</a></li></ol>', $filtered_markup);

    // Check that unsupported tags, event attributes, and unsafe URLs are removed.
    $filtered_markup = $this->filterHtml('<webform-unsafe>Text</webform-unsafe><img src="javascript:alert(1)" onerror="window.webformXssExecuted = true"><a href="javascript:alert(1)" onclick="window.webformXssClicked = true">Unsafe link</a>');
    $this->assertEquals('Text<img><a>Unsafe link</a>', $filtered_markup);
    $this->assertFalse((bool) $this->getSession()->evaluateScript('window.webformXssExecuted === true || window.webformXssClicked === true'));

    // Check that configured allowed tags are used by the JavaScript filter.
    \Drupal::configFactory()
      ->getEditable('webform.settings')
      ->set('element.allowed_tags', 'a h2 span')
      ->save();
    $this->drupalGet('/webform/test_element_description');
    $this->assertSession()->waitForElement('css', '.js-webform-tooltip-element');
    $filtered_markup = $this->filterHtml('<span class="status">Text</span><em>Emphasis</em><a href="https://www.drupal.org" hreflang="en">Drupal</a>');
    \Drupal::configFactory()
      ->getEditable('webform.settings')
      ->set('element.allowed_tags', 'admin')
      ->save();
    $this->assertEquals('<span>Text</span>Emphasis<a href="https://www.drupal.org">Drupal</a>', $filtered_markup);

    // Check URL validation used by browser navigation.
    $this->assertTrue((bool) $this->getSession()->evaluateScript(
      "Drupal.webform.xss.isAllowedUrl('/webform/test_element_description')"
    ));
    $this->assertFalse((bool) $this->getSession()->evaluateScript(
      "Drupal.webform.xss.isAllowedUrl('javascript:void(0)')"
    ));
    $this->assertFalse((bool) $this->getSession()->evaluateScript(
      "Drupal.webform.xss.isAllowedUrl(' //example.invalid/elsewhere')"
    ));
    $this->assertFalse((bool) $this->getSession()->evaluateScript(
      "Drupal.webform.xss.isAllowedUrl('mailto:person@example.invalid')"
    ));
    $this->assertTrue((bool) $this->getSession()->evaluateScript(
      "Drupal.webform.xss.isAllowedUrl('mailto:person@example.invalid', ['', 'http:', 'https:', 'mailto:', 'tel:'], false)"
    ));

    // Check navigation from an administration table row.
    $this->drupalLogin($this->drupalCreateUser(['administer webform']));
    $this->drupalGet('/admin/structure/webform');

    // Use a local table so the click behavior can be tested with safe values.
    $this->getSession()->executeScript(<<<'JS'
const table = document.createElement('table');
table.className = 'webform-results-table';
table.innerHTML = '<tbody><tr data-webform-href="javascript:void(window.webformRowExecuted=true)"><td>Open</td></tr></tbody>';
document.body.appendChild(table);
Drupal.behaviors.webformTableRowHref.attach(document);
window.webformRowExecuted = false;
table.querySelector('td').click();
JS
    );
    $this->assertFalse((bool) $this->getSession()->evaluateScript(
      'window.webformRowExecuted === true'
    ));

    $this->getSession()->executeScript(<<<'JS'
const row = document.querySelector('.webform-results-table tr');
row.setAttribute('data-webform-href', ' //example.invalid/elsewhere');
row.querySelector('td').click();
JS
    );
    $this->assertSession()->addressEquals('/admin/structure/webform');

    $this->getSession()->executeScript(<<<'JS'
const row = document.querySelector('.webform-results-table tr');
row.setAttribute('data-webform-href', '/admin/structure/webform/add');
row.querySelector('td').click();
JS
    );
    $this->assertSession()->waitForElement('css', 'form');
    $this->assertSession()->addressEquals('/admin/structure/webform/add');
  }

  /**
   * Filters HTML using Webform's JavaScript XSS helper.
   *
   * @param string $html
   *   The HTML to filter.
   *
   * @return string
   *   The filtered HTML.
   */
  protected function filterHtml(string $html): string {
    $html = json_encode($html);
    $script = <<<JS
(function () {
  return Drupal.webform.xss.filter($html);
})();
JS;
    return $this->getSession()->evaluateScript($script);
  }

}
