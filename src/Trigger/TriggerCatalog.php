<?php

/**
 * glpiworkflow - src/Trigger/TriggerCatalog.php
 * Catalogue des événements, politiques, champs et opérateurs de déclenchement.
 *
 * @since 1.8.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Trigger;

use GlpiPlugin\Glpiworkflow\Condition\GlpiOptions;

/**
 * Centralise le contrat fonctionnel des déclencheurs.
 *
 * @since 1.8.0
 */
final class TriggerCatalog
{
   public const EVENT_ADD = 'item_add';
   public const EVENT_UPDATE = 'item_update';
   public const EVENT_ADD_OR_UPDATE = 'item_add_or_update';

   public const POLICY_ONCE_PER_OBJECT = 'once_per_object';
   public const POLICY_ONCE_PER_TRANSITION = 'once_per_transition';
   public const POLICY_ON_MATCHING_EVENT = 'on_matching_event';

   public const OP_EQUALS = 'equals';
   public const OP_NOT_EQUALS = 'not_equals';
   public const OP_GREATER_THAN = 'greater_than';
   public const OP_GREATER_OR_EQUAL = 'greater_or_equal';
   public const OP_LESS_THAN = 'less_than';
   public const OP_LESS_OR_EQUAL = 'less_or_equal';
   public const OP_BECOMES = 'becomes';

    /** @var array<string, string> */
   private const TABLES = [
        'Ticket' => 'glpi_tickets',
        'Problem' => 'glpi_problems',
        'Change' => 'glpi_changes',
    ];

    /** @var array<int, string> */
   private const KNOWN_FIELDS = [
        'status',
        'type',
        'urgency',
        'impact',
        'priority',
        'itilcategories_id',
        'entities_id',
    ];

    /**
     * @return array<int, string>
     *
     * @since 1.8.0
     */
   public static function getKnownFieldNames(): array {
       return self::KNOWN_FIELDS;
   }

    /**
     * @param string $itemtype
     *
     * @return bool
     *
     * @since 1.8.0
     */
   public static function supportsItemtype(string $itemtype): bool {
       return array_key_exists($itemtype, self::TABLES);
   }

    /**
     * @return array<int, array{id: string, name: string}>
     *
     * @since 1.8.0
     */
   public static function getEvents(): array {
       return [
          ['id' => self::EVENT_ADD, 'name' => __('Création de l’objet')],
          ['id' => self::EVENT_UPDATE, 'name' => __('Modification de l’objet')],
          ['id' => self::EVENT_ADD_OR_UPDATE, 'name' => __('Création ou modification de l’objet')],
       ];
   }

    /**
     * @return array<int, array{id: string, name: string, description: string}>
     *
     * @since 1.8.0
     */
   public static function getPolicies(): array {
       return [
          [
              'id' => self::POLICY_ONCE_PER_OBJECT,
              'name' => __('Une seule fois par objet'),
              'description' => __('Une exécution au maximum pour ce workflow et cet objet.'),
          ],
          [
              'id' => self::POLICY_ONCE_PER_TRANSITION,
              'name' => __('Une fois par transition'),
              'description' => __('Une nouvelle exécution lorsque le critère de transition redevient vrai.'),
          ],
          [
              'id' => self::POLICY_ON_MATCHING_EVENT,
              'name' => __('À chaque événement correspondant'),
              'description' => __('Une exécution à chaque événement qui satisfait les critères.'),
          ],
       ];
   }

    /**
     * @return array<int, array{id: string, name: string}>
     *
     * @since 1.8.0
     */
   public static function getOperators(): array {
       return [
          ['id' => self::OP_EQUALS, 'name' => __('est')],
          ['id' => self::OP_NOT_EQUALS, 'name' => __('n’est pas')],
          ['id' => self::OP_GREATER_THAN, 'name' => __('est supérieur à')],
          ['id' => self::OP_GREATER_OR_EQUAL, 'name' => __('est supérieur ou égal à')],
          ['id' => self::OP_LESS_THAN, 'name' => __('est inférieur à')],
          ['id' => self::OP_LESS_OR_EQUAL, 'name' => __('est inférieur ou égal à')],
          ['id' => self::OP_BECOMES, 'name' => __('devient')],
       ];
   }

