<?php
$pageTitle = 'Chat de Atendimento';
$activeMenu = 'chat';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/atendimento.php';

$protocoloAtivo = $_SESSION['chat_protocolo'] ?? null;
$solicitacao = null;
$mensagens = [];

if ($protocoloAtivo) {
    $solicitacao = buscar_solicitacao_por_protocolo($protocoloAtivo);
    if ($solicitacao) {
        $mensagens = listar_mensagens_chat($protocoloAtivo);
    } else {
        unset($_SESSION['chat_protocolo'], $_SESSION['chat_nome']);
        $protocoloAtivo = null;
    }
}

$statusLabels = [
    'aberto' => ['label' => 'Aguardando Atendente', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200'],
    'em_atendimento' => ['label' => 'Em Atendimento', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
    'encontrado' => ['label' => 'Objeto Localizado!', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
    'encerrado' => ['label' => 'Atendimento Encerrado', 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <?php if (!$solicitacao): ?>
        <!-- TELA DE ACESSO / INÍCIO DO CHAT -->
        <div class="text-center max-w-2xl mx-auto mb-8">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700 mb-3">
                <i class="fa-regular fa-comments"></i>
                Atendimento Direto
            </span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">
                Chat de Achados &amp; Perdidos
            </h1>
            <p class="text-sm text-slate-500 mt-2">
                Converse com um funcionário para requisitar seu objeto perdido ou retome um atendimento usando seu código de protocolo.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Iniciar Novo Chat -->
            <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <div class="flex items-center gap-3 mb-5">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center">
                        <i class="fa-solid fa-comment-medical"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Iniciar Novo Chat</h2>
                        <p class="text-xs text-slate-500">Fale diretamente com alguém da equipe</p>
                    </div>
                </div>

                <form action="../backend/atendimento.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="acessar_chat">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Seu Nome *</label>
                        <input type="text" name="nome_solicitante" required placeholder="Ex: João Pedro" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Seu E-mail *</label>
                        <input type="email" name="email_solicitante" required placeholder="joao@exemplo.com" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Qual objeto você procura?</label>
                        <input type="text" name="titulo_objeto" placeholder="Ex: Carteira marrom, fone de ouvido..." class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                    </div>

                    <button type="submit" class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-sm shadow-md shadow-blue-500/20 transition-all">
                        Iniciar Conversa
                    </button>
                </form>

                <div class="mt-4 pt-4 border-t border-slate-100 text-center">
                    <a href="../index.php" class="text-xs text-blue-600 hover:underline font-semibold">
                        Prefere preencher o formulário completo de perda? Clique aqui
                    </a>
                </div>
            </div>

            <!-- Retomar Protocolo Existente -->
            <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <div class="flex items-center gap-3 mb-5">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                        <i class="fa-solid fa-ticket"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Já tenho um Protocolo</h2>
                        <p class="text-xs text-slate-500">Continue uma conversa iniciada anteriormente</p>
                    </div>
                </div>

                <form action="../backend/atendimento.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="acessar_chat">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Código do Protocolo *</label>
                        <input type="text" name="protocolo" required placeholder="Ex: AP-7F3A9C" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm uppercase font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">E-mail Cadastrado *</label>
                        <input type="email" name="email_solicitante" required placeholder="seu.email@exemplo.com" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                    </div>

                    <button type="submit" class="w-full py-3 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-sm transition-all">
                        Acessar Meu Chat
                    </button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <!-- SALA DE CHAT ATIVA -->
        <?php
        $st = $statusLabels[$solicitacao['status']] ?? $statusLabels['aberto'];
        $ultimoId = 0;
        if (!empty($mensagens)) {
            $ultimoId = (int)end($mensagens)['id'];
        }
        ?>
        <div class="bg-white rounded-3xl border border-slate-200 shadow-xl shadow-slate-200/40 overflow-hidden flex flex-col" style="height: 75vh; min-height: 500px;">
            <!-- Cabeçalho do Chat -->
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-headset"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-sm sm:text-base font-bold text-slate-900"><?= htmlspecialchars($solicitacao['titulo_objeto']) ?></h2>
                            <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded-md bg-slate-200 text-slate-700">
                                <?= htmlspecialchars($solicitacao['protocolo']) ?>
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">
                            Solicitante: <strong><?= htmlspecialchars($solicitacao['nome_solicitante']) ?></strong>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span id="chatStatusBadge" class="text-xs font-bold px-3 py-1 rounded-full border <?= $st['badge'] ?>">
                        <?= $st['label'] ?>
                    </span>
                    <form action="../backend/atendimento.php" method="POST" class="inline">
                        <input type="hidden" name="action" value="sair_chat">
                        <button type="submit" title="Sair desta conversa" class="px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-rose-600 bg-white border border-slate-200 rounded-xl transition-colors">
                            Trocar / Sair
                        </button>
                    </form>
                </div>
            </div>

            <!-- Área de Mensagens -->
            <div id="chatMessages" class="flex-1 overflow-y-auto p-6 space-y-4 bg-slate-50/50">
                <?php foreach ($mensagens as $msg): ?>
                    <?php $ehUsuario = $msg['remetente_tipo'] === 'usuario'; ?>
                    <div class="flex <?= $ehUsuario ? 'justify-end' : 'justify-start' ?>">
                        <div class="max-w-[80%] sm:max-w-[70%] rounded-2xl px-4 py-3 shadow-xs <?= $ehUsuario ? 'bg-blue-600 text-white rounded-br-sm' : 'bg-white border border-slate-200 text-slate-800 rounded-bl-sm' ?>">
                            <div class="flex items-center justify-between gap-4 mb-1">
                                <span class="text-[11px] font-bold <?= $ehUsuario ? 'text-blue-100' : 'text-blue-600' ?>">
                                    <?= htmlspecialchars($msg['remetente_nome']) ?>
                                </span>
                                <span class="text-[10px] <?= $ehUsuario ? 'text-blue-200' : 'text-slate-400' ?>">
                                    <?= date('H:i', strtotime($msg['criado_em'])) ?>
                                </span>
                            </div>
                            <p class="text-sm leading-relaxed whitespace-pre-line"><?= htmlspecialchars($msg['mensagem']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Barra de Envio -->
            <form id="chatForm" class="p-4 bg-white border-t border-slate-200 flex items-center gap-3">
                <input
                    type="text"
                    id="chatInput"
                    autocomplete="off"
                    required
                    placeholder="Digite sua mensagem para o atendente..."
                    class="flex-1 px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                >
                <button
                    type="submit"
                    id="chatSendBtn"
                    class="px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-sm shadow-md shadow-blue-500/20 transition-all flex items-center gap-2 shrink-0"
                >
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                    <span class="hidden sm:inline">Enviar</span>
                </button>
            </form>
        </div>

        <script>
            const protocolo = <?= json_encode($solicitacao['protocolo']) ?>;
            let lastMsgId = <?= (int)$ultimoId ?>;
            const chatBox = document.getElementById('chatMessages');
            const chatForm = document.getElementById('chatForm');
            const chatInput = document.getElementById('chatInput');

            function scrollChatToBottom() {
                chatBox.scrollTop = chatBox.scrollHeight;
            }
            scrollChatToBottom();

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            function appendMessage(msg) {
                if (Number(msg.id) <= lastMsgId) return;
                lastMsgId = Number(msg.id);

                const isUser = msg.remetente_tipo === 'usuario';
                const wrapper = document.createElement('div');
                wrapper.className = 'flex ' + (isUser ? 'justify-end' : 'justify-start');

                const hora = (msg.criado_em || '').slice(11, 16) || 'Agora';
                wrapper.innerHTML = `
                    <div class="max-w-[80%] sm:max-w-[70%] rounded-2xl px-4 py-3 shadow-xs ${isUser ? 'bg-blue-600 text-white rounded-br-sm' : 'bg-white border border-slate-200 text-slate-800 rounded-bl-sm'}">
                        <div class="flex items-center justify-between gap-4 mb-1">
                            <span class="text-[11px] font-bold ${isUser ? 'text-blue-100' : 'text-blue-600'}">${escapeHtml(msg.remetente_nome)}</span>
                            <span class="text-[10px] ${isUser ? 'text-blue-200' : 'text-slate-400'}">${escapeHtml(hora)}</span>
                        </div>
                        <p class="text-sm leading-relaxed whitespace-pre-line">${escapeHtml(msg.mensagem)}</p>
                    </div>
                `;
                chatBox.appendChild(wrapper);
                scrollChatToBottom();
            }

            chatForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const texto = chatInput.value.trim();
                if (!texto) return;

                chatInput.value = '';
                const formData = new FormData();
                formData.append('action', 'enviar_chat_msg');
                formData.append('protocolo', protocolo);
                formData.append('mensagem', texto);

                try {
                    const resp = await fetch('../backend/atendimento.php', { method: 'POST', body: formData });
                    const data = await resp.json();
                    if (data.sucesso && data.item) {
                        appendMessage(data.item);
                    } else if (!data.sucesso) {
                        showToast('erro', 'Erro', data.mensagem || 'Não foi possível enviar a mensagem.');
                    }
                } catch (err) {
                    showToast('erro', 'Conexão', 'Falha ao enviar mensagem.');
                }
            });

            // Polling a cada 3.5 segundos para novas respostas do atendente
            setInterval(async () => {
                try {
                    const resp = await fetch(`../backend/atendimento.php?action=buscar_chat_msgs&protocolo=${encodeURIComponent(protocolo)}&after_id=${lastMsgId}`);
                    const data = await resp.json();
                    if (data.sucesso && Array.isArray(data.mensagens)) {
                        data.mensagens.forEach(appendMessage);
                    }
                } catch (err) {
                    // Silencioso em falhas temporárias de rede
                }
            }, 3500);
        </script>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
