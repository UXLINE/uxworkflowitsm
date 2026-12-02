<?php

/**
 * glpiworkflow - src/Trigger/TriggerEvaluator.php
 * Évaluation pure des critères de déclenchement.
 *
 * @since 1.8.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Trigger;

/**
 * Évalue une liste plate de critères combinés par AND ou OR.
 *
 * @since 1.8.0
 */
final class TriggerEvaluator
{
    /**
     * @param array<string, mixed> $definition
     * @param TriggerContext       $context
     *
     * @return bool
     *
     * @since 1.8.0
     */
   public function matches(array $definition, TriggerContext $context): bool {
       $criteria = $definition['criteria'] ?? [];
      if (!is_array($criteria) || $criteria === []) {
          return true;
      }

       $operator = strtoupper((string) ($definition['operator'] ?? 'AND'));
       $results = [];

      foreach ($criteria as $criterion) {
         if (!is_array($criterion)) {
             return false;
         }
          $results[] = $this->matchesCriterion($criterion, $context);
      }

      if ($operator === 'OR') {
          return in_array(true, $results, true);
      }

       return !in_array(false, $results, true);
   }

    /**
     * Indique si au moins un critère de transition est réellement satisfait
     * par l'événement courant.
     *
     * @param array<string, mixed> $definition
     * @param TriggerContext       $context
     *
     * @return bool
     *
     * @since 1.8.0
     */
   public function hasMatchingTransition(array $definition, TriggerContext $context): bool {
       $criteria = $definition['criteria'] ?? [];
      if (!is_array($criteria)) {
          return false;
      }

      foreach ($criteria as $criterion) {
         if (is_array($criterion)
              && ($criterion['operator'] ?? '') === TriggerCatalog::OP_BECOMES
              && $this->matchesTransition(
                  (string) ($criterion['field'] ?? ''),
                  $criterion['value'] ?? null,
                  $context
              )
          ) {
             return true;
         }
      }

       return false;
   }

    /**
     * @param array<string, mixed> $criterion
     * @param TriggerContext       $context
     *
     * @return bool
     *
     * @since 1.8.0
     */
   private function matchesCriterion(array $criterion, TriggerContext $context): bool {
       $field = (string) ($criterion['field'] ?? '');
       $operator = (string) ($criterion['operator'] ?? '');
       $expected = $criterion['value'] ?? null;
       $actual = $context->getCurrentValue($field);

      if ($operator === TriggerCatalog::OP_BECOMES) {
          return $this->matchesTransition($field, $expected, $context);
      }

       return $this->compareState($actual, $operator, $expected);
   }

    /**
     * @param string         $field
     * @param mixed          $expected
     * @param TriggerContext $context
     *
     * @return bool
     *
     * @since 1.8.0
     */
   private function matchesTransition(string $field, $expected, TriggerContext $context): bool {
      if ($context->getEvent() !== TriggerCatalog::EVENT_UPDATE) {
          return false;
      }
      if (!$context->wasUpdated($field) || !$context->hasOldValue($field)) {
          return false;
      }

       $old = $context->getOldValue($field);
       $current = $context->getCurrentValue($field);

       return (string) $old !== (string) $current
          && (string) $current === (string) $expected;
   }

    /**
     * @param mixed  $actual
     * @param string $operator
     * @param mixed  $expected
     *
     * @return bool
     *
     * @since 1.8.0
     */
   private function compareState($actual, string $operator, $expected): bool {
      switch ($operator) {
         case TriggerCatalog::OP_EQUALS:
              return (string) $actual === (string) $expected;

         case TriggerCatalog::OP_NOT_EQUALS:
              return (string) $actual !== (string) $expected;

         case TriggerCatalog::OP_GREATER_THAN:
              return $this->compareNumeric($actual, $expected, static fn(float $a, float $b): bool => $a > $b);

         case TriggerCatalog::OP_GREATER_OR_EQUAL:
              return $this->compareNumeric($actual, $expected, static fn(float $a, float $b): bool => $a >= $b);

         case TriggerCatalog::OP_LESS_THAN:
              return $this->compareNumeric($actual, $expected, static fn(float $a, float $b): bool => $a < $b);

         case TriggerCatalog::OP_LESS_OR_EQUAL:
              return $this->compareNumeric($actual, $expected, static fn(float $a, float $b): bool => $a <= $b);

         default:
              return false;
      }
   }

    /**
     * @param mixed    $actual
     * @param mixed    $expected
     * @param callable $comparator
     *
     * @return bool
     *
     * @since 1.8.0
     */
   private function compareNumeric($actual, $expected, callable $comparator): bool {
      if (!is_numeric($actual) || !is_numeric($expected)) {
          return false;
      }

       return $comparator((float) $actual, (float) $expected);
   }
}
