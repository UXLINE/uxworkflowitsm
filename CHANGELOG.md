# Changelog - glpiworkflow

## [2.1.2] - 2026-12-02

- Le panneau de paramétrage présente trois rubriques successives. « Planifier les occurrences » porte désormais le numéro 3.
- Ajout des captures du concepteur et du mode opératoire de prise en main.

## [2.1.1] - 2026-12-01

- L’éditeur déclare ses deux scripts et sa feuille de style auprès de GLPI. Le gabarit Twig ne reçoit plus de HTML préassemblé.
- Documentation des noms de tables, définitions de colonnes et options GLPI employés dans les créations de tables du plugin. Les requêtes DDL de la 2.1.0 sont conservées.

## [2.1.0] - 2026-12-01

- Conception visuelle des workflows par placement de blocs et liaison de leurs sorties.
- Embranchements Oui/Non évalués sur l’objet GLPI pendant l’exécution.
- Conservation de la disposition dans le brouillon, la publication et l’export JSON.
- Prise en charge des workflows 2.0.0 sans graphe et de leurs exécutions déjà en file.
- Recette Incident / Demande avec contrôle du journal et des suivis privés.

## [1.8.0] - 2026-08-14

### Ajouté
- Déclenchement métier explicite avec événement, critères d'entrée et politique de réexécution.
- Critères d'état et opérateur de transition `devient`.
- Trois politiques : `once_per_object`, `once_per_transition`, `on_matching_event`.
- Configuration visuelle du déclenchement dans le Designer, sans JSON technique affiché.
- Contexte de hook dédié utilisant `fields`, `updates` et `oldvalues` de GLPI lors des mises à jour.
- Garde de récursion lors des actions du workflow.
- Marquage `is_obsolete` pour remplacer une ancienne exécution encore en attente lors d'une nouvelle transition.
- Schéma JSON de template version 2 et conversion contrôlée des déclencheurs de schéma 1 compatibles.

### Modifié
- Les 10 modèles natifs utilisent le schéma 2.
- Le modèle de relance d'un ticket en attente utilise `status devient En attente` avec une exécution par transition.
- Les informations générales du workflow sont maintenant réellement enregistrées depuis le Designer.
- Les exécutions remplacées sont exclues des reprises manuelles et des statistiques d'attente.
- Le type historique `Project` reste éditable, mais le Designer indique explicitement que le déclenchement automatique n'est pas disponible pour ce type.

## [1.7.3] - 2026-08-14

### Corrigé

- Correction de l'import des paramètres configurables des modèles natifs et JSON avec Symfony HttpFoundation.
- Le tableau POST `mapping[...]` est maintenant lu avec `InputBag::all('mapping')` au lieu de `InputBag::get('mapping', [])`.
- Le badge de version de la page Workflows est désormais alimenté par `PLUGIN_GLPIWORKFLOW_VERSION` et n'est plus codé en dur.
- Suppression du caractère de ponctuation banni dans l'ensemble des fichiers texte du livrable.

## [1.7.2] - 2026-08-14

### Corrige

- Suppression du caractere tiret cadratin dans les 10 modeles configurables de la bibliotheque.
- Remplacement par le tiret simple dans les noms et libelles des variables.
- Correction du meme caractere dans l'ecran de configuration des modeles et dans les composants techniques associes.

