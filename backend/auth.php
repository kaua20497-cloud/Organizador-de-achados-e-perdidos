<?php
/**
 * Módulo de Autenticação (backend/auth.php)
 * Gerencia logins de funcionários com hash bcrypt e sessões nativas PHP.
 */

require_once __DIR__ . '/../bd.php';

/**
 * Catálogo oficial de permissões atribuíveis aos funcionários
 */
function obter_catalogo_permissoes(): array {
    return [
        'gerenciar_itens' => 'Cadastrar e editar itens catalogados',
        'registrar_devolucao' => 'Registrar devolução de itens',
        'excluir_itens' => 'Excluir itens do catálogo',
        'atender_chat' => 'Atender chat e solicitações de objetos perdidos',
        'ver_historico' => 'Visualizar histórico e logs de auditoria',
    ];
}

/**
 * Garante que a tabela usuarios possua as colunas eh_admin, permissoes e foto
 */
function garantir_colunas_usuarios(PDO $db): void {
    static $verificado = false;
    if ($verificado) {
        return;
    }

    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $cols = $db->query("SHOW COLUMNS FROM usuarios")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('eh_admin', $cols, true)) {
            $db->exec("ALTER TABLE usuarios ADD COLUMN eh_admin TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!in_array('permissoes', $cols, true)) {
            $db->exec("ALTER TABLE usuarios ADD COLUMN permissoes TEXT NULL");
        }
        if (!in_array('foto', $cols, true)) {
            $db->exec("ALTER TABLE usuarios ADD COLUMN foto VARCHAR(255) NULL");
        }
    } else {
        $colsInfo = $db->query("PRAGMA table_info(usuarios)")->fetchAll();
        $cols = array_column($colsInfo, 'name');
        if (!in_array('eh_admin', $cols, true)) {
            $db->exec("ALTER TABLE usuarios ADD COLUMN eh_admin INTEGER NOT NULL DEFAULT 0");
        }
        if (!in_array('permissoes', $cols, true)) {
            $db->exec("ALTER TABLE usuarios ADD COLUMN permissoes TEXT NULL");
        }
        if (!in_array('foto', $cols, true)) {
            $db->exec("ALTER TABLE usuarios ADD COLUMN foto TEXT NULL");
        }
    }

    // Garante que o administrador inicial (id=1) sempre seja Admin Geral
    $db->exec("UPDATE usuarios SET eh_admin = 1 WHERE id = 1");

    // Corrige o hash inválido legado de admin123 caso tenha sido importado do database.sql antigo
    $stmtFix = $db->prepare("UPDATE usuarios SET senha = ? WHERE id = 1 AND senha = ?");
    $stmtFix->execute([
        '$2y$10$5NQhXVJ75znGxblRTqK2s.FneK4jCwMlJ6Z61aNDcfisJkLo4PXYW',
        '$2y$10$w09lH3Q45l7vT3Z5xZz32u7dC791vM6Qf2h9sF5YQd9aO3zGkLmKG'
    ]);

    $verificado = true;
}

function esta_logado(): bool {
    return isset($_SESSION['usuario']) && !empty($_SESSION['usuario']['id']);
}

function eh_admin_geral(): bool {
    return esta_logado() && !empty($_SESSION['usuario']['eh_admin']);
}

function tem_permissao(string $permissao): bool {
    if (!esta_logado()) {
        return false;
    }
    if (eh_admin_geral()) {
        return true;
    }
    $perms = $_SESSION['usuario']['permissoes'] ?? [];
    return in_array($permissao, $perms, true);
}

function exigir_login(): void {
    if (!esta_logado()) {
        $_SESSION['toast'] = [
            'tipo' => 'erro',
            'titulo' => 'Acesso Negado',
            'mensagem' => 'Você precisa estar conectado como funcionário para acessar esta página.'
        ];
        header('Location: ../views/login.php');
        exit;
    }
}

function exigir_admin(): void {
    exigir_login();
    if (!eh_admin_geral()) {
        $_SESSION['toast'] = [
            'tipo' => 'erro',
            'titulo' => 'Permissão Insuficiente',
            'mensagem' => 'Apenas o Administrador Geral pode acessar o gerenciamento de funcionários.'
        ];
        header('Location: ../views/painel.php');
        exit;
    }
}

