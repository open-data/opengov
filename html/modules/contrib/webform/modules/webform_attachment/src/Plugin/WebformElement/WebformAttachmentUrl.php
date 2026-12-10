<?php

namespace Drupal\webform_attachment\Plugin\WebformElement;

use Drupal\Component\Render\FormattableMarkup;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Utility\WebformHostsHelper;
use Drupal\webform\WebformSubmissionInterface;
use Drupal\webform_attachment\Element\WebformAttachmentUrl as WebformAttachmentUrlElement;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Provides a 'webform_attachment_url' element.
 *
 * @WebformElement(
 *   id = "webform_attachment_url",
 *   label = @Translation("Attachment URL"),
 *   description = @Translation("Generates an attachment using a URL."),
 *   category = @Translation("File attachment elements"),
 * )
 */
class WebformAttachmentUrl extends WebformAttachmentBase {

  /**
   * {@inheritdoc}
   */
  public function prepare(array &$element, ?WebformSubmissionInterface $webform_submission = NULL): void {
    parent::prepare($element, $webform_submission);
    if ($this->isDisabled()) {
      $element['#access'] = FALSE;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function isEnabled() {
    return !$this->isDisabled();
  }

  /**
   * {@inheritdoc}
   */
  public function isDisabled() {
    return !is_array(WebformHostsHelper::getSettingsHosts(WebformAttachmentUrlElement::HOSTS_SETTING))
      || !parent::isEnabled();
  }

  /**
   * {@inheritdoc}
   */
  public function displayDisabledWarning(array $element): void {
    if (!is_array(WebformHostsHelper::getSettingsHosts(WebformAttachmentUrlElement::HOSTS_SETTING))) {
      $this->messenger()->addWarning($this->t("The Attachment URL element is disabled in settings.php. Contact a site administrator to enable <code>\$settings['webform_attachment_hosts']</code>."));
      return;
    }
    parent::displayDisabledWarning($element);
  }

  /**
   * {@inheritdoc}
   */
  protected function defineDefaultProperties() {
    return [
      'url' => '',
    ] + parent::defineDefaultProperties();
  }

  /**
   * {@inheritdoc}
   */
  protected function defineTranslatableProperties() {
    return array_merge(parent::defineTranslatableProperties(), ['url']);
  }

  /* ************************************************************************ */

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);
    $hosts = WebformHostsHelper::getSettingsHosts(WebformAttachmentUrlElement::HOSTS_SETTING);
    $hosts_configured = is_array($hosts) && $hosts !== [];
    if (!$hosts_configured) {
      $form['attachment']['url_hosts_message'] = [
        '#type' => 'webform_message',
        '#message_type' => 'warning',
        '#message_message' => $this->t("No attachment URL hosts are authorized. Ask a site administrator to add approved hosts to <code>\$settings['webform_attachment_hosts']</code> in settings.php."),
        '#message_close' => FALSE,
        '#attributes' => ['class' => ['webform-attachment-url-hosts-message']],
        '#access' => TRUE,
      ];
    }
    $host_placeholders = [];
    $host_arguments = [];
    if ($hosts_configured) {
      foreach (array_values(array_filter($hosts, 'is_string')) as $index => $host) {
        $placeholder = '@host_' . $index;
        $host_placeholders[] = '<code>' . $placeholder . '</code>';
        $host_arguments[$placeholder] = $host;
      }
    }
    $allowed_hosts = new FormattableMarkup(implode(', ', $host_placeholders), $host_arguments);
    $form['attachment']['url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('URL/path'),
      '#description' => $hosts_configured
        ? $this->t("Fixed and token-derived attachment URLs must use one of these approved hosts: @hosts. The allowlist is configured through <code>\$settings['webform_attachment_hosts']</code> in settings.php. The attachment's URL/path will never be displayed to end users.", ['@hosts' => $allowed_hosts])
        : $this->t("Make sure the attachment URL/path is publicly accessible. The attachment's URL/path will never be displayed to end users."),
      '#required' => TRUE,
      '#maxlength' => 2048,
      '#element_validate' => [[get_class($this), 'validateAttachmentUrl']],
    ];
    if (function_exists('imce_process_url_element')) {
      $url_element = &$form['attachment']['url'];
      imce_process_url_element($url_element, 'link');
      $form['#attached']['library'][] = 'webform/imce.input';
    }
    return $form;
  }

  /**
   * Form API callback. Validate url/path.
   *
   * @see \Drupal\Core\Render\Element\Url::validateUrl
   */
  public static function validateAttachmentUrl(array &$element, FormStateInterface $form_state): void {
    $value = trim($element['#value']);
    $form_state->setValueForElement($element, $value);

    // Prepend scheme and host to root relative path.
    if (str_starts_with($value, '/')) {
      $value = \Drupal::request()->getSchemeAndHttpHost() . $value;
    }

    // Skip validating [webform_submission] tokens which can't be replaced.
    if (str_contains($value, '[webform_submission:')) {
      $hosts = WebformHostsHelper::getSettingsHosts(WebformAttachmentUrlElement::HOSTS_SETTING);
      if (!is_array($hosts) || $hosts === []) {
        $form_state->setError($element, t('No attachment URL hosts are authorized in settings.php.'));
      }
      return;
    }

    // Validate URL formatting.
    if ($value !== '' && !UrlHelper::isValid($value, TRUE)) {
      $form_state->setError($element, t('The URL %url is not valid.', ['%url' => $value]));
      return;
    }

    if (!WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrlElement::HOSTS_SETTING, $value)) {
      $form_state->setError($element, t('The URL host is not authorized in settings.php.'));
      return;
    }

    // Validate URL access.
    try {
      $response = \Drupal::httpClient()->head($value, [
        'allow_redirects' => FALSE,
        'http_errors' => FALSE,
      ]);
      $status_code = $response->getStatusCode();
      if ($status_code < 200 || $status_code >= 300) {
        $form_state->setError($element, t('The URL <a href=":url">@url</a> is not available.', [':url' => $value, '@url' => $value]));
      }
    }
    catch (GuzzleException $e) {
      $form_state->setError($element, t('The URL <a href=":url">@url</a> is not available.', [':url' => $value, '@url' => $value]));
    }
  }

}
