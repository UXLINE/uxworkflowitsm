<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/WorkflowSchedule.php
 * Plages d'activation + liaison calendrier GLPI
 * Source MO : MO-GLPI-PLUGIN-002 §4.4
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

/**
 * Plage calendaire d'activation d'un workflow.
 *
 * @since 1.0.0
 */
class WorkflowSchedule extends \GlpiPlugin\Glpiworkflow\Compat\WorkflowScheduleBase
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
       return _n('Plage d\'activation', 'Plages d\'activation', $nb);
   }

    /**
     * @return string
     *
     * @since 1.0.0
     */
   public static function getTable($classname = null) {
       return 'glpi_plugin_glpiworkflow_schedules';
   }

    /**
     * Vérifie si un workflow est actif selon ses plages et calendrier GLPI.
     * DBmysqlIterator obligatoire. Source : MO §5.4.4.
     *
     * @param int $workflowId
     *
     * @return bool
     *
     * @since 1.0.0
     */
   public function isActiveForWorkflow(int $workflowId): bool {
       global $DB;

       $iterator = $DB->request([
          'FROM'  => self::getTable(),
          'WHERE' => ['workflows_id' => $workflowId],
          'LIMIT' => 1,
       ]);

       // Aucune plage définie = toujours actif
      if ($iterator->count() === 0) {
          return true;
      }

       $today = new \DateTime();
       $todayStr = $today->format('Y-m-d');

      foreach ($iterator as $row) {
          $startOk = ($row['start_date'] === null || $row['start_date'] <= $todayStr);
          $endOk   = ($row['end_date']   === null || $row['end_date']   >= $todayStr);

         if ($startOk && $endOk) {
             // Vérification calendrier GLPI si défini
            if ((int) $row['calendars_id'] > 0) {
               $calendar = new \Calendar();
               if ($calendar->getFromDB((int) $row['calendars_id'])) {
                    return (bool) $calendar->isAWorkingHour((int) $today->getTimestamp());
               }
            }
             return true;
         }
      }

       return false;
   }
}
