<?php

/**
 * glpiworkflow - src/Condition/KbRecentlyRevisedCondition.php
 * Condition : un article KB lié a été révisé récemment
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si un article lié au ticket a une révision (glpi_knowbaseitems_revisions)
 * datée de moins de N jours. Remplace la notion de "en attente de validation"
 * qui n'a pas de champ natif dans cette version de GLPI.
 *
 * @since 1.2.0
 */
final class KbRecentlyRevisedCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'kb';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Article révisé récemment');
   }

   public function getParamFields(): array {
       return [
          'days' => ['label' => __('Dans les N derniers jours'), 'type' => 'number', 'required' => true],
       ];
   }
}
