#!/bin/sh
# =============================================================================
# glpiworkflow - check_signatures.sh
# Vérifie que chaque méthode du plugin redéfinissant une méthode du noyau GLPI
# possède EXACTEMENT la même signature (typage) que le parent.
#
# À lancer DANS le conteneur GLPI :
#   docker cp check_signatures.sh glpi-app:/tmp/
#   docker exec glpi-app sh /tmp/check_signatures.sh
#
# Sortie : liste des méthodes redéfinies + signature parente GLPI en regard.
# Comparez visuellement : tout écart de typage = Fatal Compile Error potentielle.
# =============================================================================

GLPI_SRC="/var/www/glpi/src"
PLUGIN_SRC="/var/www/glpi/plugins/glpiworkflow/src"

# Méthodes du noyau GLPI susceptibles d'être redéfinies par un plugin
METHODS="getTypeName getTable getName getIcon getMenuName getMenuContent getSearchURL getFormURL defineTabs showForm canView canCreate canUpdate canDelete canPurge cronInfo getTabNameForItem displayTabContentForItem prepareInputForAdd prepareInputForUpdate post_addItem post_updateItem cleanDBonPurge rawSearchOptions"

echo "=================================================================="
echo " VÉRIFICATION DES SIGNATURES - glpiworkflow vs noyau GLPI"
echo "=================================================================="
echo ""

for method in $METHODS; do
    # Signature parente (CommonGLPI puis CommonDBTM)
    parent_sig=$(grep -hE "function ${method}\(" "$GLPI_SRC/CommonGLPI.php" "$GLPI_SRC/CommonDBTM.php" 2>/dev/null | head -1 | sed 's/^[[:space:]]*//')

    # Occurrences dans le plugin
    plugin_hits=$(grep -rnE "function ${method}\(" "$PLUGIN_SRC" 2>/dev/null)

    if [ -n "$plugin_hits" ]; then
        echo "── Méthode : ${method}"
        if [ -n "$parent_sig" ]; then
            echo "   PARENT GLPI : ${parent_sig}"
        else
            echo "   PARENT GLPI : (non trouvée dans CommonGLPI/CommonDBTM - vérifier classe parente réelle)"
        fi
        echo "$plugin_hits" | while IFS= read -r line; do
            echo "   PLUGIN      : ${line#*src/}"
        done
        echo ""
    fi
done

echo "=================================================================="
echo " RÈGLE : la partie après 'function nom(...)' doit être IDENTIQUE"
echo " entre PARENT et PLUGIN (même typage d'arguments et de retour)."
echo "=================================================================="
