<?php
/**
 * Módulo de Gerenciamento de Funcionários e Perfil (backend/usuarios.php)
 * - Administrador Geral: cadastra funcionários, define permissões e gerencia acessos.
 * - Qualquer usuário cadastrado: edita seu próprio perfil, envia foto e altera senha.
 */

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/auth.php';

/**
 * Filtra permissões enviadas contra o catálogo oficial
 */
function filtrar_permissoes(array $entrada): array {
    $validas = array_keys(obter_catalogo_permissoes());
    return array_values(array_intersect($validas, $entrada));
}

/**
 * Lista todos os funcionários (Apenas Admin Geral)
 */
function listar_usuarios(): array {
    if (!eh_admin_geral()) {
        return [];
    }

    $db = getDb();
    garantir_colunas_usuarios($db);

    $stmt = $db->query("SELECT id, nome, email, cargo, eh_admin, permissoes, foto, criado_em FROM usuarios ORDER BY id ASC");
    $lista = $stmt->fetchAll();

    foreach ($lista as &$u) {
        $u['permissoes_lista'] = !empty($u['permissoes']) ? (json_decode($u['permissoes'], true) ?: []) : [];
    }
    return $lista;
}

/**
 * Busca um funcionário por ID (sem senha)
 */
function buscar_usuario_por_id(int $id): ?array {
    if (!esta_logado()) {
        return null;
    }

    $db = getDb();
    garantir_colunas_usuarios($db);

    $stmt = $db->prepare("SELECT id, nome, email, cargo, eh_admin, permissoes, foto, criado_em FROM usuarios WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    if (!$u) {
        return null;
    }
    $u['permissoes_lista'] = !empty($u['permissoes']) ? (json_decode($u['permissoes'], true) ?: []) : [];
    return $u;
}

/**
 * Upload seguro de foto de perfil
 */
