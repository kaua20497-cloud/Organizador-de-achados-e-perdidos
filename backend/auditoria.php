<?php
/**
 * Módulo de Auditoria e Históricos (backend/auditoria.php)
 * Atende ao requisito CORE:
 * "O sistema deve ter uma página de históricos e manter sempre os logs de qualquer alteração feita por qualquer usuário, para auditorias futuras."
 */

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/auth.php';

/**
 * Retorna os logs de auditoria com paginação e filtros
 */
function listar_logs_auditoria(array $filtros = []): array {
    $db = getDb();
    $sql = "SELECT l.* 
            FROM logs_auditoria l 
            WHERE 1=1";
    $params = [];

    if (!empty($filtros['termo'])) {
        $sql .= " AND (l.detalhes LIKE ? OR l.usuario_nome LIKE ? OR l.acao LIKE ?)";
        $termo = "%" . trim($filtros['termo']) . "%";
        $params[] = $termo;
        $params[] = $termo;
        $params[] = $termo;
    }

    if (!empty($filtros['acao'])) {
        $sql .= " AND l.acao = ?";
        $params[] = $filtros['acao'];
    }

    if (!empty($filtros['data_inicio'])) {
        $sql .= " AND l.criado_em >= ?";
        $params[] = $filtros['data_inicio'] . ' 00:00:00';
    }

    if (!empty($filtros['data_fim'])) {
        $sql .= " AND l.criado_em <= ?";
        $params[] = $filtros['data_fim'] . ' 23:59:59';
    }

    $sql .= " ORDER BY l.id DESC LIMIT 150";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Retorna lista de ações distintas para preencher o filtro
 */
function listar_acoes_distintas(): array {
    $db = getDb();
    $stmt = $db->query("SELECT DISTINCT acao FROM logs_auditoria ORDER BY acao ASC");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
