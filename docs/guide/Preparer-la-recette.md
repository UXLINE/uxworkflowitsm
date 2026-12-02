# Préparer une recette sur deux tickets

## 1. Activer le plugin

Dans **Configuration > Plugins**, vérifiez que **GLPI Workflow Manager** est installé et activé. Pour l’installation depuis l’archive et la mise à jour d’une version existante, consultez la [procédure d’installation](../../README.md).

## 2. Vérifier les droits et l’entité

1. Dans **Administration > Profils**, ouvrez le profil utilisé pour la recette.
2. Dans l’onglet **Workflows ITSM**, vérifiez le droit **Gestion des workflows ITSM**. La lecture donne accès aux workflows du périmètre. La création permet d’enregistrer un nouveau brouillon. La modification permet de publier le workflow et de le lancer manuellement.
3. Vérifiez également les droits du compte de publication sur les tickets de l’entité de test, notamment la modification du ticket et l’ajout d’un suivi privé. Pour consulter les résultats, le lecteur doit pouvoir voir les tickets et leurs suivis privés.
4. Sélectionnez votre **entité de recette** dans le sélecteur d’entité GLPI, puis ouvrez **Plugins > Workflows ITSM**.

## 3. Vérifier le traitement automatique

Dans **Configuration > Actions automatiques**, recherchez **resumePendingWorkflows**. Vérifiez que cette action est activée en mode **CLI** et consultez la date de son dernier passage. C’est elle qui fait avancer les exécutions en file et les actions en attente. L’action **executeScheduledWorkflows** traite les récurrences configurées dans les workflows planifiés.

## 4. Préparer les objets à utiliser

Créez deux tickets dans la même entité et notez leur identifiant GLPI.

| Ticket de recette | Type à sélectionner | Exemple de titre |
| --- | --- | --- |
| Premier ticket | Incident | Recette workflow – incident |
| Deuxième ticket | Demande | Recette workflow – demande |

Ouvrez chacun des tickets avec le compte qui lancera les essais. Vérifiez son type avant de passer au concepteur.

[Continuer avec la construction du workflow](Construire-un-workflow.md)
