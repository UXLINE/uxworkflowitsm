<?php

/** Filtered execution and object history with bounded pages. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

final class History
{
   public static function execution(int $id): array {
       $run = Store::one(WorkflowExecution::getTable(), ['id' => $id]);
      if (!$run) {
          throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
      }
       $workflow = Access::workflow((int) $run['workflows_id'])->fields;
       Access::target($workflow, $run['itemtype'], (int) $run['items_id']);
       return $run;
   }

   public static function page(int $workflowId, int $before = 0): array {
       global $DB;
       $workflow = Access::workflow($workflowId);
       $where = ['workflows_id' => $workflowId, 'entities_id' => \Session::getActiveEntities()];
      if ($before > 0) {
          $where['id'] = ['<', $before];
      }
       $rows = [];
       $cursor = 0;
      foreach ($DB->request(['FROM' => WorkflowExecution::getTable(), 'WHERE' => $where,
           'ORDER' => 'id DESC', 'LIMIT' => 51]) as $run
       ) {
          $cursor = (int) $run['id'];
         if (!Access::canReadExecution($workflow->fields, $run)) {
             continue;
         }
          unset($run['snapshot'], $run['lock_token']);
          $rows[] = $run;
      }
       return ['rows' => $rows, 'next_cursor' => $cursor];
   }

   public static function detail(int $id): array {
       global $DB;
       $run = self::execution($id);
       unset($run['snapshot'], $run['lock_token']);
       $steps = array_values(iterator_to_array($DB->request(['FROM' => WorkflowStepExecution::getTable(),
           'WHERE' => ['executions_id' => $id], 'ORDER' => ['step_order ASC', 'id ASC'], 'LIMIT' => 100])));
      foreach ($steps as $index => $step) {
          $data = Store::decode($step['result_data']);
          $steps[$index] += array_intersect_key($data, array_flip(['node_id', 'port', 'next_node_id', 'next_node_name']));
          unset($steps[$index]['result_data']);
      }
       $effects = [];
      foreach ($DB->request(['FROM' => Store::table('effects'), 'WHERE' => ['executions_id' => $id],
           'ORDER' => 'id ASC', 'LIMIT' => 1000]) as $effect
       ) {
          $url = self::objectUrl($effect['itemtype'], (int) $effect['items_id']);
         if ($url === null) {
             continue;
         }
          $effect['url'] = $url;
          $effect['changes'] = Store::decode($effect['changes']);
          $effects[] = $effect;
      }
       return ['run' => $run, 'steps' => $steps, 'effects' => $effects];
   }

   public static function objectUrl(string $type, int $id): ?string {
       $types = array_merge(
           Access::TYPES,
           Access::ASSETS,
           ['ITILFollowup', 'ITILSolution', 'TicketTask', 'ProblemTask', 'ChangeTask', 'QueuedNotification']
       );
      if (!in_array($type, $types, true)) {
          return null;
      }
       $item = new $type();
      if (!$item->getFromDB($id) || !$item->can($id, READ)) {
          return null;
      }
      if ($item instanceof \CommonITILTask) {
          $type = str_replace('Task', '', $type);
          $id = (int) $item->fields[strtolower($type) . 's_id'];
          return in_array($type, Access::TYPES, true) ? self::objectUrl($type, $id) : null;
      }
      if (in_array($type, ['ITILFollowup', 'ITILSolution'], true)) {
          $type = (string) $item->fields['itemtype'];
          $id = (int) $item->fields['items_id'];
          return in_array($type, Access::TYPES, true) ? self::objectUrl($type, $id) : null;
      }
       return $type::getFormURL() . '?id=' . $id;
   }

   public static function control(int $id, string $operation): void {
       $run = self::execution($id);
       $workflow = Access::workflow((int) $run['workflows_id'], UPDATE, true);
       Access::target($workflow->fields, $run['itemtype'], (int) $run['items_id'], UPDATE);
       $status = match ($operation) {
           'resume' => 'pending', 'cancel' => 'cancelled',
           default => throw new \InvalidArgumentException('Commande inconnue.'),
       };
      if ($status === 'pending' && !$run['snapshot']) {
         throw new \InvalidArgumentException('Une exécution historique sans définition figée ne peut pas être rejouée.');
      }
         $allowed = $status === 'pending' ? ['paused', 'error'] : ['pending', 'waiting', 'paused', 'error'];
      if (Store::update(
               WorkflowExecution::getTable(),
               ['status' => $status, 'next_check_at' => Store::now(),
               'finished_at' => $status === 'cancelled' ? Store::now() : null, 'error_message' => ''],
               ['id' => $id, 'status' => $allowed]
           ) !== 1
         ) {
         throw new \Symfony\Component\HttpKernel\Exception\ConflictHttpException('État incompatible ou traitement en cours.');
      }
         WorkflowService::event((int) $run['workflows_id'], (int) $run['entities_id'], $operation, 'Exécution #' . $id);
   }

    /** Keep unfinished runs and the separate deduplication ledger. Purge small batches only. */
   public static function retain(): int {
       global $DB;
       $config = \Config::getConfigurationValues('plugin:glpiworkflow');
       $days = max(7, min(3650, (int) ($config['execution_log_days'] ?? 90)));
       $count = 0;
      foreach ($DB->request(['FROM' => WorkflowExecution::getTable(), 'WHERE' => [
           'status' => ['done', 'cancelled'], 'finished_at' => ['<', date('Y-m-d H:i:s', time() - $days * 86400)],
           ], 'ORDER' => 'id ASC', 'LIMIT' => 100]) as $run
       ) {
          Store::transaction(static function () use ($run): void {
              global $DB;
              $DB->delete(Store::table('effects'), ['executions_id' => $run['id']]);
              $DB->delete(WorkflowStepExecution::getTable(), ['executions_id' => $run['id']]);
              $DB->delete(WorkflowExecution::getTable(), ['id' => $run['id']]);
          });
          $count++;
      }
       return $count;
   }
}
