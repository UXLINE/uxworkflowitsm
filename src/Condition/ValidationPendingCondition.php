<?php

/**
 * glpiworkflow - src/Condition/ValidationPendingCondition.php
 * Condition : validation/approbation - Validation en attente
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si la validation globale du ticket est « Validation en attente » (statut 2).
 * Valeurs CommonITILValidation : NONE=1, WAITING=2, ACCEPTED=3, REFUSED=4.
 *
 * @since 1.2.0
 */
final class ValidationPendingCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'service';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Validation en attente');
   }

   public function getParamFields(): array {
       return [];
   }
}
