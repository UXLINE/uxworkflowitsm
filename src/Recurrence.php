<?php

/** Civil-time recurrence, stored as UTC instants. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

use DateTimeImmutable;
use DateTimeZone;

final class Recurrence
{
   public static function validate(array $schedule): void {
       $kind = $schedule['kind'] ?? 'none';
      if (!in_array($kind, ['none', 'interval', 'daily', 'weekly', 'monthly'], true)) {
          throw new \InvalidArgumentException('Récurrence inconnue.');
      }
      if (!in_array($schedule['timezone'] ?? 'Europe/Paris', DateTimeZone::listIdentifiers(), true)) {
          throw new \InvalidArgumentException('Fuseau horaire invalide.');
      }
      if ($kind === 'interval' && ((int) ($schedule['minutes'] ?? 0) < 5 || (int) $schedule['minutes'] > 525600)) {
          throw new \InvalidArgumentException('L’intervalle doit être compris entre 5 et 525600 minutes.');
      }
      if (in_array($kind, ['daily', 'weekly', 'monthly'], true)) {
         if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', (string) ($schedule['time'] ?? ''))) {
             throw new \InvalidArgumentException('Heure attendue au format HH:MM.');
         }
      }
      if ($kind === 'weekly' && ((int) ($schedule['weekday'] ?? 0) < 1 || (int) $schedule['weekday'] > 7)) {
          throw new \InvalidArgumentException('Jour de semaine invalide.');
      }
      if ($kind === 'monthly' && ((int) ($schedule['day'] ?? 0) < 1 || (int) $schedule['day'] > 31)) {
          throw new \InvalidArgumentException('Jour du mois invalide.');
      }
      foreach (['start_date', 'end_date'] as $key) {
         if (!empty($schedule[$key])) {
             $date = DateTimeImmutable::createFromFormat('!Y-m-d', $schedule[$key]);
            if (!$date || $date->format('Y-m-d') !== $schedule[$key]) {
               throw new \InvalidArgumentException('Date invalide.');
            }
         }
      }
      if (!empty($schedule['start_date']) && !empty($schedule['end_date'])
           && $schedule['end_date'] < $schedule['start_date']
       ) {
          throw new \InvalidArgumentException('La fin doit suivre le début.');
      }
   }

    /** Missed slots are coalesced; one civil occurrence per day, even across a clock rollback. */
   public static function next(array $schedule, DateTimeImmutable $after): ?string {
       self::validate($schedule);
       $kind = $schedule['kind'] ?? 'none';
      if ($kind === 'none') {
          return null;
      }
       $zone = new DateTimeZone($schedule['timezone'] ?? 'Europe/Paris');
       $local = $after->setTimezone($zone);
      if ($kind === 'interval') {
          $next = $after->modify('+' . (int) $schedule['minutes'] . ' minutes')->setTimezone($zone);
         if (!empty($schedule['start_date']) && $next->format('Y-m-d') < $schedule['start_date']) {
             $next = new DateTimeImmutable($schedule['start_date'] . ' 00:00:00', $zone);
         }
          return self::bounded($schedule, $next);
      }
       [$hour, $minute] = array_map('intval', explode(':', $schedule['time']));
      if (!empty($schedule['start_date']) && $local->format('Y-m-d') < $schedule['start_date']) {
          $local = new DateTimeImmutable($schedule['start_date'] . ' 00:00:00', $zone);
      }
      for ($day = 0; $day < 370; $day++) {
          $candidate = $local->setTime(12, 0)->modify('+' . $day . ' days')->setTime($hour, $minute);
         if ($candidate <= $after) {
             continue;
         }
         if ($kind === 'weekly' && (int) $candidate->format('N') !== (int) $schedule['weekday']) {
             continue;
         }
         if ($kind === 'monthly' && (int) $candidate->format('j') !== (int) $schedule['day']) {
             continue;
         }
          return self::bounded($schedule, $candidate);
      }
       throw new \LogicException('Aucune occurrence calculable.');
   }

   private static function bounded(array $schedule, DateTimeImmutable $next): ?string {
      if (!empty($schedule['end_date']) && $next->format('Y-m-d') > $schedule['end_date']) {
          return null;
      }
       return $next->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
   }
}
