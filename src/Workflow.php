<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Workflow.php
 * Objet métier principal - CommonDBTM
 * Source MO : MO-GLPI-PLUGIN-002 v2.0 §5.3.1, §5.3.2, §5.10
 * ---------------------------------------------------------------------
 *
 * IMPORTANT - Compatibilité des signatures (voir CHANGELOG v1.0.5) :
 * Les méthodes qui redéfinissent une méthode du noyau GLPI
 * (CommonGLPI/CommonDBTM) NE doivent PAS être typées : le noyau GLPI
 * déclare ces méthodes sans typage d'argument ni de retour. Ajouter un
 * type casse la compatibilité de signature → Fatal Compile Error.
 * Le typage strict ne s'applique qu'aux méthodes PROPRES au plugin.
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

use CronTask;
use Session;

/**
 * Objet Workflow : représente un workflow ITSM configurable.
 *
 * @since 1.0.0
 */
class Workflow extends \GlpiPlugin\Glpiworkflow\Compat\WorkflowBase
{
    use ManagedRecord;



   public static function webPath(): string {
       global $CFG_GLPI;
       return ($CFG_GLPI['root_doc'] ?? '') . '/plugins/glpiworkflow';
   }

    /**
     * Libellé de l'objet (singulier/pluriel).
     * Redéfinit CommonGLPI::getTypeName($nb = 0) - signature non typée.
     *
     * @since 1.0.0
     */
   public static function getTypeName($nb = 0) {
       return _n('Workflow', 'Workflows', $nb);
   }

    /**
     * Nom affiché dans le menu GLPI.
     * Redéfinit CommonGLPI::getMenuName() - signature non typée.
     *
     * @since 1.0.0
     */
   public static function getMenuName() {
       return __('Workflows ITSM');
   }

    /**
     * Icône du menu.
     * Redéfinit CommonGLPI::getIcon() - signature non typée.
     *
     * @since 1.0.0
     */
   public static function getIcon() {
       return 'fas fa-project-diagram';
   }

    /**
     * URL de liste - pointe vers le contrôleur Symfony.
     * Redéfinit CommonGLPI::getSearchURL($full = true) - signature non typée.
     *
     * @since 1.0.0
     */
   public static function getSearchURL($full = true) {
       return self::webPath() . '/Workflow';
   }

    /**
     * URL de formulaire - pointe vers le contrôleur Symfony.
     * Redéfinit CommonGLPI::getFormURL($full = true) - signature non typée.
     *
     * @since 1.0.0
     */
   public static function getFormURL($full = true) {
       return self::webPath() . '/Workflow/Form';
   }

    /**
     * Contenu du menu GLPI - construit l'entrée complète avec liens.
     * Redéfinit CommonGLPI::getMenuContent() - signature non typée.
     * Sans cette méthode, MENU_TOADD est ignoré par GLPI 11.
     *
     * @since 1.0.0
     */
   public static function getMenuContent() {
      if (!static::canView()) {
          return false;
      }

       $search = static::getSearchURL(false);
       $form   = static::getFormURL(false);

       $menu = [
          'title' => static::getMenuName(),
          'page'  => $search,
          'icon'  => static::getIcon(),
          'links' => [
              'search' => $search,
          ],
       ];

       if (static::canCreate()) {
           $menu['links']['add'] = $form;
       }

       return $menu;
   }

    /**
     * Nom de la table BDD.
     * Redéfinit CommonDBTM::getTable($classname = null) - signature non typée.
     * Convention : glpi_plugin_{nom}_{objets_pluriel} (MO §5.4.1).
     *
     * @since 1.0.0
     */
   public static function getTable($classname = null) {
       return 'glpi_plugin_glpiworkflow_workflows';
   }

    /**
     * Définition des onglets de l'objet.
     * Redéfinit CommonGLPI::defineTabs($options = []) - signature non typée.
     *
     * @since 1.0.0
     */
   public function defineTabs($options = []) {
       $ary = [];
       $this->addDefaultFormTab($ary);
       $this->addStandardTab(WorkflowStep::class, $ary, $options);
       $this->addStandardTab(WorkflowSchedule::class, $ary, $options);
       $this->addStandardTab(WorkflowExecution::class, $ary, $options);
       return $ary;
   }

    /**
     * Affichage du formulaire (Twig). Source : MO §5.3.3.
     * Redéfinit CommonDBTM::showForm($ID, $options = []) - signature non typée.
     *
     * @since 1.0.0
     */
   public function showForm($ID, array $options = []) {
       $this->initForm($ID, $options);
       \Glpi\Application\View\TemplateRenderer::getInstance()->display(
           '@glpiworkflow/workflow/form.html.twig',
           [
              'designer_url' => $ID > 0
                  ? self::webPath() . '/Workflow/Designer/' . (int) $ID
                  : self::getFormURL(),
           ]
       );
       return true;
   }

    /**
     * Action planifiée : exécution des workflows actifs.
     * Méthode PROPRE au plugin (n'override rien) → typage autorisé.
     * Source : MO §5.10.
     *
     * @param CronTask $task
     *
     * @return int 0=nothing | 1=done | -1=error
     *
     * @since 1.0.0
     */
   public static function cronExecuteScheduledWorkflows(CronTask $task): int {
       $count = Scheduler::tick();

      if ($count > 0) {
          $task->addVolume($count);
          return 1;
      }
       return 0;
   }

    /**
     * Informations pour le CronTask.
     * Redéfinit CommonDBTM::cronInfo($name) - signature non typée.
     * Source : MO §5.10.
     *
     * @since 1.0.0
     */
   public static function cronInfo($name) {
      switch ($name) {
         case 'resumePendingWorkflows':
              return ['description' => __('Reprise des workflows en attente (re-évaluation des conditions)')];
         case 'executeScheduledWorkflows':
         default:
              return ['description' => __('Execute scheduled GLPI workflows')];
      }
   }

    /**
     * Vérification du droit de lecture.
     * Redéfinit CommonGLPI::canView(): bool - le parent impose le type bool.
     * Session::haveRight() retourne un int (masque de bits) → cast (bool)
     * obligatoire sous declare(strict_types=1). Voir CHANGELOG v1.0.8.
     *
     * @since 1.0.0
     */
   public static function canView(): bool {
       return (bool) Session::haveRight(self::$rightname, READ);
   }

    /**
     * Vérification du droit de création.
     * Redéfinit CommonGLPI::canCreate(): bool - le parent impose le type bool.
     * Cast (bool) obligatoire (Session::haveRight retourne un int).
     *
     * @since 1.0.0
     */
   public static function canCreate(): bool {
       return (bool) Session::haveRight(self::$rightname, CREATE);
   }

    /**
     * CronTask : reprend les workflows persistants en attente.
     *
     * @param CronTask $task
     *
     * @return int  >0 si des éléments ont été traités, 0 sinon
     *
     * @since 1.4.0
     */
   public static function cronResumePendingWorkflows(CronTask $task): int {
       $engine = new WorkflowEngine();
       $count  = $engine->cronResumePending();

      if ($count > 0) {
          $task->addVolume($count);
          return 1;
      }
       return 0;
   }
}
