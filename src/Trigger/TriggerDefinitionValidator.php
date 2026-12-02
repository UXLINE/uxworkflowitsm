<?php

/**
 * glpiworkflow - src/Trigger/TriggerDefinitionValidator.php
 * Validation du contrat de déclenchement enregistré sur un workflow.
 *
 * @since 1.8.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Trigger;

/**
 * Valide les événements, critères et politiques avant persistance.
 *
 * @since 1.8.0
 */
final class TriggerDefinitionValidator
{
   private const MAX_CRITERIA = 20;

    /**
     * @param string               $itemtype
     * @param string               $event
     * @param array<string, mixed> $criteriaDefinition
     * @param string               $policy
     *
     * @return array<int, string>
     *
     * @since 1.8.0
     */
   public function validate(
        string $itemtype,
        string $event,
        array $criteriaDefinition,
        string $policy
    ): array {
       $errors = $this->validateHeader($event, $criteriaDefinition, $policy);
       $criteria = $criteriaDefinition['criteria'] ?? [];

      if (!is_array($criteria)) {
          $errors[] = __('La liste des critères de déclenchement est invalide.');
          return $errors;
      }

      if (count($criteria) > self::MAX_CRITERIA) {
          $errors[] = sprintf(
              __('Un déclencheur ne peut pas contenir plus de %d critères.'),
              self::MAX_CRITERIA
          );
      }

       $fields = $this->indexFields(TriggerCatalog::getFields($itemtype));
       $hasTransition = false;

      foreach ($criteria as $index => $criterion) {
         if (!is_array($criterion)) {
             $errors[] = sprintf(__('Critère #%d invalide.'), (int) $index + 1);
             continue;
         }

          $result = $this->validateCriterion($criterion, (int) $index + 1, $event, $fields);
          $errors = array_merge($errors, $result['errors']);
          $hasTransition = $hasTransition || $result['is_transition'];
      }

      if ($policy === TriggerCatalog::POLICY_ONCE_PER_TRANSITION && !$hasTransition) {
          $errors[] = __('La politique « Une fois par transition » nécessite au moins un critère « devient ».');
      }

       return $errors;
   }

    /**
     * @param string               $event
     * @param array<string, mixed> $criteriaDefinition
     * @param string               $policy
     *
     * @return array<int, string>
     *
     * @since 1.8.0
     */
   private function validateHeader(string $event, array $criteriaDefinition, string $policy): array {
       $errors = [];

      if (!$this->containsId(TriggerCatalog::getEvents(), $event)) {
          $errors[] = __('Événement de déclenchement invalide.');
      }
      if (!$this->containsId(TriggerCatalog::getPolicies(), $policy)) {
          $errors[] = __('Politique de réexécution invalide.');
      }

       $logicalOperator = strtoupper((string) ($criteriaDefinition['operator'] ?? 'AND'));
      if (!in_array($logicalOperator, ['AND', 'OR'], true)) {
          $errors[] = __('L’opérateur logique des critères doit être AND ou OR.');
      }

       return $errors;
   }

    /**
     * @param array<string, mixed>                    $criterion
     * @param int                                     $index
     * @param string                                  $event
     * @param array<string, array<string, mixed>>     $fields
     *
     * @return array{errors: array<int, string>, is_transition: bool}
     *
     * @since 1.8.0
     */
   private function validateCriterion(array $criterion, int $index, string $event, array $fields): array {
       $fieldId = (string) ($criterion['field'] ?? '');
       $operator = (string) ($criterion['operator'] ?? '');
       $errors = [];
       $isTransition = $operator === TriggerCatalog::OP_BECOMES;

      if (!isset($fields[$fieldId])) {
          return [
            'errors' => [sprintf(__('Critère #%d : champ non supporté.'), $index)],
            'is_transition' => $isTransition,
          ];
      }

       $field = $fields[$fieldId];
       $allowedOperators = $field['operators'] ?? [];
      if (!is_array($allowedOperators) || !in_array($operator, $allowedOperators, true)) {
          return [
            'errors' => [sprintf(__('Critère #%d : opérateur non supporté pour ce champ.'), $index)],
            'is_transition' => $isTransition,
          ];
      }

      if ($isTransition && !$this->eventSupportsTransition($event)) {
          $errors[] = sprintf(
              __('Critère #%d : l’opérateur « devient » nécessite un événement de modification.'),
              $index
          );
      }

      if (!array_key_exists('value', $criterion)) {
          $errors[] = sprintf(__('Critère #%d : valeur obligatoire.'), $index);
          return ['errors' => $errors, 'is_transition' => $isTransition];
      }

       $value = $criterion['value'];
      if (!$this->isPlaceholder($value) && !$this->isAllowedValue($field, $value)) {
          $errors[] = sprintf(__('Critère #%d : valeur non autorisée pour ce champ.'), $index);
      }

       return ['errors' => $errors, 'is_transition' => $isTransition];
   }

    /**
     * @param string $event
     *
     * @return bool
     *
     * @since 1.8.0
     */
   private function eventSupportsTransition(string $event): bool {
       return in_array(
           $event,
           [TriggerCatalog::EVENT_UPDATE, TriggerCatalog::EVENT_ADD_OR_UPDATE],
           true
       );
   }

    /**
     * @param array<int, array<string, mixed>> $items
     * @param string                           $id
     *
     * @return bool
     *
     * @since 1.8.0
     */
   private function containsId(array $items, string $id): bool {
      foreach ($items as $item) {
         if (($item['id'] ?? '') === $id) {
            return true;
         }
      }
       return false;
   }

    /**
     * @param mixed $value
     *
     * @return bool
     *
     * @since 1.8.0
     */
   private function isPlaceholder($value): bool {
       return is_string($value)
          && preg_match('/^\{\{[A-Z][A-Z0-9_]*\}\}$/', $value) === 1;
   }

    /**
     * @param array<string, mixed> $field
     * @param mixed                $value
     *
     * @return bool
     *
     * @since 1.8.0
     */
   private function isAllowedValue(array $field, $value): bool {
       $options = $field['options'] ?? null;
      if (!is_array($options) || $options === []) {
          return true;
      }

      foreach ($options as $option) {
         if (is_array($option)
              && array_key_exists('id', $option)
              && (string) $option['id'] === (string) $value
          ) {
             return true;
         }
      }

       return false;
   }

    /**
     * @param array<int, array<string, mixed>> $fields
     *
     * @return array<string, array<string, mixed>>
     *
     * @since 1.8.0
     */
   private function indexFields(array $fields): array {
       $indexed = [];
      foreach ($fields as $field) {
          $id = (string) ($field['id'] ?? '');
         if ($id !== '') {
            $indexed[$id] = $field;
         }
      }
       return $indexed;
   }
}
