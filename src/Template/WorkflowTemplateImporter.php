<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Template/WorkflowTemplateImporter.php
 * Import transactionnel applicatif d'un modèle JSON vers les objets GLPI.
 * ---------------------------------------------------------------------
 *
 * @since 1.7.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Template;

use GlpiPlugin\Glpiworkflow\Registry\WorkflowActionRegistry;
use GlpiPlugin\Glpiworkflow\Registry\WorkflowConditionRegistry;
use GlpiPlugin\Glpiworkflow\Trigger\LegacyTriggerConverter;
use GlpiPlugin\Glpiworkflow\Trigger\TriggerCatalog;
use GlpiPlugin\Glpiworkflow\Trigger\TriggerDefinitionValidator;
use GlpiPlugin\Glpiworkflow\Workflow;
use GlpiPlugin\Glpiworkflow\WorkflowCondition;
use GlpiPlugin\Glpiworkflow\WorkflowStep;

/**
 * Crée un workflow INACTIF à partir d'un modèle validé.
 * L'activation reste volontairement manuelle après revue dans le designer.
 *
 * @since 1.7.0
 */
final class WorkflowTemplateImporter
{
   private WorkflowTemplateValidator $validator;

   private WorkflowTemplateVariableProvider $variableProvider;

   private WorkflowActionRegistry $actionRegistry;

   private WorkflowConditionRegistry $conditionRegistry;

    /**
     * @since 1.7.0
     */
   public function __construct() {
       $this->validator = new WorkflowTemplateValidator();
       $this->variableProvider = new WorkflowTemplateVariableProvider();
       $this->actionRegistry = new WorkflowActionRegistry();
       $this->conditionRegistry = new WorkflowConditionRegistry();
   }

    /**
     * @param array<string, mixed> $template
     * @param array<string, mixed> $mapping
     * @param int                  $entityId
     *
     * @return int ID du workflow créé
     *
     * @since 1.7.0
     */
   public function import(array $template, array $mapping, int $entityId): int {
       global $DB;

       $this->validator->validate($template);

      foreach (['trigger_event', 'trigger_criteria', 'reexecution_policy'] as $field) {
         if (!$DB->fieldExists(Workflow::getTable(), $field)) {
            throw new \RuntimeException(
                __('Le schéma du plugin doit être mis à jour avant d’importer des modèles de workflow.')
            );
         }
      }

       $variables = is_array($template['variables'] ?? null) ? $template['variables'] : [];
       $resolvedMapping = $this->variableProvider->validateMapping($variables, $mapping);
       $resolvedWorkflow = $this->resolvePlaceholders($template['workflow'], $resolvedMapping);

       $schemaVersion = (int) ($template['schema_version'] ?? 0);
       $trigger = $this->normalizeTrigger($resolvedWorkflow, $schemaVersion);
       $this->validateResolvedWorkflow($resolvedWorkflow);

       $workflowId = 0;
       $createdStepIds = [];

      try {
          $workflow = new Workflow();
          $workflowInput = [
            'name' => (string) $resolvedWorkflow['name'],
            'comment' => (string) ($resolvedWorkflow['comment'] ?? ''),
            'itil_type' => (string) $resolvedWorkflow['itil_type'],
            'is_active' => 0,
            'entities_id' => max(0, $entityId),
            'is_recursive' => 0,
            'trigger_event' => (string) $trigger['event'],
            'trigger_criteria' => $this->encodeJson($trigger['criteria']),
            'reexecution_policy' => (string) $trigger['reexecution_policy'],
          ];

          if ($DB->fieldExists(Workflow::getTable(), 'trigger_condition_class')) {
              $workflowInput['trigger_condition_class'] = '';
          }
          if ($DB->fieldExists(Workflow::getTable(), 'trigger_parameters')) {
              $workflowInput['trigger_parameters'] = '';
          }

          $workflowId = (int) $workflow->add($workflowInput);

          if ($workflowId <= 0) {
              throw new \RuntimeException(__('Échec de création du workflow.'));
          }

          foreach ($resolvedWorkflow['steps'] as $index => $stepDefinition) {
              $step = new WorkflowStep();
              $stepId = (int) $step->add([
                'workflows_id'       => $workflowId,
                'action_class'       => (string) $stepDefinition['action_class'],
                'step_order'         => (int) $index,
                'config'             => $this->encodeJson($stepDefinition['config'] ?? []),
                'condition_operator' => strtoupper((string) ($stepDefinition['condition_operator'] ?? 'AND')),
                'step_mode'          => (string) ($stepDefinition['step_mode'] ?? 'conditional'),
                'is_active'          => 1,
                'name'               => (string) ($stepDefinition['name'] ?? $stepDefinition['action_class']),
              ]);

             if ($stepId <= 0) {
                throw new \RuntimeException(sprintf(__('Échec de création de l’étape #%d.'), (int) $index + 1));
             }

              $createdStepIds[] = $stepId;
              $conditionOrder = 0;

             foreach (($stepDefinition['conditions'] ?? []) as $conditionDefinition) {
                 $condition = new WorkflowCondition();
                 $conditionId = (int) $condition->add([
                  'steps_id'        => $stepId,
                  'condition_class' => (string) $conditionDefinition['condition_class'],
                  'parameters'      => $this->encodeJson($conditionDefinition['parameters'] ?? []),
                  'condition_order' => $conditionOrder++,
                 ]);

                if ($conditionId <= 0) {
                   throw new \RuntimeException(
                     sprintf(__('Échec de création d’une condition de l’étape #%d.'), (int) $index + 1)
                   );
                }
             }
          }
      } catch (\Throwable $exception) {
          $this->rollback($workflowId, $createdStepIds);
          throw new \RuntimeException($exception->getMessage(), 0, $exception);
      }

       return $workflowId;
   }

