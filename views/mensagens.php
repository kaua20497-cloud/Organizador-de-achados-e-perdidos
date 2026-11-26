<?php
$pageTitle = 'Mensagens de Perdedores';
$activeMenu = 'mensagens';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/contatos.php';

exigir_login();

$filtroStatus = $_GET['status'] ?? null;
$mensagens = listar_mensagens($filtroStatus);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Cabeçalho -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                Mensagens de Contato & Reivindicações
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Atendimento direto aos perdedores de objetos que entraram em contato sem precisar de login.
            </p>
        </div>

        <!-- Filtros de Status -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2 sm:pb-0">
            <a href="mensagens.php" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= empty($filtroStatus) ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-700 hover:bg-slate-300' ?>">
                Todas
            </a>
            <a href="mensagens.php?status=nova" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= $filtroStatus === 'nova' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' ?>">
                Novas
            </a>
            <a href="mensagens.php?status=em_analise" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= $filtroStatus === 'em_analise' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' ?>">
                Em Análise
            </a>
            <a href="mensagens.php?status=respondida" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= $filtroStatus === 'respondida' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?>">
                Respondidas
            </a>
        </div>
    </div>

    <!-- LISTA DE MENSAGENS -->
    <?php if (empty($mensagens)): ?>
        <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center text-slate-400">
            <i class="fa-regular fa-comments text-4xl mb-3 text-slate-300"></i>
            <h3 class="text-base font-bold text-slate-800">Nenhuma mensagem no momento</h3>
            <p class="text-xs text-slate-500 mt-1">Todas as reivindicações de visitantes estão em dia.</p>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($mensagens as $msg): ?>
                <?php
                $statusBadges = [
                    'nova' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'em_analise' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'respondida' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'finalizada' => 'bg-slate-100 text-slate-600 border-slate-200'
                ];
                $badge = $statusBadges[$msg['status']] ?? 'bg-slate-100 text-slate-600 border-slate-200';
                ?>
                <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-xs hover:shadow-md transition-shadow">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 font-bold flex items-center justify-center shrink-0 uppercase text-sm">
                                <?= substr($msg['nome_contato'], 0, 2) ?>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900"><?= htmlspecialchars($msg['nome_contato']) ?></h3>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                    <span class="flex items-center gap-1">
                                        <i class="fa-regular fa-envelope text-slate-400"></i>
                                        <a href="mailto:<?= htmlspecialchars($msg['email_contato']) ?>" class="hover:text-blue-600"><?= htmlspecialchars($msg['email_contato']) ?></a>
                                    </span>
                                    <?php if (!empty($msg['telefone_contato'])): ?>
                                        <span class="flex items-center gap-1">
                                            <i class="fa-solid fa-phone text-slate-400"></i>
                                            <?= htmlspecialchars($msg['telefone_contato']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <span class="text-xs font-bold px-2.5 py-1 rounded-full border <?= $badge ?> uppercase text-[10px]">
                                <?= htmlspecialchars($msg['status']) ?>
                            </span>
                            <span class="text-xs text-slate-400 font-medium">
                                <?= date('d/m/Y H:i', strtotime($msg['criado_em'])) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Objeto Referenciado -->
                    <?php if (!empty($msg['item_id'])): ?>
                        <div class="mt-3 inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-blue-50 text-blue-800 text-xs font-semibold">
                            <i class="fa-solid fa-tag"></i>
                            <span>Item Vinculado: #<?= $msg['item_id'] ?> - <?= htmlspecialchars($msg['item_titulo'] ?? 'Item') ?> (<?= htmlspecialchars($msg['item_categoria'] ?? '') ?>)</span>
                            <a href="item_detalhes.php?id=<?= $msg['item_id'] ?>" target="_blank" class="underline ml-1">Ver item</a>
                        </div>
                    <?php endif; ?>

                    <!-- Mensagem do Visitante -->
                    <div class="mt-4 bg-slate-50 p-4 rounded-2xl border border-slate-100 text-sm text-slate-700 leading-relaxed">
                        <?= nl2br(htmlspecialchars($msg['mensagem'])) ?>
                    </div>

                    <!-- Resposta Registrada pelo Funcionário -->
                    <?php if (!empty($msg['resposta_funcionario'])): ?>
                        <div class="mt-4 bg-emerald-50/70 p-4 rounded-2xl border border-emerald-100 text-xs text-emerald-950">
                            <div class="flex items-center justify-between mb-1 text-emerald-800 font-bold">
                                <span><i class="fa-solid fa-reply mr-1"></i> Resposta do Setor (<?= htmlspecialchars($msg['respondido_por_nome'] ?? 'Funcionário') ?>):</span>
                                <span class="text-[10px] text-emerald-600"><?= !empty($msg['respondido_em']) ? date('d/m/Y H:i', strtotime($msg['respondido_em'])) : '' ?></span>
                            </div>
                            <p class="leading-relaxed"><?= nl2br(htmlspecialchars($msg['resposta_funcionario'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- Formulário de Resposta / Ação -->
                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-end">
                        <button 
                            onclick="document.getElementById('replyBox_<?= $msg['id'] ?>').classList.toggle('hidden');" 
                            class="px-4 py-2 text-xs font-semibold text-blue-600 bg-blue-50 hover:bg-blue-100 rounded-xl transition-colors flex items-center gap-1.5"
                        >
                            <i class="fa-solid fa-reply"></i>
                            <span><?= !empty($msg['resposta_funcionario']) ? 'Editar Resposta' : 'Responder ao Solicitante' ?></span>
                        </button>
                    </div>

                    <!-- Caixa expansível de Resposta -->
                    <div id="replyBox_<?= $msg['id'] ?>" class="hidden mt-4 pt-4 border-t border-slate-100">
                        <form action="../backend/contatos.php" method="POST" class="space-y-3">
                            <input type="hidden" name="action" value="responder_mensagem">
                            <input type="hidden" name="id" value="<?= $msg['id'] ?>">

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                                    Texto da Resposta ou Instruções para o Perdedor:
                                </label>
                                <textarea 
                                    name="resposta" 
                                    rows="3" 
                                    required 
                                    placeholder="Ex: Seu item foi localizado! Favor comparecer à sala 12 com documento de identificação para retirada..."
                                    class="w-full p-3 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-2 focus:ring-blue-500 outline-none"
                                ><?= htmlspecialchars($msg['resposta_funcionario'] ?? '') ?></textarea>
                            </div>

                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <label class="text-xs text-slate-600 font-semibold">Alterar status para:</label>
                                    <select name="status" class="px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 text-slate-700 bg-white">
                                        <option value="respondida" <?= $msg['status'] === 'respondida' ? 'selected' : '' ?>>Respondida</option>
                                        <option value="em_analise" <?= $msg['status'] === 'em_analise' ? 'selected' : '' ?>>Em Análise</option>
                                        <option value="finalizada" <?= $msg['status'] === 'finalizada' ? 'selected' : '' ?>>Finalizada</option>
                                    </select>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button 
                                        type="button" 
                                        onclick="document.getElementById('replyBox_<?= $msg['id'] ?>').classList.add('hidden');" 
                                        class="px-3 py-1.5 text-xs text-slate-500 hover:bg-slate-100 rounded-lg"
                                    >
                                        Cancelar
                                    </button>
                                    <button 
                                        type="submit" 
                                        class="px-4 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm"
                                    >
                                        Gravar Resposta
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
