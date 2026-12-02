<?php

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

/** Inspect an already validated graph, under the authenticated caller's rights. */
final class WorkflowPreview
{
    /** Report only decisions that can be observed before any mutation or execution history. */
   public static function path(array $definition, \CommonDBTM $target): array {
       $graph = $definition['graph'];
       $index = WorkflowGraph::start($graph);
       $run = [
           'id' => 0,
           'itemtype' => $target->getType(),
           'items_id' => $target->getID(),
           'entities_id' => (int) $target->fields['entities_id'],
           'triggered_at' => Store::now(),
           'snapshot' => Store::json($definition),
       ];
       $path = [];
       foreach ($graph['nodes'] as $_) {
           $node = $graph['nodes'][$index];
           $type = $node['type'];
           $name = match ($type) {
               'start' => 'Départ',
               'condition' => $node['name'] ?? 'Décision',
               'action' => $definition['steps'][$node['step_index']]['name'],
               'end' => 'Fin',
               default => throw new \LogicException('Type de bloc inconnu dans le schéma validé.'),
           };
            $entry = ['id' => $node['id'], 'type' => $type, 'name' => $name];
            if ($type === 'end' || $type === 'action') {
                $path[] = $entry;
                $message = $type === 'end'
                    ? 'Fin atteinte en lecture seule.'
                    : 'Première action atteinte. Son exécution et ses effets se vérifient dans le journal.';
                return ['path' => $path, 'message' => $message];
            }
            $port = 'next';
            $conditions = $type === 'condition' ? $node['conditions'] : [];
            if ($type === 'start' && !empty($definition['trigger_condition_class'])) {
                $conditions = [[
                    'condition_class' => $definition['trigger_condition_class'],
                    'parameters' => $definition['trigger_parameters'],
                ]];
            }
            if ($conditions !== []) {
               foreach ($conditions as $condition) {
                  if (in_array($condition['condition_class'], [
                       Condition\PreviousStepResolvedCondition::class,
                       Condition\AllPreviousStepsDoneCondition::class,
                       Condition\PreviousWorkflowTaskDoneCondition::class,
                       Condition\RequesterRepliedCondition::class,
                   ], true)) {
                      $path[] = $entry;
                      return ['path' => $path, 'message' => 'Cette condition exige une exécution réelle.'];
                  }
               }
                $checks = ConditionRunner::check(['conditions' => $conditions], $run, 0);
                $matches = ConditionRunner::matches($checks, $node['condition_operator'] ?? 'AND');
               if ($type === 'start' && !$matches) {
                   $path[] = $entry;
                   return ['path' => $path, 'message' => 'La condition initiale empêche le démarrage.'];
               }
               if ($type === 'condition') {
                   $port = $matches ? 'yes' : 'no';
               }
            }
            $path[] = $entry + ['port' => $port];
            $index = WorkflowGraph::destination($graph, $node['id'], $port);
       }
       throw new \LogicException('Le chemin simulé ne se termine pas.');
   }
}