    /**
     * Retourne les champs réellement présents dans la table de l'objet ITIL.
     *
     * @param string $itemtype
     *
     * @return array<int, array<string, mixed>>
     *
     * @since 1.8.0
     */
   public static function getFields(string $itemtype): array {
       global $DB;

       $table = self::TABLES[$itemtype] ?? '';
      if ($table === '' || !$DB->tableExists($table)) {
          return [];
      }

       $definitions = self::getFieldDefinitions();
       $fields = [];

      foreach (self::KNOWN_FIELDS as $field) {
         if ($field === 'type' && $itemtype !== 'Ticket') {
             continue;
         }
         if (!$DB->fieldExists($table, $field)) {
             continue;
         }

          $definition = $definitions[$field];
          $definition['id'] = $field;
          $fields[] = $definition;
      }

       return $fields;
   }

    /**
     * @param string $itemtype
     * @param string $field
     *
     * @return bool
     *
     * @since 1.8.0
     */
   public static function supportsField(string $itemtype, string $field): bool {
      foreach (self::getFields($itemtype) as $definition) {
         if (($definition['id'] ?? '') === $field) {
            return true;
         }
      }
       return false;
   }

    /**
     * @param string $event
     * @param string $actualEvent
     *
     * @return bool
     *
     * @since 1.8.0
     */
   public static function eventMatches(string $event, string $actualEvent): bool {
      if ($event === self::EVENT_ADD_OR_UPDATE) {
          return in_array($actualEvent, [self::EVENT_ADD, self::EVENT_UPDATE], true);
      }

       return $event === $actualEvent;
   }

    /**
     * @return array<string, array<string, mixed>>
     *
     * @since 1.8.0
     */
   private static function getFieldDefinitions(): array {
       return [
          'status' => [
              'name' => __('Statut'),
              'type' => 'select',
              'options' => GlpiOptions::itilStatuses(),
              'operators' => [self::OP_EQUALS, self::OP_NOT_EQUALS, self::OP_BECOMES],
          ],
          'type' => [
              'name' => __('Type'),
              'type' => 'select',
              'options' => GlpiOptions::ticketTypes(),
              'operators' => [self::OP_EQUALS, self::OP_NOT_EQUALS, self::OP_BECOMES],
          ],
          'urgency' => [
              'name' => __('Urgence'),
              'type' => 'select',
              'options' => GlpiOptions::levels(),
              'operators' => self::numericOperators(),
          ],
          'impact' => [
              'name' => __('Impact'),
              'type' => 'select',
              'options' => GlpiOptions::levels(),
              'operators' => self::numericOperators(),
          ],
          'priority' => [
              'name' => __('Priorité'),
              'type' => 'select',
              'options' => GlpiOptions::priorities(),
              'operators' => self::numericOperators(),
          ],
          'itilcategories_id' => [
              'name' => __('Catégorie ITIL'),
              'type' => 'select',
              'options' => GlpiOptions::itilCategories(),
              'operators' => [self::OP_EQUALS, self::OP_NOT_EQUALS, self::OP_BECOMES],
          ],
          'entities_id' => [
              'name' => __('Entité'),
              'type' => 'select',
              'options' => self::getEntities(),
              'operators' => [self::OP_EQUALS, self::OP_NOT_EQUALS, self::OP_BECOMES],
          ],
       ];
   }

    /**
     * @return array<int, string>
     *
     * @since 1.8.0
     */
   private static function numericOperators(): array {
       return [
          self::OP_EQUALS,
          self::OP_NOT_EQUALS,
          self::OP_GREATER_THAN,
          self::OP_GREATER_OR_EQUAL,
          self::OP_LESS_THAN,
          self::OP_LESS_OR_EQUAL,
          self::OP_BECOMES,
       ];
   }

    /**
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.8.0
     */
   private static function getEntities(): array {
       global $DB;

      if (!$DB->tableExists('glpi_entities')) {
          return [];
      }

       $iterator = $DB->request([
          'SELECT' => ['id', 'completename'],
          'FROM' => 'glpi_entities',
          'ORDER' => 'completename ASC',
       ]);

       $entities = [];
      foreach ($iterator as $row) {
          $entities[] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['completename'],
          ];
      }

       return $entities;
   }
}
