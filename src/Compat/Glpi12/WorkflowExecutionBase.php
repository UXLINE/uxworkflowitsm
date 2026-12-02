<?php

/** GLPI 12 inherited property signatures. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Compat\Glpi12;

abstract class WorkflowExecutionBase extends \CommonDBTM
{
   public static string $rightname = 'glpiworkflow::workflow';
   public bool $dohistory = false;
}
