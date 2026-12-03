<?php

declare(strict_types=1);

namespace Drupal\Tests\js_cookie\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that the module installs and provides the js-cookie library.
 *
 * @group js_cookie
 */
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['js_cookie'];

  /**
   * Tests that the module is installed and the library is defined.
   */
  public function testLibraryDefinition(): void {
    $this->assertTrue($this->container->get('module_handler')->moduleExists('js_cookie'));

    $library = $this->container->get('library.discovery')->getLibraryByName('js_cookie', 'js-cookie');
    $this->assertIsArray($library);
    $this->assertNotEmpty($library['js'], 'The library provides a JS file (local or CDN fallback).');
  }

  /**
   * Tests the CDN fallback when the library is not installed locally.
   */
  public function testCdnFallback(): void {
    $library = $this->container->get('library.discovery')->getLibraryByName('js_cookie', 'js-cookie');
    $file = $library['js'][0]['data'];
    $this->assertStringContainsString('js.cookie.min.js', $file);
    $this->assertStringContainsString('3.0.8', $library['cdn']['js'] ? array_key_first($library['cdn']['js']) : '');
  }

}
