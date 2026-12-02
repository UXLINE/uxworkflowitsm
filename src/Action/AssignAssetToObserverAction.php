<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Action/AssignAssetToObserverAction.php
 * Action : Affecter le matériel lié au ticket à l'observateur du ticket
 * ---------------------------------------------------------------------
 *
 * Cas d'usage onboarding :
 *  1. Technicien crée le compte AD → synchro LDAP → user existe dans GLPI
 *  2. Technicien ajoute le nouvel arrivant comme OBSERVATEUR du ticket
 *  3. Technicien passe la tâche à "Fait"
 *  4. Le workflow avance et cette action affecte le matériel à l'observateur
 *
 * Valeurs vérifiées dans CommonITILActor.php :
 *  - REQUESTER = 1, ASSIGN = 2, OBSERVER = 3
 *
 * @since 1.6.2
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Action;

/**
 * Lit l'observateur du ticket (type OBSERVER=3, premier si plusieurs),
 * lit les matériels liés (glpi_items_tickets), met à jour users_id sur l'asset.
 *
 * @since 1.6.2
 */
final class AssignAssetToObserverAction extends AbstractAction
{
    /**
     * @param string               $itemtype
     * @param int                  $items_id
     * @param array<string, mixed> $config
     *
     * @return array{success: bool, data: array<string, mixed>, message?: string}
     *
     * @since 1.6.2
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
                  ['id' => '',                 'name' => __('Tous les matériels liés')],
                  ['id' => 'Computer',         'name' => __('Ordinateur')],
                  ['id' => 'Monitor',          'name' => __('Écran')],
                  ['id' => 'Phone',            'name' => __('Téléphone')],
                  ['id' => 'Peripheral',       'name' => __('Périphérique')],
                  ['id' => 'NetworkEquipment', 'name' => __('Équipement réseau')],
              ],
          ],
       ];
   }

    /** @return string */
   public function getLabel(): string {
       return __('Affecter le matériel au bénéficiaire (observateur)');
   }

    /** @return string */
   public function getIcon(): string {
       return 'fa-user-check';
   }
}
