<?php
$pageTitle = 'Login de Funcionário';
$activeMenu = 'login';

require_once __DIR__ . '/../bd.php';
require_once __DIR__ . '/../backend/auth.php';

// Se já estiver logado, redirecionar para o painel
if (esta_logado()) {
    header('Location: painel.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-[calc(100vh-16rem)] flex items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white p-8 sm:p-10 rounded-3xl border border-slate-200 shadow-xl shadow-slate-200/50">
        <!-- Cabeçalho do Card -->
        <div class="text-center">
            <div class="w-14 h-14 bg-blue-600 text-white rounded-2xl flex items-center justify-center mx-auto shadow-lg shadow-blue-500/30">
                <i class="fa-solid fa-shield-halved text-2xl"></i>
            </div>
            <h2 class="mt-4 text-2xl font-extrabold text-slate-900 tracking-tight">
                Acesso Restrito
            </h2>
            <p class="mt-2 text-xs sm:text-sm text-slate-500">
                Área exclusiva para funcionários do setor de Achados & Perdidos gerenciarem itens e mensagens.
            </p>
        </div>

        <!-- Formulário de Login com Bcrypt -->
        <form class="mt-8 space-y-5" action="../backend/auth.php" method="POST">
            <input type="hidden" name="action" value="login">

            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    E-mail Institucional
                </label>
                <div class="relative">
                    <i class="fa-regular fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input 
                        id="email" 
                        name="email" 
                        type="email" 
                        required 
                        value="admin@achados.com"
                        class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm transition-all text-slate-800 placeholder-slate-400"
                        placeholder="seu.email@achados.com"
                    >
                </div>
            </div>

            <div>
                <label for="senha" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Senha de Acesso
                </label>
                <div class="relative">
                    <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input 
                        id="senha" 
                        name="senha" 
                        type="password" 
                        required 
                        value="admin123"
                        class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm transition-all text-slate-800 placeholder-slate-400"
                        placeholder="••••••••"
                    >
                </div>
            </div>

            <button 
                type="submit" 
                class="w-full py-3.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-sm transition-colors shadow-md shadow-blue-500/25 flex items-center justify-center gap-2 group"
            >
                <span>Entrar no Sistema</span>
                <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-1 transition-transform"></i>
            </button>
        </form>

        <!-- Dica de Acesso / Demonstração -->
        <div class="mt-6 bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs text-slate-600 space-y-1">
            <div class="flex items-center gap-1.5 font-bold text-slate-800">
                <i class="fa-solid fa-circle-info text-blue-500"></i>
                <span>Credenciais Padrão (Ambiente de Teste):</span>
            </div>
            <p><strong>E-mail:</strong> <code class="bg-slate-200/70 px-1.5 py-0.5 rounded text-blue-700">admin@achados.com</code></p>
            <p><strong>Senha:</strong> <code class="bg-slate-200/70 px-1.5 py-0.5 rounded text-blue-700">admin123</code> <span class="text-slate-400">(criptografada com Bcrypt)</span></p>
        </div>

        <!-- Link para visitante que não precisa de login -->
        <div class="text-center pt-2">
            <a href="../views/contato.php" class="text-xs text-slate-500 hover:text-blue-600 font-medium transition-colors">
                Você perdeu um objeto? <strong>Não precisa de login! Clique aqui para contatar.</strong>
            </a>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
