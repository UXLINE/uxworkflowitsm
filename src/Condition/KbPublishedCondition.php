<?php

/**
 * glpiworkflow - src/Condition/KbPublishedCondition.php
 * Condition : un article KB lié est publié (FAQ)
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si au moins un article lié au ticket est publié en FAQ (is_faq = 1).
 *
 * @since 1.2.0
 */
final class KbPublishedCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'kb';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Article de connaissance publié (FAQ)');
   }

   public function getParamFields(): array {
       return [];
   }
}
