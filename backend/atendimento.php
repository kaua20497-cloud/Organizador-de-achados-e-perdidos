<?php
/**
 * Módulo de Objetos Perdidos e Chat de Atendimento (backend/atendimento.php)
 * Permite que usuários comuns cadastrem o que perderam e conversem via chat
 * com funcionários sem ter acesso aos itens catalogados no sistema.
 */

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/auth.php';

/**
 * Garante que as tabelas de objetos perdidos e chat existam (MySQL e SQLite)
 */
function garantir_tabelas_chat(PDO $db): void {
    static $verificado = false;
    if ($verificado) {
        return;
    }

    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $db->exec("
            CREATE TABLE IF NOT EXISTS `objetos_perdidos` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `protocolo` VARCHAR(20) NOT NULL UNIQUE,
              `nome_solicitante` VARCHAR(150) NOT NULL,
              `email_solicitante` VARCHAR(150) NOT NULL,
              `telefone_solicitante` VARCHAR(30) NULL,
              `titulo_objeto` VARCHAR(150) NOT NULL,
              `categoria` VARCHAR(50) NOT NULL,
              `descricao` TEXT NOT NULL,
              `local_provavel` VARCHAR(150) NOT NULL,
              `data_perda` DATE NOT NULL,
              `status` ENUM('aberto', 'em_atendimento', 'encontrado', 'encerrado') NOT NULL DEFAULT 'aberto',
              `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        $db->exec("
            CREATE TABLE IF NOT EXISTS `chat_mensagens` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `protocolo` VARCHAR(20) NOT NULL,
              `remetente_tipo` ENUM('usuario', 'funcionario') NOT NULL,
              `remetente_nome` VARCHAR(150) NOT NULL,
              `usuario_id` INT NULL,
              `mensagem` TEXT NOT NULL,
              `lida` TINYINT(1) NOT NULL DEFAULT 0,
              `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    } else {
        $db->exec("
            CREATE TABLE IF NOT EXISTS objetos_perdidos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                protocolo TEXT NOT NULL UNIQUE,
                nome_solicitante TEXT NOT NULL,
                email_solicitante TEXT NOT NULL,
                telefone_solicitante TEXT NULL,
                titulo_objeto TEXT NOT NULL,
                categoria TEXT NOT NULL,
                descricao TEXT NOT NULL,
                local_provavel TEXT NOT NULL,
                data_perda DATE NOT NULL,
                status TEXT NOT NULL DEFAULT 'aberto',
                criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS chat_mensagens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                protocolo TEXT NOT NULL,
                remetente_tipo TEXT NOT NULL,
                remetente_nome TEXT NOT NULL,
                usuario_id INTEGER NULL,
                mensagem TEXT NOT NULL,
                lida INTEGER NOT NULL DEFAULT 0,
                criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
            );
        ");
    }

    $verificado = true;
}

/**
 * Gera um código de protocolo único (ex: AP-7F3A9C)
 */
