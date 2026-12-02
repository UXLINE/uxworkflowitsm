<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Action/AssignAssetToRequesterAction.php
 * Action : Affecter le matériel lié au ticket au demandeur du ticket
 * ---------------------------------------------------------------------
 *
 * @since 1.6.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Action;

/**
 * Lit le(s) matériel(s) lié(s) au ticket (glpi_items_tickets),
 * lit le demandeur du ticket (glpi_tickets_users type REQUESTER=1),
 * et affecte chaque matériel à cet utilisateur (champ users_id sur l'asset).
 *
 * Valeurs vérifiées :
 *  - CommonITILActor::REQUESTER = 1
 *  - getTableForItemType() disponible via dbutils-aliases.php
 *
 * @since 1.6.0
 */
final class AssignAssetToRequesterAction extends AbstractAction
{
    /**
     * @param string               $itemtype
     * @param int                  $items_id
     * @param array<string, mixed> $config
     *
     * @return array{success: bool, data: array<string, mixed>, message?: string}
     *
     * @since 1.6.0
     */
   public function execute(string $itemtype, int $items_id, array $config): array {
       return \GlpiPlugin\Glpiworkflow\ActionRunner::execute(static::class, $itemtype, $items_id, $config);
   }

    /** @return array<string, array<string, mixed>> */
   public function getConfigFields(): array {
       return [
          'itemtype_filter' => [
              'label'    => __('Limiter à un type de matériel (vide = tous)'),
              'type'     => 'select',
              'required' => false,
              'options'  => [
                  ['id' => '',                  'name' => __('Tous les matériels liés')],
                  ['id' => 'Computer',          'name' => __('Ordinateur')],
                  ['id' => 'Monitor',           'name' => __('Écran')],
                  ['id' => 'Phone',             'name' => __('Téléphone')],
                  ['id' => 'Peripheral',        'name' => __('Périphérique')],
                  ['id' => 'NetworkEquipment',  'name' => __('Équipement réseau')],
              ],
          ],
       ];
   }

    /** @return string */
   public function getLabel(): string {
       return __('Affecter le matériel au demandeur');
   }

    /** @return string */
   public function getIcon(): string {
       return 'fa-user-tag';
   }
}
