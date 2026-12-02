# GLPIWorkflow 2.1.0 | Journal de construction et de recette

1er décembre 2026. Base de travail : archive de construction GLPIWorkflow 2.0.0. La correction porte sur la création visuelle, la fidélité de l’exécution au schéma et les contrôles d’accès associés. Les installations de recette utilisent des bases isolées avec des données de test.

## Ce que le ticket a effectivement suivi

Sur GLPI 11.0.12 avec MariaDB 11.8.9, le premier workflow s’est déclenché à la création des tickets. Dans un deuxième workflow, les deux destinations ont été inversées dans Chromium, sauvegardées, rouvertes, publiées et lancées manuellement sur les mêmes tickets. L’action automatique GLPI a traité la file. Les numéros ci-dessous sont ceux de la base de recette.

| Ticket | Premier workflow, à la création | Deuxième workflow, après inversion au navigateur |
| --- | --- | --- |
| #1, Incident | Oui → Suivi OUI. Suivi privé #1 « Recette OUI » | Oui → Suivi NON. Suivi privé #3 « Recette NON » |
| #2, Demande | Non → Suivi NON. Suivi privé #2 « Recette NON » | Non → Suivi OUI. Suivi privé #4 « Recette OUI » |

Chaque exécution a consigné le départ, la décision, une seule action et la fin. Un deuxième passage sur une exécution terminée n’a ajouté aucun suivi. La simulation en lecture seule et le journal ont été consultés via les routes natives du plugin.

Sur GLPI 12.0.2, l’installation et l’activation ont été effectuées depuis la console GLPI. La création de deux tickets a déclenché le scénario publié. L’incident #1 et la demande #2 ont reçu exclusivement leur suivi privé attendu.

Sur GLPI 12.0.2 dans Chromium, la première sauvegarde a déclenché la confirmation d’identité native. Le lien affiché par le plugin a ouvert cette confirmation dans un second onglet. L’utilisateur a retrouvé son brouillon, relancé lui-même la sauvegarde et publié le workflow. Les deux tickets ont ensuite suivi les branches inversées dans le journal.

## Construction

| Composant | Modification |
| --- | --- |
| Concepteur | Schéma à blocs, palette, sélection et paramétrage du bloc, déplacements, liaisons et reconnexions, vue d’ensemble et taille réelle. Le schéma est l’écran de création et d’édition du plugin. |
| Définition | Conservation des positions, des identifiants, des ports et des étapes dans le brouillon, puis dans la définition publiée. Les brouillons peuvent comporter des liaisons à terminer. Le serveur valide les types, les références, les droits et la topologie avant publication. |
| Moteur | Évaluation de la décision sur l’objet GLPI. Exécution du seul chemin sélectionné, conservation de la décision et du prochain bloc dans la même transaction que les effets du bloc courant. Les exécutions déjà lancées utilisent leur définition figée. |
| Journal et simulation | Nom du bloc, sortie Oui/Non, destination et objets affectés dans le journal. L’aperçu en lecture seule suit les décisions vérifiables jusqu’à la première action. |
| Compatibilité | Les définitions linéaires de la 2.0.0 restent exécutables. Leur édition présente une chaîne. Le schéma exporté utilise le format v4. Correction des classes parentes des objets enfants dans les adaptateurs GLPI 11 et 12. |
| Distribution | Métadonnées de version et guide de mise à jour corrigés. Retrait des anciens écrans Twig inutilisés, des anciens composants Vue et des illustrations de l’ancien concepteur. Licence GPL incluse. Les scripts et les styles sont servis depuis GLPI. |

## Sécurité et comportement en cas d’interruption

- Routes dépendantes de la session native GLPI. Contrôles de lecture, modification, publication et périmètre d’entité côté serveur. Les paramètres de référence et les droits du compte de publication sont revérifiés lors de l’exécution.
- Actions et conditions issues des catalogues autorisés. Rejet des types inconnus, des identifiants dupliqués, des cycles et des sorties invalides. Limite de 100 blocs et 200 liaisons par schéma, dont 50 actions au maximum.
- Import JSON limité à 1 Mo dans le navigateur. Les libellés dessinent des nœuds de texte DOM. L’éditeur utilise deux scripts locaux rendus par GLPI et n’appelle aucun CDN.
- Une interruption réseau peut survenir après la réception de la requête par le serveur. L’éditeur conserve les modifications en mémoire et permet l’export du brouillon avant de recharger. Les erreurs internes retournent une référence de diagnostic.
- GLPI 11.0.12 : deux appels authentifiés successifs avec un jeton valide atteignent la validation métier. Sans jeton, l’écriture est refusée en HTTP 403. Après déconnexion, la lecture et la simulation sont refusées en HTTP 401 avec l’ancienne session.
- Sur GLPI 11.0.12 et 12.0.2, une action désactivée après le choix de la branche a interrompu l’exécution. Après modification de la définition publiée et reprise, la révision initiale a produit exactement un suivi. Le passage suivant n’a créé aucun doublon.
- Sur GLPI 11.0.12, un profil en lecture a pu ouvrir le workflow et a été empêché de l’enregistrer et de le publier. Le retrait du droit de modification au publieur a bloqué le traitement. Un workflow récursif sur une entité a pu traiter un ticket de son enfant et a refusé un ticket d’une entité sœur. La révocation du droit hérité a empêché le traitement du ticket enfant.

