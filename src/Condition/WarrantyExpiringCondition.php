<?php

/**
 * glpiworkflow - src/Condition/WarrantyExpiringCondition.php
 * Condition : garantie d'un matériel lié expire sous N jours
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si la garantie d'un matériel lié expire dans moins de N jours.
 *
 * @since 1.2.0
 */
final class WarrantyExpiringCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'asset';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Garantie expire sous N jours');
   }

   public function getParamFields(): array {
       return [
          'days' => [
              'label'    => __('Nombre de jours'),
              'type'     => 'number',
              'required' => true,
          ],
       ];
   }
}
