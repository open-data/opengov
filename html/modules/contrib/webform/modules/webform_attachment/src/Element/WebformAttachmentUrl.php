<?php

namespace Drupal\webform_attachment\Element;

use Drupal\webform\Utility\WebformHostsHelper;
use Drupal\webform\WebformSubmissionInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Provides a 'webform_attachment_url' element.
 *
 * @FormElement("webform_attachment_url")
 */
class WebformAttachmentUrl extends WebformAttachmentBase {

  /**
   * The settings.php key containing allowed attachment URL hosts.
   */
  public const HOSTS_SETTING = 'webform_attachment_hosts';

  /**
   * {@inheritdoc}
   */
  public function getInfo() {
    return parent::getInfo() + [
      '#url' => '',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function getFileContent(array $element, WebformSubmissionInterface $webform_submission) {
    $content = '';
    try {
      $url = $element['#url'];
      // URL can contain tokens.
      /** @var \Drupal\webform\WebformTokenManagerInterface $token_manager */
      $token_manager = \Drupal::service('webform.token_manager');
      $url = $token_manager->replace($url, $webform_submission);
      // Url can be a URI.
      $url = \Drupal::service('file_url_generator')->generateAbsoluteString($url) ?: $url;
      // Prepend scheme and host to root relative path.
      if (str_starts_with($url, '/')) {
        $url = \Drupal::request()->getSchemeAndHttpHost() . $url;
      }

      if (!WebformHostsHelper::isSettingHostsUrlAllowed(static::HOSTS_SETTING, $url)) {
        return '';
      }

      $response = \Drupal::httpClient()->get($url, [
        'allow_redirects' => FALSE,
        'http_errors' => FALSE,
      ]);
      $status_code = $response->getStatusCode();
      if ($status_code < 200 || $status_code >= 300) {
        return '';
      }
      $content = (string) $response->getBody();
    }
    catch (GuzzleException $exception) {
      return '';
    }
    return (!empty($element['#trim'])) ? trim($content) : $content;
  }

  /**
   * {@inheritdoc}
   */
  public static function getFileName(array $element, WebformSubmissionInterface $webform_submission) {
    if (!isset($element['#filename']) && !empty($element['#url'])) {
      /** @var \Drupal\webform\WebformTokenManagerInterface $token_manager */
      $token_manager = \Drupal::service('webform.token_manager');
      $url = $token_manager->replace($element['#url'], $webform_submission);
      return basename($url);
    }
    else {
      return parent::getFileName($element, $webform_submission);
    }
  }

}
