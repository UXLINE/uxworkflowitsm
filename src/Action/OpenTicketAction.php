<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Action/OpenTicketAction.php
 * Action : Ouvrir un ticket demande
 * Source MO : SPEC-GLPI-WF-001 §3
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Action;

/**
 * Action : Créer un nouveau ticket de type Demande.
 *
 * @since 1.0.0
 */
final class OpenTicketAction extends AbstractAction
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
          'name' => [
              'label'    => __('Titre du ticket'),
              'type'     => 'text',
              'required' => true,
          ],
          'content' => [
              'label'    => __('Description'),
              'type'     => 'textarea',
              'required' => false,
          ],
       ];
   }

    /** @return string @since 1.0.0 */
   public function getLabel(): string {
       return __('Ouvrir un ticket demande');
   }

    /** @return string @since 1.0.0 */
   public function getIcon(): string {
       return 'fa-ticket';
   }
}
