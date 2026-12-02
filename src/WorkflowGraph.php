<?php

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

/** Stored graph format shared by the designer and the execution snapshot. */
final class WorkflowGraph
{
   private const PORTS = [
        'start' => ['next'],
        'condition' => ['yes', 'no'],
        'action' => ['next'],
        'end' => [],
    ];

    /** A draft can contain unconnected blocks. Only complete graphs can be executed. */
   public static function validate(array $graph, int $stepCount, bool $complete = true): array {
       self::keys($graph, ['nodes', 'edges']);
       $nodes = $graph['nodes'] ?? null;
       $edges = $graph['edges'] ?? null;
      if (!is_array($nodes) || !array_is_list($nodes) || count($nodes) > 100) {
          throw new \InvalidArgumentException('Le schéma accepte au maximum 100 blocs.');
      }
      if (!is_array($edges) || !array_is_list($edges) || count($edges) > 200) {
          throw new \InvalidArgumentException('Le schéma accepte au maximum 200 liaisons.');
      }

       $types = [];
       $actions = [];
      foreach ($nodes as $node) {
         if (!is_array($node)) {
             throw new \InvalidArgumentException('Bloc invalide.');
         }
          self::validateNode($node);
          $id = $node['id'];
         if (isset($types[$id])) {
             throw new \InvalidArgumentException('Deux blocs ont le même identifiant.');
         }
          $types[$id] = $node['type'];
         if ($node['type'] === 'action') {
             $index = $node['step_index'] ?? null;
            if (!is_int($index) || $index < 0 || $index >= $stepCount || isset($actions[$index])) {
                throw new \InvalidArgumentException('Le bloc doit référencer une étape distincte.');
            }
             $actions[$index] = true;
         }
      }
      if (count($actions) !== $stepCount) {
          throw new \InvalidArgumentException('Chaque étape doit être associée à un bloc du schéma.');
      }
       $counts = array_count_values($types);
      if (($counts['start'] ?? 0) !== 1 || ($complete && empty($counts['end']))) {
          throw new \InvalidArgumentException('Prévoyez un seul départ et au moins une fin pour publier.');
      }

       $outgoing = array_fill_keys(array_keys($types), []);
       $incoming = array_fill_keys(array_keys($types), 0);
      foreach ($edges as $edge) {
         if (!is_array($edge)) {
             throw new \InvalidArgumentException('Liaison invalide.');
         }
          self::keys($edge, ['from', 'port', 'to']);
          $from = $edge['from'] ?? null;
          $to = $edge['to'] ?? null;
          $port = $edge['port'] ?? null;
         if (!is_string($from) || !is_string($to) || !isset($types[$from], $types[$to])) {
             throw new \InvalidArgumentException('Une liaison référence un bloc inconnu.');
         }
         if ($types[$to] === 'start' || !in_array($port, self::PORTS[$types[$from]], true)) {
             throw new \InvalidArgumentException('Entrée ou sortie de liaison invalide.');
         }
         if (isset($outgoing[$from][$port])) {
             throw new \InvalidArgumentException('Une sortie ne peut mener qu’à un seul bloc.');
         }
          $outgoing[$from][$port] = $to;
          ++$incoming[$to];
      }

       $queue = [];
      foreach ($types as $id => $type) {
         if ($complete && count($outgoing[$id]) !== count(self::PORTS[$type])) {
             throw new \InvalidArgumentException('Reliez chaque sortie du bloc ' . $id . '.');
         }
         if ($incoming[$id] === 0) {
            if ($complete && $type !== 'start') {
                throw new \InvalidArgumentException('Le bloc ' . $id . ' est inaccessible depuis le départ.');
            }
             $queue[] = $id;
         }
      }
       // Removing all roots detects cycles even in disconnected parts of a draft.
       $visited = 0;
      while ($queue !== []) {
          $id = array_pop($queue);
          ++$visited;
         foreach ($outgoing[$id] as $to) {
            if (--$incoming[$to] === 0) {
               $queue[] = $to;
            }
         }
      }
      if ($visited !== count($nodes)) {
          throw new \InvalidArgumentException('Le schéma contient une boucle.');
      }
       return $graph;
   }

   private static function validateNode(array $node): void {
       $id = $node['id'] ?? null;
       $type = $node['type'] ?? null;
      if (!is_string($id) || !preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/D', $id)) {
          throw new \InvalidArgumentException('Identifiant de bloc invalide.');
      }
      if (!is_string($type) || !isset(self::PORTS[$type])) {
          throw new \InvalidArgumentException('Type de bloc inconnu.');
      }
       $extra = match ($type) {
           'action' => ['step_index'],
           'condition' => ['name', 'conditions', 'condition_operator'],
           default => [],
       };
         self::keys($node, array_merge(['id', 'type', 'x', 'y'], $extra));
      foreach (['x', 'y'] as $axis) {
         $coordinate = $node[$axis] ?? null;
         if (!is_int($coordinate) || $coordinate < 0 || $coordinate > 100000) {
             throw new \InvalidArgumentException('Position de bloc invalide.');
         }
      }
      if ($type === 'condition') {
         if (!in_array($node['condition_operator'] ?? null, ['AND', 'OR'], true)) {
             throw new \InvalidArgumentException('Choisissez ET ou OU pour la décision.');
         }
         if (isset($node['name']) && (!is_string($node['name']) || mb_strlen($node['name']) > 255)) {
             throw new \InvalidArgumentException('Le libellé de la décision dépasse 255 caractères ou est invalide.');
         }
      }
   }

   private static function keys(array $object, array $allowed): void {
      if (array_diff_key($object, array_flip($allowed)) !== []) {
          throw new \InvalidArgumentException('Propriété de schéma non autorisée.');
      }
   }

    /** Return the index in the immutable snapshot, independently of array order. */
   public static function start(array $graph): int {
      foreach ($graph['nodes'] as $index => $node) {
         if ($node['type'] === 'start') {
            return $index;
         }
      }
       throw new \LogicException('Le schéma ne contient aucun départ.');
   }

   public static function destination(array $graph, string $from, string $port): int {
      foreach ($graph['edges'] as $edge) {
         if ($edge['from'] === $from && $edge['port'] === $port) {
            $index = array_search($edge['to'], array_column($graph['nodes'], 'id'), true);
            if ($index !== false) {
                return $index;
            }
            break;
         }
      }
       throw new \LogicException('La sortie sélectionnée ne mène à aucun bloc.');
   }
}
