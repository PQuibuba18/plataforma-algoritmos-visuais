<?php
// services/Interpreter.php - Motor de execução de algoritmos

class Interpreter {
    private array $nodes = [];
    private array $connections = [];
    private array $variables = [];
    private array $log = [];
    private int $steps = 0;
    private const MAX_STEPS = 1000;

    public function __construct(array $nodes, array $connections) {
        foreach ($nodes as $node) {
            $config = is_string($node['config_json']) ? json_decode($node['config_json'], true) : ($node['config'] ?? []);
            $this->nodes[$node['id']] = array_merge($node, ['config' => $config ?? []]);
        }
        foreach ($connections as $conn) {
            $from = $conn['from_node_id'] ?? $conn['from'];
            $to   = $conn['to_node_id']   ?? $conn['to'];
            $label = $conn['condition_label'] ?? $conn['label'] ?? null;
            $this->connections[] = ['from' => $from, 'to' => $to, 'label' => $label];
        }
    }

    public function validate(): array {
        $errors = [];
        $hasStart = false;
        $hasEnd   = false;
        foreach ($this->nodes as $node) {
            if ($node['type'] === 'start') $hasStart = true;
            if ($node['type'] === 'end')   $hasEnd   = true;
        }
        if (!$hasStart) $errors[] = 'Nenhum bloco de Início encontrado.';
        if (!$hasEnd)   $errors[] = 'Nenhum bloco de Fim encontrado.';

        // Verificar nós desconectados (exceto start/end que podem ter só 1 conexão)
        foreach ($this->nodes as $id => $node) {
            $outgoing = $this->getNextNodes($id);
            $incoming = $this->getIncomingNodes($id);
            if ($node['type'] !== 'start' && empty($incoming)) {
                $errors[] = "Bloco '{$node['label']}' não tem conexões de entrada.";
            }
            if ($node['type'] !== 'end' && empty($outgoing)) {
                $errors[] = "Bloco '{$node['label']}' não tem conexões de saída.";
            }
            // Condição precisa de dois caminhos
            if ($node['type'] === 'condition') {
                $trueConns  = array_filter($outgoing, fn($c) => strtolower($c['label'] ?? '') === 'true');
                $falseConns = array_filter($outgoing, fn($c) => strtolower($c['label'] ?? '') === 'false');
                if (empty($trueConns))  $errors[] = "Condição '{$node['label']}' sem caminho TRUE.";
                if (empty($falseConns)) $errors[] = "Condição '{$node['label']}' sem caminho FALSE.";
            }
        }
        return $errors;
    }

    public function execute(array $inputValues = []): array {
        $this->variables = [];
        $this->log = [];
        $this->steps = 0;

        // Pre-populate inputs
        foreach ($inputValues as $k => $v) {
            $this->variables[$k] = $v;
        }

        $startNode = $this->findStart();
        if (!$startNode) {
            return ['success' => false, 'error' => 'Bloco de início não encontrado.', 'log' => [], 'variables' => []];
        }

        $currentId = $startNode['id'];
        $this->addLog('start', $startNode['id'], 'Iniciando execução');

        while ($currentId !== null && $this->steps < self::MAX_STEPS) {
            $this->steps++;
            $node = $this->nodes[$currentId] ?? null;
            if (!$node) break;

            $result = $this->executeNode($node);

            if ($result['type'] === 'end') {
                $this->addLog('end', $currentId, 'Execução finalizada');
                break;
            }
            if ($result['type'] === 'error') {
                return ['success' => false, 'error' => $result['message'], 'log' => $this->log, 'variables' => $this->variables];
            }

            // Determinar próximo nó
            if ($result['type'] === 'condition') {
                $label = $result['value'] ? 'true' : 'false';
                $nextConn = $this->getNextByLabel($currentId, $label);
                $currentId = $nextConn ? $nextConn['to'] : null;
            } else {
                $nexts = $this->getNextNodes($currentId);
                $currentId = !empty($nexts) ? $nexts[0]['to'] : null;
            }
        }

        if ($this->steps >= self::MAX_STEPS) {
            return ['success' => false, 'error' => 'Limite de iterações atingido (possível loop infinito).', 'log' => $this->log, 'variables' => $this->variables];
        }

        return ['success' => true, 'log' => $this->log, 'variables' => $this->variables, 'steps' => $this->steps];
    }

