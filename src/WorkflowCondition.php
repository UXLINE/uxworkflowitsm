<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/WorkflowCondition.php
 * Condition d'activation d'une étape
 * Source MO : MO-GLPI-PLUGIN-002 §5.3.2, §4.3
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

/**
 * Condition rattachée à une étape de workflow.
 *
 * @since 1.0.0
 */
class WorkflowCondition extends \GlpiPlugin\Glpiworkflow\Compat\WorkflowConditionBase
{
    use ManagedRecord;



    /**
     * @param int $nb
     *
     * @return string
     *
     * @since 1.0.0
     */
   public static function getTypeName($nb = 0) {
       return _n('Condition', 'Conditions', $nb);
   }

    /**
     * @return string
     *
     * @since 1.0.0
     */
   public static function getTable($classname = null) {
       return 'glpi_plugin_glpiworkflow_conditions';
   }

    /**
     * Retourne les conditions d'une étape triées par ordre d'évaluation.
     * DBmysqlIterator obligatoire. Source : MO §5.4.4.
     *
     * @param int $stepId
     *
     * @return array<int, array<string, mixed>>
     *
     * @since 1.0.0
     */
   public static function getConditionsForStep(int $stepId): array {
       global $DB;

       $iterator = $DB->request([
          'FROM'  => self::getTable(),
          'WHERE' => ['steps_id' => $stepId],
          'ORDER' => 'condition_order ASC',
       ]);

       $conditions = [];
      foreach ($iterator as $row) {
          $row['parameters'] = json_decode((string) ($row['parameters'] ?? '{}'), true) ?? [];
          $conditions[]      = $row;
      }

       return $conditions;
   }
}
