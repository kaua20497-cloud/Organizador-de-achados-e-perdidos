<?php
/**
 * Módulo de Gerenciamento de Itens (backend/itens.php)
 * CRUD de itens achados/perdidos com PDO e registro obrigatório de auditoria.
 */

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/auth.php';

/**
 * Lista itens com filtros opcionais (Apenas Funcionários)
 */
function listar_itens(array $filtros = []): array {
    if (!esta_logado()) {
        return [];
    }

    $db = getDb();
    $sql = "SELECT i.*, u.nome as cadastrado_por_nome 
            FROM itens i 
            LEFT JOIN usuarios u ON i.cadastrado_por = u.id 
            WHERE 1=1";
    $params = [];

    if (!empty($filtros['termo'])) {
        $sql .= " AND (i.titulo LIKE ? OR i.descricao LIKE ? OR i.local_encontrado LIKE ?)";
        $termo = "%" . trim($filtros['termo']) . "%";
        $params[] = $termo;
        $params[] = $termo;
        $params[] = $termo;
    }

    if (!empty($filtros['categoria'])) {
        $sql .= " AND i.categoria = ?";
        $params[] = $filtros['categoria'];
    }

    if (!empty($filtros['status'])) {
        $sql .= " AND i.status = ?";
        $params[] = $filtros['status'];
    }

    if (!empty($filtros['data_inicio'])) {
        $sql .= " AND i.data_encontrado >= ?";
        $params[] = $filtros['data_inicio'];
    }

    if (!empty($filtros['data_fim'])) {
        $sql .= " AND i.data_encontrado <= ?";
        $params[] = $filtros['data_fim'];
    }

    $sql .= " ORDER BY i.id DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Busca item único por ID (Apenas Funcionários)
 */
function buscar_item_por_id(int $id): ?array {
    if (!esta_logado()) {
        return null;
    }

    $db = getDb();
    $stmt = $db->prepare("SELECT i.*, u.nome as cadastrado_por_nome 
                          FROM itens i 
                          LEFT JOIN usuarios u ON i.cadastrado_por = u.id 
                          WHERE i.id = ? LIMIT 1");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    return $item ?: null;
}

/**
 * Trata o upload seguro de imagem do item
 */
function tratar_upload_foto(?array $arquivo): ?string {
    if (!$arquivo || empty($arquivo['name']) || $arquivo['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $extensoesPermitidas)) {
        return null;
    }

    // Limite de 5MB
    if ($arquivo['size'] > 5 * 1024 * 1024) {
        return null;
    }

    $pastaUpload = __DIR__ . '/../uploads/';
    if (!is_dir($pastaUpload)) {
        mkdir($pastaUpload, 0755, true);
    }

    $nomeArquivo = 'item_' . uniqid() . '_' . time() . '.' . $ext;
    $destino = $pastaUpload . $nomeArquivo;

    if (move_uploaded_file($arquivo['tmp_name'], $destino)) {
        return 'uploads/' . $nomeArquivo;
    }

    return null;
}

/**
 * Cadastra um novo item
 */
function criar_item(array $dados, ?array $arquivoFoto = null): array {
    if (!tem_permissao('gerenciar_itens')) {
        return ['sucesso' => false, 'mensagem' => 'Você não tem permissão para cadastrar itens.'];
    }

    $titulo = trim($dados['titulo'] ?? '');
    $descricao = trim($dados['descricao'] ?? '');
    $categoria = trim($dados['categoria'] ?? 'Outros');
    $local = trim($dados['local_encontrado'] ?? '');
    $dataEncontrado = trim($dados['data_encontrado'] ?? date('Y-m-d'));
    $status = trim($dados['status'] ?? 'aguardando_reivindicacao');

    if (empty($titulo) || empty($descricao) || empty($local)) {
        return ['sucesso' => false, 'mensagem' => 'Por favor preencha título, descrição e local encontrado.'];
    }

    $fotoPath = tratar_upload_foto($arquivoFoto);
    $usuario = usuario_logado();

    try {
        $db = getDb();
        $stmt = $db->prepare("
            INSERT INTO itens (titulo, descricao, categoria, local_encontrado, data_encontrado, status, foto, cadastrado_por)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $titulo,
            $descricao,
            $categoria,
            $local,
            $dataEncontrado,
            $status,
            $fotoPath,
            $usuario['id']
        ]);

        $itemId = (int)$db->lastInsertId();

        // Registro de Auditoria
        registrar_log(
            'CADASTRO_ITEM',
            "Item #{$itemId} ('{$titulo}') cadastrado na categoria '{$categoria}' no local '{$local}'.",
            $usuario['id'],
            $usuario['nome']
        );

        return ['sucesso' => true, 'mensagem' => "Item '{$titulo}' cadastrado com sucesso!", 'id' => $itemId];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao salvar item: ' . $e->getMessage()];
    }
}

/**
 * Atualiza um item existente
 */
function atualizar_item(int $id, array $dados, ?array $arquivoFoto = null): array {
    if (!tem_permissao('gerenciar_itens')) {
        return ['sucesso' => false, 'mensagem' => 'Você não tem permissão para editar itens.'];
    }

    $itemAtual = buscar_item_por_id($id);
    if (!$itemAtual) {
        return ['sucesso' => false, 'mensagem' => 'Item não encontrado.'];
    }

    $titulo = trim($dados['titulo'] ?? $itemAtual['titulo']);
    $descricao = trim($dados['descricao'] ?? $itemAtual['descricao']);
    $categoria = trim($dados['categoria'] ?? $itemAtual['categoria']);
    $local = trim($dados['local_encontrado'] ?? $itemAtual['local_encontrado']);
    $dataEncontrado = trim($dados['data_encontrado'] ?? $itemAtual['data_encontrado']);
    $status = trim($dados['status'] ?? $itemAtual['status']);
    $entreguePara = trim($dados['entregue_para'] ?? $itemAtual['entregue_para']);
    $documentoRetirada = trim($dados['documento_retirada'] ?? $itemAtual['documento_retirada']);

    $fotoPath = $itemAtual['foto'];
    $novaFoto = tratar_upload_foto($arquivoFoto);
    if ($novaFoto !== null) {
        $fotoPath = $novaFoto;
    }

    $usuario = usuario_logado();

    try {
        $db = getDb();
        $stmt = $db->prepare("
            UPDATE itens 
            SET titulo = ?, descricao = ?, categoria = ?, local_encontrado = ?, 
                data_encontrado = ?, status = ?, foto = ?, entregue_para = ?, documento_retirada = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $titulo,
            $descricao,
            $categoria,
            $local,
            $dataEncontrado,
            $status,
            $fotoPath,
            $entreguePara ?: null,
            $documentoRetirada ?: null,
            $id
        ]);

        // Registrar Log com detalhes do antes e depois
        $mudancas = [];
        if ($itemAtual['status'] !== $status) $mudancas[] = "Status: {$itemAtual['status']} -> {$status}";
        if ($itemAtual['titulo'] !== $titulo) $mudancas[] = "Título alterado";
        if (!empty($entreguePara) && $itemAtual['entregue_para'] !== $entreguePara) $mudancas[] = "Devolvido para: {$entreguePara}";
        $detalheLog = empty($mudancas) ? "Item editado sem alteração de status." : implode(' | ', $mudancas);

        registrar_log(
            'EDICAO_ITEM',
            "Item #{$id} ('{$titulo}') atualizado. Detalhes: {$detalheLog}",
            $usuario['id'],
            $usuario['nome']
        );

        return ['sucesso' => true, 'mensagem' => 'Item atualizado com sucesso!'];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao atualizar item: ' . $e->getMessage()];
    }
}

/**
 * Devolve o item para o dono legítimo (marcar como devolvido)
 */
function registrar_devolucao(int $id, string $entreguePara, string $documentoRetirada): array {
    if (!tem_permissao('registrar_devolucao')) {
        return ['sucesso' => false, 'mensagem' => 'Você não tem permissão para registrar devoluções.'];
    }

    $entreguePara = trim($entreguePara);
    $documentoRetirada = trim($documentoRetirada);

    if (empty($entreguePara) || empty($documentoRetirada)) {
        return ['sucesso' => false, 'mensagem' => 'Informe o nome e o documento da pessoa que retirou o item.'];
    }

    $item = buscar_item_por_id($id);
    if (!$item) {
        return ['sucesso' => false, 'mensagem' => 'Item não encontrado.'];
    }

    $usuario = usuario_logado();

    try {
        $db = getDb();
        $stmt = $db->prepare("
            UPDATE itens 
            SET status = 'devolvido', entregue_para = ?, documento_retirada = ? 
            WHERE id = ?
        ");
        $stmt->execute([$entreguePara, $documentoRetirada, $id]);

        registrar_log(
            'DEVOLUCAO_ITEM',
            "Item #{$id} ('{$item['titulo']}') foi marcado como DEVOLVIDO para {$entreguePara} (Doc: {$documentoRetirada}).",
            $usuario['id'],
            $usuario['nome']
        );

        return ['sucesso' => true, 'mensagem' => "Devolução do item #{$id} registrada com sucesso!"];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao registrar devolução: ' . $e->getMessage()];
    }
}

/**
 * Exclui um item
 */
function excluir_item(int $id): array {
    if (!tem_permissao('excluir_itens')) {
        return ['sucesso' => false, 'mensagem' => 'Você não tem permissão para excluir itens.'];
    }

    $item = buscar_item_por_id($id);
    if (!$item) {
        return ['sucesso' => false, 'mensagem' => 'Item não encontrado.'];
    }

    $usuario = usuario_logado();

    try {
        $db = getDb();
        $stmt = $db->prepare("DELETE FROM itens WHERE id = ?");
        $stmt->execute([$id]);

        registrar_log(
            'EXCLUSAO_ITEM',
            "Item #{$id} ('{$item['titulo']}') foi excluído do sistema por {$usuario['nome']}.",
            $usuario['id'],
            $usuario['nome']
        );

        return ['sucesso' => true, 'mensagem' => 'Item excluído com sucesso!'];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao excluir item: ' . $e->getMessage()];
    }
}

/**
 * Estatísticas para o Dashboard (Apenas Funcionários)
 */
function obter_estatisticas_itens(): array {
    if (!esta_logado()) {
        return [
            'total' => 0,
            'aguardando' => 0,
            'em_processo' => 0,
            'devolvidos' => 0,
            'mensagens_novas' => 0,
            'taxa_sucesso' => 0
        ];
    }

    $db = getDb();
    
    $total = (int)$db->query("SELECT COUNT(*) FROM itens")->fetchColumn();
    $aguardando = (int)$db->query("SELECT COUNT(*) FROM itens WHERE status = 'aguardando_reivindicacao'")->fetchColumn();
    $emProcesso = (int)$db->query("SELECT COUNT(*) FROM itens WHERE status = 'em_processo'")->fetchColumn();
    $devolvidos = (int)$db->query("SELECT COUNT(*) FROM itens WHERE status = 'devolvido'")->fetchColumn();
    $mensagensNovas = (int)$db->query("SELECT COUNT(*) FROM mensagens_contato WHERE status = 'nova'")->fetchColumn();

    $taxaDevolucao = $total > 0 ? round(($devolvidos / $total) * 100, 1) : 0;

    return [
        'total' => $total,
        'aguardando' => $aguardando,
        'em_processo' => $emProcesso,
        'devolvidos' => $devolvidos,
        'mensagens_novas' => $mensagensNovas,
        'taxa_sucesso' => $taxaDevolucao
    ];
}

// Tratamento de requisições POST para ações de Itens
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'criar_item') {
        $res = criar_item($_POST, $_FILES['foto'] ?? null);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Item Cadastrado' : 'Erro no Cadastro',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/gerenciar_itens.php');
        exit;
    }

    if ($action === 'editar_item') {
        $id = (int)($_POST['id'] ?? 0);
        $res = atualizar_item($id, $_POST, $_FILES['foto'] ?? null);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Item Atualizado' : 'Erro na Edição',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/gerenciar_itens.php');
        exit;
    }

    if ($action === 'registrar_devolucao') {
        $id = (int)($_POST['id'] ?? 0);
        $nome = $_POST['entregue_para'] ?? '';
        $doc = $_POST['documento_retirada'] ?? '';
        $res = registrar_devolucao($id, $nome, $doc);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Devolução Registrada' : 'Erro na Devolução',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/gerenciar_itens.php');
        exit;
    }

    if ($action === 'excluir_item') {
        $id = (int)($_POST['id'] ?? 0);
        $res = excluir_item($id);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Item Removido' : 'Erro na Exclusão',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/gerenciar_itens.php');
        exit;
    }
}
