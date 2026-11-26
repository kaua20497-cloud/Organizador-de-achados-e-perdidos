<?php
$pageTitle = 'Catálogo de Achados e Perdidos';
$activeMenu = 'catalogo';

require_once __DIR__ . '/bd.php';
require_once __DIR__ . '/backend/itens.php';

// Filtros da busca
$filtros = [
    'termo' => $_GET['busca'] ?? '',
    'categoria' => $_GET['categoria'] ?? '',
    'status' => $_GET['status'] ?? '',
];

$itens = listar_itens($filtros);
$estatisticas = obter_estatisticas_itens();

require_once __DIR__ . '/includes/header.php';
?>

<!-- HERO SECTION MOBILE-FIRST -->
<section class="bg-gradient-to-b from-blue-50/70 to-slate-50 border-b border-slate-200/80 py-10 md:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-700 mb-4">
            <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
            Central de Achados e Perdidos
        </span>
        <h1 class="text-3xl sm:text-4xl md:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
            Perdeu algo? <span class="text-blue-600">Nós te ajudamos</span> a encontrar.
        </h1>
        <p class="mt-4 text-base sm:text-lg text-slate-600 max-w-2xl mx-auto leading-relaxed">
            Consulte a lista atualizada de itens guardados pelo nosso setor. Caso reconheça algum objeto, entre em contato imediatamente <strong>sem necessidade de login</strong>!
        </p>

        <!-- CAIXA DE BUSCA E FILTROS RÁPIDOS -->
        <div class="mt-8 max-w-3xl mx-auto">
            <form action="index.php" method="GET" class="bg-white p-3 rounded-2xl shadow-xl shadow-slate-200/60 border border-slate-200 flex flex-col sm:flex-row gap-2">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input 
                        type="text" 
                        name="busca" 
                        value="<?= htmlspecialchars($filtros['termo']) ?>" 
                        placeholder="O que você perdeu? (ex: chave, mochila, carteira...)" 
                        class="w-full pl-11 pr-4 py-3 text-sm rounded-xl border-none focus:ring-2 focus:ring-blue-500 outline-none text-slate-800 placeholder-slate-400"
                    >
                </div>

                <div class="flex gap-2">
                    <select name="categoria" class="px-3 py-3 text-sm rounded-xl bg-slate-50 border border-slate-200 text-slate-700 focus:ring-2 focus:ring-blue-500 outline-none font-medium">
                        <option value="">Todas Categorias</option>
                        <option value="Eletrônicos" <?= $filtros['categoria'] === 'Eletrônicos' ? 'selected' : '' ?>>Eletrônicos</option>
                        <option value="Documentos" <?= $filtros['categoria'] === 'Documentos' ? 'selected' : '' ?>>Documentos</option>
                        <option value="Chaves" <?= $filtros['categoria'] === 'Chaves' ? 'selected' : '' ?>>Chaves</option>
                        <option value="Acessórios" <?= $filtros['categoria'] === 'Acessórios' ? 'selected' : '' ?>>Acessórios</option>
                        <option value="Roupas" <?= $filtros['categoria'] === 'Roupas' ? 'selected' : '' ?>>Roupas</option>
                        <option value="Outros" <?= $filtros['categoria'] === 'Outros' ? 'selected' : '' ?>>Outros</option>
                    </select>

                    <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-sm transition-colors shadow-md shadow-blue-500/20 shrink-0 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-filter text-xs"></i>
                        <span>Buscar</span>
                    </button>
                </div>
            </form>

            <?php if (!empty($filtros['termo']) || !empty($filtros['categoria']) || !empty($filtros['status'])): ?>
                <div class="mt-3 flex items-center justify-center gap-2 text-xs text-slate-500">
                    <span>Filtros ativos:</span>
                    <?php if ($filtros['termo']): ?>
                        <span class="bg-blue-100 text-blue-800 px-2.5 py-0.5 rounded-full font-medium">"<?= htmlspecialchars($filtros['termo']) ?>"</span>
                    <?php endif; ?>
                    <?php if ($filtros['categoria']): ?>
                        <span class="bg-indigo-100 text-indigo-800 px-2.5 py-0.5 rounded-full font-medium"><?= htmlspecialchars($filtros['categoria']) ?></span>
                    <?php endif; ?>
                    <a href="index.php" class="text-rose-600 hover:underline font-semibold ml-2">
                        <i class="fa-solid fa-xmark"></i> Limpar filtros
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- CONTEÚDO PRINCIPAL: CATÁLOGO DE ITENS -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <!-- BARRA DE STATUS / RESUMO -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-8">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Itens no Catálogo</h2>
            <p class="text-xs sm:text-sm text-slate-500">Exibindo <?= count($itens) ?> item(ns) cadastrado(s)</p>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto w-full sm:w-auto pb-2 sm:pb-0">
            <a href="index.php" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= empty($filtros['status']) ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-700 hover:bg-slate-300' ?>">
                Todos
            </a>
            <a href="index.php?status=aguardando_reivindicacao" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= $filtros['status'] === 'aguardando_reivindicacao' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' ?>">
                Aguardando Dono (<?= $estatisticas['aguardando'] ?>)
            </a>
            <a href="index.php?status=em_processo" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= $filtros['status'] === 'em_processo' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' ?>">
                Em Verificação (<?= $estatisticas['em_processo'] ?>)
            </a>
            <a href="index.php?status=devolvido" class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= $filtros['status'] === 'devolvido' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?>">
                Devolvidos (<?= $estatisticas['devolvidos'] ?>)
            </a>
        </div>
    </div>

    <!-- GRID RESPONSIVO DE ITENS -->
    <?php if (empty($itens)): ?>
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center max-w-lg mx-auto">
            <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-box-open text-2xl"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800">Nenhum item encontrado</h3>
            <p class="text-sm text-slate-500 mt-1">Nenhum registro corresponde aos filtros ou termos pesquisados.</p>
            <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-center">
                <a href="index.php" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                    Limpar Busca
                </a>
                <a href="views/contato.php" class="px-4 py-2 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition-colors">
                    Fale Conosco sobre o que perdeu
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            <?php foreach ($itens as $item): ?>
                <?php
                // Badges de status
                $statusConfig = [
                    'aguardando_reivindicacao' => [
                        'label' => 'Aguardando Reivindicação',
                        'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'icon' => 'fa-solid fa-circle-check'
                    ],
                    'em_processo' => [
                        'label' => 'Em Análise / Verificação',
                        'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'icon' => 'fa-solid fa-hourglass-half'
                    ],
                    'devolvido' => [
                        'label' => 'Devolvido ao Proprietário',
                        'badge' => 'bg-slate-100 text-slate-600 border-slate-200',
                        'icon' => 'fa-solid fa-handshake-angle'
                    ],
                    'doado_descartado' => [
                        'label' => 'Doado / Descartado',
                        'badge' => 'bg-purple-50 text-purple-700 border-purple-200',
                        'icon' => 'fa-solid fa-box-archive'
                    ]
                ];
                $status = $statusConfig[$item['status']] ?? $statusConfig['aguardando_reivindicacao'];

                // Categoria e Ícone
                $categoriaIcones = [
                    'Eletrônicos' => 'fa-solid fa-laptop text-blue-500',
                    'Documentos' => 'fa-solid fa-id-card text-purple-500',
                    'Chaves' => 'fa-solid fa-key text-amber-500',
                    'Acessórios' => 'fa-solid fa-glasses text-emerald-500',
                    'Roupas' => 'fa-solid fa-shirt text-pink-500',
                    'Outros' => 'fa-solid fa-cubes text-slate-500',
                ];
                $catIcon = $categoriaIcones[$item['categoria']] ?? 'fa-solid fa-box text-slate-500';
                ?>
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition-shadow overflow-hidden flex flex-col group">
                    <!-- Foto ou Placeholder -->
                    <div class="h-44 bg-slate-100 relative overflow-hidden flex items-center justify-center">
                        <?php if (!empty($item['foto']) && file_exists(__DIR__ . '/' . $item['foto'])): ?>
                            <img src="<?= htmlspecialchars($item['foto']) ?>" alt="<?= htmlspecialchars($item['titulo']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        <?php else: ?>
                            <div class="flex flex-col items-center justify-center text-slate-400 p-4">
                                <i class="<?= $catIcon ?> text-4xl mb-2 opacity-80"></i>
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400"><?= htmlspecialchars($item['categoria']) ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- Tag de Categoria -->
                        <span class="absolute top-3 left-3 bg-white/90 backdrop-blur px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-700 shadow-xs">
                            <i class="<?= $catIcon ?> mr-1 text-[11px]"></i> <?= htmlspecialchars($item['categoria']) ?>
                        </span>
                    </div>

                    <!-- Conteúdo do Card -->
                    <div class="p-5 flex-1 flex flex-col">
                        <div class="flex items-center gap-1.5 mb-2">
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-0.5 rounded-md border <?= $status['badge'] ?>">
                                <i class="<?= $status['icon'] ?> text-[10px]"></i>
                                <?= $status['label'] ?>
                            </span>
                        </div>

                        <h3 class="text-base font-bold text-slate-900 group-hover:text-blue-600 transition-colors line-clamp-1" title="<?= htmlspecialchars($item['titulo']) ?>">
                            <?= htmlspecialchars($item['titulo']) ?>
                        </h3>

                        <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed flex-1">
                            <?= htmlspecialchars($item['descricao']) ?>
                        </p>

                        <!-- Local e Data -->
                        <div class="mt-4 pt-4 border-t border-slate-100 space-y-1.5 text-xs text-slate-500">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-location-dot text-rose-500 w-3.5 text-center"></i>
                                <span class="truncate" title="<?= htmlspecialchars($item['local_encontrado']) ?>"><?= htmlspecialchars($item['local_encontrado']) ?></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i class="fa-regular fa-calendar text-blue-500 w-3.5 text-center"></i>
                                <span>Encontrado em <?= date('d/m/Y', strtotime($item['data_encontrado'])) ?></span>
                            </div>
                        </div>

                        <!-- Ações do Perdedor / Visitante (Sem Login) -->
                        <div class="mt-5 grid grid-cols-2 gap-2 pt-2">
                            <a href="views/item_detalhes.php?id=<?= $item['id'] ?>" class="text-center px-3 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
                                Detalhes
                            </a>
                            <a href="views/contato.php?item_id=<?= $item['id'] ?>" class="text-center px-3 py-2 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition-colors shadow-xs">
                                É meu!
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- SEÇÃO DE CONTATO / REIVINDICAÇÃO (REQUISITO PERDEDOR SEM LOGIN) -->
    <div class="mt-16 bg-gradient-to-r from-blue-600 to-indigo-700 rounded-3xl p-8 sm:p-12 text-white shadow-xl flex flex-col md:flex-row items-center justify-between gap-8">
        <div class="max-w-xl text-center md:text-left">
            <span class="bg-white/20 text-white text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">
                Acesso Livre e Sem Cadastro
            </span>
            <h3 class="text-2xl sm:text-3xl font-extrabold mt-3 leading-tight">
                Não achou seu pertence na lista?
            </h3>
            <p class="text-blue-100 text-sm sm:text-base mt-2 leading-relaxed">
                Nossos funcionários atualizam o sistema diariamente. Descreva o que perdeu, local provável e seus dados para que possamos te avisar assim que o item for localizado!
            </p>
        </div>
        <div class="shrink-0 flex flex-col sm:flex-row gap-3 w-full md:w-auto">
            <a href="views/contato.php" class="px-6 py-3.5 bg-white text-blue-700 hover:bg-blue-50 font-bold rounded-2xl text-center text-sm transition-transform hover:scale-105 shadow-lg shadow-black/10">
                <i class="fa-solid fa-paper-plane mr-2"></i> Enviar Mensagem ao Setor
            </a>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
