<?php

declare(strict_types=1);

use Glpi\Tests\DbTestCase;
use GlpiPlugin\Glpiworkflow\Store;
use GlpiPlugin\Glpiworkflow\WorkflowEngine;
use GlpiPlugin\Glpiworkflow\WorkflowExecution;
use GlpiPlugin\Glpiworkflow\WorkflowService;
use GlpiPlugin\Glpiworkflow\WorkflowStepExecution;

/** Run with GLPI's tests/bootstrap.php and an activated plugin on the GLPI test database. */
final class BranchTicketTest extends DbTestCase
{
   public function testCreatedTicketsFollowThePublishedGraph(): void {
       global $DB;

       self::assertTrue(Plugin::isPluginActive('glpiworkflow'));
       $this->login('glpi');
       $definition = Store::decode(file_get_contents(__DIR__ . '/branches.json'))['workflow'];
       $definition['entities_id'] = (int) $_SESSION['glpiactive_entity'];
       $definition['trigger_event'] = 'item_add';
       $created = WorkflowService::save(0, 0, $definition, true);
       $workflowId = (int) $created['id'];
       $persisted = WorkflowService::load($workflowId)['definition']['graph'];
       self::assertEquals($definition['graph']['edges'], $persisted['edges']);
       $engine = new WorkflowEngine();

      foreach ([Ticket::INCIDENT_TYPE => 'yes', Ticket::DEMAND_TYPE => 'no'] as $type => $port) {
          $ticket = new Ticket();
          $ticketId = (int) $ticket->add([
              'name' => 'Recette embranchement ' . $port,
              'content' => 'Vérification du suivi créé par le workflow.',
              'type' => $type,
              'entities_id' => $definition['entities_id'],
          ]);
          self::assertGreaterThan(0, $ticketId);
          $run = Store::one(WorkflowExecution::getTable(), [
              'workflows_id' => $workflowId,
              'items_id' => $ticketId,
              'itemtype' => Ticket::class,
              'source' => 'event',
          ]);
          self::assertNotNull($run, 'Le hook de création du ticket doit mettre le workflow en file.');
          $runId = (int) $run['id'];
          $status = 'pending';
         for ($i = 0; $status === 'pending' && $i < count($persisted['nodes']); $i++) {
            $status = $engine->advance($runId);
         }
          self::assertSame('done', $status);
          self::assertSame('busy', $engine->advance($runId), 'Un nouveau passage ne doit pas rejouer le suivi.');

          $path = [];
         foreach ($DB->request([
              'FROM' => WorkflowStepExecution::getTable(),
              'WHERE' => ['executions_id' => $runId],
              'ORDER' => 'step_order ASC',
          ]) as $row) {
            $result = Store::decode($row['result_data']);
            $path[] = $result['node_id'];
            if ($result['node_id'] === 'condition') {
                 self::assertSame($port, $result['port']);
            }
         }
          self::assertSame(['start', 'condition', $port . '_action', 'end'], $path);

          $followups = [];
         foreach ($DB->request([
              'FROM' => ITILFollowup::getTable(),
              'WHERE' => ['itemtype' => Ticket::class, 'items_id' => $ticketId],
          ]) as $row) {
             $content = trim(strip_tags((string) $row['content']));
            if (in_array($content, ['Recette OUI', 'Recette NON'], true)) {
                self::assertSame(1, (int) $row['is_private']);
                $followups[] = $content;
            }
         }
          self::assertSame([$port === 'yes' ? 'Recette OUI' : 'Recette NON'], $followups);
      }
   }
}
