<?php
$pageTitle = 'Fale com o Achados e Perdidos';
$activeMenu = 'contato';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/itens.php';

$itemIdParam = !empty($_GET['item_id']) ? (int)$_GET['item_id'] : null;
$itemReferencia = null;

if ($itemIdParam) {
    $itemReferencia = buscar_item_por_id($itemIdParam);
}

// Lista de itens ativos para preencher o select opcional
$itensAtivos = listar_itens(['status' => 'aguardando_reivindicacao']);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="text-center max-w-2xl mx-auto mb-10">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700 mb-3">
            <i class="fa-regular fa-comment-dots"></i>
            Canal Direto Sem Login
        </span>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">
            Fale com a Central de Achados & Perdidos
        </h1>
        <p class="text-sm text-slate-500 mt-2 leading-relaxed">
            Perdeu algum objeto nas dependências ou quer tirar dúvidas sobre um item catalogado? Envie uma mensagem e nossa equipe responderá com prontidão!
        </p>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-xl shadow-slate-200/40 p-6 sm:p-10">
        <?php if ($itemReferencia): ?>
            <div class="mb-8 p-4 bg-blue-50 border border-blue-200 rounded-2xl flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold">
                        <i class="fa-solid fa-tag"></i>
                    </div>
                    <div>
                        <span class="text-xs text-blue-600 font-bold uppercase tracking-wider block">Reivindicando o Objeto:</span>
                        <strong class="text-sm text-slate-900">#<?= $itemReferencia['id'] ?> - <?= htmlspecialchars($itemReferencia['titulo']) ?></strong>
                    </div>
                </div>
                <a href="../views/contato.php" class="text-xs text-slate-400 hover:text-slate-600 font-semibold">
                    Remover seleção
                </a>
            </div>
        <?php endif; ?>

        <form action="../backend/contatos.php" method="POST" class="space-y-6">
            <input type="hidden" name="action" value="enviar_contato">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Nome -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Seu Nome Completo *
                    </label>
                    <div class="relative">
                        <i class="fa-regular fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input 
                            type="text" 
                            name="nome_contato" 
                            required 
                            placeholder="Ex: Carlos Eduardo Silveira"
                            class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>
                </div>

                <!-- E-mail -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        E-mail para Resposta *
                    </label>
                    <div class="relative">
                        <i class="fa-regular fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input 
                            type="email" 
                            name="email_contato" 
                            required 
                            placeholder="carlos.silveira@email.com"
                            class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>
                </div>

                <!-- Telefone -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Telefone / WhatsApp (Opcional)
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-phone absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input 
                            type="text" 
                            name="telefone_contato" 
                            placeholder="(11) 98765-4321"
                            class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>
                </div>

                <!-- Item Relacionado (Opcional) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Objeto Específico do Catálogo (Se aplicável)
                    </label>
                    <select name="item_id" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800 bg-white">
                        <option value="">-- Não está no catálogo / Dúvida geral --</option>
                        <?php foreach ($itensAtivos as $it): ?>
                            <option value="<?= $it['id'] ?>" <?= ($itemReferencia && $itemReferencia['id'] == $it['id']) ? 'selected' : '' ?>>
                                #<?= $it['id'] ?> - <?= htmlspecialchars($it['titulo']) ?> (<?= htmlspecialchars($it['categoria']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Mensagem -->
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Detalhes do Objeto Perdido ou Sua Mensagem *
                    </label>
                    <textarea 
                        name="mensagem" 
                        rows="5" 
                        required 
                        placeholder="Descreva cor, marcas de uso, local provável onde esqueceu e horários aproximados. Se for um item do catálogo, comprove que é o proprietário."
                        class="w-full p-4 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                    ></textarea>
                </div>
            </div>

            <!-- Botão Enviar -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-slate-100">
                <span class="text-xs text-slate-400 flex items-center gap-1.5">
                    <i class="fa-solid fa-shield-halved text-emerald-500"></i>
                    Seus dados são protegidos e usados apenas para identificação da retirada.
                </span>

                <button 
                    type="submit" 
                    class="w-full sm:w-auto px-8 py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-sm transition-all shadow-md shadow-blue-500/25 flex items-center justify-center gap-2"
                >
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                    <span>Enviar Mensagem</span>
                </button>
            </div>
        </form>
    </div>

    <!-- INFORMAÇÕES DE RETIRADA -->
    <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-id-card"></i>
            </div>
            <div>
                <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Documento Oficial</h4>
                <p class="text-xs text-slate-500 mt-1">Para retirada física do objeto na central, traga um documento com foto.</p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-clock"></i>
            </div>
            <div>
                <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Horário de Atendimento</h4>
                <p class="text-xs text-slate-500 mt-1">De segunda a sexta-feira, das 08h00 às 18h00 na Sala do Setor.</p>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-lock"></i>
            </div>
            <div>
                <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Guarda Segura</h4>
                <p class="text-xs text-slate-500 mt-1">Todos os objetos ficam trancados sob custódia e auditoria contínua.</p>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
