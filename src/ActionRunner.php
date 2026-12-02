<?php

/** Native GLPI writes with authorization and correlated effects. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

use CommonDBTM;
use GlpiPlugin\Glpiworkflow\Condition\GlpiOptions;

final class ActionRunner
{
   private static ?array $context = null;

    /** One step owns all native writes and audit records in its database transaction. */
   public static function within(array $run, int $order, callable $operation): mixed {
       $previous = self::$context;
       self::$context = $run + ['step_order' => $order];
      try {
          return $operation();
      } finally {
          self::$context = $previous;
      }
   }

    /** Execute only built-in, declared actions; never dispatch a class supplied by a request. */
   public static function execute(string $class, string $type, int $id, array $config): array {
      if (self::$context === null) {
          throw new \LogicException('Une action exige un contexte d’exécution contrôlé.');
      }
       $workflow = Store::decode(self::$context['snapshot']);
       $target = Access::target($workflow, $type, $id, UPDATE);
       DefinitionValidator::references($config, (int) $target->fields['entities_id']);
       $name = substr($class, strrpos($class, '\\') + 1);
       $entity = (int) $target->fields['entities_id'];
       $before = self::state($target);
       $data = match ($name) {
           'ChangeStatusAction' => self::update($target, ['status' => (int) $config['status']]
               + (!empty($config['groups_id']) ? ['_groups_id_assign' => (int) $config['groups_id']] : [])),
           'AssignGroupAction' => self::update($target, ['_groups_id_assign' => (int) $config['groups_id']]),
           'AddFollowupAction' => ['followup_id' => self::add(new \ITILFollowup(), [
               'itemtype' => $type, 'items_id' => $id, 'content' => self::text($config['content']),
               'is_private' => (int) ($config['is_private'] ?? 0),
               'requesttypes_id' => (int) ($config['requesttypes_id'] ?? 0),
           ], $entity)],
           'AddSolutionAction' => ['solution_id' => self::add(new \ITILSolution(), [
               'itemtype' => $type, 'items_id' => $id, 'content' => self::text($config['content']),
               'solutiontypes_id' => (int) ($config['solutiontypes_id'] ?? 0),
           ], $entity)],
           'AddTaskAction' => self::task($target, $config),
           'OpenTicketAction' => ['ticket_id' => self::add(new \Ticket(), [
               'name' => $config['name'], 'content' => self::text($config['content'] ?? ''),
               'type' => \Ticket::DEMAND_TYPE, 'status' => \Ticket::INCOMING, 'entities_id' => $entity,
           ] + ($type === 'Ticket' ? ['_link' => ['tickets_id_1' => $id, 'link' => \Ticket_Ticket::LINK_TO]] : []), $entity)],
           'AssignAssetToRequesterAction' => self::assets($target, $config, \CommonITILActor::REQUESTER),
           'AssignAssetToObserverAction' => self::assets($target, $config, \CommonITILActor::OBSERVER),
           default => throw new \InvalidArgumentException('Action non autorisée.'),
       };
         $target->getFromDB($id);
         self::effect($target, 'target', $before, self::state($target), $entity);
         return ['success' => true, 'data' => $data];
   }

   private static function text(string $value): string {
       return nl2br(htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
   }

   private static function add(CommonDBTM $item, array $input, int $entity): int {
      if (!$item->can(-1, CREATE, $input)) {
          throw new \RuntimeException('Droit de création refusé pour ' . $item->getType());
      }
       $id = $item->add($input);
      if (!$id || !$item->getFromDB($id)) {
          throw new \RuntimeException('Création refusée par GLPI pour ' . $item->getType());
      }
       self::effect($item, 'created', [], self::state($item), $entity);
       return (int) $id;
   }

   private static function update(CommonDBTM $item, array $values): array {
       $input = ['id' => $item->getID()] + $values;
      if (!$item->can((int) $item->getID(), UPDATE, $input) || !$item->update($input)) {
          throw new \RuntimeException('Modification refusée par GLPI.');
      }
       $item->getFromDB($input['id']);
      foreach ($values as $key => $value) {
         if ($key[0] !== '_' && (string) ($item->fields[$key] ?? '') !== (string) $value) {
             throw new \RuntimeException('GLPI n’a pas appliqué la valeur demandée : ' . $key);
         }
      }
       return ['itemtype' => $item->getType(), 'items_id' => (int) $item->getID()];
   }

   private static function task(CommonDBTM $target, array $config): array {
       $type = $target->getType();
       $task = match ($type) {
           'Ticket' => new \TicketTask(), 'Problem' => new \ProblemTask(), 'Change' => new \ChangeTask(),
           default => throw new \InvalidArgumentException('Type de tâche inconnu.'),
       };
         $input = [strtolower($type) . 's_id' => $target->getID(), 'is_private' => 1,
           'content' => self::text($config['content'] ?? 'Tâche créée par workflow'),
           'state' => (int) ($config['state'] ?? \Planning::TODO)];
         if (!empty($config['tasktemplates_id'])) {
            $input['_tasktemplates_id'] = (int) $config['tasktemplates_id'];
            if (empty($config['content'])) {
                unset($input['content']);
            }
         }
         $group = (string) ($config['group_source'] ?? '');
         if ($group === '__assigned__') {
            if ($type !== 'Ticket') {
                throw new \InvalidArgumentException('Groupe dynamique disponible uniquement pour les tickets.');
            }
            $group = (string) GlpiOptions::assignedGroupOfTicket((int) $target->getID());
         }
         if ((int) $group > 0) {
            Access::reference('Group', (int) $group, (int) $target->fields['entities_id']);
            $input['groups_id_tech'] = (int) $group;
         }
         return ['task_id' => self::add($task, $input, (int) $target->fields['entities_id']), 'task_type' => $task->getType()];
   }

   private static function assets(CommonDBTM $target, array $config, int $role): array {
       global $DB;
      if ($target->getType() !== 'Ticket') {
          throw new \InvalidArgumentException('Cette action exige un ticket.');
      }
       $actors = iterator_to_array($DB->request([
           'FROM' => 'glpi_tickets_users', 'WHERE' => ['tickets_id' => $target->getID(), 'type' => $role], 'LIMIT' => 2,
       ]));
      if (count($actors) !== 1 || (int) reset($actors)['users_id'] <= 0) {
          throw new \RuntimeException('Un seul utilisateur explicite doit correspondre au rôle choisi.');
      }
       $userId = (int) reset($actors)['users_id'];
       $user = new \User();
      if (!$user->getFromDB($userId) || !$user->can($userId, READ) || empty($user->fields['is_active'])) {
          throw new \RuntimeException('Utilisateur destinataire inaccessible ou inactif.');
      }
       $assets = iterator_to_array($DB->request([
           'FROM' => 'glpi_items_tickets', 'WHERE' => ['tickets_id' => $target->getID()], 'LIMIT' => 101,
       ]));
      if (count($assets) > 100) {
          throw new \RuntimeException('Plus de 100 matériels liés : intervention manuelle requise.');
      }
       $updated = 0;
      foreach ($assets as $link) {
          $type = $link['itemtype'];
         if (!empty($config['itemtype_filter']) && $type !== $config['itemtype_filter']) {
             continue;
         }
         if (!in_array($type, Access::ASSETS, true)) {
             throw new \RuntimeException('Type de matériel non pris en charge.');
         }
          $asset = new $type();
         if (!$asset->getFromDB((int) $link['items_id']) || !$asset->can((int) $link['items_id'], UPDATE)
              || (int) $asset->fields['entities_id'] !== (int) $target->fields['entities_id']
              || !empty($asset->fields['is_deleted'])
          ) {
             throw new \RuntimeException('Matériel inaccessible ou hors de l’entité du ticket.');
         }
          $before = self::state($asset);
          self::update($asset, ['users_id' => $userId]);
          self::effect($asset, 'updated', $before, self::state($asset), (int) $asset->fields['entities_id']);
          $updated++;
      }
      if ($updated === 0) {
          throw new \RuntimeException('Aucun matériel correspondant.');
      }
       return ['assets_updated' => $updated, 'users_id' => $userId];
   }

    /** Deliberate allowlist: no free text, credentials, addresses or message bodies in audit data. */
   private static function state(CommonDBTM $item): array {
       return array_intersect_key($item->fields, array_flip([
           'status', 'state', 'users_id', 'groups_id', 'groups_id_tech', 'users_id_tech',
           'entities_id', 'is_private', 'solutiontypes_id', 'requesttypes_id', 'is_deleted',
       ]));
   }

   private static function effect(CommonDBTM $item, string $operation, array $before, array $after, int $entity): void {
       Store::insert(Store::table('effects'), [
           'executions_id' => self::$context['id'], 'step_order' => self::$context['step_order'],
           'entities_id' => $entity, 'itemtype' => $item->getType(), 'items_id' => $item->getID(),
           'operation' => $operation, 'changes' => Store::json(['before' => $before, 'after' => $after]),
           'users_id' => (int) \Session::getLoginUserID(), 'created_at' => Store::now(),
       ]);
   }
}
