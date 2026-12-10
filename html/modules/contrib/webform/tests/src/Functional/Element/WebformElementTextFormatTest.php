<?php

namespace Drupal\Tests\webform\Functional\Element;

use Drupal\file\Entity\File;
use Drupal\filter\Entity\FilterFormat;
use Drupal\filter\FilterFormatRepositoryInterface;
use Drupal\node\Entity\Node;
use Drupal\Tests\TestFileCreationTrait;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\webform\Plugin\WebformElement\TextFormat as TextFormatElement;

/**
 * Tests for text format element.
 *
 * @group webform
 */
class WebformElementTextFormatTest extends WebformElementBrowserTestBase {

  use TestFileCreationTrait;

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['file', 'webform', 'webform_ui', 'webform_node'];

  /**
   * Webforms to load.
   *
   * @var array
   */
  protected static $testWebforms = ['test_element_text_format'];

  /**
   * The file usage service.
   *
   * @var \Drupal\file\FileUsage\FileUsageInterface
   */
  protected $fileUsage;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->fileUsage = $this->container->get('file.usage');
  }

  /**
   * Test text format element.
   */
  public function testTextFormat(): void {
    $assert_session = $this->assertSession();

    $webform = Webform::load('test_element_text_format');

    $this->drupalGet('/webform/test_element_text_format');
    // Filter tips are removed in 11.4.0.
    if (version_compare(\Drupal::VERSION, '11.3', '<=')) {
      // Check that formats and tips are removed and/or hidden.
      $assert_session->responseContains('<div class="js-filter-wrapper js-form-wrapper form-wrapper" data-drupal-selector="edit-text-format-format" style="display: none" data-webform-states-no-clear id="edit-text-format-format">');
      $assert_session->responseContains('<div data-drupal-selector="edit-text-format-format-help" style="display: none" id="edit-text-format-format-help" class="js-form-wrapper form-wrapper">');
    }

    // Check description + more.
    $assert_session->responseContains('<div data-drupal-selector="edit-text-format-description-more" id="edit-text-format-description-more--description"><div class="webform-element-description">This is a description</div>');
    $assert_session->responseContains('<div id="edit-text-format-description-more--more" class="js-webform-element-more webform-element-more">');
    $assert_session->responseContains('<div class="webform-element-more--link"><a role="button" href="#edit-text-format-description-more--more--content">More</a></div>');
    $assert_session->responseContains('<div id="edit-text-format-description-more--more--content" class="webform-element-more--content">This is more</div>');

    // Check 'text_format' values.
    $this->drupalGet('/webform/test_element_text_format');
    $assert_session->fieldValueEquals('text_format[value]', 'The quick brown fox jumped over the lazy dog.');
    $assert_session->responseContains('No HTML tags allowed.');

    $text_format = [
      'value' => 'Custom value',
      'format' => 'custom_format',
    ];
    $form = $webform->getSubmissionForm(['data' => ['text_format' => $text_format]]);
    $this->assertEquals($form['elements']['text_format']['#default_value'], $text_format['value']);
    $this->assertEquals('plain_text', $form['elements']['text_format']['#format']);
  }

  /**
   * Tests access to text formats in forms, submissions, and rendered output.
   */
  public function testAccess(): void {
    FilterFormat::create([
      'format' => 'full_html',
      'name' => 'Full HTML',
      'filters' => [],
    ])->save();
    FilterFormat::create([
      'format' => 'safe_html',
      'name' => 'Safe HTML',
      'filters' => [
        'filter_html' => [
          'status' => 1,
          'settings' => ['allowed_html' => '<p>'],
        ],
      ],
    ])->save();
    FilterFormat::create([
      'format' => 'markdown',
      'name' => 'Markdown',
      'filters' => [],
    ])->save();
    FilterFormat::create([
      'format' => 'unsafe_html',
      'name' => 'Unsafe HTML',
      'filters' => [
        'filter_html' => [
          'status' => 1,
          'settings' => ['allowed_html' => '<p> <script>'],
        ],
      ],
    ])->save();
    $settings = \Drupal::configFactory()->getEditable('webform.settings');
    $element = ['#type' => 'text_format'];

    // Check automatic formats exclude unrestricted and unsafe HTML formats.
    $this->assertSame([], $settings->get('text_format.allowed_formats'));
    $this->assertContains('plain_text', TextFormatElement::getAllowedFormats($element));
    $this->assertContains('safe_html', TextFormatElement::getAllowedFormats($element));
    $this->assertNotContains('full_html', TextFormatElement::getAllowedFormats($element));
    $this->assertNotContains('markdown', TextFormatElement::getAllowedFormats($element));
    $this->assertNotContains('unsafe_html', TextFormatElement::getAllowedFormats($element));

    // Check an explicit global list supports any enabled format and element narrowing.
    $settings->set('text_format.allowed_formats', ['markdown', 'full_html', 'unsafe_html'])->save();
    $this->assertContains('markdown', TextFormatElement::getAllowedFormats($element));
    $this->assertContains('full_html', TextFormatElement::getAllowedFormats($element));
    $this->assertContains('unsafe_html', TextFormatElement::getAllowedFormats($element));
    $this->assertSame(['markdown', 'full_html', 'unsafe_html'], TextFormatElement::getAllowedFormats($element + ['#allowed_formats' => []]));
    $this->assertSame(['markdown'], TextFormatElement::getAllowedFormats($element + ['#allowed_formats' => ['markdown']]));
    $this->assertSame([], TextFormatElement::getAllowedFormats($element + ['#allowed_formats' => ['plain_text']]));
    FilterFormat::load('markdown')->disable()->save();
    $this->assertNotContains('markdown', TextFormatElement::getAllowedFormats($element));

    $settings->set('text_format.allowed_formats', ['plain_text', 'full_html'])->save();
    $webform = Webform::load('contact');
    $webform->setElements([
      'comments' => ['#type' => 'text_format', '#title' => 'Comments'],
    ])->save();
    $submission = WebformSubmission::create([
      'webform_id' => 'contact',
      'data' => [
        'comments' => [
          'value' => '<script>window.webformXssExecuted = true</script>',
          'format' => 'full_html',
        ],
      ],
    ]);
    $submission->save();
    $stored_sid = $submission->id();
    $settings->set('text_format.allowed_formats', ['plain_text'])->save();
    $this->drupalLogin($this->rootUser);
    $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $stored_sid);

    // Check a stored disallowed format is escaped without changing its data.
    $this->assertSession()->responseNotContains('<script>window.webformXssExecuted = true</script>');
    $this->assertSession()->responseContains('&lt;script&gt;window.webformXssExecuted = true&lt;/script&gt;');
    $this->assertSame('full_html', WebformSubmission::load($stored_sid)->getData()['comments']['format']);
    $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $stored_sid . '/edit');
    $this->assertSession()->responseNotContains('<script>window.webformXssExecuted = true</script>');
    $settings->set('text_format.allowed_formats', [])->save();
    $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $stored_sid);
    $this->assertSession()->responseNotContains('<script>window.webformXssExecuted = true</script>');
    $submission = WebformSubmission::load($stored_sid);
    $submission->setElementData('comments', [
      'value' => '<script>changed</script>',
      'format' => 'full_html',
    ]);
    $submission->resave();
    \Drupal::entityTypeManager()->getStorage('webform_submission')->resetCache();
    $this->assertSame('full_html', WebformSubmission::load($stored_sid)->getData()['comments']['format']);
    $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $stored_sid);
    $this->assertSession()->responseNotContains('<script>changed</script>');

    // Check raw and missing formats retain their distinct output behavior.
    foreach (['raw', 'missing_format'] as $format) {
      $submission = WebformSubmission::create([
        'webform_id' => 'contact',
        'data' => ['comments' => ['value' => '<script>blocked</script>', 'format' => $format]],
      ]);
      $submission->save();
      $this->assertSame($format, $submission->getData()['comments']['format']);
      $element = $webform->getElement('comments');
      $plugin = $this->container->get('plugin.manager.webform.element')->getElementInstance($element);
      $this->assertSame(
        $format === 'raw' ? '<script>blocked</script>' : '&lt;script&gt;blocked&lt;/script&gt;',
        (string) $plugin->formatHtml($element, $submission)
      );
      $this->assertSame('<script>blocked</script>', $plugin->formatText($element, $submission));
      if ($format === 'missing_format') {
        $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $submission->id());
        $this->assertSession()->responseNotContains('<script>blocked</script>');
        $this->assertSession()->responseContains('&lt;script&gt;blocked&lt;/script&gt;');
      }
    }

    // Check an element-specific list narrows the global list.
    $settings->set('text_format.allowed_formats', ['plain_text', 'full_html'])->save();
    $webform->setElements([
      'comments' => [
        '#type' => 'text_format',
        '#title' => 'Comments',
        '#allowed_formats' => ['plain_text'],
      ],
    ])->save();
    $submission = WebformSubmission::create([
      'webform_id' => 'contact',
      'data' => ['comments' => ['value' => '<script>blocked</script>', 'format' => 'full_html']],
    ]);
    $submission->save();
    $this->assertSame('full_html', $submission->getData()['comments']['format']);
    $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $submission->id());
    $this->assertSession()->responseNotContains('<script>blocked</script>');

    // Check disjoint global and element lists do not restore a forbidden format.
    $settings->set('text_format.allowed_formats', ['plain_text'])->save();
    $webform->setElements([
      'comments' => [
        '#type' => 'text_format',
        '#title' => 'Comments',
        '#allowed_formats' => ['full_html'],
        '#default_value' => [
          'value' => '<script>blocked</script>',
          'format' => 'full_html',
        ],
      ],
    ])->save();
    $this->assertSame([], TextFormatElement::getAllowedFormats($webform->getElement('comments')));
    $this->drupalGet('/webform/contact');
    $this->assertSession()->responseNotContains('<script>blocked</script>');

    // Check an Action handler value keeps its format but cannot render unsafe HTML.
    $webform->setElements([
      'comments' => ['#type' => 'text_format', '#title' => 'Comments'],
    ]);
    $webform->set('handlers', [
      'inject' => [
        'id' => 'action',
        'label' => 'Update comments',
        'handler_id' => 'inject',
        'status' => TRUE,
        'weight' => 0,
        'settings' => [
          'states' => ['completed'],
          'notes' => '',
          'sticky' => NULL,
          'locked' => NULL,
          'data' => "comments:\n  value: '<script>blocked</script>'\n  format: full_html",
          'message' => '',
          'message_type' => 'status',
          'debug' => FALSE,
        ],
      ],
    ])->save();
    $this->drupalLogout();
    $this->drupalGet('/webform/contact');
    $this->submitForm(['comments[value]' => 'Safe input'], 'Submit');
    $action_sid = max(\Drupal::entityQuery('webform_submission')->accessCheck(FALSE)->execute());
    \Drupal::entityTypeManager()->getStorage('webform_submission')->resetCache();
    $submission = WebformSubmission::load($action_sid);
    $this->assertSame('<script>blocked</script>', $submission->getData()['comments']['value']);
    $this->assertSame('full_html', $submission->getData()['comments']['format']);
    $this->drupalLogin($this->rootUser);
    $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $action_sid);
    $this->assertSession()->responseNotContains('<script>blocked</script>');
    $webform->set('handlers', [])->save();

    // Check a legacy restricted default cannot reach a new submission.
    $webform->setElements([
      'comments' => [
        '#type' => 'text_format',
        '#title' => 'Comments',
        '#default_value' => [
          'value' => '<script>window.webformXssExecuted = true</script>',
          'format' => 'full_html',
        ],
      ],
    ])->save();
    $this->drupalLogout();
    $this->drupalGet('/webform/contact');
    $this->submitForm([], 'Submit');
    $default_sid = max(\Drupal::entityQuery('webform_submission')->accessCheck(FALSE)->execute());
    $submission = WebformSubmission::load($default_sid);
    $this->assertNotSame('full_html', $submission->getData()['comments']['format'] ?? NULL);
    $this->drupalLogin($this->rootUser);
    $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $default_sid);
    $this->assertSession()->responseNotContains('<script>window.webformXssExecuted = true</script>');

    // Check prepopulation rejects a disallowed format and accepts an allowed one.
    $webform->setElements([
      'comments' => ['#type' => 'text_format', '#title' => 'Comments'],
    ]);
    $webform->setSetting('form_prepopulate', TRUE)->save();
    $this->drupalLogout();
    $this->drupalGet('/webform/contact', [
      'query' => [
        'comments' => [
          'value' => '<script>window.webformXssExecuted = true</script>',
          'format' => 'full_html',
        ],
      ],
    ]);
    $this->submitForm([], 'Submit');
    $prepopulated_sid = max(\Drupal::entityQuery('webform_submission')->accessCheck(FALSE)->execute());
    $submission = WebformSubmission::load($prepopulated_sid);
    $this->assertSame('<script>window.webformXssExecuted = true</script>', $submission->getData()['comments']['value']);
    $this->assertNotSame('full_html', $submission->getData()['comments']['format'] ?? NULL);
    $this->drupalLogin($this->rootUser);
    $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $prepopulated_sid);
    $this->assertSession()->responseNotContains('<script>window.webformXssExecuted = true</script>');
    $settings->set('text_format.allowed_formats', ['plain_text', 'full_html'])->save();
    $this->drupalGet('/webform/contact', [
      'query' => ['comments' => ['value' => '<p>Allowed</p>', 'format' => 'full_html']],
    ]);
    $this->submitForm([], 'Submit');
    $allowed_sid = max(\Drupal::entityQuery('webform_submission')->accessCheck(FALSE)->execute());
    $this->assertSame('full_html', WebformSubmission::load($allowed_sid)->getData()['comments']['format']);

    // Check an editor cannot give node defaults a disallowed format.
    $settings->set('text_format.allowed_formats', ['plain_text'])->save();
    $editor = $this->drupalCreateUser([
      'access content',
      'create webform content',
      'edit own webform content',
    ]);
    $this->assertArrayNotHasKey('full_html', $this->container->get(FilterFormatRepositoryInterface::class)->getFormatsForAccount($editor));
    $this->drupalLogin($editor);
    $this->drupalGet('/node/add/webform', ['query' => ['webform_id' => 'contact']]);
    $this->assertSession()->statusCodeEquals(200);
    $default_data = "comments:\n  value: '<script>window.webformXssExecuted = true</script>'\n  format: full_html";
    $this->submitForm([
      'title[0][value]' => 'Restricted node default',
      'webform[0][settings][default_data]' => $default_data,
    ], 'Save');
    $node_sid = max(\Drupal::entityQuery('node')->accessCheck(FALSE)->execute());
    $node = Node::load($node_sid);
    $this->assertSame($default_data, $node->webform->default_data);
    $this->drupalLogout();
    $this->drupalGet('/node/' . $node->id());
    $this->submitForm([], 'Submit');
    $node_submission_sid = max(\Drupal::entityQuery('webform_submission')->accessCheck(FALSE)->execute());
    $submission = WebformSubmission::load($node_submission_sid);
    $this->assertNotSame('full_html', $submission->getData()['comments']['format'] ?? NULL);
    $this->drupalLogin($this->rootUser);
    $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $node_submission_sid);
    $this->assertSession()->responseNotContains('<script>window.webformXssExecuted = true</script>');
    $this->drupalGet('/node/' . $node->id());
    $this->submitForm([], 'Submit');
    $privileged_sid = max(\Drupal::entityQuery('webform_submission')->accessCheck(FALSE)->execute());
    $privileged_submission = WebformSubmission::load($privileged_sid);
    $this->assertSame($editor->id(), $node->getOwnerId());
    $this->assertSame('node', $privileged_submission->getSourceEntity()?->getEntityTypeId());
    $this->assertNotSame('full_html', $privileged_submission->getData()['comments']['format'] ?? NULL);
    $this->drupalGet('/admin/structure/webform/manage/contact/submission/' . $privileged_sid);
    $this->assertSession()->responseNotContains('<script>window.webformXssExecuted = true</script>');

    // Check a permitted node default keeps its selected format.
    $settings->set('text_format.allowed_formats', ['plain_text', 'full_html'])->save();
    $this->drupalGet('/node/add/webform', ['query' => ['webform_id' => 'contact']]);
    $this->submitForm([
      'title[0][value]' => 'Permitted node default',
      'webform[0][settings][default_data]' => "comments:\n  value: '<p>Allowed</p>'\n  format: full_html",
    ], 'Save');
    $permitted_node_sid = max(\Drupal::entityQuery('node')->accessCheck(FALSE)->execute());
    $permitted_node = Node::load($permitted_node_sid);
    $this->assertStringContainsString('format: full_html', $permitted_node->webform->default_data);
    $this->drupalGet('/node/' . $permitted_node->id());
    $this->submitForm([], 'Submit');
    $permitted_sid = max(\Drupal::entityQuery('webform_submission')->accessCheck(FALSE)->execute());
    $this->assertSame('full_html', WebformSubmission::load($permitted_sid)->getData()['comments']['format']);

    // Check an invalid default format cannot break form rendering or submission.
    $builder = $this->drupalCreateUser([
      'access content',
      'access webform overview',
      'create webform',
      'edit own webform',
    ]);
    $this->drupalLogin($builder);
    $this->drupalGet('/admin/structure/webform/add');
    $this->submitForm(['id' => 'test_malformed_format', 'title' => 'Malformed format'], 'Save');
    $this->drupalGet('/admin/structure/webform/manage/test_malformed_format/element/add/text_format');
    $this->submitForm([
      'key' => 'message',
      'properties[title]' => 'Message',
      'properties[default_value]' => "value: 'Text'\nformat: [full_html]",
    ], 'Save');
    $this->assertSession()->statusCodeEquals(200);
    $this->container->get('entity_type.manager')->getStorage('webform')->resetCache();
    $malformed_element = Webform::load('test_malformed_format')->getElementDecoded('message');
    $this->assertSame(['full_html'], $malformed_element['#default_value']['format']);
    $this->drupalLogout();
    $this->drupalGet('/webform/test_malformed_format');
    $this->assertSession()->statusCodeEquals(200);
    $this->submitForm([], 'Submit');
    $malformed_sid = max(\Drupal::entityQuery('webform_submission')->accessCheck(FALSE)->execute());
    $this->assertNotSame(['full_html'], WebformSubmission::load($malformed_sid)->getData()['message']['format'] ?? NULL);

    // Check the automatic format list is cached until its static cache is reset.
    $settings->set('text_format.allowed_formats', [])->save();
    \Drupal::configFactory()->getEditable('filter.format.plain_text')
      ->set('filters.filter_html_escape.status', FALSE)->save();
    \Drupal::configFactory()->getEditable('filter.format.safe_html')
      ->set('filters.filter_html.status', FALSE)->save();
    \Drupal::entityTypeManager()->getStorage('filter_format')->resetCache();
    $this->assertContains('safe_html', TextFormatElement::getAllowedFormats($element));
    drupal_static_reset(TextFormatElement::class . '::getDefaultAllowedFormats');
    $this->assertSame([], TextFormatElement::getAllowedFormats($element));
  }

  /**
   * Tests webform text format element files.
   */
  public function testTextFormatFiles(): void {
    $this->createFilters();
    \Drupal::configFactory()->getEditable('webform.settings')
      ->set('text_format.allowed_formats', ['plain_text', 'full_html'])
      ->save();

    $webform = Webform::load('test_element_text_format');

    $this->drupalLogin($this->rootUser);

    // Create three test images.
    /** @var \Drupal\file\FileInterface[] $images */
    $images = $this->getTestFiles('image');
    $images = array_slice($images, 0, 5);
    foreach ($images as $index => $image_file) {
      $images[$index] = File::create((array) $image_file);
      $images[$index]->save();
    }
    // Check that all images are temporary.
    $this->assertTrue($images[0]->isTemporary());
    $this->assertTrue($images[1]->isTemporary());
    $this->assertTrue($images[2]->isTemporary());

    // Upload the first image.
    $edit = [
      'text_format[value]' => '<img data-entity-type="file" data-entity-uuid="' . $images[0]->uuid() . '"/>',
      'text_format[format]' => 'full_html',
    ];
    $sid = $this->postSubmission($webform, $edit);
    $this->reloadImages($images);

    // Check that first image is not temporary.
    $this->assertFalse($images[0]->isTemporary());
    $this->assertTrue($images[1]->isTemporary());
    $this->assertTrue($images[2]->isTemporary());

    // Check create first image file usage.
    $this->assertSame(['editor' => ['webform_submission' => [$sid => '1']]], $this->fileUsage->listUsage($images[0]), 'The file has 1 usage.');

    // Upload the second image.
    $this->drupalGet("/admin/structure/webform/manage/test_element_text_format/submission/$sid/edit");
    $edit = [
      'text_format[value]' => '<img data-entity-type="file" data-entity-uuid="' . $images[0]->uuid() . '"/><img data-entity-type="file" data-entity-uuid="' . $images[1]->uuid() . '"/>',
      'text_format[format]' => 'full_html',
    ];
    $this->submitForm($edit, 'Save');
    $this->reloadImages($images);

    // Check that first and second image are not temporary.
    $this->assertFalse($images[0]->isTemporary());
    $this->assertFalse($images[1]->isTemporary());
    $this->assertTrue($images[2]->isTemporary());

    // Check first and second image file usage.
    $this->assertSame(['editor' => ['webform_submission' => [$sid => '1']]], $this->fileUsage->listUsage($images[0]), 'The file has 1 usage.');
    $this->assertSame(['editor' => ['webform_submission' => [$sid => '1']]], $this->fileUsage->listUsage($images[1]), 'The file has 1 usage.');

    // Remove the first image.
    $this->drupalGet("/admin/structure/webform/manage/test_element_text_format/submission/$sid/edit");
    $edit = [
      'text_format[value]' => '<img data-entity-type="file" data-entity-uuid="' . $images[1]->uuid() . '"/>',
      'text_format[format]' => 'full_html',
    ];
    $this->submitForm($edit, 'Save');
    $this->reloadImages($images);

    // Check that first is temporary and second image is not temporary.
    $this->assertTrue($images[0]->isTemporary());
    $this->assertFalse($images[1]->isTemporary());
    $this->assertTrue($images[2]->isTemporary());

    // Check first and second image file usage.
    $this->assertSame([], $this->fileUsage->listUsage($images[0]), 'The file has 0 usage.');
    $this->assertSame(['editor' => ['webform_submission' => [$sid => '1']]], $this->fileUsage->listUsage($images[1]), 'The file has 1 usage.');

    // Duplicate submission.
    $webform_submission = WebformSubmission::load($sid);
    $webform_submission_duplicate = $webform_submission->createDuplicate();
    $webform_submission_duplicate->save();

    // Check second image file usage.
    $this->assertSame(['editor' => ['webform_submission' => [$webform_submission->id() => '1', $webform_submission_duplicate->id() => '1']]], $this->fileUsage->listUsage($images[1]), 'The file has 2 usages.');

    // Delete the duplicate webform submission.
    $webform_submission_duplicate->delete();

    // Check second image file usage.
    $this->assertSame(['editor' => ['webform_submission' => [$sid => '1']]], $this->fileUsage->listUsage($images[1]), 'The file has 1 usage.');

    // Delete the webform submission.
    $this->drupalGet("/admin/structure/webform/manage/test_element_text_format/submission/$sid/delete");
    $this->submitForm([], 'Delete');
    $this->reloadImages($images);

    // Check that first and second image are temporary.
    $this->assertTrue($images[0]->isTemporary());
    $this->assertTrue($images[1]->isTemporary());
    $this->assertTrue($images[2]->isTemporary());
  }

  /* ************************************************************************ */
  // Helper functions.
  /* ************************************************************************ */

  /**
   * Reload images.
   *
   * @param array $images
   *   An array of image files.
   */
  protected function reloadImages(array &$images) {
    \Drupal::entityTypeManager()->getStorage('file')->resetCache();
    foreach ($images as $index => $image) {
      $images[$index] = File::load($image->id());
    }
  }

}
