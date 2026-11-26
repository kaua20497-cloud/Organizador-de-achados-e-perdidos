<?php
$pageTitle = 'Painel do Funcionário';
$activeMenu = 'painel';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/itens.php';
require_once __DIR__ . '/../backend/contatos.php';
require_once __DIR__ . '/../backend/atendimento.php';
require_once __DIR__ . '/../backend/auditoria.php';

// Exige que esteja autenticado
exigir_login();

$stats = obter_estatisticas_itens();
$chatNaoLidas = contar_mensagens_chat_nao_lidas();
$totalNotificacoes = $stats['mensagens_novas'] + $chatNaoLidas;
$itensRecentes = listar_itens(['termo' => '']);
$itensRecentes = array_slice($itensRecentes, 0, 5);
$logsRecentes = listar_logs_auditoria();
$logsRecentes = array_slice($logsRecentes, 0, 6);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Boas-vindas -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                Painel Administrativo
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Olá, <strong class="text-slate-800"><?= htmlspecialchars($usuarioAtual['nome']) ?></strong>! Controle de itens, solicitações e auditorias do setor.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="gerenciar_itens.php?action=novo" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md shadow-blue-500/20 transition-colors flex items-center gap-2">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Novo Item Encontrado</span>
            </a>
            <a href="mensagens.php" class="px-4 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl transition-colors flex items-center gap-2 relative">
                <i class="fa-solid fa-inbox text-slate-400"></i>
                <span>Mensagens &amp; Chat</span>
                <?php if ($totalNotificacoes > 0): ?>
                    <span class="w-5 h-5 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">
                        <?= $totalNotificacoes ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <!-- CARDS DE MÉTRICAS (MOBILE-FIRST GRID) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-8">
        <!-- Card 1: Total Itens -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
            <div>
                <span class="text-xs text-slate-400 font-semibold uppercase tracking-wider block">Total Geral</span>
                <span class="text-2xl font-black text-slate-900"><?= $stats['total'] ?></span>
            </div>
        </div>

        <!-- Card 2: Aguardando Dono -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-clock"></i>
            </div>
            <div>
                <span class="text-xs text-slate-400 font-semibold uppercase tracking-wider block">Aguardando</span>
                <span class="text-2xl font-black text-emerald-600"><?= $stats['aguardando'] ?></span>
            </div>
        </div>

        <!-- Card 3: Devolvidos -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-handshake"></i>
            </div>
            <div>
                <span class="text-xs text-slate-400 font-semibold uppercase tracking-wider block">Devolvidos</span>
                <span class="text-2xl font-black text-purple-600"><?= $stats['devolvidos'] ?></span>
            </div>
        </div>

        <!-- Card 4: Taxa de Resolução -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-percent"></i>
            </div>
            <div>
                <span class="text-xs text-slate-400 font-semibold uppercase tracking-wider block">Taxa Sucesso</span>
                <span class="text-2xl font-black text-amber-600"><?= $stats['taxa_sucesso'] ?>%</span>
            </div>
        </div>
    </div>

    <!-- SEÇÕES DIVIDIDAS: ÚLTIMOS ITENS & LOGS DE AUDITORIA -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Tabela de Itens Recentes (2 colunas) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Itens Recentes no Sistema</h2>
                    <p class="text-xs text-slate-500">Últimos objetos catalogados pela equipe</p>
                </div>
                <a href="gerenciar_itens.php" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                    Ver todos <i class="fa-solid fa-arrow-right text-[10px] ml-1"></i>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-slate-500 font-semibold">
                            <th class="py-3 px-4">Item</th>
                            <th class="py-3 px-4">Categoria</th>
                            <th class="py-3 px-4">Local</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Ação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($itensRecentes as $item): ?>
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3.5 px-4 font-semibold text-slate-800">
                                    <div class="flex items-center gap-2">
                                        <span class="truncate max-w-[160px]"><?= htmlspecialchars($item['titulo']) ?></span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600">
                                    <span class="bg-slate-100 px-2 py-0.5 rounded text-[11px] font-medium"><?= htmlspecialchars($item['categoria']) ?></span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500 truncate max-w-[140px]">
                                    <?= htmlspecialchars($item['local_encontrado']) ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if ($item['status'] === 'aguardando_reivindicacao'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Aguardando</span>
                                    <?php elseif ($item['status'] === 'em_processo'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Em Análise</span>
                                    <?php elseif ($item['status'] === 'devolvido'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">Devolvido</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">Descartado</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a href="gerenciar_itens.php?editar=<?= $item['id'] ?>" class="text-slate-400 hover:text-blue-600 font-semibold p-1">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Preview de Auditoria / Logs (1 coluna) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs flex flex-col">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Logs de Auditoria</h2>
                    <p class="text-xs text-slate-500">Histórico de ações no sistema</p>
                </div>
                <a href="historico.php" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                    Histórico <i class="fa-solid fa-arrow-right text-[10px] ml-1"></i>
                </a>
            </div>

            <div class="p-5 flex-1 space-y-4">
                <?php if (empty($logsRecentes)): ?>
                    <p class="text-xs text-slate-400 text-center py-6">Nenhum log registrado ainda.</p>
                <?php else: ?>
                    <?php foreach ($logsRecentes as $log): ?>
                        <div class="flex items-start gap-3 text-xs border-b border-slate-50 pb-3 last:border-0 last:pb-0">
                            <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0 text-xs">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="font-bold text-slate-800 truncate"><?= htmlspecialchars($log['usuario_nome']) ?></span>
                                    <span class="text-[10px] text-slate-400 shrink-0"><?= date('H:i d/m', strtotime($log['criado_em'])) ?></span>
                                </div>
                                <span class="inline-block mt-0.5 text-[10px] font-semibold text-blue-700 bg-blue-50 px-1.5 py-0.2 rounded">
                                    <?= htmlspecialchars($log['acao']) ?>
                                </span>
                                <p class="text-slate-500 text-[11px] mt-1 leading-snug line-clamp-2">
                                    <?= htmlspecialchars($log['detalhes']) ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="p-4 bg-slate-50 rounded-b-2xl border-t border-slate-100 text-center">
                <a href="historico.php" class="text-xs font-bold text-slate-700 hover:text-blue-600">
                    Ver relatório completo de auditoria
                </a>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
