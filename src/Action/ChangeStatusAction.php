<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Action/ChangeStatusAction.php
 * Action : Passer le ticket en statut 'En cours affecté'
 * Source MO : SPEC-GLPI-WF-001 §6.3
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Action;

/**
 * Action : Passer le ticket au statut 'En cours affecté' (Ticket::ASSIGNED = 2).
 * Optionnellement affecter un groupe. Source : SPEC §6.3.
 *
 * @since 1.0.0
 */
final class ChangeStatusAction extends AbstractAction
{
    /**
     * @param string               $itemtype
     * @param int                  $items_id
     * @param array<string, mixed> $config
     *
     * @return array{success: bool, data: array<string, mixed>}
     *
     * @since 1.0.0
     */
   public function execute(string $itemtype, int $items_id, array $config): array {
       return \GlpiPlugin\Glpiworkflow\ActionRunner::execute(static::class, $itemtype, $items_id, $config);
   }

    /**
     * @return array<string, array{label: string, type: string, required: bool}>
     *
     * @since 1.0.0
     */
   public function getConfigFields(): array {
       return [
          'status' => [
              'label'    => __('Nouveau statut'),
              'type'     => 'dropdown_ticket_status',
              'required' => true,
          ],
          'groups_id' => [
              'label'    => __('Affecter au groupe'),
              'type'     => 'dropdown_group',
              'required' => false,
          ],
       ];
   }

    /** @return string @since 1.0.0 */
   public function getLabel(): string {
       return __('Changer le statut du ticket');
   }

    /** @return string @since 1.0.0 */
   public function getIcon(): string {
       return 'fa-exchange-alt';
   }
}
