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

    const updateThemeUI = (theme) => {
        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.classList.toggle('dark', theme === 'dark');
        if (themeIconSun && themeIconMoon && themeToggleBtn) {
            if (theme === 'dark') {
                themeIconSun.style.display = 'block';
                themeIconMoon.style.display = 'none';
                themeToggleBtn.setAttribute('title', 'Cambiar a modo claro');
                themeToggleBtn.setAttribute('aria-label', 'Cambiar a modo claro');
            } else {
                themeIconSun.style.display = 'none';
                themeIconMoon.style.display = 'block';
                themeToggleBtn.setAttribute('title', 'Cambiar a modo oscuro');
                themeToggleBtn.setAttribute('aria-label', 'Cambiar a modo oscuro');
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

    // ==========================================================================
    // Marcación Diaria (DNI + Clave): modal global disponible en todo el sistema
    // ==========================================================================
    const modalMarcacion = document.getElementById('modalMarcacion');
    const formMarcacion = document.getElementById('formMarcacion');
    let relojMarcacionTimer = null;

    const actualizarRelojMarcacion = () => {
        const ahora = new Date();
        const reloj = document.getElementById('marcacionReloj');
        const fecha = document.getElementById('marcacionFecha');
        if (reloj) {
            reloj.textContent = ahora.toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
        }
        if (fecha) {
            fecha.textContent = ahora.toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        }
    };

    const limpiarErroresMarcacion = () => {
        document.getElementById('err_marcacion_dni').textContent = '';
        document.getElementById('err_marcacion_password').textContent = '';
        formMarcacion.querySelectorAll('.form-control-custom').forEach(el => el.classList.remove('is-invalid'));
    };

    window.abrirMarcacion = function () {
        if (!modalMarcacion || !formMarcacion) return;
        formMarcacion.reset();
        limpiarErroresMarcacion();
        actualizarRelojMarcacion();
        clearInterval(relojMarcacionTimer);
        relojMarcacionTimer = setInterval(actualizarRelojMarcacion, 1000);
        modalMarcacion.classList.add('active');
        setTimeout(() => document.getElementById('marcacion_dni')?.focus(), 150);
    };

    window.cerrarMarcacion = function () {
        if (!modalMarcacion) return;
        modalMarcacion.classList.remove('active');
        clearInterval(relojMarcacionTimer);
    };

    const btnMarcacion = document.getElementById('btnMarcacionDiaria');
    if (btnMarcacion) {
        btnMarcacion.addEventListener('click', () => window.abrirMarcacion());
    }

    if (modalMarcacion && formMarcacion) {
        document.getElementById('btnCerrarMarcacion')?.addEventListener('click', () => window.cerrarMarcacion());
        document.getElementById('btnCancelarMarcacion')?.addEventListener('click', () => window.cerrarMarcacion());

        modalMarcacion.addEventListener('click', (e) => {
            if (e.target === modalMarcacion) window.cerrarMarcacion();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modalMarcacion.classList.contains('active')) window.cerrarMarcacion();
        });

        // Solo números en el DNI
        document.getElementById('marcacion_dni')?.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8);
        });

        formMarcacion.addEventListener('submit', async function (e) {
            e.preventDefault();
            limpiarErroresMarcacion();

            const btn = document.getElementById('btnSubmitMarcacion');
            const textoOriginal = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Procesando...</span>';

            try {
                const respuesta = await fetch(formMarcacion.getAttribute('action'), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: new FormData(formMarcacion)
                });
                const data = await respuesta.json().catch(() => ({}));

                if (respuesta.ok && data.success) {
                    window.cerrarMarcacion();
                    Swal.fire({ icon: 'success', title: 'Marcación exitosa', text: data.message, timer: 2500, showConfirmButton: false });
                    // Las páginas que muestran asistencias (por ejemplo, Control de Asistencias) se actualizan con este evento
                    document.dispatchEvent(new CustomEvent('marcacion:registrada', { detail: data }));
                } else if (respuesta.status === 422 && data.errors) {
                    for (const campo in data.errors) {
                        const span = document.getElementById('err_marcacion_' + campo);
                        if (span) span.textContent = data.errors[campo][0];
                        document.getElementById('marcacion_' + campo)?.classList.add('is-invalid');
                    }
                } else if (data.message) {
                    Swal.fire({
                        icon: respuesta.status === 404 ? 'error' : 'warning',
                        title: respuesta.status === 404 ? 'No encontrado' : 'Atención',
                        text: data.message
                    });
                } else {
                    Swal.fire('Error', 'Ocurrió un error al procesar la marcación.', 'error');
                }
            } catch (err) {
                Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = textoOriginal;
            }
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
