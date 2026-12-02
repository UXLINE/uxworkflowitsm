<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - phpunit/functional/ConditionTest.php
 * Tests des évaluateurs de conditions
 * Source MO : MO-GLPI-PLUGIN-002 §5.9
 * ---------------------------------------------------------------------
 *
 * @since 1.0.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Tests;

use Glpi\Tests\DbTestCase;
use GlpiPlugin\Glpiworkflow\Condition\AttachmentAddedCondition;
use GlpiPlugin\Glpiworkflow\Condition\TicketOpenedSinceCondition;
use GlpiPlugin\Glpiworkflow\ConditionRunner;

/**
 * Tests fonctionnels des conditions de workflow.
 *
 * @since 1.0.0
 */
class ConditionTest extends DbTestCase
{


    /**
     * Test TicketOpenedSinceCondition : un ticket inaccessible est refusé.
     *
     * @return void
     *
     * @since 1.0.0
     */
   public function testTicketOpenedSinceConditionWithNonExistentTicket(): void {
       $this->expectException(\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException::class);
       ConditionRunner::evaluate(
           ['condition_class' => TicketOpenedSinceCondition::class, 'parameters' => ['hours' => 1]],
           ['itemtype' => 'Ticket', 'items_id' => 99999999, 'snapshot' => '{"itil_type":"Ticket","entities_id":0}'],
           0
       );
   }

    /**
     * Test AttachmentAddedCondition : objet sans pièce jointe retourne false.
     *
     * @return void
     *
     * @since 1.0.0
     */
   public function testAttachmentConditionWithNoAttachment(): void {
       $this->login('glpi');
       $ticket = new \Ticket();
       $id = $ticket->add(['name' => 'Test pièces jointes', 'type' => \Ticket::INCIDENT_TYPE,
           'content' => 'Test', 'entities_id' => 0]);
       $this->assertGreaterThan(0, $id);
       $this->assertFalse(ConditionRunner::evaluate(
           ['condition_class' => AttachmentAddedCondition::class, 'parameters' => []],
           ['itemtype' => 'Ticket', 'items_id' => $id, 'snapshot' => '{"itil_type":"Ticket","entities_id":0}'],
           0
       ));
   }

    /**
     * Test que les conditions retournent un libellé non vide.
     *
     * @return void
     *
     * @since 1.0.0
     */
   public function testConditionLabelsAreNotEmpty(): void {
       $conditions = [
          new TicketOpenedSinceCondition(),
          new AttachmentAddedCondition(),
          new \GlpiPlugin\Glpiworkflow\Condition\PreviousStepResolvedCondition(),
       ];

       foreach ($conditions as $condition) {
           $this->assertNotEmpty(
               $condition->getLabel(),
               get_class($condition) . '::getLabel() ne doit pas être vide'
           );
       }
   }
}
