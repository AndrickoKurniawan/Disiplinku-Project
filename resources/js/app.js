document.addEventListener('DOMContentLoaded', () => {
    const closeAllDropdowns = (exceptMenu = null) => {
        document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
            if (menu !== exceptMenu) {
                menu.classList.add('hidden');
            }
        });
        document.querySelectorAll('[data-dropdown-toggle]').forEach((trigger) => {
            const targetId = trigger.getAttribute('data-dropdown-toggle');
            const targetMenu = targetId ? document.getElementById(targetId) : null;
            trigger.setAttribute('aria-expanded', targetMenu && !targetMenu.classList.contains('hidden') ? 'true' : 'false');
        });
    };

    document.querySelectorAll('[data-dropdown-toggle]').forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const targetId = trigger.getAttribute('data-dropdown-toggle');
            const menu = targetId ? document.getElementById(targetId) : null;
            if (!menu) {
                return;
            }
            const willOpen = menu.classList.contains('hidden');
            closeAllDropdowns(menu);
            menu.classList.toggle('hidden', !willOpen);
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    });

    document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
        menu.addEventListener('click', (event) => {
            event.stopPropagation();
        });
    });

    document.addEventListener('click', () => {
        closeAllDropdowns();
    });

    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');

    const openSidebar = () => {
        if (!sidebar || !backdrop) {
            return;
        }
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
        document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
    };

    const closeSidebar = () => {
        if (!sidebar || !backdrop) {
            return;
        }
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
        document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
    };

    document.querySelectorAll('[data-sidebar-open]').forEach((button) => {
        button.addEventListener('click', openSidebar);
    });

    document.querySelectorAll('[data-sidebar-close]').forEach((button) => {
        button.addEventListener('click', closeSidebar);
    });

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllDropdowns();
            closeSidebar();
        }
    });

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const inputId = button.getAttribute('data-password-toggle');
            const input = inputId ? document.getElementById(inputId) : null;
            if (!input) {
                return;
            }
            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');

            const showIcon = button.querySelector('[data-icon-show]');
            const hideIcon = button.querySelector('[data-icon-hide]');
            if (showIcon && hideIcon) {
                showIcon.classList.toggle('hidden', isPassword);
                hideIcon.classList.toggle('hidden', !isPassword);
            }
        });
    });

    document.querySelectorAll('[data-alert-dismiss]').forEach((button) => {
        button.addEventListener('click', () => {
            const alertBox = button.closest('[data-alert-box]');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });
});
