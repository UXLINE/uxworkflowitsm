<?php

/**
 * glpiworkflow - src/Condition/KbArticleLinkedCondition.php
 * Condition : un article de connaissance est lié au ticket
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si au moins un article de connaissance est associé au ticket
 * (table glpi_knowbaseitems_items : knowbaseitems_id + itemtype/items_id).
 *
 * @since 1.2.0
 */
final class KbArticleLinkedCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'kb';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Article de connaissance lié');
   }

   public function getParamFields(): array {
       return [];
   }
}
