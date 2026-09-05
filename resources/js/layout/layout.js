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
    // Interactive Buttons
    // ==========================================================================
    const btnMarcacion = document.getElementById('btnMarcacionDiaria');
    if (btnMarcacion) {
        btnMarcacion.addEventListener('click', () => {
            alert('Marcación Diaria registrada correctamente para el turno actual.');
        });
    }

    const btnIniciarRecorrido = document.getElementById('btnIniciarRecorrido');
    if (btnIniciarRecorrido) {
        btnIniciarRecorrido.addEventListener('click', () => {
            alert('Iniciando recorrido del día en Sector Chiclayo Centro...');
        });
    }

    const floatingHelpBtn = document.getElementById('floatingHelpBtn');
    if (floatingHelpBtn) {
        floatingHelpBtn.addEventListener('click', () => {
            alert('Centro de Ayuda EcoRutas: Monitoreo en tiempo real y asistencia técnica.');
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
