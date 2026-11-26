<?php
$pageTitle = 'Gerenciar Itens';
$activeMenu = 'gerenciar';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/itens.php';

exigir_permissao('gerenciar_itens');

// Filtros
$filtros = [
    'termo' => $_GET['busca'] ?? '',
    'categoria' => $_GET['categoria'] ?? '',
    'status' => $_GET['status'] ?? '',
];

$itens = listar_itens($filtros);

// Item em edição caso passado ?editar=ID
$itemEditando = null;
if (!empty($_GET['editar'])) {
    $itemEditando = buscar_item_por_id((int)$_GET['editar']);
}

$abrirNovo = isset($_GET['action']) && $_GET['action'] === 'novo';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Cabeçalho -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                Gerenciador de Itens
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Cadastro, atualização, devolução com identificação e controle de objetos guardados.
            </p>
        </div>

        <div>
            <button 
                onclick="document.getElementById('formItemSection').classList.toggle('hidden'); window.scrollTo({top: 0, behavior: 'smooth'});" 
                class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm rounded-xl shadow-md shadow-blue-500/20 transition-all flex items-center gap-2"
            >
                <i class="fa-solid fa-plus text-xs"></i>
                <span><?= $itemEditando ? 'Fechar Edição' : 'Novo Item Encontrado' ?></span>
            </button>
        </div>
    </div>

    <!-- SEÇÃO FORMULÁRIO (CRIAR / EDITAR ITEM) -->
    <div id="formItemSection" class="<?= ($itemEditando || $abrirNovo) ? '' : 'hidden' ?> mb-10 bg-white rounded-3xl border border-blue-200 shadow-xl shadow-blue-500/5 p-6 sm:p-8 relative">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-6">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                    <i class="fa-solid <?= $itemEditando ? 'fa-pen-to-square' : 'fa-box-open' ?>"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">
                        <?= $itemEditando ? "Editar Item #{$itemEditando['id']}" : "Cadastrar Novo Objeto Encontrado" ?>
                    </h2>
                    <p class="text-xs text-slate-500">Preencha as informações para registro seguro e auditado</p>
                </div>
            </div>
            
            <button 
                type="button" 
                onclick="document.getElementById('formItemSection').classList.add('hidden');" 
                class="text-slate-400 hover:text-slate-600 p-2 rounded-lg"
            >
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="../backend/itens.php" method="POST" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="action" value="<?= $itemEditando ? 'editar_item' : 'criar_item' ?>">
            <?php if ($itemEditando): ?>
                <input type="hidden" name="id" value="<?= $itemEditando['id'] ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Título -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Título / Identificação do Item *
                    </label>
                    <input 
                        type="text" 
                        name="titulo" 
                        required 
                        placeholder="Ex: Mochila preta Dell com zíper prateado"
                        value="<?= htmlspecialchars($itemEditando['titulo'] ?? '') ?>"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                    >
                </div>

                <!-- Categoria -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Categoria *
                    </label>
                    <select name="categoria" required class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800 bg-white">
                        <?php
                        $categorias = ['Eletrônicos', 'Documentos', 'Chaves', 'Acessórios', 'Roupas', 'Outros'];
                        $catAtual = $itemEditando['categoria'] ?? 'Outros';
                        foreach ($categorias as $cat):
                        ?>
                            <option value="<?= $cat ?>" <?= $catAtual === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Status do Objeto *
                    </label>
                    <select name="status" required class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800 bg-white">
                        <option value="aguardando_reivindicacao" <?= ($itemEditando['status'] ?? '') === 'aguardando_reivindicacao' ? 'selected' : '' ?>>Aguardando Reivindicação</option>
                        <option value="em_processo" <?= ($itemEditando['status'] ?? '') === 'em_processo' ? 'selected' : '' ?>>Em Processo / Análise</option>
                        <option value="devolvido" <?= ($itemEditando['status'] ?? '') === 'devolvido' ? 'selected' : '' ?>>Devolvido ao Dono</option>
                        <option value="doado_descartado" <?= ($itemEditando['status'] ?? '') === 'doado_descartado' ? 'selected' : '' ?>>Doado / Descartado</option>
                    </select>
                </div>

                <!-- Local Encontrado -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Local Onde Foi Encontrado *
                    </label>
                    <input 
                        type="text" 
                        name="local_encontrado" 
                        required 
                        placeholder="Ex: Biblioteca Central, Mesa 5, 2º Andar"
                        value="<?= htmlspecialchars($itemEditando['local_encontrado'] ?? '') ?>"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                    >
                </div>

                <!-- Data Encontrado -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Data em que foi Encontrado *
                    </label>
                    <input 
                        type="date" 
                        name="data_encontrado" 
                        required 
                        value="<?= htmlspecialchars($itemEditando['data_encontrado'] ?? date('Y-m-d')) ?>"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                    >
                </div>

                <!-- Descrição Detalhada -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Descrição e Características Distintivas *
                    </label>
                    <textarea 
                        name="descricao" 
                        rows="3" 
                        required 
                        placeholder="Descreva marcas, cor, conteúdo, adesivos ou detalhes que ajudem na confirmação de propriedade..."
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                    ><?= htmlspecialchars($itemEditando['descricao'] ?? '') ?></textarea>
                </div>

                <!-- Upload de Imagem -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Foto do Objeto (Opcional - JPG, PNG ou WebP até 5MB)
                    </label>
                    <div class="flex items-center gap-4">
                        <input 
                            type="file" 
                            name="foto" 
                            accept="image/*"
                            class="block w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer"
                        >
                        <?php if (!empty($itemEditando['foto'])): ?>
                            <span class="text-xs text-slate-500 whitespace-nowrap">Foto atual anexada</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Se estiver editando e for status Devolvido -->
                <?php if ($itemEditando): ?>
                    <div class="md:col-span-1">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Entregue para (Proprietário)
                        </label>
                        <input 
                            type="text" 
                            name="entregue_para" 
                            placeholder="Nome de quem retirou"
                            value="<?= htmlspecialchars($itemEditando['entregue_para'] ?? '') ?>"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>
                    <div class="md:col-span-1">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Documento de Retirada (RG/CPF)
                        </label>
                        <input 
                            type="text" 
                            name="documento_retirada" 
                            placeholder="Ex: RG 12.345.678-9"
                            value="<?= htmlspecialchars($itemEditando['documento_retirada'] ?? '') ?>"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm text-slate-800"
                        >
                    </div>
                <?php endif; ?>
            </div>

            <!-- Botões -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <button 
                    type="button" 
                    onclick="document.getElementById('formItemSection').classList.add('hidden');" 
                    class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold transition-colors"
                >
                    Cancelar
                </button>
                <button 
                    type="submit" 
                    class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-blue-500/20 transition-colors"
                >
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i>
                    <?= $itemEditando ? 'Salvar Alterações' : 'Cadastrar Objeto' ?>
                </button>
            </div>
        </form>
    </div>

    <!-- FILTROS E BUSCA NA TABELA -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs mb-6">
        <form action="gerenciar_itens.php" method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                <input 
                    type="text" 
                    name="busca" 
                    value="<?= htmlspecialchars($filtros['termo']) ?>" 
                    placeholder="Filtrar por nome, local ou descrição..." 
                    class="w-full pl-10 pr-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none text-slate-800"
                >
            </div>

            <select name="status" class="px-3 py-2 text-sm rounded-xl border border-slate-200 text-slate-700 focus:ring-2 focus:ring-blue-500 outline-none">
                <option value="">Todos os Status</option>
                <option value="aguardando_reivindicacao" <?= $filtros['status'] === 'aguardando_reivindicacao' ? 'selected' : '' ?>>Aguardando</option>
                <option value="em_processo" <?= $filtros['status'] === 'em_processo' ? 'selected' : '' ?>>Em Análise</option>
                <option value="devolvido" <?= $filtros['status'] === 'devolvido' ? 'selected' : '' ?>>Devolvido</option>
                <option value="doado_descartado" <?= $filtros['status'] === 'doado_descartado' ? 'selected' : '' ?>>Descartado</option>
            </select>

            <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-semibold transition-colors shrink-0">
                Filtrar
            </button>
            
            <?php if (!empty($filtros['termo']) || !empty($filtros['status'])): ?>
                <a href="gerenciar_itens.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition-colors shrink-0 flex items-center justify-center">
                    Limpar
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- LISTAGEM / TABELA RESPONSIVA -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <?php if (empty($itens)): ?>
            <div class="p-12 text-center text-slate-400">
                <i class="fa-solid fa-inbox text-4xl mb-3"></i>
                <p class="text-sm font-semibold text-slate-600">Nenhum item cadastrado ou encontrado com os filtros.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200/80 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                            <th class="py-3.5 px-4">ID</th>
                            <th class="py-3.5 px-4">Objeto</th>
                            <th class="py-3.5 px-4">Categoria</th>
                            <th class="py-3.5 px-4">Localização & Data</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4">Destino / Retirada</th>
                            <th class="py-3.5 px-4 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($itens as $item): ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-400">
                                    #<?= $item['id'] ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-3">
                                        <?php if (!empty($item['foto'])): ?>
                                            <img src="../<?= htmlspecialchars($item['foto']) ?>" class="w-10 h-10 rounded-lg object-cover border border-slate-200 shrink-0">
                                        <?php else: ?>
                                            <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center shrink-0">
                                                <i class="fa-solid fa-box text-sm"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <a href="../views/item_detalhes.php?id=<?= $item['id'] ?>" class="font-bold text-slate-900 hover:text-blue-600 block line-clamp-1">
                                                <?= htmlspecialchars($item['titulo']) ?>
                                            </a>
                                            <span class="text-slate-400 text-[11px] line-clamp-1"><?= htmlspecialchars($item['descricao']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded text-[11px] font-semibold">
                                        <?= htmlspecialchars($item['categoria']) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="text-slate-800 font-medium truncate max-w-[150px]"><?= htmlspecialchars($item['local_encontrado']) ?></div>
                                    <div class="text-slate-400 text-[11px]"><?= date('d/m/Y', strtotime($item['data_encontrado'])) ?></div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if ($item['status'] === 'aguardando_reivindicacao'): ?>
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Aguardando Dono
                                        </span>
                                    <?php elseif ($item['status'] === 'em_processo'): ?>
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200">
                                            Em Análise
                                        </span>
                                    <?php elseif ($item['status'] === 'devolvido'): ?>
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200">
                                            Devolvido
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200">
                                            Descartado
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if (!empty($item['entregue_para'])): ?>
                                        <div class="font-semibold text-slate-800"><?= htmlspecialchars($item['entregue_para']) ?></div>
                                        <div class="text-slate-400 text-[10px] font-mono"><?= htmlspecialchars($item['documento_retirada']) ?></div>
                                    <?php else: ?>
                                        <span class="text-slate-400 italic">No armário do setor</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Registrar Devolução Modal Trigger -->
                                        <?php if ($item['status'] !== 'devolvido'): ?>
                                            <button 
                                                onclick="abrirModalDevolucao(<?= $item['id'] ?>, '<?= addslashes(htmlspecialchars($item['titulo'])) ?>')" 
                                                title="Registrar Devolução ao Dono"
                                                class="px-2.5 py-1 text-xs font-semibold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg transition-colors flex items-center gap-1"
                                            >
                                                <i class="fa-solid fa-handshake"></i>
                                                <span class="hidden sm:inline">Devolver</span>
                                            </button>
                                        <?php endif; ?>

                                        <!-- Editar -->
                                        <a 
                                            href="gerenciar_itens.php?editar=<?= $item['id'] ?>" 
                                            title="Editar dados"
                                            class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                        >
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>

                                        <!-- Excluir com confirmação Modal -->
                                        <form 
                                            action="../backend/itens.php" 
                                            method="POST" 
                                            class="inline"
                                            onsubmit="return handleFormSubmitConfirm(event, 'Tem certeza que deseja excluir o item #<?= $item['id'] ?> (<?= addslashes(htmlspecialchars($item['titulo'])) ?>)? Esta ação será registrada no histórico de auditoria.');"
                                        >
                                            <input type="hidden" name="action" value="excluir_item">
                                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                            <button 
                                                type="submit" 
                                                title="Excluir item"
                                                class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors"
                                            >
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL ESPECÍFICO PARA REGISTRAR DEVOLUÇÃO COM COMPROVAÇÃO -->
<div id="modalDevolucao" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2 text-emerald-600 font-bold">
                <i class="fa-solid fa-handshake text-lg"></i>
                <span>Registrar Devolução de Objeto</span>
            </div>
            <button onclick="fecharModalDevolucao()" class="text-slate-400 hover:text-slate-600 p-1">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="../backend/itens.php" method="POST" class="mt-4 space-y-4">
            <input type="hidden" name="action" value="registrar_devolucao">
            <input type="hidden" name="id" id="devolucaoItemId">

            <p class="text-xs text-slate-500">
                Item: <strong id="devolucaoItemTitulo" class="text-slate-800"></strong>
            </p>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                    Nome Completo de Quem Retirou *
                </label>
                <input 
                    type="text" 
                    name="entregue_para" 
                    required 
                    placeholder="Ex: Maria Eduarda Santos"
                    class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-emerald-500 outline-none"
                >
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">
                    Documento Oficial Apresentado *
                </label>
                <input 
                    type="text" 
                    name="documento_retirada" 
                    required 
                    placeholder="Ex: RG: 12.345.678-9 ou CPF"
                    class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 focus:ring-2 focus:ring-emerald-500 outline-none"
                >
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="fecharModalDevolucao()" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-sm">
                    Confirmar Entrega
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalDevolucao(id, titulo) {
        document.getElementById('devolucaoItemId').value = id;
        document.getElementById('devolucaoItemTitulo').textContent = titulo;
        document.getElementById('modalDevolucao').classList.remove('hidden');
    }
    function fecharModalDevolucao() {
        document.getElementById('modalDevolucao').classList.add('hidden');
    }
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
