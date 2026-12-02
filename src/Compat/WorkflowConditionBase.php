<?php

/** Select the native property signatures without altering core classes. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Compat;

class_alias(
    version_compare(GLPI_VERSION, '12.0.0', '>=')
        ? Glpi12\WorkflowConditionBase::class
        : Glpi11\WorkflowConditionBase::class,
    __NAMESPACE__ . '\\WorkflowConditionBase'
);
