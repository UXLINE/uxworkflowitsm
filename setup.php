<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - setup.php
 * Point d'entrée du plugin GLPI 11
 * Source MO : MO-GLPI-PLUGIN-002 v2.0 §5.1, §5.5
 * Correctifs : v1.0.2 - menu visible, droits profils
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

define('PLUGIN_GLPIWORKFLOW_VERSION', '2.1.2');
define('PLUGIN_GLPIWORKFLOW_MIN_GLPI_VERSION', '11.0.12');
define('PLUGIN_GLPIWORKFLOW_MAX_GLPI_VERSION', '12.0.99');
define('PLUGIN_GLPIWORKFLOW_DIR', __DIR__);

use Glpi\Plugin\Hooks;
use GlpiPlugin\Glpiworkflow\WorkflowProfile;

/**
 * Initialisation du plugin : hooks, menus, droits.
 * Source : MO §5.5.
 *
 * CORRECTIF v1.0.2 :
 * - MENU_TOADD enregistré SANS condition Session::haveRight().
 *   La session peut ne pas encore être initialisée au moment de plugin_init_*().
 *   GLPI 11 appelle getMenuContent() sur la classe pour décider de l'affichage :
 *   c'est là que le droit est vérifié, pas ici.
 * - Suppression du if (Session::haveRight()) qui bloquait l'enregistrement.
 *
 * @since 1.0.0
 */
function plugin_init_glpiworkflow(): void {
    global $PLUGIN_HOOKS;

    // Conformité CSRF (MO §5.3.4)
   if (defined(Hooks::class . '::CSRF_COMPLIANT')) {
       $PLUGIN_HOOKS[Hooks::CSRF_COMPLIANT]['glpiworkflow'] = true;
   }

    // Onglet droits dans la page Profils de GLPI.
    // Mécanisme vérifié dans datainjection/setup.php (ligne 57-59) :
    // Plugin::registerClass() avec addtabon => ['Profile'] dit à GLPI
    // d'appeler getTabNameForItem() de WorkflowProfile lors de l'affichage
    // d'un profil → ajoute l'onglet « Workflows ITSM ».
    \Plugin::registerClass(
        WorkflowProfile::class,
        ['addtabon' => ['Profile']]
    );

    // Recalcul des droits quand l'utilisateur change de profil
    // (pattern vérifié dans datainjection/setup.php ligne 76)
    $PLUGIN_HOOKS[Hooks::CHANGE_PROFILE]['glpiworkflow'] = [
        WorkflowProfile::class,
        'changeProfile',
    ];

    // Hooks déclencheurs sur objets ITIL (MO §5.5)
    $PLUGIN_HOOKS[Hooks::ITEM_ADD]['glpiworkflow'] = [
        'Ticket'  => 'glpiworkflow_on_ticket_add',
        'Problem' => 'glpiworkflow_on_item_add',
        'Change'  => 'glpiworkflow_on_item_add',
    ];

    $PLUGIN_HOOKS[Hooks::ITEM_UPDATE]['glpiworkflow'] = [
        'Ticket'  => 'glpiworkflow_on_ticket_update',
        'Problem' => 'glpiworkflow_on_item_update',
        'Change'  => 'glpiworkflow_on_item_update',
    ];

    // CORRECTIF v1.0.2 : enregistrement SANS condition de droit.
    // getMenuContent() dans Workflow.php vérifie canView() au moment du rendu.
    $PLUGIN_HOOKS[Hooks::MENU_TOADD]['glpiworkflow'] = [
        'plugins' => \GlpiPlugin\Glpiworkflow\Workflow::class,
    ];
}

/**
 * Métadonnées du plugin.
 * Source : MO §5.1.
 *
 * @return array<string, mixed>
 *
 * @since 1.0.0
 */
function plugin_version_glpiworkflow(): array {
    return [
        'name'         => 'GLPI Workflow Manager',
        'version'      => PLUGIN_GLPIWORKFLOW_VERSION,
        'author'       => 'HELPLINE',
        'license'      => 'GPL v2+',
        'csp_compliant' => true,
        'homepage'     => 'https://www.helpline.fr',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_GLPIWORKFLOW_MIN_GLPI_VERSION,
                'max' => PLUGIN_GLPIWORKFLOW_MAX_GLPI_VERSION,
            ],
        ],
    ];
}

/**
 * Vérification des prérequis avant activation.
 *
 * @return bool
 *
 * @since 1.0.0
 */
function plugin_glpiworkflow_check_prerequisites(): bool {
   if (version_compare(GLPI_VERSION, PLUGIN_GLPIWORKFLOW_MIN_GLPI_VERSION, 'lt')) {
       echo 'Ce plugin nécessite GLPI >= ' . PLUGIN_GLPIWORKFLOW_MIN_GLPI_VERSION;
       return false;
   }
    return true;
}

/**
 * Vérification des droits de configuration.
 *
 * @return bool
 *
 * @since 1.0.0
 */
function plugin_glpiworkflow_check_config(): bool {
    return true;
}

// ── Callbacks hooks ────────────────────────────────────────────────────────

/**
 * Déclenche les workflows sur ajout de ticket.
 *
 * @param \Ticket $item
 *
 * @return void
 *
 * @since 1.0.0
 */
function glpiworkflow_on_ticket_add(\Ticket $item): void {
    \GlpiPlugin\Glpiworkflow\WorkflowEngine::triggerForContext(
        \GlpiPlugin\Glpiworkflow\Trigger\TriggerContext::fromItem($item, 'item_add')
    );
}

/**
 * Déclenche les workflows sur ajout d'objet ITIL (Problem, Change).
 *
 * @param \CommonDBTM $item
 *
 * @return void
 *
 * @since 1.0.0
 */
function glpiworkflow_on_item_add(\CommonDBTM $item): void {
    \GlpiPlugin\Glpiworkflow\WorkflowEngine::triggerForContext(
        \GlpiPlugin\Glpiworkflow\Trigger\TriggerContext::fromItem($item, 'item_add')
    );
}

/**
 * Déclenche les workflows sur mise à jour de ticket.
 *
 * @param \Ticket $item
 *
 * @return void
 *
 * @since 1.0.0
 */
function glpiworkflow_on_ticket_update(\Ticket $item): void {
    \GlpiPlugin\Glpiworkflow\WorkflowEngine::triggerForContext(
        \GlpiPlugin\Glpiworkflow\Trigger\TriggerContext::fromItem($item, 'item_update')
    );
}

/**
 * Déclenche les workflows sur mise à jour d'objet ITIL.
 *
 * @param \CommonDBTM $item
 *
 * @return void
 *
 * @since 1.0.0
 */
function glpiworkflow_on_item_update(\CommonDBTM $item): void {
    \GlpiPlugin\Glpiworkflow\WorkflowEngine::triggerForContext(
        \GlpiPlugin\Glpiworkflow\Trigger\TriggerContext::fromItem($item, 'item_update')
    );
}

// Schema upgrades are handled only during plugin install/update.
