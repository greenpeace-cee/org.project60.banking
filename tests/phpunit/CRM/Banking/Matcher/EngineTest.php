<?php
/*
 * This program is free software: you can redistribute it and/or modify it under
 * the terms of the GNU Affero General Public License as published by the Free
 * Software Foundation, either version 3 of the License, or (at your option) any
 * later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

declare(strict_types = 1);

/**
 * @covers CRM_Banking_Matcher_Engine
 *
 * @group headless
 */
final class CRM_Banking_Matcher_EngineTest extends CRM_Banking_TestBase {

  /**
   * A PHP error in a matcher doesn't keep the transaction's lock: the next transaction can still be matched.
   */
  public function testErrorInMatcherReleasesLock(): void {
    $this->createRegexAnalyser();
    $failingTransactionId = $this->createTransaction();
    $nextTransactionId = $this->createTransaction();

    $engine = new class($failingTransactionId) extends CRM_Banking_Matcher_Engine {

      private int $failingTransactionId;

      public function __construct(int $failingTransactionId) {
        $this->failingTransactionId = $failingTransactionId;
      }

      protected function matchPlugin(CRM_Banking_PluginModel_Matcher $plugin, CRM_Banking_Matcher_Context $context): bool {
        if ((int) $context->btx->id === $this->failingTransactionId) {
          throw new \Error('Error in matcher');
        }
        return parent::matchPlugin($plugin, $context);
      }

    };

    // The error reaches the caller; the next transaction is matched before PHPUnit checks it.
    $this->expectException(\Error::class);
    $this->expectExceptionMessage('Error in matcher');
    try {
      $engine->match($failingTransactionId);
    }
    finally {
      $engine->match($nextTransactionId);
      static::assertEquals(
        $this->getTxStatusID('suggestions'),
        $this->getTransaction($nextTransactionId)['status_id'],
        'The next transaction should be matched.'
      );
    }
  }

}
