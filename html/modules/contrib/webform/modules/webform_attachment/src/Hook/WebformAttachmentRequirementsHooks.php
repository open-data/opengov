<?php

namespace Drupal\webform_attachment\Hook;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Site\Settings;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\webform\Utility\WebformHostsHelper;

/**
 * Requirements hooks for the Webform Attachment module.
 */
class WebformAttachmentRequirementsHooks {

  /**
   * Constructs a WebformAttachmentRequirementsHooks object.
   */
  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Implements hook_runtime_requirements().
   */
  #[Hook('runtime_requirements')]
  public function runtimeRequirements(): array {
    $settings = Settings::getAll();
    $setting_name = 'webform_attachment_hosts';
    $hosts = WebformHostsHelper::getSettingsHosts($setting_name);

    if ($hosts === FALSE) {
      return [];
    }

    if (!array_key_exists($setting_name, $settings)) {
      $requirement = [
        'value' => new TranslatableMarkup('Not configured'),
        'description' => new TranslatableMarkup("The <code>\$settings['webform_attachment_hosts']</code> setting must be defined in settings.php. Use an array of allowed hosts or <code>FALSE</code> to disable Attachment URL support."),
        'severity' => REQUIREMENT_ERROR,
      ];
    }
    elseif ($hosts === NULL) {
      $requirement = [
        'value' => new TranslatableMarkup('Invalid configuration'),
        'description' => new TranslatableMarkup("The <code>\$settings['webform_attachment_hosts']</code> setting must be an array of allowed hosts or <code>FALSE</code>."),
        'severity' => REQUIREMENT_ERROR,
      ];
    }
    elseif ($hosts === []) {
      $requirement = [
        'value' => new TranslatableMarkup('No hosts authorized'),
        'description' => new TranslatableMarkup('Attachment URL support is enabled, but no remote hosts are authorized.'),
        'severity' => REQUIREMENT_WARNING,
      ];
    }
    else {
      $requirement = [
        'value' => new TranslatableMarkup('Configured'),
        'description' => new TranslatableMarkup('Attachment URL hosts are controlled by settings.php.'),
        'severity' => REQUIREMENT_OK,
      ];
    }

    $requirement['title'] = new TranslatableMarkup('Webform Attachment URL hosts');
    return ['webform_attachment_hosts' => $requirement];
  }

  /**
   * Implements hook_update_requirements().
   */
  #[Hook('update_requirements')]
  public function updateRequirements(): array {
    $setting_name = 'webform_attachment_hosts';
    if (WebformHostsHelper::isSettingsHostsValid($setting_name)
      || !$this->hasAttachmentUrlElements()) {
      return [];
    }

    return [
      'webform_attachment_hosts' => [
        'title' => new TranslatableMarkup('Webform Attachment URL hosts'),
        'value' => new TranslatableMarkup('Configuration required'),
        'description' => new TranslatableMarkup("Existing webforms use the Attachment URL element. Define <code>\$settings['webform_attachment_hosts']</code> as an array of allowed hosts, an empty array, or <code>FALSE</code> in settings.php, then rerun database updates."),
        'severity' => REQUIREMENT_ERROR,
      ],
    ];
  }

  /**
   * Determines whether an existing webform contains an Attachment URL element.
   *
   * @return bool
   *   TRUE if an affected webform exists.
   */
  protected function hasAttachmentUrlElements(): bool {
    return (bool) $this->entityTypeManager
      ->getStorage('webform')
      ->getQuery()
      ->accessCheck(FALSE)
      ->condition('elements', "'#type': webform_attachment_url", 'CONTAINS')
      ->count()
      ->execute();
  }

}
