<?php

/** Recurrences scan bounded object batches with a durable cursor. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

use GlpiPlugin\Glpiworkflow\Trigger\TriggerContext;
use GlpiPlugin\Glpiworkflow\Trigger\TriggerEvaluator;

final class Scheduler
{
   public static function tick(): int {
       global $DB;
       $count = 0;
       $started = microtime(true);
      foreach ($DB->request(['FROM' => Workflow::getTable(), 'WHERE' => ['is_active' => 1, 'is_deleted' => 0,
           'next_run_at' => ['<=', Store::now()]], 'ORDER' => ['next_run_at ASC', 'id ASC'], 'LIMIT' => 10]) as $candidate
       ) {
         if (microtime(true) - $started > 15) {
             break;
         }
         try {
             $count += Store::transaction(static function () use ($candidate): int {
                 global $DB;
                 Store::update(Workflow::getTable(), ['queue_nonce' => bin2hex(random_bytes(16))], ['id' => $candidate['id']]);
                 $workflow = Store::one(Workflow::getTable(), ['id' => $candidate['id']]);
               if (!$workflow['is_active'] || $workflow['next_run_at'] > Store::now()) {
                  return 0;
               }
                 $definition = Store::decode($workflow['published_definition']);
                 $identity = array_replace($definition, [
                     'publisher_users_id' => $workflow['publisher_users_id'],
                     'publisher_profiles_id' => $workflow['publisher_profiles_id'],
                 ]);
                 return Access::asPublisher($identity, static function () use ($workflow, $definition): int {
                     global $DB;
                     $type = $definition['itil_type'];
                  if (!in_array($type, Access::TYPES, true)) {
                     throw new \RuntimeException('Type planifié invalide.');
                  }
                     $table = $type::getTable();
                     $occurrence = $workflow['schedule_occurrence'] ?: $workflow['next_run_at'];
                     $upper = (int) $workflow['schedule_upper_id'];
                  if (!$workflow['schedule_occurrence']) {
                     foreach ($DB->request(['FROM' => $table, 'SELECT' => ['id'], 'ORDER' => 'id DESC', 'LIMIT' => 1]) as $last) {
                        $upper = (int) $last['id'];
                     }
                  }
                     $where = ['is_deleted' => 0, 'id' => ['>', (int) $workflow['schedule_cursor']],
                         'AND' => [['id' => ['<=', $upper]]],
                         'entities_id' => !empty($definition['is_recursive'])
                             ? array_values(getSonsOf('glpi_entities', (int) $definition['entities_id']))
                             : (int) $definition['entities_id']];
                     $rows = array_values(iterator_to_array($DB->request(['FROM' => $table, 'WHERE' => $where,
                         'ORDER' => 'id ASC', 'LIMIT' => 100])));
                     $created = 0;
                     $cursor = (int) $workflow['schedule_cursor'];
                  foreach ($rows as $row) {
                     $cursor = (int) $row['id'];
                     $item = new $type();
                     if (!$item->can($cursor, UPDATE)) {
                            continue;
                     }
                        $context = new TriggerContext($type, $cursor, 'scheduled', $row);
                     if (!(new TriggerEvaluator())->matches($definition['trigger_criteria'], $context)) {
                          continue;
                     }
                        WorkflowEngine::enqueue($workflow, $type, $cursor, 'scheduled', Store::utc($occurrence));
                        $created++;
                  }
                     $complete = count($rows) < 100 || $cursor >= $upper;
                     Store::update(Workflow::getTable(), [
                         'schedule_cursor' => $complete ? 0 : $cursor,
                         'schedule_upper_id' => $complete ? 0 : $upper,
                         'schedule_occurrence' => $complete ? null : $occurrence,
                         'next_run_at' => $complete ? Store::fromUtc(Recurrence::next(
                             $definition['schedule'],
                             new \DateTimeImmutable('now', new \DateTimeZone('UTC'))
                         )) : Store::now(),
                     ], ['id' => $workflow['id']]);
                  if ($complete) {
                     WorkflowService::event(
                       (int) $workflow['id'],
                       (int) $definition['entities_id'],
                       'scheduled',
                       'Occurrence UTC : ' . $occurrence
                     );
                  }
                     return $created;
                 });
             });
         } catch (\Throwable $error) {
             // Stop a faulty recurrence rather than retry it every minute indefinitely.
             Store::update(Workflow::getTable(), ['is_active' => 0], ['id' => $candidate['id']]);
             WorkflowService::event(
                 (int) $candidate['id'],
                 (int) $candidate['entities_id'],
                 'schedule_error',
                 Diagnostic::record($error)
             );
         }
      }
       return $count;
   }
}
