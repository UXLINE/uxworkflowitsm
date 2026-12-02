/* GLPIWorkflow graph editor. All labels, including imported values, are rendered as text. */
(() => {
    'use strict';

    const svgNS = 'http://www.w3.org/2000/svg';
    const kinds = {start: 'Déclencheur', action: 'Action', condition: 'Condition', end: 'Fin'};
    const ports = {next: 'Suite', yes: 'Oui', no: 'Non', in: 'Entrée'};
    const outputs = {start: ['next'], action: ['next'], condition: ['yes', 'no'], end: []};
    const coordinate = value => Math.min(100000, Math.max(0, Math.round(value)));
    const blockWidth = 188;
    const blockHeight = 90;

    function chain(steps) {
        const nodes = [{id: 'start', type: 'start', x: 32, y: 80}];
        steps.forEach((step, index) => {
            nodes.push({id: 'step-' + (index + 1), type: 'action', step_index: index, x: 300 + 266 * index, y: 80});
        });
        nodes.push({id: 'end', type: 'end', x: 300 + 266 * steps.length, y: 80});
        const edges = nodes.slice(1).map((node, index) => ({from: nodes[index].id, port: 'next', to: node.id}));
        return {nodes, edges};
    }

    function inspectStructure(def) {
        const graph = def.graph;
        if (!Array.isArray(def.steps) || def.steps.length > 50) throw new Error('Liste d’étapes invalide.');
        if (graph === undefined) return;
        const fail = () => { throw new Error('Les identifiants, les positions ou les liaisons du schéma importé sont invalides.'); };
        if (!graph || !Array.isArray(graph.nodes) || !Array.isArray(graph.edges)
            || graph.nodes.length > 100 || graph.edges.length > 200) fail();
        const nodes = new Map();
        const represented = new Set();
        let starts = 0;
        for (const node of graph.nodes) {
            if (!node || typeof node.id !== 'string' || !/^[A-Za-z][A-Za-z0-9_-]{0,63}$/.test(node.id)
                || nodes.has(node.id) || !Object.hasOwn(kinds, node.type)
                || [node.x, node.y].some(value => !Number.isInteger(value) || coordinate(value) !== value)) fail();
            nodes.set(node.id, node);
            if (node.type === 'start') starts++;
            if (node.type === 'action') {
                if (!Number.isInteger(node.step_index) || !def.steps[node.step_index] || represented.has(node.step_index)) fail();
                represented.add(node.step_index);
            }
            if (node.type === 'condition' && (!Array.isArray(node.conditions) || node.conditions.length > 20
                || !['AND', 'OR'].includes(node.condition_operator)
                || (node.name !== undefined && (typeof node.name !== 'string' || Array.from(node.name).length > 255)))) fail();
        }
        if (starts !== 1 || represented.size !== def.steps.length) fail();
        const used = new Set();
        for (const edge of graph.edges) {
            if (!edge || !nodes.has(edge.from) || !nodes.has(edge.to) || nodes.get(edge.to).type === 'start'
                || !outputs[nodes.get(edge.from).type].includes(edge.port)) fail();
            const key = edge.from + ':' + edge.port;
            if (used.has(key)) fail();
            used.add(key);
        }
    }

    function mount({def, catalog, writable, el, button, field, changed, editAction, editConditions, editTrigger}) {
        inspectStructure(def);
        const graph = def.graph ??= chain(def.steps);
        let selected = graph.nodes.find(node => node.type === 'start');
        let pending = null;
        let paletteDrag = null;
        let drag = null;
        let zoom = 1;
        const cards = new Map();
        const editor = el('section', null, 'wf-graph');
        editor.setAttribute('aria-label', 'Schéma du workflow');
        const controls = el('div', null, 'wf-graph-controls');
        const workspace = el('div', null, 'wf-graph-workspace');
        const palette = el('aside', null, 'wf-graph-palette');
        palette.append(el('h3', 'Blocs'));
        const viewport = el('div', null, 'wf-graph-viewport');
        viewport.tabIndex = 0;
        viewport.setAttribute('aria-label', 'Zone de dessin défilante');
        const stage = el('div', null, 'wf-graph-stage');
        const wires = document.createElementNS(svgNS, 'svg');
        wires.setAttribute('aria-hidden', 'true');
        wires.classList.add('wf-graph-wires');
        const inspector = el('section', null, 'wf-graph-inspector');
        const guidance = el('p', null, 'wf-graph-guidance');
        guidance.setAttribute('aria-live', 'polite');
        function hint(text) {
            guidance.textContent = text || (writable
                ? 'Glissez un bloc sur le schéma. Reliez une sortie à une entrée par glissement ou par deux clics.'
                : 'Sélectionnez un bloc pour consulter ses paramètres.');
        }
        function title(node) {
            if (node.type === 'action') return def.steps[node.step_index]?.name || kinds.action;
            if (node.type === 'condition') return node.name || 'Condition';
            if (node.type === 'start') {
                const event = catalog.events.find(item => item.id === def.trigger_event);
                return event?.name || event?.label || kinds.start;
            }
            return 'Fin du parcours';
        }
        function updateTitles() {
            graph.nodes.forEach(node => {
                const card = cards.get(node.id);
                if (!card) return;
                const text = card.querySelector('.wf-node-label');
                text.textContent = title(node);
                text.title = title(node);
                card.querySelectorAll('.wf-port').forEach(port => {
                    port.title = ports[port.dataset.port] + ' · ' + title(node);
                    port.setAttribute('aria-label', port.title);
                });
                card.querySelector('.wf-node-title').setAttribute('aria-label', kinds[node.type] + ' : ' + title(node));
                card.dataset.selected = String(node === selected);
                card.querySelector('.wf-node-title').setAttribute('aria-pressed', card.dataset.selected);
            });
        }
        function size() {
            const width = Math.max(650, ...graph.nodes.map(node => node.x + blockWidth + 180));
            const height = Math.max(375, ...graph.nodes.map(node => node.y + blockHeight + 120));
            stage.style.width = width + 'px';
            stage.style.height = height + 'px';
        }
        function point(node, port) {
            const button = cards.get(node.id)?.querySelector('[data-port="' + port + '"]');
            if (!button) return null;
            // Relative CSS offsets keep ports aligned even before the editor is mounted.
            return {x: node.x + (port === 'in' ? 0 : blockWidth),
                y: node.y + (port === 'yes' ? 28 : port === 'no' ? 66 : blockHeight / 2)};
        }
        function path(a, b, port) {
            const line = document.createElementNS(svgNS, 'path');
            const bend = Math.max(48, Math.min(160, Math.abs(b.x - a.x) / 2));
            line.setAttribute('d', 'M ' + a.x + ' ' + a.y + ' C ' + (a.x + bend) + ' ' + a.y
                + ' ' + (b.x - bend) + ' ' + b.y + ' ' + b.x + ' ' + b.y);
            line.classList.add('wf-edge');
            line.dataset.port = port;
            return line;
        }
        function draw() {
            wires.replaceChildren();
            const byId = new Map(graph.nodes.map(node => [node.id, node]));
            for (const edge of graph.edges) {
                const from = byId.get(edge.from);
                const to = byId.get(edge.to);
                if (!from || !to || !outputs[from.type].includes(edge.port)) continue;
                const a = point(from, edge.port);
                const b = point(to, 'in');
                if (!a || !b) continue;
                const line = path(a, b, edge.port);
                line.dataset.from = edge.from;
                line.dataset.to = edge.to;
                wires.append(line);
            }
            if (drag?.kind === 'wire') {
                const line = path(point(drag.node, drag.port), drag.cursor, drag.port);
                line.classList.add('wf-edge-preview');
                wires.append(line);
            }
        }
        function cancelLink() {
            pending = null;
            stage.querySelectorAll('.wf-port[aria-pressed]').forEach(port => port.setAttribute('aria-pressed', 'false'));
        }
        function selectOutput(node, port) {
            if (!writable) return;
            cancelLink();
            pending = {node, port};
            cards.get(node.id).querySelector('[data-port="' + port + '"]').setAttribute('aria-pressed', 'true');
            hint('Sortie « ' + ports[port] + ' » de « ' + title(node) + ' ». Choisissez l’entrée du bloc suivant. Échap annule.');
        }
        function reaches(from, target) {
            const seen = new Set();
            const queue = [from];
            while (queue.length) {
                const id = queue.pop();
                if (id === target) return true;
                if (seen.has(id)) continue;
                seen.add(id);
                graph.edges.filter(edge => edge.from === id).forEach(edge => queue.push(edge.to));
            }
            return false;
        }
        function connect(to) {
            if (!writable || !pending) return;
            const {node: from, port} = pending;
            if (to.type === 'start' || reaches(to.id, from.id)) {
                hint('Cette liaison créerait une boucle ou reviendrait au déclencheur. Choisissez une autre entrée.');
                return;
            }
            const previous = graph.edges.find(edge => edge.from === from.id && edge.port === port);
            if (previous) previous.to = to.id;
            else graph.edges.push({from: from.id, port, to: to.id});
            cancelLink();
            changed();
            draw();
            inspect();
            hint(title(from) + ' • ' + ports[port] + ' → ' + title(to));
        }
        function select(node) {
            selected = node;
            updateTitles();
            inspect();
        }
        function remove(node) {
            if (!writable || node.type === 'start') return;
            graph.edges = graph.edges.filter(edge => edge.from !== node.id && edge.to !== node.id);
            graph.nodes.splice(graph.nodes.indexOf(node), 1);
            if (node.type === 'action') {
                def.steps.splice(node.step_index, 1);
                for (const other of graph.nodes) {
                    if (other.type === 'action' && other.step_index > node.step_index) other.step_index--;
                }
            }
            cards.get(node.id).remove();
            cards.delete(node.id);
            cancelLink();
            select(graph.nodes.find(other => other.type === 'start'));
            size();
            draw();
            changed();
            hint('Bloc et liaisons supprimés.');
        }
        function inspect() {
            inspector.replaceChildren();
            if (!selected) return;
            const node = selected;
            const bar = el('div', null, 'wf-graph-inspector-heading');
            bar.append(el('h3', 'Paramètres du bloc · ' + kinds[node.type]));
            if (writable && node.type !== 'start') {
                bar.append(button('Supprimer le bloc', () => remove(node)));
            }
            inspector.append(bar);
            const refresh = () => { updateTitles(); inspect(); };
            if (node.type === 'start') {
                inspector.append(button('Paramétrer le déclencheur', editTrigger));
            }
            if (node.type === 'condition') {
                inspector.append(field('Nom de la condition', node.name || '', value => {
                    node.name = value; updateTitles();
                }, {maxlength: 255, disabled: !writable}));
                editConditions(inspector, node, refresh);
            }
            if (node.type === 'action') editAction(inspector, def.steps[node.step_index], refresh, updateTitles);
            for (const port of outputs[node.type]) {
                const edge = graph.edges.find(edge => edge.from === node.id && edge.port === port);
                const target = edge && graph.nodes.find(other => other.id === edge.to);
                const row = el('div', null, 'wf-graph-connection');
                row.append(el('span', ports[port] + ' → ' + (target ? title(target) : 'À relier')));
                if (writable && edge) row.append(button('Délier', () => {
                    graph.edges.splice(graph.edges.indexOf(edge), 1); changed(); draw(); inspect();
                }));
                inspector.append(row);
            }
            if (!writable) inspector.querySelectorAll('input,select,textarea').forEach(input => { input.disabled = true; });
        }
        function coords(event) {
            const bounds = stage.getBoundingClientRect();
            return {x: (event.clientX - bounds.left) / zoom, y: (event.clientY - bounds.top) / zoom};
        }
        function move(node, x, y) {
            node.x = coordinate(x);
            node.y = coordinate(y);
            const card = cards.get(node.id);
            card.style.left = node.x + 'px';
            card.style.top = node.y + 'px';
            size();
            draw();
        }
        function newBlock(type, x, y) {
            if (!writable || !['action', 'condition', 'end'].includes(type)) return;
            if ((type === 'action' && def.steps.length >= 50) || graph.nodes.length >= 100) {
                hint('Le nombre maximal de blocs est atteint.'); return;
            }
            let suffix = 1;
            while (cards.has(type + '-' + suffix)) suffix++;
            const node = {id: type + '-' + suffix, type, x: coordinate(x), y: coordinate(y)};
            if (type === 'action') {
                const action = catalog.actions[0];
                if (!action) { hint('Aucune action disponible.'); return; }
                node.step_index = def.steps.length;
                def.steps.push({name: action.label, action_class: action.class, config: {},
                    is_active: 1, step_order: node.step_index, step_mode: 'conditional', condition_operator: 'AND', conditions: []});
            }
            if (type === 'condition') {
                const condition = catalog.conditions[0];
                if (!condition) { hint('Aucune condition disponible.'); return; }
                node.name = 'Condition ' + suffix;
                node.condition_operator = 'AND';
                node.conditions = [{condition_class: condition.class, parameters: {}}];
            }
            graph.nodes.push(node);
            cancelLink();
            addCard(node);
            select(node);
            size();
            changed();
            hint('Bloc ajouté. Configurez-le puis reliez ses ports.');
        }
        function addCard(node) {
            const card = el('article', null, 'wf-graph-node');
            card.dataset.id = node.id;
            card.dataset.type = node.type;
            card.style.left = node.x + 'px';
            card.style.top = node.y + 'px';
            cards.set(node.id, card);
            const handle = el('button', null, 'wf-node-title');
            handle.type = 'button';
            handle.append(el('small', kinds[node.type]), el('strong', title(node), 'wf-node-label'));
            handle.addEventListener('click', () => select(node));
            handle.addEventListener('pointerdown', event => {
                if (!writable || event.button !== 0 || drag) return;
                const pos = coords(event);
                drag = {kind: 'move', node, id: event.pointerId, start: pos, x: node.x, y: node.y};
                handle.setPointerCapture(event.pointerId);
            });
            handle.addEventListener('keydown', event => {
                if (!writable) return;
                const delta = {ArrowUp: [0,-16], ArrowDown: [0,16], ArrowLeft: [-16,0], ArrowRight: [16,0]}[event.key];
                if (delta) { event.preventDefault(); move(node, node.x + delta[0], node.y + delta[1]); changed(); }
            });
            card.append(handle);
            const keys = node.type === 'start' ? outputs.start : ['in', ...outputs[node.type]];
            for (const key of keys) {
                const port = el('button', key === 'in' ? '●' : ports[key], 'wf-port');
                port.type = 'button';
                port.dataset.port = key;
                port.title = ports[key] + ' · ' + title(node);
                port.setAttribute('aria-label', port.title);
                port.disabled = !writable;
                if (key === 'in') {
                    port.addEventListener('click', () => connect(node));
                } else {
                    port.setAttribute('aria-pressed', 'false');
                    port.addEventListener('click', event => {
                        // A pointer drag also synthesizes a click on its capture target.
                        if (port.dataset.suppressClick && event.detail !== 0) { delete port.dataset.suppressClick; return; }
                        selectOutput(node, key);
                    });
                    port.addEventListener('pointerdown', event => {
                        if (event.button !== 0 || drag) return;
                        delete port.dataset.suppressClick;
                        const pos = coords(event);
                        drag = {kind: 'wire', node, port: key, id: event.pointerId, start: pos, cursor: pos};
                        port.setPointerCapture(event.pointerId);
                    });
                }
                card.append(port);
            }
            stage.append(card);
        }
        stage.addEventListener('pointermove', event => {
            if (!drag || drag.id !== event.pointerId) return;
            const pos = coords(event);
            const dx = pos.x - drag.start.x;
            const dy = pos.y - drag.start.y;
            if (Math.abs(dx) + Math.abs(dy) < 4 && !drag.moved) return;
            drag.moved = true;
            if (drag.kind === 'move') move(drag.node, drag.x + dx, drag.y + dy);
            else { drag.cursor = pos; draw(); }
        });
        function finish(event, cancelled) {
            if (!drag || drag.id !== event.pointerId) return;
            const gesture = drag;
            drag = null;
            if (gesture.moved && gesture.kind === 'move') {
                if (cancelled) move(gesture.node, gesture.x, gesture.y);
                else changed();
            } else if (gesture.moved && !cancelled) {
                const output = cards.get(gesture.node.id).querySelector('[data-port="' + gesture.port + '"]');
                output.dataset.suppressClick = '1';
                selectOutput(gesture.node, gesture.port);
                const port = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-port="in"]');
                if (port && stage.contains(port)) {
                    const id = port.closest('.wf-graph-node').dataset.id;
                    connect(graph.nodes.find(node => node.id === id));
                }
            }
            draw();
        }
        stage.addEventListener('pointerup', event => finish(event, false));
        stage.addEventListener('pointercancel', event => finish(event, true));
        editor.addEventListener('keydown', event => {
            if (event.key === 'Escape') { cancelLink(); hint(); }
        });
        for (const type of ['action', 'condition', 'end']) {
            const add = el('button', kinds[type], 'wf-palette-block');
            add.type = 'button';
            add.dataset.nodeType = type;
            add.disabled = !writable;
            add.draggable = writable;
            add.addEventListener('dragstart', event => {
                paletteDrag = type;
                event.dataTransfer.effectAllowed = 'copy';
                event.dataTransfer.setData('text/plain', kinds[type]);
            });
            add.addEventListener('dragend', () => { paletteDrag = null; });
            let touch = null;
            add.addEventListener('pointerdown', event => {
                if (!writable || event.pointerType === 'mouse') return;
                touch = {id: event.pointerId, x: event.clientX, y: event.clientY};
                add.setPointerCapture(event.pointerId);
            });
            add.addEventListener('pointerup', event => {
                if (!touch || event.pointerId !== touch.id) return;
                const moved = Math.abs(touch.x - event.clientX) + Math.abs(touch.y - event.clientY) > 8;
                touch = null;
                if (!moved) return;
                add.dataset.suppressClick = '1';
                if (!viewport.contains(document.elementFromPoint(event.clientX, event.clientY))) return;
                const pos = coords(event);
                newBlock(type, pos.x, pos.y);
            });
            add.addEventListener('pointercancel', () => { touch = null; });
            add.addEventListener('click', event => {
                if (add.dataset.suppressClick) {
                    delete add.dataset.suppressClick;
                    if (event.detail !== 0) return;
                }
                const x = Math.round(viewport.scrollLeft / zoom) + 44;
                let y = Math.round(viewport.scrollTop / zoom) + 40;
                while (graph.nodes.some(node => Math.abs(node.x - x) < blockWidth + 20
                    && Math.abs(node.y - y) < blockHeight + 20)) y += blockHeight + 42;
                newBlock(type, x, y);
                if (selected) viewport.scrollTop = Math.max(0, y * zoom - 100);
            });
            palette.append(add);
        }
        stage.addEventListener('dragover', event => {
            if (writable && paletteDrag) { event.preventDefault(); event.dataTransfer.dropEffect = 'copy'; }
        });
        stage.addEventListener('drop', event => {
            if (!writable || !paletteDrag) return;
            event.preventDefault();
            const pos = coords(event);
            newBlock(paletteDrag, pos.x, pos.y);
            paletteDrag = null;
        });
        const fit = button('Vue d’ensemble', () => {
            const right = Math.max(1, ...graph.nodes.map(node => node.x + blockWidth + 24));
            const bottom = Math.max(1, ...graph.nodes.map(node => node.y + blockHeight + 20));
            zoom = Math.min(1, viewport.clientWidth / right, viewport.clientHeight / bottom);
            stage.style.zoom = String(zoom);
            viewport.scrollTo(0, 0);
            percentage.textContent = Math.round(zoom * 100) + ' %';
        });
        const actualSize = button('Taille réelle', () => {
            zoom = 1;
            stage.style.zoom = '1';
            if (selected) {
                viewport.scrollLeft = Math.max(0, selected.x - (viewport.clientWidth - blockWidth) / 2);
                viewport.scrollTop = Math.max(0, selected.y - (viewport.clientHeight - blockHeight) / 2);
            }
            percentage.textContent = '100 %';
        });
        const percentage = el('output', '100 %');
        controls.append(el('h3', 'Schéma'), percentage, fit, actualSize);
        viewport.append(stage);
        workspace.append(palette, viewport);
        editor.append(controls, workspace, guidance, inspector);
        stage.append(wires);
        graph.nodes.forEach(addCard);
        updateTitles();
        inspect();
        size();
        draw();
        hint();
        return editor;
    }

    window.GlpiWorkflowGraph = Object.freeze({mount, inspectStructure});
})();
