<?php

/**
 * glpiworkflow - src/Condition/PriorityAtLeastCondition.php
 * Condition : priorité du ticket >= seuil
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si la priorité du ticket est supérieure ou égale au seuil choisi.
 *
 * @since 1.2.0
 */
final class PriorityAtLeastCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'incident';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Priorité au moins égale à');
   }

   public function getParamFields(): array {
       return [
          'min_priority' => [
              'label'    => __('Priorité minimale'),
              'type'     => 'select',
              'required' => true,
              'options'  => GlpiOptions::priorities(),
          ],
       ];
   }
}
