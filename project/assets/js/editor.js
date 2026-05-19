/**
 * editor.js - Motor do Editor Visual de Algoritmos
 * Plataforma de Algoritmos Visuais
 */

(function () {
    'use strict';

    // =============================================
    // STATE
    // =============================================
    const state = {
        nodes: [],        // { id, type, label, x, y, config }
        connections: [],  // { id, from, to, label }
        selectedNode: null,
        connecting: null, // { fromId, fromSide }
        zoom: 1,
        panX: 0, panY: 0,
        isDirty: false,
        nodeIdCounter: 1,
        connIdCounter: 1,
        executionActive: false,
        stepDelay: 500,
    };

    // =============================================
    // DOM REFS
    // =============================================
    const $ = id => document.getElementById(id);
    const $el = (sel, ctx = document) => ctx.querySelector(sel);
    const $all = (sel, ctx = document) => ctx.querySelectorAll(sel);

    const canvasArea   = $('canvasArea');
    const canvasVP     = $('canvasViewport');
    const blocksLayer  = $('canvasBlocks');
    const svgLayer     = $('connectionsSvg');
    const tempSvg      = $('tempConnSvg');
    const tempLine     = $('tempConnLine');
    const canvasHint   = $('canvasHint');
    const saveStatus   = $('saveStatus');
    const execLog      = $('execLog');
    const execVars     = $('execVars');
    const varTable     = $('varTable');
    const noSelection  = $('noSelection');
    const blockProps   = $('blockProperties');
    const propBlockType = $('propBlockType');
    const propFields   = $('propFields');
    const toast        = $('toast');
    const importModal  = $('importModal');

    // =============================================
    // INIT
    // =============================================
    function init() {
        loadInitialData();
        bindPaletteDrag();
        bindCanvasDrop();
        bindButtons();
        bindKeyboard();
        bindTabSwitcher();
        bindExportDropdown();
        bindVersionRestore();
        updateSaveStatus(false);
    }

    function loadInitialData() {
        const nodes = APP_CONFIG.initialNodes || [];
        const conns = APP_CONFIG.initialConnections || [];

        // Find max IDs
        nodes.forEach(n => {
            state.nodeIdCounter = Math.max(state.nodeIdCounter, parseInt(n.id) + 1);
            const config = typeof n.config_json === 'string' ? JSON.parse(n.config_json || '{}') : (n.config || {});
            state.nodes.push({ id: n.id, type: n.type, label: n.label, x: parseFloat(n.pos_x), y: parseFloat(n.pos_y), config });
        });

        conns.forEach(c => {
            state.connIdCounter = Math.max(state.connIdCounter, parseInt(c.id) + 1);
            state.connections.push({ id: c.id, from: c.from_node_id, to: c.to_node_id, label: c.condition_label || null });
        });

        renderAll();
        if (state.nodes.length > 0) {
            canvasHint.style.display = 'none';
        }
    }

    // =============================================
    // RENDER
    // =============================================
    function renderAll() {
        renderBlocks();
        renderConnections();
    }

    function renderBlocks() {
        blocksLayer.innerHTML = '';
        state.nodes.forEach(node => renderBlock(node));
    }

    function renderBlock(node) {
        const el = document.createElement('div');
        el.className = `canvas-block`;
        el.dataset.id = node.id;
        el.dataset.type = node.type;
        el.style.left = node.x + 'px';
        el.style.top  = node.y + 'px';
        if (state.selectedNode === node.id) el.classList.add('selected');

        el.innerHTML = buildBlockHTML(node);

        // Drag block
        el.addEventListener('mousedown', e => {
            if (e.target.classList.contains('conn-point')) return;
            e.stopPropagation();
            startBlockDrag(e, node.id);
        });

        // Select
        el.addEventListener('click', e => {
            if (e.target.classList.contains('conn-point')) return;
            selectNode(node.id);
        });

        // Connection points
        $all('.conn-point', el).forEach(cp => {
            cp.addEventListener('mousedown', e => {
                e.stopPropagation();
                startConnection(e, node.id, cp.dataset.side);
            });
        });

        blocksLayer.appendChild(el);
    }

    function buildBlockHTML(node) {
        const icons = {
            start:     '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8" fill="currentColor"/></svg>',
            end:       '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="12" cy="12" r="10"/><rect x="8" y="8" width="8" height="8" fill="currentColor"/></svg>',
            variable:  '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><rect x="3" y="5" width="18" height="14" rx="2"/></svg>',
            operation: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="12" cy="12" r="3"/></svg>',
            condition: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M12 2L22 12L12 22L2 12Z"/></svg>',
            loop:      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/></svg>',
            output:    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
            input:     '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14"/></svg>',
        };

        const typeLabels = { start:'Início', end:'Fim', variable:'Variável', operation:'Operação', condition:'Condição', loop:'Loop', output:'Saída', input:'Entrada' };

        let connPoints = '';
        const type = node.type;

        if (type === 'start') {
            connPoints = `<div class="conn-point conn-bottom" data-side="bottom"></div>`;
        } else if (type === 'end') {
            connPoints = `<div class="conn-point conn-top" data-side="top"></div>`;
        } else if (type === 'condition' || type === 'loop') {
            connPoints = `
                <div class="conn-point conn-top" data-side="top"></div>
                <div class="conn-point conn-true" data-side="true" title="TRUE"></div>
                <div class="conn-point conn-false" data-side="false" title="FALSE"></div>
            `;
        } else {
            connPoints = `
                <div class="conn-point conn-top" data-side="top"></div>
                <div class="conn-point conn-bottom" data-side="bottom"></div>
            `;
        }

        const contentText = getNodeContentText(node);

        if (type === 'start' || type === 'end') {
            return `
                <div class="block-header">${icons[type]} ${typeLabels[type]}</div>
                ${connPoints}
            `;
        }

        return `
            <div class="block-body">
                <div class="block-header">${icons[type] || ''} ${typeLabels[type] || type}</div>
                <div class="block-content">${escapeHtml(contentText)}</div>
            </div>
            ${connPoints}
        `;
    }

    function getNodeContentText(node) {
        const c = node.config || {};
        switch (node.type) {
            case 'variable':  return `${c.varName || 'x'} = ${c.varValue !== undefined ? c.varValue : '0'}`;
            case 'operation': return `${c.varName || 'x'} = ${c.expression || ''}`;
            case 'condition': return `IF ${c.condition || ''}`;
            case 'loop':      return `WHILE ${c.condition || ''}`;
            case 'output':    return `PRINT ${c.expression || ''}`;
            case 'input':     return `READ ${c.varName || 'x'}`;
            default: return node.label || '';
        }
    }

    function renderConnections() {
        // Clear existing connection elements (keep defs)
        $all('.conn-group', svgLayer).forEach(el => el.remove());

        state.connections.forEach(conn => {
            const fromEl = blocksLayer.querySelector(`[data-id="${conn.from}"]`);
            const toEl   = blocksLayer.querySelector(`[data-id="${conn.to}"]`);
            if (!fromEl || !toEl) return;

            const fromNode = state.nodes.find(n => String(n.id) === String(conn.from));
            const toNode   = state.nodes.find(n => String(n.id) === String(conn.to));
            if (!fromNode || !toNode) return;

            drawConnection(conn, fromNode, toNode);
        });
    }

    function getConnPoint(node, side) {
        const el = blocksLayer.querySelector(`[data-id="${node.id}"]`);
        if (!el) return { x: node.x, y: node.y };
        const rect = el.getBoundingClientRect();
        const vpRect = canvasArea.getBoundingClientRect();
        const scale = state.zoom;

        // Calculate position relative to viewport including pan/zoom
        const elX = node.x;
        const elY = node.y;
        const w = el.offsetWidth;
        const h = el.offsetHeight;

        switch (side) {
            case 'top':    return { x: elX + w/2, y: elY };
            case 'bottom': return { x: elX + w/2, y: elY + h };
            case 'left':   return { x: elX,       y: elY + h/2 };
            case 'right':  return { x: elX + w,   y: elY + h/2 };
            case 'true':   return { x: elX + w*0.25, y: elY + h };
            case 'false':  return { x: elX + w*0.75, y: elY + h };
            default:       return { x: elX + w/2, y: elY + h };
        }
    }

    function drawConnection(conn, fromNode, toNode) {
        const fromEl = blocksLayer.querySelector(`[data-id="${fromNode.id}"]`);
        const toEl   = blocksLayer.querySelector(`[data-id="${toNode.id}"]`);
        if (!fromEl || !toEl) return;

        // Determine sides
        let fromSide = conn.label === 'true' ? 'true' : conn.label === 'false' ? 'false' : 'bottom';
        let toSide = 'top';

        // Override based on node types
        if (fromNode.type === 'start') fromSide = 'bottom';

        const from = getConnPoint(fromNode, fromSide);
        const to   = getConnPoint(toNode, toSide);

        const g = document.createElementNS('http://www.w3.org/2000/svg', 'g');
        g.classList.add('conn-group');
        g.dataset.connId = conn.id;

        // Bezier curve
        const dx = to.x - from.x;
        const dy = to.y - from.y;
        const curve = Math.min(Math.abs(dy) * 0.5, 80) + 20;

        const d = `M ${from.x} ${from.y} C ${from.x} ${from.y + curve}, ${to.x} ${to.y - curve}, ${to.x} ${to.y}`;

        // Clickable transparent line
        const hitLine = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        hitLine.setAttribute('d', d);
        hitLine.setAttribute('stroke', 'transparent');
        hitLine.setAttribute('stroke-width', '12');
        hitLine.setAttribute('fill', 'none');
        hitLine.style.cursor = 'pointer';
        hitLine.addEventListener('click', e => {
            e.stopPropagation();
            if (confirm('Excluir esta conexão?')) {
                deleteConnection(conn.id);
            }
        });

        const line = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        line.setAttribute('d', d);
        line.classList.add('connection-line');

        g.appendChild(hitLine);
        g.appendChild(line);

        // Label for condition connections
        if (conn.label) {
            const midX = (from.x + to.x) / 2;
            const midY = (from.y + to.y) / 2;
            const text = document.createElementNS('http://www.w3.org/2000/svg', 'text');
            text.setAttribute('x', midX + 4);
            text.setAttribute('y', midY);
            text.classList.add('connection-label');
            text.textContent = conn.label.toUpperCase();
            g.appendChild(text);
        }

        svgLayer.appendChild(g);
    }

    // =============================================
    // DRAG BLOCK
    // =============================================
    let dragState = null;

    function startBlockDrag(e, nodeId) {
        const node = state.nodes.find(n => String(n.id) === String(nodeId));
        if (!node) return;

        const startX = e.clientX;
        const startY = e.clientY;
        const origX  = node.x;
        const origY  = node.y;

        dragState = { nodeId, startX, startY, origX, origY };

        const onMove = e2 => {
            if (!dragState) return;
            const dx = (e2.clientX - dragState.startX) / state.zoom;
            const dy = (e2.clientY - dragState.startY) / state.zoom;
            node.x = Math.max(0, dragState.origX + dx);
            node.y = Math.max(0, dragState.origY + dy);
            const el = blocksLayer.querySelector(`[data-id="${nodeId}"]`);
            if (el) { el.style.left = node.x + 'px'; el.style.top = node.y + 'px'; }
            renderConnections();
        };

        const onUp = () => {
            dragState = null;
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);
            markDirty();
        };

        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
    }

    // =============================================
    // PALETTE DRAG
    // =============================================
    function bindPaletteDrag() {
        $all('.palette-block').forEach(block => {
            block.addEventListener('dragstart', e => {
                e.dataTransfer.setData('block-type', block.dataset.type);
            });
        });
    }

    function bindCanvasDrop() {
        canvasArea.addEventListener('dragover', e => e.preventDefault());
        canvasArea.addEventListener('drop', e => {
            e.preventDefault();
            const type = e.dataTransfer.getData('block-type');
            if (!type) return;

            const rect = canvasArea.getBoundingClientRect();
            const x = (e.clientX - rect.left) / state.zoom;
            const y = (e.clientY - rect.top)  / state.zoom;

            addNode(type, x - 70, y - 20);
        });
    }

    function addNode(type, x, y) {
        const typeLabels = { start:'Início', end:'Fim', variable:'Variável', operation:'Operação', condition:'Condição', loop:'Loop', output:'Saída', input:'Entrada' };
        const id = 'n_' + (state.nodeIdCounter++);
        const node = { id, type, label: typeLabels[type] || type, x, y, config: getDefaultConfig(type) };
        state.nodes.push(node);
        canvasHint.style.display = 'none';
        renderBlock(node);
        renderConnections();
        selectNode(id);
        markDirty();
    }

    function getDefaultConfig(type) {
        switch (type) {
            case 'variable':  return { varName: 'x', varValue: '0' };
            case 'operation': return { varName: 'x', expression: 'x + 1' };
            case 'condition': return { condition: 'x > 0' };
            case 'loop':      return { condition: 'x > 0' };
            case 'output':    return { expression: 'x' };
            case 'input':     return { varName: 'x', defaultValue: '0' };
            default: return {};
        }
    }

    // =============================================
    // CONNECTIONS
    // =============================================
    function startConnection(e, nodeId, side) {
        state.connecting = { fromId: nodeId, fromSide: side };

        const node = state.nodes.find(n => String(n.id) === String(nodeId));
        const pt   = getConnPoint(node, side);

        tempSvg.style.display = 'block';
        tempLine.setAttribute('x1', pt.x);
        tempLine.setAttribute('y1', pt.y);
        tempLine.setAttribute('x2', pt.x);
        tempLine.setAttribute('y2', pt.y);

        const onMove = e2 => {
            const rect  = canvasArea.getBoundingClientRect();
            const mx = (e2.clientX - rect.left) / state.zoom;
            const my = (e2.clientY - rect.top)  / state.zoom;
            tempLine.setAttribute('x2', mx);
            tempLine.setAttribute('y2', my);
        };

        const onUp = e2 => {
            tempSvg.style.display = 'none';
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);

            // Find target block
            const target = e2.target.closest('.canvas-block');
            if (target && target.dataset.id !== String(nodeId)) {
                const toId   = target.dataset.id;
                const toNode = state.nodes.find(n => String(n.id) === String(toId));
                if (toNode) {
                    // Determine label
                    let label = null;
                    const fromNode = state.nodes.find(n => String(n.id) === String(nodeId));
                    if (fromNode && (fromNode.type === 'condition' || fromNode.type === 'loop')) {
                        const side2 = state.connecting.fromSide;
                        label = (side2 === 'true') ? 'true' : (side2 === 'false') ? 'false' : null;
                    }
                    addConnection(nodeId, toId, label);
                }
            }
            state.connecting = null;
        };

        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
    }

    function addConnection(fromId, toId, label = null) {
        // Avoid duplicate
        const exists = state.connections.find(c =>
            String(c.from) === String(fromId) &&
            String(c.to)   === String(toId)   &&
            c.label === label
        );
        if (exists) return;

        const id = 'c_' + (state.connIdCounter++);
        const conn = { id, from: fromId, to: toId, label };
        state.connections.push(conn);

        const fromNode = state.nodes.find(n => String(n.id) === String(fromId));
        const toNode   = state.nodes.find(n => String(n.id) === String(toId));
        if (fromNode && toNode) drawConnection(conn, fromNode, toNode);
        markDirty();
    }

    function deleteConnection(connId) {
        state.connections = state.connections.filter(c => String(c.id) !== String(connId));
        $all(`.conn-group[data-conn-id="${connId}"]`, svgLayer).forEach(el => el.remove());
        markDirty();
    }

    // =============================================
    // SELECTION & PROPERTIES
    // =============================================
    function selectNode(nodeId) {
        state.selectedNode = nodeId;

        // Update visual selection
        $all('.canvas-block').forEach(el => {
            el.classList.toggle('selected', String(el.dataset.id) === String(nodeId));
        });

        const node = state.nodes.find(n => String(n.id) === String(nodeId));
        if (node) {
            showProperties(node);
            // Switch to properties tab
            switchTab('properties');
        }
    }

    function showProperties(node) {
        noSelection.style.display = 'none';
        blockProps.style.display = 'block';

        const typeLabels = { start:'Início', end:'Fim', variable:'Variável', operation:'Operação', condition:'Condição', loop:'Loop', output:'Saída', input:'Entrada' };
        propBlockType.textContent = typeLabels[node.type] || node.type;

        propFields.innerHTML = '';

        const addField = (label, name, value, type = 'text') => {
            const div = document.createElement('div');
            div.className = 'form-group';
            div.innerHTML = `<label>${label}</label><input type="${type}" name="${name}" value="${escapeHtml(String(value ?? ''))}">`;
            div.querySelector('input').addEventListener('input', e => {
                node.config = node.config || {};
                node.config[name] = e.target.value;
                updateBlockDisplay(node);
                markDirty();
            });
            propFields.appendChild(div);
        };

        switch (node.type) {
            case 'variable':
                addField('Nome da Variável', 'varName',  node.config.varName  || 'x');
                addField('Valor Inicial',   'varValue', node.config.varValue !== undefined ? node.config.varValue : '0');
                break;
            case 'operation':
                addField('Variável Alvo',   'varName',    node.config.varName    || 'x');
                addField('Expressão',       'expression', node.config.expression || 'x + 1');
                break;
            case 'condition':
                addField('Condição (ex: x > 0)', 'condition', node.config.condition || 'x > 0');
                break;
            case 'loop':
                addField('Condição do Loop', 'condition', node.config.condition || 'x > 0');
                break;
            case 'output':
                addField('Expressão / Variável', 'expression', node.config.expression || 'x');
                break;
            case 'input':
                addField('Nome da Variável',  'varName',      node.config.varName      || 'x');
                addField('Valor Padrão',      'defaultValue', node.config.defaultValue || '0');
                break;
            default:
                propFields.innerHTML = '<p style="color:var(--text-muted);font-size:12px">Nenhuma propriedade editável.</p>';
        }
    }

    function updateBlockDisplay(node) {
        const el = blocksLayer.querySelector(`[data-id="${node.id}"]`);
        if (!el) return;
        const content = $el('.block-content', el);
        if (content) content.textContent = getNodeContentText(node);
    }

    function deselectAll() {
        state.selectedNode = null;
        $all('.canvas-block').forEach(el => el.classList.remove('selected'));
        noSelection.style.display = '';
        blockProps.style.display = 'none';
    }

    // =============================================
    // BUTTONS & EVENTS
    // =============================================
    function bindButtons() {
        // Save
        $('btnSave').addEventListener('click', saveAlgorithm);

        // Run buttons
        $('btnRun').addEventListener('click', () => { switchTab('execution'); runAlgorithm(); });
        $('btnRunFromPanel').addEventListener('click', runAlgorithm);

        // Validate
        $('btnValidate').addEventListener('click', validateAlgorithm);

        // Delete block
        $('btnDeleteBlock').addEventListener('click', () => {
            if (state.selectedNode && confirm('Excluir este bloco e suas conexões?')) {
                deleteNode(state.selectedNode);
            }
        });

        // Clear canvas
        $('btnClearCanvas').addEventListener('click', () => {
            if (confirm('Limpar todo o canvas?')) {
                state.nodes = [];
                state.connections = [];
                renderAll();
                deselectAll();
                canvasHint.style.display = '';
                markDirty();
            }
        });

        // Import
        $('btnImport').addEventListener('click', () => importModal.style.display = 'flex');
        $('closeImport').addEventListener('click', () => importModal.style.display = 'none');
        $('closeImportBtn').addEventListener('click', () => importModal.style.display = 'none');
        $('doImport').addEventListener('click', doImport);

        // Canvas click deselects
        canvasArea.addEventListener('click', e => {
            if (e.target === canvasArea || e.target === blocksLayer || e.target === canvasVP) {
                deselectAll();
            }
        });

        // Zoom
        $('btnZoomIn').addEventListener('click', () => setZoom(state.zoom + 0.1));
        $('btnZoomOut').addEventListener('click', () => setZoom(state.zoom - 0.1));
        $('btnZoomReset').addEventListener('click', () => setZoom(1));

        // Speed
        const speedSlider = $('execSpeed');
        speedSlider.addEventListener('input', () => {
            state.stepDelay = parseInt(speedSlider.value);
            $('speedLabel').textContent = speedSlider.value + 'ms';
        });
    }

    function bindKeyboard() {
        document.addEventListener('keydown', e => {
            if (e.key === 'Delete' || e.key === 'Backspace') {
                if (state.selectedNode && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
                    deleteNode(state.selectedNode);
                }
            }
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                saveAlgorithm();
            }
        });
    }

    function bindTabSwitcher() {
        $all('.panel-tab').forEach(tab => {
            tab.addEventListener('click', () => switchTab(tab.dataset.tab));
        });
    }

    function switchTab(tabName) {
        $all('.panel-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === tabName));
        $all('.tab-content').forEach(c => {
            c.classList.toggle('active', c.id === 'tab-' + tabName);
        });
    }

    function bindExportDropdown() {
        $('btnExport').addEventListener('click', e => {
            e.stopPropagation();
            $('exportMenu').classList.toggle('open');
        });
        document.addEventListener('click', () => $('exportMenu').classList.remove('open'));
    }

    function bindVersionRestore() {
        $all('.btn-restore').forEach(btn => {
            btn.addEventListener('click', () => restoreVersion(btn.dataset.id));
        });
    }

    // =============================================
    // ZOOM
    // =============================================
    function setZoom(z) {
        state.zoom = Math.max(0.3, Math.min(2, parseFloat(z.toFixed(1))));
        canvasVP.style.transform = `scale(${state.zoom})`;
        $('zoomLabel').textContent = Math.round(state.zoom * 100) + '%';
    }

    canvasArea.addEventListener('wheel', e => {
        e.preventDefault();
        const delta = e.deltaY > 0 ? -0.05 : 0.05;
        setZoom(state.zoom + delta);
    }, { passive: false });

    // =============================================
    // DELETE NODE
    // =============================================
    function deleteNode(nodeId) {
        state.nodes = state.nodes.filter(n => String(n.id) !== String(nodeId));
        state.connections = state.connections.filter(c => String(c.from) !== String(nodeId) && String(c.to) !== String(nodeId));
        deselectAll();
        renderAll();
        if (state.nodes.length === 0) canvasHint.style.display = '';
        markDirty();
    }

    // =============================================
    // SAVE
    // =============================================
    async function saveAlgorithm() {
        const name = $('algoName').value.trim();
        const desc = $('algoDesc').value.trim();
        if (!name) { showToast('Nome do algoritmo é obrigatório', 'error'); return; }

        const payload = {
            csrf_token: APP_CONFIG.csrfToken,
            id: APP_CONFIG.algorithmId,
            name,
            description: desc,
            nodes: state.nodes.map(n => ({
                id: n.id, type: n.type, label: n.label,
                pos_x: n.x, pos_y: n.y, config: n.config || {}
            })),
            connections: state.connections.map(c => ({
                from: c.from, to: c.to, label: c.label
            }))
        };

        try {
            const res = await fetch(`${APP_CONFIG.url}/index.php?page=api&action=save`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.success) {
                markSaved();
                showToast('Algoritmo salvo!', 'success');
            } else {
                showToast(data.error || 'Erro ao salvar', 'error');
            }
        } catch (err) {
            showToast('Erro de conexão ao salvar', 'error');
        }
    }

    // =============================================
    // VALIDATE
    // =============================================
    async function validateAlgorithm() {
        const nodes = state.nodes.map(n => ({ id: n.id, type: n.type, label: n.label, config: n.config || {} }));
        const conns = state.connections.map(c => ({ from: c.from, to: c.to, label: c.label }));

        try {
            const res = await fetch(`${APP_CONFIG.url}/index.php?page=api&action=validate`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ nodes, connections: conns })
            });
            const data = await res.json();

            // Remove old validation errors from exec panel
            const oldErrors = $('execLog').querySelector('.validation-errors');
            if (oldErrors) oldErrors.remove();

            if (data.valid) {
                showToast('✓ Algoritmo válido!', 'success');
            } else {
                switchTab('execution');
                const errDiv = document.createElement('div');
                errDiv.className = 'validation-errors';
                errDiv.innerHTML = `<h4>Erros de Validação</h4><ul>${data.errors.map(e => `<li>${escapeHtml(e)}</li>`).join('')}</ul>`;
                execLog.prepend(errDiv);
                showToast('Algoritmo tem erros', 'error');
            }
        } catch(e) {
            showToast('Erro ao validar', 'error');
        }
    }

    // =============================================
    // EXECUTE
    // =============================================
    async function runAlgorithm() {
        if (state.executionActive) return;
        state.executionActive = true;

        // Collect input values
        const inputs = {};
        $all('#inputFields input').forEach(inp => {
            inputs[inp.dataset.varname] = inp.value;
        });

        execLog.innerHTML = '<p class="log-empty">Executando...</p>';
        execVars.style.display = 'none';

        try {
            const res = await fetch(`${APP_CONFIG.url}/index.php?page=api&action=execute`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    csrf_token: APP_CONFIG.csrfToken,
                    id: APP_CONFIG.algorithmId,
                    inputs
                })
            });
            const data = await res.json();

            if (!data.success) {
                execLog.innerHTML = '';
                if (data.errors) {
                    const errDiv = document.createElement('div');
                    errDiv.className = 'validation-errors';
                    errDiv.innerHTML = `<h4>Erros</h4><ul>${data.errors.map(e => `<li>${escapeHtml(e)}</li>`).join('')}</ul>`;
                    execLog.appendChild(errDiv);
                } else {
                    execLog.innerHTML = `<div class="log-entry log-error"><span class="log-msg">⚠ ${escapeHtml(data.error || 'Erro desconhecido')}</span></div>`;
                }
                showToast('Execução falhou', 'error');
                state.executionActive = false;
                return;
            }

            // Show step-by-step
            execLog.innerHTML = '';
            switchTab('execution');

            // Prepare input fields if input nodes exist
            const inputNodes = state.nodes.filter(n => n.type === 'input');
            if (inputNodes.length > 0) {
                const inputSection = $('inputsSection');
                const inputFields = $('inputFields');
                inputSection.style.display = '';
                inputFields.innerHTML = inputNodes.map(n =>
                    `<div class="form-group"><label>${escapeHtml(n.config.varName || 'x')}</label>
                     <input type="text" data-varname="${escapeHtml(n.config.varName || 'x')}" value="${escapeHtml(String(n.config.defaultValue || '0'))}"></div>`
                ).join('');
            }

            const log = data.log || [];
            for (let i = 0; i < log.length; i++) {
                await delay(state.stepDelay);
                const entry = log[i];

                // Highlight current block
                $all('.canvas-block').forEach(el => el.classList.remove('active-step'));
                if (entry.nodeId) {
                    const el = blocksLayer.querySelector(`[data-id="${entry.nodeId}"]`);
                    if (el) el.classList.add('active-step');
                }

                // Add log entry
                const div = document.createElement('div');
                div.className = `log-entry log-${entry.type}`;
                div.innerHTML = `<span class="log-step">S${entry.step}</span><span class="log-msg">${escapeHtml(entry.message)}</span>`;
                execLog.appendChild(div);
                execLog.scrollTop = execLog.scrollHeight;

                // Update variables display
                if (entry.variables && Object.keys(entry.variables).length > 0) {
                    execVars.style.display = '';
                    varTable.innerHTML = Object.entries(entry.variables).map(([k, v]) =>
                        `<div class="var-row"><span class="var-name">${escapeHtml(k)}</span><span class="var-value">${escapeHtml(String(v))}</span></div>`
                    ).join('');
                }
            }

            // Remove highlight
            $all('.canvas-block').forEach(el => el.classList.remove('active-step'));

            showToast(`Executado em ${data.steps} passos!`, 'success');
        } catch(e) {
            execLog.innerHTML = '<div class="log-entry log-error"><span class="log-msg">Erro de conexão com servidor</span></div>';
            showToast('Erro de conexão', 'error');
        }

        state.executionActive = false;
    }

    // =============================================
    // IMPORT
    // =============================================
    async function doImport() {
        const jsonText = $('importJson').value.trim();
        if (!jsonText) { showToast('Cole o JSON válido', 'error'); return; }

        let parsed;
        try { parsed = JSON.parse(jsonText); } catch(e) { showToast('JSON inválido', 'error'); return; }

        try {
            const res = await fetch(`${APP_CONFIG.url}/index.php?page=api&action=import`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ csrf_token: APP_CONFIG.csrfToken, json: parsed })
            });
            const data = await res.json();
            if (data.success) {
                importModal.style.display = 'none';
                showToast('Importado! Redirecionando...', 'success');
                setTimeout(() => {
                    window.location.href = `${APP_CONFIG.url}/index.php?page=editor&id=${data.id}`;
                }, 1000);
            } else {
                showToast(data.error || 'Erro ao importar', 'error');
            }
        } catch(e) {
            showToast('Erro de conexão ao importar', 'error');
        }
    }

    // =============================================
    // RESTORE VERSION
    // =============================================
    async function restoreVersion(versionId) {
        if (!confirm('Restaurar esta versão? As alterações não salvas serão perdidas.')) return;

        try {
            const res = await fetch(`${APP_CONFIG.url}/index.php?page=api&action=restore_version`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    csrf_token: APP_CONFIG.csrfToken,
                    algorithm_id: APP_CONFIG.algorithmId,
                    version_id: versionId
                })
            });
            const data = await res.json();
            if (data.success) {
                // Reload with restored data
                const snap = data.snapshot;
                state.nodes = [];
                state.connections = [];
                (snap.nodes || []).forEach(n => {
                    const config = typeof n.config_json === 'string' ? JSON.parse(n.config_json || '{}') : (n.config || {});
                    state.nodes.push({ id: n.id, type: n.type, label: n.label, x: parseFloat(n.pos_x), y: parseFloat(n.pos_y), config });
                });
                (snap.connections || []).forEach(c => {
                    state.connections.push({ id: c.id, from: c.from_node_id || c.from, to: c.to_node_id || c.to, label: c.condition_label || c.label || null });
                });
                renderAll();
                deselectAll();
                showToast('Versão restaurada!', 'success');
                markDirty();
            } else {
                showToast(data.error || 'Erro ao restaurar', 'error');
            }
        } catch(e) {
            showToast('Erro de conexão', 'error');
        }
    }

    // =============================================
    // HELPERS
    // =============================================
    function markDirty() {
        state.isDirty = true;
        saveStatus.textContent = 'Não salvo';
        saveStatus.className = 'save-status unsaved';
    }

    function markSaved() {
        state.isDirty = false;
        saveStatus.textContent = 'Salvo';
        saveStatus.className = 'save-status saved';
    }

    function updateSaveStatus(dirty) {
        if (dirty) markDirty();
        else {
            saveStatus.textContent = state.nodes.length > 0 ? 'Salvo' : 'Novo';
            saveStatus.className = 'save-status saved';
        }
    }

    let toastTimer;
    function showToast(msg, type = 'info') {
        clearTimeout(toastTimer);
        toast.textContent = msg;
        toast.className = `toast toast-${type} show`;
        toastTimer = setTimeout(() => { toast.classList.remove('show'); }, 3000);
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function delay(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }

    // =============================================
    // KICK OFF
    // =============================================
    document.addEventListener('DOMContentLoaded', init);

})();
