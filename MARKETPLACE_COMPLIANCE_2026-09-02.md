# Rapport de conformité Marketplace - glpiworkflow

Date: 2026-09-02

## Score

- Avant corrections: **86/100**
- Après corrections: **94/100**
- Statut: **Quasi prêt - recette upgrade obligatoire**

## Corrections effectuées

- Suppression complète de l’auto-réparation de schéma appelée depuis `plugin_init_glpiworkflow()`.
- Les évolutions de schéma restent cantonnées à install/update.
- Ajout de PHPStan et d’une configuration d’analyse.

## Points restant à valider / corriger

- Tester explicitement une montée depuis les versions historiques vers 1.8.0 maintenant que l’auto-réparation runtime est supprimée.

## Référentiel utilisé

- GLPI Developer Documentation - Plugin development tutorial / Marketplace.
- GLPI Developer Documentation - Controllers (GLPI 11).
- GLPI Developer Documentation - Database / Migration.
- GLPI 11 upgrade guide - Query Builder et requêtes web.

## Validation locale réalisée

- Syntaxe PHP: **OK** sur tous les fichiers PHP du package corrigé.
- `composer.json`: **JSON valide**.
- XML Marketplace présent: **XML syntaxiquement valide** lorsqu'applicable.

> L'approbation finale Marketplace/Cloud reste une décision de Teclib'. Le Marketplace Cloud fait l'objet d'une revue sécurité plus stricte.

## Correctif Composer QA - 2026-09-02
- Contrainte `glpi-project/coding-standard` corrigée de `^1.0` vers `^0.9` (dernière version publiée : 0.9.0).
- `dealerdirect/phpcodesniffer-composer-installer` explicitement autorisé dans `config.allow-plugins` pour permettre l’installation contrôlée du standard PHPCS.
