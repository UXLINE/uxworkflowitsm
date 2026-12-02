<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Condition/AbstractCondition.php
 * Contrat Strategy pour les conditions d'activation
 * Source MO : SPEC-GLPI-WF-001 §6.4
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Contrat Strategy pour les conditions d'activation d'une étape.
 *
 * Format de getParamFields() - chaque champ :
 *   'cle' => [
 *       'label'    => string,   // libellé affiché
 *       'type'     => string,   // 'number' | 'text' | 'select'
 *       'required' => bool,     // si true, valeur obligatoire (validation stricte)
 *       'options'  => array,    // (type select) liste [ ['id'=>..,'name'=>..], .. ]
 *   ]
 *
 * @since 1.0.0
 */
abstract class AbstractCondition
{
    /**
     * Évalue si la condition est remplie.
     *
     * @param string               $itemtype
     * @param int                  $items_id
     * @param array<string, mixed> $parameters
     *
     * @return bool
     *
     * @since 1.0.0
     */
   abstract public function evaluate(
        string $itemtype,
        int $items_id,
        array $parameters
    ): bool;

    /**
     * Libellé de la condition dans l'éditeur.
     *
     * @return string
     *
     * @since 1.0.0
     */
   abstract public function getLabel(): string;

    /**
     * Champs de paramétrage dans l'éditeur de conditions.
     *
     * @return array<string, array<string, mixed>>
     *
     * @since 1.0.0
     */
   abstract public function getParamFields(): array;

    /**
     * Domaine ITSM (pour regrouper dans l'interface).
     *
     * @return string  'service' | 'incident' | 'asset' | 'kb' | 'generic'
     *
     * @since 1.2.0
     */
   public function getDomain(): string {
       return 'generic';
   }

    /**
     * Valide un jeu de paramètres contre getParamFields().
     * Validation stricte : tout champ 'required' doit avoir une valeur non vide.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<int, string>  Liste des erreurs (vide = valide)
     *
     * @since 1.2.0
     */
   public function validateParameters(array $parameters): array {
       $errors = [];
      foreach ($this->getParamFields() as $key => $field) {
          $isRequired = (bool) ($field['required'] ?? false);
          $value      = $parameters[$key] ?? null;
          $isEmpty    = ($value === null || $value === '' || $value === []);
         if ($isRequired && $isEmpty) {
            $label = (string) ($field['label'] ?? $key);
            $errors[] = sprintf(__('Le champ « %s » est obligatoire.'), $label);
         }
      }
       return $errors;
   }
}
