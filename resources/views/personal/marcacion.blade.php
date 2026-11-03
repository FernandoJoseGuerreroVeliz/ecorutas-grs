<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Marcación Diaria - EcoRutas</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
            background: #FAF7EE;
            color: #1f2937;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .marcacion-brand-top {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            margin-bottom: 1.25rem;
            color: #2E3B23;
            font-weight: 800;
            font-size: 1.25rem;
        }
        .marcacion-brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #2E3B23;
            color: #F6D998;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .marcacion-card-standalone {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border: 1px solid #d5e0cd;
            border-radius: 20px;
            box-shadow: 0 16px 40px rgba(46, 59, 35, 0.10);
            overflow: hidden;
        }
        .marcacion-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.35rem 1.5rem;
            border-bottom: 1px solid #edebe1;
            background: #ffffff;
        }
        .marcacion-card-header-left {
            display: flex;
            align-items: center;
            gap: 0.9rem;
        }
        .marcacion-icon-badge {
            width: 46px;
            height: 46px;
            border-radius: 13px;
            background: #F6D998;
            color: #2E3B23;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        .marcacion-title {
            margin: 0;
            font-size: 1.22rem;
            font-weight: 800;
            color: #2E3B23;
            line-height: 1.2;
        }
        .marcacion-subtitle {
            margin: 0.2rem 0 0 0;
            font-size: 0.83rem;
            color: #64748b;
        }
        .marcacion-card-body {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1.1rem;
        }
        .marcacion-clock-display {
            background: #f9fbf7;
            border: 1px solid #d5e0cd;
            border-radius: 14px;
            padding: 1.25rem 1rem;
            text-align: center;
        }
        .marcacion-clock-time {
            font-size: 2.15rem;
            font-weight: 800;
            color: #2E3B23;
            letter-spacing: 0.02em;
            line-height: 1.15;
        }
        .marcacion-clock-date {
            margin-top: 0.35rem;
            font-size: 0.86rem;
            font-weight: 600;
            color: #5c7340;
            text-transform: capitalize;
        }
        .form-group-custom {
            display: flex;
            flex-direction: column;
            gap: 0.38rem;
        }
        .form-label-custom {
            font-size: 0.84rem;
            font-weight: 700;
            color: #2E3B23;
        }
        .form-label-custom .req {
            color: #dc2626;
        }
        .form-control-custom {
            width: 100%;
            height: 48px;
            padding: 0.65rem 0.95rem;
            border: 1px solid #d5e0cd;
            border-radius: 12px;
            background: #f9fbf7;
            color: #1f2937;
            font-family: inherit;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.18s ease;
        }
        .form-control-custom:focus {
            border-color: #6B8F47;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(107, 143, 71, 0.18);
        }
        .form-control-custom.is-invalid {
            border-color: #dc2626;
            background: #fef2f2;
        }
        .marcacion-dni-large {
            text-align: center;
            font-size: 1.12rem;
            font-weight: 700;
            letter-spacing: 0.08em;
        }
        .form-error-text {
            font-size: 0.76rem;
            color: #dc2626;
            font-weight: 600;
            min-height: 0.9rem;
        }
        .marcacion-card-footer {
            padding: 1.1rem 1.5rem;
            background: #f9fbf7;
            border-top: 1px solid #edebe1;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.75rem;
        }
        .btn-cancel-clean {
            height: 42px;
            padding: 0 1.2rem;
            border-radius: 10px;
            border: 1px solid #d5e0cd;
            background: #ffffff;
            color: #334155;
            font-family: inherit;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-cancel-clean:hover {
            background: #f1f5f9;
        }
        .btn-submit-clean {
            height: 42px;
            padding: 0 1.35rem;
            border-radius: 10px;
            border: none;
            background: #6B8F47;
            color: #ffffff;
            font-family: inherit;
            font-size: 0.88rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: all 0.15s ease;
            box-shadow: 0 4px 10px rgba(107, 143, 71, 0.25);
        }
        .btn-submit-clean:hover {
            background: #587838;
        }
        .btn-submit-clean:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }
        .marcacion-success-banner {
            display: none;
            background: #dcfce7;
            border: 1px solid #86efac;
            color: #166534;
            border-radius: 12px;
            padding: 0.85rem 1rem;
            font-size: 0.84rem;
            font-weight: 600;
            line-height: 1.4;
        }
    </style>
