<?php

/**
 * glpiworkflow - src/Condition/SlaAboutToBreachCondition.php
 * Condition : SLA bientôt dépassé (dans X minutes)
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si l'échéance SLA de résolution survient dans moins de X minutes.
 *
 * @since 1.2.0
 */
final class SlaAboutToBreachCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'incident';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('SLA bientôt dépassé');
   }

   public function getParamFields(): array {
       return [
          'minutes_before' => [
              'label'    => __('Minutes avant échéance'),
              'type'     => 'number',
              'required' => true,
          ],
       ];
   }
}
