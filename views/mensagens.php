<?php
$pageTitle = 'Atendimento & Chat';
$activeMenu = 'mensagens';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/atendimento.php';
require_once __DIR__ . '/../backend/contatos.php';

exigir_permissao('atender_chat');

$filtroStatus = $_GET['status'] ?? null;
$protocoloSelecionado = strtoupper(trim($_GET['protocolo'] ?? ''));

$solicitacoes = listar_solicitacoes_perda($filtroStatus);
$conversaAtiva = null;
$mensagensChat = [];

if (!empty($protocoloSelecionado)) {
    $conversaAtiva = buscar_solicitacao_por_protocolo($protocoloSelecionado);
    if ($conversaAtiva) {
        $mensagensChat = listar_mensagens_chat($protocoloSelecionado);
    }
} elseif (!empty($solicitacoes)) {
    $conversaAtiva = $solicitacoes[0];
    $protocoloSelecionado = $conversaAtiva['protocolo'];
    $mensagensChat = listar_mensagens_chat($protocoloSelecionado);
}

$mensagensLegadas = listar_mensagens();

$statusBadges = [
    'aberto' => ['label' => 'Aberto', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200'],
    'em_atendimento' => ['label' => 'Em Atendimento', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
    'encontrado' => ['label' => 'Encontrado', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
    'encerrado' => ['label' => 'Encerrado', 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Cabeçalho -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                Atendimento de Objetos Perdidos &amp; Chat
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Consulte os objetos perdidos cadastrados pelos usuários e converse em tempo real para validar a devolução.
            </p>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto pb-2 sm:pb-0">
            <a href="mensagens.php" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= empty($filtroStatus) ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-700 hover:bg-slate-300' ?>">
                Todos
            </a>
            <a href="mensagens.php?status=aberto" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= $filtroStatus === 'aberto' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' ?>">
                Abertos
            </a>
            <a href="mensagens.php?status=em_atendimento" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= $filtroStatus === 'em_atendimento' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' ?>">
                Em Atendimento
            </a>
            <a href="mensagens.php?status=encontrado" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= $filtroStatus === 'encontrado' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?>">
                Encontrados
            </a>
        </div>
    </div>

    <!-- PAINEL DE CHAT (LISTA LATERAL + CONVERSA) -->
    <?php if (empty($solicitacoes)): ?>
        <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center text-slate-400">
            <i class="fa-regular fa-comments text-4xl mb-3 text-slate-300"></i>
            <h3 class="text-base font-bold text-slate-800">Nenhum atendimento registrado</h3>
            <p class="text-xs text-slate-500 mt-1">Quando um usuário cadastrar um objeto perdido ou abrir o chat, ele aparecerá aqui.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Lista de Solicitações / Chats (4 colunas) -->
            <div class="lg:col-span-4 bg-white rounded-3xl border border-slate-200 overflow-hidden flex flex-col" style="max-height: 75vh;">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50 font-bold text-xs uppercase tracking-wider text-slate-500">
                    Solicitações (<?= count($solicitacoes) ?>)
                </div>
                <div class="divide-y divide-slate-100 overflow-y-auto flex-1">
                    <?php foreach ($solicitacoes as $sol): ?>
                        <?php
                        $ativa = $conversaAtiva && $conversaAtiva['protocolo'] === $sol['protocolo'];
                        $st = $statusBadges[$sol['status']] ?? $statusBadges['aberto'];
                        ?>
                        <a href="mensagens.php?protocolo=<?= urlencode($sol['protocolo']) ?><?= $filtroStatus ? '&status=' . urlencode($filtroStatus) : '' ?>"
                           class="block p-4 transition-colors <?= $ativa ? 'bg-blue-50/80 border-l-4 border-blue-600' : 'hover:bg-slate-50' ?>">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-[11px] font-mono font-bold text-slate-500"><?= htmlspecialchars($sol['protocolo']) ?></span>
                                <div class="flex items-center gap-1.5">
                                    <?php if ((int)$sol['nao_lidas'] > 0): ?>
                                        <span class="px-1.5 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-bold">
                                            <?= (int)$sol['nao_lidas'] ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full border <?= $st['badge'] ?>">
                                        <?= $st['label'] ?>
                                    </span>
                                </div>
                            </div>
                            <h4 class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($sol['titulo_objeto']) ?></h4>
                            <p class="text-xs text-slate-500 truncate mt-0.5"><?= htmlspecialchars($sol['nome_solicitante']) ?> • <?= htmlspecialchars($sol['categoria']) ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Área da Conversa Ativa (8 colunas) -->
            <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden flex flex-col" style="height: 75vh; min-height: 520px;">
                <?php if ($conversaAtiva): ?>
                    <?php
                    $ultimoId = !empty($mensagensChat) ? (int)end($mensagensChat)['id'] : 0;
                    ?>
                    <!-- Header da Conversa -->
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900"><?= htmlspecialchars($conversaAtiva['titulo_objeto']) ?></h3>
                                <span class="text-xs font-mono font-bold px-2 py-0.5 rounded-md bg-slate-200 text-slate-700"><?= htmlspecialchars($conversaAtiva['protocolo']) ?></span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">
                                <strong><?= htmlspecialchars($conversaAtiva['nome_solicitante']) ?></strong> •
                                <?= htmlspecialchars($conversaAtiva['email_solicitante']) ?>
                                <?= !empty($conversaAtiva['telefone_solicitante']) ? ' • ' . htmlspecialchars($conversaAtiva['telefone_solicitante']) : '' ?>
                            </p>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                Local provável: <?= htmlspecialchars($conversaAtiva['local_provavel']) ?> • Data: <?= date('d/m/Y', strtotime($conversaAtiva['data_perda'])) ?>
                            </p>
                        </div>

                        <form action="../backend/atendimento.php" method="POST" class="flex items-center gap-2">
                            <input type="hidden" name="action" value="atualizar_status_perda">
                            <input type="hidden" name="protocolo" value="<?= htmlspecialchars($conversaAtiva['protocolo']) ?>">
                            <select name="status" onchange="this.form.submit()" class="px-3 py-1.5 text-xs font-semibold rounded-xl border border-slate-200 bg-white text-slate-700">
                                <option value="aberto" <?= $conversaAtiva['status'] === 'aberto' ? 'selected' : '' ?>>Aberto</option>
                                <option value="em_atendimento" <?= $conversaAtiva['status'] === 'em_atendimento' ? 'selected' : '' ?>>Em Atendimento</option>
                                <option value="encontrado" <?= $conversaAtiva['status'] === 'encontrado' ? 'selected' : '' ?>>Objeto Encontrado</option>
                                <option value="encerrado" <?= $conversaAtiva['status'] === 'encerrado' ? 'selected' : '' ?>>Encerrado</option>
                            </select>
                        </form>
                    </div>

                    <!-- Mensagens -->
                    <div id="staffChatMessages" class="flex-1 overflow-y-auto p-6 space-y-4 bg-slate-50/40">
                        <?php foreach ($mensagensChat as $msg): ?>
                            <?php $ehFuncionario = $msg['remetente_tipo'] === 'funcionario'; ?>
                            <div class="flex <?= $ehFuncionario ? 'justify-end' : 'justify-start' ?>">
                                <div class="max-w-[80%] rounded-2xl px-4 py-3 shadow-xs <?= $ehFuncionario ? 'bg-blue-600 text-white rounded-br-sm' : 'bg-white border border-slate-200 text-slate-800 rounded-bl-sm' ?>">
                                    <div class="flex items-center justify-between gap-4 mb-1">
                                        <span class="text-[11px] font-bold <?= $ehFuncionario ? 'text-blue-100' : 'text-blue-600' ?>">
                                            <?= htmlspecialchars($msg['remetente_nome']) ?>
                                        </span>
                                        <span class="text-[10px] <?= $ehFuncionario ? 'text-blue-200' : 'text-slate-400' ?>">
                                            <?= date('d/m H:i', strtotime($msg['criado_em'])) ?>
                                        </span>
                                    </div>
                                    <p class="text-sm leading-relaxed whitespace-pre-line"><?= htmlspecialchars($msg['mensagem']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Envio de Resposta -->
                    <form id="staffChatForm" class="p-4 bg-white border-t border-slate-200 flex items-center gap-3">
                        <input
                            type="text"
                            id="staffChatInput"
                            autocomplete="off"
                            required
                            placeholder="Responder ao solicitante..."
                            class="flex-1 px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                        <button
                            type="submit"
                            class="px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-sm shadow-md shadow-blue-500/20 transition-all flex items-center gap-2 shrink-0"
                        >
                            <i class="fa-solid fa-paper-plane text-xs"></i>
                            <span>Enviar</span>
                        </button>
                    </form>

                    <script>
                        const staffProtocolo = <?= json_encode($conversaAtiva['protocolo']) ?>;
                        let staffLastId = <?= (int)$ultimoId ?>;
                        const staffBox = document.getElementById('staffChatMessages');
                        const staffForm = document.getElementById('staffChatForm');
                        const staffInput = document.getElementById('staffChatInput');

                        function scrollStaffBottom() {
                            staffBox.scrollTop = staffBox.scrollHeight;
                        }
                        scrollStaffBottom();

                        function esc(t) {
                            const d = document.createElement('div');
                            d.textContent = t;
                            return d.innerHTML;
                        }

                        function appendStaffMsg(msg) {
                            if (Number(msg.id) <= staffLastId) return;
                            staffLastId = Number(msg.id);

                            const isStaff = msg.remetente_tipo === 'funcionario';
                            const wrap = document.createElement('div');
                            wrap.className = 'flex ' + (isStaff ? 'justify-end' : 'justify-start');
                            const hora = (msg.criado_em || '').slice(11, 16) || 'Agora';

                            wrap.innerHTML = `
                                <div class="max-w-[80%] rounded-2xl px-4 py-3 shadow-xs ${isStaff ? 'bg-blue-600 text-white rounded-br-sm' : 'bg-white border border-slate-200 text-slate-800 rounded-bl-sm'}">
                                    <div class="flex items-center justify-between gap-4 mb-1">
                                        <span class="text-[11px] font-bold ${isStaff ? 'text-blue-100' : 'text-blue-600'}">${esc(msg.remetente_nome)}</span>
                                        <span class="text-[10px] ${isStaff ? 'text-blue-200' : 'text-slate-400'}">${esc(hora)}</span>
                                    </div>
                                    <p class="text-sm leading-relaxed whitespace-pre-line">${esc(msg.mensagem)}</p>
                                </div>
                            `;
                            staffBox.appendChild(wrap);
                            scrollStaffBottom();
                        }

                        staffForm.addEventListener('submit', async (e) => {
                            e.preventDefault();
                            const texto = staffInput.value.trim();
                            if (!texto) return;

                            staffInput.value = '';
                            const fd = new FormData();
                            fd.append('action', 'enviar_chat_msg');
                            fd.append('protocolo', staffProtocolo);
                            fd.append('mensagem', texto);

                            try {
                                const res = await fetch('../backend/atendimento.php', { method: 'POST', body: fd });
                                const data = await res.json();
                                if (data.sucesso && data.item) {
                                    appendStaffMsg(data.item);
                                }
                            } catch (err) {
                                showToast('erro', 'Erro', 'Falha ao enviar resposta.');
                            }
                        });

                        setInterval(async () => {
                            try {
                                const res = await fetch(`../backend/atendimento.php?action=buscar_chat_msgs&protocolo=${encodeURIComponent(staffProtocolo)}&after_id=${staffLastId}`);
                                const data = await res.json();
                                if (data.sucesso && Array.isArray(data.mensagens)) {
                                    data.mensagens.forEach(appendStaffMsg);
                                }
                            } catch (err) {}
                        }, 3500);
                    </script>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- HISTÓRICO DE MENSAGENS LEGADAS (SE HOUVER) -->
    <?php if (!empty($mensagensLegadas)): ?>
        <div class="mt-10">
            <h2 class="text-lg font-bold text-slate-800 mb-4">Mensagens de Contato Anteriores</h2>
            <div class="space-y-3">
                <?php foreach ($mensagensLegadas as $msg): ?>
                    <div class="bg-white rounded-2xl border border-slate-200 p-5">
                        <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                            <strong class="text-sm text-slate-900"><?= htmlspecialchars($msg['nome_contato']) ?> (<?= htmlspecialchars($msg['email_contato']) ?>)</strong>
                            <span><?= date('d/m/Y H:i', strtotime($msg['criado_em'])) ?></span>
                        </div>
                        <p class="text-sm text-slate-700"><?= nl2br(htmlspecialchars($msg['mensagem'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
