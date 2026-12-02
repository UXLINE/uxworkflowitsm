<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/WorkflowProfile.php
 * Gestion des droits du plugin dans la page Profils de GLPI.
 * Modèle : plugin DataInjection (inc/profile.class.php, vérifié en source).
 * Source MO : MO-GLPI-PLUGIN-002 §5.11
 * ---------------------------------------------------------------------
 *
 * @since 1.5.2
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

use CommonGLPI;
use Html;
use Profile;
use Session;

/**
 * Expose les droits du plugin glpiworkflow dans l'interface Profils de GLPI.
 * Hérite de Profile avec $rightname = "profile" (pattern GLPI standard).
 *
 * @since 1.5.2
 */
final class WorkflowProfile extends Profile
{
    /**
     * Liste des droits gérés par ce plugin.
     *
     * @return array<int, array<string, mixed>>
     *
     * @since 1.5.2
     */
   public static function getAllRights(): array {
       return [
          [
              'itemtype' => Workflow::class,
              'label'    => __('Gestion des workflows ITSM'),
              'field'    => Workflow::$rightname,
          ],
       ];
   }

    /**
     * Recharge les droits du plugin dans la session lors d'un changement de profil.
     * Appelé via Hooks::CHANGE_PROFILE.
     *
     * @return void
     *
     * @since 1.5.2
     */
   public static function changeProfile(): void {
      if (isset($_SESSION['glpiactiveprofile'])) {
          $profileId = (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0);
         if ($profileId > 0) {
            $right = \ProfileRight::getProfileRights($profileId, [Workflow::$rightname]);
            $_SESSION['glpiactiveprofile'][Workflow::$rightname] = $right[Workflow::$rightname] ?? 0;
         }
      }
   }

    /**
     * Libellé de l'onglet dans la page Profils de GLPI.
     *
     * @param CommonGLPI $item
     * @param int        $withtemplate
     *
     * @return string
     *
     * @since 1.5.2
     */
   public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
      if ($item instanceof Profile) {
         if ($item->fields['interface'] === 'central') {
            return self::createTabEntry(
                __('Workflows ITSM'),
                0,
                $item::getType(),
                'ti ti-sitemap'
            );
         }
      }
       return '';
   }

    /**
     * Affiche le contenu de l'onglet droits.
     *
     * @param CommonGLPI $item
     * @param int        $tabnum
     * @param int        $withtemplate
     *
     * @return bool
     *
     * @since 1.5.2
     */
   public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
      if ($item instanceof Profile) {
          $profile = new self();
          $profile->showForm((int) $item->fields['id']);
      }
       return true;
   }

    /**
     * Affiche la matrice de droits dans l'onglet Profils.
     *
     * @param int                  $id
     * @param array<string, mixed> $options
     *
     * @return bool
     *
     * @since 1.5.2
     */
   public function showForm($id, array $options = []) {
       $canedit = Session::haveRightsOr(self::$rightname, [CREATE, UPDATE, PURGE]);

       $profile = new Profile();
       $profile->getFromDB($id);

       echo "<div class='firstbloc'>";
      if ($canedit) {
          echo "<form method='post' action='" . $profile->getFormURL() . "'>";
      }

       $profile->displayRightsChoiceMatrix(
           self::getAllRights(),
           [
              'canedit'       => $canedit,
              'default_class' => 'tab_bg_2',
              'title'         => __('Workflows ITSM'),
           ]
       );

      if ($canedit) {
          echo "<div class='center'>";
          echo Html::hidden('id', ['value' => $id]);
          echo Html::submit(_sx('button', 'Save'), ['name' => 'update']);
          echo "</div>";
          Html::closeForm();
      }
       echo "</div>";

       return true;
   }
}