## Contrôles reproductibles

| Contrôle | Vérification |
| --- | --- |
| Mise à jour | Installation officielle de l’archive 2.0.0 sur GLPI 11.0.12, création d’un workflow séquentiel actif puis mise à jour vers 2.1.0. ID, révision, définition et activation conservés. Un ticket a reçu les deux suivis privés dans l’ordre prévu. |
| Structure PHP | Le test WorkflowGraphTest couvre notamment les ports obligatoires, les points de départ, les fins partagées, les cycles et les définitions incomplètes. |
| Deux tickets GLPI | Voir tests/integration/BranchTicketTest.php et tests/integration/branches.json. La procédure manuelle est décrite dans le README. |
| Navigateur | Le script tests/browser/graph_editor.py exerce les scripts et styles du plugin dans Chromium avec une API de test. Sur le GLPI 11 réel, un bloc déposé depuis la palette et son lien ont conservé position et destination après réouverture. |
| Affichage | Essais Chromium en 1366 × 768 et en 390 × 844 avec émulation tactile. La vue d’ensemble permet de voir tous les blocs. |

### Rejouer les contrôles d’habilitation en préproduction

Utiliser deux comptes de recette, un profil administrateur pour gérer les habilitations et un compte dédié à la publication. Créer deux entités sœurs A et B et une sous-entité C dans A. Donner initialement au compte de publication accès aux tickets des trois entités et les droits de lecture, création et modification des workflows.

| Essai | Manipulation | Résultat attendu |
| --- | --- | --- |
| Entités | Publier dans A un workflow manuel récursif qui ajoute un suivi privé. Le lancer sur un ticket de C puis sur un ticket de B. Exécuter l’action automatique. | Le ticket de C reçoit le suivi. GLPI refuse le ticket de B et aucun suivi n’y apparaît. |
| Révocation | Mettre en file une exécution sur un nouveau ticket de C. Avant le passage de l’action automatique, retirer au publieur le droit de modification des workflows, puis lancer l’action automatique. | Le journal signale l’erreur d’autorisation et le ticket reste sans suivi issu de cette exécution. Rétablir le droit. |
| Lecture seule | Ouvrir le concepteur avec le compte de publication. Retirer son droit de modification, puis reconnecter le compte dans son profil en lecture. | Le compte peut consulter le workflow. L’enregistrement et la publication sont refusés côté serveur. |
| Déconnexion | Garder un brouillon modifié ouvert. Déconnecter ce même compte dans un second onglet, puis tenter une sauvegarde depuis le premier. | La sauvegarde est refusée. Les modifications restent dans l’éditeur ouvert et l’export permet de conserver le brouillon. |
| Confirmation GLPI 12 | Avec une session connectée qui requiert une nouvelle confirmation d’identité, enregistrer le brouillon. Suivre « Confirmer mon identité dans GLPI », terminer la vérification native, revenir au premier onglet et cliquer de nouveau sur « Enregistrer le brouillon ». | Le premier envoi est refusé. Les blocs et liaisons sont conservés dans le premier onglet. Le second envoi enregistre le brouillon. |

## Résultats des contrôles de code

| Contrôle | Résultat |
| --- | --- |
| PHPCS avec GlpiStandard 0.9.0 | 105 fichiers PHP, zéro erreur et zéro avertissement. La vérification de syntaxe PHP a également réussi sur ces 105 fichiers. |
| PHPStan niveau 5 avec extension GLPI | Zéro erreur sur les profils de GLPI 11.0.12 et 12.0.2. |
| PHPUnit 10.5.64, PHP 8.4.27, GLPI 11.0.12 et MariaDB | 34 tests réussis, 116 assertions. Suites héritées adaptées aux services autorisés, tests du graphe et parcours sur tickets. |
| Composer | Validation stricte du manifeste et du verrou. |

## Référentiels et portée

La notice de développement GLPI fournie, le référentiel sécurité d’UXConnector et la documentation développeur GLPI ont servi de références. Les points communs vérifiés concernent le contrôle serveur, les droits sur les objets et les entités, l’intégrité de l’exécution et la confidentialité des erreurs. L’éditeur et le moteur agissent localement sur GLPI.

Le paquet de développement conserve le standard PHPCS GLPI 0.9.0 verrouillé dans l’archive source. Ses règles de mise en forme diffèrent sur certains points de celles du profil PSR-12 d’UXConnector. Composer signale ce paquet de style comme abandonné. L’audit du verrou n’a remonté aucun avis de vulnérabilité. L’installation de production du plugin ne requiert aucun paquet Composer supplémentaire.

La recette concerne les versions explicitement indiquées. L’homologation Marketplace ou Cloud relève de Teclib.

- Documentation GLPI des [exigences de développement](https://glpi-developer-documentation.readthedocs.io/en/latest/plugins/requirements.html)
- Documentation GLPI des [contrôleurs](https://glpi-developer-documentation.readthedocs.io/en/latest/plugins/controllers.html)
- Documentation GLPI de la [politique de sécurité du contenu](https://glpi-developer-documentation.readthedocs.io/en/latest/plugins/csp.html)
