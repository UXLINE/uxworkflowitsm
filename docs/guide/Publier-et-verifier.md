# Simuler, publier et vérifier les effets dans GLPI

## 1. Simuler sur les deux tickets

Ouvrez le workflow de recette et cliquez sur **Vérifier et simuler**. Dans **Simuler sur l’objet GLPI n°**, saisissez l’identifiant de l’incident et cliquez sur **Vérifier le chemin**. Notez le résultat, puis recommencez avec la demande.

![Fenêtre de vérification du workflow avec le champ identifiant de l’objet GLPI](../images/simulation.webp)

Vous devez atteindre **Suivi OUI** sur l’incident et **Suivi NON** sur la demande. La simulation lit l’objet dans son état actuel. Elle s’arrête à la première action, à la fin ou à une condition qui exige un historique d’exécution. À ce stade, le ticket reste intact.

## 2. Publier la révision testée

Fermez la simulation et cliquez sur **Publier et activer**. Vérifiez le statut **Version publiée active** et le numéro de **Révision publiée** dans le panneau de droite.

**Enregistrer le brouillon** sauvegarde votre travail d’édition. **Publier et activer** désigne la révision qui sera utilisée par les prochaines exécutions. Par exemple, si **Révision** vaut 4 et **Révision publiée** vaut 3, le dessin en cours d’édition peut contenir des changements à publier.

Sur GLPI 12, si le lien **Confirmer mon identité dans GLPI** apparaît, ouvrez-le, confirmez votre identité, revenez à l’onglet du workflow, puis cliquez de nouveau sur le bouton demandé.

## 3. Lancer une exécution réelle sur chaque ticket

1. Cliquez sur **Lancer sur un objet**.
2. Saisissez l’identifiant de l’incident, puis cliquez sur **Mettre en file**. Relevez l’identifiant d’exécution affiché.
3. Répétez l’opération avec l’identifiant de la demande.
4. Cliquez sur **Journal des exécutions**. Repérez la ligne de chaque ticket. **Actualiser** recharge les états après le passage de l’action automatique.

## 4. Comparer le journal et les tickets

Cliquez sur **Détail** pour une exécution. Vérifiez le numéro de l’objet, la révision et le chemin parcouru. Dans **Objets GLPI impactés**, suivez le lien du suivi créé pour retrouver le ticket. Consultez la chronologie avec un compte habilité à lire les suivis privés.

| Contrôle | Ticket Incident | Ticket Demande |
| --- | --- | --- |
| Branche dans le journal | Oui → Suivi OUI | Non → Suivi NON |
| Action atteinte | Ajouter un suivi | Ajouter un suivi |
| Résultat sur le ticket | Un suivi privé « Recette OUI » | Un suivi privé « Recette NON » |

![Le détail d’une exécution terminée affiche la branche Oui vers Suivi OUI et le suivi créé sur le ticket](../images/journal.png)

Pour mettre à l’épreuve les liaisons, inversez les destinations des sorties **Oui** et **Non**, publiez et rejouez le test sur deux **nouveaux** tickets. Le réglage **Une seule fois par objet** mémorise les tickets déjà traités par ce workflow, y compris après sa republication. L’incident suivant doit recevoir « Recette NON » et la demande suivante « Recette OUI ».

[Consulter les états, la reprise et la planification](Modeles-et-exploitation.md)
