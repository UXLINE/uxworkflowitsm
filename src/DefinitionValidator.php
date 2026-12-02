<?php

/** Strict shared contract for edits, imports and already stored definitions. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

use GlpiPlugin\Glpiworkflow\Registry\WorkflowActionRegistry;
use GlpiPlugin\Glpiworkflow\Registry\WorkflowConditionRegistry;
use GlpiPlugin\Glpiworkflow\Trigger\TriggerDefinitionValidator;

final class DefinitionValidator
{
   private const REFERENCES = [
        'groups_id' => 'Group', 'group_source' => 'Group', 'tasktemplates_id' => 'TaskTemplate',
        'itilcategories_id' => 'ITILCategory', 'requesttypes_id' => 'RequestType',
        'solutiontypes_id' => 'SolutionType', 'calendars_id' => 'Calendar', 'state_id' => 'State',
    ];

   public static function validate(array $definition, bool $complete = true): array {
       $name = $definition['name'] ?? null;
      if (!is_string($name) || trim($name) === '' || mb_strlen($name) > 255) {
          throw new \InvalidArgumentException('Le nom du workflow doit contenir de 1 à 255 caractères.');
      }
       $type = $definition['itil_type'] ?? '';
      if (!in_array($type, Access::TYPES, true)) {
          throw new \InvalidArgumentException('Type GLPI non pris en charge.');
      }
       $entityValue = $definition['entities_id'] ?? null;
       $entity = is_int($entityValue) || is_string($entityValue)
           ? filter_var($entityValue, FILTER_VALIDATE_INT)
           : false;
      if ($entity === false || $entity < 0 || !\Session::haveAccessToEntity($entity)) {
          throw new \InvalidArgumentException('Entité de gestion inaccessible.');
      }
      if (!empty($definition['is_recursive']) && !\Session::haveRecursiveAccessToEntity($entity)) {
          throw new \InvalidArgumentException('Droit récursif requis pour les sous-entités.');
      }
       $event = $definition['trigger_event'] ?? 'item_add_or_update';
       $criteria = $definition['trigger_criteria'] ?? ['operator' => 'AND', 'criteria' => []];
       $policy = $definition['reexecution_policy'] ?? 'once_per_object';
      if (!is_string($event) || !is_string($policy) || !is_array($criteria)) {
          throw new \InvalidArgumentException('Définition du déclencheur invalide.');
      }
       $errors = (new TriggerDefinitionValidator())->validate(
           $type,
           $event === 'manual' || $event === 'scheduled' ? 'item_add_or_update' : $event,
           $criteria,
           $policy
       );
      if ($errors !== []) {
          throw new \InvalidArgumentException(implode(' ', $errors));
      }
       $steps = $definition['steps'] ?? [];
       $hasGraph = array_key_exists('graph', $definition);
      if (!is_array($steps) || !array_is_list($steps) || count($steps) > 50 || (($complete || !$hasGraph) && $steps === [])) {
          throw new \InvalidArgumentException('Un workflow doit contenir entre 1 et 50 étapes.');
      }
       $actions = new WorkflowActionRegistry();
       $conditions = new WorkflowConditionRegistry();
       $actionMap = WorkflowCatalog::getActiveMap('action');
       $conditionMap = WorkflowCatalog::getActiveMap('condition');
      foreach ($steps as $index => &$step) {
         if (!is_array($step)) {
             throw new \InvalidArgumentException('Étape invalide.');
         }
          $class = $step['action_class'] ?? null;
          $config = $step['config'] ?? [];
         if (!is_string($class) || !is_array($config) || (isset($step['name']) && !is_string($step['name']))) {
             throw new \InvalidArgumentException('Configuration d’action invalide.');
         }
          $action = $actions->get($class);
         if (!$action || ($actionMap[$step['action_class']] ?? true) === false) {
             throw new \InvalidArgumentException('Action inconnue ou désactivée.');
         }
         if ($type !== 'Ticket' && str_contains($step['action_class'], 'AssignAsset')) {
             throw new \InvalidArgumentException('Les actions de matériel exigent un ticket.');
         }
          self::fields($step['config'] ?? [], $action->getConfigFields());
          self::references($step['config'] ?? [], $entity);
         if (!in_array($step['step_mode'] ?? '', ['blocking', 'conditional'], true)
              || !in_array($step['condition_operator'] ?? '', ['AND', 'OR'], true)
          ) {
             throw new \InvalidArgumentException('Mode d’étape ou combinaison de conditions invalide.');
         }
          $checked = self::conditions($step['conditions'] ?? null, $conditions, $conditionMap, $type, $entity);
          $step = [
              'name' => mb_substr((string) ($step['name'] ?? $action->getLabel()), 0, 255),
              'action_class' => $step['action_class'], 'config' => $step['config'] ?? [],
              'is_active' => (int) ($step['is_active'] ?? 1), 'step_order' => $index,
              'step_mode' => $step['step_mode'], 'condition_operator' => $step['condition_operator'],
              'conditions' => $checked,
          ];
      }
       unset($step);
       $graph = null;
      if ($hasGraph) {
         if (!is_array($definition['graph'])) {
             throw new \InvalidArgumentException('Schéma de workflow invalide.');
         }
          $graph = WorkflowGraph::validate($definition['graph'], count($steps), $complete);
         foreach ($graph['nodes'] as &$node) {
            if ($node['type'] === 'condition') {
                $node['conditions'] = self::conditions(
                    $node['conditions'] ?? null,
                    $conditions,
                    $conditionMap,
                    $type,
                    $entity
                );
               if ($complete && $node['conditions'] === []) {
                  throw new \InvalidArgumentException('Renseignez au moins une condition par décision.');
               }
            }
         }
          unset($node);
      }
       $schedule = $definition['schedule'] ?? ['kind' => 'none', 'timezone' => 'Europe/Paris'];
      if (!is_array($schedule)) {
          throw new \InvalidArgumentException('Récurrence invalide.');
      }
       Recurrence::validate($schedule);
      if ($event === 'scheduled' && ($schedule['kind'] ?? 'none') === 'none') {
          throw new \InvalidArgumentException('Renseigner la récurrence du workflow planifié.');
      }
       $triggerClass = $definition['trigger_condition_class'] ?? '';
       $triggerParameters = $definition['trigger_parameters'] ?? [];
      if ($triggerClass !== '') {
          self::conditions(
              [['condition_class' => $triggerClass, 'parameters' => $triggerParameters]],
              $conditions,
              $conditionMap,
              $type,
              $entity
          );
      } else {
          $triggerParameters = [];
      }
       return [
           'name' => trim($definition['name']), 'comment' => mb_substr((string) ($definition['comment'] ?? ''), 0, 8000),
           'itil_type' => $type, 'entities_id' => $entity, 'is_recursive' => (int) !empty($definition['is_recursive']),
           'trigger_event' => $event, 'trigger_criteria' => $criteria, 'reexecution_policy' => $policy,
           'trigger_condition_class' => $triggerClass, 'trigger_parameters' => $triggerParameters,
           'steps' => $steps, 'schedule' => $schedule,
       ] + ($hasGraph ? ['graph' => $graph] : []);
   }

   private static function conditions(
        mixed $input,
        WorkflowConditionRegistry $registry,
        array $active,
        string $type,
        int $entity
    ): array {
      if (!is_array($input) || !array_is_list($input) || count($input) > 20) {
          throw new \InvalidArgumentException('Une liste de 20 conditions au maximum est attendue.');
      }
       $result = [];
      foreach ($input as $condition) {
          $class = $condition['condition_class'] ?? null;
          $parameters = $condition['parameters'] ?? [];
         if (!is_string($class) || !is_array($parameters)) {
             throw new \InvalidArgumentException('Condition invalide.');
         }
          $strategy = $registry->get($class);
         if (!$strategy || !($active[$class] ?? true) || !ConditionRunner::supports($class, $type)) {
             throw new \InvalidArgumentException('Condition inconnue, désactivée ou incompatible.');
         }
          self::fields($parameters, $strategy->getParamFields());
          self::references($parameters, $entity);
          $result[] = ['condition_class' => $class, 'parameters' => $parameters];
      }
       return $result;
   }

    /** Reject hidden keys, arrays in scalar inputs, invalid enumerations and out-of-range quantities. */
   public static function fields(array $values, array $fields): void {
      if (array_diff_key($values, $fields) !== []) {
          throw new \InvalidArgumentException('Paramètre non autorisé.');
      }
      foreach ($fields as $key => $field) {
          $value = $values[$key] ?? '';
         if (!is_scalar($value)) {
             throw new \InvalidArgumentException('Valeur simple attendue pour ' . $field['label']);
         }
         if (!empty($field['required']) && $value === '') {
             throw new \InvalidArgumentException('Champ obligatoire : ' . $field['label']);
         }
         if ($value === '') {
             continue;
         }
         if (mb_strlen((string) $value) > 16000) {
             throw new \InvalidArgumentException('Valeur trop longue.');
         }
          $type = $field['type'] ?? 'text';
         if ($type === 'number' && (!preg_match('/^\d+$/D', (string) $value) || (int) $value > 525600)) {
             throw new \InvalidArgumentException('Nombre entier hors limites.');
         }
         if (str_ends_with($key, '_hour') && (int) $value > 23) {
             throw new \InvalidArgumentException('L’heure doit être comprise entre 0 et 23.');
         }
         if ($type === 'checkbox' && !in_array((string) $value, ['0', '1'], true)) {
             throw new \InvalidArgumentException('Valeur booléenne invalide.');
         }
         if (isset($field['options']) && !isset(self::REFERENCES[$key])) {
             $allowed = array_map('strval', array_column($field['options'], 'id'));
            if (!in_array((string) $value, $allowed, true)) {
                throw new \InvalidArgumentException('Choix invalide : ' . $field['label']);
            }
         }
         if ($type === 'dropdown_ticket_status' && !in_array((int) $value, [1, 2, 3, 4, 5, 6], true)) {
             throw new \InvalidArgumentException('Statut invalide.');
         }
      }
   }

   public static function references(array $values, int $entity): void {
      foreach (self::REFERENCES as $key => $type) {
          $value = $values[$key] ?? '';
         if ($value === '' || ($key === 'group_source' && $value === '__assigned__')) {
            continue;
         }
         if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < 0) {
             throw new \InvalidArgumentException('Identifiant de référence invalide.');
         }
          Access::reference($type, (int) $value, $entity);
      }
   }
}
