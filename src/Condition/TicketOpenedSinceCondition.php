<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Condition/TicketOpenedSinceCondition.php
 * Condition : ticket ouvert depuis N heures
 * Source MO : SPEC-GLPI-WF-001 §6.5
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Condition : le ticket est ouvert depuis au moins N heures.
 *
 * @since 1.0.0
 */
final class TicketOpenedSinceCondition extends AbstractCondition
{
    /** @since 1.0.0 */
   public function getDomain(): string {
       return 'incident';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

    /** @return string @since 1.0.0 */
   public function getLabel(): string {
       return __('Ticket ouvert depuis N heures');
   }

    /**
     * @return array<string, array{label: string, type: string, required: bool}>
     *
     * @since 1.0.0
     */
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