    private function executeNode(array $node): array {
        $config = $node['config'] ?? [];
        $type   = $node['type'];

        switch ($type) {
            case 'start':
                $this->addLog('info', $node['id'], 'Início');
                return ['type' => 'next'];

            case 'end':
                return ['type' => 'end'];

            case 'variable':
                $varName  = $config['varName']  ?? 'x';
                $varValue = $config['varValue'] ?? '0';
                $evaluated = $this->evalExpression((string)$varValue);
                $this->variables[$varName] = $evaluated;
                $this->addLog('variable', $node['id'], "Variável: {$varName} = {$evaluated}");
                return ['type' => 'next'];

            case 'operation':
                $varName = $config['varName'] ?? 'x';
                $expr    = $config['expression'] ?? '0';
                $result  = $this->evalExpression($expr);
                $this->variables[$varName] = $result;
                $this->addLog('operation', $node['id'], "Operação: {$varName} = {$expr} → {$result}");
                return ['type' => 'next'];

            case 'condition':
                $expr   = $config['condition'] ?? 'false';
                $result = $this->evalCondition($expr);
                $label  = $result ? 'TRUE' : 'FALSE';
                $this->addLog('condition', $node['id'], "Condição: {$expr} → {$label}");
                return ['type' => 'condition', 'value' => $result];

            case 'loop':
                // Loop é tratado como condição de entrada
                $expr   = $config['condition'] ?? 'false';
                $result = $this->evalCondition($expr);
                $label  = $result ? 'TRUE' : 'FALSE';
                $this->addLog('loop', $node['id'], "Loop: {$expr} → " . ($result ? 'continua' : 'sai'));
                return ['type' => 'condition', 'value' => $result];

            case 'output':
                $expr  = $config['expression'] ?? '';
                $value = $this->evalExpression($expr);
                $this->addLog('output', $node['id'], "Saída: {$value}");
                return ['type' => 'next'];

            case 'input':
                $varName = $config['varName'] ?? 'input';
                $value   = $this->variables[$varName] ?? ($config['defaultValue'] ?? '0');
                $this->variables[$varName] = $value;
                $this->addLog('input', $node['id'], "Entrada: {$varName} = {$value}");
                return ['type' => 'next'];

            default:
                return ['type' => 'error', 'message' => "Tipo de nó desconhecido: {$type}"];
        }
    }

    private function evalExpression(string $expr): mixed {
        // Substituir variáveis na expressão
        $expr = $this->substituteVars($expr);

        // Avaliar expressão matemática simples de forma segura
        if (preg_match('/^[\d\s\+\-\*\/\.\(\)]+$/', $expr)) {
            try {
                $result = null;
                eval('$result = ' . $expr . ';');
                return $result;
            } catch (\Throwable $e) {
                return 0;
            }
        }

        // Retornar como string se não for expressão numérica
        return $expr;
    }

    private function evalCondition(string $expr): bool {
        $expr = $this->substituteVars($expr);

        if (preg_match('/^([\d\s\+\-\*\/\.\(\)]+)\s*(>|<|>=|<=|==|!=)\s*([\d\s\+\-\*\/\.\(\)]+)$/', $expr, $m)) {
            $left  = $this->evalExpression($m[1]);
            $op    = $m[2];
            $right = $this->evalExpression($m[3]);
            return match($op) {
                '>'  => $left > $right,
                '<'  => $left < $right,
                '>=' => $left >= $right,
                '<=' => $left <= $right,
                '==' => $left == $right,
                '!=' => $left != $right,
                default => false
            };
        }

        // Expressão booleana direta
        try {
            $result = false;
            eval('$result = (bool)(' . $expr . ');');
            return $result;
        } catch (\Throwable) {
            return false;
        }
    }

