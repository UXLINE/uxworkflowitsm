<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/WorkflowExecution.php
 * Journal d'exécution d'un workflow
 * Source MO : MO-GLPI-PLUGIN-002 §4.5
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

/**
 * Enregistrement d'une exécution de workflow sur un objet GLPI.
 *
 * @since 1.0.0
 */
class WorkflowExecution extends \GlpiPlugin\Glpiworkflow\Compat\WorkflowExecutionBase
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
       return _n('Exécution', 'Exécutions', $nb);
   }

    /**
     * @return string
     *
     * @since 1.0.0
     */
   public static function getTable($classname = null) {
       return 'glpi_plugin_glpiworkflow_executions';
   }
}
