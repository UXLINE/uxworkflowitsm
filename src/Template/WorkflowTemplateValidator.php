<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Template/WorkflowTemplateValidator.php
 * Validation structurelle et métier des modèles JSON de workflows.
 * ---------------------------------------------------------------------
 *
 * @since 1.7.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Template;

use GlpiPlugin\Glpiworkflow\Registry\WorkflowActionRegistry;
use GlpiPlugin\Glpiworkflow\Registry\WorkflowConditionRegistry;
use GlpiPlugin\Glpiworkflow\Trigger\TriggerDefinitionValidator;

/**
 * Refuse tout modèle faisant référence à une action, condition ou définition
 * de déclenchement inconnue.
 *
 * @since 1.7.0
 */
final class WorkflowTemplateValidator
{
   private WorkflowActionRegistry $actionRegistry;

   private WorkflowConditionRegistry $conditionRegistry;

    /**
     * @since 1.7.0
     */
   public function __construct() {
       $this->actionRegistry = new WorkflowActionRegistry();
       $this->conditionRegistry = new WorkflowConditionRegistry();
   }

    /**
     * @param array<string, mixed> $template
     *
     * @return void
     *
     * @since 1.7.0
     */
   public function validate(array $template): void {
       $schemaVersion = (int) ($template['schema_version'] ?? 0);
      if (!in_array($schemaVersion, [1, 2], true)) {
          throw new \RuntimeException(__('Version de schéma de modèle non supportée.'));
      }

       $key = (string) ($template['key'] ?? '');
      if (!preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/', $key)) {
          throw new \RuntimeException(__('La clé du modèle est absente ou invalide.'));
      }

       $workflow = $template['workflow'] ?? null;
      if (!is_array($workflow)) {
          throw new \RuntimeException(__('La section « workflow » est obligatoire.'));
      }

      if (trim((string) ($workflow['name'] ?? '')) === '') {
          throw new \RuntimeException(__('Le nom du workflow est obligatoire.'));
      }

       $itilType = (string) ($workflow['itil_type'] ?? '');
      if (!in_array($itilType, ['Ticket', 'Problem', 'Change'], true)) {
          throw new \RuntimeException(__('Le type ITIL du modèle n’est pas supporté.'));
      }

       $variables = $template['variables'] ?? [];
      if (!is_array($variables)) {
          throw new \RuntimeException(__('La section « variables » doit être un objet JSON.'));
      }
       $this->validateVariables($variables);

       $trigger = $workflow['trigger'] ?? null;
      if ($trigger !== null) {
         if (!is_array($trigger)) {
             throw new \RuntimeException(__('La section « trigger » doit être un objet JSON.'));
         }
         if ($schemaVersion === 1) {
             $this->validateConditionDefinition($trigger, true);
         } else {
             $this->validateTriggerDefinition($itilType, $trigger);
         }
      }

       $steps = $workflow['steps'] ?? null;
      if (!is_array($steps) || $steps === [] || count($steps) > 100) {
          throw new \RuntimeException(__('Le modèle doit contenir entre 1 et 100 étapes.'));
      }

      foreach ($steps as $index => $step) {
         if (!is_array($step)) {
             throw new \RuntimeException(sprintf(__('Étape #%d invalide.'), (int) $index + 1));
         }
          $this->validateStep($step, (int) $index + 1);
      }

       $this->assertKnownPlaceholders($template, array_keys($variables));
   }

    /**
     * @param string               $itilType
     * @param array<string, mixed> $trigger
     *
     * @return void
     *
     * @since 1.8.0
     */
   private function validateTriggerDefinition(string $itilType, array $trigger): void {
      foreach (['event', 'criteria', 'reexecution_policy'] as $requiredKey) {
         if (!array_key_exists($requiredKey, $trigger)) {
            throw new \RuntimeException(
                sprintf(__('Le champ « %s » est obligatoire dans le déclencheur de schéma 2.'), $requiredKey)
            );
         }
      }

      if (array_key_exists('condition_class', $trigger)
           || array_key_exists('parameters', $trigger)
       ) {
          throw new \RuntimeException(
              __('Un modèle de schéma 2 doit utiliser event, criteria et reexecution_policy pour son déclencheur.')
          );
      }

       $criteria = $trigger['criteria'] ?? ['operator' => 'AND', 'criteria' => []];
      if (!is_array($criteria)) {
          throw new \RuntimeException(__('Les critères du déclencheur doivent être un objet JSON.'));
      }

       $errors = (new TriggerDefinitionValidator())->validate(
           $itilType,
           (string) ($trigger['event'] ?? ''),
           $criteria,
           (string) ($trigger['reexecution_policy'] ?? '')
       );

      if ($errors !== []) {
          throw new \RuntimeException(implode(' ', $errors));
      }
   }

