<?php

/**
 * glpiworkflow - src/Condition/MajorIncidentCondition.php
 * Condition : incident majeur (priorité Majeure = 6)
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si le ticket est de type Incident (1) avec priorité Majeure (6).
 *
 * @since 1.2.0
 */
final class MajorIncidentCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'incident';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Incident majeur');
   }

   public function getParamFields(): array {
       return [];
   }
}
