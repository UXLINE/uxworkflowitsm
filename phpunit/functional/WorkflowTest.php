<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - phpunit/functional/WorkflowTest.php
 * Tests CRUD du workflow
 * Source MO : MO-GLPI-PLUGIN-002 §5.9
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Tests;

use Glpi\Tests\DbTestCase;
use GlpiPlugin\Glpiworkflow\Workflow;
use GlpiPlugin\Glpiworkflow\WorkflowService;

/**
 * Tests fonctionnels CRUD pour l'objet Workflow.
 * Hérite de DbTestCase - obligatoire pour les tests BDD. Source : MO §5.9.
 *
 * @since 1.0.0
 */
class WorkflowTest extends DbTestCase
{
    /** Crée un workflow par le point d'entrée qui contrôle les droits et la définition. */
   private function saveDraft(): array {
       $this->login('glpi');
       $definition = json_decode(file_get_contents(__DIR__ . '/../../tests/integration/branches.json'), true, 64, JSON_THROW_ON_ERROR)['workflow'];
       unset($definition['graph']);
       return WorkflowService::save(0, 0, $definition, false);
   }

   public function testCreateWorkflow(): void {
       $record = $this->saveDraft();
       $this->assertGreaterThan(0, $record['id']);
       $this->assertSame($record['definition']['name'], WorkflowService::load($record['id'])['definition']['name']);
   }

   public function testInactiveWorkflowIsIgnored(): void {
       $record = $this->saveDraft();
       $this->assertFalse($record['is_active']);
       global $DB;
       $this->assertSame(0, $DB->request(['FROM' => Workflow::getTable(),
           'WHERE' => ['id' => $record['id'], 'is_active' => 1]])->count());
   }

   public function testStepOrdering(): void {
       $record = $this->saveDraft();
       $this->assertSame(['Suivi OUI', 'Suivi NON'], array_column($record['definition']['steps'], 'name'));
       $definition = $record['definition'];
       $definition['steps'] = array_reverse($definition['steps']);
       WorkflowService::save($record['id'], $record['revision'], $definition, false);
       $saved = WorkflowService::load($record['id']);
       $this->assertSame(['Suivi NON', 'Suivi OUI'], array_column($saved['definition']['steps'], 'name'));
   }

    /**
     * Test que getTable() retourne le bon nom de table.
     *
     * @return void
     *
     * @since 1.0.0
     */
   public function testTableName(): void {
       $this->assertEquals(
           'glpi_plugin_glpiworkflow_workflows',
           Workflow::getTable(),
           'La convention de nommage MO §5.4.1 doit être respectée'
       );
   }
}
