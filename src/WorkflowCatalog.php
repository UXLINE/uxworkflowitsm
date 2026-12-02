<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/WorkflowCatalog.php
 * Gestion du catalogue activable des actions et conditions
 * Source MO : MO-GLPI-PLUGIN-002 §5.3, §5.4.4
 * ---------------------------------------------------------------------
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

/**
 * Accès à la table glpi_plugin_glpiworkflow_catalog.
 * Détermine quelles actions/conditions sont proposées dans le designer.
 *
 * @since 1.2.0
 */
final class WorkflowCatalog
{
   public const TABLE = 'glpi_plugin_glpiworkflow_catalog';

    /**
     * Carte [classe => bool actif] pour un type d'entrée.
     *
     * @param string $entryType  'action' | 'condition'
     *
     * @return array<string, bool>
     *
     * @since 1.2.0
     */
   public static function getActiveMap(string $entryType): array {
       global $DB;

      if (!$DB->tableExists(self::TABLE)) {
          return [];
      }

       $iterator = $DB->request([
          'SELECT' => ['entry_class', 'is_active'],
          'FROM'   => self::TABLE,
          'WHERE'  => ['entry_type' => $entryType],
       ]);

       $map = [];
      foreach ($iterator as $row) {
          $map[(string) $row['entry_class']] = (bool) $row['is_active'];
      }
       return $map;
   }

    /**
     * Active ou désactive une entrée.
     *
     * @param string $entryType
     * @param string $entryClass
     * @param bool   $active
     *
     * @return void
     *
     * @since 1.2.0
     */
   public static function setActive(string $entryType, string $entryClass, bool $active): void {
       global $DB;

       $existing = $DB->request([
          'SELECT' => ['id'],
          'FROM'   => self::TABLE,
          'WHERE'  => ['entry_type' => $entryType, 'entry_class' => $entryClass],
          'LIMIT'  => 1,
       ]);

      if ($existing->count() > 0) {
          $DB->update(self::TABLE, ['is_active' => $active ? 1 : 0], [
            'entry_type'  => $entryType,
            'entry_class' => $entryClass,
          ]);
      } else {
          $DB->insert(self::TABLE, [
            'entry_type'  => $entryType,
            'entry_class' => $entryClass,
            'is_active'   => $active ? 1 : 0,
          ]);
      }
   }

    /**
     * Garantit qu'une entrée existe (activée par défaut).
     *
     * @param string $entryType
     * @param string $entryClass
     *
     * @return void
     *
     * @since 1.2.0
     */
   public static function ensureEntry(string $entryType, string $entryClass): void {
       global $DB;

       $existing = $DB->request([
          'SELECT' => ['id'],
          'FROM'   => self::TABLE,
          'WHERE'  => ['entry_type' => $entryType, 'entry_class' => $entryClass],
          'LIMIT'  => 1,
       ]);

      if ($existing->count() === 0) {
          $DB->insert(self::TABLE, [
            'entry_type'  => $entryType,
            'entry_class' => $entryClass,
            'is_active'   => 1,
          ]);
      }
   }
}
