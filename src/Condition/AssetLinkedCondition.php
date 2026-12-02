<?php

/**
 * glpiworkflow - src/Condition/AssetLinkedCondition.php
 * Condition : un matériel d'un type donné est lié au ticket
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si un matériel (éventuellement d'un type précis) est associé au ticket.
 *
 * @since 1.2.0
 */
final class AssetLinkedCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'asset';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Matériel lié au ticket');
   }

   public function getParamFields(): array {
       return [
          'itemtype' => [
              'label'    => __('Type de matériel (vide = tous)'),
              'type'     => 'select',
              'required' => false,
              'options'  => [
                  ['id' => '',           'name' => __('Tous')],
                  ['id' => 'Computer',   'name' => __('Ordinateur')],
                  ['id' => 'Monitor',    'name' => __('Écran')],
                  ['id' => 'Printer',    'name' => __('Imprimante')],
                  ['id' => 'NetworkEquipment', 'name' => __('Équipement réseau')],
                  ['id' => 'Phone',      'name' => __('Téléphone')],
                  ['id' => 'Peripheral', 'name' => __('Périphérique')],
              ],
          ],
       ];
   }
}
