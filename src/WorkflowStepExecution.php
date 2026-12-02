<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/WorkflowStepExecution.php
 * Journal d'exécution par étape
 * Source MO : MO-GLPI-PLUGIN-002 §4.6
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

/**
 * Résultat d'exécution d'une étape dans un contexte d'exécution donné.
 *
 * @since 1.0.0
 */
class WorkflowStepExecution extends \GlpiPlugin\Glpiworkflow\Compat\WorkflowStepExecutionBase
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
       return _n('Exécution d\'étape', 'Exécutions d\'étapes', $nb);
   }

    /**
     * @return string
     *
     * @since 1.0.0
     */
   public static function getTable($classname = null) {
       return 'glpi_plugin_glpiworkflow_step_executions';
   }
}
