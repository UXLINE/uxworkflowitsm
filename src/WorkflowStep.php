<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/WorkflowStep.php
 * Étape d'un workflow - CommonDBChild
 * Source MO : MO-GLPI-PLUGIN-002 v2.0 §5.3.2
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

/**
 * Représente une étape (action) positionnée dans un workflow.
 *
 * @since 1.0.0
 */
class WorkflowStep extends \GlpiPlugin\Glpiworkflow\Compat\WorkflowStepBase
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
       return _n('Étape', 'Étapes', $nb);
   }

    /**
     * @return string
     *
     * @since 1.0.0
     */
   public static function getTable($classname = null) {
       return 'glpi_plugin_glpiworkflow_steps';
   }

    /**
     * Retourne les étapes d'un workflow triées par ordre.
     * DBmysqlIterator obligatoire. Source : MO §5.4.4.
     *
     * @param int $workflowId
     *
     * @return array<int, array<string, mixed>>
     *
     * @since 1.0.0
     */
   public static function getStepsForWorkflow(int $workflowId): array {
       global $DB;

       $iterator = $DB->request([
          'FROM'  => self::getTable(),
          'WHERE' => ['workflows_id' => $workflowId, 'is_active' => 1],
          'ORDER' => 'step_order ASC',
       ]);

       $steps = [];
      foreach ($iterator as $row) {
          $row['config'] = json_decode((string) ($row['config'] ?? '{}'), true) ?? [];
          $steps[]       = $row;
      }

       return $steps;
   }

    /**
     * Retourne TOUTES les étapes d'un workflow (actives ET inactives),
     * pour l'édition dans le designer.
     *
     * @param int $workflowId
     *
     * @return array<int, array<string, mixed>>
     *
     * @since 1.1.0
     */
   public static function getAllStepsForWorkflow(int $workflowId): array {
       global $DB;

       $iterator = $DB->request([
          'FROM'  => self::getTable(),
          'WHERE' => ['workflows_id' => $workflowId],
          'ORDER' => 'step_order ASC',
       ]);

       $steps = [];
      foreach ($iterator as $row) {
          $row['config'] = json_decode((string) ($row['config'] ?? '{}'), true) ?? [];
          $steps[]       = $row;
      }

       return $steps;
   }

    /**
     * Met à jour l'ordre d'une étape après drag & drop.
     *
     * @param int $stepId
     * @param int $newOrder
     *
     * @return void
     *
     * @since 1.0.0
     */
   public static function updateOrder(int $stepId, int $newOrder): void {
       global $DB;

       $DB->update(self::getTable(), ['step_order' => $newOrder], ['id' => $stepId]);
   }
}
