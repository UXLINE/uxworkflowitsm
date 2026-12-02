<?php

/**
 * glpiworkflow - src/Condition/RequesterRepliedCondition.php
 * Condition : le demandeur a ajouté un suivi
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si un suivi a été posté par le demandeur du ticket.
 *
 * @since 1.2.0
 */
final class RequesterRepliedCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'service';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Le demandeur a répondu');
   }

   public function getParamFields(): array {
       return [];
   }
}
