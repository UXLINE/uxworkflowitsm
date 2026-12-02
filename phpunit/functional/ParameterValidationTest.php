<?php

/**
 * glpiworkflow - phpunit/functional/ParameterValidationTest.php
 * Teste la validation stricte des paramètres de conditions (v1.3.0).
 *
 * @since 1.4.2
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Tests;

use GlpiPlugin\Glpiworkflow\Condition\CategoryCreatedCondition;
use GlpiPlugin\Glpiworkflow\Condition\TaskStatusCondition;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie que validateParameters() rejette les conditions mal paramétrées
 * et accepte celles correctement renseignées.
 *
 * @since 1.4.2
 */
final class ParameterValidationTest extends TestCase
{
    /**
     * Un champ requis vide doit produire une erreur.
     *
     * @return void
     *
     * @since 1.4.2
     */
   public function testRequiredFieldEmptyProducesError(): void {
       $condition = new CategoryCreatedCondition();
       $errors    = $condition->validateParameters(['itilcategories_id' => '']);
       $this->assertNotEmpty($errors, 'Un champ requis vide doit produire une erreur');
   }

    /**
     * Un champ requis renseigné ne doit produire aucune erreur.
     *
     * @return void
     *
     * @since 1.4.2
     */
   public function testRequiredFieldFilledIsValid(): void {
       $condition = new CategoryCreatedCondition();
       $errors    = $condition->validateParameters(['itilcategories_id' => 5]);
       $this->assertEmpty($errors, 'Un champ requis renseigné doit être valide');
   }

    /**
     * Une condition avec deux champs requis doit signaler les deux si vides.
     *
     * @return void
     *
     * @since 1.4.2
     */
   public function testMultipleRequiredFields(): void {
       $condition = new TaskStatusCondition();
       $errors    = $condition->validateParameters([]);
       // task_scope ET status sont requis
       $this->assertCount(2, $errors, 'Deux champs requis vides => deux erreurs');
   }

    /**
     * Les libellés de toutes les conditions ne doivent pas être vides.
     *
     * @return void
     *
     * @since 1.4.2
     */
   public function testConditionLabelNotEmpty(): void {
       $this->assertNotEmpty((new TaskStatusCondition())->getLabel());
       $this->assertNotEmpty((new CategoryCreatedCondition())->getLabel());
   }
}
