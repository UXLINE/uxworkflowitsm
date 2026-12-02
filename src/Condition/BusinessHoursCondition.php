<?php

/**
 * glpiworkflow - src/Condition/BusinessHoursCondition.php
 * Condition : moment courant dans les heures ouvrées d'un calendrier
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Vrai si l'instant courant est une période active du calendrier GLPI choisi.
 * S'appuie sur Calendar::isAWorkingHour() de GLPI.
 *
 * @since 1.2.0
 */
final class BusinessHoursCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'generic';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Dans les heures ouvrées (calendrier)');
   }

   public function getParamFields(): array {
       return [
          'calendars_id' => [
              'label'    => __('Calendrier GLPI'),
              'type'     => 'select',
              'required' => true,
              'options'  => GlpiOptions::fetchCalendars(),
          ],
       ];
   }
}
