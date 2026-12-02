<?php

/** Session-bound routes, native GLPI CSRF middleware and contextual authorization. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Controller;

use Glpi\Controller\AbstractController;
use Glpi\Plugin\HookManager;
use GlpiPlugin\Glpiworkflow\Access;
use GlpiPlugin\Glpiworkflow\DefinitionValidator;
use GlpiPlugin\Glpiworkflow\Diagnostic;
use GlpiPlugin\Glpiworkflow\History;
use GlpiPlugin\Glpiworkflow\Recurrence;
use GlpiPlugin\Glpiworkflow\Registry\WorkflowActionRegistry;
use GlpiPlugin\Glpiworkflow\Registry\WorkflowConditionRegistry;
use GlpiPlugin\Glpiworkflow\Store;
use GlpiPlugin\Glpiworkflow\Template\WorkflowTemplateRepository;
use GlpiPlugin\Glpiworkflow\Trigger\TriggerCatalog;
use GlpiPlugin\Glpiworkflow\Workflow;
use GlpiPlugin\Glpiworkflow\WorkflowEngine;
use GlpiPlugin\Glpiworkflow\WorkflowPreview;
use GlpiPlugin\Glpiworkflow\WorkflowService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Routing\Attribute\Route;

final class WorkflowController extends AbstractController
{
    #[Route('/Workflow', name: 'glpiworkflow_home', methods: ['GET'])]
    #[Route('/Workflow/Form', name: 'glpiworkflow_new', methods: ['GET'])]
    #[Route('/Workflow/Designer/{id}', name: 'glpiworkflow_designer', requirements: ['id' => '\d+'], methods: ['GET'])]
   public function page(Request $request, int $id = 0): Response {
       Access::right(READ);
       $newForm = str_ends_with($request->getPathInfo(), '/Form');
      if ($newForm) {
          $id = $request->query->getInt('id');
      }
      if ($id > 0) {
          Access::workflow($id);
      } else if ($newForm) {
          Access::right(CREATE);
      }
       // Register assets only on this page so GLPI emits the versioned tags and CSP nonce.
       $assets = new HookManager('glpiworkflow');
       $assets->registerCSSFile('css/workflow.css');
       $assets->registerJavascriptFile('js/graph.js');
       $assets->registerJavascriptFile('js/workflow.js');
       return $this->render('@glpiworkflow/workflow/app.html.twig', [
           'workflow_id' => $id, 'base_url' => Workflow::webPath(),
           'csrf_token' => version_compare(GLPI_VERSION, '12.0.0', '<') ? \Session::getNewCSRFToken() : '',
           'can_create' => Workflow::canCreate(), 'can_update' => (bool) \Session::haveRight(Workflow::$rightname, UPDATE),
           'active_entity' => (int) ($_SESSION['glpiactive_entity'] ?? 0),
           'new_workflow' => $newForm && $id <= 0,
       ]);
   }

    #[Route('/Workflow/Reauthenticate', name: 'glpiworkflow_reauthenticate', methods: ['GET'])]
   public function reauthenticate(): Response {
       Access::right(READ);
      if (is_callable([Workflow::class, 'checkReAuthenticationOrRedirect'])) {
          Workflow::checkReAuthenticationOrRedirect();
      }
       \Session::addMessageAfterRedirect(
           __('Vous pouvez revenir dans l’onglet du workflow et reprendre votre action.', 'glpiworkflow')
       );
       return new RedirectResponse(Workflow::webPath() . '/Workflow');
   }

    #[Route('/api/workflows', name: 'glpiworkflow_list', methods: ['GET'])]
   public function list(Request $request): Response {
       return $this->respond(function () use ($request): array {
           global $DB;
           Access::right(READ);
           $where = getEntitiesRestrictCriteria(Workflow::getTable(), 'entities_id', '', true) + ['is_deleted' => 0];
           $before = max(0, $request->query->getInt('before'));
         if ($before > 0) {
            $where['id'] = ['<', $before];
         }
           $search = mb_substr($request->query->getString('search'), 0, 100);
         if ($search !== '') {
             $where['name'] = ['LIKE', '%' . addcslashes($search, '%_') . '%'];
         }
           $rows = array_values(iterator_to_array($DB->request(['FROM' => Workflow::getTable(),
               'SELECT' => ['id', 'name', 'comment', 'itil_type', 'entities_id', 'is_active', 'revision', 'next_run_at'],
               'WHERE' => $where, 'ORDER' => 'id DESC', 'LIMIT' => 51])));
           $more = count($rows) > 50;
           $rows = array_slice($rows, 0, 50);
           return ['rows' => $rows, 'next_cursor' => $more ? (int) end($rows)['id'] : 0];
       });
   }

    #[Route('/api/workflows/{id}', name: 'glpiworkflow_load', requirements: ['id' => '\d+'], methods: ['GET'])]
   public function load(int $id): Response {
       return $this->respond(fn(): array => WorkflowService::load($id));
   }

    #[Route('/api/catalog', name: 'glpiworkflow_catalog', methods: ['GET'])]
   public function catalog(Request $request): Response {
       return $this->respond(function () use ($request): array {
           Access::right(READ);
           $type = $request->query->getString('type', 'Ticket');
         if (!in_array($type, Access::TYPES, true)) {
            throw new \InvalidArgumentException('Type invalide.');
         }
           return ['actions' => (new WorkflowActionRegistry())->toArray(),
               'conditions' => (new WorkflowConditionRegistry())->toArray(),
               'fields' => TriggerCatalog::getFields($type), 'operators' => TriggerCatalog::getOperators(),
               'events' => array_merge(TriggerCatalog::getEvents(), [['id' => 'manual', 'name' => 'Manuel'],
                   ['id' => 'scheduled', 'name' => 'Planifié']]),
               'policies' => TriggerCatalog::getPolicies(),
               'lookups' => [
                   'groups' => \GlpiPlugin\Glpiworkflow\Condition\GlpiOptions::groups(),
                   'statuses' => \GlpiPlugin\Glpiworkflow\Condition\GlpiOptions::itilStatuses(),
                   'categories' => \GlpiPlugin\Glpiworkflow\Condition\GlpiOptions::itilCategories(),
                   'tasktemplates' => \GlpiPlugin\Glpiworkflow\Condition\GlpiOptions::taskTemplates(),
                   'calendars' => \GlpiPlugin\Glpiworkflow\Condition\GlpiOptions::fetchCalendars(),
                   'states' => \GlpiPlugin\Glpiworkflow\Condition\GlpiOptions::assetStates(),
                   'requesttypes' => \GlpiPlugin\Glpiworkflow\Condition\GlpiOptions::fetch('glpi_requesttypes', 'name'),
                   'solutiontypes' => \GlpiPlugin\Glpiworkflow\Condition\GlpiOptions::fetch('glpi_solutiontypes', 'name'),
               ],
               'templates' => (new WorkflowTemplateRepository())->listNativeTemplates()];
       });
   }

    #[Route('/api/workflows/{id}/save', name: 'glpiworkflow_save', requirements: ['id' => '\d+'], methods: ['POST'])]
   public function save(Request $request, int $id): Response {
       return $this->respond(function () use ($request, $id): array {
           $body = $this->body($request);
           return WorkflowService::save(
               $id,
               (int) ($body['revision'] ?? -1),
               $body['definition'] ?? [],
               !empty($body['publish'])
           );
       });
   }

    #[Route('/api/workflows/{id}/state', name: 'glpiworkflow_state', requirements: ['id' => '\d+'], methods: ['POST'])]
   public function state(Request $request, int $id): Response {
       return $this->respond(function () use ($request, $id): array {
           $body = $this->body($request);
         if (($body['operation'] ?? '') === 'archive') {
            WorkflowService::archive($id, (int) ($body['revision'] ?? -1));
         } else {
             WorkflowService::setActive($id, (int) ($body['revision'] ?? -1), !empty($body['active']));
         }
           return ['saved' => true];
       });
   }

    #[Route('/api/workflows/{id}/run', name: 'glpiworkflow_run', requirements: ['id' => '\d+'], methods: ['POST'])]
   public function run(Request $request, int $id): Response {
       return $this->respond(function () use ($request, $id): array {
           $body = $this->body($request);
           $workflow = Access::workflow($id, UPDATE, true);
           return ['execution_id' => (new WorkflowEngine())->run(
               $id,
               $workflow->fields['itil_type'],
               (int) ($body['items_id'] ?? 0)
           ), 'status' => 'queued'];
       }, 202);
   }

    #[Route('/api/preview', name: 'glpiworkflow_preview', methods: ['POST'])]
   public function preview(Request $request): Response {
       return $this->respond(function () use ($request): array {
           Access::right(UPDATE);
           $body = $this->body($request);
           $definition = DefinitionValidator::validate($body['definition'] ?? []);
           $dates = [];
           $after = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
         for ($i = 0; $i < 5; $i++) {
            $next = Recurrence::next($definition['schedule'], $after);
            if ($next === null) {
                break;
            }
            $dates[] = $next;
            $after = new \DateTimeImmutable($next, new \DateTimeZone('UTC'));
         }
           $result = ['valid' => true, 'next_dates_utc' => $dates, 'steps' => count($definition['steps'])];
         if (isset($definition['graph'])) {
             $result['nodes'] = count($definition['graph']['nodes']);
         }
         if (!empty($body['items_id'])) {
             $target = Access::target($definition, $definition['itil_type'], (int) $body['items_id'], UPDATE);
             $context = \GlpiPlugin\Glpiworkflow\Trigger\TriggerContext::fromItem($target, 'manual');
             $result['trigger_matches'] = (new \GlpiPlugin\Glpiworkflow\Trigger\TriggerEvaluator())
                 ->matches($definition['trigger_criteria'], $context);
             $result['message'] = 'Lecture seule : aucune action exécutée. Les transitions exigent un événement réel.';
            if ($result['trigger_matches'] && isset($definition['graph'])) {
                 $result = array_replace($result, WorkflowPreview::path($definition, $target));
            }
         }
           return $result;
       });
   }

    #[Route('/api/history/{id}', name: 'glpiworkflow_history', requirements: ['id' => '\d+'], methods: ['GET'])]
   public function history(Request $request, int $id): Response {
       return $this->respond(fn(): array => History::page($id, $request->query->getInt('before')));
   }

    #[Route('/api/executions/{id}', name: 'glpiworkflow_execution', requirements: ['id' => '\d+'], methods: ['GET'])]
   public function execution(int $id): Response {
       return $this->respond(fn(): array => History::detail($id));
   }

    #[Route('/api/executions/{id}/control', name: 'glpiworkflow_control', requirements: ['id' => '\d+'], methods: ['POST'])]
   public function control(Request $request, int $id): Response {
       return $this->respond(function () use ($request, $id): array {
           History::control($id, (string) ($this->body($request)['operation'] ?? ''));
           return ['saved' => true];
       });
   }

    #[Route('/api/templates/{key}', name: 'glpiworkflow_template', requirements: ['key' => '[a-z0-9-]+'], methods: ['GET'])]
   public function template(string $key): Response {
       return $this->respond(function () use ($key): array {
           Access::right(CREATE);
           return (new WorkflowTemplateRepository())->getNativeTemplate($key);
       });
   }

   private function body(Request $request): array {
       $mediaType = strtolower(trim(explode(';', $request->headers->get('Content-Type', ''), 2)[0]));
      if (strlen($request->getContent()) > 1048576 || $mediaType !== 'application/json') {
          throw new \InvalidArgumentException('Corps JSON requis, limité à 1 Mo.');
      }
       return Store::decode($request->getContent());
   }

   private function respond(callable $operation, int $status = 200): JsonResponse {
       $headers = ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff'];
      try {
          return new JsonResponse(
              ['success' => true, 'data' => $operation()],
              $status,
              $headers
          );
      } catch (\InvalidArgumentException | \JsonException $error) {
          return new JsonResponse(['success' => false, 'error' => $error->getMessage()], 422, $headers);
      } catch (HttpExceptionInterface $error) {
          $result = ['success' => false, 'error' => $error->getMessage()];
         if ($error->getStatusCode() === 403 && $error->getMessage() === 'Re-authentication required.') {
             $result['reauthentication_required'] = true;
         }
          return new JsonResponse($result, $error->getStatusCode(), $headers);
      } catch (\Throwable $error) {
          return new JsonResponse(['success' => false, 'error' => Diagnostic::record($error)], 500, $headers);
      }
   }
}
