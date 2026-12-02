<?php

/**
 * glpiworkflow - src/Trigger/LegacyTriggerConverter.php
 * Conversion non destructive des déclencheurs 1.7.x vers le modèle 1.8.0.
 *
 * @since 1.8.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Trigger;

use GlpiPlugin\Glpiworkflow\Condition\CategoryCreatedCondition;
use GlpiPlugin\Glpiworkflow\Condition\FieldComparisonCondition;
use GlpiPlugin\Glpiworkflow\Condition\MajorIncidentCondition;
use GlpiPlugin\Glpiworkflow\Condition\PriorityAtLeastCondition;

/**
 * Convertit uniquement les anciennes conditions dont la sémantique est certaine.
 *
 * @since 1.8.0
 */
final class LegacyTriggerConverter
{
    /**
     * @param string               $conditionClass
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>|null
     *
     * @since 1.8.0
     */
   public function convert(string $conditionClass, array $parameters): ?array {
       $criteria = null;

      if ($conditionClass === CategoryCreatedCondition::class) {
          $criteria = [[
            'field' => 'itilcategories_id',
            'operator' => TriggerCatalog::OP_EQUALS,
            'value' => $parameters['itilcategories_id'] ?? 0,
          ]];
      } else if ($conditionClass === PriorityAtLeastCondition::class) {
          $value = $parameters['min_priority'] ?? $parameters['priority'] ?? 0;
          $criteria = [[
            'field' => 'priority',
            'operator' => TriggerCatalog::OP_GREATER_OR_EQUAL,
            'value' => $value,
          ]];
      } else if ($conditionClass === MajorIncidentCondition::class) {
          $criteria = [
            [
                'field' => 'type',
                'operator' => TriggerCatalog::OP_EQUALS,
                'value' => 1,
            ],
            [
                'field' => 'priority',
                'operator' => TriggerCatalog::OP_GREATER_OR_EQUAL,
                'value' => 6,
            ],
          ];
      } else if ($conditionClass === FieldComparisonCondition::class) {
          $operator = $this->convertOperator((string) ($parameters['operator'] ?? '='));
          $field = (string) ($parameters['field'] ?? '');
         if ($operator === null || !in_array($field, TriggerCatalog::getKnownFieldNames(), true)) {
             return null;
         }
          $criteria = [[
            'field' => $field,
            'operator' => $operator,
            'value' => $parameters['value'] ?? null,
          ]];
      }

      if ($criteria === null) {
          return null;
      }

       return [
          'event' => TriggerCatalog::EVENT_ADD_OR_UPDATE,
          'criteria' => [
              'operator' => 'AND',
              'criteria' => $criteria,
          ],
          'reexecution_policy' => TriggerCatalog::POLICY_ONCE_PER_OBJECT,
       ];
   }

    /**
     * @param string $operator
     *
     * @return string|null
     *
     * @since 1.8.0
     */
   private function convertOperator(string $operator): ?string {
       $map = [
          '=' => TriggerCatalog::OP_EQUALS,
          '!=' => TriggerCatalog::OP_NOT_EQUALS,
          '>' => TriggerCatalog::OP_GREATER_THAN,
          '>=' => TriggerCatalog::OP_GREATER_OR_EQUAL,
          '<' => TriggerCatalog::OP_LESS_THAN,
          '<=' => TriggerCatalog::OP_LESS_OR_EQUAL,
       ];

       return $map[$operator] ?? null;
   }
}
