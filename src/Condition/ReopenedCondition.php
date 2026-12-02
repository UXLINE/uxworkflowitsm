<?php

/**
 * glpiworkflow - src/Condition/ReopenedCondition.php
 * Condition : ticket rouvert
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si le ticket a déjà été Résolu ou Clos puis remis en cours
 * (détecté via l'historique des changements de statut).
 *
 * @since 1.2.0
 */
final class ReopenedCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'incident';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Ticket rouvert');
   }

   public function getParamFields(): array {
       return [];
   }
}
