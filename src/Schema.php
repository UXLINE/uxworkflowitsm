<?php

/** Forward-only, idempotent plugin migrations. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

final class Schema
{
    /** DDL is confined to installation; never alter GLPI core tables. */
   public static function upgrade(): void {
       global $DB;
       $migration = new \Migration(PLUGIN_GLPIWORKFLOW_VERSION);
       $columns = [
           'workflows' => [
               'revision' => "INT UNSIGNED NOT NULL DEFAULT '0'",
               'queue_nonce' => 'VARCHAR(64) NULL',
               'definition' => 'LONGTEXT NULL',
               'published_definition' => 'LONGTEXT NULL',
               'publisher_users_id' => "INT UNSIGNED NOT NULL DEFAULT '0'",
               'publisher_profiles_id' => "INT UNSIGNED NOT NULL DEFAULT '0'",
               'next_run_at' => 'TIMESTAMP NULL',
               'schedule_upper_id' => "INT UNSIGNED NOT NULL DEFAULT '0'",
               'schedule_cursor' => "INT UNSIGNED NOT NULL DEFAULT '0'",
               'schedule_occurrence' => 'TIMESTAMP NULL',
           ],
           'executions' => [
               'snapshot' => 'LONGTEXT NULL',
               'entities_id' => "INT UNSIGNED NOT NULL DEFAULT '0'",
               'revision' => "INT UNSIGNED NOT NULL DEFAULT '0'",
               'next_check_at' => 'TIMESTAMP NULL',
               'finished_at' => 'TIMESTAMP NULL',
               'lock_token' => 'VARCHAR(64) NULL',
               'locked_at' => 'TIMESTAMP NULL',
               'source' => "VARCHAR(32) NOT NULL DEFAULT 'legacy'",
               'duration_ms' => "INT UNSIGNED NOT NULL DEFAULT '0'",
               'cursor' => "INT UNSIGNED NOT NULL DEFAULT '0'",
               'attempts' => "INT UNSIGNED NOT NULL DEFAULT '0'",
           ],
           'step_executions' => [
               'step_order' => "INT UNSIGNED NOT NULL DEFAULT '0'",
               'step_name' => "VARCHAR(255) NOT NULL DEFAULT ''",
               'action_class' => "VARCHAR(255) NOT NULL DEFAULT ''",
               'duration_ms' => "INT UNSIGNED NOT NULL DEFAULT '0'",
           ],
       ];
       foreach ($columns as $suffix => $fields) {
          foreach ($fields as $name => $type) {
              $migration->addField(Store::table($suffix), $name, $type);
          }
       }
       $migration->changeField(Store::table('executions'), 'status', 'status', "VARCHAR(16) NOT NULL DEFAULT 'pending'");
       $migration->addKey(Store::table('executions'), ['status', 'next_check_at', 'id'], 'queue_due');
       $migration->addKey(Store::table('executions'), ['entities_id', 'id'], 'entity_history');
       $migration->addKey(Store::table('workflows'), ['is_active', 'next_run_at'], 'schedule_due');
       $migration->executeMigration();

       $charset = \DBConnection::getDefaultCharset();
       $collation = \DBConnection::getDefaultCollation();
       // Schéma d'installation : les trois suffixes et leurs définitions de colonnes/index sont littéraux.
       // Store::table() contrôle le suffixe et ajoute le préfixe du plugin. Seuls le jeu de caractères
       // et la collation proviennent de GLPI. Les données de workflow sont migrées séparément ci-dessous.
       $tables = [
           'effects' => "
                `executions_id` INT UNSIGNED NOT NULL,
                `step_order` INT UNSIGNED NOT NULL,
                `entities_id` INT UNSIGNED NOT NULL,
                `itemtype` VARCHAR(100) NOT NULL,
                `items_id` INT UNSIGNED NOT NULL,
                `operation` VARCHAR(32) NOT NULL,
                `changes` LONGTEXT NULL,
                `users_id` INT UNSIGNED NOT NULL,
                `created_at` TIMESTAMP NOT NULL,
                KEY `execution` (`executions_id`,`step_order`),
                KEY `object` (`itemtype`,`items_id`,`id`),
                KEY `entity` (`entities_id`,`id`)",
           'occurrences' => "
                `dedup_key` CHAR(64) NOT NULL,
                `workflows_id` INT UNSIGNED NOT NULL,
                `executions_id` INT UNSIGNED NOT NULL DEFAULT '0',
                `created_at` TIMESTAMP NOT NULL,
                UNIQUE KEY `dedup_key` (`dedup_key`),
                KEY `workflow` (`workflows_id`)",
           'events' => "
                `workflows_id` INT UNSIGNED NOT NULL,
                `entities_id` INT UNSIGNED NOT NULL,
                `users_id` INT UNSIGNED NOT NULL,
                `event` VARCHAR(32) NOT NULL,
                `detail` TEXT NULL,
                `created_at` TIMESTAMP NOT NULL,
                KEY `workflow` (`workflows_id`,`id`),
                KEY `entity` (`entities_id`,`id`)",
       ];
       foreach ($tables as $suffix => $fields) {
           $table = Store::table($suffix);
          if (!$DB->tableExists($table)) {
              $DB->doQuery("CREATE TABLE `{$table}` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`), {$fields}
                ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC");
          }
       }
       self::migrateDefinitions();
   }

    /** Preserve old records, require review before any privileged automatic execution. */
   private static function migrateDefinitions(): void {
       global $DB;
      foreach ($DB->request(['FROM' => Workflow::getTable(), 'WHERE' => ['definition' => null]]) as $row) {
          $steps = WorkflowStep::getAllStepsForWorkflow((int) $row['id']);
         foreach ($steps as &$step) {
            $step['conditions'] = [];
            foreach ($DB->request([
                'FROM' => WorkflowCondition::getTable(), 'WHERE' => ['steps_id' => $step['id']],
                'ORDER' => 'condition_order ASC',
                ]) as $condition
            ) {
                $condition['parameters'] = Store::decode($condition['parameters']);
                $step['conditions'][] = $condition;
            }
         }
          unset($step);
          $definition = [
              'name' => $row['name'], 'comment' => $row['comment'] ?? '', 'itil_type' => $row['itil_type'],
              'entities_id' => (int) $row['entities_id'], 'is_recursive' => (int) $row['is_recursive'],
              'trigger_event' => $row['trigger_event'],
              'trigger_criteria' => Store::decode($row['trigger_criteria']),
              'reexecution_policy' => $row['reexecution_policy'],
              'trigger_condition_class' => $row['trigger_condition_class'] ?? '',
              'trigger_parameters' => Store::decode($row['trigger_parameters']),
              'steps' => $steps, 'schedule' => ['kind' => 'none', 'timezone' => 'Europe/Paris'],
          ];
          Store::update(Workflow::getTable(), [
              'definition' => Store::json($definition), 'is_active' => 0, 'revision' => 1,
          ], ['id' => $row['id']]);
          Store::insert(Store::table('events'), [
              'workflows_id' => $row['id'], 'entities_id' => $row['entities_id'], 'users_id' => 0,
              'event' => 'migration', 'detail' => 'Définition conservée. Vérification et publication requises.',
              'created_at' => Store::now(),
          ]);
      }
       Store::update(WorkflowExecution::getTable(), [
           'status' => 'paused',
           'error_message' => 'Exécution antérieure à 2.0 : contrôler les effets avant toute reprise manuelle.',
       ], ['snapshot' => null, 'status' => ['pending', 'running']]);
   }
}
