# Utiliser Workflows ITSM dans GLPI

Un workflow associe un événement GLPI à un parcours de blocs. Lorsqu’un ticket atteint une condition, son état détermine la branche **Oui** ou **Non**. Le journal conserve le chemin suivi, la révision utilisée et les effets produits sur l’objet.

## Votre premier workflow

Le parcours ci-dessous permet de vérifier le fonctionnement dans votre entité de recette. Un ticket de type **Incident** recevra le suivi privé « Recette OUI » et un ticket de type **Demande** recevra « Recette NON ».

1. [Préparer l’entité, les droits et les deux tickets de recette](Preparer-la-recette.md).
2. [Créer le workflow, paramétrer les blocs et relier les deux sorties](Construire-un-workflow.md).
3. [Simuler le chemin, publier puis contrôler chaque suivi](Publier-et-verifier.md).

Pour partir d’un processus déjà défini, ouvrez **Plugins > Workflows ITSM > Bibliothèque de modèles**. Le guide du modèle d’escalade vous accompagne depuis le choix de la catégorie ITIL jusqu’à l’affectation du groupe. [Utiliser un modèle et exploiter les workflows](Modeles-et-exploitation.md)

![La bibliothèque de modèles dans Workflows ITSM](../images/bibliotheque.webp)
