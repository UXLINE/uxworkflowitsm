<?php

/** GLPI 12 inherited property signatures. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Compat\Glpi12;

use GlpiPlugin\Glpiworkflow\WorkflowStep;

abstract class WorkflowConditionBase extends \CommonDBChild
{
   public static string $itemtype = WorkflowStep::class;
   public static string $items_id = 'steps_id';
   public static string $rightname = 'glpiworkflow::workflow';
}
