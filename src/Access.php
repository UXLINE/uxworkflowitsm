<?php

/** Authorization shared by controllers, workers and native GLPI APIs. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

use CommonDBTM;
use Session;

final class Access
{
   public const TYPES = ['Ticket', 'Problem', 'Change'];
   public const ASSETS = ['Computer', 'Monitor', 'Phone', 'Peripheral', 'NetworkEquipment', 'Printer'];

    /** Require a current authenticated session and plugin permission. */
   public static function right(int $right): void {
      if ((int) Session::getLoginUserID() <= 0 || !Session::haveRight(Workflow::$rightname, $right)) {
          throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('Droits insuffisants.');
      }
   }

    /** Resolve a workflow without disclosing objects outside the active perimeter. */
   public static function workflow(int $id, int $right = READ, bool $reauthenticate = false): Workflow {
       self::right($right);
       $item = new Workflow();
      if (!$item->getFromDB($id) || !self::visible($item->fields)) {
          throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Workflow inaccessible.');
      }
      if ($right !== READ && !empty($item->fields['is_deleted'])) {
          throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Workflow archivé.');
      }
      if ($right !== READ && !Session::haveAccessToEntity((int) $item->fields['entities_id'])) {
          throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('Entité de gestion inaccessible.');
      }
      if ($reauthenticate) {
          $item->check($id, $right);
      }
       return $item;
   }

    /** Restrict management to active entities, including inherited definitions. */
   public static function visible(array $workflow): bool {
       return Session::haveAccessToEntity((int) $workflow['entities_id'], (bool) $workflow['is_recursive']);
   }

    /** A recursive workflow may affect only its own entity tree. */
   public static function covers(array $workflow, int $entity): bool {
      if ((int) $workflow['entities_id'] === $entity) {
          return true;
      }
       return !empty($workflow['is_recursive'])
           && in_array($entity, array_map('intval', getSonsOf('glpi_entities', (int) $workflow['entities_id'])), true);
   }

    /** Instantiate only known ITIL types, then apply native object permissions. */
   public static function target(array $workflow, string $type, int $id, int $right = READ): CommonDBTM {
      if (!in_array($type, self::TYPES, true) || $type !== $workflow['itil_type']) {
          throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('Type de cible incompatible.');
      }
       $item = new $type();
      if (!$item->getFromDB($id) || !empty($item->fields['is_deleted'])
           || !self::covers($workflow, (int) $item->fields['entities_id']) || !$item->can($id, $right)
       ) {
          throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('Objet inaccessible dans le périmètre autorisé.');
      }
       return $item;
   }

    /** Native model reads and execution listings use the same target check as the detail route. */
   public static function canReadExecution(array $workflow, array $execution): bool {
      try {
          self::target($workflow, (string) $execution['itemtype'], (int) $execution['items_id']);
          return true;
      } catch (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {
          return false;
      }
   }

    /** Recheck referenced dropdowns in the target entity at save and execution time. */
   public static function reference(string $type, int $id, int $entity): void {
      if ($id === 0) {
          return;
      }
       $allowed = ['Group', 'TaskTemplate', 'ITILCategory', 'RequestType', 'SolutionType', 'Calendar', 'State'];
      if (!in_array($type, $allowed, true)) {
          throw new \InvalidArgumentException('Référence non autorisée.');
      }
       $item = new $type();
      if (!$item->getFromDB($id) || !empty($item->fields['is_deleted'])) {
          throw new \InvalidArgumentException('Référence absente ou supprimée.');
      }
      if (isset($item->fields['entities_id']) && !self::covers($item->fields + ['is_recursive' => 0], $entity)) {
          throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('Référence située hors de l’entité cible.');
      }
      if (!$item->can($id, READ)) {
          throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('Référence inaccessible.');
      }
   }

    /** Check the stored profile assignments before selecting an entity in the worker session. */
   private static function grantsCover(array $grants, int $entity, bool $recursive): bool {
      foreach ($grants as $grant) {
         if ((int) $grant['id'] === $entity && (!$recursive || !empty($grant['is_recursive']))) {
            return true;
         }
         if (!empty($grant['is_recursive']) && self::covers([
              'entities_id' => $grant['id'],
              'is_recursive' => true,
          ], $entity)) {
             return true;
         }
      }
       return false;
   }

    /** Reload current rights and entity assignments of the publisher, restoring the caller afterwards. */
   public static function asPublisher(array $workflow, callable $operation): mixed {
       $previous = $_SESSION ?? [];
       $user = new \User();
      if (!$user->getFromDB((int) $workflow['publisher_users_id'])
           || empty($user->fields['is_active']) || !empty($user->fields['is_deleted'])
           || (!empty($user->fields['begin_date']) && strtotime($user->fields['begin_date']) > time())
           || (!empty($user->fields['end_date']) && strtotime($user->fields['end_date']) < time())
       ) {
          throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('Compte de publication inactif ou expiré.');
      }
      try {
          $_SESSION = [
              'glpiID' => (int) $user->getID(),
              'glpiname' => (string) $user->fields['name'],
              'glpidefault_entity' => (int) $workflow['entities_id'],
              'glpilanguage' => 'fr_FR',
              'glpi_currenttime' => date('Y-m-d H:i:s'),
              'glpi_use_mode' => Session::NORMAL_MODE,
              'glpigroups' => [],
          ];
          Session::initEntityProfiles((int) $user->getID());
          $profileId = (int) $workflow['publisher_profiles_id'];
          $entity = (int) $workflow['entities_id'];
          $grants = $_SESSION['glpiprofiles'][$profileId]['entities'] ?? [];
          if (!self::grantsCover($grants, $entity, (bool) $workflow['is_recursive'])) {
              throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('Périmètre de publication révoqué.');
          }
          Session::changeProfile($profileId);
          if ((int) ($_SESSION['glpiactiveprofile']['id'] ?? 0) !== (int) $workflow['publisher_profiles_id']
              || !Session::changeActiveEntities((int) $workflow['entities_id'], (bool) $workflow['is_recursive'])
          ) {
              throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('Habilitation de publication révoquée.');
          }
          self::right(UPDATE);
          return $operation();
      } finally {
          $_SESSION = $previous;
      }
   }
}
