<?php
/**
 * Algorithm Model
 */
class AlgorithmModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    public function getAll(int $userId, int $page = 1, int $limit = 10, string $search = ''): array {
        $offset = ($page - 1) * $limit;
        $searchParam = "%$search%";
        $stmt = $this->db->prepare(
            "SELECT * FROM algorithms WHERE user_id = ? AND name LIKE ? ORDER BY updated_at DESC LIMIT ? OFFSET ?"
        );
        $stmt->execute([$userId, $searchParam, $limit, $offset]);
        return $stmt->fetchAll();
    }

    public function countAll(int $userId, string $search = ''): int {
        $searchParam = "%$search%";
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM algorithms WHERE user_id = ? AND name LIKE ?"
        );
        $stmt->execute([$userId, $searchParam]);
        return (int)$stmt->fetchColumn();
    }

    public function findById(int $id, int $userId): ?array {
        $stmt = $this->db->prepare(
            "SELECT * FROM algorithms WHERE id = ? AND user_id = ? LIMIT 1"
        );
        $stmt->execute([$id, $userId]);
        $alg = $stmt->fetch();
        return $alg ?: null;
    }

    public function create(int $userId, string $name, string $description = ''): int {
        $stmt = $this->db->prepare(
            "INSERT INTO algorithms (user_id, name, description) VALUES (?, ?, ?)"
        );
        $stmt->execute([$userId, $name, $description]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, int $userId, string $name, string $description): bool {
        $stmt = $this->db->prepare(
            "UPDATE algorithms SET name=?, description=?, updated_at=NOW() WHERE id=? AND user_id=?"
        );
        return $stmt->execute([$name, $description, $id, $userId]);
    }

    public function delete(int $id, int $userId): bool {
        $stmt = $this->db->prepare("DELETE FROM algorithms WHERE id=? AND user_id=?");
        return $stmt->execute([$id, $userId]);
    }

    public function saveNodes(int $algorithmId, array $nodes): void {
        $this->db->prepare("DELETE FROM algorithm_nodes WHERE algorithm_id = ?")->execute([$algorithmId]);
        if (empty($nodes)) return;
        $stmt = $this->db->prepare(
            "INSERT INTO algorithm_nodes (id, algorithm_id, type, label, pos_x, pos_y, config_json) VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($nodes as $node) {
            $stmt->execute([
                $node['id'],
                $algorithmId,
                $node['type'],
                $node['label'] ?? '',
                (int)($node['pos_x'] ?? 0),
                (int)($node['pos_y'] ?? 0),
                json_encode($node['config'] ?? [])
            ]);
        }
    }

    public function saveConnections(int $algorithmId, array $connections): void {
        $this->db->prepare("DELETE FROM algorithm_connections WHERE algorithm_id = ?")->execute([$algorithmId]);
        if (empty($connections)) return;
        $stmt = $this->db->prepare(
            "INSERT INTO algorithm_connections (algorithm_id, from_node_id, to_node_id, condition_label) VALUES (?, ?, ?, ?)"
        );
        foreach ($connections as $conn) {
            $stmt->execute([
                $algorithmId,
                $conn['from'],
                $conn['to'],
                $conn['label'] ?? ''
            ]);
        }
    }

    public function getNodes(int $algorithmId): array {
        $stmt = $this->db->prepare("SELECT * FROM algorithm_nodes WHERE algorithm_id = ?");
        $stmt->execute([$algorithmId]);
        return $stmt->fetchAll();
    }

    public function getConnections(int $algorithmId): array {
        $stmt = $this->db->prepare("SELECT * FROM algorithm_connections WHERE algorithm_id = ?");
        $stmt->execute([$algorithmId]);
        return $stmt->fetchAll();
    }

    public function saveVersion(int $algorithmId, array $snapshot): void {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(MAX(version_number), 0) + 1 FROM algorithm_versions WHERE algorithm_id = ?"
        );
        $stmt->execute([$algorithmId]);
        $nextVersion = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare(
            "INSERT INTO algorithm_versions (algorithm_id, version_number, snapshot_json) VALUES (?, ?, ?)"
        );
        $stmt->execute([$algorithmId, $nextVersion, json_encode($snapshot)]);
    }

    public function getVersions(int $algorithmId, int $userId): array {
        $stmt = $this->db->prepare(
            "SELECT av.* FROM algorithm_versions av 
             JOIN algorithms a ON a.id = av.algorithm_id 
             WHERE av.algorithm_id = ? AND a.user_id = ? 
             ORDER BY av.version_number DESC"
        );
        $stmt->execute([$algorithmId, $userId]);
        return $stmt->fetchAll();
    }

    public function getVersion(int $versionId, int $userId): ?array {
        $stmt = $this->db->prepare(
            "SELECT av.* FROM algorithm_versions av 
             JOIN algorithms a ON a.id = av.algorithm_id 
             WHERE av.id = ? AND a.user_id = ? LIMIT 1"
        );
        $stmt->execute([$versionId, $userId]);
        $v = $stmt->fetch();
        return $v ?: null;
    }
}
