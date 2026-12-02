<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Action/AssignGroupAction.php
 * Action : Affecter le ticket à un groupe
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Action;

/**
 * Action : Affecter un groupe technicien au ticket.
 *
 * @since 1.0.0
 */
final class AssignGroupAction extends AbstractAction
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
          'groups_id' => [
              'label'    => __('Groupe technicien'),
              'type'     => 'dropdown_group',
              'required' => true,
          ],
       ];
   }

    /** @return string @since 1.0.0 */
   public function getLabel(): string {
       return __('Affecter à un groupe');
   }

    /** @return string @since 1.0.0 */
   public function getIcon(): string {
       return 'fa-users';
   }
}
