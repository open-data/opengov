<?php

namespace Drupal\Tests\webform\Unit\Utility;

use Drupal\Tests\UnitTestCase;
use Drupal\webform\Utility\WebformHostsHelper;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests URL host allowlist validation.
 *
 * @group webform
 */
class WebformHostsHelperTest extends UnitTestCase {

  /**
   * Tests URL host allowlist validation.
   */
  #[DataProvider('urlProvider')]
  public function testIsUrlAllowed(string $url, array $hosts, bool $expected): void {
    $this->assertSame($expected, WebformHostsHelper::isUrlAllowed($url, $hosts));
  }

  /**
   * Provides URL host allowlist validation cases.
   */
  public static function urlProvider(): array {
    return [
      'exact host' => ['https://files.example.com/file.txt', ['files.example.com'], TRUE],
      'HTTP scheme' => ['http://files.example.com/file.txt', ['files.example.com'], TRUE],
      'case insensitive' => ['https://FILES.EXAMPLE.COM/file.txt', ['files.example.com'], TRUE],
      'trailing dots' => ['https://files.example.com./file.txt', ['files.example.com.'], TRUE],
      'wildcard subdomain' => ['https://files.example.com/file.txt', ['*.example.com'], TRUE],
      'wildcard nested subdomain' => ['https://private.files.example.com/file.txt', ['*.example.com'], TRUE],
      'wildcard excludes apex' => ['https://example.com/file.txt', ['*.example.com'], FALSE],
      'global wildcard' => ['https://files.example.com/file.txt', ['*'], TRUE],
      'unlisted host' => ['https://example.com/file.txt', ['files.example.com'], FALSE],
      'FTP rejected' => ['ftp://files.example.com/file.txt', ['files.example.com'], FALSE],
      'file scheme rejected' => ['file://files.example.com/file.txt', ['files.example.com'], FALSE],
      'username rejected' => ['https://user@files.example.com/file.txt', ['files.example.com'], FALSE],
      'password rejected' => ['https://user:password@files.example.com/file.txt', ['files.example.com'], FALSE],
      'backslash in authority rejected' => ['https://files.example.com\\evil.example/file.txt', ['*'], FALSE],
      'backslash before at sign rejected' => ['https://files.example.com\\@evil.example/file.txt', ['*'], FALSE],
      'backslash userinfo rejected' => ['https://evil.example\\@files.example.com/file.txt', ['files.example.com'], FALSE],
      'malformed URL' => ['not a URL', ['files.example.com'], FALSE],
      'malformed host' => ['https://[not-an-ip-address]/file.txt', ['[not-an-ip-address]'], FALSE],
      'unescaped whitespace' => ['https://files.example.com/a file.txt', ['files.example.com'], FALSE],
      'non-string host ignored' => ['https://files.example.com/file.txt', [FALSE, 'files.example.com'], TRUE],
      'non-default port rejected' => ['http://files.example.com:8099/file.txt', ['files.example.com'], FALSE],
      'non-default port rejected for wildcard' => ['http://a.example.com:8099/file.txt', ['*.example.com'], FALSE],
      'explicit default port' => ['https://files.example.com:443/file.txt', ['files.example.com'], TRUE],
      'https on port 80 rejected' => ['https://files.example.com:80/file.txt', ['files.example.com'], FALSE],
      'allowed port' => ['http://files.example.com:8099/file.txt', ['files.example.com:8099'], TRUE],
      'allowed port only' => ['http://files.example.com/file.txt', ['files.example.com:8099'], FALSE],
      'other port rejected' => ['http://files.example.com:8098/file.txt', ['files.example.com:8099'], FALSE],
      'wildcard with port' => ['http://a.example.com:8099/file.txt', ['*.example.com:8099'], TRUE],
      'global wildcard any port' => ['http://files.example.com:8099/file.txt', ['*'], TRUE],
    ];
  }

}
