<?php

namespace Drupal\Tests\webform\Functional\Element;

use Drupal\webform\Entity\Webform;

/**
 * Tests for element section.
 *
 * @group webform
 */
class WebformElementSectionTest extends WebformElementBrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['webform', 'webform_ui'];

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = ['test_element_section', 'test_form_preview'];

  /**
   * Test element section.
   */
  public function testSection(): void {
    $assert_session = $this->assertSession();

    $this->drupalGet('/webform/test_element_section');

    // Check section element.
    if (version_compare(\Drupal::VERSION, '11', '<')) {
      $assert_session->responseContains('<section data-drupal-selector="edit-webform-section" aria-describedby="edit-webform-section--description" id="edit-webform-section" class="required webform-element-help-container--title webform-element-help-container--title-after js-form-item form-item js-form-wrapper form-wrapper webform-section" required="required" aria-required="true">');
    }
    else {
      $assert_session->responseContains('<section data-drupal-selector="edit-webform-section" aria-describedby="edit-webform-section--description" id="edit-webform-section" class="required webform-element-help-container--title webform-element-help-container--title-after js-form-item form-item js-form-wrapper form-wrapper webform-section" required="required">');
    }

    $assert_session->responseContains('<h2 class="webform-section-title js-form-required form-required">webform_section<span class="webform-element-help js-webform-element-help" role="tooltip" tabindex="0" aria-label="webform_section" data-webform-help="&lt;div class=&quot;webform-element-help--title&quot;&gt;webform_section&lt;/div&gt;&lt;div class=&quot;webform-element-help--content&quot;&gt;This is help text.&lt;/div&gt;"><span aria-hidden="true">?</span></span>');
    $assert_session->responseContains('<div class="description"><div id="edit-webform-section--description" class="webform-element-description">This is a description.</div>');
    $assert_session->responseContains('<div id="edit-webform-section--more" class="js-webform-element-more webform-element-more">');

    // Check custom h5 title tag.
    $assert_session->responseContains('<section data-drupal-selector="edit-webform-section-title-custom" id="edit-webform-section-title-custom" class="js-form-item form-item js-form-wrapper form-wrapper webform-section">');
    $assert_session->responseContains('<h5 style="color: red" class="webform-section-title">webform_section_title_custom</h5>');

    // Check section title_display: invisible.
    $assert_session->responseContains('<h2 class="visually-hidden webform-section-title">webform_section_title_invisible</h2>');

    // Check section description_display: default.
    $assert_session->responseMatches('/Display default description.+name="webform_section_description_display_default_textfield"/ms');

    // Check section description_display: before.
    $assert_session->responseMatches('/Display before description.+name="webform_section_description_display_before_textfield"/ms');

    // Check section description_display: after.
    $assert_session->responseMatches('/name="webform_section_description_display_after_textfield".+Display after description/ms');

    // Check section description_display: invisible.
    $assert_session->responseContains('<div class="description"><div id="edit-webform-section-description-display-invisible--description" class="webform-element-description visually-hidden">Display invisible description.</div>');

    // Check change default title tag.
    \Drupal::configFactory()->getEditable('webform.settings')
      ->set('element.default_section_title_tag', 'address')
      ->save();

    $this->drupalGet('/webform/test_element_section');
    $assert_session->responseNotContains('<h2 class="webform-section-title js-form-required form-required">');
    $assert_session->responseContains('<address class="webform-section-title js-form-required form-required">');

    // Check that a builder's custom title tag cannot add markup to the form.
    $webform = Webform::create([
      'id' => 'section_title_tag',
      'title' => 'Section title tag',
      'elements' => <<<'YAML'
section:
  '#type': webform_section
  '#title': Section title
  '#title_tag': h2
YAML,
    ]);
    $builder = $this->drupalCreateUser(['create webform', 'edit own webform']);
    $webform->setOwnerId($builder->id());
    $webform->save();

    $this->drupalLogin($builder);
    $this->drupalGet('/admin/structure/webform/manage/section_title_tag/element/section/edit');
    $assert_session->statusCodeEquals(200);
    $this->submitForm(['properties[title]' => 'Updated section title'], 'Save');
    \Drupal::entityTypeManager()->getStorage('webform')->resetCache(['section_title_tag']);
    $webform = Webform::load('section_title_tag');
    $this->assertSame('Updated section title', $webform->getElementsDecoded()['section']['#title']);

    $this->drupalGet('/admin/structure/webform/manage/section_title_tag/element/section/edit');
    $this->submitForm([
      'properties[title_tag][select]' => '_other_',
      'properties[title_tag][other]' => 'img src=x onerror=window.webformSectionTitleTagExecuted=true',
    ], 'Save');
    \Drupal::entityTypeManager()->getStorage('webform')->resetCache(['section_title_tag']);
    $webform = Webform::load('section_title_tag');
    $elements = $webform->getElementsDecoded();
    $this->assertSame('img src=x onerror=window.webformSectionTitleTagExecuted=true', $elements['section']['#title_tag']);
    $this->drupalLogout();

    $this->drupalGet('/webform/section_title_tag');
    $assert_session->statusCodeEquals(200);
    $assert_session->responseContains('<h2 class="webform-section-title">Updated section title</h2>');
    $assert_session->responseNotContains('onerror=window.webformSectionTitleTagExecuted');

    // A syntactically valid but unsafe tag must also be replaced.
    $elements['section']['#title_tag'] = 'script';
    $webform->setElements($elements)->save();
    $this->drupalGet('/webform/section_title_tag');
    $assert_session->responseContains('<h2 class="webform-section-title">Updated section title</h2>');

    // The configured label option must remain available.
    $elements['section']['#title_tag'] = 'label';
    $webform->setElements($elements)->save();
    $this->drupalGet('/webform/section_title_tag');
    $assert_session->responseContains('<label class="webform-section-title">Updated section title</label>');

    // Check preview title tags, which bypass element preparation.
    $webform = Webform::load('test_form_preview');
    $webform->setSetting('wizard_page_type', 'webform_section')
      ->setSetting('wizard_page_title_tag', 'h3')
      ->setSetting('preview_label', 'Preview')
      ->save();

    $this->drupalGet('/webform/test_form_preview');
    $this->submitForm([], 'Preview');
    // Check that a supported preview heading tag is retained.
    $assert_session->responseContains('<h3 class="webform-section-title">Preview</h3>');

    $webform->setSetting('wizard_page_title_tag', 'h2 data-preview-title-marker=unsafe')->save();
    $this->drupalGet('/webform/test_form_preview');
    $this->submitForm([], 'Preview');
    // Check that an unsafe preview heading tag falls back to h2.
    $assert_session->responseContains('<h2 class="webform-section-title">Preview</h2>');
    $assert_session->responseNotContains('data-preview-title-marker=unsafe');
  }

}
