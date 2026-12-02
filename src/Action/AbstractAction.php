<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Action/AbstractAction.php
 * Contrat Strategy pour les actions de workflow
 * Source MO : SPEC-GLPI-WF-001 §6.2
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Action;

/**
 * Contrat Strategy pour toutes les actions de workflow.
 * Chaque action concrète implémente execute(), getConfigFields(), getLabel(), getIcon().
 *
 * @since 1.0.0
 */
abstract class AbstractAction
{
    /**
     * Exécute l'action sur l'objet GLPI cible.
     *
     * @param string               $itemtype  Type GLPI (Ticket, Problem, Change...)
     * @param int                  $items_id  Identifiant de l'objet
     * @param array<string, mixed> $config    Paramètres issus de la colonne config (JSON décodé)
     *
     * @return array{success: bool, data: array<string, mixed>}
     *
     * @since 1.0.0
     */
   abstract public function execute(
        string $itemtype,
        int $items_id,
        array $config
    ): array;

    /**
     * Retourne les champs de configuration affichés dans la tuile designer.
     *
     * @return array<string, array{label: string, type: string, required: bool}>
     *
     * @since 1.0.0
     */
   abstract public function getConfigFields(): array;

    /**
     * Libellé affiché sur la tuile dans le designer.
     *
     * @return string
     *
     * @since 1.0.0
     */
   abstract public function getLabel(): string;

    /**
     * Icône CSS (ex: fa-ticket) affichée sur la tuile.
     *
     * @return string
     *
     * @since 1.0.0
     */
   abstract public function getIcon(): string;
}
