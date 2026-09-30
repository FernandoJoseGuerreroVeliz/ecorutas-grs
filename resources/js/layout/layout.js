document.addEventListener('DOMContentLoaded', () => {
    const layout = document.querySelector('.app-layout');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const overlay = document.getElementById('sidebarOverlay');
    const dropdownToggles = document.querySelectorAll('.nav-dropdown-toggle');

    // ==========================================================================
    // Theme Toggle (Claro / Oscuro) - Predeterminado: Oscuro (Paleta de la imagen)
    // ==========================================================================
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const themeIconSun = document.getElementById('themeIconSun');
    const themeIconMoon = document.getElementById('themeIconMoon');
    const colorP1 = document.getElementById('colorP1');
    const colorP2 = document.getElementById('colorP2');

    const updateThemeUI = (theme) => {
        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.classList.toggle('dark', theme === 'dark');
        if (themeIconSun && themeIconMoon && themeToggleBtn) {
            if (theme === 'dark') {
                themeIconSun.style.display = 'block';
                themeIconMoon.style.display = 'none';
                themeToggleBtn.setAttribute('title', 'Cambiar a modo claro');
                themeToggleBtn.setAttribute('aria-label', 'Cambiar a modo claro');
                colorP2?.classList.add('active');
                colorP1?.classList.remove('active');
            } else {
                themeIconSun.style.display = 'none';
                themeIconMoon.style.display = 'block';
                themeToggleBtn.setAttribute('title', 'Cambiar a modo oscuro');
                themeToggleBtn.setAttribute('aria-label', 'Cambiar a modo oscuro');
                colorP1?.classList.add('active');
                colorP2?.classList.remove('active');
            }
        }
    };

    // Obtener tema actual guardado o predeterminado oscuro (como en la imagen)
    const savedTheme = localStorage.getItem('theme') || 'dark';
    updateThemeUI(savedTheme);

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'dark';
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('theme', newTheme);
            updateThemeUI(newTheme);
        });
    }

    if (colorP1 && colorP2) {
        colorP1.addEventListener('click', () => {
            localStorage.setItem('theme', 'light');
            updateThemeUI('light');
        });

        colorP2.addEventListener('click', () => {
            localStorage.setItem('theme', 'dark');
            updateThemeUI('dark');
        });
    }

    // ==========================================================================
    // Real-time Clock Widget
    // ==========================================================================
    const clockTimeEl = document.getElementById('headerLiveClock');
    const clockDateEl = document.getElementById('headerLiveDate');

    const updateClock = () => {
        const now = new Date();
        let hours = now.getHours();
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        const ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        hours = hours ? String(hours).padStart(2, '0') : '12';

        if (clockTimeEl) {
            clockTimeEl.textContent = `${hours} : ${minutes} : ${seconds} ${ampm}`;
        }

        if (clockDateEl) {
            const days = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
            const months = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Dic'];
            const dayName = days[now.getDay()];
            const dayNum = now.getDate();
            const monthName = months[now.getMonth()];
            clockDateEl.textContent = `${dayName}, ${dayNum} ${monthName}.`;
        }
    };

    updateClock();
    setInterval(updateClock, 1000);

    // ==========================================================================
    // Font Selector (Poppins + Inter vs Outfit)
    // ==========================================================================
    const fontPoppins = document.getElementById('fontPoppins');
    const fontOutfit = document.getElementById('fontOutfit');

    const updateFontUI = (font) => {
        document.documentElement.setAttribute('data-font', font);
        localStorage.setItem('font', font);
        if (font === 'outfit') {
            fontOutfit?.classList.add('active');
            fontPoppins?.classList.remove('active');
        } else {
            fontPoppins?.classList.add('active');
            fontOutfit?.classList.remove('active');
        }
    };

    const savedFont = localStorage.getItem('font') || 'poppins';
    updateFontUI(savedFont);

    if (fontPoppins && fontOutfit) {
        fontPoppins.addEventListener('click', () => updateFontUI('poppins'));
        fontOutfit.addEventListener('click', () => updateFontUI('outfit'));
    }

    // ==========================================================================
    // Interactive Buttons y Modal Global
    // ==========================================================================
    window.mostrarAppModal = function ({
        title = 'Información',
        message = '',
        type = 'info',
        confirmText = 'Entendido',
        cancelText = null,
        onConfirm = null,
        onCancel = null
    } = {}) {
        const modal = document.getElementById('globalAppModal');
        if (!modal) {
            console.log(message);
            return;
        }

        const titleEl = document.getElementById('globalAppModalTitle');
        const msgEl = document.getElementById('globalAppModalMessage');
        const iconWrap = document.getElementById('globalAppModalIconWrap');
        const btnCancel = document.getElementById('btnGlobalAppModalCancel');
        const btnAccept = document.getElementById('btnGlobalAppModalAccept');

        if (titleEl) titleEl.textContent = title;
        if (msgEl) msgEl.textContent = message;

        if (iconWrap) {
            if (type === 'danger') {
                iconWrap.style.backgroundColor = '#fee2e2';
                iconWrap.style.color = '#dc2626';
                iconWrap.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                `;
            } else if (type === 'success') {
                iconWrap.style.backgroundColor = '#dcfce7';
                iconWrap.style.color = '#16a34a';
                iconWrap.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                `;
            } else if (type === 'warning') {
                iconWrap.style.backgroundColor = '#fef3c7';
                iconWrap.style.color = '#d97706';
                iconWrap.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                `;
            } else {
                iconWrap.style.backgroundColor = '#f1f7ed';
                iconWrap.style.color = '#2E3B23';
                iconWrap.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                `;
            }
        }

        if (btnAccept) {
            btnAccept.textContent = confirmText;
            btnAccept.className = (type === 'danger') ? 'btn-confirm-delete' : 'btn-modal-submit';
            btnAccept.onclick = () => {
                modal.classList.remove('active');
                if (typeof onConfirm === 'function') onConfirm();
            };
        }

        if (btnCancel) {
            if (cancelText) {
                btnCancel.textContent = cancelText;
                btnCancel.style.display = 'inline-block';
                btnCancel.onclick = () => {
                    modal.classList.remove('active');
                    if (typeof onCancel === 'function') onCancel();
                };
            } else {
                btnCancel.style.display = 'none';
            }
        }

        modal.classList.add('active');
    };

    const globalAppModal = document.getElementById('globalAppModal');
    if (globalAppModal) {
        globalAppModal.addEventListener('click', (e) => {
            if (e.target === globalAppModal) {
                globalAppModal.classList.remove('active');
            }
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && globalAppModal && globalAppModal.classList.contains('active')) {
            globalAppModal.classList.remove('active');
        }
    });

    const btnMarcacion = document.getElementById('btnMarcacionDiaria');
    if (btnMarcacion) {
        btnMarcacion.addEventListener('click', () => {
            window.mostrarAppModal({
                title: 'Marcación Diaria',
                message: 'Marcación diaria registrada correctamente para el turno actual de la jornada.',
                type: 'success',
                confirmText: 'Aceptar'
            });
        });
    }

    const btnIniciarRecorrido = document.getElementById('btnIniciarRecorrido');
    if (btnIniciarRecorrido) {
        btnIniciarRecorrido.addEventListener('click', () => {
            window.mostrarAppModal({
                title: 'Iniciar Recorrido',
                message: 'Iniciando recorrido programado en Sector Chiclayo Centro. Transmisión GPS activada.',
                type: 'info',
                confirmText: 'Entendido'
            });
        });
    }

    const floatingHelpBtn = document.getElementById('floatingHelpBtn');
    if (floatingHelpBtn) {
        floatingHelpBtn.addEventListener('click', () => {
            window.mostrarAppModal({
                title: 'Centro de Asistencia EcoRutas',
                message: 'Monitoreo en tiempo real, gestión de flota, reportes e incidencias operativas del servicio municipal.',
                type: 'info',
                confirmText: 'Entendido'
            });
        });
    }

    if (!layout || !toggleBtn) return;

    // ==========================================================================
    // Sidebar Collapsible & Responsive Drawer
    // ==========================================================================
    const isDesktop = () => window.innerWidth > 1024;
    const savedCollapsedState = localStorage.getItem('sidebar_collapsed') === 'true';

    if (isDesktop() && savedCollapsedState) {
        layout.classList.add('sidebar-collapsed');
    }

    // Toggle Sidebar
    toggleBtn.addEventListener('click', (e) => {
        e.preventDefault();
        if (isDesktop()) {
            layout.classList.toggle('sidebar-collapsed');
            const isCollapsed = layout.classList.contains('sidebar-collapsed');
            localStorage.setItem('sidebar_collapsed', isCollapsed);
        } else {
            layout.classList.toggle('mobile-sidebar-open');
        }
    });

    // Close mobile sidebar on overlay click
    if (overlay) {
        overlay.addEventListener('click', () => {
            layout.classList.remove('mobile-sidebar-open');
        });
    }

    // Close mobile sidebar on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && layout.classList.contains('mobile-sidebar-open')) {
            layout.classList.remove('mobile-sidebar-open');
        }
    });

    // Handle Dropdowns inside the Sidebar
    dropdownToggles.forEach(toggle => {
        toggle.addEventListener('click', (e) => {
            e.preventDefault();
            const parentDropdown = toggle.closest('.nav-dropdown');
            if (parentDropdown) {
                // If collapsed in desktop, expand sidebar first so submenu is visible
                if (isDesktop() && layout.classList.contains('sidebar-collapsed')) {
                    layout.classList.remove('sidebar-collapsed');
                    localStorage.setItem('sidebar_collapsed', 'false');
                }
                parentDropdown.classList.toggle('open');
            }
        });
    });

    // Responsive cleanup on resize
    window.addEventListener('resize', () => {
        if (isDesktop()) {
            layout.classList.remove('mobile-sidebar-open');
            if (localStorage.getItem('sidebar_collapsed') === 'true') {
                layout.classList.add('sidebar-collapsed');
            }
        } else {
            layout.classList.remove('sidebar-collapsed');
        }
    });
});