    /**
     * @param array<string, mixed>      $workflow
     * @param array<string, int|string> $mapping
     *
     * @return array<string, mixed>
     *
     * @since 1.7.0
     */
   private function resolvePlaceholders(array $workflow, array $mapping): array {
       $resolved = $this->resolveValue($workflow, $mapping);
      if (!is_array($resolved)) {
          throw new \RuntimeException(__('Résolution des paramètres impossible.'));
      }

       return $resolved;
   }

    /**
     * @param mixed                     $value
     * @param array<string, int|string> $mapping
     *
     * @return mixed
     *
     * @since 1.7.0
     */
   private function resolveValue($value, array $mapping) {
      if (is_array($value)) {
          $result = [];
         foreach ($value as $key => $child) {
            $result[$key] = $this->resolveValue($child, $mapping);
         }
          return $result;
      }

      if (!is_string($value)) {
          return $value;
      }

      if (preg_match('/^\{\{([A-Z][A-Z0-9_]*)\}\}$/', $value, $matches) === 1) {
          $name = (string) $matches[1];
         if (!array_key_exists($name, $mapping)) {
             throw new \RuntimeException(sprintf(__('Variable non résolue « %s ».'), $name));
         }
          return $mapping[$name];
      }

      if (str_contains($value, '{{') || str_contains($value, '}}')) {
          throw new \RuntimeException(
              __('Les placeholders doivent occuper la totalité de la valeur JSON, sans concaténation de texte.')
          );
      }

       return $value;
   }

    /**
     * Normalise les déclencheurs des schémas 1 et 2 vers le contrat 1.8.0.
     *
     * @param array<string, mixed> $workflow
     * @param int                  $schemaVersion
     *
     * @return array{event: string, criteria: array<string, mixed>, reexecution_policy: string}
     *
     * @since 1.8.0
     */
   private function normalizeTrigger(array $workflow, int $schemaVersion): array {
       $trigger = $workflow['trigger'] ?? null;
      if ($trigger === null) {
          return [
             'event' => TriggerCatalog::EVENT_ADD_OR_UPDATE,
             'criteria' => ['operator' => 'AND', 'criteria' => []],
             'reexecution_policy' => TriggerCatalog::POLICY_ONCE_PER_OBJECT,
           ];
      }
      if (!is_array($trigger)) {
          throw new \RuntimeException(__('Le déclencheur résolu est invalide.'));
      }

       $itilType = (string) ($workflow['itil_type'] ?? 'Ticket');

      if ($schemaVersion === 1) {
          $conditionClass = (string) ($trigger['condition_class'] ?? '');
          $parameters = is_array($trigger['parameters'] ?? null) ? $trigger['parameters'] : [];
          $condition = $this->conditionRegistry->get($conditionClass);
         if ($condition === null) {
             throw new \RuntimeException(__('Condition de déclenchement introuvable.'));
         }
          $errors = $condition->validateParameters($parameters);
         if ($errors !== []) {
             throw new \RuntimeException(implode(' ', $errors));
         }

          $converted = (new LegacyTriggerConverter())->convert($conditionClass, $parameters);
         if ($converted === null) {
             throw new \RuntimeException(
                 __('Ce déclencheur de schéma 1 ne peut pas être converti automatiquement vers le modèle 1.8.0.')
             );
         }
          return $converted;
      }

       $criteria = is_array($trigger['criteria'] ?? null)
          ? $trigger['criteria']
          : ['operator' => 'AND', 'criteria' => []];
       $event = (string) ($trigger['event'] ?? TriggerCatalog::EVENT_ADD_OR_UPDATE);
       $policy = (string) ($trigger['reexecution_policy'] ?? TriggerCatalog::POLICY_ONCE_PER_OBJECT);

       $errors = (new TriggerDefinitionValidator())->validate($itilType, $event, $criteria, $policy);
      if ($errors !== []) {
          throw new \RuntimeException(implode(' ', $errors));
      }

       return [
          'event' => $event,
          'criteria' => $criteria,
          'reexecution_policy' => $policy,
       ];
   }

