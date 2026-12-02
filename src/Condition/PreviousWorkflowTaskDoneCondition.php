<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Condition/PreviousWorkflowTaskDoneCondition.php
 * Condition : dernière tâche créée par ce workflow terminée.
 * ---------------------------------------------------------------------
 *
 * @since 1.7.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Identifie la dernière étape antérieure de l'exécution ayant créé une tâche,
 * récupère son task_id dans result_data puis vérifie que la TicketTask est DONE.
 * Les tâches étrangères au workflow ne peuvent donc pas faire avancer la séquence.
 *
 * @since 1.7.0
 */
final class PreviousWorkflowTaskDoneCondition extends AbstractCondition
{
    /**
     * @param string               $itemtype
     * @param int                  $items_id
     * @param array<string, mixed> $parameters
     *
     * @return bool
     *
     * @since 1.7.0
     */
   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

    /**
     * @return string
     *
     * @since 1.7.0
     */
   public function getLabel(): string {
       return __('Dernière tâche créée par le workflow terminée');
   }

    /**
     * @return array<string, array<string, mixed>>
     *
     * @since 1.7.0
     */
   public function getParamFields(): array {
       return [];
   }

    /**
     * @return string
     *
     * @since 1.7.0
     */
   public function getDomain(): string {
       return 'service';
   }
}
