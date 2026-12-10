<?php

namespace Drupal\Tests\webform\Functional\Element;

use Drupal\webform\Entity\Webform;

/**
 * Tests custom properties on composite children.
 *
 * @group webform
 */
class WebformElementCompositeCustomPropertiesTest extends WebformElementBrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['webform', 'webform_ui'];

  /**
   * Tests validation of custom properties on a composite child.
   */
  public function testCustomPropertiesValidation(): void {
    $builder = $this->drupalCreateUser([
      'access webform overview',
      'create webform',
      'edit own webform',
      'edit webform source',
    ]);
    $this->drupalLogin($builder);

    $this->drupalGet('/admin/structure/webform/add');
    $this->submitForm([
      'id' => 'test_composite_custom_properties',
      'title' => 'Test composite custom properties',
    ], 'Save');

    $edit_path = '/admin/structure/webform/manage/test_composite_custom_properties/element/composite/edit';
    $this->drupalGet('/admin/structure/webform/manage/test_composite_custom_properties/element/add/webform_custom_composite');
    $this->submitForm([
      'key' => 'composite',
      'properties[element][elements][items][0][key]' => 'name',
      'properties[element][elements][items][0][type]' => 'textfield',
      'properties[element][elements][items][0][title]' => 'Name',
      'title' => 'Composite',
    ], 'Save');

    $field = 'properties[element][elements][items][0][custom]';
    $this->drupalGet($edit_path);
    $custom = $this->getSession()->getPage()->findField($field);
    $this->assertNotNull($custom);
    $custom->setValue("field_suffix: ' Allowed'\n");
    $this->submitForm([], 'Save');

    $webform = Webform::load('test_composite_custom_properties');
    $elements = $webform->getElementsDecoded();
    $this->assertSame(' Allowed', $elements['composite']['#element']['name']['#field_suffix']);

    $this->drupalGet($edit_path);
    $custom = $this->getSession()->getPage()->findField($field);
    $this->assertNotNull($custom);
    $custom->setValue("process: [untrusted_callback]\n");
    $this->submitForm([], 'Save');
    $this->assertSession()->pageTextContains('Element contains ignored/unsupported properties');

    $webform = Webform::load('test_composite_custom_properties');
    $elements = $webform->getElementsDecoded();
    $this->assertSame(' Allowed', $elements['composite']['#element']['name']['#field_suffix']);
    $this->assertArrayNotHasKey('#process', $elements['composite']['#element']['name']);
  }

}
