<?php
/**
 * Módulo de Autenticação (backend/auth.php)
 * Gerencia logins de funcionários com hash bcrypt e sessões nativas PHP.
 */

require_once __DIR__ . '/../bd.php';

function esta_logado(): bool {
    return isset($_SESSION['usuario']) && !empty($_SESSION['usuario']['id']);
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
        // PDO Prepared Statement para evitar SQL Injection
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            // Regenera id da sessão para prevenir Session Fixation
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }

            $_SESSION['usuario'] = [
                'id' => (int)$usuario['id'],
                'nome' => $usuario['nome'],
                'email' => $usuario['email'],
                'cargo' => $usuario['cargo'],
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
