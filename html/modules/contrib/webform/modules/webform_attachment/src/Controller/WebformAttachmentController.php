<?php

namespace Drupal\webform_attachment\Controller;

use Drupal\Component\Transliteration\TransliterationInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Render\Element;
use Drupal\webform\WebformInterface;
use Drupal\webform\WebformSubmissionInterface;
use Drupal\webform_attachment\Plugin\WebformElement\WebformAttachmentBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Defines a controller to return a webform attachment.
 */
class WebformAttachmentController extends ControllerBase implements ContainerInjectionInterface {

  /**
   * Element info.
   *
   * @var \Drupal\Core\Render\ElementInfoManager
   */
  protected $elementInfo;

  /**
   * The webform element plugin manager.
   *
   * @var \Drupal\webform\Plugin\WebformElementManagerInterface
   */
  protected $elementManager;

  /**
   * The transliteration service.
   */
  protected TransliterationInterface $transliteration;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->elementInfo = $container->get('plugin.manager.element_info');
    $instance->elementManager = $container->get('plugin.manager.webform.element');
    $instance->transliteration = $container->get('transliteration');
    return $instance;
  }

  /**
   * Response callback to download an attachment.
   *
   * @param \Drupal\webform\WebformInterface $webform
   *   A webform.
   * @param \Drupal\webform\WebformSubmissionInterface $webform_submission
   *   A webform submission.
   * @param string $element
   *   The attachment element webform key.
   * @param string $filename
   *   The attachment filename.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   A response containing the attachment's file.
   */
  public function download(WebformInterface $webform, WebformSubmissionInterface $webform_submission, $element, $filename) {
    // Make sure the webform id and submission webform id match.
    if ($webform->id() !== $webform_submission->getWebform()->id()) {
      throw new NotFoundHttpException();
    }

    // Get the webform element and plugin.
    $element = $webform_submission->getWebform()->getElement($element) ?: [];
    $element_plugin = $this->elementManager->getElementInstance($element, $webform_submission);

    // Make sure the element is a webform attachment.
    if (!$element_plugin instanceof WebformAttachmentBase) {
      throw new NotFoundHttpException();
    }

    // Make sure element #access is not FALSE.
    // The #private property is used to to set #access to FALSE.
    // @see \Drupal\webform\Entity\Webform::initElementsRecursive
    if (!Element::isVisibleElement($element)) {
      throw new AccessDeniedHttpException();
    }

    // Make sure the current user can view the element.
    if (!$element_plugin->checkAccessRules('view', $element)) {
      throw new AccessDeniedHttpException();
    }

    // Get base form element for webform element derivatives.
    // @see \Drupal\webform_entity_print\Plugin\Derivative\WebformEntityPrintWebformElementDeriver
    [$type] = explode(':', $element['#type']);
    /** @var \Drupal\webform_attachment\Element\WebformAttachmentInterface $element_info */
    $element_info = $this->elementInfo->createInstance($type);

    // Get attachment information.
    $attachment_name = $element_info::getFileName($element, $webform_submission);
    $attachment_mime = $element_info::getFileMimeType($element, $webform_submission);
    $attachment_content = $element_info::getFileContent($element, $webform_submission);

    // Make sure the attachment can be downloaded.
    if (empty($attachment_name) || empty($attachment_content) || empty($attachment_mime)) {
      throw new NotFoundHttpException();
    }

    // HeaderUtils::makeDisposition() rejects '/' and '\\' in file names, and
    // token-generated names can contain a backslash.
    $attachment_name = str_replace(['/', '\\'], '', $attachment_name);

    // Provide an ASCII fallback for token-generated attachment names.
    $filename_fallback = $this->transliteration->transliterate($attachment_name);
    $filename_fallback = preg_replace('([^\w\s\d\-_~,;:\[\]\(\].]|[\.]{2,})', '', $filename_fallback);
    $filename_fallback = preg_replace('/\s+/', '-', $filename_fallback);
    $filename_fallback = trim($filename_fallback, '-');
    if ($filename_fallback === '') {
      $filename_fallback = 'attachment';
    }

    $disposition = !empty($element['#download']) || WebformAttachmentBase::isDownloadMimeType($attachment_mime)
      ? HeaderUtils::DISPOSITION_ATTACHMENT
      : HeaderUtils::DISPOSITION_INLINE;

    // Return the file.
    $headers = [
      'Content-Length' => strlen($attachment_content),
      'Content-Type' => $attachment_mime,
      'Content-Disposition' => HeaderUtils::makeDisposition(
        $disposition, $attachment_name, $filename_fallback
      ),
      'X-Content-Type-Options' => 'nosniff',
    ];
    return new Response($attachment_content, 200, $headers);
  }

}
