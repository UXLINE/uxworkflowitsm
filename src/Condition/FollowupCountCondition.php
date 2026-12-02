<?php

/**
 * glpiworkflow - src/Condition/FollowupCountCondition.php
 * Condition : nombre de suivis >= seuil
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si le ticket compte au moins N suivis (glpi_itilfollowups).
 *
 * @since 1.2.0
 */
final class FollowupCountCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'generic';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Nombre de suivis au moins');
   }

   public function getParamFields(): array {
       return [
          'min_count' => ['label' => __('Nombre minimal de suivis'), 'type' => 'number', 'required' => true],
       ];
   }
}
