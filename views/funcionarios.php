<?php
$pageTitle = 'Gerenciar Funcionários';
$activeMenu = 'funcionarios';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/usuarios.php';

exigir_admin();

$catalogoPermissoes = obter_catalogo_permissoes();
$funcionarios = listar_usuarios();

$editando = null;
if (!empty($_GET['editar'])) {
    $editando = buscar_usuario_por_id((int)$_GET['editar']);
}
$abrirForm = $editando || (isset($_GET['action']) && $_GET['action'] === 'novo');

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Cabeçalho -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-700 mb-2">
                <i class="fa-solid fa-user-shield"></i>
                Administração Geral
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                Funcionários &amp; Permissões
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Cadastre novos colaboradores e defina exatamente o que cada usuário pode acessar no sistema.
            </p>
        </div>

        <button
            type="button"
            onclick="document.getElementById('formFuncionario').classList.toggle('hidden'); window.scrollTo({top: 0, behavior: 'smooth'});"
            class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm rounded-xl shadow-md shadow-blue-500/20 transition-all flex items-center gap-2 self-start sm:self-auto"
        >
            <i class="fa-solid fa-user-plus text-xs"></i>
            <span><?= $editando ? 'Fechar Edição' : 'Novo Funcionário' ?></span>
        </button>
    </div>

    <!-- FORMULÁRIO DE CADASTRO / EDIÇÃO -->
    <div id="formFuncionario" class="<?= $abrirForm ? '' : 'hidden' ?> mb-10 bg-white rounded-3xl border border-blue-200 shadow-xl shadow-blue-500/5 p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-6">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                    <i class="fa-solid <?= $editando ? 'fa-user-pen' : 'fa-user-plus' ?>"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">
                        <?= $editando ? 'Editar Funcionário: ' . htmlspecialchars($editando['nome']) : 'Cadastrar Novo Funcionário' ?>
                    </h2>
                    <p class="text-xs text-slate-500">Defina dados de acesso e permissões granulares</p>
                </div>
            </div>

            <a href="funcionarios.php" class="text-slate-400 hover:text-slate-600 p-2 rounded-lg">
                <i class="fa-solid fa-xmark text-lg"></i>
            </a>
        </div>

        <form action="../backend/usuarios.php" method="POST" class="space-y-6">
            <input type="hidden" name="action" value="<?= $editando ? 'editar_funcionario' : 'criar_funcionario' ?>">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= $editando['id'] ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nome Completo *</label>
                    <input
                        type="text"
                        name="nome"
                        required
                        value="<?= htmlspecialchars($editando['nome'] ?? '') ?>"
                        placeholder="Ex: Fernanda Souza"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">E-mail de Acesso *</label>
                    <input
                        type="email"
                        name="email"
                        required
                        value="<?= htmlspecialchars($editando['email'] ?? '') ?>"
                        placeholder="fernanda@achados.com"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Cargo / Função</label>
                    <input
                        type="text"
                        name="cargo"
                        value="<?= htmlspecialchars($editando['cargo'] ?? 'Atendente') ?>"
                        placeholder="Ex: Atendente de Achados e Perdidos"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        <?= $editando ? 'Nova Senha (deixe vazio para manter)' : 'Senha Inicial *' ?>
                    </label>
                    <input
                        type="password"
                        name="<?= $editando ? 'nova_senha' : 'senha' ?>"
                        <?= $editando ? '' : 'required' ?>
                        minlength="6"
                        placeholder="Mínimo 6 caracteres"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                    >
                </div>
            </div>

            <!-- Permissões -->
            <div class="pt-4 border-t border-slate-100">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Permissões de Uso</h3>
                        <p class="text-xs text-slate-500">Selecione as áreas que este funcionário poderá operar.</p>
                    </div>

                    <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-indigo-50 border border-indigo-200 text-xs font-bold text-indigo-800 cursor-pointer">
                        <input
                            type="checkbox"
                            name="eh_admin"
                            value="1"
                            <?= !empty($editando['eh_admin']) ? 'checked' : '' ?>
                            <?= ($editando && (int)$editando['id'] === 1) ? 'disabled' : '' ?>
                            class="rounded text-indigo-600 focus:ring-indigo-500"
                        >
                        <span>Administrador Geral (acesso total)</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php
                    $permsAtuais = $editando['permissoes_lista'] ?? ['atender_chat'];
                    foreach ($catalogoPermissoes as $chave => $descricao):
                        $checked = in_array($chave, $permsAtuais, true);
                    ?>
                        <label class="flex items-start gap-3 p-3.5 rounded-2xl border border-slate-200 hover:border-blue-300 hover:bg-blue-50/30 cursor-pointer transition-colors">
                            <input
                                type="checkbox"
                                name="permissoes[]"
                                value="<?= htmlspecialchars($chave) ?>"
                                <?= $checked ? 'checked' : '' ?>
                                class="mt-0.5 rounded text-blue-600 focus:ring-blue-500"
                            >
                            <span class="text-xs font-medium text-slate-700 leading-snug"><?= htmlspecialchars($descricao) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="funcionarios.php" class="px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                    Cancelar
                </a>
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-sm shadow-md shadow-blue-500/20 transition-all">
                    <?= $editando ? 'Salvar Alterações' : 'Cadastrar Funcionário' ?>
                </button>
            </div>
        </form>
    </div>

    <!-- LISTA DE FUNCIONÁRIOS -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($funcionarios as $func): ?>
            <?php
            $ehAdminFunc = (int)($func['eh_admin'] ?? 0) === 1;
            $temFoto = !empty($func['foto']) && file_exists(__DIR__ . '/../' . $func['foto']);
            ?>
            <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <?php if ($temFoto): ?>
                                <img src="../<?= htmlspecialchars($func['foto']) ?>" alt="<?= htmlspecialchars($func['nome']) ?>" class="w-12 h-12 rounded-2xl object-cover border border-slate-200">
                            <?php else: ?>
                                <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-700 font-bold flex items-center justify-center text-base uppercase">
                                    <?= htmlspecialchars(mb_substr($func['nome'], 0, 2)) ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 leading-tight"><?= htmlspecialchars($func['nome']) ?></h3>
                                <p class="text-xs text-slate-500"><?= htmlspecialchars($func['cargo']) ?></p>
                            </div>
                        </div>

                        <?php if ($ehAdminFunc): ?>
                            <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold uppercase">
                                Admin Geral
                            </span>
                        <?php else: ?>
                            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[10px] font-bold uppercase">
                                Funcionário
                            </span>
                        <?php endif; ?>
                    </div>

                    <p class="text-xs text-slate-500 mt-3 flex items-center gap-1.5">
                        <i class="fa-regular fa-envelope text-slate-400"></i>
                        <span class="truncate"><?= htmlspecialchars($func['email']) ?></span>
                    </p>

                    <div class="mt-4 pt-4 border-t border-slate-100">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Permissões</span>
                        <?php if ($ehAdminFunc): ?>
                            <span class="inline-block text-xs font-semibold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded-lg">
                                Acesso total ao sistema
                            </span>
                        <?php elseif (empty($func['permissoes_lista'])): ?>
                            <span class="text-xs text-slate-400 italic">Nenhuma permissão atribuída</span>
                        <?php else: ?>
                            <div class="flex flex-wrap gap-1.5">
                                <?php foreach ($func['permissoes_lista'] as $p): ?>
                                    <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 text-[11px] font-medium">
                                        <?= htmlspecialchars($p) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                    <a href="funcionarios.php?editar=<?= $func['id'] ?>" class="px-3 py-1.5 text-xs font-semibold text-blue-600 bg-blue-50 hover:bg-blue-100 rounded-xl transition-colors">
                        <i class="fa-solid fa-pen mr-1"></i> Editar
                    </a>
                    <?php if ((int)$func['id'] !== 1 && (int)$func['id'] !== (int)$usuarioAtual['id']): ?>
                        <form action="../backend/usuarios.php" method="POST" onsubmit="return handleFormSubmitConfirm(event, 'Deseja realmente remover este funcionário?');">
                            <input type="hidden" name="action" value="excluir_funcionario">
                            <input type="hidden" name="id" value="<?= $func['id'] ?>">
                            <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl transition-colors">
                                <i class="fa-solid fa-trash mr-1"></i> Excluir
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
