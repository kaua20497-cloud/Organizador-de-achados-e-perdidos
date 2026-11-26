<?php
$pageTitle = 'Histórico e Auditoria';
$activeMenu = 'historico';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/auditoria.php';

exigir_permissao('ver_historico');

// Filtros
$filtros = [
    'termo' => $_GET['busca'] ?? '',
    'acao' => $_GET['acao'] ?? '',
    'data_inicio' => $_GET['data_inicio'] ?? '',
    'data_fim' => $_GET['data_fim'] ?? '',
];

$logs = listar_logs_auditoria($filtros);
$acoesDisponiveis = listar_acoes_distintas();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Cabeçalho -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-700 mb-2">
                <i class="fa-solid fa-clock-rotate-left"></i>
                Auditoria & Conformidade
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                Histórico Geral de Auditoria
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Registro imutável de todas as alterações, cadastros, devoluções, contatos e logins no sistema.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="text-xs bg-slate-100 border border-slate-200 px-3 py-2 rounded-xl text-slate-600 font-semibold">
                Total de Logs: <strong><?= count($logs) ?></strong>
            </span>
        </div>
    </div>

    <!-- CAIXA DE FILTROS AVANÇADOS -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-xs mb-8">
        <form action="historico.php" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Busca por texto -->
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Buscar por palavra ou autor</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input 
                        type="text" 
                        name="busca" 
                        value="<?= htmlspecialchars($filtros['termo']) ?>" 
                        placeholder="Ex: mochila, admin, devolução..."
                        class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none"
                    >
                </div>
            </div>

            <!-- Filtro de Ação -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Tipo de Ação</label>
                <select name="acao" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                    <option value="">Todas as ações</option>
                    <?php foreach ($acoesDisponiveis as $ac): ?>
                        <option value="<?= htmlspecialchars($ac) ?>" <?= $filtros['acao'] === $ac ? 'selected' : '' ?>><?= htmlspecialchars($ac) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Data Início -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">A partir de</label>
                <input 
                    type="date" 
                    name="data_inicio" 
                    value="<?= htmlspecialchars($filtros['data_inicio']) ?>"
                    class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none"
                >
            </div>

            <!-- Botões -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold transition-colors flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-filter text-[10px]"></i>
                    <span>Filtrar</span>
                </button>
                <?php if (!empty($filtros['termo']) || !empty($filtros['acao']) || !empty($filtros['data_inicio'])): ?>
                    <a href="historico.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition-colors">
                        Limpar
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- TABELA COMPLETA DE AUDITORIA -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <?php if (empty($logs)): ?>
            <div class="p-12 text-center text-slate-400">
                <i class="fa-solid fa-clock-rotate-left text-4xl mb-3"></i>
                <p class="text-sm font-semibold text-slate-600">Nenhum registro de auditoria encontrado.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                            <th class="py-3.5 px-4 w-16">ID</th>
                            <th class="py-3.5 px-4 w-40">Data & Hora</th>
                            <th class="py-3.5 px-4 w-48">Usuário / Responsável</th>
                            <th class="py-3.5 px-4 w-44">Ação</th>
                            <th class="py-3.5 px-4">Descrição Detalhada do Registro</th>
                            <th class="py-3.5 px-4 w-28 text-right">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($logs as $log): ?>
                            <?php
                            // Cores e ícones de acordo com o tipo de ação
                            $acaoBadges = [
                                'CADASTRO_ITEM' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'EDICAO_ITEM' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                'DEVOLUCAO_ITEM' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'EXCLUSAO_ITEM' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'LOGIN_SUCESSO' => 'bg-teal-50 text-teal-700 border-teal-200',
                                'LOGIN_FALHA' => 'bg-red-50 text-red-700 border-red-200',
                                'LOGOUT' => 'bg-slate-100 text-slate-600 border-slate-200',
                                'ENVIO_CONTATO' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'RESPOSTA_MENSAGEM' => 'bg-sky-50 text-sky-700 border-sky-200',
                                'SISTEMA_INICIADO' => 'bg-purple-50 text-purple-700 border-purple-200',
                            ];
                            $badgeClass = $acaoBadges[$log['acao']] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                            ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-400">
                                    #<?= $log['id'] ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                    <div class="font-medium"><?= date('d/m/Y', strtotime($log['criado_em'])) ?></div>
                                    <div class="text-[10px] text-slate-400"><?= date('H:i:s', strtotime($log['criado_em'])) ?></div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-800 flex items-center gap-1.5">
                                        <?php if (!empty($log['usuario_id'])): ?>
                                            <i class="fa-solid fa-user-shield text-blue-600 text-xs"></i>
                                        <?php else: ?>
                                            <i class="fa-solid fa-user text-slate-400 text-xs"></i>
                                        <?php endif; ?>
                                        <span class="truncate max-w-[150px]"><?= htmlspecialchars($log['usuario_nome']) ?></span>
                                    </div>
                                    <div class="text-[10px] text-slate-400">
                                        <?= !empty($log['usuario_id']) ? 'Funcionário #' . $log['usuario_id'] : 'Visitante Público' ?>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md font-mono text-[10px] font-bold border <?= $badgeClass ?>">
                                        <?= htmlspecialchars($log['acao']) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-700 leading-relaxed">
                                    <?= htmlspecialchars($log['detalhes']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono text-[11px] text-slate-400">
                                    <?= htmlspecialchars($log['ip'] ?? '127.0.0.1') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
