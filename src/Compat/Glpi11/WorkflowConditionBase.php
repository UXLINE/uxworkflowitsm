<?php

/** GLPI 11 inherited property signatures. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Compat\Glpi11;

use GlpiPlugin\Glpiworkflow\WorkflowStep;

abstract class WorkflowConditionBase extends \CommonDBChild
{
   public static $itemtype = WorkflowStep::class;
   public static $items_id = 'steps_id';
   public static $rightname = 'glpiworkflow::workflow';
}
