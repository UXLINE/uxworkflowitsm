<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - phpunit/functional/ActionTest.php
 * Tests des actions - vérification des contrats AbstractAction
 * Source MO : MO-GLPI-PLUGIN-002 §5.9
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Tests;

use GlpiPlugin\Glpiworkflow\Action\AddFollowupAction;
use GlpiPlugin\Glpiworkflow\Action\AddSolutionAction;
use GlpiPlugin\Glpiworkflow\Action\AddTaskAction;
use GlpiPlugin\Glpiworkflow\Action\AssignGroupAction;
use GlpiPlugin\Glpiworkflow\Action\ChangeStatusAction;
use GlpiPlugin\Glpiworkflow\Action\OpenTicketAction;
use GlpiPlugin\Glpiworkflow\ActionRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests fonctionnels des actions de workflow.
 *
 * @since 1.0.0
 */
class ActionTest extends TestCase
{


    /**
     * Test que toutes les actions retournent un label non vide.
     *
     * @return void
     *
     * @since 1.0.0
     */
   public function testAllActionsHaveLabels(): void {
       $actions = [
          new OpenTicketAction(),
          new AddTaskAction(),
          new AddFollowupAction(),
          new AddSolutionAction(),
          new ChangeStatusAction(),
          new AssignGroupAction(),
       ];

       foreach ($actions as $action) {
           $this->assertNotEmpty(
               $action->getLabel(),
               get_class($action) . '::getLabel() ne doit pas être vide'
           );
           $this->assertNotEmpty(
               $action->getIcon(),
               get_class($action) . '::getIcon() ne doit pas être vide'
           );
       }
   }

    /**
     * Test que getConfigFields() retourne un tableau.
     *
     * @return void
     *
     * @since 1.0.0
     */
   public function testConfigFieldsAreArrays(): void {
       $actions = [
          new OpenTicketAction(),
          new AddTaskAction(),
          new ChangeStatusAction(),
       ];

       foreach ($actions as $action) {
           $fields = $action->getConfigFields();
           $this->assertIsArray($fields, get_class($action) . '::getConfigFields() doit retourner un array');
       }
   }

    /**
     * Test ChangeStatusAction avec ticket inexistant.
     *
     * @return void
     *
     * @since 1.0.0
     */
   public function testChangeStatusActionWithNonExistentTicket(): void {
       $action = new ChangeStatusAction();
       $this->expectException(\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException::class);
       ActionRunner::within(['snapshot' => '{"itil_type":"Ticket","entities_id":0}'], 0,
           static fn() => $action->execute('Ticket', 99999999, ['status' => 2])
       );
   }
}
