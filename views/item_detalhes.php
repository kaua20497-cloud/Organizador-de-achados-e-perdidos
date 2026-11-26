<?php
$pageTitle = 'Detalhes do Objeto';
$activeMenu = 'catalogo';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/itens.php';

exigir_login();

$id = (int)($_GET['id'] ?? 0);
$item = buscar_item_por_id($id);

if (!$item) {
    $_SESSION['toast'] = [
        'tipo' => 'erro',
        'titulo' => 'Item não encontrado',
        'mensagem' => 'O objeto solicitado não consta em nossa base de dados.'
    ];
    header('Location: gerenciar_itens.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';

$statusConfig = [
    'aguardando_reivindicacao' => [
        'label' => 'Aguardando Reivindicação',
        'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'icon' => 'fa-solid fa-circle-check',
        'desc' => 'Este objeto está guardado com segurança em nossa central aguardando o comparecimento do proprietário.'
    ],
    'em_processo' => [
        'label' => 'Em Análise / Verificação',
        'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
        'icon' => 'fa-solid fa-hourglass-half',
        'desc' => 'Há um processo de conferência ou solicitação em andamento para este item.'
    ],
    'devolvido' => [
        'label' => 'Devolvido ao Proprietário',
        'badge' => 'bg-slate-100 text-slate-600 border-slate-200',
        'icon' => 'fa-solid fa-handshake',
        'desc' => 'Este item já foi retirado e entregue ao seu legítimo dono mediante comprovação.'
    ],
    'doado_descartado' => [
        'label' => 'Doado / Descartado',
        'badge' => 'bg-purple-50 text-purple-700 border-purple-200',
        'icon' => 'fa-solid fa-box-archive',
        'desc' => 'Item cujo prazo legal de guarda expirou.'
    ]
];
$status = $statusConfig[$item['status']] ?? $statusConfig['aguardando_reivindicacao'];
?>

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Breadcrumb de Navegação -->
    <div class="flex items-center gap-2 text-xs text-slate-500 mb-6">
        <a href="painel.php" class="hover:text-blue-600 transition-colors">Painel</a>
        <i class="fa-solid fa-chevron-right text-[10px]"></i>
        <a href="gerenciar_itens.php" class="hover:text-blue-600 transition-colors">Gerenciar Itens</a>
        <i class="fa-solid fa-chevron-right text-[10px]"></i>
        <span class="font-bold text-slate-800 truncate"><?= htmlspecialchars($item['titulo']) ?></span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Coluna da Foto e Detalhes do Objeto (7 colunas) -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-xs">
                <!-- Foto Grande ou Ilustração -->
                <div class="h-72 sm:h-96 bg-slate-100 relative flex items-center justify-center overflow-hidden">
                    <?php if (!empty($item['foto']) && file_exists(__DIR__ . '/../' . $item['foto'])): ?>
                        <img src="../<?= htmlspecialchars($item['foto']) ?>" alt="<?= htmlspecialchars($item['titulo']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="text-center p-8 text-slate-400">
                            <i class="fa-solid fa-box-open text-6xl mb-3 text-slate-300"></i>
                            <p class="text-xs uppercase tracking-wider font-bold">Sem fotografia anexada</p>
                        </div>
                    <?php endif; ?>

                    <span class="absolute top-4 left-4 bg-white/95 backdrop-blur px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 shadow-md">
                        <?= htmlspecialchars($item['categoria']) ?>
                    </span>
                </div>

                <!-- Informações do Item -->
                <div class="p-6 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1 rounded-lg border <?= $status['badge'] ?>">
                            <i class="<?= $status['icon'] ?>"></i>
                            <?= $status['label'] ?>
                        </span>
                        <span class="text-xs text-slate-400 font-mono">ID: #<?= $item['id'] ?></span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        <?= htmlspecialchars($item['titulo']) ?>
                    </h1>

                    <div class="mt-6 p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs text-slate-600 leading-relaxed">
                        <?= $status['desc'] ?>
                    </div>

                    <div class="mt-6">
                        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Descrição dos Detalhes</h3>
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line bg-white border border-slate-100 rounded-2xl p-4">
                            <?= nl2br(htmlspecialchars($item['descricao'])) ?>
                        </p>
                    </div>

                    <!-- Dados de Local e Data -->
                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 pt-6 border-t border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-location-dot"></i>
                            </div>
                            <div>
                                <span class="block text-[11px] text-slate-400 font-bold uppercase">Local Encontrado</span>
                                <span class="text-xs font-semibold text-slate-800"><?= htmlspecialchars($item['local_encontrado']) ?></span>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-calendar-check"></i>
                            </div>
                            <div>
                                <span class="block text-[11px] text-slate-400 font-bold uppercase">Data do Registro</span>
                                <span class="text-xs font-semibold text-slate-800"><?= date('d/m/Y', strtotime($item['data_encontrado'])) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Coluna de Contato / Reivindicação pelo Perdedor (5 colunas) -->
        <div class="lg:col-span-5">
            <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xs sticky top-24">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-blue-500/20">
                        <i class="fa-regular fa-comment-dots"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 leading-tight">Este objeto é seu?</h2>
                        <span class="text-xs text-emerald-600 font-semibold">Sem login necessário</span>
                    </div>
                </div>

                <p class="text-xs text-slate-500 mb-6 leading-relaxed">
                    Envie uma mensagem para a nossa equipe. Informe detalhes específicos que comprovem a sua posse (ex: cor interna, marcas, número de série ou conteúdo).
                </p>

                <?php if ($item['status'] === 'devolvido'): ?>
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                        <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>
                        Este item já foi marcado como devolvido. Caso considere um equívoco, preencha o formulário para averiguação.
                    </div>
                <?php endif; ?>

                <form action="../backend/contatos.php" method="POST" class="space-y-4 mt-4">
                    <input type="hidden" name="action" value="enviar_contato">
                    <input type="hidden" name="item_id" value="<?= $item['id'] ?>">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Seu Nome Completo *
                        </label>
                        <input 
                            type="text" 
                            name="nome_contato" 
                            required 
                            placeholder="Ex: Ana Clara Ribeiro" 
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-xs sm:text-sm text-slate-800"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Seu E-mail para Retorno *
                        </label>
                        <input 
                            type="email" 
                            name="email_contato" 
                            required 
                            placeholder="seu.email@exemplo.com" 
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-xs sm:text-sm text-slate-800"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Telefone / WhatsApp (Opcional)
                        </label>
                        <input 
                            type="text" 
                            name="telefone_contato" 
                            placeholder="(11) 99999-9999" 
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-xs sm:text-sm text-slate-800"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Comprovação / Mensagem *
                        </label>
                        <textarea 
                            name="mensagem" 
                            rows="4" 
                            required 
                            placeholder="Diga quando você perdeu e detalhes que só o dono saberia..." 
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-xs sm:text-sm text-slate-800"
                        ></textarea>
                    </div>

                    <button 
                        type="submit" 
                        class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs sm:text-sm shadow-md shadow-blue-500/20 transition-all flex items-center justify-center gap-2"
                    >
                        <i class="fa-solid fa-paper-plane text-xs"></i>
                        <span>Reivindicar Este Item</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
