<?php

/**
 * glpiworkflow - src/Condition/FieldComparisonCondition.php
 * Brique générique : comparaison champ + opérateur + valeur
 *
 * @since 1.2.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Condition;

/**
 * Compare un champ de l'objet ITIL à une valeur selon un opérateur.
 *
 * @since 1.2.0
 */
final class FieldComparisonCondition extends AbstractCondition
{
   public function getDomain(): string {
       return 'generic';
   }

   public function evaluate(string $itemtype, int $items_id, array $parameters): bool {
       throw new \LogicException('Utiliser ConditionRunner avec un contexte d’exécution autorisé.');
   }

   public function getLabel(): string {
       return __('Comparaison de champ (générique)');
   }

   public function getParamFields(): array {
       return [
          'field' => [
              'label'    => __('Champ observé'),
              'type'     => 'select',
              'required' => true,
              'options'  => [
                  ['id' => 'status',            'name' => __('Statut')],
                  ['id' => 'type',              'name' => __('Type')],
                  ['id' => 'urgency',           'name' => __('Urgence')],
                  ['id' => 'impact',            'name' => __('Impact')],
                  ['id' => 'priority',          'name' => __('Priorité')],
                  ['id' => 'itilcategories_id', 'name' => __('Catégorie')],
                  ['id' => 'entities_id',       'name' => __('Entité')],
              ],
          ],
          'operator' => [
              'label'    => __('Opérateur'),
              'type'     => 'select',
              'required' => true,
              'options'  => [
                  ['id' => '=',        'name' => '='],
                  ['id' => '!=',       'name' => '≠'],
                  ['id' => '>',        'name' => '>'],
                  ['id' => '<',        'name' => '<'],
                  ['id' => '>=',       'name' => '≥'],
                  ['id' => '<=',       'name' => '≤'],
                  ['id' => 'contains', 'name' => __('contient')],
                  ['id' => 'empty',    'name' => __('est vide')],
                  ['id' => 'notempty', 'name' => __('non vide')],
              ],
          ],
          'value' => [
              'label'    => __('Valeur'),
              'type'     => 'text',
              'required' => false,
          ],
       ];
   }
}
