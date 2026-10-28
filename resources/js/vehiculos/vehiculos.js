document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const defaultImageUrl = '/storage/images/default-vehicle.jpg';

    // Elementos de la barra de búsqueda y filtros
    const searchInput = document.getElementById('searchVehiculosInput');
    const filterPills = document.querySelectorAll('.filter-pill-btn');
    const counterText = document.getElementById('vehiculosCounterText');
    const cards = Array.from(document.querySelectorAll('.vehiculo-card'));
    const searchEmptyState = document.getElementById('vehiculosSearchEmptyState');

    let currentFilterStatus = 'Todos';
    let currentSearchTerm = '';

    // Filtrado en vivo de tarjetas
    function applyFilters() {
        let visibleCount = 0;
        const query = currentSearchTerm.toLowerCase().trim();

        cards.forEach(card => {
            const status = card.getAttribute('data-status') || '';
            const searchData = (card.getAttribute('data-search') || '').toLowerCase();

            const matchesStatus = (currentFilterStatus === 'Todos' || status === currentFilterStatus);
            const matchesSearch = (!query || searchData.includes(query));

            if (matchesStatus && matchesSearch) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        if (counterText) {
            counterText.textContent = `${visibleCount} de ${cards.length} vehículos`;
        }

        if (searchEmptyState) {
            searchEmptyState.style.display = (visibleCount === 0 && cards.length > 0) ? 'block' : 'none';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function (e) {
            currentSearchTerm = e.target.value;
            applyFilters();
        });
    }

    filterPills.forEach(pill => {
        pill.addEventListener('click', function () {
            filterPills.forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            currentFilterStatus = this.getAttribute('data-filter') || 'Todos';
            applyFilters();
        });
    });

    // Modales
    const modalVehiculo = document.getElementById('modalVehiculo');
    const modalVehiculoForm = document.getElementById('modalVehiculoForm');
    const modalTitle = document.getElementById('modalVehiculoTitle');
    const modalSubtitle = document.getElementById('modalVehiculoSubtitle');
    const modalMethodContainer = document.getElementById('modalMethodContainer');
    const btnOpenCreate = document.getElementById('btnOpenCreateVehiculo');
    const btnCloseModal = document.getElementById('btnCloseModalVehiculo');
    const btnCancelModal = document.getElementById('btnCancelModalVehiculo');
    const btnSubmitModalVehiculo = document.getElementById('btnSubmitModalVehiculo');
    let isViewMode = false;

    // Campos técnicos del formulario
    const inputId = document.getElementById('field_id');
    const inputCodigo = document.getElementById('field_codigo');
    const inputPlaca = document.getElementById('field_placa');
    const selectModelo = document.getElementById('field_modelo_id');
    const inputColorId = document.getElementById('field_color_id');
    const selectTipoId = document.getElementById('field_tipo_id');
    const inputTipo = document.getElementById('field_tipo');
    const inputAnio = document.getElementById('field_anio');
    const inputCapacidad = document.getElementById('field_capacidad');
    const inputCapacidadCargaTn = document.getElementById('field_capacidad_carga_tn');
    const inputCapacidadCombustible = document.getElementById('field_capacidad_combustible');
    const inputCapacidadCompactacion = document.getElementById('field_capacidad_compactacion');
    const inputCapacidadPersonas = document.getElementById('field_capacidad_personas');
    const inputDescripcion = document.getElementById('field_descripcion');
    const selectEstado = document.getElementById('field_estado');
    const inputSetPrincipalId = document.getElementById('field_set_principal_imagen_id');

    if (inputPlaca) {
        inputPlaca.addEventListener('input', function () {
            this.value = this.value.toUpperCase();
        });
    }

    if (inputCodigo) {
        inputCodigo.addEventListener('input', function () {
            this.value = this.value.toUpperCase();
        });
    }

    // Selector Personalizado de Color con círculo de muestra
    const customColorSelect = document.getElementById('customColorSelect');
    const customColorTrigger = document.getElementById('customColorTrigger');
    const customColorMenu = document.getElementById('customColorMenu');
    const selectedColorSwatch = document.getElementById('selectedColorSwatch');
    const selectedColorName = document.getElementById('selectedColorName');
    const colorOptionItems = document.querySelectorAll('.custom-color-option');

    function setSelectedColor(colorId, colorNombre, colorHex) {
        if (inputColorId) inputColorId.value = colorId || '';
        if (selectedColorSwatch) {
            selectedColorSwatch.style.backgroundColor = colorHex || '#cbd5e1';
        }
        if (selectedColorName) {
            selectedColorName.textContent = colorNombre || '-- Seleccionar color --';
        }
        colorOptionItems.forEach(opt => {
            const isMatch = colorId && opt.getAttribute('data-id') === String(colorId);
            opt.classList.toggle('is-selected', Boolean(isMatch));
        });
    }

    if (customColorTrigger && customColorSelect) {
        customColorTrigger.addEventListener('click', function (e) {
            e.stopPropagation();
            customColorSelect.classList.toggle('is-open');
            const isOpen = customColorSelect.classList.contains('is-open');
            customColorTrigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    colorOptionItems.forEach(opt => {
        opt.addEventListener('click', function (e) {
            e.stopPropagation();
            const id = this.getAttribute('data-id');
            const nombre = this.getAttribute('data-nombre');
            const hex = this.getAttribute('data-hex');
            setSelectedColor(id, nombre, hex);
            if (customColorSelect) {
                customColorSelect.classList.remove('is-open');
                customColorTrigger?.setAttribute('aria-expanded', 'false');
            }
        });
    });

    document.addEventListener('click', function (e) {
        if (customColorSelect && !customColorSelect.contains(e.target)) {
            customColorSelect.classList.remove('is-open');
            customColorTrigger?.setAttribute('aria-expanded', 'false');
        }
    });

    // Galería 1:N en el modal
    const modalImagePreview = document.getElementById('modalImagePreview');
    const previewImageBadge = document.getElementById('previewImageBadge');
    const modalGalleryTray = document.getElementById('modalGalleryTray');
    const modalGalleryCount = document.getElementById('modalGalleryCount');
    const dropzone = document.getElementById('modalDropzone');
    const inputImagenes = document.getElementById('field_imagenes');
    const btnResetDefaultImg = document.getElementById('btnResetDefaultImg');
    const btnMakeCover = document.getElementById('btnMakeCover');
    const badgeCurrentCover = document.getElementById('badgeCurrentCover');
    const inputPrincipalIndex = document.getElementById('field_principal_imagen_index');
    const inputPrincipalName = document.getElementById('field_principal_imagen_name');
    const inputPrincipalIdentifier = document.getElementById('field_principal_imagen_identifier');

    let currentVehicleImages = [];
    let currentPreviewedImage = null;
    let currentActiveVehiculoId = null;

    function updatePreviewDisplay() {
        if (!currentPreviewedImage) {
            if (modalImagePreview) modalImagePreview.src = defaultImageUrl;
            if (previewImageBadge) previewImageBadge.textContent = 'Foto Oficial';
            if (btnMakeCover) btnMakeCover.style.display = 'none';
            if (badgeCurrentCover) badgeCurrentCover.style.display = 'none';
            return;
        }

        if (modalImagePreview) modalImagePreview.src = currentPreviewedImage.url;

        if (isViewMode) {
            if (previewImageBadge) previewImageBadge.textContent = currentPreviewedImage.es_principal ? 'Portada Oficial' : 'Vista Previa';
            if (btnMakeCover) btnMakeCover.style.display = 'none';
            if (badgeCurrentCover) badgeCurrentCover.style.display = currentPreviewedImage.es_principal ? 'inline-flex' : 'none';
        } else if (currentPreviewedImage.es_principal) {
            if (previewImageBadge) previewImageBadge.textContent = 'Portada Oficial';
            if (btnMakeCover) btnMakeCover.style.display = 'none';
            if (badgeCurrentCover) badgeCurrentCover.style.display = 'inline-flex';
        } else {
            if (previewImageBadge) previewImageBadge.textContent = 'Vista Previa';
            if (btnMakeCover) btnMakeCover.style.display = 'inline-flex';
            if (badgeCurrentCover) badgeCurrentCover.style.display = 'none';
        }
    }

    function syncFormImages() {
        const newImages = currentVehicleImages.filter(im => im.file instanceof File);

        // Sincronizar al input nativo usando DataTransfer
        try {
            if (inputImagenes) {
                const dt = new DataTransfer();
                newImages.forEach(im => {
                    dt.items.add(im.file);
                });
                inputImagenes.files = dt.files;
            }
        } catch (err) {
            console.warn('DataTransfer no soportado:', err);
        }

        // Determinar imagen principal
        const principalImg = currentVehicleImages.find(im => im.es_principal);

        if (principalImg) {
            if (String(principalImg.id).startsWith('temp_')) {
                const newIdx = newImages.findIndex(im => im.id === principalImg.id);
                if (inputPrincipalIndex) inputPrincipalIndex.value = newIdx >= 0 ? newIdx : 0;
                if (inputPrincipalName) inputPrincipalName.value = principalImg.name || (principalImg.file ? principalImg.file.name : '');
                if (inputPrincipalIdentifier) inputPrincipalIdentifier.value = principalImg.id;
                if (inputSetPrincipalId) inputSetPrincipalId.value = '';
            } else {
                if (inputSetPrincipalId) inputSetPrincipalId.value = principalImg.id;
                if (inputPrincipalIndex) inputPrincipalIndex.value = '-1';
                if (inputPrincipalName) inputPrincipalName.value = '';
                if (inputPrincipalIdentifier) inputPrincipalIdentifier.value = '';
            }
        } else if (newImages.length > 0) {
            newImages[0].es_principal = true;
            if (inputPrincipalIndex) inputPrincipalIndex.value = '0';
            if (inputPrincipalName) inputPrincipalName.value = newImages[0].name || newImages[0].file.name;
            if (inputPrincipalIdentifier) inputPrincipalIdentifier.value = newImages[0].id;
        }
    }

    if (modalVehiculoForm) {
        modalVehiculoForm.addEventListener('submit', function (e) {
            e.preventDefault();

            if (inputColorId && !inputColorId.value) {
                mostrarToast('Por favor seleccione un color de identificación del catálogo.', 'error');
                if (customColorSelect) {
                    customColorSelect.classList.add('is-open');
                    customColorTrigger?.focus();
                }
                return false;
            }

            if (inputPlaca) {
                const placaVal = inputPlaca.value.trim().toUpperCase();
                const placaRegex = /^([A-Z0-9]{6}|[A-Z0-9]{2}-[A-Z0-9]{4}|[A-Z0-9]{3}-[A-Z0-9]{3})$/;
                if (!placaRegex.test(placaVal)) {
                    mostrarToast('La placa debe tener un formato válido: XXXXXX, XX-XXXX o XXX-XXX (ej: ABC123, AB-4589, EAB-123).', 'error');
                    inputPlaca.focus();
                    return false;
                }
            }

            if (inputAnio && inputAnio.value) {
                const maxYear = new Date().getFullYear();
                const anioVal = parseInt(inputAnio.value, 10);
                if (anioVal > maxYear) {
                    mostrarToast(`El año del vehículo no puede ser mayor al año actual (${maxYear}).`, 'error');
                    inputAnio.focus();
                    return false;
                }
            }

            syncFormImages();

            const formData = new FormData(modalVehiculoForm);
            formData.delete('imagenes[]');

            const newImages = currentVehicleImages.filter(im => im.file instanceof File);
            newImages.forEach(im => {
                formData.append('imagenes[]', im.file);
            });

            const principalImg = currentVehicleImages.find(im => im.es_principal);
            if (principalImg) {
                if (String(principalImg.id).startsWith('temp_')) {
                    const principalIdx = newImages.findIndex(im => im.id === principalImg.id);
                    formData.set('principal_imagen_index', principalIdx >= 0 ? principalIdx : 0);
                    formData.set('principal_imagen_name', principalImg.name || (principalImg.file ? principalImg.file.name : ''));
                    formData.set('principal_imagen_identifier', principalImg.id);
                } else {
                    formData.set('set_principal_imagen_id', principalImg.id);
                    formData.set('principal_imagen_index', '-1');
                }
            }

            const btnSubmit = document.getElementById('btnSubmitModalVehiculo');
            if (btnSubmit) btnSubmit.disabled = true;

            const isEdit = Boolean(currentActiveVehiculoId);
            const loadingTitle = isEdit ? 'Actualizando vehículo...' : 'Guardando vehículo...';
            const loadingText = newImages.length > 0
                ? `Subiendo ${newImages.length} ${newImages.length === 1 ? 'fotografía' : 'fotografías'} y guardando datos...`
                : 'Guardando datos en el servidor...';

            if (window.AppAlert) {
                AppAlert.loading(loadingTitle, loadingText);
            } else if (window.Swal) {
                Swal.fire({
                    title: loadingTitle,
                    text: loadingText,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => { Swal.showLoading(); }
                });
            }

            fetch(modalVehiculoForm.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: formData
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw data;
                }
                return data;
            })
            .then(data => {
                if (window.Swal) {
                    Swal.fire({
                        icon: 'success',
                        title: isEdit ? '¡Vehículo Actualizado!' : '¡Vehículo Registrado!',
                        text: data.message || 'La unidad y sus fotografías se guardaron exitosamente.',
                        confirmButtonColor: '#16a34a',
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    mostrarToast(data.message || 'Vehículo guardado correctamente.', 'success');
                    setTimeout(() => window.location.reload(), 1000);
                }
            })
            .catch(err => {
                console.error('Error guardando vehículo:', err);
                let errMsg = 'Ocurrió un error al guardar el vehículo.';
                if (err && err.errors) {
                    const firstKey = Object.keys(err.errors)[0];
                    errMsg = err.errors[firstKey][0] || errMsg;
                } else if (err && err.message) {
                    errMsg = err.message;
                }

                if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al guardar',
                        text: errMsg,
                        confirmButtonColor: '#16a34a'
                    });
                } else {
                    mostrarToast(errMsg, 'error');
                }
            })
            .finally(() => {
                if (btnSubmit) btnSubmit.disabled = false;
            });
        });
    }

    function openModal(modal) {
        if (!modal) return;
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.remove('active');
        if (!document.querySelector('.modal-overlay.active')) {
            document.body.style.overflow = '';
        }
        if (customColorSelect) {
            customColorSelect.classList.remove('is-open');
            customColorTrigger?.setAttribute('aria-expanded', 'false');
        }
    }

    // Modal de confirmación para fotografías
    const modalConfirmFoto = document.getElementById('modalConfirmFoto');
    const confirmFotoTitle = document.getElementById('confirmFotoTitle');
    const confirmFotoDesc = document.getElementById('confirmFotoDesc');
    const btnCancelConfirmFoto = document.getElementById('btnCancelConfirmFoto');
    const btnAcceptConfirmFoto = document.getElementById('btnAcceptConfirmFoto');
    let onConfirmFotoCallback = null;

    function abrirModalConfirmFoto({ title, desc, btnText = 'Sí, eliminar', isDanger = true, onConfirm }) {
        if (!modalConfirmFoto) {
            if (typeof onConfirm === 'function') onConfirm();
            return;
        }
        if (confirmFotoTitle) confirmFotoTitle.textContent = title;
        if (confirmFotoDesc) confirmFotoDesc.textContent = desc;
        if (btnAcceptConfirmFoto) {
            btnAcceptConfirmFoto.textContent = btnText;
            btnAcceptConfirmFoto.className = isDanger ? 'btn-confirm-delete' : 'btn-modal-submit';
        }
        onConfirmFotoCallback = onConfirm;
        openModal(modalConfirmFoto);
    }

    if (btnCancelConfirmFoto) {
        btnCancelConfirmFoto.addEventListener('click', () => {
            closeModal(modalConfirmFoto);
            onConfirmFotoCallback = null;
        });
    }

    if (btnAcceptConfirmFoto) {
        btnAcceptConfirmFoto.addEventListener('click', () => {
            const callback = onConfirmFotoCallback;
            onConfirmFotoCallback = null;
            closeModal(modalConfirmFoto);
            if (typeof callback === 'function') {
                callback();
            }
        });
    }

    // Modal de confirmación para cambio de estado operativo
    const modalConfirmEstado = document.getElementById('modalConfirmEstado');
    const confirmEstadoTitle = document.getElementById('confirmEstadoTitle');
    const confirmEstadoDesc = document.getElementById('confirmEstadoDesc');
    const confirmEstadoIconWrap = document.getElementById('confirmEstadoIconWrap');
    const btnCancelConfirmEstado = document.getElementById('btnCancelConfirmEstado');
    const btnAcceptConfirmEstado = document.getElementById('btnAcceptConfirmEstado');
    let onConfirmEstadoCallback = null;

    function abrirModalConfirmEstado({ title, desc, nuevoEstado, onConfirm }) {
        if (!modalConfirmEstado) {
            if (typeof onConfirm === 'function') onConfirm();
            return;
        }

        if (confirmEstadoTitle) confirmEstadoTitle.textContent = title || '¿Cambiar estado operativo?';
        if (confirmEstadoDesc) confirmEstadoDesc.innerHTML = desc;

        if (confirmEstadoIconWrap) {
            if (nuevoEstado === 'Disponible') {
                confirmEstadoIconWrap.style.backgroundColor = '#dcfce7';
                confirmEstadoIconWrap.style.color = '#16a34a';
                confirmEstadoIconWrap.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                `;
            } else if (nuevoEstado === 'En recorrido') {
                confirmEstadoIconWrap.style.backgroundColor = '#dbeafe';
                confirmEstadoIconWrap.style.color = '#2563eb';
                confirmEstadoIconWrap.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                `;
            } else {
                confirmEstadoIconWrap.style.backgroundColor = '#fef3c7';
                confirmEstadoIconWrap.style.color = '#d97706';
                confirmEstadoIconWrap.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                `;
            }
        }

        if (btnAcceptConfirmEstado) {
            btnAcceptConfirmEstado.textContent = `Cambiar a ${nuevoEstado}`;
            if (nuevoEstado === 'Disponible') {
                btnAcceptConfirmEstado.style.backgroundColor = '#16a34a';
            } else if (nuevoEstado === 'En recorrido') {
                btnAcceptConfirmEstado.style.backgroundColor = '#2563eb';
            } else {
                btnAcceptConfirmEstado.style.backgroundColor = '#d97706';
            }
        }

        onConfirmEstadoCallback = onConfirm;
        openModal(modalConfirmEstado);
    }

    if (btnCancelConfirmEstado) {
        btnCancelConfirmEstado.addEventListener('click', () => {
            closeModal(modalConfirmEstado);
            onConfirmEstadoCallback = null;
        });
    }

    if (btnAcceptConfirmEstado) {
        btnAcceptConfirmEstado.addEventListener('click', () => {
            const callback = onConfirmEstadoCallback;
            onConfirmEstadoCallback = null;
            closeModal(modalConfirmEstado);
            if (typeof callback === 'function') {
                callback();
            }
        });
    }

    function setFormFieldsDisabled(disabled) {
        const fieldsToToggle = [
            inputCodigo,
            inputPlaca,
            selectModelo,
            selectTipoId,
            inputAnio,
            inputCapacidad,
            inputCapacidadCargaTn,
            inputCapacidadCombustible,
            inputCapacidadCompactacion,
            inputCapacidadPersonas,
            selectEstado,
            inputDescripcion
        ];

        fieldsToToggle.forEach(f => {
            if (!f) return;
            f.disabled = disabled;
            if (disabled) {
                f.classList.add('is-disabled-field');
            } else {
                f.classList.remove('is-disabled-field');
            }
        });

        if (customColorTrigger) {
            if (disabled) {
                customColorTrigger.style.pointerEvents = 'none';
                customColorTrigger.style.opacity = '0.75';
                customColorTrigger.style.backgroundColor = '#f8fafc';
                customColorTrigger.style.cursor = 'not-allowed';
            } else {
                customColorTrigger.style.pointerEvents = '';
                customColorTrigger.style.opacity = '';
                customColorTrigger.style.backgroundColor = '';
                customColorTrigger.style.cursor = 'pointer';
            }
        }
    }

    function resetFormToCreate() {
        isViewMode = false;
        setFormFieldsDisabled(false);

        modalVehiculoForm.reset();
        modalVehiculoForm.action = '/vehiculos';
        modalMethodContainer.innerHTML = '';
        modalTitle.textContent = 'Registrar Nuevo Vehículo';
        if (modalSubtitle) {
            modalSubtitle.textContent = 'Complete la información técnica y visual de la unidad';
        }
        currentActiveVehiculoId = null;
        currentVehicleImages = [];
        currentPreviewedImage = null;

        if (inputId) inputId.value = '';
        if (selectTipoId) selectTipoId.value = '';
        if (inputCapacidad) inputCapacidad.value = '';
        if (inputCapacidadCargaTn) inputCapacidadCargaTn.value = '';
        if (inputCapacidadCombustible) inputCapacidadCombustible.value = '60';
        if (inputCapacidadCompactacion) inputCapacidadCompactacion.value = '180';
        if (inputCapacidadPersonas) inputCapacidadPersonas.value = '3';
        if (inputDescripcion) inputDescripcion.value = '';
        if (inputSetPrincipalId) inputSetPrincipalId.value = '';
        if (inputPrincipalIndex) inputPrincipalIndex.value = '0';
        if (inputPrincipalName) inputPrincipalName.value = '';
        if (inputPrincipalIdentifier) inputPrincipalIdentifier.value = '';
        if (inputImagenes) inputImagenes.value = '';

        if (dropzone) dropzone.style.display = '';
        const uploadActionsBar = document.querySelector('.upload-actions-bar');
        if (uploadActionsBar) uploadActionsBar.style.display = '';
        document.querySelectorAll('.link-manage-catalog').forEach(el => el.style.display = '');

        if (btnSubmitModalVehiculo) btnSubmitModalVehiculo.style.display = '';
        if (btnCancelModal) btnCancelModal.textContent = 'Cancelar';

        syncFormImages();
        updatePreviewDisplay();

        setSelectedColor('', '', '');
        if (customColorSelect) {
            customColorSelect.classList.remove('is-open');
            customColorTrigger?.setAttribute('aria-expanded', 'false');
        }

        // Estado por defecto
        if (selectEstado) selectEstado.value = 'Disponible';
        const radioDisponible = document.getElementById('status_modal_disponible');
        if (radioDisponible) radioDisponible.checked = true;

        renderModalGalleryTray();
    }

    if (btnOpenCreate) {
        btnOpenCreate.addEventListener('click', function () {
            resetFormToCreate();
            openModal(modalVehiculo);
        });
    }

    if (btnCloseModal) {
        btnCloseModal.addEventListener('click', () => closeModal(modalVehiculo));
    }

    if (btnCancelModal) {
        btnCancelModal.addEventListener('click', () => closeModal(modalVehiculo));
    }

    // Modal de confirmación de eliminación
    const modalDelete = document.getElementById('modalDeleteConfirm');
    const formDelete = document.getElementById('formDeleteVehiculo');
    const deleteModalPlaca = document.getElementById('deleteModalPlaca');
    const deleteModalModelo = document.getElementById('deleteModalModelo');
    const btnCancelDelete = document.getElementById('btnCancelModalDelete');

    if (btnCancelDelete) {
        btnCancelDelete.addEventListener('click', () => closeModal(modalDelete));
    }

    // Eventos en tarjetas
    document.addEventListener('click', function (e) {
        // Abrir visualización (Ver)
        const viewBtn = e.target.closest('.btn-view-vehiculo');
        if (viewBtn) {
            e.preventDefault();
            const vehiculoId = viewBtn.getAttribute('data-id');
            cargarYVerVehiculo(vehiculoId);
            return;
        }

        // Abrir edición
        const editBtn = e.target.closest('.btn-edit-vehiculo');
        if (editBtn) {
            const vehiculoId = editBtn.getAttribute('data-id');
            cargarYEditarVehiculo(vehiculoId);
            return;
        }

        // Abrir eliminación
        const deleteBtn = e.target.closest('.btn-delete-vehiculo');
        if (deleteBtn) {
            const vehiculoId = deleteBtn.getAttribute('data-id');
            const placa = deleteBtn.getAttribute('data-placa');
            const modelo = deleteBtn.getAttribute('data-modelo');

            if (window.eliminarVehiculoSweetAlert) {
                window.eliminarVehiculoSweetAlert(vehiculoId, placa);
                return;
            }

            if (deleteModalPlaca) deleteModalPlaca.textContent = placa;
            if (deleteModalModelo) deleteModalModelo.textContent = modelo;
            if (formDelete) formDelete.action = `/vehiculos/${vehiculoId}`;

            openModal(modalDelete);
            return;
        }

        // Cambio rápido de estado operativo con confirmación previa
        const statusBtn = e.target.closest('.btn-status-switch');
        if (statusBtn && !statusBtn.disabled) {
            const card = statusBtn.closest('.vehiculo-card');
            const vehiculoId = card.getAttribute('data-id');
            const estadoActual = card.getAttribute('data-status');
            const nuevoEstado = statusBtn.getAttribute('data-status-target');

            if (estadoActual === nuevoEstado) return;

            const placaBadge = card.querySelector('.vehiculo-badge-placa')?.textContent?.replace('Placa:', '')?.trim() || '';
            const modeloText = card.querySelector('.vehiculo-card-title')?.textContent?.trim() || '';

            abrirModalConfirmEstado({
                title: '¿Cambiar estado operativo?',
                desc: `¿Desea cambiar el estado del vehículo <strong>${placaBadge}</strong>${modeloText ? ` (${modeloText})` : ''} de <strong>${estadoActual}</strong> a <strong>${nuevoEstado}</strong>?`,
                nuevoEstado: nuevoEstado,
                onConfirm: () => actualizarEstadoVehiculo(card, vehiculoId, nuevoEstado)
            });
            return;
        }

        // Clic en backdrop para cerrar
        if (e.target.classList.contains('modal-overlay')) {
            closeModal(e.target);
        }
    });

    // Cargar datos y abrir modal de visualización (Solo Lectura)
    function cargarYVerVehiculo(id) {
        fetch(`/vehiculos/${id}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success || !data.vehiculo) return;

            const v = data.vehiculo;
            currentActiveVehiculoId = v.id;
            isViewMode = true;

            modalVehiculoForm.reset();
            modalMethodContainer.innerHTML = '';
            modalTitle.textContent = `Detalles del Vehículo: ${v.placa}`;
            if (modalSubtitle) {
                modalSubtitle.textContent = 'Consulta de especificaciones técnicas y fotografías (Solo lectura)';
            }

            if (inputId) inputId.value = v.id;
            if (inputCodigo) inputCodigo.value = v.codigo || '';
            if (inputPlaca) inputPlaca.value = v.placa || '';
            if (selectModelo) selectModelo.value = v.modelo_id || '';

            if (v.color_id) {
                setSelectedColor(v.color_id, v.color, v.color_hex);
            } else {
                let matched = false;
                colorOptionItems.forEach(opt => {
                    if (opt.getAttribute('data-nombre') === v.color) {
                        setSelectedColor(opt.getAttribute('data-id'), v.color, opt.getAttribute('data-hex'));
                        matched = true;
                    }
                });
                if (!matched) {
                    setSelectedColor('', v.color || '', v.color_hex || '#cbd5e1');
                }
            }

            if (selectTipoId) {
                selectTipoId.value = v.tipo_id || '';
                if (!selectTipoId.value && v.tipo) {
                    Array.from(selectTipoId.options).forEach(opt => {
                        if (opt.textContent.trim().toLowerCase() === v.tipo.trim().toLowerCase()) {
                            selectTipoId.value = opt.value;
                        }
                    });
                }
            }
            if (inputTipo) inputTipo.value = v.tipo || '';
            if (inputAnio) inputAnio.value = v.anio || '';
            if (inputCapacidad) inputCapacidad.value = v.capacidad || '';
            if (inputCapacidadCargaTn) inputCapacidadCargaTn.value = (v.capacidad_carga_tn !== null && v.capacidad_carga_tn !== undefined) ? v.capacidad_carga_tn : '';
            if (inputCapacidadCombustible) inputCapacidadCombustible.value = (v.capacidad_combustible !== null && v.capacidad_combustible !== undefined) ? v.capacidad_combustible : 60;
            if (inputCapacidadCompactacion) inputCapacidadCompactacion.value = (v.capacidad_compactacion !== null && v.capacidad_compactacion !== undefined) ? v.capacidad_compactacion : 180;
            if (inputCapacidadPersonas) inputCapacidadPersonas.value = (v.capacidad_personas !== null && v.capacidad_personas !== undefined) ? v.capacidad_personas : 3;
            if (inputDescripcion) inputDescripcion.value = v.descripcion || '';
            if (inputSetPrincipalId) inputSetPrincipalId.value = '';
            if (inputPrincipalIndex) inputPrincipalIndex.value = '0';
            if (inputPrincipalName) inputPrincipalName.value = '';
            if (inputPrincipalIdentifier) inputPrincipalIdentifier.value = '';
            if (inputImagenes) inputImagenes.value = '';

            // Estado
            if (selectEstado) selectEstado.value = v.estado || 'Disponible';
            const radio = document.querySelector(`input[name="estado"][value="${v.estado}"]`);
            if (radio) radio.checked = true;

            // Bloquear todos los campos
            setFormFieldsDisabled(true);

            // Ocultar dropzone, botones de cambio y enlaces de catálogos
            if (dropzone) dropzone.style.display = 'none';
            const uploadActionsBar = document.querySelector('.upload-actions-bar');
            if (uploadActionsBar) uploadActionsBar.style.display = 'none';
            document.querySelectorAll('.link-manage-catalog').forEach(el => el.style.display = 'none');

            // Botones footer
            if (btnSubmitModalVehiculo) btnSubmitModalVehiculo.style.display = 'none';
            if (btnCancelModal) btnCancelModal.textContent = 'Cerrar';

            // Galería 1:N
            currentVehicleImages = (v.imagenes || []).map(img => ({
                id: img.id,
                url: img.url,
                ruta: img.ruta,
                es_principal: Boolean(img.es_principal)
            }));
            currentPreviewedImage = currentVehicleImages.find(im => im.es_principal) || currentVehicleImages[0] || null;
            syncFormImages();
            renderModalGalleryTray();
            updatePreviewDisplay();

            openModal(modalVehiculo);
        })
        .catch(err => {
            console.error('Error cargando vehículo para visualización:', err);
            mostrarToast('Error al obtener la información del vehículo.', 'error');
        });
    }

    // Cargar datos y abrir modal de edición
    function cargarYEditarVehiculo(id) {
        fetch(`/vehiculos/${id}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success || !data.vehiculo) return;

            const v = data.vehiculo;
            currentActiveVehiculoId = v.id;
            isViewMode = false;
            setFormFieldsDisabled(false);

            modalVehiculoForm.reset();
            modalVehiculoForm.action = `/vehiculos/${v.id}`;
            modalMethodContainer.innerHTML = '<input type="hidden" name="_method" value="PUT">';
            modalTitle.textContent = `Editar Vehículo: ${v.placa}`;
            if (modalSubtitle) {
                modalSubtitle.textContent = 'Modifique la información técnica o fotografías de la unidad';
            }

            if (dropzone) dropzone.style.display = '';
            const uploadActionsBar = document.querySelector('.upload-actions-bar');
            if (uploadActionsBar) uploadActionsBar.style.display = '';
            document.querySelectorAll('.link-manage-catalog').forEach(el => el.style.display = '');

            if (btnSubmitModalVehiculo) btnSubmitModalVehiculo.style.display = '';
            if (btnCancelModal) btnCancelModal.textContent = 'Cancelar';

            if (inputId) inputId.value = v.id;
            if (inputCodigo) inputCodigo.value = v.codigo || '';
            if (inputPlaca) inputPlaca.value = v.placa || '';
            if (selectModelo) selectModelo.value = v.modelo_id || '';

            if (v.color_id) {
                setSelectedColor(v.color_id, v.color, v.color_hex);
            } else {
                let matched = false;
                colorOptionItems.forEach(opt => {
                    if (opt.getAttribute('data-nombre') === v.color) {
                        setSelectedColor(opt.getAttribute('data-id'), v.color, opt.getAttribute('data-hex'));
                        matched = true;
                    }
                });
                if (!matched) {
                    setSelectedColor('', v.color || '', v.color_hex || '#cbd5e1');
                }
            }

            if (selectTipoId) {
                selectTipoId.value = v.tipo_id || '';
                if (!selectTipoId.value && v.tipo) {
                    Array.from(selectTipoId.options).forEach(opt => {
                        if (opt.textContent.trim().toLowerCase() === v.tipo.trim().toLowerCase()) {
                            selectTipoId.value = opt.value;
                        }
                    });
                }
            }
            if (inputTipo) inputTipo.value = v.tipo || '';
            if (inputAnio) inputAnio.value = v.anio || '';
            if (inputCapacidad) inputCapacidad.value = v.capacidad || '';
            if (inputCapacidadCargaTn) inputCapacidadCargaTn.value = (v.capacidad_carga_tn !== null && v.capacidad_carga_tn !== undefined) ? v.capacidad_carga_tn : '';
            if (inputCapacidadCombustible) inputCapacidadCombustible.value = (v.capacidad_combustible !== null && v.capacidad_combustible !== undefined) ? v.capacidad_combustible : 60;
            if (inputCapacidadCompactacion) inputCapacidadCompactacion.value = (v.capacidad_compactacion !== null && v.capacidad_compactacion !== undefined) ? v.capacidad_compactacion : 180;
            if (inputCapacidadPersonas) inputCapacidadPersonas.value = (v.capacidad_personas !== null && v.capacidad_personas !== undefined) ? v.capacidad_personas : 3;
            if (inputDescripcion) inputDescripcion.value = v.descripcion || '';
            if (inputSetPrincipalId) inputSetPrincipalId.value = '';
            if (inputPrincipalIndex) inputPrincipalIndex.value = '0';
            if (inputPrincipalName) inputPrincipalName.value = '';
            if (inputPrincipalIdentifier) inputPrincipalIdentifier.value = '';
            if (inputImagenes) inputImagenes.value = '';

            // Estado
            if (selectEstado) selectEstado.value = v.estado || 'Disponible';
            const radio = document.querySelector(`input[name="estado"][value="${v.estado}"]`);
            if (radio) radio.checked = true;

            // Galería 1:N
            currentVehicleImages = (v.imagenes || []).map(img => ({
                id: img.id,
                url: img.url,
                ruta: img.ruta,
                es_principal: Boolean(img.es_principal)
            }));
            currentPreviewedImage = currentVehicleImages.find(im => im.es_principal) || currentVehicleImages[0] || null;
            syncFormImages();
            renderModalGalleryTray();
            updatePreviewDisplay();

            openModal(modalVehiculo);
        })
        .catch(err => {
            console.error('Error cargando vehículo:', err);
            mostrarToast('Error al obtener la información del vehículo.', 'error');
        });
    }

    // Renderizar la bandeja de galería de imágenes dentro del modal
    function renderModalGalleryTray() {
        if (!modalGalleryTray) return;
        modalGalleryTray.innerHTML = '';

        if (modalGalleryCount) {
            modalGalleryCount.textContent = `${currentVehicleImages.length} ${currentVehicleImages.length === 1 ? 'foto' : 'fotos'}`;
        }

        if (currentVehicleImages.length === 0) {
            modalGalleryTray.innerHTML = `
                <div style="font-size: 0.75rem; color: #7A7A5C; padding: 0.35rem;">
                    Sin fotografías personalizadas (utilizando foto oficial estándar).
                </div>
            `;
            currentPreviewedImage = null;
            updatePreviewDisplay();
            return;
        }

        if (!currentPreviewedImage || !currentVehicleImages.some(im => im.id == currentPreviewedImage.id)) {
            currentPreviewedImage = currentVehicleImages.find(im => im.es_principal) || currentVehicleImages[0] || null;
        }

        currentVehicleImages.forEach((img, idx) => {
            const isSelected = currentPreviewedImage && currentPreviewedImage.id == img.id;
            const item = document.createElement('div');
            item.className = `modal-gallery-item ${img.es_principal ? 'is-principal' : ''} ${isSelected ? 'is-selected-preview' : ''}`;
            item.title = img.es_principal ? 'Foto de Portada' : 'Clic para previsualizar';

            item.innerHTML = `
                <img src="${img.url}" alt="Foto ${idx + 1}" onerror="this.onerror=null;this.src='${defaultImageUrl}';">
                ${img.es_principal ? '<span class="badge-principal-tag">★ Portada</span>' : (isViewMode ? '' : `<button type="button" class="btn-thumb-star" title="Establecer como foto de portada" data-img-id="${img.id}">★</button>`)}
                ${isViewMode ? '' : `<button type="button" class="btn-remove-thumb" title="Eliminar foto" data-img-id="${img.id}">×</button>`}
            `;

            // Clic en la miniatura para PREVISUALIZAR (no cambia automáticamente la portada)
            item.addEventListener('click', function (e) {
                if (e.target.closest('.btn-remove-thumb') || e.target.closest('.btn-thumb-star')) return;

                currentPreviewedImage = img;
                renderModalGalleryTray();
                updatePreviewDisplay();
            });

            // Botón estrella para hacer portada directamente desde la miniatura
            const starBtn = item.querySelector('.btn-thumb-star');
            if (starBtn) {
                starBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const imgId = this.getAttribute('data-img-id');
                    establecerComoPortada(imgId);
                });
            }

            // Botón eliminar foto
            const removeBtn = item.querySelector('.btn-remove-thumb');
            if (removeBtn) {
                removeBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const imgId = this.getAttribute('data-img-id');
                    eliminarFoto(imgId);
                });
            }

            modalGalleryTray.appendChild(item);
        });

        updatePreviewDisplay();
    }

    function establecerComoPortada(imagenId) {
        const targetImg = currentVehicleImages.find(im => im.id == imagenId);
        if (!targetImg) return;

        if (currentActiveVehiculoId && !String(targetImg.id).startsWith('temp_')) {
            marcarImagenComoPrincipal(currentActiveVehiculoId, targetImg.id);
        } else {
            currentVehicleImages.forEach(im => {
                im.es_principal = (im.id == targetImg.id);
            });
            currentPreviewedImage = targetImg;

            syncFormImages();
            renderModalGalleryTray();
            updatePreviewDisplay();
            mostrarToast('Foto asignada como portada al guardar.', 'success');
        }
    }

    function marcarImagenComoPrincipal(vehiculoId, imagenId) {
        fetch(`/vehiculos/${vehiculoId}/imagenes/${imagenId}/principal`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                currentVehicleImages.forEach(im => im.es_principal = (im.id == imagenId));
                currentPreviewedImage = currentVehicleImages.find(im => im.id == imagenId) || currentPreviewedImage;
                syncFormImages();
                renderModalGalleryTray();
                updatePreviewDisplay();
                mostrarToast('Foto de portada actualizada correctamente.', 'success');

                actualizarTarjetaVehiculoGaleria(vehiculoId, data.url, currentVehicleImages.length);
            } else {
                mostrarToast(data.message || 'Error al actualizar portada.', 'error');
            }
        })
        .catch(err => {
            console.error('Error fijando foto principal:', err);
            mostrarToast('Error de conexión al actualizar foto de portada.', 'error');
        });
    }

    function eliminarFoto(imagenId) {
        const targetImg = currentVehicleImages.find(im => im.id == imagenId);
        if (!targetImg) return;

        abrirModalConfirmFoto({
            title: '¿Eliminar fotografía?',
            desc: '¿Está seguro de que desea retirar esta fotografía del vehículo? Esta acción no se puede deshacer.',
            btnText: 'Sí, eliminar',
            isDanger: true,
            onConfirm: () => {
                if (String(targetImg.id).startsWith('temp_') || !currentActiveVehiculoId) {
                    currentVehicleImages = currentVehicleImages.filter(im => im.id !== targetImg.id);
                    if (targetImg.es_principal && currentVehicleImages.length > 0) {
                        currentVehicleImages[0].es_principal = true;
                    }
                    if (currentPreviewedImage && currentPreviewedImage.id === targetImg.id) {
                        currentPreviewedImage = currentVehicleImages.find(im => im.es_principal) || currentVehicleImages[0] || null;
                    }
                    syncFormImages();
                    renderModalGalleryTray();
                    updatePreviewDisplay();
                    mostrarToast('Fotografía retirada.', 'success');
                    return;
                }

                eliminarFotoVehiculo(currentActiveVehiculoId, targetImg.id);
            }
        });
    }

    function eliminarFotoVehiculo(vehiculoId, imagenId) {
        fetch(`/vehiculos/${vehiculoId}/imagenes/${imagenId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                currentVehicleImages = currentVehicleImages.filter(im => im.id != imagenId);

                if (data.nueva_principal_id) {
                    currentVehicleImages.forEach(im => {
                        im.es_principal = (im.id == data.nueva_principal_id);
                    });
                } else if (currentVehicleImages.length > 0 && !currentVehicleImages.some(im => im.es_principal)) {
                    currentVehicleImages[0].es_principal = true;
                }

                if (currentPreviewedImage && currentPreviewedImage.id == imagenId) {
                    currentPreviewedImage = currentVehicleImages.find(im => im.es_principal) || currentVehicleImages[0] || null;
                }

                renderModalGalleryTray();
                updatePreviewDisplay();
                mostrarToast('Fotografía eliminada correctamente.', 'success');

                const principalImg = currentVehicleImages.find(im => im.es_principal);
                const portadaUrl = principalImg ? principalImg.url : (data.nueva_principal_url || defaultImageUrl);
                actualizarTarjetaVehiculoGaleria(vehiculoId, portadaUrl, currentVehicleImages.length);
            } else {
                mostrarToast(data.message || 'Error al eliminar fotografía.', 'error');
            }
        })
        .catch(err => {
            console.error('Error eliminando foto:', err);
            mostrarToast('Error de conexión al eliminar la fotografía.', 'error');
        });
    }

    function actualizarTarjetaVehiculoGaleria(vehiculoId, nuevaPortadaUrl, cantidadFotos) {
        const cardImg = document.getElementById(`cardImg_${vehiculoId}`);
        const effectivePortada = nuevaPortadaUrl || defaultImageUrl;
        if (cardImg) {
            cardImg.src = effectivePortada;
        }

        const card = document.querySelector(`.vehiculo-card[data-id="${vehiculoId}"]`);
        if (card) {
            const countLabel = card.querySelector('.vehiculo-gallery-wrap .vehiculo-section-label');
            if (countLabel) {
                countLabel.textContent = `GALERÍA Y FOTO DE PERFIL (${cantidadFotos})`;
            }

            const gallery = document.getElementById(`cardGallery_${vehiculoId}`);
            if (gallery && cantidadFotos === 0) {
                const addBtn = gallery.querySelector('.vehiculo-thumb-add-btn');
                gallery.innerHTML = `
                    <div class="vehiculo-thumb-preview" title="Foto oficial por defecto" onclick="switchCardCoverImage('${vehiculoId}', '${defaultImageUrl}')">
                        <img src="${defaultImageUrl}" alt="Foto defecto" onerror="this.onerror=null;this.src='${defaultImageUrl}';">
                    </div>
                `;
                if (addBtn) {
                    gallery.appendChild(addBtn);
                }
            }
        }
    }

    // Actualización de estado operativo con AJAX
    function actualizarEstadoVehiculo(card, vehiculoId, nuevoEstado) {
        const buttons = card.querySelectorAll('.btn-status-switch');
        buttons.forEach(b => b.disabled = true);

        fetch(`/vehiculos/${vehiculoId}/estado`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ estado: nuevoEstado })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                card.setAttribute('data-status', nuevoEstado);

                const badge = card.querySelector('.vehiculo-status-badge');
                if (badge) {
                    badge.className = 'vehiculo-status-badge';
                    if (nuevoEstado === 'Disponible') {
                        badge.classList.add('status-disponible');
                        badge.innerHTML = '<span class="vehiculo-status-dot"></span><span>Disponible</span>';
                    } else if (nuevoEstado === 'En recorrido') {
                        badge.classList.add('status-recorrido');
                        badge.innerHTML = '<span class="vehiculo-status-dot"></span><span>En recorrido</span>';
                    } else {
                        badge.classList.add('status-mantenimiento');
                        badge.innerHTML = '<span class="vehiculo-status-dot"></span><span>Mantenimiento</span>';
                    }
                }

                buttons.forEach(btn => {
                    btn.classList.remove('active-disponible', 'active-recorrido', 'active-mantenimiento');
                    const target = btn.getAttribute('data-status-target');
                    if (target === nuevoEstado) {
                        if (target === 'Disponible') btn.classList.add('active-disponible');
                        else if (target === 'En recorrido') btn.classList.add('active-recorrido');
                        else if (target === 'Mantenimiento') btn.classList.add('active-mantenimiento');
                    }
                });

                const filtroEstado = new URLSearchParams(window.location.search).get('estado');
                if (filtroEstado && filtroEstado !== 'Todos' && filtroEstado !== nuevoEstado) {
                    card.style.display = 'none';
                }
                mostrarToast(`Estado cambiado a "${nuevoEstado}" correctamente.`, 'success');
            } else {
                mostrarToast('No se pudo actualizar el estado.', 'error');
            }
        })
        .catch(err => {
            console.error('Error al cambiar estado:', err);
            mostrarToast('Error de conexión al cambiar estado.', 'error');
        })
        .finally(() => {
            buttons.forEach(b => b.disabled = false);
        });
    }

    // Manejo de dropzone y selección múltiple de fotos
    if (dropzone && inputImagenes) {
        dropzone.addEventListener('click', () => {
            inputImagenes.value = '';
            inputImagenes.click();
        });

        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });

        ['dragleave', 'dragend'].forEach(type => {
            dropzone.addEventListener(type, () => dropzone.classList.remove('dragover'));
        });

        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                handleMultipleFilesSelected(e.dataTransfer.files);
            }
        });

        inputImagenes.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                handleMultipleFilesSelected(this.files);
            }
        });
    }

    function handleMultipleFilesSelected(fileList) {
        const validFiles = Array.from(fileList).filter(file => file.type && file.type.startsWith('image/'));
        if (validFiles.length === 0) {
            mostrarToast('Por favor seleccione archivos de imagen válidos (JPG, PNG o WEBP).', 'warning');
            return;
        }

        let filesProcessed = 0;

        validFiles.forEach((file) => {
            const reader = new FileReader();
            reader.onload = function (e) {
                const uniqueId = 'temp_' + Date.now() + '_' + Math.random().toString(36).substring(2, 9);
                const shouldBePrincipal = currentVehicleImages.length === 0 || !currentVehicleImages.some(im => im.es_principal);

                const newImg = {
                    id: uniqueId,
                    file: file,
                    name: file.name,
                    size: file.size,
                    url: e.target.result,
                    es_principal: shouldBePrincipal,
                };

                currentVehicleImages.push(newImg);

                if (!currentPreviewedImage || shouldBePrincipal) {
                    currentPreviewedImage = newImg;
                }

                filesProcessed++;
                if (filesProcessed >= validFiles.length) {
                    syncFormImages();
                    renderModalGalleryTray();
                    updatePreviewDisplay();
                }
            };
            reader.readAsDataURL(file);
        });

        mostrarToast(`${validFiles.length} ${validFiles.length === 1 ? 'imagen agregada' : 'imágenes agregadas'} a la lista.`, 'success');
    }

    if (btnMakeCover) {
        btnMakeCover.addEventListener('click', function () {
            if (currentPreviewedImage) {
                establecerComoPortada(currentPreviewedImage.id);
            }
        });
    }

    if (btnResetDefaultImg) {
        btnResetDefaultImg.addEventListener('click', function () {
            abrirModalConfirmFoto({
                title: '¿Restablecer fotografías?',
                desc: '¿Desea restablecer las fotografías a la oficial por defecto? Se removerán las imágenes personalizadas asignadas a este vehículo.',
                btnText: 'Sí, restablecer',
                isDanger: true,
                onConfirm: () => {
                    if (inputImagenes) inputImagenes.value = '';

                    if (currentActiveVehiculoId && currentVehicleImages.length > 0) {
                        const deletePromises = currentVehicleImages
                            .filter(im => !String(im.id).startsWith('temp_'))
                            .map(im => fetch(`/vehiculos/${currentActiveVehiculoId}/imagenes/${im.id}`, {
                                method: 'DELETE',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            }));

                        Promise.all(deletePromises).then(() => {
                            currentVehicleImages = [];
                            currentPreviewedImage = null;
                            syncFormImages();
                            renderModalGalleryTray();
                            updatePreviewDisplay();
                            actualizarTarjetaVehiculoGaleria(currentActiveVehiculoId, defaultImageUrl, 0);
                            mostrarToast('Fotografías restablecidas a la oficial.', 'success');
                        });
                    } else {
                        currentVehicleImages = [];
                        currentPreviewedImage = null;
                        syncFormImages();
                        renderModalGalleryTray();
                        updatePreviewDisplay();
                        mostrarToast('Fotografía restablecida a la oficial por defecto.', 'success');
                    }
                }
            });
        });
    }

    // Cerrar con Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (modalConfirmFoto && modalConfirmFoto.classList.contains('active')) {
                closeModal(modalConfirmFoto);
                onConfirmFotoCallback = null;
                return;
            }
            if (modalConfirmEstado && modalConfirmEstado.classList.contains('active')) {
                closeModal(modalConfirmEstado);
                onConfirmEstadoCallback = null;
                return;
            }
            if (modalDelete && modalDelete.classList.contains('active')) {
                closeModal(modalDelete);
                return;
            }
            closeModal(modalVehiculo);
        }
    });

    // Toasts de notificación con SweetAlert2
    function mostrarToast(mensaje, tipo = 'success') {
        if (window.Swal) {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3200,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer);
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                }
            });
            Toast.fire({
                icon: tipo === 'error' ? 'error' : (tipo === 'warning' ? 'warning' : 'success'),
                title: mensaje
            });
            return;
        }

        let container = document.getElementById('vehiculosToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'vehiculosToastContainer';
            container.className = 'vehiculos-toast-container';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = `vehiculos-toast toast-${tipo}`;
        toast.textContent = mensaje;
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            setTimeout(() => toast.remove(), 300);
        }, 3200);
    }

    // Abrir automáticamente el modal si se accede con ?ver=ID
    try {
        const urlParams = new URLSearchParams(window.location.search);
        const verId = urlParams.get('ver');
        if (verId) {
            cargarYVerVehiculo(verId);
        }
    } catch (e) {
        console.warn('Error leyendo parámetros de URL:', e);
    }

    window.mostrarVehiculoToast = mostrarToast;
});
