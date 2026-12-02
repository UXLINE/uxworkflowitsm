<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Condition/GlpiOptions.php
 * Fournisseur d'options réelles GLPI pour les listes déroulantes
 * Source MO : MO-GLPI-PLUGIN-002 §5.4.4 (DBmysqlIterator obligatoire)
 * ---------------------------------------------------------------------
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Centralise les listes d'options GLPI (statuts, états, catégories...).
 * Valeurs vérifiées dans le code source GLPI 11 :
 *  - Statuts ITIL : CommonITILObject INCOMING=1..CLOSED=6
 *  - Validation   : CommonITILValidation NONE=1, WAITING=2, ACCEPTED=3, REFUSED=4
 *  - Tâches       : Planning INFO=0, TODO=1, DONE=2 (vérifié Planning.php ligne 83-85)
 *  - Type ticket  : Ticket INCIDENT_TYPE=1, DEMAND_TYPE=2
 *
 * @since 1.2.0
 */
final class GlpiOptions
{
    /**
     * Statuts d'un objet ITIL.
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.2.0
     */
   public static function itilStatuses(): array {
       return [
          ['id' => 1, 'name' => __('Nouveau')],
          ['id' => 2, 'name' => __('En cours (attribué)')],
          ['id' => 3, 'name' => __('En cours (planifié)')],
          ['id' => 4, 'name' => __('En attente')],
          ['id' => 5, 'name' => __('Résolu')],
          ['id' => 6, 'name' => __('Clos')],
       ];
   }

    /**
     * Statuts d'une tâche (Planning).
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.2.0
     */
   public static function taskStates(): array {
       // Valeurs vérifiées dans Planning.php de votre GLPI 11 :
       // INFO = 0, TODO = 1, DONE = 2
       return [
          ['id' => 0, 'name' => __('Information')],
          ['id' => 1, 'name' => __('À faire')],
          ['id' => 2, 'name' => __('Fait')],
       ];
   }

    /**
     * Statuts de validation/approbation.
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.2.0
     */
   public static function validationStatuses(): array {
       return [
          ['id' => 1, 'name' => __('Aucune')],
          ['id' => 2, 'name' => __('En attente')],
          ['id' => 3, 'name' => __('Acceptée')],
          ['id' => 4, 'name' => __('Refusée')],
       ];
   }

    /**
     * Types de ticket.
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.2.0
     */
   public static function ticketTypes(): array {
       return [
          ['id' => 1, 'name' => __('Incident')],
          ['id' => 2, 'name' => __('Demande')],
       ];
   }

    /**
     * Niveaux (urgence / impact : 1=Très bas .. 5=Très haut).
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.2.0
     */
   public static function levels(): array {
       return [
          ['id' => 1, 'name' => __('Très bas')],
          ['id' => 2, 'name' => __('Bas')],
          ['id' => 3, 'name' => __('Moyen')],
          ['id' => 4, 'name' => __('Haut')],
          ['id' => 5, 'name' => __('Très haut')],
       ];
   }

    /**
     * Niveaux de priorité (1..6).
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.2.0
     */
   public static function priorities(): array {
       return [
          ['id' => 1, 'name' => __('Très basse')],
          ['id' => 2, 'name' => __('Basse')],
          ['id' => 3, 'name' => __('Moyenne')],
          ['id' => 4, 'name' => __('Haute')],
          ['id' => 5, 'name' => __('Très haute')],
          ['id' => 6, 'name' => __('Majeure')],
       ];
   }

    /**
     * Catégories ITIL (table réelle).
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.2.0
     */
   public static function itilCategories(): array {
       return self::fetch('glpi_itilcategories', 'completename');
   }

    /**
     * États de matériel de parc (table réelle glpi_states).
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.2.0
     */
   public static function assetStates(): array {
       return self::fetch('glpi_states', 'completename');
   }

    /**
     * Catégories de base de connaissance.
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.2.0
     */
   public static function kbCategories(): array {
       return self::fetch('glpi_knowbaseitemcategories', 'completename');
   }

    /**
     * Calendriers GLPI.
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.2.0
     */
   public static function fetchCalendars(): array {
       return self::fetch('glpi_calendars', 'name');
   }

    /**
     * Modèles de tâches (glpi_tasktemplates).
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.4.0
     */
   public static function taskTemplates(): array {
       return self::fetch('glpi_tasktemplates', 'name');
   }

    /**
     * Groupes (glpi_groups).
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.4.0
     */
   public static function groups(): array {
       return self::fetch('glpi_groups', 'completename');
   }

    /**
     * Retourne l'ID du premier groupe ATTRIBUÉ à un ticket.
     * Type ASSIGN = 2 dans glpi_groups_tickets (CommonITILActor::ASSIGN).
     *
     * @param int $ticketId
     *
     * @return int  ID du groupe, ou 0 si aucun
     *
     * @since 1.5.0
     */
   public static function assignedGroupOfTicket(int $ticketId): int {
       global $DB;

      if (!$DB->tableExists('glpi_groups_tickets')) {
          return 0;
      }

       $iterator = $DB->request([
          'SELECT' => ['groups_id'],
          'FROM'   => 'glpi_groups_tickets',
          'WHERE'  => ['tickets_id' => $ticketId, 'type' => 2],
          'ORDER'  => 'id ASC',
          'LIMIT'  => 1,
       ]);

      foreach ($iterator as $row) {
          return (int) $row['groups_id'];
      }
       return 0;
   }

    /**
     * Helper générique : liste {id, name} depuis une table GLPI.
     * DBmysqlIterator obligatoire (MO §5.4.4).
     *
     * @param string $table
     * @param string $nameField
     *
     * @return array<int, array{id: int, name: string}>
     *
     * @since 1.2.0
     */
   public static function fetch(string $table, string $nameField): array {
       global $DB;

      if (!$DB->tableExists($table)) {
          return [];
      }

       $query = [
          'SELECT' => ['id', $nameField],
          'FROM'   => $table,
          'ORDER'  => $nameField . ' ASC',
          'LIMIT' => 500,
          'WHERE' => [],
       ];

       // Les intitulés GLPI peuvent être désactivés. Ne proposer que les
       // entrées actives lorsque la table expose le champ is_active.
       if ($DB->fieldExists($table, 'is_active')) {
           $query['WHERE']['is_active'] = 1;
       }

       if ($DB->fieldExists($table, 'entities_id')) {
           $query['WHERE'] += getEntitiesRestrictCriteria(
               $table,
               'entities_id',
               '',
               $DB->fieldExists($table, 'is_recursive')
           );
       }
       if ($DB->fieldExists($table, 'is_deleted')) {
           $query['WHERE']['is_deleted'] = 0;
       }
       $iterator = $DB->request($query);

       $out = [];
       foreach ($iterator as $row) {
           $out[] = ['id' => (int) $row['id'], 'name' => (string) $row[$nameField]];
       }
       return $out;
   }
}
