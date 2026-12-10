<?php

namespace Drupal\webform;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Language\LanguageInterface;
use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\Core\Routing\RouteProviderInterface;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;

/**
 * Manages the path aliases generated for Webforms.
 */
class WebformPathAliasManager implements WebformPathAliasManagerInterface {

  /**
   * Suffixes of the Webform source paths managed by this service.
   */
  private const PATH_SUFFIXES = ['', '/confirmation', '/submissions', '/drafts'];

  /**
   * Constructs the Webform path alias service.
   */
  public function __construct(
    protected ModuleHandlerInterface $moduleHandler,
    protected ConfigFactoryInterface $configFactory,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected Connection $database,
    protected RouteProviderInterface $routeProvider,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function findConflictForSettings(string $webform_id, string $submit_alias, string $confirmation_alias): ?array {
    $base_alias = $this->getBaseAlias($webform_id, $submit_alias);
    if ($base_alias === NULL) {
      return NULL;
    }

    // Finds a conflict with a base, submissions, or drafts alias.
    foreach (self::PATH_SUFFIXES as $suffix) {
      if ($suffix === '/confirmation') {
        continue;
      }
      $alias = $base_alias . $suffix;
      if ($this->isConflict('/webform/' . $webform_id . $suffix, $alias)) {
        return ['alias' => $alias, 'setting' => 'page_submit_path'];
      }
    }

    // Finds a conflict with confirmation alias.
    $alias = $confirmation_alias ?: $base_alias . '/confirmation';
    if ($this->isConflict('/webform/' . $webform_id . '/confirmation', $alias)) {
      return [
        'alias' => $alias,
        'setting' => $confirmation_alias ? 'page_confirm_path' : 'page_submit_path',
      ];
    }
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function updatePaths(WebformInterface $webform): void {
    if (!$this->moduleHandler->moduleExists('path')) {
      return;
    }

    if (!$webform->hasPage()) {
      $this->deletePaths($webform);
      return;
    }

    $path_base_alias = $this->getBaseAlias($webform->id(), $webform->getSetting('page_submit_path') ?: '');
    if ($path_base_alias === NULL) {
      return;
    }

    $confirmation_alias = $webform->getSetting('page_confirm_path') ?: '';
    foreach (self::PATH_SUFFIXES as $suffix) {
      $source = '/webform/' . $webform->id() . $suffix;
      $alias = $suffix === '/confirmation' && $confirmation_alias
        ? $confirmation_alias
        : $path_base_alias . $suffix;
      $this->updatePath($source, $alias, $webform->language()->getId());
      $this->updatePath($source, $alias, LanguageInterface::LANGCODE_NOT_SPECIFIED);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function deletePaths(WebformInterface $webform): void {
    if (!$this->moduleHandler->moduleExists('path')) {
      return;
    }

    $storage = $this->entityTypeManager->getStorage('path_alias');
    $query = $storage->getQuery('OR')->accessCheck(TRUE);
    foreach (self::PATH_SUFFIXES as $suffix) {
      $query->condition('path', '/webform/' . $webform->id() . $suffix);
    }
    if ($ids = $query->execute()) {
      $storage->delete($storage->loadMultiple($ids));
    }
  }

  /**
   * Resolves a custom or configured default base alias.
   *
   * @return string|null
   *   The base alias, or NULL when no base path is configured.
   */
  protected function getBaseAlias(string $webform_id, string $submit_alias): ?string {
    if ($submit_alias) {
      return $submit_alias;
    }

    $default_base = $this->configFactory->get('webform.settings')->get('settings.default_page_base_path');
    return $default_base ? $default_base . '/' . str_replace('_', '-', $webform_id) : NULL;
  }

  /**
   * Checks an alias against existing aliases and routes.
   *
   * @param string $source
   *   The Webform's internal path.
   * @param string $alias
   *   The proposed alias.
   *
   * @return bool
   *   TRUE if the alias belongs to another path.
   */
  protected function isConflict(string $source, string $alias): bool {
    // Match path_alias entity normalization before checking for collisions.
    $alias = rtrim(trim($alias), "\\/");
    if ($alias === $source) {
      return FALSE;
    }

    $storage = $this->entityTypeManager->getStorage('path_alias');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('status', 1)
      ->condition('alias', $this->database->escapeLike($alias), 'LIKE')
      ->execute();
    foreach ($storage->loadMultiple($ids) as $existing_alias) {
      if ($existing_alias->getPath() !== $source) {
        return TRUE;
      }
    }

    // The alias lookup can equate compatibility characters with route
    // separators and ignore combining marks. Check those spellings as well.
    // @see \Drupal\path_alias\AliasRepository::lookupByAlias()
    $candidates = [$alias];
    $normalized = \Normalizer::normalize($alias, \Normalizer::FORM_KC);
    if (is_string($normalized)) {
      $candidates[] = $normalized;
    }
    $decomposed = \Normalizer::normalize($alias, \Normalizer::FORM_KD);
    if (is_string($decomposed)) {
      $candidates[] = preg_replace('/\p{Mn}+/u', '', $decomposed);
    }

    foreach (array_unique(array_filter($candidates)) as $candidate) {
      if ($this->isRouteConflict(rtrim($candidate, "\\/"))) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * Checks whether a candidate alias would claim a route.
   */
  protected function isRouteConflict(string $alias): bool {
    // Path validation misses routes whose entity parameter does not exist yet.
    try {
      $request = Request::create($alias);
    }
    catch (BadRequestException) {
      // Browsers never send such a path (for example, one with a backslash),
      // so it cannot be a route path.
      return FALSE;
    }
    // Check the proposed path directly, without resolving one of this
    // Webform's existing aliases to its system path first.
    $routes = $this->routeProvider->getRoutesByPattern($request->getPathInfo());
    $matcher = new UrlMatcher($routes, (new RequestContext())->fromRequest($request));
    // The Drupal router also matches routes case-insensitively.
    // @see \Drupal\Core\Routing\Router::matchCollection()
    $path = $request->getPathInfo();
    foreach (array_unique([$path, mb_strtolower($path)]) as $candidate) {
      try {
        $match = $matcher->match($candidate);
        if (isset($match[RouteObjectInterface::ROUTE_NAME])) {
          return TRUE;
        }
      }
      catch (MethodNotAllowedException) {
        // A route exists for this path, only for another HTTP method.
        return TRUE;
      }
      catch (ResourceNotFoundException) {
        // Try the next candidate.
      }
    }

    // Route outlines use the database collation. An accent-equivalent route
    // may be a candidate even when its regex does not match this spelling.
    return $routes->count() > 0;
  }

  /**
   * Saves a path alias unless it would replace another page's alias.
   */
  protected function updatePath(string $source, string $alias, string $langcode): void {
    if ($this->isConflict($source, $alias)) {
      return;
    }

    $storage = $this->entityTypeManager->getStorage('path_alias');
    $path_aliases = $storage->loadByProperties(['path' => $source, 'langcode' => $langcode]);
    if ($path_aliases) {
      /** @var \Drupal\path_alias\PathAliasInterface $path_alias */
      $path_alias = reset($path_aliases);
      if ($path_alias->getAlias() === $alias) {
        return;
      }
    }
    else {
      $path_alias = $storage->create([
        'path' => $source,
        'langcode' => $langcode,
      ]);
    }

    $path_alias->setAlias($alias);
    $path_alias->save();
  }

}
