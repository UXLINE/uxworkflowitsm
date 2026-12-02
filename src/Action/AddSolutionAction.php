<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Action/AddSolutionAction.php
 * Action : Ajouter une solution + résolution du ticket
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Action;

/**
 * Action : Ajouter une solution et passer le ticket en résolu.
 *
 * @since 1.0.0
 */
final class AddSolutionAction extends AbstractAction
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
              'label'    => __('Contenu de la solution'),
              'type'     => 'textarea',
              'required' => true,
          ],
          'solutiontypes_id' => [
              'label'    => __('Type de solution'),
              'type'     => 'dropdown_solutiontype',
              'required' => false,
          ],
       ];
   }

    /** @return string @since 1.0.0 */
   public function getLabel(): string {
       return __('Ajouter une solution et résoudre');
   }

    /** @return string @since 1.0.0 */
   public function getIcon(): string {
       return 'fa-check-circle';
   }
}
