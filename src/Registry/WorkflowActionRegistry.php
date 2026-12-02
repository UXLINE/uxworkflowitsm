<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Registry/WorkflowActionRegistry.php
 * Registre des actions disponibles (Pattern Registry)
 * Source MO : SPEC-GLPI-WF-001 §5.1
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Registry;

use GlpiPlugin\Glpiworkflow\Action\AbstractAction;
use GlpiPlugin\Glpiworkflow\Action\AddFollowupAction;
use GlpiPlugin\Glpiworkflow\Action\AddSolutionAction;
use GlpiPlugin\Glpiworkflow\Action\AddTaskAction;
use GlpiPlugin\Glpiworkflow\Action\AssignAssetToObserverAction;
use GlpiPlugin\Glpiworkflow\Action\AssignAssetToRequesterAction;
use GlpiPlugin\Glpiworkflow\Action\AssignGroupAction;
use GlpiPlugin\Glpiworkflow\Action\ChangeStatusAction;
use GlpiPlugin\Glpiworkflow\Action\OpenTicketAction;

/**
 * Catalogue des actions disponibles dans le designer.
 * Extensible sans modification du noyau - Source : SPEC §5.1 Pattern Registry.
 *
 * @since 1.0.0
 */
final class WorkflowActionRegistry
{
    /** @var array<string, AbstractAction> */
   private array $actions = [];

    /**
     * Construit le registre avec les actions natives du plugin.
     *
     * @since 1.0.0
     */
   public function __construct() {
      foreach (self::allClasses() as $class) {
          $this->register(self::instantiate($class));
      }
   }

    /**
     * Liste exhaustive des classes d'actions (FQCN).
     *
     * @return array<int, class-string<AbstractAction>>
     *
     * @since 1.2.0
     */
    /**
     * Instancie uniquement les actions explicitement autoris?es par le registre.
     */
   private static function instantiate(string $class): AbstractAction {
       return match ($class) {
           OpenTicketAction::class => new OpenTicketAction(),
           AddTaskAction::class => new AddTaskAction(),
           AddFollowupAction::class => new AddFollowupAction(),
           AddSolutionAction::class => new AddSolutionAction(),
           ChangeStatusAction::class => new ChangeStatusAction(),
           AssignGroupAction::class => new AssignGroupAction(),
           AssignAssetToRequesterAction::class => new AssignAssetToRequesterAction(),
           AssignAssetToObserverAction::class => new AssignAssetToObserverAction(),
           default => throw new \InvalidArgumentException(
               sprintf('Action de workflow non autoris?e : %s', $class)
           ),
       };
   }
   public static function allClasses(): array {
       return [
          OpenTicketAction::class,
          AddTaskAction::class,
          AddFollowupAction::class,
          AddSolutionAction::class,
          ChangeStatusAction::class,
          AssignGroupAction::class,
          AssignAssetToRequesterAction::class,
          AssignAssetToObserverAction::class,
       ];
   }

    /**
     * Enregistre une action dans le catalogue.
     *
     * @param AbstractAction $action
     *
     * @return void
     *
     * @since 1.0.0
     */
   public function register(AbstractAction $action): void {
       $this->actions[get_class($action)] = $action;
   }

    /**
     * Récupère une action par son FQCN.
     * Valide le FQCN contre le registre - pas d'instanciation sur entrée brute.
     *
     * @param string $fqcn
     *
     * @return AbstractAction|null
     *
     * @since 1.0.0
     */
   public function get(string $fqcn): ?AbstractAction {
       return $this->actions[$fqcn] ?? null;
   }

    /**
     * Retourne les actions pour l'API/le designer.
     *
     * @param bool $onlyActive  true = uniquement actives (designer), false = toutes (catalogue)
     *
     * @return array<int, array<string, mixed>>
     *
     * @since 1.0.0
     */
   public function toArray(bool $onlyActive = true): array {
       $activeMap = \GlpiPlugin\Glpiworkflow\WorkflowCatalog::getActiveMap('action');

       $result = [];
      foreach ($this->actions as $fqcn => $action) {
          $isActive = $activeMap[$fqcn] ?? true;
         if ($onlyActive && !$isActive) {
            continue;
         }
          $result[] = [
            'class'         => $fqcn,
            'label'         => $action->getLabel(),
            'icon'          => $action->getIcon(),
            'config_fields' => $action->getConfigFields(),
            'is_active'     => $isActive,
          ];
      }
       return $result;
   }
}
