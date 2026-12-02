# Construire un workflow avec les branches Oui et Non

## 1. Nommer le workflow

Ouvrez **Plugins > Workflows ITSM** et cliquez sur **+ Créer un workflow**. Dans **Nom du workflow**, saisissez « Recette incident ou demande ». Le concepteur propose déjà un **Déclencheur** relié à un bloc **Fin**.

![Le schéma de départ contient le déclencheur manuel et la fin](../images/nouveau-workflow.webp)

## 2. Régler le périmètre et le déclenchement

Cliquez sur **Déclencheur**, puis sur **Paramétrer le déclencheur**. Vous pouvez aussi ouvrir **Paramètres du workflow et planification** sous le schéma.

| Rubrique des paramètres | Valeurs pour cette recette |
| --- | --- |
| **1. Définir le processus** | Choisissez **Ticket** et vérifiez l’identifiant de l’entité où se trouvent les deux tickets. Réglez **Inclure les sous-entités** sur **Non**. L’objet et l’entité deviennent fixes après le premier enregistrement. |
| **2. Quand démarrer ?** | Choisissez **Manuel** et **Une seule fois par objet**. Laissez la liste des critères de démarrage vide pour pouvoir essayer les deux types de tickets. |
| **3. Planifier les occurrences** | Conservez **Pas de planification**. Le lancement sur chaque identifiant de ticket sera demandé depuis l’éditeur. |

![Les trois rubriques du paramétrage dans GLPI, de la définition du processus à la planification](../images/parametres.png)

## 3. Placer et paramétrer la condition

1. Depuis la palette **Blocs**, glissez **Condition** entre le déclencheur et la fin. Un clic sur la palette ajoute également un bloc si vous utilisez le clavier ou un écran tactile.
2. Sélectionnez le bloc. Dans **Paramètres du bloc · Condition**, donnez-lui le nom « Le ticket est-il un incident ? ».
3. Sur la ligne **Condition**, choisissez **Comparaison de champ (générique)**. Sélectionnez **Type** dans **Champ observé**, puis l’opérateur **=** et la valeur **Incident**. Dans le fichier JSON, la valeur GLPI correspondante est `1`.
4. Conservez **Toutes les conditions (ET)**. Cette décision a ici un seul critère.

## 4. Ajouter les deux actions

Déposez deux blocs **Action**, l’un au-dessus de l’autre. Pour chaque bloc, choisissez l’action **Ajouter un suivi**, puis complétez les paramètres du tableau.

| Paramètre | Premier bloc | Deuxième bloc |
| --- | --- | --- |
| **Nom de l’étape** | Suivi OUI | Suivi NON |
| **Contenu du suivi** | Recette OUI | Recette NON |
| **Suivi privé** | Oui | Oui |

Laissez les **Conditions propres à cette action** vides. Dans ce scénario, c’est le bloc **Condition** qui oriente le ticket.

## 5. Relier les blocs

Glissez une sortie jusqu’au point d’entrée du bloc de destination, ou cliquez sur la sortie puis sur l’entrée. Relier **Suite** du déclencheur à la condition remplace la liaison initiale vers **Fin**.

| Depuis le bloc | Sortie | Vers l’entrée du bloc |
| --- | --- | --- |
| Déclencheur | Suite | Le ticket est-il un incident ? |
| Le ticket est-il un incident ? | Oui | Suivi OUI |
| Le ticket est-il un incident ? | Non | Suivi NON |
| Suivi OUI | Suite | Fin |
| Suivi NON | Suite | Fin |

![Le graphe relie la sortie Oui au suivi OUI et la sortie Non au suivi NON, puis les deux parcours rejoignent la fin](../images/branches.png)

Pour déplacer un bloc, faites glisser son titre. **Vue d’ensemble** cadre le parcours entier. **Taille réelle** rétablit le zoom à 100 %. Pour changer la destination d’une sortie, reliez-la à la nouvelle entrée. Le bouton **Délier** de l’inspecteur retire sa liaison.

## 6. Enregistrer et rouvrir

Cliquez sur **Enregistrer le brouillon**, puis ouvrez **Mes workflows** et retrouvez « Recette incident ou demande ». Cliquez sur **Ouvrir** et vérifiez les deux liaisons et la position des blocs.

Vous pouvez aussi importer le scénario fourni. Enregistrez le fichier JSON sur votre poste, ouvrez **Bibliothèque de modèles**, puis **Choisir un fichier**. Réglez l’entité de recette avant de sauvegarder. [Télécharger le scénario Incident / Demande](../../tests/integration/branches.json)

[Continuer avec la simulation et les deux tickets](Publier-et-verifier.md)
