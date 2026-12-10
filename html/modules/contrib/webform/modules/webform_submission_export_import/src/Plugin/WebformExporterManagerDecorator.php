<?php

namespace Drupal\webform_submission_export_import\Plugin;

use Drupal\Core\Session\AccountInterface;
use Drupal\webform\Plugin\WebformExporterManagerInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Restricts the import-compatible exporter to users with its permission.
 *
 * The decorated manager owns the plugin definition cache.
 */
class WebformExporterManagerDecorator implements WebformExporterManagerInterface {

  /**
   * Constructs the exporter manager decorator.
   *
   * @phpstan-ignore-next-line pluginManagerSetsCacheBackend.missingCacheBackend
   */
  public function __construct(
    protected WebformExporterManagerInterface $inner,
    protected AccountInterface $currentUser,
  ) {}

  /**
   * Indicates whether this is a CLI request.
   */
  protected function isCli(): bool {
    return PHP_SAPI === 'cli';
  }

  /**
   * Checks if the current user has permission to access the export plugin.
   */
  protected function checkExportPluginAccess(array &$items): void {
    if (!$this->isCli() && !$this->currentUser->hasPermission('access webform submission export import')) {
      unset($items['webform_submission_export_import']);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getInstances(array $configuration = []) {
    $instances = $this->inner->getInstances($configuration);
    $this->checkExportPluginAccess($instances);
    return $instances;
  }

  /**
   * {@inheritdoc}
   */
  public function getOptions() {
    $options = $this->inner->getOptions();
    $this->checkExportPluginAccess($options);
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function createInstance($plugin_id, array $configuration = []) {
    if ($plugin_id === 'webform_submission_export_import'
      && !$this->isCli()
      && !$this->currentUser->hasPermission('access webform submission export import')) {
      throw new AccessDeniedHttpException();
    }

    return $this->inner->createInstance($plugin_id, $configuration);
  }

  /**
   * {@inheritdoc}
   */
  public function getDefinition($plugin_id, $exception_on_invalid = TRUE) {
    return $this->inner->getDefinition($plugin_id, $exception_on_invalid);
  }

  /**
   * {@inheritdoc}
   */
  public function getDefinitions() {
    return $this->inner->getDefinitions();
  }

  /**
   * {@inheritdoc}
   */
  public function hasDefinition($plugin_id) {
    return $this->inner->hasDefinition($plugin_id);
  }

  /**
   * {@inheritdoc}
   */
  public function getInstance(array $options) {
    return $this->inner->getInstance($options);
  }

  /**
   * {@inheritdoc}
   */
  public function clearCachedDefinitions(): void {
    $this->inner->clearCachedDefinitions();
  }

  /**
   * {@inheritdoc}
   */
  public function useCaches($use_caches = FALSE): void {
    $this->inner->useCaches($use_caches);
  }

  /**
   * {@inheritdoc}
   */
  public function getFallbackPluginId($plugin_id, array $configuration = []) {
    return $this->inner->getFallbackPluginId($plugin_id, $configuration);
  }

  /**
   * {@inheritdoc}
   */
  public function getCategories() {
    return $this->inner->getCategories();
  }

  /**
   * {@inheritdoc}
   */
  public function getSortedDefinitions(?array $definitions = NULL) {
    return $this->inner->getSortedDefinitions($definitions);
  }

  /**
   * {@inheritdoc}
   */
  public function getGroupedDefinitions(?array $definitions = NULL) {
    return $this->inner->getGroupedDefinitions($definitions);
  }

  /**
   * {@inheritdoc}
   */
  public function removeExcludeDefinitions(array $definitions) {
    return $this->inner->removeExcludeDefinitions($definitions);
  }

}