Toutes les modifications notables de ce projet sont documentées dans ce fichier.
Format : [Keep a Changelog](https://keepachangelog.com/fr/1.0.0/)

---


## [1.7.1] - 2026-08-14

### Corrigé
- La zone d'import JSON est désormais affichée directement sur la page **Workflows ITSM** pour les profils disposant du droit de création.
- Le bouton de bibliothèque est renommé **Modèles prêts à l’emploi** afin de distinguer clairement l'import de fichier de la bibliothèque native.
- Ajout d'un badge de version `glpiworkflow 1.7.1` sur la page de liste pour vérifier visuellement que la bonne version est chargée.

### Sécurité
- Le formulaire d'import conserve le jeton CSRF GLPI et utilise la route Symfony sécurisée existante.
- Aucun changement sur la validation JSON : taille maximale 1 Mo, extension `.json`, validation du schéma métier et contrôle des actions/conditions autorisées.

## [1.7.0] - 2026-08-14

### Ajouté
- Bibliothèque de **10 modèles de workflows natifs** au format JSON.
- Import de modèles JSON depuis l'interface avec prévisualisation et mapping des références GLPI.
- Validation stricte des actions, conditions, variables et placeholders avant écriture.
- JSON Schema `resources/workflow-template.schema.json`.
- Filtre de déclenchement au niveau workflow (`trigger_condition_class` + `trigger_parameters`).
- Catalogue cible documenté de 25 workflows dans `docs/WORKFLOW_TEMPLATE_CATALOG.md`.

### Sécurité
- Les modèles importés sont toujours créés **inactifs**.
- Aucun fichier Python ou SQL n'est accepté ou exécuté.
- Taille d'import JSON limitée à 1 Mo.
- Les FQCN d'actions et conditions doivent exister dans les registres du plugin.

### Technique
- Nouvelles routes dans `src/Controller/WorkflowTemplateController.php`.
- Nouvelles classes PSR-4 dans `src/Template/`.
- Les nouvelles colonnes sont ajoutées via `Migration`; aucune requête SQL brute supplémentaire n'est introduite par cette fonctionnalité.

## [1.0.2] - 2026-06-03

### Corrigé - Plugin activé mais aucune interface visible

Trois causes combinées empêchaient l'apparition du menu et des interfaces.

**Cause 1 - `getMenuContent()`, `getMenuName()`, `getIcon()`, `getSearchURL()`, `getFormURL()` absents de `Workflow.php`**
GLPI 11 ignore silencieusement un `MENU_TOADD` si la classe référencée n'implémente pas `getMenuContent()`. Cette méthode est le point d'entrée que GLPI appelle pour décider de l'affichage et construire les liens du menu. Les méthodes `getMenuName()`, `getIcon()`, `getSearchURL()` et `getFormURL()` sont ses dépendances obligatoires.

**Cause 2 - Droit `glpiworkflow::workflow` non attribué à aucun profil après installation**
`ProfileRight::addProfileRights()` déclare l'existence du droit dans la table mais ne l'attribue à aucun profil. Ajout de `glpiworkflow_grant_superadmin_rights()` dans `hook.php`, appelée depuis `plugin_glpiworkflow_install()`, qui insère `ALLSTANDARDRIGHT` pour tous les profils d'interface `central` n'ayant pas encore le droit.

**Cause 3 - `MENU_TOADD` conditionné à `Session::haveRight()` dans `plugin_init_*()`**
Au moment où `plugin_init_glpiworkflow()` est appelé, la session PHP peut ne pas encore être initialisée, donc `Session::haveRight()` retourne `false` et le hook n'est jamais enregistré. Suppression du `if (Session::haveRight(...))` - GLPI 11 appelle lui-même `getMenuContent()` au rendu, c'est là que le droit doit être vérifié (ce qui est déjà le cas via `canView()`).

### Historique des blocages (référence section 12 de SPEC-GLPI-WF-001)
| Symptôme | Cause | Résolution |
|---|---|---|
| Plugin activé, aucun menu visible | `getMenuContent()` absent + droit non attribué + `Session::haveRight()` prématuré dans `plugin_init_*()` | Implémenter les 5 méthodes menu dans `Workflow.php`, ajouter `glpiworkflow_grant_superadmin_rights()` dans `hook.php`, supprimer le `if` de droit dans `plugin_init_glpiworkflow()` |

---

## [1.0.1] - 2026-06-03

### Corrigé
- **Écart MO v2.0 §5.5.2** - Ajout de `plugin_glpiworkflow_update()` dans `hook.php`.
- **Écart MO v2.0 §5.12 S-08** - Typage `string` sur `$rightname` dans les 6 classes métier.

---

## [1.0.0] - 2026-06-01

### Ajouté
- Interface designer drag & drop pour la création de workflows ITSM
- Support des types ITIL : Ticket, Problème, Changement, Projet
- Actions prédéfinies : Ouvrir ticket demande, Ajouter tâche, Ajouter suivi, Ajouter solution/résoudre, Changer statut, Affecter groupe
- Conditions d'activation par étape : étape précédente résolue, ticket ouvert depuis N heures, pièce jointe ajoutée
- Opérateurs logiques AND / OR entre conditions
- Pilotage : activation/désactivation par workflow et par étape
- Plages d'activation avec liaison calendrier GLPI
- Journal d'exécution complet (workflow + étapes)
- Déclenchement synchrone via hooks GLPI (item_add, item_update)
- Déclenchement asynchrone via CronTask GLPI
- Catalogue d'actions extensible via WorkflowActionRegistry
- Composants Vue.js SFC Composition API (WorkflowDesigner, ActionTile, ConditionEditor)
- Contrôleurs Symfony PSR-4 dans src/Controller/
- Tests PHPUnit héritant de DbTestCase
- Conformité PSR-12 complète

## [1.0.3] - 2026-06-03

### Corrigé - Erreur rouge lors du clic "Mettre à jour" dans Administration > Plugins

Trois causes combinées provoquaient une erreur fatale durant `plugin_glpiworkflow_update()`.

**Cause A - `Config::getConfigurationValues()` retourne `false` si le contexte `plugin:glpiworkflow` n'existe pas encore dans `glpi_configs`**
Sur les instances n'ayant jamais eu de configuration stockée, la fonction retourne `false` et non un tableau vide. `array_key_exists()` appelé sur `false` lève une `TypeError` fatale. Correction : normalisation systématique `is_array($raw) ? $raw : []` avant toute itération.

**Cause B - `executeMigration()` appelé après `glpiworkflow_grant_superadmin_rights()` dans `install()`**
Les `$DB->insert()` directs dans `grant_superadmin_rights()` pouvaient entrer en conflit avec la transaction interne de `Migration`. Correction : `executeMigration()` est désormais appelé en premier, avant tout INSERT direct.

**Cause C - `glpiworkflow_grant_superadmin_rights()` absente de `plugin_glpiworkflow_update()`**
La fonction de mise à jour ne réattribuait pas les droits sur les instances existantes. Les profils déjà installés avant v1.0.2 restaient sans droit. Correction : `grant_superadmin_rights()` est maintenant appelée dans `_update()` ET dans `_install()`.

**Correction mineure - `$existing->count()` remplacé par `current()` + `COUNT`**
`DBmysqlIterator::count()` peut se comporter différemment selon le pilote. Remplacement par une requête `COUNT` + `current()` sur le résultat, qui est la forme robuste documentée dans GLPI 11.

## [1.0.4] - 2026-06-03 ⚠ CORRECTIF CRITIQUE

### Corrigé - Fatal Compile Error bloquant la mise à jour

```
Type of GlpiPlugin\Glpiworkflow\Workflow::$rightname must not be defined
(as in class CommonGLPI) at Workflow.php line 26
```

**Cause racine - Le typage `string` ajouté en v1.0.1 (point S-08 du MO v2) est INCOMPATIBLE avec le code source réel de GLPI 11.**

La classe `CommonGLPI` - ancêtre de `CommonDBTM` et `CommonDBChild` - déclare `public static $rightname` **sans type**. En PHP, une propriété redéclarée dans une classe enfant DOIT conserver exactement la même signature de typage que le parent. Ajouter `: string` viole cette règle et produit une `Fatal Compile Error` qui empêche le chargement de la classe, donc toute opération sur le plugin (mise à jour incluse).

**Résolution** : retrait du typage `string` sur `$rightname` dans les 6 classes métier. La propriété redevient `public static $rightname` (non typée), conforme à `CommonGLPI`.

### ⚠ Leçon historisée - NE PAS RÉINTRODUIRE

Le point **S-08 du MO-GLPI-PLUGIN-002 v2.0** (« $rightname déclaré string, PHP 8.1 ») est **ERRONÉ pour toute classe héritant de la hiérarchie CommonGLPI/CommonDBTM/CommonDBChild**. Le code source de GLPI fait foi sur la documentation.

**Règle définitive** : ne JAMAIS typer une propriété qui redéclare un membre d'une classe parente GLPI non typée. Concerne notamment : `$rightname`, `$dohistory`, `$itemtype`, `$items_id`, `$table`. Le typage strict (`declare(strict_types=1)`, typage des arguments et retours de méthodes) reste valide et obligatoire - il ne s'applique qu'aux signatures de méthodes du plugin, jamais aux propriétés héritées.

### Vérifié
- Audit complet des propriétés redéclarées : `$rightname`, `$dohistory`, `$itemtype`, `$items_id` toutes non typées (conformes parents GLPI).
- Aucune autre Compile Error de ce type possible dans le code.

## [1.0.5] - 2026-06-03 ⚠ CORRECTIF CRITIQUE (suite)

### Corrigé - Fatal Compile Error sur les méthodes redéfinies

```
Declaration of GlpiPlugin\Glpiworkflow\Workflow::getSearchURL(bool $full = true): string
must be compatible with CommonGLPI::getSearchURL($full = true) at Workflow.php line 83
```

**Cause racine - même nature que v1.0.4, mais sur les MÉTHODES au lieu des propriétés.**

Les méthodes du noyau GLPI (`getSearchURL`, `getFormURL`, `getMenuName`, `getMenuContent`, `getIcon`, `getTypeName`, `getTable`, `defineTabs`, `showForm`, `cronInfo`, `canView`, `canCreate`) sont déclarées SANS typage d'argument ni de retour dans `CommonGLPI`/`CommonDBTM`. PHP impose qu'une méthode redéfinie ait une signature compatible avec le parent : ajouter `: string`, `: array|false`, `bool $full`, etc. rompt cette compatibilité → Fatal Compile Error au chargement de la classe.

Confirmé par la documentation officielle GLPI (tutoriel plugin : `static function getMenuName($nb = 0)`, `static function getMenuContent()` - sans typage).

**Résolution** : retrait de tout typage (arguments ET retour) sur les méthodes redéfinissant le noyau GLPI, dans les 6 classes métier. Les méthodes PROPRES au plugin (`getStepsForWorkflow`, `updateOrder`, `getConditionsForStep`, `isActiveForWorkflow`, `cronExecuteScheduledWorkflows`) conservent leur typage - elles n'overrident rien. Les méthodes des contrôleurs Symfony (routes) conservent aussi leur typage.

### ⚠ Règle consolidée (généralise v1.0.4)

Dans une classe héritant de la hiérarchie GLPI (`CommonGLPI`/`CommonDBTM`/`CommonDBChild`) :
- **Propriétés héritées** (`$rightname`, `$dohistory`, `$itemtype`, `$items_id`, `$table`) : JAMAIS de typage.
- **Méthodes héritées redéfinies** (`getSearchURL`, `getFormURL`, `getMenuName`, `getMenuContent`, `getIcon`, `getTypeName`, `getTable`, `defineTabs`, `showForm`, `cronInfo`, `canView`, `canCreate`, `prepareInputForAdd`, `post_addItem`, `rawSearchOptions`, etc.) : JAMAIS de typage d'argument ni de retour - copier la signature exacte du parent.
- **Méthodes et propriétés PROPRES au plugin** : typage strict obligatoire (recommandation MO).
- `declare(strict_types=1)` reste obligatoire en tête de chaque fichier.

## [1.0.6] - 2026-06-03 ⚠ CORRECTIF CRITIQUE (final de la série typage)

### Corrigé - Fatal Compile Error sur canCreate()/canView()

```
Declaration of Workflow::canCreate() must be compatible with CommonGLPI::canCreate(): bool
```

**Cause racine - La règle "ne jamais typer les méthodes héritées" (v1.0.5) était une SUR-GÉNÉRALISATION.**

Le noyau GLPI 11 mélange méthodes typées et non typées. La vérité a été établie en lisant le code source réel dans le conteneur (`/var/www/glpi/src/CommonGLPI.php` et `CommonDBTM.php`) :

| Méthode | Signature réelle GLPI 11 | Typage |
|---|---|---|
| `getTypeName($nb = 0)` | CommonGLPI:116 | sans type |
| `canCreate(): bool` | CommonGLPI:172 | **typée bool** |
| `canView(): bool` | CommonGLPI:185 | **typée bool** |
| `defineTabs($options = [])` | CommonGLPI:285 | sans type |
| `getMenuContent()` | CommonGLPI:422 | sans type |
| `getMenuName()` | CommonGLPI:563 | sans type |
| `getSearchURL($full = true)` | CommonGLPI:860 | sans type |
| `getFormURL($full = true)` | CommonGLPI:873 | sans type |
| `getTable($classname = null)` | CommonDBTM:228 | sans type |
| `showForm($ID, array $options = [])` | CommonDBTM:539 | sans type |
| `getIcon()` | CommonDBTM:5860 | sans type |

**Résolution** : ajout de `: bool` sur `canView()` et `canCreate()` dans `Workflow.php` ; toutes les autres méthodes redéfinies restent sans type. Les 5 autres classes ne redéfinissent que `getTypeName()` et `getTable()` (non typées) - déjà conformes.

### ⚠ Règle DÉFINITIVE (remplace v1.0.4 et v1.0.5)

Une méthode/propriété redéfinie doit copier EXACTEMENT la signature du parent GLPI - ni plus, ni moins de typage. La seule façon fiable de la connaître est de lire le code source de la version GLPI cible :
```
docker exec <conteneur> grep -nE "function (nom_methode)" /var/www/glpi/src/CommonGLPI.php
docker exec <conteneur> grep -nE "function (nom_methode)" /var/www/glpi/src/CommonDBTM.php
```
Propriétés héritées ($rightname, $dohistory, $itemtype, $items_id, $table) : jamais typées.
M©thodes propres au plugin : typage strict obligatoire.

## [1.0.7] - 2026-06-03 ⚠ Correctif droits (idempotence)

### Corrigé - Duplicate entry sur glpi_profilerights

```
Duplicate entry '2-glpiworkflow::workflow' for key 'unicity'
INSERT INTO glpi_profilerights (profiles_id, name) VALUES ('2', 'glpiworkflow::workflow')
```

**Note positive** : cette erreur prouve que TOUS les problèmes de typage (v1.0.4 à v1.0.6) sont résolus - la classe se charge, le code s'exécute, on en est à l'étape données.

**Cause** : `ProfileRight::addProfileRights(['glpiworkflow::workflow'])` n'est PAS idempotent. Le droit ayant déjà été inséré lors d'une tentative d'installation antérieure, le ré-insert viole la contrainte d'unicité `(profiles_id, name)`.

**Résolution** :
- Suppression des deux appels à `ProfileRight::addProfileRights()` dans `install()` et `update()`.
- `glpiworkflow_grant_superadmin_rights()` réécrite avec `$DB->updateOrInsert()` (primitive idempotente GLPI) : UPDATE si la ligne `(profiles_id, name)` existe, INSERT sinon. Plus aucun risque de doublon, quel que soit l'état antérieur de la base.

### Règle historisée
Pour toute écriture de droits/config dans hook.php d'un plugin GLPI, utiliser `$DB->updateOrInsert()` plutôt que `ProfileRight::addProfileRights()` ou `$DB->insert()` : seul `updateOrInsert()` garantit l'idempotence indispensable aux réinstallations et montées de version.

## [1.0.8] - 2026-06-03 ⚠ Correctif runtime (cast bool)

### Corrigé - TypeError au rendu du menu

```
Workflow::canView(): Return value must be of type bool, int returned
at Workflow.php:229 (appelée via getMenuContent() → Html::generateMenuSession())
```

**Cause** : la signature `canView(): bool` (imposée par le parent CommonGLPI, cf. v1.0.6) est correcte, mais `Session::haveRight()` retourne un INT (masque de bits), pas un bool. Sous `declare(strict_types=1)`, PHP refuse la conversion implicite int→bool sur un retour typé → TypeError à l'exécution (runtime, donc absente du log de compilation, d'où la difficulté à la localiser).