</head>
<body>
    <div class="marcacion-brand-top">
        <span class="marcacion-brand-icon">
            <i class="fa-solid fa-truck-fast"></i>
        </span>
        <span>EcoRutas</span>
    </div>

    <div class="marcacion-card-standalone">
        <div class="marcacion-card-header">
            <div class="marcacion-card-header-left">
                <div class="marcacion-icon-badge">
                    <i class="fa-regular fa-clock"></i>
                </div>
                <div>
                    <h1 class="marcacion-title">Marcación Diaria</h1>
                    <p class="marcacion-subtitle">Registre su ingreso o salida con DNI y clave</p>
                </div>
            </div>
        </div>

        <form id="formMarcacionPagina" action="{{ route('personal.asistencias.marcacion') }}" method="POST" autocomplete="off">
            @csrf
            <div class="marcacion-card-body">
                <div class="marcacion-clock-display">
                    <div class="marcacion-clock-time" id="pageMarcacionReloj">--:--:--</div>
                    <div class="marcacion-clock-date" id="pageMarcacionFecha">Cargando fecha...</div>
                </div>

                <div id="pageMarcacionSuccessBanner" class="marcacion-success-banner"></div>

                <div class="form-group-custom">
                    <label for="page_marcacion_dni" class="form-label-custom">DNI <span class="req">*</span></label>
                    <input
                        type="text"
                        id="page_marcacion_dni"
                        name="dni"
                        maxlength="8"
                        inputmode="numeric"
                        class="form-control-custom marcacion-dni-large"
                        placeholder="8 dígitos del DNI"
                        required
                        autofocus
                        autocomplete="off"
                    >
                    <span class="form-error-text" id="err_page_marcacion_dni"></span>
                </div>

                <div class="form-group-custom">
                    <label for="page_marcacion_password" class="form-label-custom">Contraseña <span class="req">*</span></label>
                    <input
                        type="password"
                        id="page_marcacion_password"
                        name="password"
                        class="form-control-custom"
                        placeholder="Contraseña personal"
                        required
                        autocomplete="new-password"
                    >
                    <span class="form-error-text" id="err_page_marcacion_password"></span>
                </div>
            </div>

            <div class="marcacion-card-footer">
                <button type="button" class="btn-cancel-clean" id="btnLimpiarMarcacionPagina">
                    Cancelar
                </button>
                <button type="submit" class="btn-submit-clean" id="btnSubmitMarcacionPagina">
                    <i class="fa-solid fa-check"></i>
                    <span>Registrar Marcación</span>
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const relojEl = document.getElementById('pageMarcacionReloj');
            const fechaEl = document.getElementById('pageMarcacionFecha');
            const dniInput = document.getElementById('page_marcacion_dni');
            const passInput = document.getElementById('page_marcacion_password');
            const errDni = document.getElementById('err_page_marcacion_dni');
            const errPass = document.getElementById('err_page_marcacion_password');
            const form = document.getElementById('formMarcacionPagina');
            const banner = document.getElementById('pageMarcacionSuccessBanner');

            function actualizarRelojPagina() {
                const ahora = new Date();
                if (relojEl) {
                    relojEl.textContent = ahora.toLocaleTimeString('es-PE', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: true
                    });
                }
                if (fechaEl) {
                    fechaEl.textContent = ahora.toLocaleDateString('es-PE', {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    });
                }
            }

            actualizarRelojPagina();
            setInterval(actualizarRelojPagina, 1000);

            dniInput.addEventListener('input', function () {
                this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8);
            });

            function limpiarErrores() {
                errDni.textContent = '';
                errPass.textContent = '';
                dniInput.classList.remove('is-invalid');
                passInput.classList.remove('is-invalid');
            }

            document.getElementById('btnLimpiarMarcacionPagina').addEventListener('click', function () {
                form.reset();
                limpiarErrores();
                banner.style.display = 'none';
                dniInput.focus();
            });

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                limpiarErrores();
                banner.style.display = 'none';

                const btn = document.getElementById('btnSubmitMarcacionPagina');
                const originalHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Procesando...</span>';

                try {
                    const respuesta = await fetch(form.getAttribute('action'), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        },
                        body: new FormData(form)
                    });

                    const data = await respuesta.json().catch(() => ({}));

                    if (respuesta.ok && data.success) {
                        form.reset();
                        banner.innerHTML = `<i class="fa-solid fa-circle-check" style="margin-right: 0.4rem;"></i> ${data.message}`;
                        banner.style.display = 'block';

                        if (typeof BroadcastChannel !== 'undefined') {
                            try {
                                const bc = new BroadcastChannel('ecorutas_asistencias_channel');
                                bc.postMessage({ type: 'marcacion:registrada', data: data });
                                bc.close();
                            } catch (e) {}
                        }

                        Swal.fire({
                            icon: 'success',
                            title: '¡Marcación Exitosa!',
                            text: data.message,
                            timer: 2600,
                            showConfirmButton: false
                        });
                        dniInput.focus();
                    } else if (respuesta.status === 422 && data.errors) {
                        if (data.errors.dni) {
                            errDni.textContent = data.errors.dni[0];
                            dniInput.classList.add('is-invalid');
                        }
                        if (data.errors.password) {
                            errPass.textContent = data.errors.password[0];
                            passInput.classList.add('is-invalid');
                        }
                    } else {
                        Swal.fire({
                            icon: respuesta.status === 404 ? 'error' : 'warning',
                            title: respuesta.status === 404 ? 'No encontrado' : 'Atención',
                            text: data.message || 'No se pudo registrar la marcación.',
                            confirmButtonColor: '#6B8F47'
                        });
                    }
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo conectar con el servidor.',
                        confirmButtonColor: '#6B8F47'
                    });
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            });
        });
    </script>
</body>
</html>
