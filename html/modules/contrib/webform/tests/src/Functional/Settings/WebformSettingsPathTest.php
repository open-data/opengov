<?php

namespace Drupal\Tests\webform\Functional\Settings;

use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\webform\Functional\WebformBrowserTestBase;
use Drupal\webform\Entity\Webform;
use Drupal\webform\WebformInterface;

/**
 * Tests for webform path and page.
 *
 * @group webform
 */
class WebformSettingsPathTest extends WebformBrowserTestBase {

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['path', 'webform', 'node'];

  /**
   * Tests webform paths, page settings, and alias collisions.
   */
  public function testPaths(): void {
    $assert_session = $this->assertSession();

    /** @var \Drupal\path_alias\AliasRepositoryInterface $path_alias_repository */
    $path_alias_repository = $this->container->get('path_alias.repository');

    $node = $this->drupalCreateNode();

    /* ********************************************************************** */
    // With paths.
    /* ********************************************************************** */

    $webform = Webform::create([
      'langcode' => 'en',
      'status' => WebformInterface::STATUS_OPEN,
      'id' => 'test_paths',
      'title' => 'test_paths',
      'elements' => Yaml::encode([
        'test' => ['#markup' => 'test'],
      ]),
    ]);
    $webform->setSetting('draft', WebformInterface::DRAFT_ALL);
    $webform->save();
    $webform_path = '/webform/' . $webform->id();
    $form_path = '/form/' . str_replace('_', '-', $webform->id());

    // Check paths.
    $this->drupalLogin($this->rootUser);

    // Check that aliases exist.
    $this->assertIsArray($path_alias_repository->lookupByAlias($form_path, 'en'));
    $this->assertIsArray($path_alias_repository->lookupByAlias("$form_path/confirmation", 'en'));
    $this->assertIsArray($path_alias_repository->lookupByAlias("$form_path/drafts", 'en'));
    $this->assertIsArray($path_alias_repository->lookupByAlias("$form_path/submissions", 'en'));

    // Check default system submit path.
    $this->drupalGet($webform_path);
    $assert_session->statusCodeEquals(200);

    // Check default alias submit path.
    $this->drupalGet($form_path);
    $assert_session->statusCodeEquals(200);

    // Check default alias confirm path.
    $this->drupalGet("$form_path/confirmation");
    $assert_session->statusCodeEquals(200);

    // Check default alias drafts path.
    $this->drupalGet("$form_path/drafts");
    $assert_session->statusCodeEquals(200);

    // Check default alias submissions path.
    $this->drupalGet("$form_path/submissions");
    $assert_session->statusCodeEquals(200);

    $this->drupalLogout();

    // Disable paths for the webform.
    $webform->setSettings(['page' => FALSE])->save();

    // Check that aliases do not exist.
    $this->assertNull($path_alias_repository->lookupByAlias($form_path, 'en'));
    $this->assertNull($path_alias_repository->lookupByAlias("$form_path/confirmation", 'en'));
    $this->assertNull($path_alias_repository->lookupByAlias("$form_path/drafts", 'en'));
    $this->assertNull($path_alias_repository->lookupByAlias("$form_path/submissions", 'en'));

    // Check page hidden (i.e. access denied).
    $this->drupalGet($webform_path);
    $assert_session->statusCodeEquals(403);
    $assert_session->responseNotContains('Only webform administrators are allowed to access this page and create new submissions.');
    $this->drupalGet($form_path);
    $assert_session->statusCodeEquals(404);

    // Check page hidden with source entity.
    $this->drupalGet($webform_path, ['query' => ['source_entity_type' => 'node', 'source_entity_id' => $node->id()]]);
    $assert_session->statusCodeEquals(403);

    // Check page visible with source entity.
    $webform->setSettings(['form_prepopulate_source_entity' => TRUE])->save();
    $this->drupalGet($webform_path, ['query' => ['source_entity_type' => 'node', 'source_entity_id' => $node->id()]]);
    $assert_session->statusCodeEquals(200);

    // Check hidden page visible to admin.
    $this->drupalLogin($this->rootUser);
    $this->drupalGet($webform_path);
    $assert_session->statusCodeEquals(200);
    $assert_session->responseContains('Only webform administrators are allowed to access this page and create new submissions.');
    $this->drupalLogout();

    // Check custom submit and confirm path.
    $webform->setSettings(['page' => TRUE, 'page_submit_path' => '/page_submit_path', 'page_confirm_path' => '/page_confirm_path'])->save();
    $this->drupalGet('/page_submit_path');
    $assert_session->statusCodeEquals(200);
    $this->drupalGet('/page_confirm_path');
    $assert_session->statusCodeEquals(200);

    // Check custom base path.
    $webform->setSettings(['page_submit_path' => '', 'page_confirm_path' => ''])->save();
    $this->drupalLogin($this->rootUser);

    $this->drupalGet('/admin/structure/webform/config');
    $edit = ['page_settings[default_page_base_path]' => '/base/path'];
    $this->submitForm($edit, 'Save configuration');

    $this->drupalGet('/base/path/' . str_replace('_', '-', $webform->id()));
    $assert_session->statusCodeEquals(200);

    $this->drupalGet('/base/path/' . str_replace('_', '-', $webform->id()) . '/confirmation');
    $assert_session->statusCodeEquals(200);

    // Check custom base path delete if accessing webform as page is disabled.
    $webform->setSettings(['page' => FALSE])->save();
    $this->drupalGet('/base/path/' . str_replace('_', '-', $webform->id()));
    $assert_session->statusCodeEquals(404);
    $this->drupalGet('/base/path/' . str_replace('_', '-', $webform->id()) . '/confirmation');
    $assert_session->statusCodeEquals(404);

    // Disable automatic generation of paths.
    \Drupal::configFactory()->getEditable('webform.settings')
      ->set('settings.default_page_base_path', '')
      ->save();

    /* ********************************************************************** */
    // Without paths.
    /* ********************************************************************** */

    $webform = Webform::create([
      'langcode' => 'en',
      'status' => WebformInterface::STATUS_OPEN,
      'id' => 'test_no_paths',
      'title' => 'test_no_paths',
      'elements' => Yaml::encode([
        'test' => ['#markup' => 'test'],
      ]),
    ]);
    $webform->save();
    $webform_path = '/webform/' . $webform->id();
    $form_path = '/form/' . str_replace('_', '-', $webform->id());

    // Check default system submit path.
    $this->drupalGet($webform_path);
    $assert_session->statusCodeEquals(200);

    // Check no default alias submit path.
    $this->drupalGet($form_path);
    $assert_session->statusCodeEquals(404);

    /* ********************************************************************** */
    // Page theme.
    /* ********************************************************************** */

    $this->drupalLogin($this->rootUser);

    $webform = Webform::create([
      'langcode' => 'en',
      'status' => WebformInterface::STATUS_OPEN,
      'id' => 'test_admin_theme',
      'title' => 'test_admin_theme',
      'elements' => Yaml::encode([
        'test' => ['#markup' => 'test'],
      ]),
    ]);
    $webform->save();

    // Check that admin theme is not applied.
    $this->drupalGet('/webform/test_admin_theme');
    $assert_session->responseNotContains('claro');

    // Install Seven and set it as the default admin theme.
    \Drupal::service('theme_installer')->install(['claro']);

    $this->drupalGet('/admin/appearance');
    $edit = [
      'admin_theme' => 'claro',
      'use_admin_theme' => TRUE,
    ];
    $this->submitForm($edit, 'Save configuration');
    $webform->setSetting('page_theme_name', 'claro')->save();

    // Check that admin theme is applied.
    $this->drupalGet('/webform/test_admin_theme');
    $assert_session->responseContains('claro');

    /* ********************************************************************** */
    // Alias collisions.
    /* ********************************************************************** */

    // Restore generated aliases after the earlier no-path checks.
    \Drupal::configFactory()->getEditable('webform.settings')
      ->set('settings.default_page_base_path', '/form')
      ->save();

    $alias_storage = $this->container->get('entity_type.manager')->getStorage('path_alias');
    $alias_storage->create([
      'path' => '/node/' . $node->id(),
      'alias' => '/payroll-portal',
      'langcode' => 'en',
    ])->save();

    $builder = $this->drupalCreateUser(['create webform', 'edit own webform']);
    $this->assertFalse($builder->hasPermission('create url aliases'));
    $this->assertFalse($builder->hasPermission('administer url aliases'));
    $this->drupalLogout();
    $this->drupalLogin($builder);
    $this->drupalGet('/admin/structure/webform/add');
    $this->submitForm(['id' => 'alias_test', 'title' => 'Builder form'], 'Save');

    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $assert_session->statusCodeEquals(200);
    $this->submitForm(['page_submit_path' => '/payroll-portal'], 'Save');
    $assert_session->pageTextContains('The URL alias /payroll-portal is already in use by another page.');
    $this->assertSame('/node/' . $node->id(), $path_alias_repository->lookupByAlias('/payroll-portal', 'en')['path']);

    // Core trims trailing whitespace and backslashes before saving an alias.
    foreach (['/payroll-portal\\', '/payroll-portal '] as $alias) {
      $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
      $this->submitForm(['page_submit_path' => $alias], 'Save');
      $assert_session->pageTextContains('is already in use by another page.');
      $this->assertSame('/node/' . $node->id(), $path_alias_repository->lookupByAlias('/payroll-portal', 'en')['path']);
    }

    // A builder may still create an unused alias and save it again.
    $this->submitForm(['page_submit_path' => '/builder-form'], 'Save');
    $this->assertSame('/webform/alias_test', $path_alias_repository->lookupByAlias('/builder-form', 'en')['path']);
    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $this->submitForm([], 'Save');
    $this->assertSame('/webform/alias_test', $path_alias_repository->lookupByAlias('/builder-form', 'en')['path']);

    // An existing route cannot be used as a Webform alias.
    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $this->submitForm(['page_submit_path' => '/user/login'], 'Save');
    $assert_session->pageTextContains('The URL alias /user/login is already in use by another page.');
    $this->assertSame('/webform/alias_test', $path_alias_repository->lookupByAlias('/builder-form', 'en')['path']);
    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $this->submitForm(['page_submit_path' => '/user/login '], 'Save');
    $assert_session->pageTextContains('is already in use by another page.');

    // Routes are matched case-insensitively, as the Drupal router does.
    foreach (['/User/Login', '/Node/' . $node->id()] as $alias) {
      $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
      $this->submitForm(['page_submit_path' => $alias], 'Save');
      $assert_session->pageTextContains('is already in use by another page.');
      $this->assertNull($path_alias_repository->lookupByAlias('/user/login', 'en'));
    }

    // cspell:ignore üser usér lógin Nöde über
    // Accent-insensitive alias lookup must not claim an existing route.
    foreach (['/üser/login', '/usér/lógin', '/Nöde/' . $node->id()] as $alias) {
      $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
      $this->submitForm(['page_submit_path' => $alias], 'Save');
      $assert_session->pageTextContains('is already in use by another page.');
      $this->assertNull($path_alias_repository->lookupByAlias('/user/login', 'en'));
    }

    // utf8mb4_general_ci treats U+0130 as "i" in the alias lookup.
    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $this->submitForm(['page_submit_path' => "/filter/t\u{0130}ps"], 'Save');
    $assert_session->pageTextContains('is already in use by another page.');
    $this->assertNull($path_alias_repository->lookupByAlias('/filter/tips', 'en'));

    // Database collation treats U+FF0F as a path separator.
    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $this->submitForm(['page_submit_path' => "/node\u{FF0F}" . $node->id()], 'Save');
    $assert_session->pageTextContains('is already in use by another page.');
    $this->assertNull($path_alias_repository->lookupByAlias('/node/' . $node->id(), 'en'));

    // An unused Unicode alias remains available.
    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $this->submitForm(['page_submit_path' => '/über-uns'], 'Save');
    $assert_session->pageTextNotContains('is already in use by another page.');
    $this->assertSame('/webform/alias_test', $path_alias_repository->lookupByAlias('/über-uns', 'en')['path']);

    // A future entity route must not be claimed before the entity exists.
    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $this->submitForm(['page_submit_path' => '/node/99999'], 'Save');
    $assert_session->pageTextContains('The URL alias /node/99999 is already in use by another page.');
    $this->assertNull($path_alias_repository->lookupByAlias('/node/99999', 'en'));

    // Generated suffixes cannot replace another alias.
    foreach (['confirmation', 'submissions', 'drafts'] as $suffix) {
      $base = '/builder-new-' . $suffix;
      $alias_storage->create([
        'path' => '/node/' . $node->id(),
        'alias' => $base . '/' . $suffix,
        'langcode' => 'en',
      ])->save();
      $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
      $this->submitForm(['page_submit_path' => $base], 'Save');
      $assert_session->pageTextContains('The URL alias ' . $base . '/' . $suffix . ' is already in use by another page.');
      $this->assertSame('/node/' . $node->id(), $path_alias_repository->lookupByAlias($base . '/' . $suffix, 'en')['path']);
    }

    // A custom confirmation path leaves the generated path unused.
    $alias_storage->create([
      'path' => '/node/' . $node->id(),
      'alias' => '/builder-custom/confirmation',
      'langcode' => 'en',
    ])->save();
    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $this->submitForm([
      'page_submit_path' => '/builder-custom',
      'page_confirm_path' => '/builder-custom-done',
    ], 'Save');
    $assert_session->pageTextNotContains('is already in use by another page.');
    $this->assertSame('/webform/alias_test/confirmation', $path_alias_repository->lookupByAlias('/builder-custom-done', 'en')['path']);
    $this->assertSame('/node/' . $node->id(), $path_alias_repository->lookupByAlias('/builder-custom/confirmation', 'en')['path']);

    // The custom confirmation path is checked independently.
    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $this->submitForm(['page_confirm_path' => '/payroll-portal'], 'Save');
    $assert_session->pageTextContains('The URL alias /payroll-portal is already in use by another page.');
    $this->assertSame('/node/' . $node->id(), $path_alias_repository->lookupByAlias('/payroll-portal', 'en')['path']);

    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $this->submitForm(['page_confirm_path' => '/üser/login'], 'Save');
    $assert_session->pageTextContains('The URL alias /üser/login is already in use by another page.');
    $this->assertNull($path_alias_repository->lookupByAlias('/user/login', 'en'));

    // A second Webform's generated aliases are protected too.
    $other = Webform::create(['id' => 'other_form', 'title' => 'Other form']);
    $other->save();
    $this->drupalGet('/admin/structure/webform/manage/alias_test/settings');
    $this->submitForm(['page_submit_path' => '/form/other-form'], 'Save');
    $assert_session->pageTextContains('The URL alias /form/other-form is already in use by another page.');
    $this->assertSame('/webform/other_form', $path_alias_repository->lookupByAlias('/form/other-form', 'en')['path']);

    // New and duplicated Webforms cannot claim a generated alias in use.
    $alias_storage->create([
      'path' => '/node/' . $node->id(),
      'alias' => '/form/payroll',
      'langcode' => 'en',
    ])->save();
    $this->drupalGet('/admin/structure/webform/add');
    $this->submitForm(['id' => 'payroll', 'title' => 'Payroll form'], 'Save');
    $assert_session->pageTextContains('The URL alias /form/payroll is already in use by another page.');
    $this->assertNull(Webform::load('payroll'));
    $this->assertSame('/node/' . $node->id(), $path_alias_repository->lookupByAlias('/form/payroll', 'en')['path']);

    $this->drupalGet('/admin/structure/webform/manage/alias_test/duplicate');
    $this->submitForm(['id' => 'payroll', 'title' => 'Payroll copy'], 'Save');
    $assert_session->pageTextContains('The URL alias /form/payroll is already in use by another page.');
    $this->assertNull(Webform::load('payroll'));

    // Configuration and programmatic saves must not bypass the same check.
    Webform::create(['id' => 'payroll', 'title' => 'Imported payroll form'])->save();
    $this->assertSame('/node/' . $node->id(), $path_alias_repository->lookupByAlias('/form/payroll', 'en')['path']);

    $builder_webform = Webform::load('alias_test');
    $builder_webform->setSetting('page_submit_path', '/üser/login')->save();
    $this->assertNull($path_alias_repository->lookupByAlias('/user/login', 'en'));
  }

}
