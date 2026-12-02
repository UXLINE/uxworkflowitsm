<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Condition/PreviousStepResolvedCondition.php
 * Condition : étape précédente résolue
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Condition : l'étape précédente du workflow est en statut 'done'.
 *
 * @since 1.0.0
 */
final class PreviousStepResolvedCondition extends AbstractCondition
{
    /** @since 1.0.0 */
   public function getDomain(): string {
       return 'service';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

    /** @return string @since 1.0.0 */
   public function getLabel(): string {
       return __('Étape précédente résolue');
   }

    /**
     * @return array<string, array{label: string, type: string, required: bool}>
     *
     * @since 1.0.0
     */
   public function getParamFields(): array {
       return [];
   }
}