function tratar_upload_foto_perfil(?array $arquivo): ?string {
    if (!$arquivo || empty($arquivo['name']) || $arquivo['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $extensoesPermitidas, true)) {
        return null;
    }

    if ($arquivo['size'] > 5 * 1024 * 1024) {
        return null;
    }

    $pasta = __DIR__ . '/../uploads/perfis/';
    if (!is_dir($pasta)) {
        mkdir($pasta, 0755, true);
    }

    $nomeArquivo = 'perfil_' . uniqid() . '_' . time() . '.' . $ext;
    if (move_uploaded_file($arquivo['tmp_name'], $pasta . $nomeArquivo)) {
        return 'uploads/perfis/' . $nomeArquivo;
    }
    return null;
}

/**
 * Cadastra um novo funcionário com permissões (Apenas Admin Geral)
 */
function criar_funcionario(array $dados): array {
    if (!eh_admin_geral()) {
        return ['sucesso' => false, 'mensagem' => 'Apenas o Administrador Geral pode cadastrar funcionários.'];
    }

    $nome = trim($dados['nome'] ?? '');
    $email = trim(filter_var($dados['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $senha = $dados['senha'] ?? '';
    $cargo = trim($dados['cargo'] ?? 'Funcionário');
    $ehAdmin = !empty($dados['eh_admin']) ? 1 : 0;
    $permissoes = filtrar_permissoes($dados['permissoes'] ?? []);

    if (empty($nome) || empty($email) || empty($senha)) {
        return ['sucesso' => false, 'mensagem' => 'Nome, e-mail e senha são obrigatórios.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['sucesso' => false, 'mensagem' => 'Informe um e-mail válido.'];
    }
    if (strlen($senha) < 6) {
        return ['sucesso' => false, 'mensagem' => 'A senha inicial deve ter pelo menos 6 caracteres.'];
    }

    try {
        $db = getDb();
        garantir_colunas_usuarios($db);

        $check = $db->prepare("SELECT id FROM usuarios WHERE email = ? LIMIT 1");
        $check->execute([$email]);
        if ($check->fetch()) {
            return ['sucesso' => false, 'mensagem' => 'Já existe um funcionário cadastrado com este e-mail.'];
        }

        $hash = password_hash($senha, PASSWORD_BCRYPT);
        $permJson = json_encode($permissoes);

        $stmt = $db->prepare("
            INSERT INTO usuarios (nome, email, senha, cargo, eh_admin, permissoes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$nome, $email, $hash, $cargo ?: 'Funcionário', $ehAdmin, $permJson]);

        $admin = usuario_logado();
        registrar_log(
            'CADASTRO_FUNCIONARIO',
            "Admin {$admin['nome']} cadastrou o funcionário {$nome} ({$email}) - Admin: " . ($ehAdmin ? 'Sim' : 'Não') . ".",
            $admin['id'],
            $admin['nome']
        );

        return ['sucesso' => true, 'mensagem' => "Funcionário {$nome} cadastrado com sucesso!"];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao cadastrar funcionário: ' . $e->getMessage()];
    }
}

/**
 * Atualiza dados e permissões de um funcionário (Apenas Admin Geral)
 */
function atualizar_funcionario(int $id, array $dados): array {
    if (!eh_admin_geral()) {
        return ['sucesso' => false, 'mensagem' => 'Apenas o Administrador Geral pode editar funcionários.'];
    }

    $alvo = buscar_usuario_por_id($id);
    if (!$alvo) {
        return ['sucesso' => false, 'mensagem' => 'Funcionário não encontrado.'];
    }

    $nome = trim($dados['nome'] ?? '');
    $email = trim(filter_var($dados['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $cargo = trim($dados['cargo'] ?? 'Funcionário');
    $ehAdmin = ($id === 1) ? 1 : (!empty($dados['eh_admin']) ? 1 : 0);
    $permissoes = filtrar_permissoes($dados['permissoes'] ?? []);
    $novaSenha = $dados['nova_senha'] ?? '';

    if (empty($nome) || empty($email)) {
        return ['sucesso' => false, 'mensagem' => 'Nome e e-mail são obrigatórios.'];
    }

    try {
        $db = getDb();
        garantir_colunas_usuarios($db);

        $check = $db->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ? LIMIT 1");
        $check->execute([$email, $id]);
        if ($check->fetch()) {
            return ['sucesso' => false, 'mensagem' => 'Este e-mail já está em uso por outro funcionário.'];
        }

        $permJson = json_encode($permissoes);

        if (!empty($novaSenha)) {
            if (strlen($novaSenha) < 6) {
                return ['sucesso' => false, 'mensagem' => 'A nova senha deve ter pelo menos 6 caracteres.'];
            }
            $hash = password_hash($novaSenha, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE usuarios SET nome = ?, email = ?, cargo = ?, eh_admin = ?, permissoes = ?, senha = ? WHERE id = ?");
            $stmt->execute([$nome, $email, $cargo ?: 'Funcionário', $ehAdmin, $permJson, $hash, $id]);
        } else {
            $stmt = $db->prepare("UPDATE usuarios SET nome = ?, email = ?, cargo = ?, eh_admin = ?, permissoes = ? WHERE id = ?");
            $stmt->execute([$nome, $email, $cargo ?: 'Funcionário', $ehAdmin, $permJson, $id]);
        }

        // Atualiza a sessão se o admin editou a si mesmo
        $atual = usuario_logado();
        if ($atual && (int)$atual['id'] === $id) {
            $_SESSION['usuario']['nome'] = $nome;
            $_SESSION['usuario']['email'] = $email;
            $_SESSION['usuario']['cargo'] = $cargo ?: 'Funcionário';
            $_SESSION['usuario']['eh_admin'] = ($ehAdmin === 1);
            $_SESSION['usuario']['permissoes'] = $permissoes;
        }

        registrar_log(
            'EDICAO_FUNCIONARIO',
            "Admin {$atual['nome']} atualizou dados/permissões de {$nome} (#{$id}).",
            $atual['id'],
            $atual['nome']
        );

        return ['sucesso' => true, 'mensagem' => 'Dados e permissões atualizados com sucesso!'];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao atualizar funcionário: ' . $e->getMessage()];
    }
}

/**
 * Exclui um funcionário (Apenas Admin Geral; protege id=1 e próprio usuário)
 */
function excluir_funcionario(int $id): array {
    if (!eh_admin_geral()) {
        return ['sucesso' => false, 'mensagem' => 'Apenas o Administrador Geral pode excluir funcionários.'];
    }

    $atual = usuario_logado();
    if ($id === 1 || ($atual && (int)$atual['id'] === $id)) {
        return ['sucesso' => false, 'mensagem' => 'Não é possível excluir o Administrador principal ou sua própria conta.'];
    }

    $alvo = buscar_usuario_por_id($id);
    if (!$alvo) {
        return ['sucesso' => false, 'mensagem' => 'Funcionário não encontrado.'];
    }

    try {
        $db = getDb();
        $stmt = $db->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);

        registrar_log(
            'EXCLUSAO_FUNCIONARIO',
            "Admin {$atual['nome']} excluiu o funcionário {$alvo['nome']} (#{$id}).",
            $atual['id'],
            $atual['nome']
        );

        return ['sucesso' => true, 'mensagem' => 'Funcionário removido com sucesso!'];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao excluir funcionário: ' . $e->getMessage()];
    }
}

/**
 * Atualiza o próprio perfil do usuário logado (nome, e-mail, cargo e foto)
 */
function atualizar_meu_perfil(array $dados, ?array $arquivoFoto = null): array {
    if (!esta_logado()) {
        return ['sucesso' => false, 'mensagem' => 'Faça login para editar seu perfil.'];
    }

    $atual = usuario_logado();
    $id = (int)$atual['id'];
    $nome = trim($dados['nome'] ?? '');
    $email = trim(filter_var($dados['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $cargo = trim($dados['cargo'] ?? $atual['cargo']);

    if (empty($nome) || empty($email)) {
        return ['sucesso' => false, 'mensagem' => 'Nome e e-mail são obrigatórios.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['sucesso' => false, 'mensagem' => 'Informe um e-mail válido.'];
    }

    try {
        $db = getDb();
        garantir_colunas_usuarios($db);

        $check = $db->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ? LIMIT 1");
        $check->execute([$email, $id]);
        if ($check->fetch()) {
            return ['sucesso' => false, 'mensagem' => 'Este e-mail já está sendo utilizado por outro usuário.'];
        }

        $fotoNova = tratar_upload_foto_perfil($arquivoFoto);
        $fotoFinal = $fotoNova ?: ($atual['foto'] ?? null);

        if (!empty($arquivoFoto['name']) && !$fotoNova) {
            return ['sucesso' => false, 'mensagem' => 'Formato de imagem inválido ou arquivo maior que 5MB. Use JPG, PNG ou WEBP.'];
        }

        $stmt = $db->prepare("UPDATE usuarios SET nome = ?, email = ?, cargo = ?, foto = ? WHERE id = ?");
        $stmt->execute([$nome, $email, $cargo ?: $atual['cargo'], $fotoFinal, $id]);

        $_SESSION['usuario']['nome'] = $nome;
        $_SESSION['usuario']['email'] = $email;
        $_SESSION['usuario']['cargo'] = $cargo ?: $atual['cargo'];
        $_SESSION['usuario']['foto'] = $fotoFinal;

        registrar_log(
            'EDICAO_PERFIL',
            "Usuário {$nome} (#{$id}) atualizou os dados do próprio perfil.",
            $id,
            $nome
        );

        return ['sucesso' => true, 'mensagem' => 'Perfil atualizado com sucesso!'];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao atualizar perfil: ' . $e->getMessage()];
    }
}

/**
 * Altera a senha do usuário logado
 */
function alterar_minha_senha(string $senhaAtual, string $novaSenha, string $confirmarSenha): array {
    if (!esta_logado()) {
        return ['sucesso' => false, 'mensagem' => 'Faça login para alterar sua senha.'];
    }

    if (empty($senhaAtual) || empty($novaSenha) || empty($confirmarSenha)) {
        return ['sucesso' => false, 'mensagem' => 'Preencha todos os campos de senha.'];
    }
    if (strlen($novaSenha) < 6) {
        return ['sucesso' => false, 'mensagem' => 'A nova senha deve ter pelo menos 6 caracteres.'];
    }
    if ($novaSenha !== $confirmarSenha) {
        return ['sucesso' => false, 'mensagem' => 'A confirmação de senha não confere.'];
    }

    $atual = usuario_logado();
    $id = (int)$atual['id'];

    try {
        $db = getDb();
        $stmt = $db->prepare("SELECT senha FROM usuarios WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($senhaAtual, $row['senha'])) {
            return ['sucesso' => false, 'mensagem' => 'A senha atual informada está incorreta.'];
        }

        $hash = password_hash($novaSenha, PASSWORD_BCRYPT);
        $db->prepare("UPDATE usuarios SET senha = ? WHERE id = ?")->execute([$hash, $id]);

        registrar_log(
            'ALTERACAO_SENHA',
            "Usuário {$atual['nome']} (#{$id}) alterou sua própria senha.",
            $id,
            $atual['nome']
        );

        return ['sucesso' => true, 'mensagem' => 'Senha alterada com sucesso!'];
    } catch (Exception $e) {
        return ['sucesso' => false, 'mensagem' => 'Erro ao alterar senha: ' . $e->getMessage()];
    }
}

// =========================================================
// TRATAMENTO DE REQUISIÇÕES POST
// =========================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'criar_funcionario') {
        $res = criar_funcionario($_POST);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Funcionário Cadastrado' : 'Erro',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/funcionarios.php');
        exit;
    }

    if ($action === 'editar_funcionario') {
        $id = (int)($_POST['id'] ?? 0);
        $res = atualizar_funcionario($id, $_POST);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Funcionário Atualizado' : 'Erro',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/funcionarios.php');
        exit;
    }

    if ($action === 'excluir_funcionario') {
        $id = (int)($_POST['id'] ?? 0);
        $res = excluir_funcionario($id);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Funcionário Removido' : 'Erro',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/funcionarios.php');
        exit;
    }

    if ($action === 'atualizar_perfil') {
        $res = atualizar_meu_perfil($_POST, $_FILES['foto'] ?? null);
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Perfil Atualizado' : 'Erro',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/perfil.php');
        exit;
    }

    if ($action === 'alterar_senha') {
        $res = alterar_minha_senha(
            $_POST['senha_atual'] ?? '',
            $_POST['nova_senha'] ?? '',
            $_POST['confirmar_senha'] ?? ''
        );
        $_SESSION['toast'] = [
            'tipo' => $res['sucesso'] ? 'sucesso' : 'erro',
            'titulo' => $res['sucesso'] ? 'Senha Alterada' : 'Erro',
            'mensagem' => $res['mensagem']
        ];
        header('Location: ../views/perfil.php');
        exit;
    }
}
