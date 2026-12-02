<?php

/**
 * glpiworkflow - src/Condition/KbCategoryCondition.php
 * Condition : un article KB lié appartient à une catégorie KB donnée
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si un article lié au ticket appartient à la catégorie KB sélectionnée.
 *
 * @since 1.2.0
 */
final class KbCategoryCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'kb';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Article dans une catégorie de connaissance');
   }

   public function getParamFields(): array {
       return [
          'knowbaseitemcategories_id' => [
              'label'    => __('Catégorie de connaissance'),
              'type'     => 'select',
              'required' => true,
              'options'  => GlpiOptions::kbCategories(),
          ],
       ];
   }
}