function exigir_permissao(string $permissao): void {
    exigir_login();
    if (!tem_permissao($permissao)) {
        $_SESSION['toast'] = [
            'tipo' => 'erro',
            'titulo' => 'Acesso Restrito',
            'mensagem' => 'Você não possui permissão para acessar esta funcionalidade.'
        ];
        header('Location: ../views/painel.php');
        exit;
    }
}

function usuario_logado(): ?array {
    return $_SESSION['usuario'] ?? null;
}

/**
 * Autentica um funcionário utilizando password_verify (Bcrypt)
 */
function autenticar_usuario(string $email, string $senha): array {
    $email = trim(filter_var($email, FILTER_SANITIZE_EMAIL));

    if (empty($email) || empty($senha)) {
        return ['sucesso' => false, 'mensagem' => 'Preencha o e-mail e a senha.'];
    }

    try {
        $db = getDb();
        garantir_colunas_usuarios($db);
        // PDO Prepared Statement para evitar SQL Injection
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            // Regenera id da sessão para prevenir Session Fixation
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }

            $permissoes = [];
            if (!empty($usuario['permissoes'])) {
                $decoded = json_decode($usuario['permissoes'], true);
                if (is_array($decoded)) {
                    $permissoes = $decoded;
                }
            }

            $_SESSION['usuario'] = [
                'id' => (int)$usuario['id'],
                'nome' => $usuario['nome'],
                'email' => $usuario['email'],
                'cargo' => $usuario['cargo'],
                'eh_admin' => (int)($usuario['eh_admin'] ?? 0) === 1,
                'permissoes' => $permissoes,
                'foto' => $usuario['foto'] ?? null,
            ];

            // Registrar log de auditoria
            registrar_log(
                'LOGIN_SUCESSO',
                "Funcionário {$usuario['nome']} ({$usuario['email']}) realizou login com sucesso.",
                (int)$usuario['id'],
                $usuario['nome']
            );

            return ['sucesso' => true, 'mensagem' => 'Login realizado com sucesso!'];
        } else {
            // Log de tentativa de acesso sem sucesso
            registrar_log(
                'LOGIN_FALHA',
                "Tentativa de login com credenciais inválidas para o e-mail: {$email}.",
                null,
                'Tentativa Externa'
            );

            return ['sucesso' => false, 'mensagem' => 'E-mail ou senha incorretos.'];
        }
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao processar login: ' . $e->getMessage()];
    }
}

/**
 * Encerra a sessão do funcionário
 */
function deslogar_usuario(): void {
    if (esta_logado()) {
        $usuario = usuario_logado();
        registrar_log(
            'LOGOUT',
            "Funcionário {$usuario['nome']} encerrou a sessão.",
            $usuario['id'],
            $usuario['nome']
        );
    }

    unset($_SESSION['usuario']);
    // Destrói cookie da sessão se existir
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

// Manipulação direta se requisitado via POST (ex: action=login ou action=logout)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'login') {
        $email = $_POST['email'] ?? '';
        $senha = $_POST['senha'] ?? '';
        $resultado = autenticar_usuario($email, $senha);

        if ($resultado['sucesso']) {
            $_SESSION['toast'] = [
                'tipo' => 'sucesso',
                'titulo' => 'Bem-vindo!',
                'mensagem' => $resultado['mensagem']
            ];
            header('Location: ../views/painel.php');
            exit;
        } else {
            $_SESSION['toast'] = [
                'tipo' => 'erro',
                'titulo' => 'Falha no Login',
                'mensagem' => $resultado['mensagem']
            ];
            header('Location: ../views/login.php');
            exit;
        }
    }

    if ($_POST['action'] === 'logout') {
        deslogar_usuario();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['toast'] = [
            'tipo' => 'info',
            'titulo' => 'Sessão Encerrada',
            'mensagem' => 'Você saiu do sistema com segurança.'
        ];
        header('Location: ../index.php');
        exit;
    }
}
