<?php

/** GLPI 11 inherited property signatures. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Compat\Glpi11;

abstract class WorkflowExecutionBase extends \CommonDBTM
{
   public static $rightname = 'glpiworkflow::workflow';
    public $dohistory = false;
}
