<?php

/** Plugin records are changed only by validated application services. @since 2.0.0 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow;

trait ManagedRecord
{
   public function prepareInputForAdd($input) {
       return Mutation::allowed() ? parent::prepareInputForAdd($input) : false;
   }

   public function prepareInputForUpdate($input) {
       return Mutation::allowed() ? parent::prepareInputForUpdate($input) : false;
   }

   public function pre_deleteItem() {
       return Mutation::allowed() && parent::pre_deleteItem();
   }

   public function canViewItem(): bool {
      if (!parent::canViewItem()) {
          return false;
      }
       $workflowId = (int) ($this->fields['workflows_id'] ?? 0);
      if (isset($this->fields['steps_id'])) {
          $step = Store::one(Store::table('steps'), ['id' => (int) $this->fields['steps_id']]);
          $workflowId = (int) ($step['workflows_id'] ?? 0);
      }
       $run = $this instanceof WorkflowExecution ? $this->fields : null;
      if (isset($this->fields['executions_id'])) {
          $run = Store::one(Store::table('executions'), ['id' => (int) $this->fields['executions_id']]);
          $workflowId = (int) ($run['workflows_id'] ?? 0);
      }
      if ($this instanceof Workflow) {
          return Access::visible($this->fields);
      }
      if ($workflowId <= 0) {
          return false;
      }
       $workflow = Store::one(Store::table('workflows'), ['id' => $workflowId]);
       return $workflow !== null && Access::visible($workflow)
           && ($run === null || Access::canReadExecution($workflow, $run));
   }

    /** GLPI 12 checks the native sensitive-operation challenge on management routes. */
   protected static function itemTypeRequiresReauthentication(): bool {
       return true;
   }
}
