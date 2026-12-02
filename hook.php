<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - hook.php
 * Install / Update / Uninstall / Droits
 * Source MO : MO-GLPI-PLUGIN-002 v2.0 §5.4.2, §5.4.3, §5.5.2, §5.10, §5.11
 * Correctifs v1.0.2 : droits profils, robustesse update()
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

use GlpiPlugin\Glpiworkflow\Registry\WorkflowActionRegistry;
use GlpiPlugin\Glpiworkflow\Registry\WorkflowConditionRegistry;
use GlpiPlugin\Glpiworkflow\Workflow;
use GlpiPlugin\Glpiworkflow\WorkflowCatalog;
use GlpiPlugin\Glpiworkflow\WorkflowCondition;
use GlpiPlugin\Glpiworkflow\WorkflowExecution;
use GlpiPlugin\Glpiworkflow\WorkflowSchedule;
use GlpiPlugin\Glpiworkflow\WorkflowStep;
use GlpiPlugin\Glpiworkflow\WorkflowStepExecution;

/**
 * Installation du plugin : création des tables, CronTask, droits.
 * Source : MO §5.4.2, §5.10, §5.11.
 *
 * @return bool
 *
 * @since 1.0.0
 */
function plugin_glpiworkflow_install(): bool {
    global $DB;

    // Installation et mise à jour : ces sept CREATE TABLE décrivent les tables propres au plugin.
    // Les six getTable() renvoient des noms littéraux, tout comme le nom de la table du catalogue.
    // GLPI fournit le jeu de caractères et la collation. Les colonnes et les index sont définis ici.
    // Migration::addField() et addKey() s'appliquent ensuite aux tables déjà créées.
    $charset   = \DBConnection::getDefaultCharset();
    $collation = \DBConnection::getDefaultCollation();
    $migration = new \Migration(PLUGIN_GLPIWORKFLOW_VERSION);

    // ── Table : workflows ──────────────────────────────────────────────
    $tableWorkflows = Workflow::getTable();
   if (!$DB->tableExists($tableWorkflows)) {
       $DB->doQuery("CREATE TABLE `{$tableWorkflows}` (
            `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
            `name`          VARCHAR(255)    NOT NULL DEFAULT '',
            `comment`       TEXT,
            `itil_type`     VARCHAR(50)     NOT NULL DEFAULT 'Ticket',
            `is_active`     TINYINT(1)      NOT NULL DEFAULT '0',
            `is_deleted`    TINYINT(1)      NOT NULL DEFAULT '0',
            `date_creation` TIMESTAMP       NULL DEFAULT NULL,
            `date_mod`      TIMESTAMP       NULL DEFAULT NULL,
            `users_id`      INT UNSIGNED    NOT NULL DEFAULT '0',
            `entities_id`   INT UNSIGNED    NOT NULL DEFAULT '0',
            `is_recursive`  TINYINT(1)      NOT NULL DEFAULT '0',
            PRIMARY KEY (`id`),
            KEY `name` (`name`),
            KEY `is_active` (`is_active`),
            KEY `itil_type` (`itil_type`),
            KEY `entities_id` (`entities_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC");
   }

    // ── Table : steps ──────────────────────────────────────────────────
    $tableSteps = WorkflowStep::getTable();
   if (!$DB->tableExists($tableSteps)) {
       $DB->doQuery("CREATE TABLE `{$tableSteps}` (
            `id`                 INT UNSIGNED     NOT NULL AUTO_INCREMENT,
            `workflows_id`       INT UNSIGNED     NOT NULL DEFAULT '0',
            `action_class`       VARCHAR(255)     NOT NULL DEFAULT '',
            `step_order`         SMALLINT         NOT NULL DEFAULT '0',
            `config`             JSON,
            `condition_operator` ENUM('AND','OR') NOT NULL DEFAULT 'AND',
            `step_mode`          ENUM('blocking','conditional') NOT NULL DEFAULT 'conditional',
            `is_active`          TINYINT(1)       NOT NULL DEFAULT '1',
            `name`               VARCHAR(255)     NOT NULL DEFAULT '',
            PRIMARY KEY (`id`),
            KEY `workflows_id` (`workflows_id`),
            KEY `step_order` (`step_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC");
   }

    // ── Table : conditions ─────────────────────────────────────────────
    $tableConditions = WorkflowCondition::getTable();
   if (!$DB->tableExists($tableConditions)) {
       $DB->doQuery("CREATE TABLE `{$tableConditions}` (
            `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `steps_id`         INT UNSIGNED NOT NULL DEFAULT '0',
            `condition_class`  VARCHAR(255) NOT NULL DEFAULT '',
            `parameters`       JSON,
            `condition_order`  SMALLINT     NOT NULL DEFAULT '0',
            PRIMARY KEY (`id`),
            KEY `steps_id` (`steps_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC");
   }

    // ── Table : schedules ──────────────────────────────────────────────
    $tableSchedules = WorkflowSchedule::getTable();
   if (!$DB->tableExists($tableSchedules)) {
       $DB->doQuery("CREATE TABLE `{$tableSchedules}` (
            `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `workflows_id` INT UNSIGNED NOT NULL DEFAULT '0',
            `calendars_id` INT UNSIGNED NOT NULL DEFAULT '0',
            `start_date`   DATE         NULL DEFAULT NULL,
            `end_date`     DATE         NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `workflows_id` (`workflows_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC");
   }

    // ── Table : executions ─────────────────────────────────────────────
    $tableExecutions = WorkflowExecution::getTable();
   if (!$DB->tableExists($tableExecutions)) {
       $DB->doQuery("CREATE TABLE `{$tableExecutions}` (
            `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `workflows_id`  INT UNSIGNED NOT NULL DEFAULT '0',
            `itemtype`      VARCHAR(100) NOT NULL DEFAULT '',
            `items_id`      INT UNSIGNED NOT NULL DEFAULT '0',
            `status`        ENUM('pending','running','done','error') NOT NULL DEFAULT 'pending',
            `current_step_order` SMALLINT NOT NULL DEFAULT '0',
            `last_checked_at`    TIMESTAMP NULL DEFAULT NULL,
            `triggered_at`  TIMESTAMP    NULL DEFAULT NULL,
            `error_message` TEXT,
            PRIMARY KEY (`id`),
            KEY `workflows_id` (`workflows_id`),
            KEY `itemtype_items` (`itemtype`,`items_id`),
            KEY `status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC");
   }

    // ── Table : step_executions ────────────────────────────────────────
    $tableStepExec = WorkflowStepExecution::getTable();
   if (!$DB->tableExists($tableStepExec)) {
       $DB->doQuery("CREATE TABLE `{$tableStepExec}` (
            `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `executions_id`  INT UNSIGNED NOT NULL DEFAULT '0',
            `steps_id`       INT UNSIGNED NOT NULL DEFAULT '0',
            `status`         ENUM('skipped','done','error') NOT NULL DEFAULT 'done',
            `executed_at`    TIMESTAMP    NULL DEFAULT NULL,
            `result_data`    JSON,
            PRIMARY KEY (`id`),
            KEY `executions_id` (`executions_id`),
            KEY `steps_id` (`steps_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC");
   }

    // ── Table : catalog (actions/conditions activables) ────────────────
    $tableCatalog = 'glpi_plugin_glpiworkflow_catalog';
   if (!$DB->tableExists($tableCatalog)) {
       $DB->doQuery("CREATE TABLE `{$tableCatalog}` (
            `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `entry_type`  ENUM('action','condition') NOT NULL,
            `entry_class` VARCHAR(255) NOT NULL,
            `is_active`   TINYINT NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`),
            UNIQUE KEY `entry` (`entry_type`,`entry_class`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC");
   }

    // ── Colonnes de filtrage de déclenchement (v1.7.0) ─────────────────
    // Ajoutées via Migration afin de ne pas introduire de requête SQL brute
    // supplémentaire pour cette fonctionnalité.
   if (!$DB->fieldExists($tableWorkflows, 'trigger_condition_class')) {
       $migration->addField($tableWorkflows, 'trigger_condition_class', 'VARCHAR(255) NULL DEFAULT NULL');
   }
   if (!$DB->fieldExists($tableWorkflows, 'trigger_parameters')) {
       $migration->addField($tableWorkflows, 'trigger_parameters', 'TEXT NULL DEFAULT NULL');
   }
   if (!$DB->fieldExists($tableWorkflows, 'trigger_event')) {
       $migration->addField(
           $tableWorkflows,
           'trigger_event',
           "VARCHAR(32) NOT NULL DEFAULT 'item_add_or_update'"
       );
   }
   if (!$DB->fieldExists($tableWorkflows, 'trigger_criteria')) {
       $migration->addField($tableWorkflows, 'trigger_criteria', 'TEXT NULL DEFAULT NULL');
   }
   if (!$DB->fieldExists($tableWorkflows, 'reexecution_policy')) {
       $migration->addField(
           $tableWorkflows,
           'reexecution_policy',
           "VARCHAR(32) NOT NULL DEFAULT 'once_per_object'"
       );
   }
   if (!$DB->fieldExists($tableExecutions, 'is_obsolete')) {
       $migration->addField(
           $tableExecutions,
           'is_obsolete',
           "TINYINT(1) NOT NULL DEFAULT '0'"
       );
       $migration->addKey($tableExecutions, 'is_obsolete');
   }

    // ── Migration (doit précéder les INSERT directs) ───────────────────
    $migration->executeMigration();

    \GlpiPlugin\Glpiworkflow\Schema::upgrade();

    // ── Peuplement initial du catalogue (toutes entrées actives) ───────
    glpiworkflow_seed_catalog();

    // ── CronTask (MO §5.10) ────────────────────────────────────────────
    \CronTask::register(
        Workflow::class,
        'executeScheduledWorkflows',
        60,
        [
            'comment' => 'Execute scheduled GLPI workflows',
            'mode'    => \CronTask::MODE_EXTERNAL,
        ]
    );

    // Reprise des workflows persistants en attente (toutes les 5 minutes)
    \CronTask::register(
        Workflow::class,
        'resumePendingWorkflows',
        60,
        [
            'comment' => 'Reprend les workflows en attente et re-evalue leurs conditions',
            'mode'    => \CronTask::MODE_EXTERNAL,
        ]
    );

    // ── Droits : attribution ALLSTANDARDRIGHT aux profils centraux ──────
    // Idempotent (vérifie l'existant) - remplace ProfileRight::addProfileRights()
    // qui n'est PAS idempotent et plante en "Duplicate entry" sur réinstallation.
    // A new right is granted only to the installing administrator's profile.
    $profile = (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0);
   if ($profile > 0 && \Session::haveRight(\Config::$rightname, UPDATE)) {
       $where = ['profiles_id' => $profile, 'name' => Workflow::$rightname];
      if (!\GlpiPlugin\Glpiworkflow\Store::one('glpi_profilerights', $where)) {
          $DB->insert('glpi_profilerights', $where + ['rights' => ALLSTANDARDRIGHT]);
      }
   }
    $defaults = ['execution_log_days' => 90, 'max_steps_per_wf' => 50, 'worker_batch' => 50];
    $existing = \Config::getConfigurationValues('plugin:glpiworkflow');
    \Config::setConfigurationValues('plugin:glpiworkflow', array_diff_key($defaults, $existing));

    return true;
}

/** Explicit update entry point delegates to the same idempotent installation migration. */
function plugin_glpiworkflow_update(): bool {
    return plugin_glpiworkflow_install();
}

/** User-requested uninstall removes only this plugin's data and native registrations. */
function plugin_glpiworkflow_uninstall(): bool {
    global $DB;
    \CronTask::unregister('glpiworkflow');
    $migration = new \Migration(PLUGIN_GLPIWORKFLOW_VERSION);
   foreach (['effects', 'occurrences', 'events', 'step_executions', 'executions', 'schedules',
        'conditions', 'steps', 'catalog', 'workflows'] as $suffix
    ) {
       $migration->dropTable(\GlpiPlugin\Glpiworkflow\Store::table($suffix));
   }
    $migration->executeMigration();
    \ProfileRight::deleteProfileRights([Workflow::$rightname]);
    $DB->delete('glpi_configs', ['context' => 'plugin:glpiworkflow']);
    return true;
}

/** Register only missing catalog entries, preserving administrator choices. */
function glpiworkflow_seed_catalog(): void {
   foreach (WorkflowActionRegistry::allClasses() as $class) {
       WorkflowCatalog::ensureEntry('action', $class);
   }
   foreach (WorkflowConditionRegistry::allClasses() as $class) {
       WorkflowCatalog::ensureEntry('condition', $class);
   }
}
