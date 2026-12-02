<?php

/** GLPI 11 inherited property signatures. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Compat\Glpi11;

use GlpiPlugin\Glpiworkflow\WorkflowExecution;

abstract class WorkflowStepExecutionBase extends \CommonDBChild
{
   public static $itemtype = WorkflowExecution::class;
   public static $items_id = 'executions_id';
   public static $rightname = 'glpiworkflow::workflow';
    public $dohistory = false;
}
