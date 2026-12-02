<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Condition/AttachmentAddedCondition.php
 * Condition : pièce jointe ajoutée au ticket
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Condition : au moins une pièce jointe est présente sur l'objet ITIL.
 *
 * @since 1.0.0
 */
final class AttachmentAddedCondition extends AbstractCondition
{
    /** @since 1.0.0 */
   public function getDomain(): string {
       return 'generic';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

    /** @return string @since 1.0.0 */
   public function getLabel(): string {
       return __('Pièce jointe ajoutée');
   }

    /**
     * @return array<string, array{label: string, type: string, required: bool}>
     *
     * @since 1.0.0
     */
   public function getParamFields(): array {
       return [];
   }
}
