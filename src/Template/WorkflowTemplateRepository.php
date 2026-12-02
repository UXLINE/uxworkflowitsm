<?php

/**
 * ---------------------------------------------------------------------
 * glpiworkflow - src/Template/WorkflowTemplateRepository.php
 * Dépôt des modèles de workflows JSON embarqués dans le plugin.
 * ---------------------------------------------------------------------
 *
 * @since 1.7.0
 */

declare(strict_types=1);

namespace GlpiPlugin\Glpiworkflow\Template;

/**
 * Charge uniquement les modèles JSON présents dans resources/workflow_templates.
 * Aucun chemin fourni par l'utilisateur n'est utilisé directement.
 *
 * @since 1.7.0
 */
final class WorkflowTemplateRepository
{
   private const MAX_TEMPLATE_BYTES = 1048576;

    /**
     * Retourne les métadonnées de tous les modèles natifs valides.
     *
     * @return array<int, array<string, mixed>>
     *
     * @since 1.7.0
     */
   public function listNativeTemplates(): array {
       $templates = [];
       $files = glob($this->getTemplateDirectory() . '/*.json');

      if ($files === false) {
          return [];
      }

       sort($files, SORT_STRING);

      foreach ($files as $file) {
         try {
             $template = $this->loadFile($file);
         } catch (\RuntimeException) {
             continue;
         }

          $templates[] = [
            'key'           => (string) ($template['key'] ?? ''),
            'name'          => (string) ($template['name'] ?? ''),
            'description'   => (string) ($template['description'] ?? ''),
            'category'      => (string) ($template['category'] ?? ''),
            'risk_level'    => (string) ($template['risk_level'] ?? 'medium'),
            'prerequisites' => is_array($template['prerequisites'] ?? null)
                ? $template['prerequisites']
                : [],
            'variables'     => is_array($template['variables'] ?? null)
                ? $template['variables']
                : [],
            'step_count'    => is_array($template['workflow']['steps'] ?? null)
                ? count($template['workflow']['steps'])
                : 0,
          ];
      }

       return $templates;
   }

    /**
     * Charge un modèle natif par sa clé.
     *
     * @param string $key
     *
     * @return array<string, mixed>
     *
     * @since 1.7.0
     */
   public function getNativeTemplate(string $key): array {
      if (!preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/', $key)) {
          throw new \RuntimeException(__('Clé de modèle invalide.'));
      }

       $file = $this->getTemplateDirectory() . '/' . $key . '.json';
      if (!is_file($file)) {
          throw new \RuntimeException(__('Modèle de workflow introuvable.'));
      }

       return $this->loadFile($file);
   }

    /**
     * Décode un modèle JSON reçu depuis l'interface.
     *
     * @param string $json
     *
     * @return array<string, mixed>
     *
     * @since 1.7.0
     */
   public function decodeUploadedTemplate(string $json): array {
      if ($json === '' || strlen($json) > self::MAX_TEMPLATE_BYTES) {
          throw new \RuntimeException(__('Le fichier JSON est vide ou dépasse 1 Mo.'));
      }

      try {
          $decoded = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
      } catch (\JsonException $exception) {
          throw new \RuntimeException(
              sprintf(__('JSON invalide : %s'), $exception->getMessage()),
              0,
              $exception
          );
      }

      if (!is_array($decoded)) {
          throw new \RuntimeException(__('Le document JSON doit contenir un objet à la racine.'));
      }

       return $decoded;
   }

    /**
     * @param string $file
     *
     * @return array<string, mixed>
     *
     * @since 1.7.0
     */
   private function loadFile(string $file): array {
       $size = filesize($file);
      if ($size === false || $size <= 0 || $size > self::MAX_TEMPLATE_BYTES) {
          throw new \RuntimeException(__('Taille de modèle JSON invalide.'));
      }

       $content = file_get_contents($file);
      if ($content === false) {
          throw new \RuntimeException(__('Impossible de lire le modèle JSON.'));
      }

       return $this->decodeUploadedTemplate($content);
   }

    /**
     * @return string
     *
     * @since 1.7.0
     */
   private function getTemplateDirectory(): string {
       return dirname(__DIR__, 2) . '/resources/workflow_templates';
   }
}
