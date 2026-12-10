<?php

namespace Drupal\Tests\webform_attachment\Functional;

use Drupal\Core\Url;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\webform\Utility\WebformHostsHelper;
use Drupal\webform_attachment\Element\WebformAttachmentUrl;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

/**
 * Tests Webform Attachment URL host settings and requirements.
 *
 * @group webform_attachment
 */
class WebformAttachmentUrlTest extends WebformAttachmentTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'webform_attachment',
    'webform_attachment_test',
    'webform_ui',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Tests Attachment URL host settings and requirements.
   */
  public function testAttachmentUrl(): void {
    global $base_url;

    $assert_session = $this->assertSession();
    $update_url = Url::fromRoute('system.db_update');
    $this->drupalLogin($this->rootUser);
    $webform = Webform::load('test_attachment_url');
    $webform_submission = WebformSubmission::create(['webform_id' => $webform->id()]);

    // Check that a missing setting fails closed and blocks affected updates.
    /** @var \Drupal\webform\Plugin\WebformElementInterface $element_plugin */
    $element_plugin = \Drupal::service('plugin.manager.webform.element')->createInstance('webform_attachment_url');
    $this->assertFalse($element_plugin->isEnabled());
    $this->assertTrue($element_plugin->isDisabled());
    $this->assertNull(WebformHostsHelper::getSettingsHosts(WebformAttachmentUrl::HOSTS_SETTING));
    $this->assertFalse(WebformHostsHelper::isSettingsHostsValid(WebformAttachmentUrl::HOSTS_SETTING));
    $attachment_url_element = $webform->getElement('webform_attachment_url');
    $element_plugin->prepare($attachment_url_element, $webform_submission);
    $this->assertFalse($attachment_url_element['#access']);
    $this->assertFalse(WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrl::HOSTS_SETTING, 'https://files.example.com/file.txt'));
    $this->drupalGet('/admin/reports/status');
    $assert_session->pageTextContains('Webform Attachment URL hosts');
    $assert_session->pageTextContains('Not configured');
    $this->drupalGet($update_url, ['external' => TRUE]);
    $assert_session->pageTextContains('Existing webforms use the Attachment URL element.');

    // Check that an invalid setting fails closed and blocks affected updates.
    $this->setAttachmentUrlHosts('files.example.com');
    $element_plugin = \Drupal::service('plugin.manager.webform.element')->createInstance('webform_attachment_url');
    $this->assertFalse($element_plugin->isEnabled());
    $this->assertTrue($element_plugin->isDisabled());
    $this->assertNull(WebformHostsHelper::getSettingsHosts(WebformAttachmentUrl::HOSTS_SETTING));
    $this->assertFalse(WebformHostsHelper::isSettingsHostsValid(WebformAttachmentUrl::HOSTS_SETTING));
    $attachment_url_element = $webform->getElement('webform_attachment_url');
    $element_plugin->prepare($attachment_url_element, $webform_submission);
    $this->assertFalse($attachment_url_element['#access']);
    $this->assertFalse(WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrl::HOSTS_SETTING, 'https://files.example.com/file.txt'));
    $this->drupalGet('/admin/reports/status');
    $assert_session->pageTextContains('Invalid configuration');
    $this->drupalGet($update_url, ['external' => TRUE]);
    $assert_session->pageTextContains('Existing webforms use the Attachment URL element.');

    // Check that FALSE disables support and suppresses requirements checking.
    $this->setAttachmentUrlHosts(FALSE);
    $element_plugin = \Drupal::service('plugin.manager.webform.element')->createInstance('webform_attachment_url');
    $this->assertFalse($element_plugin->isEnabled());
    $this->assertTrue($element_plugin->isDisabled());
    $this->assertFalse(WebformHostsHelper::getSettingsHosts(WebformAttachmentUrl::HOSTS_SETTING));
    $this->assertTrue(WebformHostsHelper::isSettingsHostsValid(WebformAttachmentUrl::HOSTS_SETTING));
    $attachment_url_element = $webform->getElement('webform_attachment_url');
    $element_plugin->prepare($attachment_url_element, $webform_submission);
    $this->assertFalse($attachment_url_element['#access']);
    $this->assertFalse(WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrl::HOSTS_SETTING, 'https://files.example.com/file.txt'));
    $this->drupalGet('/admin/reports/status');
    $assert_session->pageTextNotContains('Webform Attachment URL hosts');
    $this->drupalGet($update_url, ['external' => TRUE]);
    $assert_session->pageTextNotContains('Existing webforms use the Attachment URL element.');
    $this->drupalGet('/admin/structure/webform/manage/test_attachment_url');
    $assert_session->pageTextContains('The Attachment URL element is disabled in settings.php.');
    $this->drupalGet('/admin/structure/webform/manage/test_attachment_url/element/add');
    $assert_session->pageTextNotContains('Attachment URL');

    // Check that an empty array permits updates but authorizes no hosts.
    $this->setAttachmentUrlHosts([]);
    $element_plugin = \Drupal::service('plugin.manager.webform.element')->createInstance('webform_attachment_url');
    $this->assertTrue($element_plugin->isEnabled());
    $this->assertFalse($element_plugin->isDisabled());
    $this->assertSame([], WebformHostsHelper::getSettingsHosts(WebformAttachmentUrl::HOSTS_SETTING));
    $this->assertTrue(WebformHostsHelper::isSettingsHostsValid(WebformAttachmentUrl::HOSTS_SETTING));
    $this->assertFalse(WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrl::HOSTS_SETTING, 'https://files.example.com/file.txt'));
    $this->drupalGet('/admin/reports/status');
    $assert_session->pageTextContains('No hosts authorized');
    $this->drupalGet($update_url, ['external' => TRUE]);
    $assert_session->pageTextNotContains('Existing webforms use the Attachment URL element.');
    $this->drupalGet('/admin/structure/webform/manage/test_attachment_url/element/webform_attachment_url/edit');
    $assert_session->pageTextContains('No attachment URL hosts are authorized.');
    $assert_session->elementExists('css', '.webform-attachment-url-hosts-message');

    // Check that builders see the escaped allowlist for configured hosts.
    $this->setAttachmentUrlHosts([
      'private-files.example.com',
      '<em>unsafe.example.com</em>',
    ]);
    $this->drupalGet('/admin/structure/webform/manage/test_attachment_url/element/webform_attachment_url/edit');
    $assert_session->elementNotExists('css', '.webform-attachment-url-hosts-message');
    $assert_session->pageTextContains('Fixed and token-derived attachment URLs must use one of these approved hosts');
    $assert_session->pageTextContains("\$settings['webform_attachment_hosts']");
    $assert_session->pageTextContains('private-files.example.com');
    $assert_session->responseContains('&lt;em&gt;unsafe.example.com&lt;/em&gt;');
    $assert_session->responseNotContains('<em>unsafe.example.com</em>');

    // Check that Webform configuration can still exclude the element.
    $this->config('webform.settings')
      ->set('element.excluded_elements.webform_attachment_url', 'webform_attachment_url')
      ->save();
    $element_plugin = \Drupal::service('plugin.manager.webform.element')->createInstance('webform_attachment_url');
    $this->assertFalse($element_plugin->isEnabled());
    $this->assertTrue($element_plugin->isDisabled());
    $this->config('webform.settings')
      ->clear('element.excluded_elements.webform_attachment_url')
      ->save();

    // Check that configured exact and wildcard hosts are enforced.
    $this->setAttachmentUrlHosts([
      'files.example.com',
      '*.trusted.example.com',
    ]);
    $this->assertTrue(WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrl::HOSTS_SETTING, 'https://FILES.EXAMPLE.COM./file.txt'));
    $this->assertTrue(WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrl::HOSTS_SETTING, 'http://cdn.trusted.example.com/file.txt'));
    $this->assertFalse(WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrl::HOSTS_SETTING, 'https://trusted.example.com/file.txt'));
    $this->assertFalse(WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrl::HOSTS_SETTING, 'https://example.com/file.txt'));
    $this->assertFalse(WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrl::HOSTS_SETTING, 'file://files.example.com/file.txt'));
    $this->assertFalse(WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrl::HOSTS_SETTING, 'https://user@files.example.com/file.txt'));
    $this->assertFalse(WebformHostsHelper::isSettingHostsUrlAllowed(WebformAttachmentUrl::HOSTS_SETTING, 'not a URL'));
    $this->drupalGet('/admin/reports/status');
    $assert_session->pageTextContains('Configured');
    $assert_session->pageTextNotContains('files.example.com');
    $this->drupalGet($update_url, ['external' => TRUE]);
    $assert_session->pageTextNotContains('Existing webforms use the Attachment URL element.');

    // Check Attachment URL links and downloads.
    $host = parse_url($base_url, PHP_URL_HOST);
    $this->assertIsString($host);
    $this->setAttachmentUrlHosts([$host]);
    $sid = $this->postSubmissionTest($webform);

    $this->drupalGet('/admin/structure/webform/manage/test_attachment_url/results/submissions');
    $assert_session->responseContains('<td><a href="' . $base_url . '/webform/test_attachment_url/submissions/' . $sid . '/attachment/webform_attachment_url/MAINTAINERS.txt">MAINTAINERS.txt</a></td>');
    $assert_session->responseContains('<td><a href="' . $base_url . '/webform/test_attachment_url/submissions/' . $sid . '/attachment/webform_attachment_path/drupalicon.png">drupalicon.png</a></td>');
    $assert_session->responseContains('<td><a href="' . $base_url . '/webform/test_attachment_url/submissions/' . $sid . '/attachment/webform_attachment_url_download/MAINTAINERS.txt">Download</a></td>');

    $this->drupalGet("/admin/structure/webform/manage/test_attachment_url/submission/$sid");
    $assert_session->responseNotContains('<a href="' . $base_url . '/webform/test_attachment_url/submissions/' . $sid . '/attachment/webform_attachment_url/MAINTAINERS.txt">MAINTAINERS.txt</a>');
    $assert_session->responseNotContains('<a href="' . $base_url . '/webform/test_attachment_url/submissions/' . $sid . '/attachment/webform_attachment_path/drupalicon.png">drupalicon.png</a>');
    $assert_session->responseContains('<a href="' . $base_url . '/webform/test_attachment_url/submissions/' . $sid . '/attachment/webform_attachment_url_download/MAINTAINERS.txt">Download</a>');

    $this->drupalGet("/webform/test_attachment_url/submissions/$sid/attachment/webform_attachment_url_download/MAINTAINERS.txt");
    $assert_session->responseContains('https://www.drupal.org/contribute');

    // Check that retrieval accepts 2xx responses and rejects all others.
    $this->setAttachmentUrlHosts(['files.example.com']);
    $history = [];
    $handler = HandlerStack::create(new MockHandler([
      new Response(200, [], 'file contents'),
      new Response(201, [], 'file contents'),
      new Response(302, [], 'redirect contents'),
      new Response(404, [], 'not found'),
      new Response(500, [], 'server error'),
    ]));
    $handler->push(Middleware::history($history));
    $container = \Drupal::getContainer();
    $original_http_client = $container->get('http_client');
    $container->set('http_client', new Client(['handler' => $handler]));

    $element = [
      '#url' => 'https://files.example.com/file.txt',
      '#trim' => FALSE,
    ];
    $this->assertSame('file contents', WebformAttachmentUrl::getFileContent($element, $webform_submission));
    $this->assertSame('file contents', WebformAttachmentUrl::getFileContent($element, $webform_submission));
    $this->assertSame('', WebformAttachmentUrl::getFileContent($element, $webform_submission));
    $this->assertSame('', WebformAttachmentUrl::getFileContent($element, $webform_submission));
    $this->assertSame('', WebformAttachmentUrl::getFileContent($element, $webform_submission));
    $this->assertCount(5, $history);
    foreach ($history as $request) {
      $this->assertFalse($request['options']['allow_redirects']);
      $this->assertFalse($request['options']['http_errors']);
    }
    $container->set('http_client', $original_http_client);

    // Check that invalid settings do not block sites without affected webforms.
    foreach (Webform::loadMultiple() as $existing_webform) {
      foreach ($existing_webform->getElementsDecodedAndFlattened() as $existing_element) {
        if (($existing_element['#type'] ?? NULL) === 'webform_attachment_url') {
          $existing_webform->delete();
          continue 2;
        }
      }
    }
    $this->setAttachmentUrlHosts('files.example.com');
    $this->drupalGet($update_url, ['external' => TRUE]);
    $assert_session->pageTextNotContains('Existing webforms use the Attachment URL element.');
    $this->clickLink('Continue');
    $assert_session->pageTextContains('No pending updates.');
  }

}
