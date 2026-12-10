<?php

namespace Drupal\Tests\webform\Functional\Token;

use Drupal\Tests\webform\Functional\WebformBrowserTestBase;

/**
 * Tests ignoring keys during token replacement.
 *
 * @group webform
 */
class WebformTokenIgnoredKeysTest extends WebformBrowserTestBase {

  /**
   * Tests ignoring exact keys during recursive token replacement.
   */
  public function testIgnoredKeys(): void {
    /** @var \Drupal\webform\WebformTokenManagerInterface $token_manager */
    $token_manager = \Drupal::service('webform.token_manager');
    \Drupal::configFactory()->getEditable('system.site')->set('name', 'Token test')->save();

    $input = [
      'ignored' => '[site:name]',
      'replaced' => '[site:name]',
      'nested' => [
        'ignored' => '[site:name]',
        'replaced' => '[site:name]',
        'deeper' => [
          'ignored' => '[site:name]',
          'replaced' => '[site:name]',
        ],
      ],
    ];
    $expected = [
      'ignored' => '[site:name]',
      'replaced' => 'Token test',
      'nested' => [
        'ignored' => '[site:name]',
        'replaced' => 'Token test',
        'deeper' => [
          'ignored' => '[site:name]',
          'replaced' => 'Token test',
        ],
      ],
    ];

    // Check that ignored keys are preserved at every array depth.
    $this->assertSame($expected, $token_manager->replace($input, NULL, [], ['ignored_keys' => ['ignored']]));
    $this->assertSame($expected, $token_manager->replaceNoRenderContext($input, NULL, [], ['ignored_keys' => ['ignored']]));
    $this->assertSame('Token test', $token_manager->replace('[site:name]', NULL, [], ['ignored_keys' => ['ignored']]));

    // Check that replacement without the option remains unchanged.
    $this->assertSame('Token test', $token_manager->replace($input)['ignored']);
    $this->assertSame('Token test', $token_manager->replace($input)['nested']['deeper']['ignored']);
  }

}
