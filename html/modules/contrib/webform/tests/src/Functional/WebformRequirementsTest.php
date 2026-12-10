<?php

namespace Drupal\Tests\webform\Functional;

use Drupal\webform\Entity\Webform;

/**
 * Tests Webform status requirements.
 *
 * @group webform
 */
class WebformRequirementsTest extends WebformBrowserTestBase {

  /**
   * Tests Webform runtime requirements.
   */
  public function testRequirements(): void {
    /* ********************************************************************** */
    // Handler debugging.
    /* ********************************************************************** */

    // Check that no warning appears when debugging is disabled.
    $this->assertArrayNotHasKey('webform_handler_debug', webform_requirements('runtime'));

    $webform = Webform::load('contact');
    $handler = $webform->getHandler('email_notification');
    $handler->setSetting('debug', TRUE);
    $webform->save();

    // Check that an enabled email handler is reported.
    $requirements = webform_requirements('runtime');
    $this->assertSame(REQUIREMENT_WARNING, $requirements['webform_handler_debug']['severity']);
    $this->assertSame('1 handler', (string) $requirements['webform_handler_debug']['value']);
    $this->assertStringContainsString(
      '/admin/structure/webform/manage/contact/handlers/email_notification/edit',
      (string) $requirements['webform_handler_debug']['description'],
    );

    $handler->setSetting('debug', FALSE);
    $webform->save();

    // Check that clearing debug removes the warning.
    $this->assertArrayNotHasKey('webform_handler_debug', webform_requirements('runtime'));

    $handler->setSetting('debug', TRUE);
    $handler->setStatus(FALSE);
    $webform->save();

    // Check that a disabled handler does not trigger the warning.
    $this->assertArrayNotHasKey('webform_handler_debug', webform_requirements('runtime'));
  }

}
