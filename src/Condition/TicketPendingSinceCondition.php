<?php

/**
 * glpiworkflow - src/Condition/TicketPendingSinceCondition.php
 * Condition : ticket en attente depuis N heures
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si le ticket est en statut « En attente » (4) et que sa dernière
 * modification remonte à plus de N heures.
 *
 * @since 1.2.0
 */
final class TicketPendingSinceCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'incident';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('En attente depuis N heures');
   }

   public function getParamFields(): array {
       return [
          'hours' => [
              'label'    => __('Nombre d\'heures'),
              'type'     => 'number',
              'required' => true,
          ],
       ];
   }
}
