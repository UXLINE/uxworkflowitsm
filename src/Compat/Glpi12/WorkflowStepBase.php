<?php

/** GLPI 12 inherited property signatures. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Compat\Glpi12;

use GlpiPlugin\Glpiworkflow\Workflow;

abstract class WorkflowStepBase extends \CommonDBChild
{
   public static string $itemtype = Workflow::class;
   public static string $items_id = 'workflows_id';
   public static string $rightname = 'glpiworkflow::workflow';
   public bool $dohistory = true;
}
