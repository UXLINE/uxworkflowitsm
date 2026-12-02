<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Template/WorkflowTemplateVariableProvider.php
 * Résolution et validation des variables paramétrables d'un modèle.
 * ---------------------------------------------------------------------
 *
 * @since 1.7.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Template;

use GlpiPlugin\Glpiworkflow\Condition\GlpiOptions;

/**
 * Fournit les listes GLPI autorisées pour les variables d'un modèle.
 *
 * @since 1.7.0
 */
final class WorkflowTemplateVariableProvider
{
    /**
     * Enrichit les définitions de variables avec leurs options GLPI réelles.
     *
     * @param array<string, array<string, mixed>> $variables
     *
     * @return array<string, array<string, mixed>>
     *
     * @since 1.7.0
     */
   public function withOptions(array $variables): array {
       $result = [];

      foreach ($variables as $name => $definition) {
          $entry = $definition;
          $type = (string) ($definition['type'] ?? 'text');

         if ($this->isGlpiReferenceType($type)) {
            $entry['options'] = $this->optionsForType($type);
         }

          $result[(string) $name] = $entry;
      }

       return $result;
   }

    /**
     * Valide et normalise les valeurs saisies pour un modèle.
     *
     * @param array<string, array<string, mixed>> $variables
     * @param array<string, mixed>                $mapping
     *
     * @return array<string, int|string>
     *
     * @since 1.7.0
     */
   public function validateMapping(array $variables, array $mapping): array {
       $resolved = [];

      foreach ($variables as $name => $definition) {
          $variableName = (string) $name;
          $type = (string) ($definition['type'] ?? 'text');
          $required = (bool) ($definition['required'] ?? false);
          $value = $mapping[$variableName] ?? ($definition['default'] ?? null);

         if ($required && ($value === null || $value === '')) {
            throw new \RuntimeException(
                sprintf(__('Le paramètre « %s » est obligatoire.'), (string) ($definition['label'] ?? $variableName))
            );
         }

         if ($value === null || $value === '') {
             $resolved[$variableName] = '';
             continue;
         }

         if ($this->isGlpiReferenceType($type)) {
             $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                throw new \RuntimeException(
                    sprintf(__('Valeur invalide pour « %s ».'), (string) ($definition['label'] ?? $variableName))
                );
            }

            if (!$this->containsOptionId($this->optionsForType($type), (int) $id)) {
                throw new \RuntimeException(
                    sprintf(
                        __('La valeur sélectionnée pour « %s » n’existe pas dans GLPI.'),
                        (string) ($definition['label'] ?? $variableName)
                    )
                );
            }

             $resolved[$variableName] = (int) $id;
             continue;
         }

         if ($type === 'number') {
             $number = filter_var($value, FILTER_VALIDATE_INT);
            if ($number === false) {
                throw new \RuntimeException(
                    sprintf(__('Le paramètre « %s » doit être un entier.'), (string) ($definition['label'] ?? $variableName))
                );
            }

             $min = isset($definition['min']) ? (int) $definition['min'] : null;
             $max = isset($definition['max']) ? (int) $definition['max'] : null;

            if ($min !== null && $number < $min) {
                throw new \RuntimeException(
                    sprintf(
                        __('Le paramètre « %s » doit être supérieur ou égal à %d.'),
                        (string) ($definition['label'] ?? $variableName),
                        $min
                    )
                );
            }
            if ($max !== null && $number > $max) {
                throw new \RuntimeException(
                    sprintf(
                        __('Le paramètre « %s » doit être inférieur ou égal à %d.'),
                        (string) ($definition['label'] ?? $variableName),
                        $max
                    )
                );
            }

             $resolved[$variableName] = (int) $number;
             continue;
         }

         if ($type === 'choice') {
             $allowed = [];
            foreach (($definition['options'] ?? []) as $option) {
               if (is_array($option) && array_key_exists('id', $option)) {
                  $allowed[] = (string) $option['id'];
               }
            }
            if (!in_array((string) $value, $allowed, true)) {
                throw new \RuntimeException(
                    sprintf(__('Valeur non autorisée pour « %s ».'), (string) ($definition['label'] ?? $variableName))
                );
            }
             $resolved[$variableName] = (string) $value;
             continue;
         }

          $resolved[$variableName] = trim((string) $value);
      }

       return $resolved;
   }

    /**
     * @param string $type
     *
     * @return array<int, array{id: int|string, name: string}>
     *
     * @since 1.7.0
     */
   private function optionsForType(string $type): array {
      switch ($type) {
         case 'itilcategory':
              return GlpiOptions::itilCategories();
         case 'group':
              return GlpiOptions::groups();
         case 'tasktemplate':
              return GlpiOptions::taskTemplates();
         case 'calendar':
              return GlpiOptions::fetchCalendars();
         case 'assetstate':
              return GlpiOptions::assetStates();
         case 'kbcategory':
              return GlpiOptions::kbCategories();
         default:
              return [];
      }
   }

    /**
     * @param string $type
     *
     * @return bool
     *
     * @since 1.7.0
     */
   private function isGlpiReferenceType(string $type): bool {
       return in_array(
           $type,
           ['itilcategory', 'group', 'tasktemplate', 'calendar', 'assetstate', 'kbcategory'],
           true
       );
   }

    /**
     * @param array<int, array{id: int|string, name: string}> $options
     * @param int                                             $id
     *
     * @return bool
     *
     * @since 1.7.0
     */
   private function containsOptionId(array $options, int $id): bool {
      foreach ($options as $option) {
         if ((int) ($option['id'] ?? 0) === $id) {
            return true;
         }
      }

       return false;
   }
}
