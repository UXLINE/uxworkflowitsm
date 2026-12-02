# Journal de construction GLPIWorkflow

## 1er décembre 2026 | Version 2.1.0

Le détail des évolutions et des contrôles exécutés figure dans le [journal de la version 2.1.0](RECETTE_2.1.0.md).

## Version 2.0.0

## 17 novembre 2026 - Cadrage et preuves

- Demande : paquet complet pour GLPI 11.0.12 et 12.0.2, sécurité, performances, ergonomie, récurrence et traçabilité.
- Source : archive glpiworkflow (2).zip, version déclarée 1.8.0.
- Notice Source Code GLPI dev.docx extraite et sections applicables consultées : standards PSR-12, contrôleurs, droits, migrations, cron, traduction, réauthentification et migration GLPI 11.
- Copies officielles des versions GLPI cibles récupérées pour vérifier les signatures et les comportements réels.
- Décision : nouvelle version majeure 2.0.0 ; conserver la clé et le dossier glpiworkflow ; migrer les données au lieu de demander une réinstallation.
- Décision : isoler les changements GLPI 11/12 ; aucune modification du coeur GLPI.
- Les contrôles restent à exécuter. Aucun résultat de conformité n’est présumé.

## Construction du socle 2.0.0

- Correction automatique des 3951 écarts corrigeables signalés par PHPCBF sur les 74 fichiers PHP initiaux. Cette étape ne constitue pas le contrôle PHPCS final.
- Ajout d’adaptateurs de propriétés héritées séparés pour GLPI 11 et 12 ; retrait de la redéclaration incompatible du droit Profile.
- Suppression de l’exemption de session API inutilisée.
- Remplacement des six anciens contrôleurs par un contrôleur consolidé : mutations POST seulement, contrôle de taille JSON, erreurs explicites, contrôle des droits, des entités et du parent.
- Remplacement du moteur synchrone par une file persistante. Les hooks mettent en file ; le worker exécute une étape par transaction, avec verrou, instantané de définition, contrôle des droits du publieur, déduplication séparée et progression persistante.
- Ajout de la sauvegarde atomique et d’un numéro de révision pour détecter les modifications concurrentes. Séparation du brouillon et de la définition publiée.
- Migration conservatrice des définitions et journaux 1.8.0 : anciennes définitions conservées inactives ; anciennes exécutions inachevées mises en pause pour revue.
- Retrait de l’attribution systématique de tous les droits à tous les profils centraux. Les droits existants sont conservés ; l’installation ne complète que le profil administrateur installateur, s’il est identifié.
- Reprise des huit actions via les modèles natifs GLPI : contrôle avant écriture, liste de champs autorisés, historique natif et effets corrélés. Suppression des écritures directes des utilisateurs de matériels dans les tables du coeur.
- Ajout d’un évaluateur central pour les 29 conditions. Références et objets liés soumis aux droits. Correction de l’attente depuis begin_waiting_date, de la réponse du demandeur depuis le démarrage, et des conditions portant sur les résultats de la même exécution.
- Ajout des récurrences par intervalle, jour, semaine et mois, fuseau horaire, dates limites et aperçu de cinq occurrences. Sélection des objets par lots avec curseur persistant et borne supérieure.
- Ajout des services de journalisation, de reprise manuelle, d’annulation et de rétention. Le registre de déduplication est conservé indépendamment des journaux.
- Nouvelle interface sans dépendance JavaScript externe : cartes, étapes ordonnées, conditions guidées, aperçu, sauvegarde unique, publication, bibliothèque de modèles, import/export JSON et journal d’exécution.
- Installation de bancs locaux isolés PHP 8.4 et MariaDB 11.8 ; installation effective des distributions officielles GLPI 11.0.12 et 12.0.2.
- Premier test réel sur GLPI 12.0.2 : création, publication, création de ticket, mise en file et ajout de suivi terminés. Des incompatibilités de signature et d’appel ont été détectées et corrigées pendant cette vérification.
- Contrôles complets encore en cours : matrice des actions, droits inter-entités, concurrence, parcours navigateur, PHPCS final, distribution et documentation.