Déclenchée au moment où GLPI construit le menu : `getMenuContent()` appelle `canView()`.

**Résolution** : cast explicite `return (bool) Session::haveRight(...)` dans `canView()` et `canCreate()`.

### Règle historisée
Quand une méthode redéfinie est typée `: bool` (parce que le parent GLPI l'impose) MAIS retourne le résultat d'une fonction GLPI faiblement typée (`Session::haveRight()`, `Session::haveRightsAnd()` → renvoient int), TOUJOURS caster : `return (bool) ...`. Le typage de signature et le typage de valeur de retour sont deux contraintes distinctes sous strict_types.

### Audit complet effectué
Toutes les méthodes `: bool` du plugin vérifiées : seules canView/canCreate étaient concernées. Les evaluate() des conditions et isActiveForWorkflow() retournent déjà de vrais booléens.

## [1.0.9] - 2026-06-03 ⚠ Correctif templates Twig

### Corrigé - Interfaces inaccessibles (erreur de rendu Twig)

Après résolution des droits (reconnexion), l'accès aux pages du plugin renvoyait "Une erreur est survenue". Deux causes :

**Cause A - Layout Twig inexistant**
```
Unable to find template "layout/page_with_tabs.html.twig"
```
Le layout `page_with_tabs.html.twig` n'existe pas dans GLPI 11. Les layouts réels (vérifiés dans /var/www/glpi/templates/layout/) sont : `page_skeleton`, `page_without_tabs`, `page_card_notlogged`. Correction : tous les templates étendent désormais `layout/page_without_tabs.html.twig` avec ses blocs réels `content_title` et `content_body` (et non `main_content`/`content_header_title` qui n'existent pas).

