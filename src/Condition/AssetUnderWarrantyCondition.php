<?php

/**
 * glpiworkflow - src/Condition/AssetUnderWarrantyCondition.php
 * Condition : un matériel lié est sous garantie
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si au moins un matériel lié au ticket est sous garantie à ce jour
 * (date d'achat + durée de garantie dans glpi_infocoms).
 *
 * @since 1.2.0
 */
final class AssetUnderWarrantyCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'asset';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Matériel sous garantie');
   }

   public function getParamFields(): array {
       return [];
   }
}