function gerar_protocolo(): string {
    return 'AP-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Cadastra um relato de objeto perdido enviado por usuário comum (SEM LOGIN)
 */
function cadastrar_objeto_perdido(array $dados): array {
    $nome = trim($dados['nome_solicitante'] ?? '');
    $email = trim(filter_var($dados['email_solicitante'] ?? '', FILTER_SANITIZE_EMAIL));
    $telefone = trim($dados['telefone_solicitante'] ?? '');
    $titulo = trim($dados['titulo_objeto'] ?? '');
    $categoria = trim($dados['categoria'] ?? 'Outros');
    $descricao = trim($dados['descricao'] ?? '');
    $local = trim($dados['local_provavel'] ?? '');
    $dataPerda = trim($dados['data_perda'] ?? date('Y-m-d'));

    if (empty($nome) || empty($email) || empty($titulo) || empty($descricao) || empty($local)) {
        return ['sucesso' => false, 'mensagem' => 'Preencha todos os campos obrigatórios para registrar o objeto perdido.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['sucesso' => false, 'mensagem' => 'Informe um e-mail válido para contato.'];
    }

    try {
        $db = getDb();
        garantir_tabelas_chat($db);

        $protocolo = gerar_protocolo();
        $stmt = $db->prepare("
            INSERT INTO objetos_perdidos
            (protocolo, nome_solicitante, email_solicitante, telefone_solicitante, titulo_objeto, categoria, descricao, local_provavel, data_perda, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'aberto')
        ");
        $stmt->execute([$protocolo, $nome, $email, $telefone, $titulo, $categoria, $descricao, $local, $dataPerda]);

        // Mensagem inicial automática no chat com os dados do objeto perdido
        $resumo = "Olá! Cadastrei a perda do item: \"{$titulo}\" ({$categoria}).\nLocal provável: {$local} | Data: " . date('d/m/Y', strtotime($dataPerda)) . ".\nDetalhes: {$descricao}";
        $stmtMsg = $db->prepare("
            INSERT INTO chat_mensagens (protocolo, remetente_tipo, remetente_nome, usuario_id, mensagem, lida)
            VALUES (?, 'usuario', ?, NULL, ?, 0)
        ");
        $stmtMsg->execute([$protocolo, $nome, $resumo]);

        $boasVindas = "Recebemos o seu registro (Protocolo {$protocolo}). Nossa equipe irá verificar o estoque interno sem expor os itens publicamente e responderá aqui mesmo pelo chat.";
        $stmtBot = $db->prepare("
            INSERT INTO chat_mensagens (protocolo, remetente_tipo, remetente_nome, usuario_id, mensagem, lida)
            VALUES (?, 'funcionario', 'Central de Atendimento', NULL, ?, 1)
        ");
        $stmtBot->execute([$protocolo, $boasVindas]);

        $_SESSION['chat_protocolo'] = $protocolo;
        $_SESSION['chat_nome'] = $nome;

        registrar_log(
            'CADASTRO_OBJETO_PERDIDO',
            "Solicitante {$nome} ({$email}) cadastrou perda: '{$titulo}' [Protocolo {$protocolo}].",
            null,
            "Usuário Comum ({$nome})"
        );

        return [
            'sucesso' => true,
            'protocolo' => $protocolo,
            'mensagem' => "Objeto perdido registrado! Seu protocolo de atendimento é {$protocolo}."
        ];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao registrar objeto perdido: ' . $e->getMessage()];
    }
}

/**
 * Inicia um chat rápido ou retoma um protocolo existente (SEM LOGIN)
 */
function iniciar_ou_retomar_chat(array $dados): array {
    $protocolo = strtoupper(trim($dados['protocolo'] ?? ''));
    $nome = trim($dados['nome_solicitante'] ?? '');
    $email = trim(filter_var($dados['email_solicitante'] ?? '', FILTER_SANITIZE_EMAIL));
    $assunto = trim($dados['titulo_objeto'] ?? '');

    try {
        $db = getDb();
        garantir_tabelas_chat($db);

        // Retomar protocolo existente
        if (!empty($protocolo)) {
            $stmt = $db->prepare("SELECT * FROM objetos_perdidos WHERE protocolo = ? LIMIT 1");
            $stmt->execute([$protocolo]);
            $solicitacao = $stmt->fetch();

            if (!$solicitacao) {
                return ['sucesso' => false, 'mensagem' => "Protocolo {$protocolo} não encontrado. Verifique o código ou inicie um novo atendimento."];
            }

            if (!empty($email) && strtolower($solicitacao['email_solicitante']) !== strtolower($email)) {
                return ['sucesso' => false, 'mensagem' => 'O e-mail informado não corresponde ao protocolo.'];
            }

            $_SESSION['chat_protocolo'] = $solicitacao['protocolo'];
            $_SESSION['chat_nome'] = $solicitacao['nome_solicitante'];

            return ['sucesso' => true, 'protocolo' => $solicitacao['protocolo'], 'mensagem' => 'Atendimento retomado com sucesso!'];
        }

        // Iniciar novo atendimento direto no chat
        if (empty($nome) || empty($email)) {
            return ['sucesso' => false, 'mensagem' => 'Informe seu nome e e-mail para iniciar o chat com a equipe.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['sucesso' => false, 'mensagem' => 'Informe um e-mail válido.'];
        }

        $novoProtocolo = gerar_protocolo();
        $titulo = !empty($assunto) ? $assunto : 'Solicitação via Chat';

        $stmt = $db->prepare("
            INSERT INTO objetos_perdidos
            (protocolo, nome_solicitante, email_solicitante, telefone_solicitante, titulo_objeto, categoria, descricao, local_provavel, data_perda, status)
            VALUES (?, ?, ?, '', ?, 'Outros', 'Atendimento iniciado diretamente pelo chat.', 'Informado no chat', ?, 'aberto')
        ");
        $stmt->execute([$novoProtocolo, $nome, $email, $titulo, date('Y-m-d')]);

        $boasVindas = "Olá {$nome}! Seu atendimento foi iniciado (Protocolo {$novoProtocolo}). Descreva o objeto que você perdeu (cor, marca, local e detalhes) para que nossa equipe possa verificar.";
        $stmtBot = $db->prepare("
            INSERT INTO chat_mensagens (protocolo, remetente_tipo, remetente_nome, usuario_id, mensagem, lida)
            VALUES (?, 'funcionario', 'Central de Atendimento', NULL, ?, 1)
        ");
        $stmtBot->execute([$novoProtocolo, $boasVindas]);

        $_SESSION['chat_protocolo'] = $novoProtocolo;
        $_SESSION['chat_nome'] = $nome;

        registrar_log(
            'INICIO_CHAT',
            "Usuário {$nome} ({$email}) iniciou chat de atendimento [Protocolo {$novoProtocolo}].",
            null,
            "Usuário Comum ({$nome})"
        );

        return ['sucesso' => true, 'protocolo' => $novoProtocolo, 'mensagem' => "Chat iniciado! Protocolo: {$novoProtocolo}"];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao acessar chat: ' . $e->getMessage()];
    }
}

/**
 * Busca solicitação por protocolo (somente funcionário ou dono da sessão do protocolo)
 */
function buscar_solicitacao_por_protocolo(string $protocolo): ?array {
    $protocolo = strtoupper(trim($protocolo));
    if (empty($protocolo)) {
        return null;
    }

    if (!esta_logado() && (($_SESSION['chat_protocolo'] ?? '') !== $protocolo)) {
        return null;
    }

    $db = getDb();
    garantir_tabelas_chat($db);
    $stmt = $db->prepare("SELECT * FROM objetos_perdidos WHERE protocolo = ? LIMIT 1");
    $stmt->execute([$protocolo]);
    $res = $stmt->fetch();
    return $res ?: null;
}

/**
 * Lista todas as solicitações/chats para funcionários
 */
function listar_solicitacoes_perda(?string $status = null): array {
    if (!esta_logado()) {
        return [];
    }

    $db = getDb();
    garantir_tabelas_chat($db);

    $sql = "SELECT o.*,
                   (SELECT COUNT(*) FROM chat_mensagens c WHERE c.protocolo = o.protocolo AND c.remetente_tipo = 'usuario' AND c.lida = 0) AS nao_lidas,
                   (SELECT c2.mensagem FROM chat_mensagens c2 WHERE c2.protocolo = o.protocolo ORDER BY c2.id DESC LIMIT 1) AS ultima_mensagem,
                   (SELECT c3.criado_em FROM chat_mensagens c3 WHERE c3.protocolo = o.protocolo ORDER BY c3.id DESC LIMIT 1) AS ultima_interacao
            FROM objetos_perdidos o
            WHERE 1=1";
    $params = [];

    if (!empty($status)) {
        $sql .= " AND o.status = ?";
        $params[] = $status;
    }

    $sql .= " ORDER BY o.id DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Conta mensagens não lidas de usuários no chat (para badge do funcionário)
 */
function contar_mensagens_chat_nao_lidas(): int {
    if (!esta_logado()) {
        return 0;
    }
    $db = getDb();
    garantir_tabelas_chat($db);
    return (int)$db->query("SELECT COUNT(*) FROM chat_mensagens WHERE remetente_tipo = 'usuario' AND lida = 0")->fetchColumn();
}

/**
 * Lista mensagens de um chat específico
 */
function listar_mensagens_chat(string $protocolo, int $afterId = 0): array {
    $protocolo = strtoupper(trim($protocolo));
    if (empty($protocolo)) {
        return [];
    }

    $ehFuncionario = esta_logado();
    if (!$ehFuncionario && (($_SESSION['chat_protocolo'] ?? '') !== $protocolo)) {
        return [];
    }

    $db = getDb();
    garantir_tabelas_chat($db);

    // Se funcionário está lendo, marca mensagens do usuário como lidas
    if ($ehFuncionario) {
        $stmtRead = $db->prepare("UPDATE chat_mensagens SET lida = 1 WHERE protocolo = ? AND remetente_tipo = 'usuario' AND lida = 0");
        $stmtRead->execute([$protocolo]);
    }

    $stmt = $db->prepare("
        SELECT id, protocolo, remetente_tipo, remetente_nome, mensagem, criado_em
        FROM chat_mensagens
        WHERE protocolo = ? AND id > ?
        ORDER BY id ASC
    ");
    $stmt->execute([$protocolo, $afterId]);
    return $stmt->fetchAll();
}

/**
 * Envia uma mensagem no chat (usuário comum da sessão ou funcionário logado)
 */
function enviar_mensagem_chat(string $protocolo, string $mensagem): array {
    $protocolo = strtoupper(trim($protocolo));
    $mensagem = trim($mensagem);

    if (empty($protocolo) || empty($mensagem)) {
        return ['sucesso' => false, 'mensagem' => 'Digite uma mensagem para enviar.'];
    }

    $ehFuncionario = esta_logado();
    if (!$ehFuncionario && (($_SESSION['chat_protocolo'] ?? '') !== $protocolo)) {
        return ['sucesso' => false, 'mensagem' => 'Sessão de chat não autorizada.'];
    }

    try {
        $db = getDb();
        garantir_tabelas_chat($db);

        $stmtCheck = $db->prepare("SELECT id, status FROM objetos_perdidos WHERE protocolo = ? LIMIT 1");
        $stmtCheck->execute([$protocolo]);
        $solicitacao = $stmtCheck->fetch();
        if (!$solicitacao) {
            return ['sucesso' => false, 'mensagem' => 'Protocolo não encontrado.'];
        }

        if ($ehFuncionario) {
            $usuario = usuario_logado();
            $tipo = 'funcionario';
            $nome = $usuario['nome'];
            $usuarioId = $usuario['id'];
            $lida = 1;

            if ($solicitacao['status'] === 'aberto') {
                $db->prepare("UPDATE objetos_perdidos SET status = 'em_atendimento' WHERE protocolo = ?")->execute([$protocolo]);
            }
        } else {
            $tipo = 'usuario';
            $nome = $_SESSION['chat_nome'] ?? 'Visitante';
            $usuarioId = null;
            $lida = 0;
        }

        $stmt = $db->prepare("
            INSERT INTO chat_mensagens (protocolo, remetente_tipo, remetente_nome, usuario_id, mensagem, lida)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$protocolo, $tipo, $nome, $usuarioId, $mensagem, $lida]);
        $msgId = (int)$db->lastInsertId();

        $stmtFetch = $db->prepare("SELECT id, protocolo, remetente_tipo, remetente_nome, mensagem, criado_em FROM chat_mensagens WHERE id = ?");
        $stmtFetch->execute([$msgId]);
        $item = $stmtFetch->fetch();

        return ['sucesso' => true, 'item' => $item];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao enviar mensagem: ' . $e->getMessage()];
    }
}

/**
 * Atualiza o status de uma solicitação de objeto perdido (Apenas Funcionários)
 */
function atualizar_status_solicitacao(string $protocolo, string $status): array {
    if (!esta_logado()) {
        return ['sucesso' => false, 'mensagem' => 'Acesso restrito a funcionários.'];
    }

    $permitidos = ['aberto', 'em_atendimento', 'encontrado', 'encerrado'];
    if (!in_array($status, $permitidos, true)) {
        return ['sucesso' => false, 'mensagem' => 'Status inválido.'];
    }

    try {
        $db = getDb();
        garantir_tabelas_chat($db);
        $stmt = $db->prepare("UPDATE objetos_perdidos SET status = ? WHERE protocolo = ?");
        $stmt->execute([$status, strtoupper(trim($protocolo))]);

        $usuario = usuario_logado();
        registrar_log(
            'ATUALIZACAO_PERDA',
            "Status do protocolo {$protocolo} alterado para '{$status}' por {$usuario['nome']}.",
            $usuario['id'],
            $usuario['nome']
        );

        return ['sucesso' => true, 'mensagem' => 'Status atualizado com sucesso!'];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao atualizar status: ' . $e->getMessage()];
    }
}

// =========================================================
// TRATAMENTO DE REQUISIÇÕES HTTP (POST / GET)
// =========================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'cadastrar_perda') {
        $res = cadastrar_objeto_perdido($_POST);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Perda Registrada' : 'Atenção',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ' . ($res['sucesso'] ? '../views/atendimento.php' : '../index.php'));
        exit;
    }

    if ($action === 'acessar_chat') {
        $res = iniciar_ou_retomar_chat($_POST);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Chat Conectado' : 'Atenção',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/atendimento.php');
        exit;
    }

    if ($action === 'sair_chat') {
        unset($_SESSION['chat_protocolo'], $_SESSION['chat_nome']);
        header('Location: ../views/atendimento.php');
        exit;
    }

    if ($action === 'enviar_chat_msg') {
        header('Content-Type: application/json; charset=utf-8');
        $protocolo = $_POST['protocolo'] ?? ($_SESSION['chat_protocolo'] ?? '');
        $mensagem = $_POST['mensagem'] ?? '';
        echo json_encode(enviar_mensagem_chat($protocolo, $mensagem));
        exit;
    }

    if ($action === 'atualizar_status_perda') {
        $protocolo = $_POST['protocolo'] ?? '';
        $status = $_POST['status'] ?? 'em_atendimento';
        $res = atualizar_status_solicitacao($protocolo, $status);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Status Atualizado' : 'Erro',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/mensagens.php?protocolo=' . urlencode($protocolo));
        exit;
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ($_GET['action'] ?? '') === 'buscar_chat_msgs') {
    header('Content-Type: application/json; charset=utf-8');
    $protocolo = strtoupper(trim($_GET['protocolo'] ?? ($_SESSION['chat_protocolo'] ?? '')));
    $afterId = (int)($_GET['after_id'] ?? 0);

    if (!esta_logado() && (($_SESSION['chat_protocolo'] ?? '') !== $protocolo)) {
        echo json_encode(['sucesso' => false, 'mensagens' => []]);
        exit;
    }

    $solicitacao = buscar_solicitacao_por_protocolo($protocolo);
    $msgs = listar_mensagens_chat($protocolo, $afterId);
    echo json_encode([
        'sucesso' => true,
        'status' => $solicitacao['status'] ?? null,
        'mensagens' => $msgs
    ]);
    exit;
}
