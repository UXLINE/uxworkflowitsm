<?php

/**
 * glpiworkflow - src/Condition/SlaBreachedCondition.php
 * Condition : SLA (résolution ou prise en charge) dépassé
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si l'échéance SLA est dépassée à l'instant de l'évaluation.
 * TTR = time to resolve (résolution), TTO = time to own (prise en charge).
 *
 * @since 1.2.0
 */
final class SlaBreachedCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'incident';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('SLA dépassé');
   }

   public function getParamFields(): array {
       return [
          'sla_type' => [
              'label'    => __('Type de SLA'),
              'type'     => 'select',
              'required' => true,
              'options'  => [
                  ['id' => 'ttr', 'name' => __('Résolution (TTR)')],
                  ['id' => 'tto', 'name' => __('Prise en charge (TTO)')],
              ],
          ],
       ];
   }
}
