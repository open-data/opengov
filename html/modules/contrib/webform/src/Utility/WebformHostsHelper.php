<?php

namespace Drupal\webform\Utility;

use Drupal\Core\Site\Settings;

/**
 * Provides helper methods for validating URLs against a host allowlist.
 */
class WebformHostsHelper {

  /**
   * Determines whether a hosts setting is valid.
   *
   * @param string $name
   *   The settings.php setting name.
   *
   * @return bool
   *   TRUE if the setting is an array or FALSE.
   */
  public static function isSettingsHostsValid(string $name): bool {
    return static::getSettingsHosts($name) !== NULL;
  }

  /**
   * Gets a validated hosts setting.
   *
   * @param string $name
   *   The settings.php setting name.
   *
   * @return array|false|null
   *   The configured hosts, FALSE when explicitly disabled, or NULL when the
   *   setting is undefined or invalid.
   */
  public static function getSettingsHosts(string $name): array|false|null {
    $settings = Settings::getAll();
    if (!array_key_exists($name, $settings)) {
      return NULL;
    }

    $hosts = $settings[$name];
    return ($hosts === FALSE || is_array($hosts)) ? $hosts : NULL;
  }

  /**
   * Determines whether a URL is allowed by a hosts setting.
   *
   * @param string $settings_name
   *   The settings.php setting name.
   * @param string $url
   *   The URL to validate.
   *
   * @return bool
   *   TRUE if the URL is allowed.
   */
  public static function isSettingHostsUrlAllowed(string $settings_name, string $url): bool {
    $hosts = static::getSettingsHosts($settings_name);
    return is_array($hosts) && static::isUrlAllowed($url, $hosts);
  }

  /**
   * Determines whether a URL is allowed by a host allowlist.
   *
   * @param string $url
   *   The URL to validate.
   * @param array $hosts
   *   The allowed exact hosts and leading wildcard host patterns. An entry
   *   may end with ':PORT' to allow that port. Entries without a port only
   *   allow the scheme's default port (80 for http, 443 for https). '*'
   *   allows any host and port.
   *
   * @return bool
   *   TRUE if the URL is allowed.
   */
  public static function isUrlAllowed(string $url, array $hosts): bool {
    $url_parts = parse_url($url);
    if (filter_var($url, FILTER_VALIDATE_URL) === FALSE
      || !$url_parts
      || empty($url_parts['scheme'])
      || empty($url_parts['host'])
      || isset($url_parts['user'])
      || isset($url_parts['pass'])
      || !in_array(strtolower($url_parts['scheme']), ['http', 'https'], TRUE)) {
      return FALSE;
    }

    $host = strtolower(rtrim($url_parts['host'], '.'));
    $default_port = strtolower($url_parts['scheme']) === 'https' ? 443 : 80;
    $port = $url_parts['port'] ?? $default_port;
    foreach ($hosts as $allowed_host) {
      if (!is_string($allowed_host)) {
        continue;
      }

      $allowed_host = strtolower(trim($allowed_host));
      if ($allowed_host === '*') {
        return TRUE;
      }

      // An entry without a port only allows the scheme's default port, so an
      // allowed host name does not expose every service on that host.
      $allowed_port = $default_port;
      if (preg_match('/^([^:]+|\[[^\]]+\]):(\d+)$/', $allowed_host, $matches)) {
        $allowed_host = $matches[1];
        $allowed_port = (int) $matches[2];
      }
      if ($port !== $allowed_port) {
        continue;
      }

      $allowed_host = rtrim($allowed_host, '.');
      if ($allowed_host === '') {
        continue;
      }

      if (str_starts_with($allowed_host, '*.')) {
        $allowed_domain = substr($allowed_host, 2);
        if ($allowed_domain !== ''
          && $host !== $allowed_domain
          && str_ends_with($host, '.' . $allowed_domain)) {
          return TRUE;
        }
      }
      elseif (hash_equals($allowed_host, $host)) {
        return TRUE;
      }
    }

    return FALSE;
  }

}