    /**
     * @param array<string, mixed> $step
     * @param int                  $index
     *
     * @return void
     *
     * @since 1.7.0
     */
   private function validateStep(array $step, int $index): void {
       $actionClass = (string) ($step['action_class'] ?? '');
       $action = $this->actionRegistry->get($actionClass);
      if ($action === null) {
          throw new \RuntimeException(
              sprintf(__('Étape #%d : action inconnue « %s ».'), $index, $actionClass)
          );
      }

       $mode = (string) ($step['step_mode'] ?? 'conditional');
      if (!in_array($mode, ['blocking', 'conditional'], true)) {
          throw new \RuntimeException(sprintf(__('Étape #%d : mode invalide.'), $index));
      }

       $operator = strtoupper((string) ($step['condition_operator'] ?? 'AND'));
      if (!in_array($operator, ['AND', 'OR'], true)) {
          throw new \RuntimeException(sprintf(__('Étape #%d : opérateur de conditions invalide.'), $index));
      }

       $conditions = $step['conditions'] ?? [];
      if (!is_array($conditions)) {
          throw new \RuntimeException(sprintf(__('Étape #%d : conditions invalides.'), $index));
      }

      foreach ($conditions as $condition) {
         if (!is_array($condition)) {
             throw new \RuntimeException(sprintf(__('Étape #%d : condition invalide.'), $index));
         }
          $this->validateConditionDefinition($condition, false);
      }
   }

    /**
     * @param array<string, mixed> $definition
     * @param bool                 $isTrigger
     *
     * @return void
     *
     * @since 1.7.0
     */
   private function validateConditionDefinition(array $definition, bool $isTrigger): void {
       $conditionClass = (string) ($definition['condition_class'] ?? '');
       $condition = $this->conditionRegistry->get($conditionClass);
      if ($condition === null) {
          throw new \RuntimeException(
              sprintf(
                  $isTrigger ? __('Condition de déclenchement inconnue « %s ».') : __('Condition inconnue « %s ».'),
                  $conditionClass
              )
          );
      }

       $parameters = $definition['parameters'] ?? [];
      if (!is_array($parameters)) {
          throw new \RuntimeException(__('Les paramètres d’une condition doivent être un objet JSON.'));
      }
   }

    /**
     * @param array<string, mixed> $variables
     *
     * @return void
     *
     * @since 1.7.0
     */
   private function validateVariables(array $variables): void {
       $allowedTypes = [
          'itilcategory',
          'group',
          'tasktemplate',
          'calendar',
          'assetstate',
          'kbcategory',
          'number',
          'text',
          'choice',
       ];

       foreach ($variables as $name => $definition) {
          if (!preg_match('/^[A-Z][A-Z0-9_]{1,63}$/', (string) $name)) {
              throw new \RuntimeException(sprintf(__('Nom de variable invalide « %s ».'), (string) $name));
          }
          if (!is_array($definition)) {
              throw new \RuntimeException(sprintf(__('Définition invalide pour « %s ».'), (string) $name));
          }
           $type = (string) ($definition['type'] ?? '');
          if (!in_array($type, $allowedTypes, true)) {
              throw new \RuntimeException(sprintf(__('Type de variable non supporté pour « %s ».'), (string) $name));
          }
       }
   }

    /**
     * Vérifie qu'aucun placeholder ne référence une variable absente du contrat.
     *
     * @param array<string, mixed> $template
     * @param array<int, string>   $knownVariables
     *
     * @return void
     *
     * @since 1.7.0
     */
   private function assertKnownPlaceholders(array $template, array $knownVariables): void {
       $json = json_encode($template, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      if ($json === false) {
          throw new \RuntimeException(__('Impossible de valider les placeholders du modèle.'));
      }

       preg_match_all('/\{\{([A-Z][A-Z0-9_]*)\}\}/', $json, $matches);
      foreach ($matches[1] as $variable) {
         if (!in_array((string) $variable, $knownVariables, true)) {
             throw new \RuntimeException(
                 sprintf(__('Le placeholder « %s » n’est pas déclaré dans variables.'), (string) $variable)
             );
         }
      }
   }
}
