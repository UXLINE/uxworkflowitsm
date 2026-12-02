<?php

/**
 * glpiworkflow - src/Trigger/TriggerContext.php
 * Contexte immuable transmis par les hooks GLPI au moteur de déclenchement.
 *
 * @since 1.8.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Trigger;

/**
 * Porte uniquement les valeurs nécessaires à l'évaluation d'un déclencheur.
 *
 * @since 1.8.0
 */
final class TriggerContext
{
    /**
     * @param string               $itemtype
     * @param int                  $itemsId
     * @param string               $event
     * @param array<string, mixed> $currentValues
     * @param array<string, mixed> $oldValues
     * @param array<int, string>   $updatedFields
     *
     * @since 1.8.0
     */
   public function __construct(
        private readonly string $itemtype,
        private readonly int $itemsId,
        private readonly string $event,
        private readonly array $currentValues,
        private readonly array $oldValues = [],
        private readonly array $updatedFields = []
    ) {
   }

    /**
     * Construit le contexte à partir de l'objet reçu par un hook GLPI.
     * Les propriétés fields, updates et oldvalues sont fournies par CommonDBTM.
     *
     * @param \CommonDBTM $item
     * @param string      $event
     *
     * @return self
     *
     * @since 1.8.0
     */
   public static function fromItem(\CommonDBTM $item, string $event): self {
       $allowed = array_flip(TriggerCatalog::getKnownFieldNames());
       $current = array_intersect_key((array) $item->fields, $allowed);
       $old = array_intersect_key((array) $item->oldvalues, $allowed);
       $updates = array_values(array_intersect(
           (array) $item->updates,
           TriggerCatalog::getKnownFieldNames()
       ));

       return new self(
           $item->getType(),
           (int) $item->getID(),
           $event,
           $current,
           $old,
           $updates
       );
   }

    /**
     * @return string
     *
     * @since 1.8.0
     */
   public function getItemtype(): string {
       return $this->itemtype;
   }

    /**
     * @return int
     *
     * @since 1.8.0
     */
   public function getItemsId(): int {
       return $this->itemsId;
   }

    /**
     * @return string
     *
     * @since 1.8.0
     */
   public function getEvent(): string {
       return $this->event;
   }

    /**
     * @param string $field
     *
     * @return mixed|null
     *
     * @since 1.8.0
     */
   public function getCurrentValue(string $field) {
       return $this->currentValues[$field] ?? null;
   }

    /**
     * @param string $field
     *
     * @return mixed|null
     *
     * @since 1.8.0
     */
   public function getOldValue(string $field) {
       return $this->oldValues[$field] ?? null;
   }

    /**
     * @param string $field
     *
     * @return bool
     *
     * @since 1.8.0
     */
   public function hasOldValue(string $field): bool {
       return array_key_exists($field, $this->oldValues);
   }

    /**
     * @param string $field
     *
     * @return bool
     *
     * @since 1.8.0
     */
   public function wasUpdated(string $field): bool {
       return in_array($field, $this->updatedFields, true);
   }
}