**Cause B - Route API inexistante**
Le template list.html.twig appelait `path('glpiworkflow_api_list')`, route jamais déclarée → exception Twig. Ajout de la route `glpiworkflow_api_list` (méthode `listApi`) dans WorkflowApiController.

**Cause C - Génération d'URL avec placeholder**
`path('...', {'id': '__ID__'})` remplacé par `path('...', {'id': 0})` + remplacement JS du `0` final par l'ID réel.

### Templates réécrits
list, form, designer, catalog : tous en `page_without_tabs`, formulaire autonome sans dépendance aux macros `fields_macros` ni à `generic_show_form` (dont l'existence n'est pas garantie). Icônes en `ti ti-*` (Tabler, natif GLPI 11).

### Règle historisée
Avant d'étendre un layout ou template GLPI dans un plugin, vérifier son existence ET ses noms de blocs réels : `docker exec <c> ls /var/www/glpi/templates/layout/` puis `cat` du layout pour lire ses `{% block %}`. Ne jamais supposer le nom d'un template/bloc.

## [1.0.10] - 2026-06-03 - Correctif chargement liste (fetch 404)

### Corrigé - "Erreur de chargement" dans le tableau des workflows

La page s'affiche, mais l'appel AJAX de la liste renvoyait 404 côté JS - alors que l'URL tapée directement dans le navigateur renvoie bien `{"workflows":[]}`. Donc l'API fonctionne ; seul le fetch ciblait la mauvaise URL.

**Cause** : `path('glpiworkflow_api_list')` peut générer une URL SANS slash initial. `fetch()` la résout alors relativement à la page courante (`/plugins/glpiworkflow/Workflow`), tapant sur `/plugins/glpiworkflow/plugins/glpiworkflow/ajax/...` → 404 (réponse HTML, d'où l'échec du .json()).

**Résolution** :
- Fonction `abs()` qui garantit un slash initial sur toutes les URLs générées par `path()` → chemin absolu depuis la racine du domaine.
- Ajout `credentials: 'same-origin'` et en-tête `X-Requested-With: XMLHttpRequest` au fetch.
- Contrôle `if (!r.ok) throw` avant le parsing JSON pour un diagnostic clair.

### Règle historisée
Dans un template Twig de plugin GLPI, ne jamais passer directement le retour de `path()` à `fetch()` : préfixer d'un slash initial (chemin absolu) pour éviter une résolution relative en 404. Toujours ajouter `credentials: 'same-origin'` aux appels fetch vers les routes GLPI.

## [1.0.11] - 2026-06-03 - Correctif path() Twig non résolu

### Corrigé - fetch tape sur /glpiworkflow_api_list (nom de route brut)

La fonction Twig `path('glpiworkflow_api_list')` ne retournait PAS le chemin de la route mais son NOM littéral. Le fetch ciblait donc `/glpiworkflow_api_list` → 404. Dans cette version de GLPI 11, `path()` ne résout pas les routes de plugin comme attendu.

**Résolution** : suppression de TOUS les `path()` dans les templates (list, form, designer, catalog). Remplacement par les chemins absolus en dur, basés sur les routes réellement déclarées dans les contrôleurs :
- `/plugins/glpiworkflow/Workflow` (liste)
- `/plugins/glpiworkflow/Workflow/Form` et `/Form/{id}` (création/édition)
- `/plugins/glpiworkflow/Workflow/Designer/{id}` (designer)
- `/plugins/glpiworkflow/ActionCatalog` (catalogue)
- `/plugins/glpiworkflow/ajax/Workflow/list` (API liste)
- `/plugins/glpiworkflow/ajax/Workflow/{id}/toggle` (activation)

### Règle historisée
Dans les templates Twig de plugin GLPI 11, ne pas se fier à `path('nom_route')` : il peut retourner le nom de route au lieu du chemin. Utiliser les chemins absolus en dur préfixés par `/plugins/<plugin>`, basés sur les attributs #[Route] des contrôleurs.

## [1.0.12] - 2026-06-03 - Correctif enregistrement workflow (POST 500)

### Corrigé - "Une erreur est survenue" après enregistrement d'un workflow

Le POST sur /Workflow/Form créait potentiellement le workflow mais renvoyait un 500. Deux causes corrigées (la même racine que les corrections précédentes) :

**Cause A - generateUrl() ne résout pas les routes de plugin**
La redirection finale `$this->redirect($this->generateUrl('glpiworkflow_workflow_designer'))` échoue, comme path() côté Twig. Remplacé par `RedirectResponse` vers une URL en dur. Idem dans delete().

**Cause B - InputBag::getString()/getInt() indisponibles**
Ces méthodes n'existent qu'à partir de Symfony 6.3. Le MO les documente (§5.2.2) mais elles peuvent lever une Error fatale selon la version embarquée. Remplacées par `->get()` + cast manuel `(string)`/`(int)`, compatible toutes versions.

**Bonus** : `entities_id` par défaut = entité active de session au lieu de 0.

### Règle historisée
Côté contrôleur GLPI 11 : ne pas utiliser `$this->generateUrl()` (routes plugin non résolues) → `RedirectResponse` avec URL en dur. Ne pas utiliser `$request->request->getString()/getInt()` (Symfony < 6.3) → `->get()` + cast.

## [1.0.13] - 2026-06-04 - Correctif CSRF (POST 403)

### Corrigé - "CSRF check failed" à l'enregistrement d'un workflow

Le POST était rejeté en 403 par le CheckCsrfListener de GLPI 11.

**Cause** : le template utilisait la fonction Twig `{{ csrf_token() }}` (système CSRF de Symfony), alors que `Session::checkCSRF()` (Session.php:1776, appelé par le listener) attend un jeton généré par GLPI via `Session::getNewCSRFToken()` (Session.php:1684). Les deux référentiels de jetons sont distincts → le jeton Symfony n'est jamais reconnu par GLPI.

Vérifié dans le code source : CheckCsrfListener ligne 89 fait `Session::checkCSRF($request->request->all())` pour un POST classique (et lit l'en-tête `X-Glpi-Csrf-Token` pour l'AJAX).

**Résolution** :
- WorkflowController::form() génère le jeton via `\Session::getNewCSRFToken()` et le passe au template dans la variable `csrf_token`.
- form.html.twig utilise `{{ csrf_token }}` (variable) au lieu de `{{ csrf_token() }}` (fonction Symfony).

### Règle historisée
Dans un formulaire POST d'un plugin GLPI 11, le champ `_glpi_csrf_token` doit contenir un jeton généré par `\Session::getNewCSRFToken()` (passé depuis le contrôleur), PAS par la fonction Twig `csrf_token()` de Symfony. Pour les requêtes AJAX, GLPI lit plutôt l'en-tête `X-Glpi-Csrf-Token`.

