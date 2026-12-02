<?php

/**
 * glpiworkflow - src/Condition/TaskStatusCondition.php
 * Condition : statut d'une/des tâche(s) du ticket
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vérifie le statut des tâches d'un ticket (À faire=1, En cours=2, Terminé=3).
 * Répond au cas « si statut tâche = Terminé alors activer l'action ».
 *
 * @since 1.2.0
 */
final class TaskStatusCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'service';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Statut de tâche');
   }

   public function getParamFields(): array {
       return [
          'task_scope' => [
              'label'    => __('Portée'),
              'type'     => 'select',
              'required' => true,
              'options'  => [
                  ['id' => 'count_at_least', 'name' => __('Au moins N tâches à ce statut (séquentiel)')],
                  ['id' => 'any',  'name' => __('Au moins une tâche')],
                  ['id' => 'all',  'name' => __('Toutes les tâches')],
                  ['id' => 'last', 'name' => __('La dernière tâche')],
              ],
          ],
          'min_count' => [
              'label'    => __('Nombre minimal (si portée « au moins N »)'),
              'type'     => 'number',
              'required' => false,
          ],
          'status' => [
              'label'    => __('Statut attendu'),
              'type'     => 'select',
              'required' => true,
              'options'  => GlpiOptions::taskStates(),
          ],
       ];
   }
}
