<?php

/**
 * glpiworkflow - src/Condition/TimeWindowCondition.php
 * Condition : heure courante dans une plage horaire
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si l'heure courante est comprise entre start_hour et end_hour (0-23).
 *
 * @since 1.2.0
 */
final class TimeWindowCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'generic';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Plage horaire');
   }

   public function getParamFields(): array {
       return [
          'start_hour' => ['label' => __('Heure de début (0-23)'), 'type' => 'number', 'required' => true],
          'end_hour'   => ['label' => __('Heure de fin (0-23)'),   'type' => 'number', 'required' => true],
       ];
   }
}
