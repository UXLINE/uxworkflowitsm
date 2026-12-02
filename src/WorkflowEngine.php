<?php

/** Durable queue, one transaction per effect-producing step. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

use GlpiPlugin\Glpiworkflow\Registry\WorkflowActionRegistry;
use GlpiPlugin\Glpiworkflow\Trigger\TriggerContext;
use GlpiPlugin\Glpiworkflow\Trigger\TriggerEvaluator;

final class WorkflowEngine
{
   private static bool $executing = false;

    /** Hooks only enqueue. Workflow-generated changes never recursively trigger another workflow. */
   public static function triggerForContext(TriggerContext $context): void {
       global $DB;
      if (self::$executing || !in_array($context->getItemtype(), Access::TYPES, true)) {
          return;
      }
       $eventId = bin2hex(random_bytes(16));
      foreach ($DB->request(['FROM' => Workflow::getTable(), 'WHERE' => [
           'is_active' => 1, 'is_deleted' => 0, 'itil_type' => $context->getItemtype(),
           ]]) as $row
       ) {
          $definition = Store::decode($row['published_definition']);
          $event = $definition['trigger_event'] ?? 'manual';
         if (!in_array($event, [$context->getEvent(), 'item_add_or_update'], true)
              || !Access::covers($definition, (int) $context->getCurrentValue('entities_id'))
          ) {
             continue;
         }
          $evaluator = new TriggerEvaluator();
         if (!$evaluator->matches($definition['trigger_criteria'], $context)) {
             continue;
         }
         if ($definition['reexecution_policy'] === 'once_per_transition'
              && !$evaluator->hasMatchingTransition($definition['trigger_criteria'], $context)
          ) {
             continue;
         }
          // Publisher permissions are checked by the worker, not by the user's event request.
          self::enqueue($row, $context->getItemtype(), $context->getItemsId(), 'event', $eventId);
      }
   }

    /** Compatibility entry point for integrations; only supported types can reach hooks. */
   public static function triggerForItem(string $type, int $id, string $event): void {
      if (!in_array($type, Access::TYPES, true)) {
          return;
      }
       $item = new $type();
      if ($item->getFromDB($id)) {
          self::triggerForContext(TriggerContext::fromItem($item, $event));
      }
   }

   public function run(int $workflowId, string $type, int $id): int {
       $workflow = Access::workflow($workflowId, UPDATE, true)->fields;
       Access::target($workflow, $type, $id, UPDATE);
       return self::enqueue($workflow, $type, $id, 'manual', bin2hex(random_bytes(16)));
   }

    /** The workflow row serializes deduplication and publication. Dedup survives log retention. */
   public static function enqueue(array $workflow, string $type, int $id, string $source, string $eventId): int {
       return Store::transaction(function () use ($workflow, $type, $id, $source, $eventId): int {
           Store::update(Workflow::getTable(), ['queue_nonce' => bin2hex(random_bytes(16))], ['id' => $workflow['id']]);
           $workflow = Store::one(Workflow::getTable(), ['id' => $workflow['id']]);
         if (!$workflow || !$workflow['is_active'] || $workflow['is_deleted'] || !$workflow['published_definition']) {
            throw new \RuntimeException('Workflow inactif ou non publié.');
         }
           $definition = Store::decode($workflow['published_definition']);
         if ($type !== $definition['itil_type'] || !in_array($type, Access::TYPES, true)) {
             throw new \InvalidArgumentException('Type de cible incompatible.');
         }
           $target = new $type();
         if (!$target->getFromDB($id) || !Access::covers($definition, (int) $target->fields['entities_id'])) {
             throw new \RuntimeException('Cible hors périmètre.');
         }
           $once = $definition['reexecution_policy'] === 'once_per_object';
           $key = hash('sha256', Store::json([$workflow['id'], $type, $id, $once ? 'once' : $source . ':' . $eventId]));
           $existing = Store::one(Store::table('occurrences'), ['dedup_key' => $key]);
         if ($existing) {
             return (int) $existing['executions_id'];
         }
           $snapshot = $definition;
           $snapshot['publisher_users_id'] = (int) $workflow['publisher_users_id'];
           $snapshot['publisher_profiles_id'] = (int) $workflow['publisher_profiles_id'];
           $runId = Store::insert(WorkflowExecution::getTable(), [
               'workflows_id' => $workflow['id'], 'itemtype' => $type, 'items_id' => $id,
               'entities_id' => $target->fields['entities_id'], 'status' => 'pending',
               'snapshot' => Store::json($snapshot), 'revision' => $definition['publication_revision'] ?? $workflow['revision'],
               'cursor' => isset($snapshot['graph']) ? WorkflowGraph::start($snapshot['graph']) : 0,
               'source' => $source, 'triggered_at' => Store::now(), 'next_check_at' => Store::now(),
           ]);
           Store::insert(Store::table('occurrences'), ['dedup_key' => $key, 'workflows_id' => $workflow['id'],
               'executions_id' => $runId, 'created_at' => Store::now()]);
           return $runId;
       });
   }

    /** Claim atomically, then lock the row for the whole native write + result transaction. */
   public function advance(int $executionId): string {
       $token = bin2hex(random_bytes(16));
       $table = WorkflowExecution::getTable();
       $claimed = Store::update(
           $table,
           ['status' => 'running', 'lock_token' => $token, 'locked_at' => Store::now()],
           ['id' => $executionId, 'status' => ['pending', 'waiting'], 'next_check_at' => ['<=', Store::now()]]
       );
      if ($claimed !== 1) {
          return 'busy';
      }
       $start = microtime(true);
      try {
          return Store::transaction(function () use ($executionId, $token, $table, $start): string {
            if (Store::update(
                      $table,
                      ['locked_at' => Store::now(), 'lock_token' => $token . 'x'],
                      ['id' => $executionId, 'status' => 'running', 'lock_token' => $token]
                  ) !== 1
              ) {
               return 'busy';
            }
              $run = Store::one($table, ['id' => $executionId]);
              $workflow = Store::one(Workflow::getTable(), ['id' => $run['workflows_id']]);
            if (!$workflow || !$workflow['is_active'] || $workflow['is_deleted']) {
               return $this->finish($run, 'paused', $start);
            }
              $snapshot = Store::decode($run['snapshot']);
              return Access::asPublisher($snapshot, function () use ($run, $snapshot, $workflow, $start): string {
                  $target = Access::target($snapshot, $run['itemtype'], (int) $run['items_id'], UPDATE);
               if (!Access::covers($workflow, (int) $target->fields['entities_id'])) {
                  throw new \RuntimeException('Périmètre du workflow modifié depuis la mise en file.');
               }
                  $cursor = (int) $run['cursor'];
                  $graph = $snapshot['graph'] ?? null;
                  $order = $graph === null ? $cursor : (int) $run['current_step_order'];
               if ($order === 0 && !empty($snapshot['trigger_condition_class'])) {
                  $condition = [
                      'condition_class' => $snapshot['trigger_condition_class'],
                      'parameters' => $snapshot['trigger_parameters'],
                  ];
                  if (!ConditionRunner::evaluate($condition, $run, 0)) {
                      return $this->finish($run, 'done', $start, 'Condition initiale non satisfaite.');
                  }
               }

               if ($graph !== null) {
                   return $this->advanceGraph($run, $snapshot, $cursor, $order, $start);
               }
                  $steps = $snapshot['steps'];
               if ($cursor >= count($steps)) {
                   return $this->finish($run, 'done', $start);
               }
                  $step = $steps[$cursor];
                  $result = $this->performAction($step, $run, $order);
               if ($result === null) {
                   return $this->finish($run, 'waiting', $start);
               }
                  $this->logStep($run, $order, $step['name'], $step['action_class'], $result, $start);
                  Store::update(WorkflowExecution::getTable(), ['cursor' => $cursor + 1], ['id' => $run['id']]);
                  return $this->finish($run, $cursor + 1 >= count($steps) ? 'done' : 'pending', $start);
              });
          });
      } catch (\Throwable $error) {
          // Transaction has rolled back all native effects of this step. Do not silently replay a failure.
          $message = $error instanceof \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
              ? 'Habilitation ou accès à la cible révoqué. Vérifiez le compte de publication et le périmètre.'
              : Diagnostic::record($error);
          Store::update($table, ['status' => 'error', 'error_message' => $message, 'finished_at' => Store::now(),
              'lock_token' => null, 'locked_at' => null], ['id' => $executionId, 'lock_token' => $token]);
          return 'error';
      }
   }

    /** The cursor addresses the frozen graph. Order counts only visits on the chosen path. */
   private function advanceGraph(array $run, array $snapshot, int $cursor, int $order, float $start): string {
       $graph = $snapshot['graph'];
       $node = $graph['nodes'][$cursor] ?? null;
      if ($node === null || $order >= count($graph['nodes'])) {
          throw new \RuntimeException('Position invalide dans le schéma publié.');
      }

       $port = 'next';
       $actionClass = '';
       $result = ['status' => 'done', 'data' => []];
      switch ($node['type']) {
         case 'start':
              break;

         case 'condition':
             $checks = ConditionRunner::check($node, $run, $order);
             $result['data']['conditions'] = $checks;
             $port = ConditionRunner::matches($checks, $node['condition_operator']) ? 'yes' : 'no';
              break;

         case 'action':
             $step = $snapshot['steps'][$node['step_index']];
             $actionClass = $step['action_class'];
             $result = $this->performAction($step, $run, $order);
            if ($result === null) {
                return $this->finish($run, 'waiting', $start);
            }
              break;

         case 'end':
             $port = null;
              break;

         default:
              throw new \RuntimeException('Bloc inconnu dans le schéma publié.');
      }

       $destination = $port === null ? null : WorkflowGraph::destination($graph, $node['id'], $port);
       $next = $destination === null ? null : $graph['nodes'][$destination];
       $result['data'] += [
           'node_id' => $node['id'],
           'port' => $port,
           'next_node_id' => $next['id'] ?? null,
           'next_node_name' => $next === null ? null : $this->nodeName($next, $snapshot['steps']),
       ];
       $this->logStep($run, $order, $this->nodeName($node, $snapshot['steps']), $actionClass, $result, $start);
       Store::update(
           WorkflowExecution::getTable(),
           ['cursor' => $destination ?? $cursor, 'current_step_order' => $order + 1],
           ['id' => $run['id']]
       );
       return $this->finish($run, $next === null ? 'done' : 'pending', $start);
   }

   private function nodeName(array $node, array $steps): string {
       return match ($node['type']) {
           'start' => 'Déclencheur',
           'condition' => $node['name'] ?? 'Condition',
           'action' => $steps[$node['step_index']]['name'],
           'end' => 'Fin',
           default => throw new \LogicException('Type de bloc inconnu.'),
       };
   }

    /** Return null while a blocking action awaits its conditions. */
   private function performAction(array $step, array $run, int $order): ?array {
       $checks = ConditionRunner::check($step, $run, $order);
       $matches = ConditionRunner::matches($checks, $step['condition_operator']);
       $data = ['conditions' => $checks];
      if (empty($step['is_active'])) {
          return ['status' => 'skipped', 'data' => $data];
      }
      if (!$matches) {
         if ($step['step_mode'] !== 'blocking') {
             return ['status' => 'skipped', 'data' => $data];
         }
         if (strtotime($run['triggered_at']) < time() - 30 * 86400) {
             throw new \RuntimeException('Attente maximale de 30 jours atteinte.');
         }
          return null;
      }
       $action = (new WorkflowActionRegistry())->get($step['action_class']);
      if (!$action || (WorkflowCatalog::getActiveMap('action')[$step['action_class']] ?? true) === false) {
          throw new \RuntimeException('Action désactivée ou inconnue.');
      }
       DefinitionValidator::fields($step['config'], $action->getConfigFields());
       self::$executing = true;
      try {
          $result = ActionRunner::within(
              $run,
              $order,
              fn() => $action->execute($run['itemtype'], (int) $run['items_id'], $step['config'])
          );
      } finally {
          self::$executing = false;
      }
      if (empty($result['success'])) {
          throw new \RuntimeException('L’action n’a pas abouti.');
      }
       return ['status' => 'done', 'data' => $data + $result['data']];
   }

   private function logStep(
        array $run,
        int $order,
        string $name,
        string $actionClass,
        array $result,
        float $start
    ): void {
       Store::insert(WorkflowStepExecution::getTable(), [
           'executions_id' => $run['id'],
           'steps_id' => 0,
           'step_order' => $order,
           'step_name' => $name,
           'action_class' => $actionClass,
           'status' => $result['status'],
           'executed_at' => Store::now(),
           'duration_ms' => (int) ((microtime(true) - $start) * 1000),
           'result_data' => Store::json($result['data']),
       ]);
   }

   private function finish(array $run, string $status, float $start, string $message = ''): string {
       $terminal = in_array($status, ['done', 'error', 'cancelled'], true);
       Store::update(WorkflowExecution::getTable(), ['status' => $status, 'error_message' => $message,
           'lock_token' => null, 'locked_at' => null, 'last_checked_at' => Store::now(),
           'next_check_at' => date('Y-m-d H:i:s', time() + ($status === 'waiting' ? 60 : 0)),
           'finished_at' => $terminal ? Store::now() : null,
           'duration_ms' => (int) $run['duration_ms'] + (int) ((microtime(true) - $start) * 1000)], ['id' => $run['id']]);
       return $status;
   }

    /** Bounded, fair batches; stale claims are recoverable because effects and checkpoints commit together. */
   public function cronResumePending(int $maxItems = 50): int {
       global $DB;
       $table = WorkflowExecution::getTable();
       Store::update(
           $table,
           ['status' => 'pending', 'lock_token' => null, 'locked_at' => null],
           ['status' => 'running', 'locked_at' => ['<', date('Y-m-d H:i:s', time() - 600)]]
       );
       $started = microtime(true);
       $budget = max(1, min($maxItems, 100));
       $queue = [];
      foreach ($DB->request([
           'SELECT' => ['id'],
           'FROM' => $table,
           'WHERE' => [
               'status' => ['pending', 'waiting'],
               'next_check_at' => ['<=', Store::now()],
           ],
           'ORDER' => ['next_check_at ASC', 'id ASC'],
           'LIMIT' => $budget,
       ]) as $row) {
          $queue[] = (int) $row['id'];
      }

       // Give every due run one turn before advancing the next node of the same ticket.
       $processed = 0;
      for ($i = 0; $i < $budget && isset($queue[$i]) && microtime(true) - $started < 20; ++$i) {
          $status = $this->advance($queue[$i]);
         if ($status === 'pending') {
             $queue[] = $queue[$i];
         }
         if ($status !== 'busy') {
             ++$processed;
         }
      }
       return $processed;
   }
}
