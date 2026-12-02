<?php

/**
 * glpiworkflow - src/Condition/AllPreviousStepsDoneCondition.php
 * Condition : toutes les étapes amont du workflow sont terminées
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si, dans l'exécution courante, aucune étape d'ordre inférieur n'est
 * en erreur. Le moteur fournit _execution_id et _step_order.
 * step_executions n'ayant pas step_order, on joint via la table steps.
 *
 * @since 1.2.0
 */
final class AllPreviousStepsDoneCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'service';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Toutes les étapes précédentes terminées');
   }

   public function getParamFields(): array {
       return [];
   }
}
