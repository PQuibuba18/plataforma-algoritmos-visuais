<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($alg['name']) ?> - Editor</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/editor.css">
</head>
<body class="editor-page">

<!-- Top Bar -->
<header class="editor-topbar">
    <div class="topbar-left">
        <a href="<?= APP_URL ?>/index.php?page=dashboard" class="back-btn" title="Voltar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        </a>
        <div class="algo-title-group">
            <input type="text" id="algoName" value="<?= e($alg['name']) ?>" class="algo-name-input">
            <input type="text" id="algoDesc" value="<?= e($alg['description'] ?? '') ?>" placeholder="Descrição..." class="algo-desc-input">
        </div>
    </div>
    <div class="topbar-center">
        <span class="save-status" id="saveStatus">Não salvo</span>
    </div>
    <div class="topbar-right">
        <button class="btn btn-sm btn-secondary" id="btnValidate" title="Validar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            Validar
        </button>
        <button class="btn btn-sm btn-success" id="btnRun">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polygon points="5 3 19 12 5 21 5 3"/></svg>
            Executar
        </button>
        <button class="btn btn-sm btn-primary" id="btnSave">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            Salvar
        </button>
        <div class="dropdown">
            <button class="btn btn-sm btn-secondary dropdown-toggle" id="btnExport">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Exportar
            </button>
            <div class="dropdown-menu" id="exportMenu">
                <a href="<?= APP_URL ?>/index.php?page=api&action=export&id=<?= $alg['id'] ?>&format=json" class="dropdown-item">📄 JSON</a>
                <a href="<?= APP_URL ?>/index.php?page=api&action=export&id=<?= $alg['id'] ?>&format=pseudo" class="dropdown-item">📝 Pseudocódigo</a>
                <a href="<?= APP_URL ?>/index.php?page=api&action=export&id=<?= $alg['id'] ?>&format=php" class="dropdown-item">🐘 PHP</a>
                <a href="<?= APP_URL ?>/index.php?page=api&action=export&id=<?= $alg['id'] ?>&format=js" class="dropdown-item">🟨 JavaScript</a>
            </div>
        </div>
    </div>
</header>

