<?php
$pageTitle = 'Meu Perfil';
$activeMenu = 'perfil';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/usuarios.php';

exigir_login();

$perfil = buscar_usuario_por_id((int)$_SESSION['usuario']['id']);
$catalogoPermissoes = obter_catalogo_permissoes();
$temFoto = !empty($perfil['foto']) && file_exists(__DIR__ . '/../' . $perfil['foto']);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Meu Perfil</h1>
        <p class="text-sm text-slate-500 mt-1">Atualize sua foto, dados cadastrais e senha de acesso.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- CARTÃO DE RESUMO & PERMISSÕES (4 colunas) -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200 p-6 text-center shadow-xs">
                <div class="w-28 h-28 mx-auto rounded-3xl overflow-hidden bg-blue-100 text-blue-700 flex items-center justify-center border-4 border-white shadow-lg mb-4">
                    <?php if ($temFoto): ?>
                        <img src="../<?= htmlspecialchars($perfil['foto']) ?>" alt="Foto de perfil" class="w-full h-full object-cover">
                    <?php else: ?>
                        <span class="text-3xl font-extrabold uppercase"><?= htmlspecialchars(mb_substr($perfil['nome'], 0, 2)) ?></span>
                    <?php endif; ?>
                </div>

                <h2 class="text-lg font-bold text-slate-900"><?= htmlspecialchars($perfil['nome']) ?></h2>
                <p class="text-xs text-blue-600 font-semibold mt-0.5"><?= htmlspecialchars($perfil['cargo']) ?></p>
                <p class="text-xs text-slate-400 mt-1"><?= htmlspecialchars($perfil['email']) ?></p>

                <?php if (!empty($perfil['eh_admin'])): ?>
                    <span class="mt-3 inline-block px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold">
                        Administrador Geral
                    </span>
                <?php endif; ?>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-xs">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Suas Permissões</h3>
                <?php if (!empty($perfil['eh_admin'])): ?>
                    <p class="text-xs text-indigo-700 font-semibold">Você possui acesso administrativo completo ao sistema.</p>
                <?php elseif (empty($perfil['permissoes_lista'])): ?>
                    <p class="text-xs text-slate-500">Nenhuma permissão específica atribuída. Solicite ao Administrador Geral.</p>
                <?php else: ?>
                    <ul class="space-y-2">
                        <?php foreach ($perfil['permissoes_lista'] as $perm): ?>
                            <li class="flex items-center gap-2 text-xs text-slate-700">
                                <i class="fa-solid fa-circle-check text-emerald-500"></i>
                                <span><?= htmlspecialchars($catalogoPermissoes[$perm] ?? $perm) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- FORMULÁRIOS DE EDIÇÃO (8 colunas) -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Dados Pessoais e Upload de Foto -->
            <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xs">
                <h3 class="text-lg font-bold text-slate-900 mb-5 flex items-center gap-2">
                    <i class="fa-regular fa-id-badge text-blue-600"></i>
                    <span>Dados do Perfil &amp; Foto</span>
                </h3>

                <form action="../backend/usuarios.php" method="POST" enctype="multipart/form-data" class="space-y-5">
                    <input type="hidden" name="action" value="atualizar_perfil">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Foto de Perfil (JPG, PNG ou WEBP até 5MB)</label>
                        <input
                            type="file"
                            name="foto"
                            accept="image/jpeg,image/png,image/webp"
                            class="w-full text-xs text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-slate-200 rounded-xl p-2"
                        >
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nome Completo *</label>
                            <input
                                type="text"
                                name="nome"
                                required
                                value="<?= htmlspecialchars($perfil['nome']) ?>"
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">E-mail *</label>
                            <input
                                type="email"
                                name="email"
                                required
                                value="<?= htmlspecialchars($perfil['email']) ?>"
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Cargo / Apresentação</label>
                            <input
                                type="text"
                                name="cargo"
                                value="<?= htmlspecialchars($perfil['cargo']) ?>"
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                            >
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-sm shadow-md shadow-blue-500/20 transition-all">
                            Salvar Dados do Perfil
                        </button>
                    </div>
                </form>
            </div>

            <!-- Alterar Senha -->
            <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xs">
                <h3 class="text-lg font-bold text-slate-900 mb-5 flex items-center gap-2">
                    <i class="fa-solid fa-key text-amber-500"></i>
                    <span>Alterar Senha</span>
                </h3>

                <form action="../backend/usuarios.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="alterar_senha">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Senha Atual *</label>
                        <input
                            type="password"
                            name="senha_atual"
                            required
                            placeholder="Digite sua senha atual"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nova Senha *</label>
                            <input
                                type="password"
                                name="nova_senha"
                                required
                                minlength="6"
                                placeholder="Mínimo 6 caracteres"
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Confirmar Nova Senha *</label>
                            <input
                                type="password"
                                name="confirmar_senha"
                                required
                                minlength="6"
                                placeholder="Repita a nova senha"
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                            >
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-6 py-3 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-sm transition-all">
                            Atualizar Senha
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
