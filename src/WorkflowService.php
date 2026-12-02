<?php

/** Atomic designer persistence with optimistic concurrency and explicit publication. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

final class WorkflowService
{
   public static function load(int $id): array {
       $workflow = Access::workflow($id);
       $definition = Store::decode($workflow->fields['definition']);
       $published = Store::decode($workflow->fields['published_definition']);
       $publishedRevision = $published['publication_revision'] ?? null;
       unset($published['publication_revision']);
       return ['id' => $id, 'revision' => (int) $workflow->fields['revision'],
           'published_revision' => $publishedRevision,
           'draft_differs_from_publication' => $definition !== $published,
           'is_active' => (bool) $workflow->fields['is_active'],
           'definition' => $definition,
           'next_run_at' => Store::utc($workflow->fields['next_run_at']),
           'publisher_users_id' => (int) $workflow->fields['publisher_users_id']];
   }

   public static function save(int $id, int $expectedRevision, array $definition, bool $publish): array {
       Access::right($id > 0 ? UPDATE : CREATE);
      if ($id > 0) {
          $existing = Access::workflow($id, UPDATE, true);
         if ((int) ($definition['entities_id'] ?? -1) !== (int) $existing->fields['entities_id']
              || ($definition['itil_type'] ?? '') !== $existing->fields['itil_type']) {
            throw new \InvalidArgumentException('L’entité et le type sont fixes. Dupliquez le workflow pour les changer.');
         }
      } else {
          (new Workflow())->checkGlobal(CREATE);
      }
       $definition = DefinitionValidator::validate($definition, $publish);
       return Store::transaction(function () use ($id, $expectedRevision, $definition, $publish): array {
           $now = Store::now();
           $values = array_intersect_key($definition, array_flip(['name', 'comment', 'itil_type', 'entities_id', 'is_recursive']));
           $values += ['definition' => Store::json($definition), 'date_mod' => $now, 'revision' => $expectedRevision + 1];
         if ($publish) {
            Access::right(UPDATE);
            $values += ['is_active' => 1, 'publisher_users_id' => (int) \Session::getLoginUserID(),
                'publisher_profiles_id' => (int) $_SESSION['glpiactiveprofile']['id'],
                'published_definition' => Store::json($definition + ['publication_revision' => $expectedRevision + 1]),
                'next_run_at' => Store::fromUtc(Recurrence::next($definition['schedule'], new \DateTimeImmutable('now', new \DateTimeZone('UTC')))),
                'schedule_occurrence' => null, 'schedule_cursor' => 0];
         }
         if ($id === 0) {
             $workflow = new Workflow();
             $values += ['date_creation' => $now, 'users_id' => (int) \Session::getLoginUserID()];
             $id = (int) Mutation::perform(fn() => $workflow->add($values));
            if (!$id) {
                throw new \RuntimeException('Création du workflow refusée.');
            }
         } else {
             $affected = Store::update(Workflow::getTable(), $values, ['id' => $id, 'revision' => $expectedRevision]);
            if ($affected !== 1) {
                 throw new \Symfony\Component\HttpKernel\Exception\ConflictHttpException('Une autre personne a modifié ce workflow. Rechargez avant de sauvegarder.');
            }
             \Log::history($id, Workflow::class, [0, 'Révision ' . $expectedRevision, 'Révision ' . ($expectedRevision + 1)]);
         }
           self::event($id, (int) $definition['entities_id'], $publish ? 'published' : 'saved', 'Révision ' . ($expectedRevision + 1));
           return self::load($id);
       });
   }

   public static function setActive(int $id, int $revision, bool $active): void {
       $workflow = Access::workflow($id, UPDATE, true);
      if ($active && empty($workflow->fields['published_definition'])) {
          throw new \InvalidArgumentException('Publier une définition avant l’activation.');
      }
       Store::transaction(function () use ($id, $revision, $active, $workflow): void {
         if (Store::update(
                   Workflow::getTable(),
                   ['is_active' => (int) $active, 'revision' => $revision + 1],
                   ['id' => $id, 'revision' => $revision]
               ) !== 1
           ) {
            throw new \Symfony\Component\HttpKernel\Exception\ConflictHttpException('Le workflow a changé. Rechargez la page.');
         }
           self::event($id, (int) $workflow->fields['entities_id'], $active ? 'enabled' : 'disabled', '');
       });
   }

   public static function archive(int $id, int $revision): void {
       $workflow = Access::workflow($id, DELETE, true);
       Store::transaction(function () use ($id, $revision, $workflow): void {
         if (Store::update(
                   Workflow::getTable(),
                   ['is_deleted' => 1, 'is_active' => 0, 'revision' => $revision + 1],
                   ['id' => $id, 'revision' => $revision]
               ) !== 1
           ) {
            throw new \Symfony\Component\HttpKernel\Exception\ConflictHttpException('Le workflow a changé.');
         }
           self::event($id, (int) $workflow->fields['entities_id'], 'archived', 'Historique conservé.');
       });
   }

   public static function event(int $id, int $entity, string $event, string $detail): void {
       Store::insert(Store::table('events'), ['workflows_id' => $id, 'entities_id' => $entity,
           'users_id' => (int) \Session::getLoginUserID(), 'event' => $event,
           'detail' => $detail, 'created_at' => Store::now()]);
   }
}