<div class="editor-layout">
    <!-- Left Panel: Block Palette -->
    <aside class="block-palette">
        <div class="palette-section">
            <div class="palette-title">Blocos</div>
            <div class="palette-blocks">
                <div class="palette-block block-start" draggable="true" data-type="start">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8" fill="currentColor"/></svg>
                    Início
                </div>
                <div class="palette-block block-end" draggable="true" data-type="end">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><circle cx="12" cy="12" r="10"/><rect x="8" y="8" width="8" height="8" fill="currentColor"/></svg>
                    Fim
                </div>
                <div class="palette-block block-variable" draggable="true" data-type="variable">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><rect x="3" y="5" width="18" height="14" rx="2"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                    Variável
                </div>
                <div class="palette-block block-operation" draggable="true" data-type="operation">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><circle cx="12" cy="12" r="3"/><path d="M3 12h4M17 12h4M12 3v4M12 17v4"/></svg>
                    Operação
                </div>
                <div class="palette-block block-condition" draggable="true" data-type="condition">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M12 2L22 12L12 22L2 12Z"/></svg>
                    Condição
                </div>
                <div class="palette-block block-loop" draggable="true" data-type="loop">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                    Loop
                </div>
                <div class="palette-block block-output" draggable="true" data-type="output">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    Saída
                </div>
                <div class="palette-block block-input" draggable="true" data-type="input">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Entrada
                </div>
            </div>
        </div>

        <div class="palette-section">
            <div class="palette-title">Ações</div>
            <button class="palette-action" id="btnClearCanvas">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                Limpar Canvas
            </button>
            <button class="palette-action" id="btnImport">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                Importar JSON
            </button>
        </div>

        <div class="palette-section">
            <div class="palette-title">Versões</div>
            <div class="versions-list" id="versionsList">
                <?php if (empty($versions)): ?>
                    <p class="versions-empty">Nenhuma versão salva</p>
                <?php else: ?>
                    <?php foreach ($versions as $v): ?>
                        <div class="version-item" data-id="<?= $v['id'] ?>">
                            <span>v<?= $v['version_number'] ?></span>
                            <small><?= date('d/m H:i', strtotime($v['created_at'])) ?></small>
                            <button class="btn-restore" data-id="<?= $v['id'] ?>">↩</button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </aside>

    <!-- Canvas Area -->
    <div class="canvas-area" id="canvasArea">
        <div class="canvas-toolbar">
            <button class="canvas-tool" id="btnZoomIn" title="Zoom +">＋</button>
            <button class="canvas-tool" id="btnZoomOut" title="Zoom -">－</button>
            <button class="canvas-tool" id="btnZoomReset" title="Reset Zoom">⊡</button>
            <span class="zoom-label" id="zoomLabel">100%</span>
        </div>

        <div class="canvas-viewport" id="canvasViewport">
            <svg class="connections-svg" id="connectionsSvg">
                <defs>
                    <marker id="arrowhead" markerWidth="10" markerHeight="7" refX="9" refY="3.5" orient="auto">
                        <polygon points="0 0, 10 3.5, 0 7" fill="#6366f1"/>
                    </marker>
                    <marker id="arrowhead-active" markerWidth="10" markerHeight="7" refX="9" refY="3.5" orient="auto">
                        <polygon points="0 0, 10 3.5, 0 7" fill="#f59e0b"/>
                    </marker>
                </defs>
            </svg>
            <div class="canvas-blocks" id="canvasBlocks"></div>
        </div>

        <!-- Temp connection line while connecting -->
        <svg class="temp-connection-svg" id="tempConnSvg" style="display:none">
            <line id="tempConnLine" stroke="#6366f1" stroke-width="2" stroke-dasharray="6,3"/>
        </svg>

        <div class="canvas-hint" id="canvasHint">
            Arraste blocos da barra lateral para o canvas.<br>
            <small>Clique nos pontos de conexão para ligar blocos.</small>
        </div>
    </div>

    <!-- Right Panel: Properties & Execution -->
    <aside class="properties-panel" id="propertiesPanel">
        <!-- Properties Tab -->
        <div class="panel-tabs">
            <button class="panel-tab active" data-tab="properties">Propriedades</button>
            <button class="panel-tab" data-tab="execution">Execução</button>
        </div>

        <div class="tab-content active" id="tab-properties">
            <div class="no-selection" id="noSelection">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40" height="40" opacity="0.3">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <p>Selecione um bloco para editar suas propriedades</p>
            </div>
            <div class="block-properties" id="blockProperties" style="display:none">
                <h4 id="propBlockType">Propriedades</h4>
                <div id="propFields"></div>
                <button class="btn btn-danger btn-sm btn-full mt" id="btnDeleteBlock">🗑️ Excluir Bloco</button>
            </div>
        </div>

        <div class="tab-content" id="tab-execution">
            <div class="exec-controls">
                <div class="form-group" id="inputsSection" style="display:none">
                    <label>Valores de Entrada</label>
                    <div id="inputFields"></div>
                </div>
                <button class="btn btn-success btn-full" id="btnRunFromPanel">▶ Executar Algoritmo</button>
                <div class="exec-speed">
                    <label>Velocidade Passo a Passo</label>
                    <input type="range" id="execSpeed" min="100" max="2000" value="500" step="100">
                    <span id="speedLabel">500ms</span>
                </div>
            </div>
            <div class="exec-log" id="execLog">
                <p class="log-empty">Execute o algoritmo para ver o log aqui.</p>
            </div>
            <div class="exec-vars" id="execVars" style="display:none">
                <h5>Variáveis</h5>
                <div id="varTable"></div>
            </div>
        </div>
    </aside>
</div>

<!-- Import Modal -->
<div class="modal-overlay" id="importModal" style="display:none">
    <div class="modal">
        <div class="modal-header">
            <h3>Importar Algoritmo (JSON)</h3>
            <button class="modal-close" id="closeImport">✕</button>
        </div>
        <div class="modal-body">
            <textarea id="importJson" rows="12" placeholder='{"name": "...", "nodes": [...], "connections": [...]}'></textarea>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" id="closeImportBtn">Cancelar</button>
            <button class="btn btn-primary" id="doImport">Importar</button>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div class="toast" id="toast"></div>

<!-- Pass PHP data to JS -->
<script>
const APP_CONFIG = {
    url: '<?= APP_URL ?>',
    algorithmId: <?= $alg['id'] ?>,
    csrfToken: '<?= generateCSRF() ?>',
    initialNodes: <?= json_encode($nodes) ?>,
    initialConnections: <?= json_encode($connections) ?>
};
</script>
<script src="<?= APP_URL ?>/assets/js/editor.js"></script>
</body>
</html>
