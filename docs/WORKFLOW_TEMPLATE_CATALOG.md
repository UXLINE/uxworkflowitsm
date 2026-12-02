# Catalogue cible des modèles de workflows

## Exporter et réimporter un schéma

L’éditeur enregistre les exports de workflows graphiques dans une enveloppe JSON de version 4. Le contrat figure dans `resources/workflow-graph-export.schema.json`. La propriété `workflow` contient les actions dans `steps`, les blocs et leurs positions dans `graph.nodes`, et les liaisons dans `graph.edges`. Chaque liaison identifie un bloc source, sa sortie (`next`, `yes` ou `no`) et le bloc de destination. La sortie Oui ou Non d’une décision sélectionne le prochain bloc à exécuter. Plusieurs branches peuvent aboutir à la même fin.

La bibliothèque de l’éditeur accepte également les exports séquentiels de version 3 et les modèles natifs de versions 1 et 2. Le fichier `resources/workflow-template.schema.json` décrit ces modèles natifs. Pour transporter un schéma vers une autre instance, contrôlez les identifiants locaux des groupes, des catégories et des autres références avant publication.

Version de cadrage : **1.8.0**  
Périmètre vérifié : actions et conditions réellement présentes dans le plugin `glpiworkflow` fourni.

## Principes retenus

- Le format d'échange est **JSON uniquement**. Le plugin n'exécute ni Python ni SQL importé.
- Un modèle importé est créé **inactif** et doit être revu dans le designer avant activation.
- Les références propres à chaque instance GLPI (catégories ITIL, groupes, modèles de tâches, calendriers, états, catégories KB) sont remplacées lors de l'import.
- Les modèles natifs n'annoncent aucune automatisation externe non présente dans le code actuel. Une tâche GLPI d'« activation M365 » reste une tâche tant qu'aucune action HTTP/API n'existe.
- Les workflows de la V1 utilisent un **filtre de déclenchement au niveau du workflow** afin d'éviter de démarrer tous les workflows actifs sur tous les tickets.

## 10 modèles embarqués nativement en V1

| # | Clé | Domaine | Finalité | Support réel du moteur actuel |
|---|---|---|---|---|
| 1 | `onboarding-standard` | Identité | Onboarding séquentiel + affectation du matériel à l'observateur | Oui, avec prérequis observateur + asset lié |
| 2 | `offboarding-standard` | Identité | Tâches de désactivation, révocation, récupération et archivage | Oui pour l'orchestration ; pas de déprovisionnement API |
| 3 | `internal-mobility` | Identité | Mobilité interne : identité, habilitations, poste | Oui pour l'orchestration |
| 4 | `equipment-delivery` | Asset | Préparation puis affectation d'un asset lié au demandeur | Oui, si l'asset possède `users_id` |
| 5 | `major-incident-escalation` | Incident | Affectation groupe de crise + suivi + tâche coordination | Oui |
| 6 | `sla-ttr-warning` | Incident | Escalade avant dépassement du TTR | Oui, avec `time_to_resolve` et cron de reprise |
| 7 | `sla-ttr-breached` | Incident | Escalade après dépassement du TTR | Oui, avec `time_to_resolve` et cron de reprise |
| 8 | `pending-ticket-reminder` | Service Desk | Relance d'un ticket en attente après N heures | Oui ; calcul basé sur `date_mod` |
| 9 | `aged-service-request` | Service Desk | Escalade d'une demande vieillissante | Oui ; cron requis |
| 10 | `attachment-gated-fulfillment` | Fulfilment | Attendre un justificatif puis passer au back-office | Oui ; présence d'une PJ uniquement, pas son contenu |

## 15 modèles supplémentaires pour le catalogue cible

| # | Modèle cible | Domaine | Valeur métier | État par rapport au code actuel | Manque identifié |
|---|---|---|---|---|---|
| 11 | Habilitation applicative avec demande d'approbation | IAM | Créer la validation puis exécuter après accord | **À étendre** | `RequestValidationAction` |
| 12 | Habilitation refusée / clôture automatique | IAM | Informer et clôturer après refus | **À étendre** | branchement métier ou déclencheur composite catégorie + validation |
| 13 | Offboarding automatique IAM/M365 | IAM | Désactiver réellement comptes et licences | **À étendre** | `HttpRequestAction`/connecteur + gestion secrets |
| 14 | Désaffectation du matériel au départ | Asset | Retirer l'utilisateur des assets restitués | **À étendre** | `UnassignAssetAction` |
| 15 | Matériel perdu/volé | Asset | Changer état, escalader sécurité, tracer | **À étendre** | action de changement d'état asset |
| 16 | Garantie arrivant à échéance sans ticket préalable | Asset | Créer automatiquement une action de renouvellement | **À étendre** | hooks/cron directs sur assets ; aujourd'hui conditions sur asset lié à un ticket |
| 17 | Remplacement automatique depuis stock | Asset | Sélectionner/réserver un matériel disponible | **À étendre** | moteur de sélection de stock + action de réservation |
| 18 | Incident récurrent vers Problem | Problem | Créer un problème à partir d'incidents similaires | **À étendre** | condition d'agrégation + `OpenProblemAction` |
| 19 | Problème connu → création/liaison KB | Problem/KM | Industrialiser le known error | **À étendre** | actions KB et support Problem complet |
| 20 | Changement standard pré-approuvé | Change | Tâches planifiées et contrôles avant exécution | **À étendre** | actions de tâches Change ; `AddTaskAction` est Ticket-only |
| 21 | Changement urgent | Change | Circuit court avec validations et communication | **À étendre** | actions Change + demande de validation + branchement |
| 22 | Revue post-implémentation | Change | Déclencher une PIR après changement | **À étendre** | planification/conditions Change dédiées |
| 23 | Ticket à résoudre seulement si KB liée | Knowledge | Renforcer la capitalisation N1 | **Compatible à construire** | faisable avec `KbArticleLinkedCondition`, mais à cadrer par processus |
| 24 | Revue d'article KB obsolète | Knowledge | Relancer la révision des articles anciens | **À étendre** | déclenchement direct sur KnowbaseItem et action de tâche/notification associée |
| 25 | Routage hors heures ouvrées | Service Desk | Router vers astreinte hors calendrier | **À étendre** | négation/branche ELSE fiable autour de `BusinessHoursCondition` |

## Priorités d'évolution recommandées

1. **Déclencheurs composites ET/OU** au niveau workflow.
2. **RequestValidationAction** pour créer une approbation au lieu de seulement observer son statut.
3. **HttpRequestAction** sécurisée pour Entra ID, M365, Power Automate, n8n ou connecteurs internes.
4. **UnassignAssetAction** et **ChangeAssetStateAction**.
5. Actions dédiées **Problem** et **Change** avant de publier des templates qui prétendent les automatiser.
6. Déclencheurs directs sur les assets/KB si le plugin doit dépasser le modèle « objet ITIL → workflow ».

## Limites connues à ne pas masquer

- `AddTaskAction`, `AssignGroupAction`, `ChangeStatusAction` et les actions d'affectation d'asset sont orientées **Ticket** dans le code actuel.
- Les conditions asset lisent les matériels **liés à un ticket** ; elles ne constituent pas un moteur de surveillance autonome du parc.
- `RequesterRepliedCondition` vérifie l'existence d'un suivi du demandeur, pas nécessairement un suivi postérieur au passage en attente ; elle n'est donc pas utilisée dans les 10 modèles natifs.
- La bibliothèque ne doit pas être présentée comme un moteur d'exécution Python/SQL : l'import de code exécutable serait un risque de sécurité et de portabilité.
