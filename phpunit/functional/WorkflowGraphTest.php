<?php

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Tests;

use GlpiPlugin\Glpiworkflow\WorkflowGraph;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WorkflowGraphTest extends TestCase
{
    /** Deliberately shuffle the array order. Execution follows edges, including a common end. */
   private static function graph(): array {
       $base = ['x' => 80, 'y' => 120];
       return [
           'nodes' => [
               ['id' => 'finish', 'type' => 'end'] + $base,
               ['id' => 'begin', 'type' => 'start'] + $base,
               ['id' => 'send', 'type' => 'action', 'step_index' => 0] + $base,
               ['id' => 'decide', 'type' => 'condition', 'condition_operator' => 'AND'] + $base,
           ],
           'edges' => [
               ['from' => 'begin', 'port' => 'next', 'to' => 'decide'],
               ['from' => 'decide', 'port' => 'yes', 'to' => 'send'],
               ['from' => 'decide', 'port' => 'no', 'to' => 'finish'],
               ['from' => 'send', 'port' => 'next', 'to' => 'finish'],
           ],
       ];
   }

   public function testTraversalUsesDrawnEdgesAndRetainsCoordinates(): void {
       $graph = self::graph();
       self::assertSame($graph, WorkflowGraph::validate($graph, 1));
       self::assertSame(1, WorkflowGraph::start($graph));
       self::assertSame(3, WorkflowGraph::destination($graph, 'begin', 'next'));
       self::assertSame(2, WorkflowGraph::destination($graph, 'decide', 'yes'));
       self::assertSame(0, WorkflowGraph::destination($graph, 'decide', 'no'));
       self::assertSame(0, WorkflowGraph::destination($graph, 'send', 'next'));
   }

   public function testDraftCanBeSavedWithMissingLinkButCannotBePublished(): void {
       $graph = self::graph();
       array_pop($graph['edges']);
       self::assertSame($graph, WorkflowGraph::validate($graph, 1, false));
       $this->expectException(\InvalidArgumentException::class);
       WorkflowGraph::validate($graph, 1);
   }

   public static function invalidChanges(): iterable {
       $graph = self::graph();
       yield 'duplicate step reference' => [[...$graph['nodes'], ['id' => 'extra'] + $graph['nodes'][2]], $graph['edges']];
       yield 'duplicate id' => [[...$graph['nodes'], $graph['nodes'][2]], $graph['edges']];
       yield 'dangling edge' => [$graph['nodes'], [['to' => 'missing'] + $graph['edges'][0]]];
       yield 'unknown port' => [$graph['nodes'], [['port' => 'yes'] + $graph['edges'][0]]];
       yield 'two outputs for one port' => [$graph['nodes'], [...$graph['edges'], $graph['edges'][0]]];
       yield 'incoming connection to start' => [$graph['nodes'], [['to' => 'begin'] + $graph['edges'][0]]];
       yield 'cycle' => [$graph['nodes'], [
           ...array_slice($graph['edges'], 0, 3),
           ['from' => 'send', 'port' => 'next', 'to' => 'decide'],
       ]];
       $graph['nodes'][0]['x'] = -1;
       yield 'bad coordinate' => [$graph['nodes'], $graph['edges']];
   }

    #[DataProvider('invalidChanges')]
   public function testMalformedGraphIsRejectedEvenAsDraft(array $nodes, array $edges): void {
       $this->expectException(\InvalidArgumentException::class);
       WorkflowGraph::validate(['nodes' => $nodes, 'edges' => $edges], 1, false);
   }

   public function testDetachedEndPreventsPublication(): void {
       $graph = self::graph();
       $graph['nodes'][] = ['id' => 'unused'] + $graph['nodes'][0];
       $this->expectException(\InvalidArgumentException::class);
       WorkflowGraph::validate($graph, 1);
   }
}
