# GLPIWorkflow 2.1.1 | Revue des trois signaux de sécurité

**1er décembre 2026.** Revue du paquet GLPIWorkflow 2.1.0, suivie d’une correction ciblée dans la version 2.1.1. Le kit d’audit de plugins GLPI 3.0.0 a reproduit la règle, le fichier et les lignes des trois signaux initiaux.

## Décisions

| Signal du rapport 2.1.0 | Qualification | Traitement dans la 2.1.1 |
| --- | --- | --- |
| SEC-04, priorité moyenne, templates/workflow/app.html.twig, ligne 18 | L’expression Twig autorisait le rendu direct d’un fragment HTML. Le contrôleur le fabriquait avec Html::script() à partir de deux chemins fixes et de la version du plugin. La revue de ce flux n’a identifié aucune donnée issue des tickets, du JSON importé ou de la saisie utilisateur. | Rendu direct supprimé. Après contrôle d’accès à la page, le contrôleur déclare les ressources de l’éditeur au gestionnaire de ressources GLPI. GLPI produit les balises. |
| SEC-07, priorité faible, hook.php, lignes 44, 67, 86, 100, 114, 134 et 150 | Sept créations de tables du plugin lors de l’installation ou de la mise à jour. Les noms de six tables viennent de méthodes renvoyant des chaînes fixes. Le septième est écrit directement dans le code. | Exception de création de schéma justifiée et commentée dans la fonction d’installation. |
| SEC-07, priorité faible, src/Schema.php, ligne 95 | Un appel en boucle crée au plus trois tables à partir de trois définitions fixes. Le suffixe du nom de table est aussi vérifié par une liste fermée dans Store::table(). | Exception justifiée et commentée au point où les définitions de tables sont construites. |

## Traçabilité des huit points d’appel SQL

Chaque ligne désigne une instruction dans les sources. Les noms ci-dessous s’ajoutent au préfixe glpi_plugin_glpiworkflow_. Une vérification d’existence précède chaque création.

| Fichier | Ligne 2.1.0 | Ligne 2.1.1 | Tables | Origine du nom |
| --- | ---: | ---: | --- | --- |
| hook.php | 44 | 48 | workflows | Workflow::getTable() |
| hook.php | 67 | 71 | steps | WorkflowStep::getTable() |
| hook.php | 86 | 90 | conditions | WorkflowCondition::getTable() |
| hook.php | 100 | 104 | schedules | WorkflowSchedule::getTable() |
| hook.php | 114 | 118 | executions | WorkflowExecution::getTable() |
| hook.php | 134 | 138 | step_executions | WorkflowStepExecution::getTable() |
| hook.php | 150 | 154 | catalog | Chaîne fixe dans la fonction d’installation |
| src/Schema.php | 95 | 98 | effects, occurrences, events | Clés d’un tableau PHP fixe, contrôlées par Store::table() |

Les colonnes, leurs types, les valeurs par défaut et les index sont définis dans les sources. Sur GLPI 11.0.12 et 12.0.2, DBConnection::getDefaultCharset() et DBConnection::getDefaultCollation() choisissent les valeurs prédéfinies du noyau à partir de sa configuration UTF-8. Aucune valeur de requête HTTP, de ticket ou de workflow importé ne participe à la construction du SQL.

Ces appels définissent des tables MariaDB. Le tutoriel officiel GLPI utilise lui aussi doQuery() pour CREATE TABLE avec les options d’encodage du noyau. Les ajouts de champs et d’index sur des tables existantes passent par Migration. La comparaison des instructions PHP de hook.php et de src/Schema.php entre les deux archives confirme que seuls des commentaires ont été ajoutés. [Tutoriel de développement de plugins GLPI](https://glpi-developer-documentation.readthedocs.io/en/latest/plugins/tutorial.html#installation)

**Critère de réouverture.** Réexaminer ces exceptions si une table, une colonne, une option de schéma ou le texte SQL provient un jour d’un formulaire, d’une API, d’un import ou d’un paramètre libre.

## Qualité du code et périmètre

Le changement fonctionnel concerne le chargement de la feuille de style et des deux scripts du concepteur. Les scripts sont déclarés dans l’ordre graph.js puis workflow.js. La configuration des droits, le moteur de décision, les liaisons enregistrées et les actions sur les tickets conservent leur implémentation de la version 2.1.0.

Le kit regroupe les points d’appel par règle et par fichier. Les deux signaux SEC-07 restent donc visibles après qualification. Le scan emploie les règles d’origine et conserve les deux fichiers dans son périmètre.

## Résultats de recette de la 2.1.1

| Vérification | Résultat observé |
| --- | --- |
| Comparaison par le kit 3.0.0, règles glpi-static-3.0.0 | 2.1.0 : 1 moyen, 2 faibles. 2.1.1 : 0 moyen, 2 faibles, 0 élevé. Le signal Twig a disparu. Le scanner retrouve les huit points d’appel SQL du tableau. |
| Installation neuve, GLPI 11.0.12 et 12.0.2, MariaDB 11.8.9 | Création des dix tables attendues. Un incident et une demande de recette ont produit chacun le seul suivi privé correspondant à leur branche. |
| Mise à jour 2.1.0 vers 2.1.1 | Testée sur GLPI 11.0.12 et 12.0.2 avec des workflows existants. Sur GLPI 11, identifiant, définition, liaisons, activation et révisions du workflow témoin conservés. Sur GLPI 12, comparaison des définitions SQL des dix tables et des quatre workflows témoins avant/après, puis après répétition de la migration, sans différence. |
| Éditeur dans Chromium sur GLPI 11.0.12 et 12.0.2 | Chargement des deux scripts dans l’ordre et de la feuille de style. Import, inversion des deux liaisons, sauvegarde, réouverture, publication, simulation sur deux tickets et contrôle des chemins inversés dans le journal après passage du traitement automatique GLPI. |
| Confirmation d’identité sur GLPI 12.0.2 | Le premier enregistrement a reçu le refus attendu. La confirmation native a abouti dans le second onglet. L’enregistrement et la publication ont réussi après retour dans l’éditeur. |
| Politique de sécurité du contenu (CSP) | Banc complémentaire en Chromium imposant un nonce aux scripts, avec le gabarit GLPI qui les prend en charge. Les deux scripts se sont exécutés et le schéma s’est affiché. Il s’agit d’un test de rendu ciblé. |
| Qualité du code | 105 fichiers PHP vérifiés en syntaxe et par PHPCS avec GlpiStandard 0.9.0. Zéro erreur et zéro avertissement PHPCS. PHPStan niveau 5 avec l’extension GLPI : zéro erreur sur les profils 11.0.12 et 12.0.2. Syntaxe des deux fichiers JavaScript et validation stricte Composer réussies. PHPUnit sur GLPI 11.0.12 avec MariaDB : 34 tests passés, 116 assertions. |

Ces résultats portent sur les trois signaux communiqués et les parcours de recette décrits. L’homologation Marketplace ou Cloud relève de Teclib.
