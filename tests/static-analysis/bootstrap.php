<?php

declare(strict_types=1);

// Bind the same GLPI-specific property signatures used by the running plugin.
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
foreach (glob(dirname(__DIR__, 2) . '/src/Compat/*Base.php') as $base) {
    require_once $base;
}
