/* GLPI Workflow 2.1. Browser DOM only; no HTML assembled from user-controlled data. */
(() => {
    'use strict';
    const app = document.getElementById('workflow-app');
    if (!app) return;
    const content = document.getElementById('wf-content');
    const status = document.getElementById('wf-status');
    const base = app.dataset.base;
    const editable = app.dataset.update === '1';
    let record = null;
    let catalog = null;
    let dirty = false;
    let busy = false;
    let view = 'list';
    let historyTimer = null;
    let inputCounter = 0;
    const labels = {pending: 'En file', running: 'En cours', waiting: 'En attente', done: 'Terminé',
        error: 'En erreur', paused: 'En pause', cancelled: 'Annulé', skipped: 'Ignorée'};
    const el = (tag, text, className) => {
        const node = document.createElement(tag);
        if (text !== undefined && text !== null) node.textContent = String(text);
        if (className) node.className = className;
        return node;
    };
    const button = (label, action, style = 'btn btn-outline-secondary') => {
        const node = el('button', label, style);
        node.type = 'button';
        node.addEventListener('click', () => Promise.resolve().then(action).catch(error => {
            const modal = node.closest('dialog');
            if (!modal) return showError(error);
            let alert = modal.querySelector('[role="alert"]');
            if (!alert) {
                alert = el('p', null, 'wf-help-box');
                alert.setAttribute('role', 'alert');
                modal.append(alert);
            }
            renderError(alert, error);
        }));
        return node;
    };
    const badge = (text, state) => {
        const node = el('span', text, 'wf-badge');
        node.dataset.state = state;
        return node;
    };
    const message = (text = '', kind = '') => {
        status.textContent = text;
        status.dataset.kind = kind;
        status.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    };
    function renderError(container, error) {
        container.textContent = error.message || String(error);
        if (error.reauthenticationRequired) {
            const link = el('a', 'Confirmer mon identité dans GLPI');
            link.href = base + '/Workflow/Reauthenticate';
            link.target = '_blank';
            link.rel = 'noopener';
            container.append(' ', link);
        }
    }
    const showError = error => {
        message('', 'error');
        renderError(status, error);
    };
    const changed = () => {
        dirty = true;
        const count = document.getElementById('wf-action-count');
        if (count && record) count.textContent = record.definition.steps.length;
        const indicator = document.getElementById('wf-dirty');
        if (indicator) indicator.textContent = 'Modifications non enregistrées';
    };
    const date = value => value ? new Intl.DateTimeFormat('fr-FR', {dateStyle: 'short', timeStyle: 'short'})
        .format(new Date(value.replace(' ', 'T') + 'Z')) : 'Aucune';
    async function api(path, body) {
        const headers = {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'};
        if (app.dataset.token) headers['X-Glpi-Csrf-Token'] = app.dataset.token;
        if (body !== undefined) headers['Content-Type'] = 'application/json';
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 30000);
        try {
            const response = await fetch(base + '/api' + path, {method: body === undefined ? 'GET' : 'POST',
                credentials: 'same-origin', headers, body: body === undefined ? undefined : JSON.stringify(body),
                signal: controller.signal});
            if (response.redirected || response.status === 401) {
                throw new Error('Session GLPI expirée. Reconnectez-vous dans un autre onglet. Exportez votre brouillon avant de recharger cette page.');
            }
            if (response.status === 403) {
                const refusal = await response.json().catch(() => null);
                if (refusal?.reauthentication_required === true) {
                    const error = new Error('GLPI demande une confirmation de votre identité. Confirmez-la dans un autre onglet, puis revenez ici et relancez votre action.');
                    error.reauthenticationRequired = true;
                    throw error;
                }
                throw new Error('GLPI refuse la requête. Vérifiez votre session et vos droits. Vous pouvez exporter le brouillon avant de recharger.');
            }
            let payload;
            try { payload = await response.json(); }
            catch { throw new Error('Réponse GLPI inattendue. Vérifiez votre session puis rechargez la page.'); }
            if (!response.ok || payload.success !== true) {
                throw new Error(payload.error || `La requête a échoué (${response.status}).`);
            }
            return payload.data;
        } catch (error) {
            if (body !== undefined && error instanceof TypeError) throw new Error('Connexion interrompue. Vérifiez dans GLPI si la demande a abouti avant de la relancer. Votre brouillon peut être exporté.');
            if (error.name === 'AbortError') throw new Error('Délai dépassé. L’état de la sauvegarde est inconnu : rechargez avant de réessayer.');
            throw error;
        } finally { clearTimeout(timeout); }
    }
    function clear(nextView) {
        clearTimeout(historyTimer);
        view = nextView;
        content.replaceChildren();
        content.setAttribute('aria-busy', 'false');
        document.querySelectorAll('[data-view]').forEach(node => {
            if (node.dataset.view === view) node.setAttribute('aria-current', 'page');
            else node.removeAttribute('aria-current');
        });
    }
    function mayLeave() {
        return !dirty || window.confirm('Quitter sans enregistrer les modifications de ce workflow ?');
    }
    function field(label, value, setter, options = {}) {
        const wrapper = el('div', null, 'wf-field' + (options.wide ? ' wf-wide' : ''));
        const id = `wf-field-${++inputCounter}`;
        const caption = el('label', label + (options.required ? ' *' : ''));
        caption.htmlFor = id;
        let input;
        if (options.options) {
            input = el('select', null, 'form-select');
            const choices = options.required ? options.options : [{id: '', name: 'Aucun'}, ...options.options];
            for (const option of choices) {
                const node = el('option', option.name ?? option.label ?? option.id);
                node.value = String(option.id);
                input.append(node);
            }
            if (value !== undefined && value !== null && value !== '' && !choices.some(o => String(o.id) === String(value))) {
                const option = el('option', `Valeur conservée : ${value}`);
                option.value = String(value);
                input.append(option);
            }
        } else if (options.type === 'textarea') input = el('textarea', null, 'form-control');
        else {
            input = el('input', null, 'form-control');
            input.type = options.type || 'text';
            if (input.type === 'number') { input.min = options.min ?? '0'; input.max = options.max ?? '525600'; input.step = '1'; }
        }
        input.id = id;
        input.value = value ?? '';
        input.required = Boolean(options.required);
        input.disabled = Boolean(options.disabled);
        if (options.maxlength) input.maxLength = options.maxlength;
        input.addEventListener('change', () => {
            if (!wrapper.closest('dialog')) changed();
            Promise.resolve().then(() => setter(input.value)).catch(showError);
        });
        wrapper.append(caption, input);
        if (options.help) wrapper.append(el('small', options.help));
        return wrapper;
    }
    function section(number, title) {
        const box = el('section', null, 'wf-card wf-section');
        const heading = el('h3');
        heading.append(el('span', number, 'wf-number'), el('span', title));
        box.append(heading);
        return box;
    }
    function emptyDefinition() {
        return {name: '', comment: '', itil_type: 'Ticket', entities_id: Number(app.dataset.entity), is_recursive: 0,
            trigger_event: 'manual', trigger_criteria: {operator: 'AND', criteria: []}, reexecution_policy: 'once_per_object',
            steps: [], schedule: {kind: 'none', timezone: 'Europe/Paris', time: '09:00', minutes: 60, weekday: 1, day: 1}};
    }
    async function getCatalog(type = 'Ticket') { return api('/catalog?type=' + encodeURIComponent(type)); }
    async function list(search = '', before = 0, append = false) {
        if (!append) {
            if (!mayLeave()) return;
            dirty = false;
            clear('list');
            const toolbar = el('div', null, 'wf-toolbar');
            toolbar.append(el('h2', 'Mes workflows'));
            const input = el('input', null, 'form-control');
            input.placeholder = 'Rechercher par nom…'; input.setAttribute('aria-label', 'Rechercher un workflow'); input.value = search;
            input.addEventListener('keydown', event => { if (event.key === 'Enter') list(input.value).catch(showError); });
            toolbar.append(input); content.append(toolbar, el('div', null, 'wf-grid'));
        }
        const result = await api('/workflows?search=' + encodeURIComponent(search) + '&before=' + before);
        const grid = content.querySelector('.wf-grid');
        if (!grid || view !== 'list') return;
        for (const row of result.rows) {
            const card = el('article', null, 'wf-card');
            card.append(badge(row.is_active ? 'Actif' : 'Brouillon / pause', row.is_active ? 'active' : 'paused'),
                el('h3', row.name), el('p', row.comment || 'Un processus GLPI à construire et à suivre.'));
            const footer = el('div', null, 'wf-card-footer');
            footer.append(el('span', `${row.itil_type} • #${row.id}`, 'wf-help'), button('Ouvrir →', () => open(row.id), 'btn btn-primary'));
            card.append(el('small', 'Prochaine occurrence : ' + date(row.next_run_at), 'wf-help'), footer); grid.append(card);
        }
        content.querySelector('[data-more]')?.remove();
        if (!result.rows.length && !append) grid.append(el('div', 'Aucun workflow. Commencez avec un modèle ou créez votre premier processus.', 'wf-empty'));
        if (result.next_cursor) {
            const more = button('Afficher la suite', () => list(search, result.next_cursor, true)); more.dataset.more = '1'; content.append(more);
        }
    }
    async function open(id) {
        if (!mayLeave()) return;
        content.setAttribute('aria-busy', 'true');
        message('Chargement de la définition complète…');
        // Never construct an editable empty workflow after a failed request.
        const loaded = await api('/workflows/' + id);
        const metadata = await getCatalog(loaded.definition.itil_type);
        window.GlpiWorkflowGraph.inspectStructure(loaded.definition);
        record = loaded; catalog = metadata; dirty = false;
        message(); designer();
    }
    async function create(definition) {
        if (!mayLeave()) return;
        const def = definition || emptyDefinition();
        window.GlpiWorkflowGraph.inspectStructure(def);
        catalog = await getCatalog(def.itil_type);
        record = {id: 0, revision: 0, is_active: false, definition: def};
        dirty = false; message(); designer();
    }
    function configFields(container, values, definitions, fieldChange) {
        const grid = el('div', null, 'wf-fields');
        for (const [key, meta] of Object.entries(definitions || {})) {
            let choices = meta.options;
            const lookup = {'dropdown_group': 'groups', 'dropdown_ticket_status': 'statuses',
                'dropdown_requesttype': 'requesttypes', 'dropdown_solutiontype': 'solutiontypes'}[meta.type];
            if (lookup) choices = catalog.lookups?.[lookup] || [];
            if (meta.type === 'checkbox') choices = [{id: 0, name: 'Non'}, {id: 1, name: 'Oui'}];
            grid.append(field(meta.label, values[key], value => {
                values[key] = value;
                if (fieldChange && key === 'field') fieldChange();
            },
                {type: meta.type === 'textarea' ? 'textarea' : meta.type === 'number' ? 'number' : 'text',
                    options: choices, required: meta.required, wide: meta.type === 'textarea', disabled: !editable && record.id > 0}));
        }
        container.append(grid);
    }
    function triggerSection(def) {
        const box = section('2', 'Quand démarrer ?');
        const grid = el('div', null, 'wf-fields');
        grid.append(field('Déclencheur', def.trigger_event, value => { def.trigger_event = value; designer(); }, {options: catalog.events, required: true}),
            field('Réexécution', def.reexecution_policy, value => { def.reexecution_policy = value; }, {options: catalog.policies, required: true}));
        box.append(grid, el('p', 'Les critères ci-dessous sélectionnent les objets. Les conditions de chaque étape décident ensuite de poursuivre ou d’attendre.', 'wf-help'));
        const criteria = def.trigger_criteria || (def.trigger_criteria = {operator: 'AND', criteria: []});
        criteria.criteria ||= [];
        box.append(field('Combinaison des critères', criteria.operator || 'AND', value => { criteria.operator = value; },
            {options: [{id: 'AND', name: 'Tous les critères (ET)'}, {id: 'OR', name: 'Au moins un critère (OU)'}], required: true}));
        for (const [index, criterion] of criteria.criteria.entries()) {
            const row = el('div', null, 'wf-condition'); const fields = el('div', null, 'wf-fields');
            const metadata = catalog.fields.find(item => item.id === criterion.field);
            const operators = catalog.operators.filter(item => !metadata?.operators || metadata.operators.includes(item.id));
            fields.append(field('Champ', criterion.field, value => { criterion.field = value; criterion.operator = 'equals'; criterion.value = ''; designer(); },
                {options: catalog.fields.map(item => ({id: item.id, name: item.name || item.label})), required: true}),
            field('Comparaison', criterion.operator, value => { criterion.operator = value; }, {options: operators, required: true}),
            field('Valeur', criterion.value, value => { criterion.value = value; }, {options: metadata?.options, required: true}));
            row.append(fields, button('Retirer le critère', () => { criteria.criteria.splice(index, 1); changed(); designer(); })); box.append(row);
        }
        box.append(button('+ Ajouter un critère', () => {
            criteria.criteria.push({field: 'status', operator: 'equals', value: ''}); changed(); designer();
        }));
        if (def.trigger_condition_class) box.append(el('p', 'Condition initiale héritée conservée : ' + def.trigger_condition_class.split('\\').pop(), 'wf-help-box'));
        return box;
    }
    function conditionEditor(container, owner, refresh) {
        const box = el('div', null, 'wf-conditions');
        box.append(field('Combinaison', owner.condition_operator || 'AND', value => {
            owner.condition_operator = value;
        }, {options: [{id: 'AND', name: 'Toutes les conditions (ET)'}, {id: 'OR', name: 'Au moins une condition (OU)'}], required: true}));
        const writable = editable || record.id === 0;
        owner.conditions ||= [];
        for (const [index, condition] of owner.conditions.entries()) {
            const row = el('div', null, 'wf-condition');
            row.append(field('Condition', condition.condition_class, value => {
                condition.condition_class = value;
                condition.parameters = {};
                refresh();
            }, {options: catalog.conditions.map(item => ({id: item.class, name: item.label})), required: true}));
            const metadata = catalog.conditions.find(item => item.class === condition.condition_class);
            condition.parameters = {...condition.parameters};
            if (metadata) {
                const definitions = {...metadata.param_fields};
                const comparedField = catalog.fields.find(item => item.id === condition.parameters.field);
                if (definitions.field && definitions.value && comparedField?.options?.length) {
                    definitions.value = {...definitions.value, options: comparedField.options};
                }
                configFields(row, condition.parameters, definitions, () => {
                    delete condition.parameters.value; refresh();
                });
            }
            if (writable) row.append(button('Retirer la condition', () => {
                owner.conditions.splice(index, 1); changed(); refresh();
            }));
            box.append(row);
        }
        if (writable && catalog.conditions.length && owner.conditions.length < 20) box.append(button('Ajouter une condition', () => {
            owner.conditions.push({condition_class: catalog.conditions[0].class, parameters: {}});
            changed(); refresh();
        }));
        container.append(box);
    }
    function actionEditor(container, step, refresh, updateTitles) {
        const fields = el('div', null, 'wf-fields');
        fields.append(field('Nom de l’étape', step.name, value => {
            step.name = value; updateTitles();
        }, {required: true, maxlength: 255}),
            field('Action', step.action_class, value => {
                const previous = catalog.actions.find(item => item.class === step.action_class);
                const next = catalog.actions.find(item => item.class === value);
                if (previous?.label === step.name && next) step.name = next.label;
                step.action_class = value; step.config = {}; refresh();
            }, {options: catalog.actions.map(item => ({id: item.class, name: item.label})), required: true}));
        container.append(fields);
        const action = catalog.actions.find(item => item.class === step.action_class);
        step.config = {...step.config};
        if (action) configFields(container, step.config, action.config_fields);
        else container.append(el('p', 'Action inconnue ou désactivée. Sélectionnez une action disponible.', 'wf-help-box'));
        const options = el('details', null, 'wf-graph-options');
        options.open = Boolean(step.conditions?.length);
        options.append(el('summary', 'Conditions propres à cette action'),
            field('Si les conditions ne sont pas réunies…', step.step_mode, value => { step.step_mode = value; },
                {options: [{id: 'conditional', name: 'Ignorer cette action et continuer'}, {id: 'blocking', name: 'Attendre, puis réévaluer'}], required: true}));
        conditionEditor(options, step, refresh);
        container.append(options);
    }
    function scheduleSection(def) {
        const box = section('3', 'Planifier les occurrences');
        const schedule = def.schedule ||= {kind: 'none', timezone: 'Europe/Paris'};
        const grid = el('div', null, 'wf-fields');
        grid.append(field('Récurrence', schedule.kind, value => { schedule.kind = value; designer(); }, {options: [
            {id: 'none', name: 'Pas de planification'}, {id: 'interval', name: 'À intervalle régulier'},
            {id: 'daily', name: 'Chaque jour'}, {id: 'weekly', name: 'Chaque semaine'}, {id: 'monthly', name: 'Chaque mois'}], required: true}),
        field('Fuseau horaire', schedule.timezone || 'Europe/Paris', value => { schedule.timezone = value; }, {required: true, help: 'Exemple : Europe/Paris ou America/Montreal.'}));
        if (schedule.kind === 'interval') grid.append(field('Intervalle en minutes', schedule.minutes ?? 60,
            value => { schedule.minutes = Number(value); }, {type: 'number', required: true, min: 5}));
        if (['daily', 'weekly', 'monthly'].includes(schedule.kind)) grid.append(field('Heure locale', schedule.time || '09:00',
            value => { schedule.time = value; }, {type: 'time', required: true}));
        if (schedule.kind === 'weekly') grid.append(field('Jour', schedule.weekday || 1, value => { schedule.weekday = Number(value); },
            {options: ['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'].map((name,i) => ({id: i+1, name})), required: true}));
        if (schedule.kind === 'monthly') grid.append(field('Jour du mois', schedule.day || 1, value => { schedule.day = Number(value); },
            {type: 'number', min: 1, max: 31, required: true, help: 'Un mois sans ce jour est ignoré.'}));
        if (schedule.kind !== 'none') grid.append(field('À partir du', schedule.start_date || '', value => { schedule.start_date = value; }, {type: 'date'}),
            field('Jusqu’au', schedule.end_date || '', value => { schedule.end_date = value; }, {type: 'date'}));
        box.append(grid, el('p', 'L’action automatique GLPI doit fonctionner en mode CLI chaque minute. Après une interruption, les créneaux manqués sont regroupés. La politique « une seule fois par objet » reste applicable.', 'wf-help-box'));
        return box;
    }
    function designer() {
        const settingsOpen = view === 'designer' && content.querySelector('[data-settings]')?.open;
        clear('designer');
        const def = record.definition;
        const toolbar = el('div', null, 'wf-toolbar'); toolbar.append(el('h2', record.id ? def.name : 'Nouveau workflow'));
        const actions = el('div', null, 'wf-actions');
        if (record.id) actions.append(button('Journal des exécutions', () => history(record.id)));
        actions.append(button('Exporter JSON', exportDefinition));
        if (editable || record.id === 0) {
            actions.append(button('Enregistrer le brouillon', () => save(false)));
            if (editable) actions.append(button('Publier et activer', () => save(true), 'btn btn-primary'));
        }
        toolbar.append(actions); content.append(toolbar);
        const layout = el('div', null, 'wf-layout'); const main = el('div'); const panel = el('aside', null, 'wf-card wf-panel');
        const basics = section('1', 'Définir le processus'); const fields = el('div', null, 'wf-fields');
        toolbar.prepend(field('Nom du workflow', def.name, value => { def.name = value; },
            {required: true, maxlength: 255}));
        toolbar.querySelector('h2').remove();
        fields.append(field('Objet GLPI', def.itil_type, async value => { def.itil_type = value; catalog = await getCatalog(value); designer(); },
                {options: ['Ticket','Problem','Change'].map(id => ({id, name: {Ticket:'Ticket',Problem:'Problème',Change:'Changement'}[id]})), required: true, disabled: record.id > 0}),
            field('Entité (identifiant)', def.entities_id, value => { def.entities_id = Number(value); }, {type: 'number', disabled: record.id > 0}),
            field('Inclure les sous-entités', def.is_recursive, value => { def.is_recursive = Number(value); }, {options: [{id: 0, name: 'Non'}, {id: 1, name: 'Oui'}], required: true}),
            field('Description', def.comment, value => { def.comment = value; }, {type: 'textarea', wide: true})); basics.append(fields);
        const settings = el('details', null, 'wf-graph-options');
        settings.dataset.settings = '1';
        settings.open = Boolean(settingsOpen);
        settings.append(el('summary', 'Paramètres du workflow et planification'), basics, triggerSection(def), scheduleSection(def));
        const graph = window.GlpiWorkflowGraph.mount({
            def, catalog, writable: editable || record.id === 0, el, button, field, changed,
            editAction: actionEditor, editConditions: conditionEditor,
            editTrigger: () => {
                settings.open = true;
                const trigger = settings.querySelectorAll('.wf-section')[1];
                trigger.scrollIntoView({block: 'center'});
                trigger.querySelector('select')?.focus({preventScroll: true});
            }
        });
        content.append(graph);
        main.append(settings);
        panel.append(el('h3', 'Prêt à automatiser ?'), badge(record.is_active ? 'Version publiée active' : 'Brouillon / pause', record.is_active ? 'active' : 'paused'));
        const summary = el('ul', null, 'wf-summary');
        for (const [label, value] of [['Étapes', def.steps.length], ['Révision', record.revision], ['Entité', def.entities_id]]) {
            const li = el('li');
            const total = el('strong', value);
            if (label === 'Étapes') total.id = 'wf-action-count';
            li.append(el('span', label), total);
            summary.append(li);
        }
        if (record.published_revision) {
            const published = el('li');
            published.append(el('span', 'Révision publiée'), el('strong', record.published_revision));
            summary.append(published);
        }
        panel.append(summary);
        if (record.draft_differs_from_publication) panel.append(el('p',
            'Le brouillon contient des modifications à publier avant de vérifier ce chemin sur un objet GLPI.', 'wf-help-box'));
        const indicator = el('p', dirty ? 'Modifications non enregistrées' : 'Toutes les modifications sont enregistrées', 'wf-help wf-dirty'); indicator.id = 'wf-dirty'; panel.append(indicator);
        if (editable || record.id === 0) {
            if (editable) panel.append(button('Vérifier et simuler', preview));
            if (record.id) {
                panel.append(button(record.is_active ? 'Mettre en pause' : 'Réactiver', toggle), button('Lancer sur un objet', run));
            }
        }
        panel.append(el('div', 'La publication utilise vos droits actuels. Les modifications d’un brouillon ne remplacent pas la version publiée. Chaque exécution conserve sa définition.', 'wf-help-box'));
        layout.append(main, panel); content.append(layout);
        if (!editable && record.id > 0) {
            settings.querySelectorAll('button').forEach(node => { node.disabled = true; });
            content.querySelectorAll('input,select,textarea').forEach(node => { node.disabled = true; });
        }
    }
    async function save(publish) {
        if (busy) return;
        for (const input of content.querySelectorAll('input,select,textarea')) {
            if (!input.validity.valid) {
                for (let parent = input.parentElement; parent; parent = parent.parentElement) {
                    if (parent.tagName === 'DETAILS') parent.open = true;
                }
                input.reportValidity();
                return;
            }
        }
        busy = true;
        app.inert = true;
        content.setAttribute('aria-busy', 'true');
        message(publish ? 'Validation et publication…' : 'Enregistrement du brouillon…');
        try {
            record = await api(`/workflows/${record.id}/save`, {revision: record.revision, definition: record.definition, publish});
            dirty = false; designer(); message(publish ? 'Workflow publié. Les prochains événements utiliseront cette définition.' : 'Brouillon enregistré en une seule opération.', 'success');
        } finally {
            busy = false;
            app.inert = false;
            content.setAttribute('aria-busy', 'false');
        }
    }
    function dialog(title, build) {
        const modal = el('dialog', null, 'wf-dialog'); modal.append(el('h2', title));
        const body = el('div'); modal.append(body); build(body, () => modal.close());
        modal.append(button('Fermer', () => modal.close())); app.append(modal);
        modal.addEventListener('close', () => modal.remove()); modal.showModal();
    }
    async function preview() {
        const result = await api('/preview', {definition: record.definition});
        dialog('Vérification du workflow', body => {
            body.append(el('p', `${result.steps} étapes valides. Aucune action exécutée.`));
            if (result.next_dates_utc.length) {
                body.append(el('h3', 'Prochaines occurrences')); const dates = el('ol');
                result.next_dates_utc.forEach(value => dates.append(el('li', date(value)))); body.append(dates);
            }
            let id = '';
            body.append(field('Simuler sur l’objet GLPI n°', '', value => { id = value; }, {type: 'number', min: 1}),
                button('Vérifier le chemin', async () => {
                    if (!Number.isSafeInteger(Number(id)) || Number(id) <= 0) throw new Error('Renseignez un identifiant d’objet GLPI valide.');
                    const check = await api('/preview', {definition: record.definition, items_id: Number(id)});
                    body.querySelector('.wf-preview-result')?.remove();
                    const result = el('div', null, 'wf-preview-result');
                    result.append(el('p', check.trigger_matches ? 'Les critères d’état sont réunis.' : 'Les critères ne sont pas réunis.'), el('p', check.message, 'wf-help'));
                    if (check.path?.length) {
                        const path = el('ol');
                        check.path.forEach(node => {
                            const choice = {yes: ' • Oui', no: ' • Non'}[node.port] || '';
                            path.append(el('li', node.name + choice));
                        });
                        result.append(el('h3', 'Chemin simulé'), path);
                    }
                    body.append(result);
                }));
        });
    }
    async function toggle() {
        if (dirty) throw new Error('Enregistrez ou rechargez le brouillon avant de changer l’activation.');
        await api(`/workflows/${record.id}/state`, {revision: record.revision, active: !record.is_active});
        await open(record.id);
    }
    function run() {
        if (dirty || !record.is_active || record.draft_differs_from_publication) throw new Error('Publiez les modifications et activez le workflow avant de le lancer.');
        dialog('Lancer une exécution', (body, close) => {
            let id = '';
            body.append(el('p', 'Cette commande met une exécution en file. Les actions seront appliquées par le traitement automatique GLPI.'),
                field(`Identifiant ${record.definition.itil_type}`, '', value => { id = value; }, {type: 'number', min: 1, required: true}),
                button('Mettre en file', async () => {
                    const result = await api(`/workflows/${record.id}/run`, {items_id: Number(id)}); close();
                    message(`Exécution #${result.execution_id} enregistrée. Le journal permet de suivre son avancement.`, 'success');
                }, 'btn btn-primary'));
        });
    }
    function exportDefinition() {
        const blob = new Blob([JSON.stringify({schema_version: 4, workflow: record.definition}, null, 2)], {type:'application/json'});
        const url = URL.createObjectURL(blob); const link = el('a'); link.href = url;
        link.download = 'workflow-' + (record.id || 'brouillon') + '.json'; link.click(); URL.revokeObjectURL(url);
    }
    async function history(id, before = 0, append = false) {
        if (!append) {
            if (!mayLeave()) return;
            dirty = false; clear('history');
            const toolbar = el('div', null, 'wf-toolbar'); toolbar.append(el('h2', 'Journal des exécutions'),
                button('Actualiser', () => history(id)), button('Retour au concepteur', () => open(id))); content.append(toolbar);
        }
        const data = await api(`/history/${id}?before=${before}`);
        if (view !== 'history') return;
        if (!append) content.querySelector('.wf-table-wrap')?.remove();
        const wrapper = el('div', null, 'wf-table-wrap wf-card'); const table = el('table', null, 'wf-table'); const head = el('tr');
        ['Exécution','Objet','Origine','État','Début','Durée',''].forEach(text => head.append(el('th', text)));
        const thead = el('thead'); thead.append(head); const tbody = el('tbody');
        for (const row of data.rows) {
            const tr = el('tr'); tr.append(el('td', `#${row.id} • v${row.revision}`), el('td', `${row.itemtype} #${row.items_id}`), el('td', row.source));
            const state = el('td'); state.append(badge(labels[row.status] || row.status, row.status)); tr.append(state, el('td', date(row.triggered_at)), el('td', `${row.duration_ms} ms`));
            const last = el('td'); last.append(button('Détail', () => detail(row.id))); tr.append(last); tbody.append(tr);
        }
        table.append(thead, tbody); wrapper.append(table); content.append(wrapper);
        if (!data.rows.length) wrapper.append(el('p', 'Aucune exécution visible sur cette page.', 'wf-empty'));
        content.querySelector('[data-more]')?.remove();
        if (data.next_cursor) { const more = button('Exécutions antérieures', () => history(id, data.next_cursor, true)); more.dataset.more = '1'; content.append(more); }
        if (!append && data.rows.some(row => ['pending','running','waiting'].includes(row.status))) {
            historyTimer = setTimeout(() => { if (view === 'history' && !document.hidden) history(id).catch(showError); }, 20000);
        }
    }
    async function detail(id) {
        const data = await api('/executions/' + id);
        dialog(`Exécution #${id}`, body => {
            body.append(badge(labels[data.run.status] || data.run.status, data.run.status),
                el('p', `Objet : ${data.run.itemtype} #${data.run.items_id} • Révision ${data.run.revision}`));
            if (data.run.error_message) body.append(el('p', data.run.error_message, 'wf-help-box'));
            const timeline = el('div', null, 'wf-timeline');
            for (const step of data.steps) {
                const article = el('article'); article.append(el('h4', step.step_name || `Étape #${step.steps_id}`),
                    badge(labels[step.status] || step.status, step.status), el('p', `${date(step.executed_at)} • ${step.duration_ms} ms`, 'wf-help'));
                if (step.port === 'yes' || step.port === 'no') {
                    const choice = step.port === 'yes' ? 'Oui' : 'Non';
                    article.append(el('p', 'Branche ' + choice + ' → ' + (step.next_node_name || step.next_node_id), 'wf-branch-result'));
                }
                timeline.append(article);
            }
            body.append(timeline, el('h3', 'Objets GLPI impactés'));
            for (const effect of data.effects) {
                const line = el('p'); const link = el('a', `${effect.itemtype} #${effect.items_id}`);
                const target = new URL(effect.url, window.location.href);
                if (target.origin === window.location.origin) link.href = target.href;
                line.append(link, el('span', ` • ${effect.operation}`)); body.append(line);
                const changes = el('details'); changes.append(el('summary', 'Valeurs avant / après'), el('pre', JSON.stringify(effect.changes, null, 2), 'wf-details')); body.append(changes);
            }
            if (!data.effects.length) body.append(el('p', 'Aucun effet visible. Les droits sur chaque objet sont vérifiés.', 'wf-help'));
            if (editable && ['error','paused'].includes(data.run.status)) body.append(button('Reprendre à la dernière étape validée', async () => {
                await api(`/executions/${id}/control`, {operation:'resume'}); message(`Exécution #${id} remise en file.`, 'success');
            }));
            if (editable && ['pending','waiting','paused','error'].includes(data.run.status)) body.append(button('Annuler cette exécution', async () => {
                await api(`/executions/${id}/control`, {operation:'cancel'}); message(`Exécution #${id} annulée.`, 'success');
            }));
        });
    }
    async function templates() {
        if (!mayLeave()) return;
        dirty = false; catalog = await getCatalog(); clear('templates');
        const toolbar = el('div', null, 'wf-toolbar'); toolbar.append(el('h2', 'Un point de départ pour chaque processus'));
        const upload = el('input'); upload.type = 'file'; upload.accept = '.json,application/json'; upload.setAttribute('aria-label','Importer un workflow JSON');
        upload.addEventListener('change', async () => {
            try { const file = upload.files[0]; if (!file) return; if (file.size > 1048576) throw new Error('Le fichier dépasse 1 Mo.');
                const json = JSON.parse(await file.text()); if (!json?.workflow || typeof json.workflow !== 'object' || Array.isArray(json.workflow)) {
                    throw new Error('Format de workflow invalide.');
                }
                // Files without a version were accepted by 2.0 for linear definitions.
                const version = json.schema_version ?? 3;
                if (![1, 2, 3, 4].includes(version) || (version === 4) !== Object.hasOwn(json.workflow, 'graph')) {
                    throw new Error('La version du fichier ne correspond pas au format du workflow.');
                }
                if (json.variables && Object.keys(json.variables).length) templateDialog(json);
                else await create(normalize(json.workflow));
            } catch (error) { showError(error); }
        }); toolbar.append(upload); content.append(toolbar);
        const grid = el('div', null, 'wf-grid');
        for (const template of catalog.templates) {
            const card = el('article', null, 'wf-card'); card.append(badge(template.category, ''), el('h3', template.name),
                el('p', template.description), el('p', `${template.step_count} étapes`, 'wf-help'),
                button('Utiliser ce modèle', async () => templateDialog(await api('/templates/' + encodeURIComponent(template.key))), 'btn btn-primary')); grid.append(card);
        }
        content.append(grid);
    }
    function normalize(workflow) {
        if (!workflow || typeof workflow !== 'object' || Array.isArray(workflow)) {
            throw new Error('Définition de workflow invalide.');
        }
        const def = {...emptyDefinition(), ...structuredClone(workflow)};
        def.entities_id = Number(app.dataset.entity);
        if (workflow.trigger) {
            def.trigger_event = workflow.trigger.event || 'item_add_or_update';
            def.trigger_criteria = workflow.trigger.criteria || {operator:'AND',criteria:[]};
            def.reexecution_policy = workflow.trigger.reexecution_policy || 'once_per_object';
            def.trigger_condition_class = workflow.trigger.condition_class || '';
            def.trigger_parameters = workflow.trigger.parameters || {};
        }
        def.steps.forEach(step => { step.is_active ??= 1; step.config ||= {}; step.conditions ||= []; });
        return def;
    }
    function templateDialog(template) {
        dialog(template.name || 'Importer le workflow', (body, close) => {
            const mapping = {};
            for (const prerequisite of template.prerequisites || []) body.append(el('p', prerequisite, 'wf-help-box'));
            for (const [key, meta] of Object.entries(template.variables || {})) {
                mapping[key] = meta.default ?? '';
                const lookup = {group:'groups',itilcategory:'categories',tasktemplate:'tasktemplates',calendar:'calendars',assetstate:'states'}[meta.type];
                body.append(field(meta.label || key, mapping[key], value => { mapping[key] = value; },
                    {type: meta.type === 'number' ? 'number' : 'text', options: lookup ? catalog.lookups?.[lookup] : meta.options, required: meta.required}));
            }
            const resolve = value => {
                if (typeof value === 'string') {
                    const exact = value.match(/^\{\{([A-Z0-9_]+)\}\}$/);
                    if (exact) return mapping[exact[1]] ?? '';
                    return value.replace(/\{\{([A-Z0-9_]+)\}\}/g, (_, key) => mapping[key] ?? '');
                }
                if (Array.isArray(value)) return value.map(resolve);
                if (value && typeof value === 'object') return Object.fromEntries(Object.entries(value).map(([key,item]) => [key,resolve(item)]));
                return value;
            };
            body.append(button('Ouvrir dans le concepteur', async () => {
                for (const input of body.querySelectorAll('input,select,textarea')) if (!input.reportValidity()) return;
                const def = normalize(resolve(template.workflow)); close(); dirty = false; await create(def); changed();
            }, 'btn btn-primary'));
        });
    }
    document.querySelectorAll('[data-view]').forEach(node => node.addEventListener('click', () => {
        const action = {list, templates, new: () => create()}[node.dataset.view]; if (action) action().catch(showError);
    }));
    window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
    const initial = Number(app.dataset.id) ? () => open(Number(app.dataset.id)) : app.dataset.new === '1' ? () => create() : list;
    initial().catch(error => { content.setAttribute('aria-busy','false'); showError(error);
        content.append(button('Réessayer le chargement', () => initial())); });
})();
