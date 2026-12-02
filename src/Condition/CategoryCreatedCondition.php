<?php

/**
 * glpiworkflow - src/Condition/CategoryCreatedCondition.php
 * Condition : le ticket appartient à une catégorie ITIL donnée
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si le ticket est rattaché à la catégorie ITIL sélectionnée.
 *
 * @since 1.2.0
 */
final class CategoryCreatedCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'service';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Catégorie ITIL particulière');
   }

   public function getParamFields(): array {
       return [
          'itilcategories_id' => [
              'label'    => __('Catégorie ITIL'),
              'type'     => 'select',
              'required' => true,
              'options'  => GlpiOptions::itilCategories(),
          ],
       ];
   }
}
