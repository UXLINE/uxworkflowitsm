<?php

/** GLPI 11 inherited property signatures. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Compat\Glpi11;

use GlpiPlugin\Glpiworkflow\Workflow;

abstract class WorkflowStepBase extends \CommonDBChild
{
   public static $itemtype = Workflow::class;
   public static $items_id = 'workflows_id';
   public static $rightname = 'glpiworkflow::workflow';
    public $dohistory = true;
}
