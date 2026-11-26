    </main>

    <!-- RODAPÉ MODERNO RESPONSIVO -->
    <footer class="bg-white border-t border-slate-200 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center">
                        <i class="fa-solid fa-box-open text-sm"></i>
                    </div>
                    <div>
                        <span class="text-sm font-bold text-slate-800">Achados & Perdidos</span>
                        <span class="text-xs text-slate-500 block">Sistema Seguro com Logs de Auditoria & PDO</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-6 text-xs text-slate-500">
                    <a href="<?= $basePath ?>index.php" class="hover:text-blue-600 transition-colors">Registrar Objeto Perdido</a>
                    <a href="<?= $viewsPath ?>atendimento.php" class="hover:text-blue-600 transition-colors">Chat de Atendimento</a>
                    <?php if ($estaLogado): ?>
                        <a href="<?= $viewsPath ?>painel.php" class="hover:text-blue-600 transition-colors">Painel Administrativo</a>
                        <a href="<?= $viewsPath ?>historico.php" class="hover:text-blue-600 transition-colors">Logs de Auditoria</a>
                    <?php else: ?>
                        <a href="<?= $viewsPath ?>login.php" class="hover:text-blue-600 transition-colors">Login Funcionário</a>
                    <?php endif; ?>
                </div>

                <div class="text-xs text-slate-400 text-center md:text-right">
                    &copy; <?= date('Y') ?> Organizador de Achados e Perdidos. Todos os direitos reservados.
                </div>
            </div>
        </div>
    </footer>

    <!-- JAVASCRIPT GLOBAL PARA TOASTS E MODAIS -->
    <script>
        // ----------------------------------------------------
        // Menu Mobile Toggle
        // ----------------------------------------------------
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileMenuIcon = document.getElementById('mobileMenuIcon');

        if (mobileMenuBtn && mobileMenu) {
            mobileMenuBtn.addEventListener('click', () => {
                const isOpen = !mobileMenu.classList.contains('hidden');
                if (isOpen) {
                    mobileMenu.classList.add('hidden');
                    mobileMenuIcon.classList.remove('fa-xmark');
                    mobileMenuIcon.classList.add('fa-bars');
                } else {
                    mobileMenu.classList.remove('hidden');
                    mobileMenuIcon.classList.remove('fa-bars');
                    mobileMenuIcon.classList.add('fa-xmark');
                }
            });
        }

        // ----------------------------------------------------
        // SISTEMA DE TOASTS
        // Requisito: "Retorne sempre as mensagens de erros de forma claras na interface para o usuário (TOAST)"
        // ----------------------------------------------------
        function showToast(type = 'info', title = '', message = '', duration = 4500) {
            const container = document.getElementById('toastContainer');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = 'toast-enter pointer-events-auto flex items-start gap-3 p-4 bg-white rounded-2xl shadow-xl border overflow-hidden relative transition-all duration-300';

            let iconClass = 'fa-solid fa-circle-info text-blue-500 bg-blue-50 border-blue-100';
            let borderColor = 'border-blue-100';
            let barColor = 'bg-blue-500';

            if (type === 'sucesso' || type === 'success') {
                iconClass = 'fa-solid fa-circle-check text-emerald-600 bg-emerald-50 border-emerald-100';
                borderColor = 'border-emerald-200';
                barColor = 'bg-emerald-500';
            } else if (type === 'erro' || type === 'error') {
                iconClass = 'fa-solid fa-circle-exclamation text-rose-600 bg-rose-50 border-rose-100';
                borderColor = 'border-rose-200';
                barColor = 'bg-rose-500';
            } else if (type === 'aviso' || type === 'warning') {
                iconClass = 'fa-solid fa-triangle-exclamation text-amber-600 bg-amber-50 border-amber-100';
                borderColor = 'border-amber-200';
                barColor = 'bg-amber-500';
            }

            toast.classList.add(...borderColor.split(' '));

            toast.innerHTML = `
                <div class="w-9 h-9 rounded-xl border flex items-center justify-center shrink-0 ${iconClass}">
                    <i class="${iconClass.split(' ')[0]} ${iconClass.split(' ')[1]}"></i>
                </div>
                <div class="flex-1 pr-2">
                    ${title ? `<h4 class="text-sm font-bold text-slate-900 leading-tight">${title}</h4>` : ''}
                    <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">${message}</p>
                </div>
                <button type="button" class="text-slate-400 hover:text-slate-600 p-1 -mr-1 rounded-lg transition-colors close-toast-btn">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
                <div class="absolute bottom-0 left-0 h-1 ${barColor} toast-progress-bar" style="width: 100%; transition: width ${duration}ms linear;"></div>
            `;

            container.appendChild(toast);

            // Animar a barra de progresso
            setTimeout(() => {
                const bar = toast.querySelector('.toast-progress-bar');
                if (bar) bar.style.width = '0%';
            }, 10);

            const removeToast = () => {
                toast.classList.remove('toast-enter');
                toast.classList.add('toast-leave');
                setTimeout(() => {
                    if (toast.parentElement) toast.parentElement.removeChild(toast);
                }, 300);
            };

            const closeBtn = toast.querySelector('.close-toast-btn');
            if (closeBtn) closeBtn.addEventListener('click', removeToast);

            const timer = setTimeout(removeToast, duration);
        }

        // ----------------------------------------------------
        // SISTEMA DE MODAL (SUBSTITUI ALERTS E CONFIRMS NATIVOS)
        // Requisito: "sempre trate as mensagens de caixa de mensagens nativas do navegador em um MODAL"
        // ----------------------------------------------------
        let modalResolveCallback = null;

        function showAppModal({ title = 'Aviso', message = '', type = 'info', confirmText = 'OK', cancelText = 'Cancelar', showCancel = false } = {}) {
            return new Promise((resolve) => {
                const backdrop = document.getElementById('globalModalBackdrop');
                const card = document.getElementById('globalModalCard');
                const titleEl = document.getElementById('modalTitle');
                const messageEl = document.getElementById('modalMessage');
                const iconContainer = document.getElementById('modalIconContainer');
                const iconEl = document.getElementById('modalIcon');
                const btnConfirm = document.getElementById('modalBtnConfirm');
                const btnCancel = document.getElementById('modalBtnCancel');

                if (!backdrop || !card) return resolve(false);

                titleEl.textContent = title;
                messageEl.textContent = message;
                btnConfirm.textContent = confirmText;
                btnCancel.textContent = cancelText;

                // Estilos por tipo
                iconContainer.className = 'w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 ';
                iconEl.className = 'text-xl ';
                btnConfirm.className = 'px-5 py-2.5 text-sm font-semibold text-white rounded-xl transition-colors shadow-sm ';

                if (type === 'danger' || type === 'erro' || type === 'error') {
                    iconContainer.classList.add('bg-rose-100', 'text-rose-600');
                    iconEl.classList.add('fa-solid', 'fa-triangle-exclamation');
                    btnConfirm.classList.add('bg-rose-600', 'hover:bg-rose-700', 'shadow-rose-500/20');
                } else if (type === 'success' || type === 'sucesso') {
                    iconContainer.classList.add('bg-emerald-100', 'text-emerald-600');
                    iconEl.classList.add('fa-solid', 'fa-circle-check');
                    btnConfirm.classList.add('bg-emerald-600', 'hover:bg-emerald-700', 'shadow-emerald-500/20');
                } else {
                    iconContainer.classList.add('bg-blue-100', 'text-blue-600');
                    iconEl.classList.add('fa-solid', 'fa-circle-info');
                    btnConfirm.classList.add('bg-blue-600', 'hover:bg-blue-700', 'shadow-blue-500/20');
                }

                if (showCancel) {
                    btnCancel.classList.remove('hidden');
                } else {
                    btnCancel.classList.add('hidden');
                }

                // Exibir modal
                backdrop.classList.remove('opacity-0', 'pointer-events-none');
                backdrop.classList.add('opacity-100');
                card.classList.remove('scale-95');
                card.classList.add('scale-100');

                const closeModal = (confirmed) => {
                    backdrop.classList.add('opacity-0', 'pointer-events-none');
                    backdrop.classList.remove('opacity-100');
                    card.classList.add('scale-95');
                    card.classList.remove('scale-100');

                    btnConfirm.onclick = null;
                    btnCancel.onclick = null;
                    resolve(confirmed);
                };

                btnConfirm.onclick = () => closeModal(true);
                btnCancel.onclick = () => closeModal(false);
            });
        }

        // Sobrescrever window.alert nativo com nosso modal elegante
        window.alert = function(message) {
            return showAppModal({
                title: 'Informação',
                message: message,
                type: 'info',
                confirmText: 'Entendido'
            });
        };

        // Sobrescrever window.confirm nativo com nosso modal customizado
        window.confirm = function(message) {
            // Nota: window.confirm original é síncrono, para ações do usuário oferecemos showConfirmAsync ou helper de formulário
            return showAppModal({
                title: 'Confirmação',
                message: message,
                type: 'danger',
                confirmText: 'Confirmar',
                cancelText: 'Cancelar',
                showCancel: true
            });
        };

        // Helper para confirmação de formulários de exclusão ou logout com modal
        function handleFormSubmitConfirm(e, question, type = 'danger') {
            e.preventDefault();
            const form = e.target.closest('form');
            showAppModal({
                title: 'Confirmação',
                message: question,
                type: type,
                showCancel: true,
                confirmText: 'Sim, confirmar',
                cancelText: 'Cancelar'
            }).then((confirmed) => {
                if (confirmed && form) {
                    form.submit();
                }
            });
            return false;
        }

        // DISPARAR TOAST VINDO DA SESSÃO PHP
        <?php if (isset($_SESSION['toast'])): ?>
            document.addEventListener('DOMContentLoaded', () => {
                showToast(
                    <?= json_encode($_SESSION['toast']['tipo'] ?? 'info') ?>,
                    <?= json_encode($_SESSION['toast']['titulo'] ?? '') ?>,
                    <?= json_encode($_SESSION['toast']['mensagem'] ?? '') ?>
                );
            });
            <?php unset($_SESSION['toast']); ?>
        <?php endif; ?>
    </script>
</body>
</html>
