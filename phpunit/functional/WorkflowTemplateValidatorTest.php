<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - phpunit/functional/WorkflowTemplateValidatorTest.php
 * Tests des contrats JSON des modèles natifs.
 * ---------------------------------------------------------------------
 *
 * @since 1.7.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Tests;

use GlpiPlugin\Glpiworkflow\Template\WorkflowTemplateRepository;
use GlpiPlugin\Glpiworkflow\Template\WorkflowTemplateValidator;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie que les modèles embarqués respectent le contrat d'import.
 *
 * @since 1.7.0
 */
final class WorkflowTemplateValidatorTest extends TestCase
{
    /**
     * Tous les modèles natifs doivent être structurellement valides.
     *
     * @return void
     *
     * @since 1.7.0
     */
   public function testAllNativeTemplatesAreValid(): void {
       $repository = new WorkflowTemplateRepository();
       $validator = new WorkflowTemplateValidator();
       $templates = $repository->listNativeTemplates();

       $this->assertCount(10, $templates);

      foreach ($templates as $metadata) {
          $template = $repository->getNativeTemplate((string) $metadata['key']);
          $validator->validate($template);
          $this->assertSame(2, (int) $template['schema_version']);
      }
   }

    /**
     * Une action arbitraire injectée dans le JSON doit être refusée.
     *
     * @return void
     *
     * @since 1.7.0
     */
   public function testUnknownActionIsRejected(): void {
       $validator = new WorkflowTemplateValidator();
       $template = [
          'schema_version' => 1,
          'key' => 'invalid-action',
          'name' => 'Invalid action',
          'description' => 'Test',
          'category' => 'Test',
          'variables' => [],
          'workflow' => [
              'name' => 'Invalid action',
              'itil_type' => 'Ticket',
              'steps' => [
                  [
                      'name' => 'Danger',
                      'action_class' => 'Malicious\\Arbitrary\\Code',
                      'config' => [],
                      'conditions' => [],
                  ],
              ],
          ],
       ];

       $this->expectException(\RuntimeException::class);
       $validator->validate($template);
   }

    /**
     * Un déclencheur de schéma 2 doit déclarer explicitement son contrat complet.
     *
     * @return void
     *
     * @since 1.8.0
     */
   public function testSchemaTwoTriggerRequiresCriteria(): void {
       $validator = new WorkflowTemplateValidator();
       $template = [
          'schema_version' => 2,
          'key' => 'missing-trigger-criteria',
          'name' => 'Missing trigger criteria',
          'description' => 'Test',
          'category' => 'Test',
          'variables' => [],
          'workflow' => [
              'name' => 'Missing trigger criteria',
              'itil_type' => 'Ticket',
              'trigger' => [
                  'event' => 'item_add',
                  'reexecution_policy' => 'once_per_object',
              ],
              'steps' => [
                  [
                      'name' => 'Follow-up',
                      'action_class' => 'GlpiPlugin\\Glpiworkflow\\Action\\AddFollowupAction',
                      'config' => [],
                      'conditions' => [],
                  ],
              ],
          ],
       ];

       $this->expectException(\RuntimeException::class);
       $this->expectExceptionMessage('criteria');
       $validator->validate($template);
   }
}