    private function substituteVars(string $expr): string {
        // Substituir variáveis pelo seus valores
        foreach ($this->variables as $name => $value) {
            if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
                $expr = preg_replace('/\b' . preg_quote($name, '/') . '\b/', (string)$value, $expr);
            }
        }
        return $expr;
    }

    private function findStart(): ?array {
        foreach ($this->nodes as $node) {
            if ($node['type'] === 'start') return $node;
        }
        return null;
    }

    private function getNextNodes(mixed $nodeId): array {
        return array_values(array_filter($this->connections, fn($c) => (string)$c['from'] === (string)$nodeId));
    }

    private function getIncomingNodes(mixed $nodeId): array {
        return array_values(array_filter($this->connections, fn($c) => (string)$c['to'] === (string)$nodeId));
    }

    private function getNextByLabel(mixed $nodeId, string $label): ?array {
        foreach ($this->connections as $conn) {
            if ((string)$conn['from'] === (string)$nodeId && strtolower($conn['label'] ?? '') === strtolower($label)) {
                return $conn;
            }
        }
        return null;
    }

    private function addLog(string $type, mixed $nodeId, string $message): void {
        $this->log[] = [
            'step'      => $this->steps,
            'type'      => $type,
            'nodeId'    => $nodeId,
            'message'   => $message,
            'variables' => $this->variables,
        ];
    }

    // ---- EXPORTAÇÃO ----

    public function toPseudoCode(): string {
        $lines = [];
        $startNode = $this->findStart();
        if (!$startNode) return '// Sem bloco de início';
        $this->buildPseudoCode($startNode['id'], $lines, 0, []);
        return implode("\n", $lines);
    }

    private function buildPseudoCode(mixed $nodeId, array &$lines, int $indent, array $visited): void {
        if (in_array($nodeId, $visited, true) || count($visited) > 100) {
            $lines[] = str_repeat('  ', $indent) . '// ...';
            return;
        }
        $visited[] = $nodeId;
        $node = $this->nodes[$nodeId] ?? null;
        if (!$node) return;
        $config = $node['config'] ?? [];
        $pad = str_repeat('  ', $indent);

        switch ($node['type']) {
            case 'start':
                $lines[] = $pad . 'INÍCIO';
                break;
            case 'end':
                $lines[] = $pad . 'FIM';
                return;
            case 'variable':
                $lines[] = $pad . ($config['varName'] ?? 'x') . ' = ' . ($config['varValue'] ?? '0');
                break;
            case 'operation':
                $lines[] = $pad . ($config['varName'] ?? 'x') . ' = ' . ($config['expression'] ?? '0');
                break;
            case 'condition':
                $lines[] = $pad . 'SE (' . ($config['condition'] ?? '') . ') ENTÃO';
                $trueConn  = $this->getNextByLabel($nodeId, 'true');
                $falseConn = $this->getNextByLabel($nodeId, 'false');
                if ($trueConn)  $this->buildPseudoCode($trueConn['to'],  $lines, $indent + 1, $visited);
                if ($falseConn) {
                    $lines[] = $pad . 'SENÃO';
                    $this->buildPseudoCode($falseConn['to'], $lines, $indent + 1, $visited);
                }
                $lines[] = $pad . 'FIM SE';
                return;
            case 'loop':
                $lines[] = $pad . 'ENQUANTO (' . ($config['condition'] ?? '') . ') FAÇA';
                $trueConn = $this->getNextByLabel($nodeId, 'true');
                if ($trueConn) $this->buildPseudoCode($trueConn['to'], $lines, $indent + 1, $visited);
                $lines[] = $pad . 'FIM ENQUANTO';
                return;
            case 'output':
                $lines[] = $pad . 'IMPRIMIR ' . ($config['expression'] ?? '');
                break;
            case 'input':
                $lines[] = $pad . 'LER ' . ($config['varName'] ?? 'x');
                break;
        }

        $nexts = $this->getNextNodes($nodeId);
        if (!empty($nexts)) {
            $this->buildPseudoCode($nexts[0]['to'], $lines, $indent, $visited);
        }
    }

    public function toPHP(): string {
        $lines = ['<?php'];
        $startNode = $this->findStart();
        if (!$startNode) return '<?php // Sem bloco de início';
        $this->buildPHP($startNode['id'], $lines, 0, []);
        return implode("\n", $lines);
    }

    private function buildPHP(mixed $nodeId, array &$lines, int $indent, array $visited): void {
        if (in_array($nodeId, $visited, true) || count($visited) > 100) return;
        $visited[] = $nodeId;
        $node = $this->nodes[$nodeId] ?? null;
        if (!$node) return;
        $config = $node['config'] ?? [];
        $pad = str_repeat('    ', $indent);

        switch ($node['type']) {
            case 'start': break;
            case 'end':   return;
            case 'variable':
                $lines[] = $pad . '$' . ($config['varName'] ?? 'x') . ' = ' . ($config['varValue'] ?? '0') . ';';
                break;
            case 'operation':
                $lines[] = $pad . '$' . ($config['varName'] ?? 'x') . ' = ' . $this->phpExpr($config['expression'] ?? '0') . ';';
                break;
            case 'condition':
                $lines[] = $pad . 'if (' . $this->phpExpr($config['condition'] ?? 'false') . ') {';
                $trueConn  = $this->getNextByLabel($nodeId, 'true');
                $falseConn = $this->getNextByLabel($nodeId, 'false');
                if ($trueConn) $this->buildPHP($trueConn['to'], $lines, $indent + 1, $visited);
                if ($falseConn) {
                    $lines[] = $pad . '} else {';
                    $this->buildPHP($falseConn['to'], $lines, $indent + 1, $visited);
                }
                $lines[] = $pad . '}';
                return;
            case 'loop':
                $lines[] = $pad . 'while (' . $this->phpExpr($config['condition'] ?? 'false') . ') {';
                $trueConn = $this->getNextByLabel($nodeId, 'true');
                if ($trueConn) $this->buildPHP($trueConn['to'], $lines, $indent + 1, $visited);
                $lines[] = $pad . '}';
                return;
            case 'output':
                $lines[] = $pad . 'echo ' . $this->phpExpr($config['expression'] ?? '""') . ';';
                break;
            case 'input':
                $lines[] = $pad . '$' . ($config['varName'] ?? 'x') . ' = readline();';
                break;
        }

        $nexts = $this->getNextNodes($nodeId);
        if (!empty($nexts)) $this->buildPHP($nexts[0]['to'], $lines, $indent, $visited);
    }

    private function phpExpr(string $expr): string {
        // Adicionar $ em variáveis
        return preg_replace('/\b([a-zA-Z_][a-zA-Z0-9_]*)\b/', '\$$1', $expr);
    }

    public function toJS(): string {
        $lines = ['// Gerado automaticamente pela Plataforma de Algoritmos Visuais', ''];
        $startNode = $this->findStart();
        if (!$startNode) return '// Sem bloco de início';
        $lines[] = '(function() {';
        $this->buildJS($startNode['id'], $lines, 1, []);
        $lines[] = '})();';
        return implode("\n", $lines);
    }

    private function buildJS(mixed $nodeId, array &$lines, int $indent, array $visited): void {
        if (in_array($nodeId, $visited, true) || count($visited) > 100) return;
        $visited[] = $nodeId;
        $node = $this->nodes[$nodeId] ?? null;
        if (!$node) return;
        $config = $node['config'] ?? [];
        $pad = str_repeat('  ', $indent);

        switch ($node['type']) {
            case 'start': break;
            case 'end':   return;
            case 'variable':
                $lines[] = $pad . 'let ' . ($config['varName'] ?? 'x') . ' = ' . ($config['varValue'] ?? '0') . ';';
                break;
            case 'operation':
                $lines[] = $pad . ($config['varName'] ?? 'x') . ' = ' . ($config['expression'] ?? '0') . ';';
                break;
            case 'condition':
                $lines[] = $pad . 'if (' . ($config['condition'] ?? 'false') . ') {';
                $trueConn  = $this->getNextByLabel($nodeId, 'true');
                $falseConn = $this->getNextByLabel($nodeId, 'false');
                if ($trueConn) $this->buildJS($trueConn['to'], $lines, $indent + 1, $visited);
                if ($falseConn) {
                    $lines[] = $pad . '} else {';
                    $this->buildJS($falseConn['to'], $lines, $indent + 1, $visited);
                }
                $lines[] = $pad . '}';
                return;
            case 'loop':
                $lines[] = $pad . 'while (' . ($config['condition'] ?? 'false') . ') {';
                $trueConn = $this->getNextByLabel($nodeId, 'true');
                if ($trueConn) $this->buildJS($trueConn['to'], $lines, $indent + 1, $visited);
                $lines[] = $pad . '}';
                return;
            case 'output':
                $lines[] = $pad . 'console.log(' . ($config['expression'] ?? '""') . ');';
                break;
            case 'input':
                $lines[] = $pad . 'const ' . ($config['varName'] ?? 'x') . ' = prompt("Valor para ' . ($config['varName'] ?? 'x') . ':");';
                break;
        }

        $nexts = $this->getNextNodes($nodeId);
        if (!empty($nexts)) $this->buildJS($nexts[0]['to'], $lines, $indent, $visited);
    }
}
