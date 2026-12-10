<?php

namespace Drupal\Tests\webform_cards\FunctionalJavascript;

use Drupal\Tests\webform\FunctionalJavascript\WebformWebDriverTestBase;
use Drupal\webform\Entity\Webform;

/**
 * Tests that card configuration cannot add executable markup to public forms.
 *
 * @group webform_cards
 */
class WebformCardsXssJavaScriptTest extends WebformWebDriverTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['webform', 'webform_ui', 'webform_cards', 'webform_cards_test'];

  /**
   * {@inheritdoc}
   */
  protected static $testWebforms = ['test_cards_xss'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'webform_cards_xss_test_theme';

  /**
   * Tests card title tags saved by a limited-permission builder.
   */
  public function testCardTitleTag(): void {
    $webform = Webform::load('test_cards_xss');
    $builder = $this->drupalCreateUser(['create webform', 'edit own webform']);
    $webform->setOwnerId($builder->id())->save();

    $this->drupalLogin($builder);
    $this->drupalGet('/admin/structure/webform/manage/test_cards_xss/element/card_1/edit');
    // Check that the limited-permission builder can edit the card.
    $this->assertSession()->fieldExists('properties[title]');
    $page = $this->getSession()->getPage();
    $page->selectFieldOption('properties[title_tag][select]', '_other_');
    // Check that selecting Other exposes the custom title tag field.
    $this->assertSession()->waitForElementVisible('css', '[name="properties[title_tag][other]"]');
    $page->fillField('properties[title_tag][other]', 'h2 data-card-title-marker=unsafe');
    $page->pressButton('Save');
    // Check that the builder returns to the card list after saving.
    $this->assertTrue($this->getSession()->wait(10000,
      'window.location.search === "?update=card_1"'));

    \Drupal::entityTypeManager()->getStorage('webform')->resetCache(['test_cards_xss']);
    $webform = Webform::load('test_cards_xss');
    $elements = $webform->getElementsDecoded();
    // Check that the custom title tag is stored before rendering.
    $this->assertSame('h2 data-card-title-marker=unsafe', $elements['card_1']['#title_tag']);

    $this->drupalLogout();
    $this->drupalGet('/webform/test_cards_xss');
    // Check that visitors receive a safe heading without the extra attribute.
    $this->assertSession()->elementTextContains('css', 'h2.webform-card-title', 'Card 1');
    $this->assertSession()->elementNotExists('css', '[data-card-title-marker]');

    $elements['card_1']['#title_tag'] = 'script';
    $webform->setElements($elements)->save();
    $this->drupalGet('/webform/test_cards_xss');
    // Check that an unsafe tag name falls back to the default heading.
    $this->assertSession()->elementTextContains('css', 'h2.webform-card-title', 'Card 1');

    $elements['card_1']['#title_tag'] = 'label';
    $webform->setElements($elements)->save();
    $this->drupalGet('/webform/test_cards_xss');
    // Check that the supported label tag remains available.
    $this->assertSession()->elementTextContains('css', 'label.webform-card-title', 'Card 1');
  }

  /**
   * Tests configured toggle labels are inserted as text.
   */
  public function testToggleLabels(): void {
    $webform = Webform::load('test_cards_xss');
    $webform->setSetting('wizard_toggle_show_label',
      '<img src=x onerror="window.cardShowLabelExecuted=true">');
    $webform->setSetting('wizard_toggle_hide_label',
      '<img src=x onerror="window.cardHideLabelExecuted=true">');
    $webform->save();

    $session = $this->getSession();
    $this->drupalGet('/webform/test_cards_xss');
    // Check that the cards toggle is present.
    $toggle = $this->assertSession()->waitForElement('css', 'button.webform-cards-toggle');
    // Check that the show label is text and cannot execute on page load.
    $this->assertFalse((bool) $session->evaluateScript('window.cardShowLabelExecuted === true'));
    $this->assertSession()->elementTextContains('css', 'button.webform-cards-toggle', '<img src=x');
    $toggle->click();
    // Check that the hide label is text after toggling.
    $this->assertFalse((bool) $session->evaluateScript('window.cardHideLabelExecuted === true'));
    $this->assertSession()->elementTextContains('css', 'button.webform-cards-toggle', '<img src=x');
  }

  /**
   * Tests navigation labels in themes that render submit controls as buttons.
   */
  public function testNavigationButtonLabels(): void {
    $webform = Webform::load('test_cards_xss');
    $webform->setSetting('wizard_next_button_label',
      '<img src=x onerror="window.cardNextLabelExecuted=true">');
    $elements = $webform->getElementsDecoded();
    $elements['card_2']['#prev_button_label'] =
      '<img src=x onerror="window.cardPrevLabelExecuted=true">';
    $webform->setElements($elements)->save();

    $session = $this->getSession();
    $this->drupalGet('/webform/test_cards_xss');
    // Check that the test theme renders a button for the vulnerable path.
    $this->assertSession()->waitForElement('css', 'button#edit-cards-next');
    // Check that the configured next label remains text on the first card.
    $this->assertFalse((bool) $session->evaluateScript('window.cardNextLabelExecuted === true'));
    $this->assertSession()->elementTextContains('css', 'button#edit-cards-next', '<img src=x');
    $session->getPage()->find('css', 'button#edit-cards-next')->click();
    // Check that navigation reaches the second card.
    $this->assertSession()->waitForElementVisible('css', '.webform-card--active[data-webform-key="card_2"]');
    // Check that its configured previous label also remains text.
    $this->assertFalse((bool) $session->evaluateScript('window.cardPrevLabelExecuted === true'));
    $this->assertSession()->elementTextContains('css', 'button#edit-cards-prev', '<img src=x');
  }

}
