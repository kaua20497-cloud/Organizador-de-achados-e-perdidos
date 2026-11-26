<?php
$pageTitle = 'Registrar Objeto Perdido';
$activeMenu = 'perda';

require_once __DIR__ . '/bd.php';
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/atendimento.php';

$protocoloAtivo = $_SESSION['chat_protocolo'] ?? null;

require_once __DIR__ . '/includes/header.php';
?>

<!-- HERO SECTION -->
<section class="bg-gradient-to-b from-blue-50/80 to-slate-50 border-b border-slate-200/80 py-10 md:py-14">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-700 mb-4">
            <i class="fa-solid fa-shield-halved"></i>
            Atendimento Seguro &amp; Confidencial
        </span>
        <h1 class="text-3xl sm:text-4xl md:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
            Perdeu algo? <span class="text-blue-600">Registre aqui</span> e fale com nossa equipe.
        </h1>
        <p class="mt-4 text-sm sm:text-base text-slate-600 max-w-2xl mx-auto leading-relaxed">
            Para proteger os pertences de todos, <strong>não exibimos publicamente a lista de itens encontrados</strong>.
            Cadastre abaixo os detalhes do que você perdeu ou acesse o chat para conversar diretamente com um atendente e requisitar seu objeto.
        </p>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="#form-perda" class="px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-sm shadow-md shadow-blue-500/20 transition-all flex items-center gap-2">
                <i class="fa-solid fa-file-circle-plus"></i>
                <span>Cadastrar Objeto Perdido</span>
            </a>
            <a href="views/atendimento.php" class="px-5 py-3 bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 font-semibold rounded-xl text-sm shadow-xs transition-all flex items-center gap-2">
                <i class="fa-regular fa-comments text-blue-600"></i>
                <span><?= $protocoloAtivo ? "Continuar Chat ({$protocoloAtivo})" : 'Acessar Chat de Atendimento' ?></span>
            </a>
        </div>
    </div>
</section>

<!-- CONTEÚDO PRINCIPAL: FORMULÁRIO DE PERDA + ACESSO AO CHAT -->
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- COLUNA PRINCIPAL: FORMULÁRIO PARA CADASTRAR O QUE PERDEU (8 colunas) -->
        <div id="form-perda" class="lg:col-span-8 bg-white rounded-3xl border border-slate-200 shadow-xl shadow-slate-200/40 p-6 sm:p-8">
            <div class="flex items-center gap-3 pb-5 border-b border-slate-100 mb-6">
                <div class="w-11 h-11 rounded-2xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-blue-500/20">
                    <i class="fa-solid fa-magnifying-glass-location text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-slate-900">Cadastrar Objeto Perdido</h2>
                    <p class="text-xs text-slate-500">Sem necessidade de login. Após o envio, você será direcionado ao chat com seu protocolo.</p>
                </div>
            </div>

            <form action="backend/atendimento.php" method="POST" class="space-y-5">
                <input type="hidden" name="action" value="cadastrar_perda">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Seu Nome Completo *
                        </label>
                        <input
                            type="text"
                            name="nome_solicitante"
                            required
                            placeholder="Ex: Maria Clara Oliveira"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Seu E-mail *
                        </label>
                        <input
                            type="email"
                            name="email_solicitante"
                            required
                            placeholder="seu.email@exemplo.com"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Telefone / WhatsApp (Opcional)
                        </label>
                        <input
                            type="text"
                            name="telefone_solicitante"
                            placeholder="(11) 99999-9999"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Categoria do Objeto *
                        </label>
                        <select name="categoria" required class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800 bg-white">
                            <option value="Eletrônicos">Eletrônicos</option>
                            <option value="Documentos">Documentos</option>
                            <option value="Chaves">Chaves</option>
                            <option value="Acessórios">Acessórios</option>
                            <option value="Roupas">Roupas</option>
                            <option value="Outros">Outros</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            O que você perdeu? (Título curto) *
                        </label>
                        <input
                            type="text"
                            name="titulo_objeto"
                            required
                            placeholder="Ex: Mochila preta Dell / Molho de chaves com chaveiro azul"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Local Provável onde Perdeu *
                        </label>
                        <input
                            type="text"
                            name="local_provavel"
                            required
                            placeholder="Ex: Biblioteca 2º andar, Pátio Central..."
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Data Aproximada da Perda *
                        </label>
                        <input
                            type="date"
                            name="data_perda"
                            required
                            value="<?= date('Y-m-d') ?>"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Descrição Detalhada e Comprovação *
                        </label>
                        <textarea
                            name="descricao"
                            rows="4"
                            required
                            placeholder="Informe cor, marca, modelo, adesivos, arranhões, conteúdo interno ou qualquer detalhe que só o verdadeiro dono saberia."
                            class="w-full p-4 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        ></textarea>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <span class="text-xs text-slate-400 flex items-center gap-1.5">
                        <i class="fa-solid fa-lock text-emerald-500"></i>
                        Seus dados são confidenciais e vistos apenas pela equipe responsável.
                    </span>

                    <button
                        type="submit"
                        class="w-full sm:w-auto px-7 py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-sm shadow-md shadow-blue-500/25 transition-all flex items-center justify-center gap-2"
                    >
                        <i class="fa-solid fa-paper-plane text-xs"></i>
                        <span>Registrar e Abrir Chat</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- COLUNA LATERAL: ACESSO DIRETO AO CHAT & SEGURANÇA (4 colunas) -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-3xl p-6 sm:p-7 text-white shadow-xl">
                <div class="w-12 h-12 rounded-2xl bg-white/15 flex items-center justify-center mb-4">
                    <i class="fa-regular fa-comments text-2xl"></i>
                </div>
                <h3 class="text-xl font-extrabold leading-tight">Falar com um Atendente</h3>
                <p class="text-blue-100 text-xs sm:text-sm mt-2 leading-relaxed">
                    Prefere conversar diretamente ou já possui um protocolo? Acesse nosso chat para requisitar seu objeto perdido e acompanhar a verificação.
                </p>

                <a href="views/atendimento.php" class="mt-5 w-full py-3 px-4 bg-white text-blue-700 hover:bg-blue-50 font-bold rounded-xl text-sm transition-colors flex items-center justify-center gap-2 shadow-md">
                    <i class="fa-solid fa-comments"></i>
                    <span><?= $protocoloAtivo ? "Abrir Meu Chat ({$protocoloAtivo})" : 'Ir para o Chat' ?></span>
                </a>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4 shadow-xs">
                <h4 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-circle-info text-blue-600"></i>
                    Como funciona a devolução?
                </h4>
                <ul class="space-y-3 text-xs text-slate-600 leading-relaxed">
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-blue-50 text-blue-600 font-bold flex items-center justify-center shrink-0 text-[11px]">1</span>
                        <span>Você descreve o item perdido no formulário ou diretamente pelo chat.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-blue-50 text-blue-600 font-bold flex items-center justify-center shrink-0 text-[11px]">2</span>
                        <span>Nossa equipe confere internamente os itens catalogados sem expô-los a terceiros.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-blue-50 text-blue-600 font-bold flex items-center justify-center shrink-0 text-[11px]">3</span>
                        <span>Confirmada a posse pelo chat, combinamos a retirada presencial com documento oficial.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