## [1.1.0] - 2026-06-04 ✨ Designer drag & drop fonctionnel (JavaScript pur)

### Ajouté - Designer complet sans Vue.js

L'image Docker GLPI de production n'embarque ni Node ni npm (vérifié : `which node npm` → ABSENT, pas de webpack.config.js). La compilation Vue.js (`npm run build:vue`) est donc impossible. Le designer a été réécrit entièrement en **JavaScript pur** (HTML5 Drag and Drop API), sans aucune étape de build : il fonctionne dès le dépôt du fichier.

Fonctionnalités du designer (`designer.html.twig`) :
- Palette d'actions à gauche (tuiles draggables, chargées depuis /ajax/ActionCatalog)
- Canvas central : glisser une action y crée une étape
- Réorganisation des étapes par glisser-déposer (changement d'ordre)
- Panneau de configuration à droite : nom d'étape, statut actif/inactif
- Conditions d'activation par étape : ajout/suppression, opérateur ET/OU
- Bouton « Enregistrer » explicite : crée les étapes, sauvegarde config + conditions + ordre

### Corrigé - API designer (WorkflowApiController)
- Méthode `readBody()` : lit le corps JSON des requêtes fetch (et retombe sur form-urlencoded). Les `$request->request->all('clé')` / `getString()` / `getInt()` (indisponibles avant Symfony 6.3) sont remplacés.
- En-tête CSRF `X-Glpi-Csrf-Token` envoyé par le designer (mécanisme AJAX de GLPI 11, cf. CheckCsrfListener ligne 81-84).
- `getAllStepsForWorkflow()` : nouvelle méthode renvoyant TOUTES les étapes (actives + inactives) pour l'édition, là où `getStepsForWorkflow()` filtrait sur is_active=1.

### Note
Les fichiers `.vue` dans js/src/vue/ sont conservés (inertes) pour une éventuelle compilation future, mais ne sont plus utilisés.

## [1.1.1] - 2026-06-04 - Correctif syntaxe Twig (designer)

### Corrigé - SyntaxError "Unexpected character \" dans designer.html.twig

Les labels JS utilisaient `{{ __('Nom de l\'étape') }}` avec un backslash pour échapper l'apostrophe française. Twig n'accepte pas le backslash dans une chaîne entre quotes simples → SyntaxError au chargement du template.

**Résolution** : utiliser des guillemets DOUBLES côté Twig quand la chaîne contient une apostrophe : `{{ __("Nom de l'étape") }}`. Corrigé dans designer.html.twig (3 labels) et list.html.twig (1 label).

### Règle historisée
Dans un template Twig, pour une chaîne contenant une apostrophe, utiliser `__("texte avec l'apostrophe")` (guillemets doubles) plutôt que `__('texte avec l\'apostrophe')` : Twig ne gère pas l'échappement par backslash dans les chaînes à quotes simples.

## [1.2.0] - 2026-06-04 ✨ Panneau designer complet (3 onglets + conditions) + fix CSRF AJAX

### Corrigé - Erreur 403 à l'enregistrement (CSRF AJAX multi-requêtes)

L'enregistrement enchaîne plusieurs POST ; ils échouaient en 403. Cause confirmée par le code source GLPI (CheckCsrfListener ligne 81) :
- La branche AJAX (qui lit le jeton dans l'en-tête `X-Glpi-Csrf-Token` ET le préserve via `preserve_token: true` pour les requêtes multiples) n'est atteinte QUE si `$request->isXmlHttpRequest()` est vrai.
- `isXmlHttpRequest()` exige l'en-tête `X-Requested-With: XMLHttpRequest`.
- Sans cet en-tête → branche `else` → `checkCSRF($request->request->all())` cherche le jeton dans le corps POST (vide car JSON) et le consomme → 403 dès le 2e POST.

**Résolution** : ajout de `X-Requested-With: XMLHttpRequest` à tous les appels fetch du designer (helper `api()`).

### Ajouté - Panneau latéral à 3 onglets (conforme aux maquettes)

**Onglet Config** :
- Sans étape sélectionnée → configuration du workflow GLOBAL (nom, type ITIL, description)
- Avec étape sélectionnée → nom de l'étape, groupe cible, statut cible, statut actif/inactif, boutons Appliquer / Retour workflow

**Onglet Planning** : calendrier GLPI, date de début, date de fin, bouton Sauvegarder (route GET/POST /schedule)

**Onglet Logs** : dernières exécutions (couleur par statut), statistiques du jour (réussies/erreur), bouton « Déclencher manuellement »

**Modale Conditions** : bouton filtre sur chaque étape → opérateur AND/OR + ajout/suppression de conditions

### Ajouté - Données réelles GLPI
Route `/ajax/FormData` (ActionCatalogController) : groupes (glpi_groups.completename), statuts ITIL (Ticket::getAllStatusArray()), calendriers (glpi_calendars). Les listes déroulantes du designer sont alimentées en base.

### Corrigé - Contrôleurs (compat Symfony < 6.3)
- WorkflowExecutionController réécrit : `readBody()` (lecture JSON fetch), `getInt()/getString()` remplacés, routes /schedule et stats du jour ajoutées.
- WorkflowApiController : `readBody()` pour toutes les méthodes POST.

### Règle historisée
Pour les requêtes AJAX POST vers un contrôleur GLPI 11 : envoyer DEUX en-têtes - `X-Glpi-Csrf-Token` (le jeton) ET `X-Requested-With: XMLHttpRequest` (pour que isXmlHttpRequest() soit vrai et que GLPI préserve le jeton entre requêtes multiples). Sans le second, le jeton est cherché dans le corps POST et consommé → 403.

## [1.3.0] - 2026-06-04 ✨ Moteur de conditions ITSM complet + catalogue activable

### Ajouté - 28 conditions d'activation couvrant 4 domaines ITSM

**Briques génériques (paramétrables)**
- `FieldComparisonCondition` : champ + opérateur (=, ≠, >, <, ≥, ≤, contient, vide, non vide) + valeur. Champs : statut, type, urgence, impact, priorité, catégorie, entité.
- `TaskStatusCondition` : statut de tâche (À faire/En cours/Terminé), portée au choix (une/toutes/dernière). Répond au cas « si statut tâche = Terminé alors activer ».

**Demandes de service** : PreviousStepResolved, AllPreviousStepsDone, CategoryCreated (catégorie ITIL au choix), ValidationAccepted/Pending/Refused, RequesterReplied.

**Incidents** : PriorityAtLeast, SlaBreached (TTR/TTO), SlaAboutToBreach, TicketOpenedSince, TicketPendingSince, Reopened, MajorIncident.

**Gestion de parc** : AssetState (10 états réels), AssetUnderWarranty, WarrantyExpiring, AssetLinked (par type).

**Base de connaissance** : KbArticleLinked, KbPublished (FAQ), KbCategory, KbRecentlyRevised.

**Transverses** : TimeWindow, BusinessHours (calendrier GLPI), FollowupCount, AttachmentAdded.

Toutes les valeurs (statuts ITIL 1-6, validation 1-4, tâches 1-3, types 1-2, états parc 1-10) sont vérifiées dans le code source GLPI 11 - rien d'inventé. Note : « article KB en attente de validation » n'existant pas nativement, remplacé par KbRecentlyRevised (révisions réelles).

### Ajouté - Catalogue activable persistant
- Table `glpi_plugin_glpiworkflow_catalog` (entry_type, entry_class, is_active).
- Classe `WorkflowCatalog` + peuplement à l'installation et à la mise à jour (idempotent).
- Page Catalogue interactive : interrupteurs par action/condition, groupés par domaine, sauvegarde AJAX (route /ajax/Catalog/toggle).
- Le designer ne propose que les entrées actives ; une condition désactivée reste fonctionnelle dans les workflows existants (non supprimée).

### Ajouté - Paramètres dynamiques + validation stricte
- Modale conditions du designer : génère dynamiquement les champs selon getParamFields() (select avec options réelles GLPI, number, text).
- Validation stricte : impossible d'enregistrer une condition dont un champ requis est vide - bloqué côté interface ET côté serveur (HTTP 422 + messages), via AbstractCondition::validateParameters().

### Technique
- `AbstractCondition` étendu : getDomain() + validateParameters() (rétrocompatible).
- `GlpiOptions` : fournisseur centralisé d'options réelles (DBmysqlIterator, MO §5.4.4).
- Registres : allClasses() statique + toArray(bool $onlyActive) filtrant le catalogue.
- WorkflowEngine : injecte _execution_id et _step_order pour les conditions de séquencement.
- Tous les fichiers PHP validés (php -l, PHP 8.3).

## [1.4.0] - 2026-06-04 ✨ Workflow persistant (machine à états) + modèles de tâche

### Ajouté - Moteur persistant à reprise périodique

Le moteur passe d'une exécution « one-shot » à une **machine à états** : un workflow peut désormais attendre qu'une condition devienne vraie (ex. « tâche A = Terminé ») sur plusieurs cycles, au lieu d'ignorer définitivement l'étape au déclenchement.

**Mécanisme** :
- `run()` crée une exécution `pending` puis appelle `advance()`.
- `advance($executionId)` reprend à la position courante (`current_step_order`) et progresse étape par étape.
- Chaque étape a un **mode** (nouvelle colonne `step_mode`) :
  - `blocking` : si les conditions sont fausses, le workflow PATIENTE sur cette étape (reste `pending`).
  - `conditional` : si fausses, l'étape est sautée (`skipped`) et le workflow continue.
- **Idempotence** : une étape déjà `done` n'est jamais ré-exécutée (vérifié via step_executions).
- Attente indéfinie (pas de timeout en v1.4.0).

**CronTask** `resumePendingWorkflows` (toutes les 5 min, mode externe) : reprend toutes les exécutions `pending` et appelle `advance()`. Méthodes `cronInfo()` / `cronResumePendingWorkflows()` dans Workflow.

**Bouton « Faire avancer maintenant »** (onglet Logs) : route `/ajax/Workflow/{id}/advance` - reprend immédiatement les exécutions en attente sans attendre le cron (test + usage manuel).

### Ajouté - Modèles de tâche (TaskTemplate)
`AddTaskAction` utilise désormais un **modèle de tâche GLPI** : en passant `_tasktemplates_id` à la création, GLPI applique automatiquement contenu, catégorie et durée (cf. CommonITILTask::prepareInputForAdd:660). Le contenu reste surchargeable. Sélecteur de modèle dans le designer.

### Ajouté - Panneau de configuration d'action dynamique
Le panneau Config d'une étape génère désormais ses champs depuis les `config_fields` réels de l'action (au lieu de groupe/statut en dur). Chaque action expose ses propres paramètres (modèle de tâche, statut cible, groupe…).

### Migrations
Nouvelles colonnes ajoutées à l'installation ET en mise à jour (idempotent via fieldExists) :
- `steps.step_mode` ENUM('blocking','conditional')
- `executions.current_step_order` SMALLINT
- `executions.last_checked_at` TIMESTAMP

### Technique
- GlpiOptions : ajout taskTemplates() et groups().
- Tous les fichiers PHP validés (php -l, PHP 8.3).

### Règle historisée
GLPI 11 : les méthodes cron d'une classe suivent la convention `cron<NomTache>()` où NomTache est le 2e argument de CronTask::register() avec 1re lettre capitalisée. cronInfo($name) (signature NON typée car héritée) doit gérer tous les noms de tâches enregistrés. Appliquer un modèle de tâche : passer `_tasktemplates_id` dans l'input de TicketTask::add() - GLPI applique le template automatiquement.

## [1.4.1] - 2026-06-04 - Correctif : colonnes manquantes (500) + auto-réparation du schéma

### Corrigé - Erreur 500 « Unknown column 'step_mode' »

L'enregistrement d'une étape échouait : `UPDATE ... SET step_mode = ...` sur une colonne absente. Cause : `plugin_glpiworkflow_update()` n'avait pas créé les colonnes v1.4.0, car GLPI n'appelle update() que si le numéro de version DIFFÈRE - un redéploiement sans changement de version ne déclenche aucune migration.

### Ajouté - Auto-réparation du schéma (robustesse)

Nouvelle fonction `glpiworkflow_ensure_schema()` appelée dans `plugin_init` : vérifie et crée les colonnes/tables manquantes (step_mode, current_step_order, last_checked_at, table catalog) de façon idempotente, silencieuse et protégée par try/catch. Exécutée une seule fois par requête. Garantit la cohérence du schéma quel que soit l'état de déclenchement de update().

### Corrigé - stepConfig défensif
`stepConfig()` n'écrit `step_mode` que si la colonne existe (`fieldExists`), évitant tout 500 même en cas de désynchronisation transitoire.

### Confirmé
Le CronTask `resumePendingWorkflows` s'exécute bien (vérifié dans les logs : « Externe #2 : Démarrage resumePendingWorkflows »). Le workflow persistant est opérationnel.

### Règle historisée
GLPI n'appelle plugin_xxx_update() QUE si la version dans setup.php a changé depuis la dernière installation enregistrée. Pour les évolutions de schéma fiables, ne pas dépendre uniquement de update() : ajouter une auto-réparation idempotente (ALTER TABLE conditionnés par fieldExists) dans plugin_init, protégée par try/catch pour ne jamais bloquer le chargement.

## [1.4.2] - 2026-06-08 - Audit qualité (code-quality-checker)

### Corrigé - Bug détecté par analyse statique (PHPStan)
`Workflow::cronExecuteScheduledWorkflows()` appelait `WorkflowEngine::runScheduled()`, méthode supprimée lors de la refonte du moteur en machine à états (v1.4.0). Ce cron horaire aurait planté à l'exécution. Il délègue désormais à `cronResumePending()` (reprise des exécutions en attente), cohérent avec le nouveau modèle.

### Corrigé - Conformité PSR-12 (PHP_CodeSniffer)
51 erreurs PSR-12 corrigées (switch/case compacts, alignement de paramètres multi-lignes, ligne vide en bloc d'en-tête) + 3 lignes trop longues reformatées. Résultat : 0 erreur, 0 warning sur src/, setup.php, hook.php.

### Ajouté - Test unitaire de la validation stricte
`phpunit/functional/ParameterValidationTest.php` : couvre validateParameters() (champ requis vide/rempli, champs multiples, libellés). Logique validée par exécution.

### Audit - synthèse
- Sécurité : aucune injection SQL (DBmysqlIterator partout, entrées castées), aucun secret en dur, CSRF correct (jeton GLPI + X-Requested-With), 24 contrôles de droits, json_encode|raw sûr en contexte script.
- Maintenabilité : PSR-12 conforme, PHPDoc complet. Point d'attention : advance() (103 lignes) à surveiller.
- Évolutivité : architecture Strategy (actions/conditions), catalogue activable, découplage moteur/registres.
- Performance : moteur asynchrone (cron 5 min), idempotence garantie. Point d'attention : triggerForItem() crée une exécution par update - risque de doublons à surveiller.

## [1.5.0] - 2026-06-08 - Groupe dynamique (groupe attribué du ticket)

### Ajouté - Affectation dynamique de tâche au groupe attribué du ticket
`AddTaskAction` propose désormais, en plus des groupes fixes, l'option
« → Groupe attribué du ticket (dynamique) » (valeur `group_source = __assigned__`).
À l'exécution, l'action lit le groupe ASSIGN (type=2) du ticket dans
glpi_groups_tickets et y affecte la tâche. Permet de router une tâche vers
le groupe choisi en amont (ex. via le formulaire d'onboarding).

`GlpiOptions::assignedGroupOfTicket()` : lecture du premier groupe attribué.

### Note
Conçu pour le workflow d'onboarding : le formulaire fixe le groupe attribué,
le workflow crée la tâche « Préparation poste » vers ce même groupe.

## [1.5.1] - 2026-06-08 - Correctifs moteur (doublons + enchaînement séquentiel)

### Corrigé - Bug 1 : exécutions en double (doublons de tâches)
`triggerForItem()` vérifiait l'existence d'une exécution avant d'en créer une nouvelle.
La création d'un ticket via formulaire déclenche souvent item_add + item_update, créant
deux exécutions parallèles et donc des tâches en double.
Fix : vérification anti-doublon dans `triggerForItem()` - si une exécution existe déjà
pour ce couple workflow+ticket, on ne recrée pas.

### Corrigé - Bug 2 : enchaînement séquentiel non déterministe (scope 'last')
`TaskStatusCondition` scope `last` n'avait pas d'`ORDER BY`, rendant la « dernière tâche »
aléatoire selon l'ordre de retour MariaDB. De plus, la progression dans `advance()` évaluait
immédiatement les étapes suivantes après exécution, pouvant toutes les déclencher en une passe.

Fix 1 : `ORDER BY id ASC` dans la requête → `last` = tâche la plus récente, déterministe.
Fix 2 : nouveau scope `count_at_least` avec paramètre `min_count`. Chaque étape attend
un palier croissant de tâches terminées :
  - Étape N attend min_count = N-1 tâches Done → seuil toujours strictement croissant.

### Corrigé - Bug 3 : step_mode non persisté à la création d'étape
`addStep()` ne transmettait pas `step_mode` lors de la création (valeur par défaut
`conditional`). Même si le designer envoyait `blocking` via `stepConfig`, un bug de
timing pouvait laisser `conditional` en base. Fix : `addStep()` accepte désormais
`step_mode` dans le body. Le designer envoie aussi `step_mode` dès le `steps/add`.

### SQL v2 : workflow_onboarding_v2.sql
Régénéré avec `count_at_least` (min_count croissants : 1, 2, 3) et les bons step_mode.
Remplace `workflow_onboarding.sql`.

### Règle historisée (3 diagnostics confirmés par les données en base)
- Doublons : toujours vérifier qu'une exécution n'existe pas avant d'en créer une.
- Enchaînement séquentiel par tâche : utiliser count_at_least avec min_count croissant,
  pas scope 'last' (non déterministe sans ORDER BY et évalué immédiatement après création).
- step_mode : persister dès addStep(), pas seulement dans stepConfig().

## [1.5.2] - 2026-06-08 - Suppression définitive + infobulles

### Ajouté - Bouton « Supprimer définitivement » dans la liste des workflows
- Bouton rouge (icône corbeille) sur chaque ligne de la liste.
- Confirmation JavaScript avant suppression (affiche le nom du workflow).
- Suppression **en cascade** via `purgeWorkflow()` : conditions → étapes →
  step_executions → executions → plannings → workflow. GLPI ne gérant pas
  la cascade sur les tables du plugin, cette logique est explicite.
- Route AJAX `/ajax/Workflow/{id}/delete` (POST, droit DELETE, CSRF correct).

### Ajouté - Infobulles (title) sur les boutons d'action de la liste
Chaque bouton de la liste a maintenant un `title` au survol :
- Icône sitemap → « Designer (construire le workflow) »
- Icône crayon → « Modifier les paramètres »
- Icône corbeille → « Supprimer définitivement »
- Bouton statut → libellé actuel (Actif/Inactif)

### Corrigé - Toggle utilisait les headers CSRF uniquement pour delete
Le toggle (activer/désactiver) envoie maintenant aussi X-Glpi-Csrf-Token
et X-Requested-With (cohérent avec toutes les autres requêtes AJAX).

## [1.5.3] - 2026-06-08 - Suppression fonctionnelle + droits dans les profils

### Corrigé - Bouton Supprimer ne faisait rien
`window.confirm()` est bloqué dans le contexte GLPI (retourne false silencieusement).
Remplacé par une **modale Bootstrap inline** (id `wf-confirm-delete`) :
- Clic sur la corbeille → modale avec nom du workflow + bouton Confirmer
- Confirmer → DELETE AJAX avec CSRF → ligne retirée sans rechargement
- Bootstrap 5 est disponible globalement dans GLPI 11

### Ajouté - Onglet droits dans la page Profils de GLPI
Nouvelle classe `WorkflowProfile` (src/WorkflowProfile.php) héritant de `Profile`,
sur le modèle exact du plugin DataInjection (profile.class.php, vérifié en source).

M©canisme (vérifié datainjection/setup.php ligne 57-59) :
- `Plugin::registerClass(WorkflowProfile::class, ['addtabon' => ['Profile']])` 
  → GLPI appelle `getTabNameForItem()` lors de l'affichage d'un profil
  → onglet « Workflows ITSM » apparaît dans Administration > Profils
- `displayRightsChoiceMatrix()` affiche les cases READ/UPDATE/CREATE/DELETE/PURGE
- `Hooks::CHANGE_PROFILE` → `changeProfile()` recharge les droits en session

Les droits étaient déjà en base (31 sur tous les profils) - ils sont maintenant
configurables visuellement depuis l'interface.

## [1.5.4] - 2026-06-08 - Correction suppression workflow (modale)

### Corrigé - Le workflow reste affiché après confirmation de suppression

Cause racine : le listener du bouton « Confirmer » était enregistré à l'intérieur
du `.then()` du fetch de la liste. Si Bootstrap n'était pas encore initialisé
ou si le listener était enregistré hors contexte, le clic n'avait aucun effet.

Fix architectural : la modale et son listener sont initialisés UNE SEULE FOIS
dans une fonction `initDeleteModal()` appelée dès que le DOM est prêt (avec
fallback setTimeout si Bootstrap est chargé en différé). Le listener du bouton
Confirmer est maintenant dans le scope global de la IIFE, pas dans le .then().

La suppression déclenche `fetch(URL_DELETE)` → `purgeWorkflow()` côté serveur
(cascade : conditions → étapes → step_executions → executions → plannings → WF)
→ retire la ligne du tableau sans rechargement de page.

## [1.5.5] - 2026-06-08 - Correctif statuts de tâche (DONE=2 et non 3)

### Corrigé - Valeurs des statuts de tâche incorrectes

Les statuts de tâche avaient été codés avec des valeurs erronées (TODO=1,
IN_PROGRESS=2, DONE=3) au lieu des vraies constantes de Planning.php GLPI 11
(INFO=0, TODO=1, DONE=2). Conséquence : la condition « tâche = Fait »
cherchait status=3 qui n'existe jamais, bloquant tous les enchaînements.

**Valeurs réelles vérifiées dans Planning.php (lignes 83-85) :**
- Planning::INFO = 0 → « Information »
- Planning::TODO = 1 → « À faire »
- Planning::DONE = 2 → « Fait »

Fichiers corrigés :
- `GlpiOptions::taskStates()` : libellés Information/À faire/Fait, IDs 0/1/2
- `TaskStatusCondition::evaluate()` : valeur par défaut status=3 → 2
- Commentaire erroné dans GlpiOptions corrigé

Le SQL `workflow_onboarding_v2.sql` utilisait déjà status=2 (correct).

### Action requise sur les workflows existants
Si des conditions ont été créées via l'interface avec status=3, les corriger :
```sql
UPDATE glpi_plugin_glpiworkflow_conditions
SET parameters = JSON_SET(parameters, '$.status', 2)
WHERE JSON_EXTRACT(parameters, '$.status') = 3
  AND condition_class LIKE '%TaskStatusCondition%';
```

## [1.6.0] - 2026-06-08 - Action : affectation matériel au demandeur

### Ajouté - AssignAssetToRequesterAction
Nouvelle action qui :
1. Lit le demandeur du ticket (glpi_tickets_users, type REQUESTER=1, vérifié CommonITILActor.php:47)
2. Lit le(s) matériel(s) lié(s) au ticket (glpi_items_tickets)
3. Met à jour le champ users_id de chaque asset concerné

Paramètre de config : `itemtype_filter` - permet de limiter à un type de matériel
(Computer, Monitor, Phone, etc.) ou laisser vide pour tous.

Gestion défensive :
- Vérifie que la table de l'asset existe (getTableForItemType)
- Vérifie que le champ users_id existe sur la table (fieldExists)
- Retourne une erreur explicite si aucun matériel mis à jour

### Ajouté - SQL workflow_onboarding_v3.sql
Workflow onboarding en 5 étapes :
1. Création compte AD (catégorie 114, conditionnelle)
2. Préparation poste (groupe attribué, bloquante, min_count=1)
3. Prise de RDV (bloquante, min_count=2)
4. Affectation matériel → demandeur (Computer, bloquante, min_count=3)
5. Résolution (bloquante, min_count=3 - même passe que l'étape 4)

## [1.6.2] - 2026-06-09 - Correctif suppression workflow (GET au lieu de POST)

### Corrigé - La requête DELETE partait en GET (HTTP 500)

La requête fetch partait en GET au lieu de POST. Cause probable : redirection
GLPI sur la route `/ajax/Workflow/{id}/delete` transformant le POST en GET.

Fix : route AJAX fixe `/ajax/Workflow/delete` (sans paramètre dans l'URL),
l'ID est transmis dans le corps JSON (`{id: N}`). Ce pattern est identique
aux autres routes AJAX du plugin qui fonctionnent, et évite tout problème
de routing Symfony / redirection GLPI.

## [1.6.3] - 2026-06-09 - Action affectation matériel au bénéficiaire (observateur)

### Ajouté - AssignAssetToObserverAction

Cas d'usage onboarding : le demandeur (RH/manager) ≠ le bénéficiaire (nouvel arrivant).

Flux :
1. Technicien crée compte AD → synchro LDAP → user existe dans GLPI
2. Technicien ajoute le nouvel arrivant comme OBSERVATEUR du ticket manuellement
3. Technicien passe la tâche à « Fait »
4. Le workflow affecte l'ordinateur à l'OBSERVATEUR (type=3, CommonITILActor.php:49)

Distinct de AssignAssetToRequesterAction (qui cible le demandeur, type=1).
Mªme paramètre `itemtype_filter` pour limiter à un type de matériel.

### Ajouté - workflow_onboarding_v4.sql
Remplace v3. Étape 4 utilise AssignAssetToObserverAction (bénéficiaire)
au lieu de AssignAssetToRequesterAction (demandeur).
Le contenu de la tâche étape 1 précise explicitement l'instruction :
« Après synchro LDAP, ajouter le nouvel arrivant comme OBSERVATEUR de ce ticket. »

## [1.6.4] - 2026-06-09 - Correctifs designer (suppression étape + enregistrement)

### Corrigé - Suppression d'étape dans le designer
Cliquer la corbeille d'une étape ne la supprimait qu'en mémoire locale.
Au rechargement, elle réapparaissait.

Fix : les IDs supprimés sont mémorisés dans `state._deletedStepIds`.
À l'enregistrement, chaque étape supprimée fait un appel DELETE vers
`/ajax/Step/{stepId}/delete` (cascade : conditions + step_executions + étape).

Route DELETE côté serveur déjà présente mais sans cascade - remplacée
par une version avec suppression des conditions et step_executions liées.

### Corrigé - Modifications non prises en compte à l'enregistrement
Le `.then()` de config/conditions n'était pas chaîné à la Promise de création
des nouvelles étapes (`chain.then(...)` non réassigné → exécution immédiate).
Pour les étapes avec `id === null`, `/ajax/Step/null/config` était appelé
avant que l'ID soit attribué par `steps/add`.

Fix : `chain = chain.then(...)` à chaque étape → la chaîne est correctement
séquentielle : suppressions → créations → configs/conditions → ordre.

## [1.6.5] - 2026-06-09 - Correctif : conditions supprimées à l'enregistrement

### Corrigé - Les conditions étaient supprimées à chaque enregistrement

Cause : les conditions n'étaient chargées dans l'état local que lors de
l'ouverture de la modale conditions (_loadedConds=false par défaut).
À l'enregistrement, toutes les étapes envoyaient `conditions: []` →
DELETE + INSERT de rien → conditions supprimées en base.

Fix 1 (robuste) : chargement des conditions de TOUTES les étapes existantes
au démarrage du designer (Promise.all en parallèle après le chargement des
étapes). L'affichage attend que toutes les conditions soient chargées.

Fix 2 (filet de sécurité) : à l'enregistrement, une étape n'envoie ses
conditions QUE si _loadedConds === true. Si false (étape nouvellement créée
sans conditions), on ne touche pas à la base pour cette étape.
