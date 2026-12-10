<?php

namespace Drupal\webform;

/**
 * Defines path alias operations for Webforms.
 */
interface WebformPathAliasManagerInterface {

  /**
   * Finds a conflicting alias for the given Webform page settings.
   *
   * @return array|null
   *   The conflicting alias and setting, or NULL when all aliases are free or
   *   no base alias can be generated.
   */
  public function findConflictForSettings(string $webform_id, string $submit_alias, string $confirmation_alias): ?array;

  /**
   * Creates or updates the aliases for a Webform.
   */
  public function updatePaths(WebformInterface $webform): void;

  /**
   * Deletes the aliases for a Webform.
   */
  public function deletePaths(WebformInterface $webform): void;

}
