<?php

/** GLPI 12 inherited property signatures. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Compat\Glpi12;

use GlpiPlugin\Glpiworkflow\WorkflowExecution;

abstract class WorkflowStepExecutionBase extends \CommonDBChild
{
   public static string $itemtype = WorkflowExecution::class;
   public static string $items_id = 'executions_id';
   public static string $rightname = 'glpiworkflow::workflow';
   public bool $dohistory = false;
}
