<?php

/**
 * glpiworkflow - src/Condition/AssetStateCondition.php
 * Condition : un matériel lié au ticket a l'état X
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si au moins un matériel associé au ticket (glpi_items_tickets)
 * possède l'état (states_id) sélectionné.
 *
 * @since 1.2.0
 */
final class AssetStateCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'asset';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('État du matériel lié');
   }

   public function getParamFields(): array {
       return [
          'state_id' => [
              'label'    => __('État attendu'),
              'type'     => 'select',
              'required' => true,
              'options'  => GlpiOptions::assetStates(),
          ],
       ];
   }
}
