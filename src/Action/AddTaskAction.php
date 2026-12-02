<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Action/AddTaskAction.php
 * Action : Ajouter une tâche à un ticket (via modèle de tâche)
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Action;

use GlpiPlugin\Glpiworkflow\Condition\GlpiOptions;

/**
 * Action : Ajouter une tâche sur le ticket cible.
 *
 * Privilégie un modèle de tâche GLPI (TaskTemplate) : en passant
 * _tasktemplates_id à la création, GLPI applique automatiquement le
 * contenu, la catégorie et la durée du modèle (cf. CommonITILTask::prepareInputForAdd).
 * Le contenu peut être surchargé si fourni.
 *
 * @since 1.0.0
 */
final class AddTaskAction extends AbstractAction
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
     * @return array<string, array<string, mixed>>
     *
     * @since 1.0.0
     */
   public function getConfigFields(): array {
       return [
          'tasktemplates_id' => [
              'label'    => __('Modèle de tâche'),
              'type'     => 'select',
              'required' => false,
              'options'  => GlpiOptions::taskTemplates(),
          ],
          'content' => [
              'label'    => __('Contenu (surcharge le modèle, optionnel)'),
              'type'     => 'textarea',
              'required' => false,
          ],
          'state' => [
              'label'    => __('Statut de la tâche'),
              'type'     => 'select',
              'required' => false,
              'options'  => GlpiOptions::taskStates(),
          ],
          'group_source' => [
              'label'    => __('Groupe assigné à la tâche'),
              'type'     => 'select',
              'required' => false,
              'options'  => array_merge(
                  [['id' => '__assigned__', 'name' => __('→ Groupe attribué du ticket (dynamique)')]],
                  GlpiOptions::groups()
              ),
          ],
       ];
   }

    /** @return string @since 1.0.0 */
   public function getLabel(): string {
       return __('Ajouter une tâche');
   }

    /** @return string @since 1.0.0 */
   public function getIcon(): string {
       return 'fa-tasks';
   }
}
