<?php

/** Bounded query-builder operations. No runtime raw SQL. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

final class Store
{
    /** Plugin table names come exclusively from application constants. */
   public static function table(string $suffix): string {
       $allowed = ['workflows', 'steps', 'conditions', 'schedules', 'executions', 'step_executions',
           'catalog', 'effects', 'occurrences', 'events'];
       if (!in_array($suffix, $allowed, true)) {
           throw new \LogicException('Unknown plugin table.');
       }
       return 'glpi_plugin_glpiworkflow_' . $suffix;
   }

   public static function one(string $table, array $where): ?array {
       global $DB;
      foreach ($DB->request(['FROM' => $table, 'WHERE' => $where, 'LIMIT' => 1]) as $row) {
          return $row;
      }
       return null;
   }

   public static function insert(string $table, array $values): int {
       global $DB;
      if (!$DB->insert($table, $values)) {
          throw new \RuntimeException('Échec d’enregistrement en base.');
      }
       return (int) $DB->insertId();
   }

   public static function update(string $table, array $values, array $where): int {
       global $DB;
      if (!$DB->update($table, $values, $where)) {
          throw new \RuntimeException('Échec de mise à jour en base.');
      }
       return (int) (is_callable([$DB, 'getAffectedRows']) ? $DB->getAffectedRows() : $DB->affectedRows());
   }

   public static function transaction(callable $operation): mixed {
       global $DB;
       $DB->beginTransaction();
      try {
          $result = $operation();
          $DB->commit();
          return $result;
      } catch (\Throwable $error) {
          $DB->rollBack();
          throw $error;
      }
   }

   public static function json(mixed $value): string {
       return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
   }

   public static function decode(?string $value): array {
       $decoded = json_decode($value ?: '{}', true, 64, JSON_THROW_ON_ERROR);
      if (!is_array($decoded)) {
          throw new \InvalidArgumentException('Objet JSON attendu.');
      }
       return $decoded;
   }

   public static function now(): string {
       return date('Y-m-d H:i:s');
   }
    /** Convert database values, expressed in GLPI's current connection timezone, to UTC for JSON. */
   public static function utc(?string $date): ?string {
       return $date ? gmdate('Y-m-d H:i:s', strtotime($date)) : null;
   }

    /** Convert pure UTC scheduler instants to GLPI's current connection timezone. */
   public static function fromUtc(?string $date): ?string {
       return $date ? date('Y-m-d H:i:s', strtotime($date . ' UTC')) : null;
   }

}
