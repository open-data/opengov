<?php

namespace Drupal\Tests\webform\Unit\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Entity\EntityType;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\webform\WebformInterface;
use Drupal\webform\WebformSubmissionAccessControlHandler;
use Drupal\webform\WebformSubmissionInterface;

/**
 * Tests webform submission base field access.
 *
 * @coversDefaultClass \Drupal\webform\WebformSubmissionAccessControlHandler
 *
 * @group webform
 */
class WebformSubmissionFieldAccessTest extends WebformAccessTestBase {

  /**
   * Tests identifying and administrative base fields for different accounts.
   *
   * @covers ::checkFieldAccess
   */
  public function testFieldAccess(): void {
    $owner = $this->createMock(AccountInterface::class);
    $other = $this->createMock(AccountInterface::class);
    $staff = $this->createMock(AccountInterface::class);

    $webform = $this->createMock(WebformInterface::class);
    $webform->method('getCacheContexts')->willReturn([]);
    $webform->method('getCacheTags')->willReturn([]);
    $webform->method('getCacheMaxAge')->willReturn(Cache::PERMANENT);
    $webform->method('access')->willReturnCallback(
      static function ($operation, $account) use ($staff) {
        return $account === $staff ? AccessResult::allowed() : AccessResult::neutral();
      }
    );

    $submission = $this->createMock(WebformSubmissionInterface::class);
    $submission->method('getWebform')->willReturn($webform);
    $submission->method('access')->willReturn(AccessResult::allowed());
    $items = $this->createMock(FieldItemListInterface::class);
    $items->method('getEntity')->willReturn($submission);

    $handler = new class(new EntityType(['id' => 'webform_submission'])) extends WebformSubmissionAccessControlHandler {

      /**
       * {@inheritdoc}
       */
      public function checkFieldAccess($operation, FieldDefinitionInterface $field_definition, AccountInterface $account, ?FieldItemListInterface $items = NULL): AccessResultInterface {
        return parent::checkFieldAccess($operation, $field_definition, $account, $items);
      }

    };

    $field = function (string $name): FieldDefinitionInterface {
      $storage = $this->createMock(FieldStorageDefinitionInterface::class);
      $storage->method('isBaseField')->willReturn(TRUE);
      $definition = $this->createMock(FieldDefinitionInterface::class);
      $definition->method('getName')->willReturn($name);
      $definition->method('getFieldStorageDefinition')->willReturn($storage);
      return $definition;
    };

    // Check that identifying fields do not require view-any access.
    foreach (['serial', 'sid', 'uuid', 'created', 'webform_id'] as $field_name) {
      $this->assertTrue($handler->checkFieldAccess('view', $field($field_name), $owner, $items)->isAllowed());
    }

    // Check that submission view access does not expose administrative fields.
    foreach (['notes', 'remote_addr', 'token'] as $field_name) {
      $this->assertFalse($handler->checkFieldAccess('view', $field($field_name), $owner, $items)->isAllowed());
      $this->assertFalse($handler->checkFieldAccess('edit', $field($field_name), $owner, $items)->isAllowed());
    }

    // Check that staff can view and edit administrative fields.
    $this->assertTrue($handler->checkFieldAccess('view', $field('notes'), $staff, $items)->isAllowed());
    $this->assertTrue($handler->checkFieldAccess('edit', $field('notes'), $staff, $items)->isAllowed());

    // Check that a definition-only request retains core's default access.
    $this->assertTrue($handler->checkFieldAccess('view', $field('notes'), $other)->isAllowed());
  }

}
