<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Registry/WorkflowConditionRegistry.php
 * Registre des conditions disponibles (lit le catalogue activable)
 * Source MO : SPEC-GLPI-WF-001 §5.1
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Registry;

use GlpiPlugin\Glpiworkflow\Condition\AbstractCondition;
use GlpiPlugin\Glpiworkflow\Condition\AllPreviousStepsDoneCondition;
use GlpiPlugin\Glpiworkflow\Condition\AssetLinkedCondition;
// Parc
use GlpiPlugin\Glpiworkflow\Condition\AssetStateCondition;
use GlpiPlugin\Glpiworkflow\Condition\AssetUnderWarrantyCondition;
use GlpiPlugin\Glpiworkflow\Condition\AttachmentAddedCondition;
use GlpiPlugin\Glpiworkflow\Condition\BusinessHoursCondition;
use GlpiPlugin\Glpiworkflow\Condition\CategoryCreatedCondition;
// Générique / transverse
use GlpiPlugin\Glpiworkflow\Condition\FieldComparisonCondition;
use GlpiPlugin\Glpiworkflow\Condition\FollowupCountCondition;
// Base de connaissance
use GlpiPlugin\Glpiworkflow\Condition\KbArticleLinkedCondition;
use GlpiPlugin\Glpiworkflow\Condition\KbCategoryCondition;
use GlpiPlugin\Glpiworkflow\Condition\KbPublishedCondition;
use GlpiPlugin\Glpiworkflow\Condition\KbRecentlyRevisedCondition;
use GlpiPlugin\Glpiworkflow\Condition\MajorIncidentCondition;
// Demandes de service
use GlpiPlugin\Glpiworkflow\Condition\PreviousStepResolvedCondition;
use GlpiPlugin\Glpiworkflow\Condition\PreviousWorkflowTaskDoneCondition;
// Incidents
use GlpiPlugin\Glpiworkflow\Condition\PriorityAtLeastCondition;
use GlpiPlugin\Glpiworkflow\Condition\ReopenedCondition;
use GlpiPlugin\Glpiworkflow\Condition\RequesterRepliedCondition;
use GlpiPlugin\Glpiworkflow\Condition\SlaAboutToBreachCondition;
use GlpiPlugin\Glpiworkflow\Condition\SlaBreachedCondition;
use GlpiPlugin\Glpiworkflow\Condition\TaskStatusCondition;
use GlpiPlugin\Glpiworkflow\Condition\TicketOpenedSinceCondition;
use GlpiPlugin\Glpiworkflow\Condition\TicketPendingSinceCondition;
use GlpiPlugin\Glpiworkflow\Condition\TimeWindowCondition;
use GlpiPlugin\Glpiworkflow\Condition\ValidationAcceptedCondition;
use GlpiPlugin\Glpiworkflow\Condition\ValidationPendingCondition;
use GlpiPlugin\Glpiworkflow\Condition\ValidationRefusedCondition;
use GlpiPlugin\Glpiworkflow\Condition\WarrantyExpiringCondition;
use GlpiPlugin\Glpiworkflow\WorkflowCatalog;

/**
 * Catalogue des conditions. La liste complète est enregistrée ici ;
 * l'activation/désactivation est gérée en base via WorkflowCatalog.
 *
 * @since 1.0.0
 */
final class WorkflowConditionRegistry
{
    /** @var array<string, AbstractCondition> */
   private array $conditions = [];

    /**
     * @since 1.0.0
     */
   public function __construct() {
      foreach (self::allClasses() as $class) {
          $this->register(self::instantiate($class));
      }
   }

