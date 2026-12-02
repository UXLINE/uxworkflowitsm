<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Action/AddFollowupAction.php
 * Action : Ajouter un suivi à un ticket
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Action;

/**
 * Action : Ajouter un suivi (ITILFollowup) sur l'objet ITIL cible.
 *
 * @since 1.0.0
 */
final class AddFollowupAction extends AbstractAction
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
          'content' => [
              'label'    => __('Contenu du suivi'),
              'type'     => 'textarea',
              'required' => true,
          ],
          'is_private' => [
              'label'    => __('Suivi privé'),
              'type'     => 'checkbox',
              'required' => false,
          ],
          'requesttypes_id' => [
              'label'    => __('Source de la demande'),
              'type'     => 'dropdown_requesttype',
              'required' => false,
          ],
       ];
   }

    /** @return string @since 1.0.0 */
   public function getLabel(): string {
       return __('Ajouter un suivi');
   }

    /** @return string @since 1.0.0 */
   public function getIcon(): string {
       return 'fa-comment';
   }
}
