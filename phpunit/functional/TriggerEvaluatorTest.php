<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - phpunit/functional/TriggerEvaluatorTest.php
 * Tests unitaires du moteur de critères de déclenchement.
 * ---------------------------------------------------------------------
 *
 * @since 1.8.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Tests;

use GlpiPlugin\Glpiworkflow\Trigger\TriggerContext;
use GlpiPlugin\Glpiworkflow\Trigger\TriggerEvaluator;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie les critères d'état et de transition sans accès à la base.
 *
 * @since 1.8.0
 */
final class TriggerEvaluatorTest extends TestCase
{
    /**
     * @return void
     *
     * @since 1.8.0
     */
   public function testStateCriterionMatchesCurrentValue(): void {
       $context = new TriggerContext('Ticket', 42, 'item_add', ['priority' => 5]);
       $definition = [
          'operator' => 'AND',
          'criteria' => [
              ['field' => 'priority', 'operator' => 'greater_or_equal', 'value' => 4],
          ],
       ];

       $this->assertTrue((new TriggerEvaluator())->matches($definition, $context));
   }

    /**
     * @return void
     *
     * @since 1.8.0
     */
   public function testBecomesMatchesRealTransition(): void {
       $context = new TriggerContext(
           'Ticket',
           42,
           'item_update',
           ['status' => 4],
           ['status' => 2],
           ['status']
       );
       $definition = [
          'operator' => 'AND',
          'criteria' => [
              ['field' => 'status', 'operator' => 'becomes', 'value' => 4],
          ],
       ];

       $this->assertTrue((new TriggerEvaluator())->matches($definition, $context));
   }

    /**
     * @return void
     *
     * @since 1.8.0
     */
   public function testBecomesDoesNotMatchUnrelatedUpdate(): void {
       $context = new TriggerContext(
           'Ticket',
           42,
           'item_update',
           ['status' => 4],
           [],
           []
       );
       $definition = [
          'operator' => 'AND',
          'criteria' => [
              ['field' => 'status', 'operator' => 'becomes', 'value' => 4],
          ],
       ];

       $this->assertFalse((new TriggerEvaluator())->matches($definition, $context));
   }

    /**
     * @return void
     *
     * @since 1.8.0
     */
   public function testOrAcceptsOneMatchingCriterion(): void {
       $context = new TriggerContext('Ticket', 42, 'item_add', ['priority' => 3, 'type' => 2]);
       $definition = [
          'operator' => 'OR',
          'criteria' => [
              ['field' => 'priority', 'operator' => 'greater_or_equal', 'value' => 5],
              ['field' => 'type', 'operator' => 'equals', 'value' => 2],
          ],
       ];

       $this->assertTrue((new TriggerEvaluator())->matches($definition, $context));
   }

    /**
     * @return void
     *
     * @since 1.8.0
     */
   public function testTransitionPolicyCanRequireAnActuallyMatchingTransition(): void {
       $evaluator = new TriggerEvaluator();
       $definition = [
          'operator' => 'OR',
          'criteria' => [
              ['field' => 'priority', 'operator' => 'greater_or_equal', 'value' => 4],
              ['field' => 'status', 'operator' => 'becomes', 'value' => 4],
          ],
       ];
       $unrelatedUpdate = new TriggerContext(
           'Ticket',
           42,
           'item_update',
           ['priority' => 5, 'status' => 2],
           [],
           []
       );

       $this->assertTrue($evaluator->matches($definition, $unrelatedUpdate));
       $this->assertFalse($evaluator->hasMatchingTransition($definition, $unrelatedUpdate));
   }
}