    /**
     * Liste exhaustive des classes de conditions (FQCN).
     *
     * @return array<int, class-string<AbstractCondition>>
     *
     * @since 1.2.0
     */
    /**
     * Instancie uniquement les conditions explicitement autoris?es par le registre.
     */
   private static function instantiate(string $class): AbstractCondition {
       return match ($class) {
           PreviousStepResolvedCondition::class => new PreviousStepResolvedCondition(),
           PreviousWorkflowTaskDoneCondition::class => new PreviousWorkflowTaskDoneCondition(),
           AllPreviousStepsDoneCondition::class => new AllPreviousStepsDoneCondition(),
           TaskStatusCondition::class => new TaskStatusCondition(),
           CategoryCreatedCondition::class => new CategoryCreatedCondition(),
           ValidationAcceptedCondition::class => new ValidationAcceptedCondition(),
           ValidationPendingCondition::class => new ValidationPendingCondition(),
           ValidationRefusedCondition::class => new ValidationRefusedCondition(),
           RequesterRepliedCondition::class => new RequesterRepliedCondition(),

           PriorityAtLeastCondition::class => new PriorityAtLeastCondition(),
           SlaBreachedCondition::class => new SlaBreachedCondition(),
           SlaAboutToBreachCondition::class => new SlaAboutToBreachCondition(),
           TicketOpenedSinceCondition::class => new TicketOpenedSinceCondition(),
           TicketPendingSinceCondition::class => new TicketPendingSinceCondition(),
           ReopenedCondition::class => new ReopenedCondition(),
           MajorIncidentCondition::class => new MajorIncidentCondition(),

           AssetStateCondition::class => new AssetStateCondition(),
           AssetUnderWarrantyCondition::class => new AssetUnderWarrantyCondition(),
           WarrantyExpiringCondition::class => new WarrantyExpiringCondition(),
           AssetLinkedCondition::class => new AssetLinkedCondition(),

           KbArticleLinkedCondition::class => new KbArticleLinkedCondition(),
           KbPublishedCondition::class => new KbPublishedCondition(),
           KbCategoryCondition::class => new KbCategoryCondition(),
           KbRecentlyRevisedCondition::class => new KbRecentlyRevisedCondition(),

           FieldComparisonCondition::class => new FieldComparisonCondition(),
           TimeWindowCondition::class => new TimeWindowCondition(),
           BusinessHoursCondition::class => new BusinessHoursCondition(),
           FollowupCountCondition::class => new FollowupCountCondition(),
           AttachmentAddedCondition::class => new AttachmentAddedCondition(),

           default => throw new \InvalidArgumentException(
               sprintf('Condition de workflow non autoris?e : %s', $class)
           ),
       };
   }
   public static function allClasses(): array {
       return [
          // Demandes de service
          PreviousStepResolvedCondition::class,
          PreviousWorkflowTaskDoneCondition::class,
          AllPreviousStepsDoneCondition::class,
          TaskStatusCondition::class,
          CategoryCreatedCondition::class,
          ValidationAcceptedCondition::class,
          ValidationPendingCondition::class,
          ValidationRefusedCondition::class,
          RequesterRepliedCondition::class,
          // Incidents
          PriorityAtLeastCondition::class,
          SlaBreachedCondition::class,
          SlaAboutToBreachCondition::class,
          TicketOpenedSinceCondition::class,
          TicketPendingSinceCondition::class,
          ReopenedCondition::class,
          MajorIncidentCondition::class,
          // Parc
          AssetStateCondition::class,
          AssetUnderWarrantyCondition::class,
          WarrantyExpiringCondition::class,
          AssetLinkedCondition::class,
          // Base de connaissance
          KbArticleLinkedCondition::class,
          KbPublishedCondition::class,
          KbCategoryCondition::class,
          KbRecentlyRevisedCondition::class,
          // Générique / transverse
          FieldComparisonCondition::class,
          TimeWindowCondition::class,
          BusinessHoursCondition::class,
          FollowupCountCondition::class,
          AttachmentAddedCondition::class,
       ];
   }

    /**
     * @param AbstractCondition $condition
     *
     * @return void
     *
     * @since 1.0.0
     */
   public function register(AbstractCondition $condition): void {
       $this->conditions[get_class($condition)] = $condition;
   }

    /**
     * @param string $fqcn
     *
     * @return AbstractCondition|null
     *
     * @since 1.0.0
     */
   public function get(string $fqcn): ?AbstractCondition {
       return $this->conditions[$fqcn] ?? null;
   }

    /**
     * Liste des conditions pour l'interface.
     *
     * @param bool $onlyActive  true = uniquement les actives au catalogue (designer)
     *                          false = toutes, avec leur état (page Catalogue)
     *
     * @return array<int, array<string, mixed>>
     *
     * @since 1.0.0
     */
   public function toArray(bool $onlyActive = true): array {
       $activeMap = WorkflowCatalog::getActiveMap('condition');

       $result = [];
      foreach ($this->conditions as $fqcn => $condition) {
          $isActive = $activeMap[$fqcn] ?? true; // défaut actif si non encore en base
         if ($onlyActive && !$isActive) {
            continue;
         }
          $result[] = [
            'class'        => $fqcn,
            'label'        => $condition->getLabel(),
            'domain'       => $condition->getDomain(),
            'param_fields' => $condition->getParamFields(),
            'is_active'    => $isActive,
          ];
      }
       return $result;
   }
}
