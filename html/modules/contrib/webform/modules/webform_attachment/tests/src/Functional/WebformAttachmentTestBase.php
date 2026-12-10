<?php

namespace Drupal\Tests\webform_attachment\Functional;

use Drupal\Core\Site\Settings;
use Drupal\Tests\webform\Functional\WebformBrowserTestBase;

/**
 * Provides common methods for Webform Attachment functional tests.
 */
abstract class WebformAttachmentTestBase extends WebformBrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'webform_attachment',
    'webform_attachment_test',
  ];

  /**
   * Sets the attachment URL host setting.
   *
   * @param mixed $hosts
   *   The attachment URL host setting value.
   */
  protected function setAttachmentUrlHosts(mixed $hosts): void {
    $this->writeSettings([
      'settings' => [
        'webform_attachment_hosts' => (object) [
          'value' => $hosts,
          'required' => TRUE,
        ],
      ],
    ]);
    Settings::initialize(DRUPAL_ROOT, $this->siteDirectory, $this->classLoader);
  }

}
