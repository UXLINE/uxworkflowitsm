<?php

/** Conditions read only objects visible to the execution identity. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

use GlpiPlugin\Glpiworkflow\Registry\WorkflowConditionRegistry;

final class ConditionRunner
{
   public static function supports(string $class, string $type): bool {
      if ($type === 'Ticket') {
          return true;
      }
       return in_array(self::name($class), ['FieldComparisonCondition', 'CategoryCreatedCondition',
           'TimeWindowCondition', 'BusinessHoursCondition', 'PriorityAtLeastCondition', 'FollowupCountCondition',
           'AttachmentAddedCondition', 'AllPreviousStepsDoneCondition', 'PreviousStepResolvedCondition',
           'PreviousWorkflowTaskDoneCondition', 'TaskStatusCondition', 'KbArticleLinkedCondition',
           'KbCategoryCondition', 'KbPublishedCondition', 'KbRecentlyRevisedCondition'], true);
   }

   public static function check(array $step, array $run, int $order): array {
       $results = [];
      foreach ($step['conditions'] as $condition) {
          $results[] = ['condition' => self::name($condition['condition_class']),
              'matched' => self::evaluate($condition, $run, $order)];
      }
       return $results;
   }

    /** Combine the per-condition outcomes identically in preview and execution. */
   public static function matches(array $checks, string $operator): bool {
       $matched = array_column($checks, 'matched');
       return $operator === 'OR'
           ? ($checks === [] || in_array(true, $matched, true))
           : !in_array(false, $matched, true);
   }

   public static function evaluate(array $condition, array $run, int $order): bool {
       $class = $condition['condition_class'];
       $strategy = (new WorkflowConditionRegistry())->get($class);
      if (!$strategy || !self::supports($class, $run['itemtype'])
           || (WorkflowCatalog::getActiveMap('condition')[$class] ?? true) === false
       ) {
          throw new \RuntimeException('Condition inconnue, incompatible ou désactivée.');
      }
       $parameters = $condition['parameters'] ?? [];
       DefinitionValidator::fields($parameters, $strategy->getParamFields());
       $snapshot = Store::decode($run['snapshot']);
       $target = Access::target($snapshot, $run['itemtype'], (int) $run['items_id']);
       DefinitionValidator::references($parameters, (int) $target->fields['entities_id']);
       return self::match(self::name($class), $target, $parameters, $run, $order, $snapshot);
   }

   private static function name(string $class): string {
       return substr($class, strrpos($class, '\\') + 1);
   }

   private static function match(string $name, \CommonDBTM $target, array $p, array $run, int $order, array $snapshot): bool {
       $f = $target->fields;
       $now = time();
       return match ($name) {
           'CategoryCreatedCondition' => (int) $f['itilcategories_id'] === (int) $p['itilcategories_id'],
           'PriorityAtLeastCondition' => (int) $f['priority'] >= (int) ($p['priority'] ?? $p['min_priority'] ?? 3),
           'MajorIncidentCondition' => (int) $f['type'] === 1 && (int) $f['priority'] === 6,
           'ValidationAcceptedCondition' => (int) ($f['global_validation'] ?? 0) === 3,
           'ValidationPendingCondition' => (int) ($f['global_validation'] ?? 0) === 2,
           'ValidationRefusedCondition' => (int) ($f['global_validation'] ?? 0) === 4,
           'TicketOpenedSinceCondition' => !empty($f['date']) && $now - strtotime($f['date']) >= (int) $p['hours'] * 3600,
           'TicketPendingSinceCondition' => (int) $f['status'] === 4 && !empty($f['begin_waiting_date'])
               && $now - strtotime($f['begin_waiting_date']) >= (int) $p['hours'] * 3600,
           'SlaBreachedCondition' => (int) $f['status'] < 5 && !empty($f['time_to_resolve'])
               && strtotime($f['time_to_resolve']) < $now,
           'SlaAboutToBreachCondition' => (int) $f['status'] < 5 && !empty($f['time_to_resolve'])
               && strtotime($f['time_to_resolve']) > $now
               && strtotime($f['time_to_resolve']) - $now <= (int) $p['minutes_before'] * 60,
           'FieldComparisonCondition' => self::compare($f, $p),
           'TimeWindowCondition' => self::timeWindow($p, $snapshot),
           'BusinessHoursCondition' => self::calendar((int) $p['calendars_id']),
           'PreviousStepResolvedCondition' => self::previous($run, $order, false),
           'AllPreviousStepsDoneCondition' => self::previous($run, $order, true),
           'PreviousWorkflowTaskDoneCondition' => self::previousTask($run, $order),
           'TaskStatusCondition' => self::tasks($target, $p),
           'FollowupCountCondition' => count(self::children('ITILFollowup', $target)) >= (int) ($p['min_count'] ?? 1),
           'RequesterRepliedCondition' => self::requesterReply($target, $run),
           'AttachmentAddedCondition' => self::attachment($target),
           'ReopenedCondition' => self::reopened($target),
           'AssetLinkedCondition', 'AssetStateCondition', 'AssetUnderWarrantyCondition', 'WarrantyExpiringCondition'
               => self::assets($name, $target, $p),
           'KbArticleLinkedCondition', 'KbCategoryCondition', 'KbPublishedCondition', 'KbRecentlyRevisedCondition'
               => self::knowledge($name, $target, $p),
           default => throw new \InvalidArgumentException('Condition non implémentée.'),
       };
   }

   private static function compare(array $fields, array $p): bool {
      if (!in_array($p['field'], ['status', 'type', 'urgency', 'impact', 'priority', 'itilcategories_id', 'entities_id'], true)
           || !array_key_exists($p['field'], $fields)
       ) {
          return false;
      }
       $a = $fields[$p['field']];
       $b = $p['value'] ?? '';
       return match ($p['operator']) {
           '=' => (string) $a === (string) $b, '!=' => (string) $a !== (string) $b,
           '>' => (float) $a > (float) $b, '<' => (float) $a < (float) $b,
           '>=' => (float) $a >= (float) $b, '<=' => (float) $a <= (float) $b,
           'contains' => str_contains((string) $a, (string) $b),
           'empty' => $a === null || $a === '' || $a === 0 || $a === '0',
           'notempty' => !($a === null || $a === '' || $a === 0 || $a === '0'),
           default => false,
       };
   }

   private static function timeWindow(array $p, array $snapshot): bool {
       $hour = (int) (new \DateTimeImmutable('now', new \DateTimeZone($snapshot['schedule']['timezone'] ?? 'Europe/Paris')))->format('G');
       $start = (int) $p['start_hour'];
       $end = (int) $p['end_hour'];
       return $start <= $end ? $hour >= $start && $hour <= $end : $hour >= $start || $hour <= $end;
   }

   private static function calendar(int $id): bool {
       $calendar = new \Calendar();
       return $calendar->getFromDB($id) && $calendar->isAWorkingHour(time());
   }

   private static function previous(array $run, int $order, bool $all): bool {
      if ($order === 0) {
          return false;
      }
       // Only action steps count as work completed before the current node.
       $rows = self::rows(WorkflowStepExecution::getTable(), [
           'executions_id' => $run['id'],
           'step_order' => ['<', $order],
           'NOT' => ['action_class' => ''],
       ], 'step_order DESC');
      if ($rows === []) {
          return false;
      }
      if (!$all) {
          return $rows[0]['status'] === 'done';
      }
      foreach ($rows as $row) {
         if ($row['status'] !== 'done') {
             return false;
         }
      }
       return true;
   }

   private static function previousTask(array $run, int $order): bool {
       $rows = self::rows(WorkflowStepExecution::getTable(), ['executions_id' => $run['id'],
           'step_order' => ['<', $order], 'status' => 'done'], 'step_order DESC');
      foreach ($rows as $row) {
          $data = Store::decode($row['result_data']);
         if (!empty($data['task_id'])) {
            $type = $data['task_type'] ?? 'TicketTask';
            if (!in_array($type, ['TicketTask', 'ProblemTask', 'ChangeTask'], true)) {
                return false;
            }
            $task = new $type();
            return $task->getFromDB((int) $data['task_id']) && $task->can((int) $data['task_id'], READ)
                && (int) $task->fields[strtolower($run['itemtype']) . 's_id'] === (int) $run['items_id']
                && (int) $task->fields['state'] === \Planning::DONE;
         }
      }
       return false;
   }

   private static function tasks(\CommonDBTM $target, array $p): bool {
       $tasks = self::children($target->getType() . 'Task', $target);
      if ($tasks === []) {
          return false;
      }
       $matches = array_filter($tasks, static fn(array $row): bool => (int) $row['state'] === (int) $p['status']);
       return match ($p['task_scope']) {
           'all' => count($matches) === count($tasks),
           'last' => (int) $tasks[count($tasks) - 1]['state'] === (int) $p['status'],
           'count_at_least' => count($matches) >= max(1, (int) ($p['min_count'] ?? 1)),
           default => count($matches) > 0,
       };
   }

   private static function children(string $type, \CommonDBTM $target): array {
      if (!in_array($type, ['ITILFollowup', 'TicketTask', 'ProblemTask', 'ChangeTask'], true)) {
          throw new \LogicException('Type d’objet enfant non pris en charge.');
      }
       $item = new $type();
       $where = $type === 'ITILFollowup' ? ['itemtype' => $target->getType(), 'items_id' => $target->getID()]
           : [strtolower($target->getType()) . 's_id' => $target->getID()];
       return array_values(array_filter(
           self::rows($item::getTable(), $where),
           static fn(array $row): bool => $item->can((int) $row['id'], READ)
       ));
   }

   private static function requesterReply(\CommonDBTM $target, array $run): bool {
       $users = array_map('intval', array_column(self::rows('glpi_tickets_users', [
           'tickets_id' => $target->getID(), 'type' => \CommonITILActor::REQUESTER]), 'users_id'));
      foreach (self::children('ITILFollowup', $target) as $row) {
         if (in_array((int) $row['users_id'], $users, true) && $row['date'] > $run['triggered_at']) {
            return true;
         }
      }
       return false;
   }

   private static function attachment(\CommonDBTM $target): bool {
      foreach (self::rows('glpi_documents_items', ['itemtype' => $target->getType(), 'items_id' => $target->getID()]) as $row) {
          $doc = new \Document();
         if ($doc->can((int) $row['documents_id'], READ)) {
            return true;
         }
      }
       return false;
   }

   private static function reopened(\CommonDBTM $target): bool {
       // Native status search option is 12. Other integer-valued field changes cannot match.
      foreach (self::rows('glpi_logs', ['itemtype' => $target->getType(), 'items_id' => $target->getID(),
           'id_search_option' => 12, 'linked_action' => 0], 'id DESC') as $row
       ) {
         if (preg_match('/\((5|6)\)$/', $row['old_value']) && preg_match('/\(([1-4])\)$/', $row['new_value'])) {
             return true;
         }
      }
       return false;
   }

   private static function assets(string $name, \CommonDBTM $target, array $p): bool {
      foreach (self::rows('glpi_items_tickets', ['tickets_id' => $target->getID()]) as $row) {
          $type = $row['itemtype'];
         if (!in_array($type, Access::ASSETS, true) || (!empty($p['itemtype']) && $type !== $p['itemtype'])) {
            continue;
         }
          $asset = new $type();
         if (!$asset->can((int) $row['items_id'], READ) || (int) $asset->fields['entities_id'] !== (int) $target->fields['entities_id']) {
             continue;
         }
         if ($name === 'AssetLinkedCondition' || ($name === 'AssetStateCondition' && (int) $asset->fields['states_id'] === (int) $p['state_id'])) {
             return true;
         }
         if (!\Session::haveRight(\Infocom::$rightname, READ)) {
             continue;
         }
          $info = Store::one('glpi_infocoms', ['itemtype' => $type, 'items_id' => $row['items_id']]);
         if (!$info || empty($info['warranty_date']) || (int) $info['warranty_duration'] <= 0) {
             continue;
         }
          $end = (new \DateTimeImmutable($info['warranty_date']))->modify('+' . (int) $info['warranty_duration'] . ' months');
         if ($end->getTimestamp() > time() && ($name === 'AssetUnderWarrantyCondition'
              || ($name === 'WarrantyExpiringCondition' && $end->getTimestamp() <= time() + (int) $p['days'] * 86400))
          ) {
             return true;
         }
      }
       return false;
   }

   private static function knowledge(string $name, \CommonDBTM $target, array $p): bool {
      foreach (self::rows('glpi_knowbaseitems_items', ['itemtype' => $target->getType(), 'items_id' => $target->getID()]) as $row) {
          $kb = new \KnowbaseItem();
         if (!$kb->can((int) $row['knowbaseitems_id'], READ)) {
            continue;
         }
         if ($name === 'KbArticleLinkedCondition' || ($name === 'KbPublishedCondition' && !empty($kb->fields['is_faq']))
              || ($name === 'KbCategoryCondition' && (int) $kb->fields['knowbaseitemcategories_id'] === (int) $p['knowbaseitemcategories_id'])
              || ($name === 'KbRecentlyRevisedCondition' && !empty($kb->fields['date_mod'])
                  && strtotime($kb->fields['date_mod']) >= time() - (int) $p['days'] * 86400)
          ) {
             return true;
         }
      }
       return false;
   }

   private static function rows(string $table, array $where, string $order = 'id ASC'): array {
       global $DB;
       $rows = array_values(iterator_to_array($DB->request(['FROM' => $table, 'WHERE' => $where, 'ORDER' => $order, 'LIMIT' => 1001])));
      if (count($rows) > 1000) {
          throw new \RuntimeException('Plus de 1000 éléments liés : affiner le workflow.');
      }
       return $rows;
   }
}