    /**
     * @param array<string, mixed> $workflow
     *
     * @return void
     *
     * @since 1.7.0
     */
   private function validateResolvedWorkflow(array $workflow): void {
      foreach (($workflow['steps'] ?? []) as $index => $step) {
         if (!is_array($step)) {
            throw new \RuntimeException(sprintf(__('Étape #%d invalide.'), (int) $index + 1));
         }

          $action = $this->actionRegistry->get((string) ($step['action_class'] ?? ''));
         if ($action === null) {
             throw new \RuntimeException(sprintf(__('Étape #%d : action introuvable.'), (int) $index + 1));
         }

          $config = is_array($step['config'] ?? null) ? $step['config'] : [];
         foreach ($action->getConfigFields() as $key => $field) {
             $value = $config[$key] ?? null;

            if ((bool) ($field['required'] ?? false) && ($value === null || $value === '')) {
                throw new \RuntimeException(
                    sprintf(
                        __('Étape #%d : le champ « %s » est obligatoire.'),
                        (int) $index + 1,
                        (string) ($field['label'] ?? $key)
                    )
                );
            }

            if ($value === null || $value === '' || !is_array($field['options'] ?? null)) {
                continue;
            }

             $allowedValues = [];
            foreach ($field['options'] as $option) {
               if (is_array($option) && array_key_exists('id', $option)) {
                   $allowedValues[] = (string) $option['id'];
               }
            }

            if ($allowedValues !== [] && !in_array((string) $value, $allowedValues, true)) {
                throw new \RuntimeException(
                    sprintf(
                        __('Étape #%d : valeur non autorisée pour « %s ».'),
                        (int) $index + 1,
                        (string) ($field['label'] ?? $key)
                    )
                );
            }
         }

         foreach (($step['conditions'] ?? []) as $conditionDefinition) {
            if (!is_array($conditionDefinition)) {
                throw new \RuntimeException(sprintf(__('Étape #%d : condition invalide.'), (int) $index + 1));
            }
             $condition = $this->conditionRegistry->get((string) ($conditionDefinition['condition_class'] ?? ''));
            if ($condition === null) {
                throw new \RuntimeException(sprintf(__('Étape #%d : condition introuvable.'), (int) $index + 1));
            }
             $errors = $condition->validateParameters(
                 is_array($conditionDefinition['parameters'] ?? null)
                  ? $conditionDefinition['parameters']
                  : []
             );
            if ($errors !== []) {
               throw new \RuntimeException(
                  sprintf(__('Étape #%d : %s'), (int) $index + 1, implode(' ', $errors))
               );
            }
         }
      }
   }

    /**
     * @param mixed $value
     *
     * @return string
     *
     * @since 1.7.0
     */
   private function encodeJson($value): string {
      try {
          return json_encode(
              $value,
              JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
          );
      } catch (\JsonException $exception) {
          throw new \RuntimeException(__('Impossible d’encoder la configuration JSON.'), 0, $exception);
      }
   }

    /**
     * @param int              $workflowId
     * @param array<int, int>  $stepIds
     *
     * @return void
     *
     * @since 1.7.0
     */
   private function rollback(int $workflowId, array $stepIds): void {
       global $DB;

      if ($stepIds !== []) {
          $DB->delete(WorkflowCondition::getTable(), ['steps_id' => $stepIds]);
          $DB->delete(WorkflowStep::getTable(), ['id' => $stepIds]);
      }

      if ($workflowId > 0) {
          $workflow = new Workflow();
          $workflow->delete(['id' => $workflowId], true);
      }
   }
}
