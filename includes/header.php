<?php
/**
 * Cabeçalho Global (includes/header.php)
 * Tailwind CSS + Mobile-First + Gestão de Toasts & Modais
 */

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$usuarioAtual = usuario_logado();
$estaLogado = esta_logado();

// Determinar o caminho base para assets e links dependendo da pasta onde está o arquivo
$requestUri = $_SERVER['REQUEST_URI'] ?? ($_SERVER['SCRIPT_NAME'] ?? '');
$isView = strpos($requestUri, '/views/') !== false;
$basePath = $isView ? '../' : './';
$viewsPath = $isView ? './' : 'views/';
?>
<!DOCTYPE html>
<html lang="pt-BR" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | Achados & Perdidos' : 'Achados & Perdidos' ?></title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        /* Transições suaves para toasts e modais */
        .toast-enter {
            animation: slideInRight 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .toast-leave {
            animation: slideOutRight 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    </style>
</head>
<body class="flex flex-col min-h-screen text-slate-800 antialiased selection:bg-blue-500 selection:text-white">

    <!-- AVISO DE CONEXÃO SE SQLITE ESTIVER EM USO DEVIDO AO MYSQL LOCAL ESTAR OFFLINE -->
    <?php if (isset($_SESSION['db_driver_notice']) && $_SESSION['db_driver_notice'] === 'sqlite'): ?>
        <div class="bg-amber-500 text-amber-950 text-xs py-1.5 px-4 text-center font-medium shadow-inner flex items-center justify-center gap-2">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span><strong>Aviso:</strong> O MySQL local estava inacessível, portanto o sistema inicializou com <strong>SQLite PDO</strong> para permitir teste imediato. Para usar MySQL nativo, inicie o MySQL no XAMPP.</span>
        </div>
    <?php endif; ?>

    <!-- NAVBAR PRINCIPAL RESPONSIVA (MOBILE-FIRST) -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Marca / Logo -->
                <a href="<?= $basePath ?>index.php" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-md shadow-blue-500/20 group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-box-open text-lg"></i>
                    </div>
                    <div>
                        <span class="text-lg font-bold text-slate-900 tracking-tight block leading-tight">Achados & Perdidos</span>
                        <span class="text-xs text-slate-500 font-medium">Central de Atendimento</span>
                    </div>
                </a>

                <!-- Navegação Desktop -->
                <nav class="hidden md:flex items-center space-x-1">
                    <a href="<?= $basePath ?>index.php" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= !isset($activeMenu) || $activeMenu === 'perda' ? 'text-blue-600 bg-blue-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                        <i class="fa-solid fa-file-circle-plus mr-1.5"></i> Registrar Perda
                    </a>
                    
                    <a href="<?= $viewsPath ?>atendimento.php" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= isset($activeMenu) && $activeMenu === 'chat' ? 'text-blue-600 bg-blue-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                        <i class="fa-regular fa-comments mr-1.5"></i> Chat de Atendimento
                    </a>

                    <?php if ($estaLogado): ?>
                        <div class="h-6 w-px bg-slate-200 mx-2"></div>

                        <a href="<?= $viewsPath ?>painel.php" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= isset($activeMenu) && $activeMenu === 'painel' ? 'text-blue-600 bg-blue-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                            <i class="fa-solid fa-chart-pie mr-1.5"></i> Painel
                        </a>

                        <?php if (tem_permissao('gerenciar_itens')): ?>
                            <a href="<?= $viewsPath ?>gerenciar_itens.php" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= isset($activeMenu) && $activeMenu === 'gerenciar' ? 'text-blue-600 bg-blue-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                                <i class="fa-solid fa-boxes-stacked mr-1.5"></i> Gerenciar Itens
                            </a>
                        <?php endif; ?>

                        <?php if (tem_permissao('atender_chat')): ?>
                            <a href="<?= $viewsPath ?>mensagens.php" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= isset($activeMenu) && $activeMenu === 'mensagens' ? 'text-blue-600 bg-blue-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                                <i class="fa-solid fa-inbox mr-1.5"></i> Mensagens
                            </a>
                        <?php endif; ?>

                        <?php if (tem_permissao('ver_historico')): ?>
                            <a href="<?= $viewsPath ?>historico.php" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= isset($activeMenu) && $activeMenu === 'historico' ? 'text-blue-600 bg-blue-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                                <i class="fa-solid fa-clock-rotate-left mr-1.5"></i> Histórico
                            </a>
                        <?php endif; ?>

                        <?php if (eh_admin_geral()): ?>
                            <a href="<?= $viewsPath ?>funcionarios.php" class="px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= isset($activeMenu) && $activeMenu === 'funcionarios' ? 'text-blue-600 bg-blue-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' ?>">
                                <i class="fa-solid fa-users-gear mr-1.5"></i> Funcionários
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </nav>

                <!-- Botões de Ação do Header (Desktop) -->
                <div class="hidden md:flex items-center space-x-3">
                    <?php if ($estaLogado): ?>
                        <?php $fotoHeader = !empty($usuarioAtual['foto']) && file_exists(__DIR__ . '/../' . $usuarioAtual['foto']); ?>
                        <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200">
                            <a href="<?= $viewsPath ?>perfil.php" title="Meu Perfil" class="flex items-center gap-2.5 hover:bg-slate-100 px-2 py-1 rounded-xl transition-colors">
                                <?php if ($fotoHeader): ?>
                                    <img src="<?= $basePath . htmlspecialchars($usuarioAtual['foto']) ?>" alt="Perfil" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                                <?php else: ?>
                                    <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 font-bold flex items-center justify-center text-xs uppercase">
                                        <?= htmlspecialchars(mb_substr($usuarioAtual['nome'], 0, 2)) ?>
                                    </div>
                                <?php endif; ?>
                                <div class="text-right">
                                    <span class="block text-xs font-bold text-slate-800 leading-tight"><?= htmlspecialchars($usuarioAtual['nome']) ?></span>
                                    <span class="block text-[11px] text-blue-600 font-semibold"><?= htmlspecialchars($usuarioAtual['cargo']) ?></span>
                                </div>
                            </a>
                            <form action="<?= $basePath ?>backend/auth.php" method="POST" class="inline" onsubmit="return handleFormSubmitConfirm(event, 'Tem certeza que deseja sair do sistema?');">
                                <input type="hidden" name="action" value="logout">
                                <button type="submit" title="Sair da conta" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors">
                                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <a href="<?= $viewsPath ?>login.php" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-xl text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                            <i class="fa-solid fa-lock text-xs"></i>
                            <span>Área do Funcionário</span>
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Botão Menu Mobile -->
                <div class="flex items-center md:hidden">
                    <button id="mobileMenuBtn" type="button" class="p-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none" aria-label="Abrir menu">
                        <i id="mobileMenuIcon" class="fa-solid fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Menu Mobile Dropdown -->
        <div id="mobileMenu" class="hidden md:hidden border-t border-slate-200 bg-white px-4 pt-2 pb-4 space-y-1">
            <a href="<?= $basePath ?>index.php" class="block px-3 py-2.5 rounded-lg text-base font-medium <?= !isset($activeMenu) || $activeMenu === 'perda' ? 'text-blue-600 bg-blue-50' : 'text-slate-700 hover:bg-slate-100' ?>">
                <i class="fa-solid fa-file-circle-plus mr-2"></i> Registrar Perda
            </a>
            <a href="<?= $viewsPath ?>atendimento.php" class="block px-3 py-2.5 rounded-lg text-base font-medium <?= isset($activeMenu) && $activeMenu === 'chat' ? 'text-blue-600 bg-blue-50' : 'text-slate-700 hover:bg-slate-100' ?>">
                <i class="fa-regular fa-comments mr-2"></i> Chat de Atendimento
            </a>

            <?php if ($estaLogado): ?>
                <div class="pt-2 border-t border-slate-100 my-2"></div>
                <div class="px-3 py-1 text-xs font-bold text-slate-400 uppercase tracking-wider">Gestão do Funcionário</div>
                <a href="<?= $viewsPath ?>painel.php" class="block px-3 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-slate-100">
                    <i class="fa-solid fa-chart-pie mr-2 text-blue-600"></i> Painel Geral
                </a>
                <?php if (tem_permissao('gerenciar_itens')): ?>
                    <a href="<?= $viewsPath ?>gerenciar_itens.php" class="block px-3 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-slate-100">
                        <i class="fa-solid fa-boxes-stacked mr-2 text-indigo-600"></i> Gerenciar Itens
                    </a>
                <?php endif; ?>
                <?php if (tem_permissao('atender_chat')): ?>
                    <a href="<?= $viewsPath ?>mensagens.php" class="block px-3 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-slate-100">
                        <i class="fa-solid fa-inbox mr-2 text-emerald-600"></i> Mensagens &amp; Chat
                    </a>
                <?php endif; ?>
                <?php if (tem_permissao('ver_historico')): ?>
                    <a href="<?= $viewsPath ?>historico.php" class="block px-3 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-slate-100">
                        <i class="fa-solid fa-clock-rotate-left mr-2 text-purple-600"></i> Histórico &amp; Auditoria
                    </a>
                <?php endif; ?>
                <?php if (eh_admin_geral()): ?>
                    <a href="<?= $viewsPath ?>funcionarios.php" class="block px-3 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-slate-100">
                        <i class="fa-solid fa-users-gear mr-2 text-indigo-600"></i> Funcionários
                    </a>
                <?php endif; ?>
                <a href="<?= $viewsPath ?>perfil.php" class="block px-3 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-slate-100">
                    <i class="fa-regular fa-id-badge mr-2 text-blue-600"></i> Meu Perfil
                </a>

                <div class="pt-3 border-t border-slate-200 mt-2">
                    <div class="flex items-center justify-between px-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($usuarioAtual['nome']) ?></p>
                            <p class="text-xs text-slate-500"><?= htmlspecialchars($usuarioAtual['cargo']) ?></p>
                        </div>
                        <form action="<?= $basePath ?>backend/auth.php" method="POST" onsubmit="return handleFormSubmitConfirm(event, 'Tem certeza que deseja sair do sistema?');">
                            <input type="hidden" name="action" value="logout">
                            <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-rose-600 bg-rose-50 rounded-lg hover:bg-rose-100 transition-colors">
                                Sair
                            </button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="pt-3 border-t border-slate-200 mt-2">
                    <a href="<?= $viewsPath ?>login.php" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold rounded-xl text-white bg-blue-600 hover:bg-blue-700 transition-colors shadow-sm">
                        <i class="fa-solid fa-lock text-xs"></i>
                        <span>Entrar como Funcionário</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- CONTAINER GLOBAL DE TOASTS (NOTIFICAÇÕES FLUTUANTES) -->
    <div id="toastContainer" class="fixed top-20 right-4 z-50 flex flex-col space-y-3 pointer-events-none max-w-sm w-full"></div>

    <!-- MODAL GLOBAL MODERNO (SUBSTITUTO NATIVO DE ALERTS E CONFIRMS) -->
    <div id="globalModalBackdrop" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 opacity-0 pointer-events-none transition-opacity duration-200">
        <div id="globalModalCard" class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden transform scale-95 transition-transform duration-200 border border-slate-100">
            <div class="p-6">
                <div class="flex items-start gap-4">
                    <div id="modalIconContainer" class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0">
                        <i id="modalIcon" class="fa-solid fa-circle-info text-xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 id="modalTitle" class="text-lg font-bold text-slate-900">Atenção</h3>
                        <p id="modalMessage" class="mt-2 text-sm text-slate-600 leading-relaxed"></p>
                    </div>
                </div>
            </div>
            <div class="bg-slate-50 px-6 py-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <button id="modalBtnCancel" type="button" class="hidden px-4 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition-colors">
                    Cancelar
                </button>
                <button id="modalBtnConfirm" type="button" class="px-5 py-2 text-sm font-semibold text-white bg-blue-600 rounded-xl hover:bg-blue-700 transition-colors shadow-sm shadow-blue-500/20">
                    OK
                </button>
            </div>
        </div>
    </div>

    <!-- CONTEÚDO PRINCIPAL DA PÁGINA -->
    <main class="flex-1">
