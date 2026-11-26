<?php
/**
 * Conexão com o Banco de Dados (bd.php)
 * Utiliza PDO para prevenção contra SQL Injection conforme requisitos.md
 * Suporta MySQL nativo e fallback automático transparente caso o serviço MySQL esteja inativo.
 */

// Garante que o diretório de sessões seja gravável
$currentSessionPath = ini_get('session.save_path');
if (empty($currentSessionPath) || !is_dir($currentSessionPath) || !is_writable($currentSessionPath)) {
    $tempDir = sys_get_temp_dir();
    if (is_dir($tempDir) && is_writable($tempDir)) {
        @session_save_path($tempDir);
    }
}

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Configurações do MySQL (Padrão XAMPP)
define('DB_HOST', getenv('DB_HOST') ?: 'sql213.infinityfree.com');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'if0_43060889_felipe');
define('DB_USER', getenv('DB_USER') ?: 'if0_43060889');
define('DB_PASS', getenv('DB_PASS') ?: '29URbsjox72WxX');

function getDb(): PDO {
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $mysqlHost = DB_HOST;
    $mysqlPort = DB_PORT;
    $mysqlName = DB_NAME;
    $mysqlUser = DB_USER;
    $mysqlPass = DB_PASS;

    // 1. Tentar conexão PDO MySQL
    try {
        // Tenta conectar diretamente ao banco
        $dsn = "mysql:host={$mysqlHost};port={$mysqlPort};dbname={$mysqlName};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, $mysqlUser, $mysqlPass, $options);
        return $pdo;
    } catch (PDOException $e) {
        // Se o erro for de banco inexistente (1049), tenta criá-lo no MySQL
        try {
            $dsnSemBanco = "mysql:host={$mysqlHost};port={$mysqlPort};charset=utf8mb4";
            $pdoRoot = new PDO($dsnSemBanco, $mysqlUser, $mysqlPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            $pdoRoot->exec("CREATE DATABASE IF NOT EXISTS `{$mysqlName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdoRoot = null;

            // Conecta novamente ao banco recém-criado
            $pdo = new PDO("mysql:host={$mysqlHost};port={$mysqlPort};dbname={$mysqlName};charset=utf8mb4", $mysqlUser, $mysqlPass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            inicializarTabelasMySQL($pdo);
            return $pdo;
        } catch (PDOException $exMySQL) {
            // Se o MySQL estiver totalmente desligado, recorrer a SQLite PDO para garantir funcionamento imediato
            $sqliteFile = __DIR__ . '/achados_perdidos.sqlite';
            $pdo = new PDO("sqlite:" . $sqliteFile, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            inicializarTabelasSQLite($pdo);
            $_SESSION['db_driver_notice'] = 'sqlite';
            return $pdo;
        }
    }
}

/**
 * Criação e população inicial das tabelas no MySQL se ainda não existirem
 */
function inicializarTabelasMySQL(PDO $pdo): void {
    $sql = file_get_contents(__DIR__ . '/database.sql');
    if ($sql) {
        // Executa o script database.sql
        $pdo->exec($sql);
    }
}

/**
 * Criação e população inicial das tabelas no SQLite caso o MySQL não esteja ativo
 */
function inicializarTabelasSQLite(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS usuarios (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nome TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            senha TEXT NOT NULL,
            cargo TEXT NOT NULL DEFAULT 'Funcionário',
            eh_admin INTEGER NOT NULL DEFAULT 0,
            permissoes TEXT NULL,
            foto TEXT NULL,
            criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS itens (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            titulo TEXT NOT NULL,
            descricao TEXT NOT NULL,
            categoria TEXT NOT NULL,
            local_encontrado TEXT NOT NULL,
            data_encontrado DATE NOT NULL,
            status TEXT NOT NULL DEFAULT 'aguardando_reivindicacao',
            foto TEXT NULL,
            cadastrado_por INTEGER NULL,
            entregue_para TEXT NULL,
            documento_retirada TEXT NULL,
            criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
            atualizado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (cadastrado_por) REFERENCES usuarios(id)
        );

        CREATE TABLE IF NOT EXISTS mensagens_contato (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            item_id INTEGER NULL,
            nome_contato TEXT NOT NULL,
            email_contato TEXT NOT NULL,
            telefone_contato TEXT NULL,
            mensagem TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'nova',
            resposta_funcionario TEXT NULL,
            respondido_por INTEGER NULL,
            criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
            respondido_em DATETIME NULL,
            FOREIGN KEY (item_id) REFERENCES itens(id),
            FOREIGN KEY (respondido_por) REFERENCES usuarios(id)
        );

        CREATE TABLE IF NOT EXISTS logs_auditoria (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            usuario_id INTEGER NULL,
            usuario_nome TEXT NOT NULL,
            acao TEXT NOT NULL,
            detalhes TEXT NOT NULL,
            ip TEXT NULL,
            criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        );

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

    // Verifica se já existe o usuário administrador inicial
    $stmt = $pdo->query("SELECT COUNT(*) FROM usuarios");
    if ($stmt->fetchColumn() == 0) {
        $senhaHash = password_hash('admin123', PASSWORD_BCRYPT);
        $insertUser = $pdo->prepare("INSERT INTO usuarios (id, nome, email, senha, cargo, eh_admin, permissoes) VALUES (1, 'Administrador do Setor', 'admin@achados.com', ?, 'Gerente de Achados e Perdidos', 1, '[\"gerenciar_itens\",\"registrar_devolucao\",\"excluir_itens\",\"atender_chat\",\"ver_historico\"]')");
        $insertUser->execute([$senhaHash]);

        // Itens iniciais de exemplo
        $hoje = date('Y-m-d');
        $pdo->exec("
            INSERT INTO itens (id, titulo, descricao, categoria, local_encontrado, data_encontrado, status, foto, cadastrado_por) VALUES
            (1, 'Mochila Dell Preta', 'Mochila acolchoada para notebook com zíperes prateados. Contém um caderno espiral e estojo azul.', 'Acessórios', 'Biblioteca - 2º Andar, Mesa 14', '{$hoje}', 'aguardando_reivindicacao', NULL, 1),
            (2, 'Molho com 3 Chaves e Chaveiro do Batman', 'Três chaves tipo Yale presas a uma fita de gorgurão preta e amarela do Batman.', 'Chaves', 'Pátio Central / Próximo aos quiosques', '{$hoje}', 'aguardando_reivindicacao', NULL, 1),
            (3, 'Garrafa Térmica Stanley Verde 500ml', 'Garrafa de aço inox cor verde musgo com alguns adesivos na lateral.', 'Outros', 'Laboratório de Informática 3', '{$hoje}', 'em_processo', NULL, 1),
            (4, 'Carteira de Couro Marrom', 'Contém documento de identidade e cartões de transporte. Retirada pelo proprietário.', 'Documentos', 'Refeitório Principal', '{$hoje}', 'devolvido', NULL, 1);

            UPDATE itens SET entregue_para = 'Lucas Gabriel Silva', documento_retirada = 'RG: 45.892.110-X' WHERE id = 4;

            INSERT INTO logs_auditoria (usuario_id, usuario_nome, acao, detalhes, ip, criado_em) VALUES
            (1, 'Administrador do Setor', 'SISTEMA_INICIADO', 'Banco de dados e sistema de Achados e Perdidos inicializado.', '127.0.0.1', datetime('now')),
            (1, 'Administrador do Setor', 'CADASTRO_ITEM', 'Item #1 (Mochila Dell Preta) cadastrado.', '127.0.0.1', datetime('now')),
            (1, 'Administrador do Setor', 'CADASTRO_ITEM', 'Item #2 (Molho com 3 Chaves) cadastrado.', '127.0.0.1', datetime('now')),
            (1, 'Administrador do Setor', 'ALTERACAO_STATUS', 'Item #4 (Carteira de Couro Marrom) devolvido para Lucas Gabriel Silva.', '127.0.0.1', datetime('now'));
        ");
    }
}

/**
 * Função de auditoria obrigatória pelos requisitos:
 * 'O sistema deve ter uma página de históricos e manter sempre os logs de qualquer alteração feita por qualquer usuário, para auditorias futuras.'
 */
function registrar_log(string $acao, string $detalhes, ?int $usuarioId = null, ?string $usuarioNome = null): bool {
    try {
        $db = getDb();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        // Se não fornecido explicitamente, tenta identificar da sessão
        if ($usuarioId === null && isset($_SESSION['usuario']['id'])) {
            $usuarioId = (int)$_SESSION['usuario']['id'];
        }
        if ($usuarioNome === null) {
            $usuarioNome = $_SESSION['usuario']['nome'] ?? 'Perdedor / Visitante Público';
        }

        $stmt = $db->prepare("
            INSERT INTO logs_auditoria (usuario_id, usuario_nome, acao, detalhes, ip, criado_em)
            VALUES (?, ?, ?, ?, ?, datetime('now'))
        ");

        // Tratamento se for MySQL x SQLite para a data
        $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'mysql') {
            $stmt = $db->prepare("
                INSERT INTO logs_auditoria (usuario_id, usuario_nome, acao, detalhes, ip, criado_em)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
        }

        return $stmt->execute([$usuarioId, $usuarioNome, $acao, $detalhes, $ip]);
    } catch (Exception $e) {
        error_log("Erro ao registrar log de auditoria: " . $e->getMessage());
        return false;
    }
}
