<?php
/**
 * Módulo de Contato e Reivindicações (backend/contatos.php)
 * Permite que pessoas que perderam algo entrem em contato com a equipe SEM LOGIN.
 * Permite que funcionários leiam e respondam às mensagens.
 */

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/auth.php';

/**
 * Envia uma mensagem de contato / reivindicação (PÚBLICO - SEM LOGIN)
 */
function enviar_mensagem_contato(array $dados): array {
    $nome = trim($dados['nome_contato'] ?? '');
    $email = trim(filter_var($dados['email_contato'] ?? '', FILTER_SANITIZE_EMAIL));
    $telefone = trim($dados['telefone_contato'] ?? '');
    $mensagem = trim($dados['mensagem'] ?? '');
    $itemId = (esta_logado() && !empty($dados['item_id'])) ? (int)$dados['item_id'] : null;

    if (empty($nome) || empty($email) || empty($mensagem)) {
        return ['sucesso' => false, 'mensagem' => 'Por favor preencha nome, e-mail e sua mensagem explicativa.'];
    }

    try {
        $db = getDb();
        $stmt = $db->prepare("
            INSERT INTO mensagens_contato (item_id, nome_contato, email_contato, telefone_contato, mensagem, status)
            VALUES (?, ?, ?, ?, ?, 'nova')
        ");
        $stmt->execute([$itemId, $nome, $email, $telefone, $mensagem]);
        $mensagemId = (int)$db->lastInsertId();

        // Se a mensagem for sobre um item específico, atualizar status do item para 'em_processo' se estiver aguardando
        if ($itemId) {
            $stmtUpdate = $db->prepare("
                UPDATE itens 
                SET status = 'em_processo' 
                WHERE id = ? AND status = 'aguardando_reivindicacao'
            ");
            $stmtUpdate->execute([$itemId]);
        }

        // Auditoria
        $alvoItem = $itemId ? "referente ao Item #{$itemId}" : "com dúvida/descrição geral de objeto perdido";
        registrar_log(
            'ENVIO_CONTATO',
            "Contato recebido de {$nome} ({$email}) {$alvoItem}. Msg ID #{$mensagemId}.",
            null,
            "Visitante / Perdedor ({$nome})"
        );

        return [
            'sucesso' => true,
            'mensagem' => 'Sua mensagem foi enviada à equipe de Achados e Perdidos! Responderemos o mais breve possível.'
        ];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao enviar mensagem: ' . $e->getMessage()];
    }
}

/**
 * Lista mensagens recebidas (Área restrita a Funcionários)
 */
function listar_mensagens(?string $status = null): array {
    $db = getDb();
    $sql = "SELECT m.*, i.titulo as item_titulo, i.categoria as item_categoria, u.nome as respondido_por_nome
            FROM mensagens_contato m
            LEFT JOIN itens i ON m.item_id = i.id
            LEFT JOIN usuarios u ON m.respondido_por = u.id
            WHERE 1=1";
    $params = [];

    if (!empty($status)) {
        $sql .= " AND m.status = ?";
        $params[] = $status;
    }

    $sql .= " ORDER BY m.id DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Responde a uma mensagem recebida (Área restrita a Funcionários)
 */
function responder_mensagem(int $id, string $resposta, string $novoStatus = 'respondida'): array {
    if (!esta_logado()) {
        return ['sucesso' => false, 'mensagem' => 'Acesso negado.'];
    }

    $resposta = trim($resposta);
    if (empty($resposta)) {
        return ['sucesso' => false, 'mensagem' => 'Digite a resposta para o solicitante.'];
    }

    $usuario = usuario_logado();

    try {
        $db = getDb();
        $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $dataAtualExpr = $driver === 'mysql' ? 'NOW()' : "datetime('now')";

        $stmt = $db->prepare("
            UPDATE mensagens_contato 
            SET resposta_funcionario = ?, status = ?, respondido_por = ?, respondido_em = {$dataAtualExpr}
            WHERE id = ?
        ");
        $stmt->execute([$resposta, $novoStatus, $usuario['id'], $id]);

        registrar_log(
            'RESPOSTA_MENSAGEM',
            "Mensagem #{$id} respondida pelo funcionário {$usuario['nome']}. Status: {$novoStatus}.",
            $usuario['id'],
            $usuario['nome']
        );

        return ['sucesso' => true, 'mensagem' => 'Resposta registrada com sucesso!'];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao registrar resposta: ' . $e->getMessage()];
    }
}

// Tratamento de requisições POST
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'enviar_contato') {
        $res = enviar_mensagem_contato($_POST);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Mensagem Enviada' : 'Atenção',
            'mensagem' => $res['mensagem']
        ];
        
        $redirect = !empty($_POST['item_id']) 
            ? "../views/item_detalhes.php?id=" . (int)$_POST['item_id']
            : "../views/contato.php";
            
        header('Location: ' . $redirect);
        exit;
    }

    if ($action === 'responder_mensagem') {
        $id = (int)($_POST['id'] ?? 0);
        $resposta = $_POST['resposta'] ?? '';
        $novoStatus = $_POST['status'] ?? 'respondida';
        $res = responder_mensagem($id, $resposta, $novoStatus);

        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Resposta Salva' : 'Erro',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/mensagens.php');
        exit;
    }
}
