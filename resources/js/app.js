import './bootstrap';

const tokenKey = 'laundrytrack.auth.token';
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

const logoutWebSession = async () => {
    const response = await fetch('/session/logout', {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
    });

    if (!response.ok) {
        throw new Error('Sesi web gagal diakhiri. Coba muat ulang halaman.');
    }
};

const cloneTemplate = (container, selector) => {
    const template = container.querySelector(selector);

    if (!(template instanceof HTMLTemplateElement) || !template.content.firstElementChild) {
        throw new Error(`Template Blade tidak ditemukan: ${selector}`);
    }

    return template.content.firstElementChild.cloneNode(true);
};

const formatDateOnly = (value) => {
    if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        return '—';
    }

    const [year, month, day] = value.split('-').map(Number);
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(year, month - 1, day));
};

const getOrderTimeliness = (order) => {
    if (order.is_late) {
        return { state: 'late', label: 'Terlambat' };
    }

    if (order.status === 'menunggu') {
        return { state: 'empty', label: '' };
    }

    if (!order.estimated_ready_at) {
        return { state: 'unknown', label: 'Belum diestimasi' };
    }

    return { state: 'on-time', label: 'Tepat waktu' };
};

const renderOrderTimeliness = (element, order) => {
    const timeliness = getOrderTimeliness(order);
    element.className = `order-timeliness order-timeliness-${timeliness.state}`;
    element.textContent = timeliness.label;
    element.hidden = timeliness.label === '';
};

const publicTrackingForm = document.querySelector('[data-public-tracking-form]');

if (publicTrackingForm instanceof HTMLFormElement) {
    const trackingCode = publicTrackingForm.querySelector('#tracking-code');
    const submitButton = publicTrackingForm.querySelector('[data-tracking-submit]');
    const feedback = document.querySelector('[data-tracking-feedback]');
    const preview = document.querySelector('[data-tracking-preview]');
    const previewLabel = preview.querySelector('[data-tracking-preview-label]');
    const previewCode = preview.querySelector('[data-tracking-preview-code]');
    const previewStatus = preview.querySelector('[data-tracking-preview-status]');
    const previewProgress = preview.querySelector('[data-tracking-preview-progress]');
    const previewCancelled = preview.querySelector('[data-tracking-preview-cancelled]');
    const previewNote = preview.querySelector('[data-tracking-preview-note]');
    const statusLabels = {
        menunggu: 'Menunggu',
        diproses: 'Diproses',
        selesai: 'Selesai',
        diambil: 'Diambil',
        dibatalkan: 'Dibatalkan',
    };
    const progressStatuses = ['menunggu', 'diproses', 'selesai', 'diambil'];

    const resetPreview = () => {
        preview.setAttribute('aria-label', 'Contoh status pesanan');
        previewLabel.textContent = 'CONTOH KODE ORDER';
        previewCode.textContent = 'ORD-••••••';
        previewStatus.textContent = 'Diproses';
        previewStatus.dataset.status = 'diproses';
        previewProgress.hidden = false;
        previewCancelled.hidden = true;
        previewNote.textContent = 'Contoh tampilan pelacakan pesanan';
        previewNote.classList.remove('is-late');
        previewProgress.querySelectorAll('[data-tracking-preview-step]').forEach((step) => {
            const stepIndex = progressStatuses.indexOf(step.dataset.trackingPreviewStep);
            step.classList.toggle('is-done', stepIndex < 1);
            step.classList.toggle('is-current', stepIndex === 1);
        });
    };

    const updatePreview = (order, currentStatus) => {
        const currentIndex = progressStatuses.indexOf(order.status);
        preview.setAttribute('aria-label', 'Status pesanan yang dilacak');
        previewLabel.textContent = 'KODE ORDER ANDA';
        previewCode.textContent = order.order_code;
        previewStatus.textContent = currentStatus;
        previewStatus.dataset.status = order.status;
        previewProgress.hidden = order.status === 'dibatalkan';
        previewCancelled.hidden = order.status !== 'dibatalkan';
        previewNote.textContent = order.is_late
            ? `Terlambat dari estimasi ${formatDateOnly(order.estimated_ready_at)}`
            : order.estimated_ready_at
                ? `Estimasi selesai ${formatDateOnly(order.estimated_ready_at)}`
                : 'Status terbaru pesanan Anda';
        previewNote.classList.toggle('is-late', Boolean(order.is_late));
        previewProgress.querySelectorAll('[data-tracking-preview-step]').forEach((step) => {
            const stepIndex = progressStatuses.indexOf(step.dataset.trackingPreviewStep);
            step.classList.toggle('is-done', currentIndex >= 0 && stepIndex < currentIndex);
            step.classList.toggle('is-current', stepIndex === currentIndex);
        });
    };

    publicTrackingForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        feedback.hidden = true;
        resetPreview();
        submitButton.disabled = true;

        try {
            const response = await fetch(`/api/public/orders/${encodeURIComponent(trackingCode.value.trim())}`, {
                headers: { Accept: 'application/json' },
            });
            let payload;

            try {
                payload = await response.json();
            } catch {
                throw new Error('Server mengirim respons yang tidak dapat dibaca.');
            }

            if (!response.ok) {
                throw new Error(payload.message ?? 'Pesanan gagal ditemukan.');
            }

            const order = payload.data;
            const currentStatus = statusLabels[order.status];
            if (!currentStatus) {
                throw new Error('Status pesanan tidak dikenali.');
            }

            updatePreview(order, currentStatus);
        } catch (error) {
            feedback.textContent = error instanceof Error ? error.message : 'Pesanan gagal dilacak.';
            feedback.hidden = false;
        } finally {
            submitButton.disabled = false;
        }
    });
}

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);

        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const isVisible = input.type === 'text';
        input.type = isVisible ? 'password' : 'text';
        button.textContent = isVisible ? 'Lihat' : 'Sembunyikan';
        button.setAttribute('aria-label', `${isVisible ? 'Tampilkan' : 'Sembunyikan'} ${button.dataset.passwordLabel}`);
        button.setAttribute('aria-pressed', String(!isVisible));
    });
});

const loginForm = document.querySelector('#login-form');

if (loginForm instanceof HTMLFormElement) {
    const loginView = document.querySelector('[data-login-view]');
    const authenticatedView = document.querySelector('[data-authenticated-view]');
    const loginError = document.querySelector('#login-error');
    const logoutError = document.querySelector('#logout-error');
    const submitButton = document.querySelector('#login-submit');
    const logoutButton = document.querySelector('#logout-button');

    const showError = (element, message) => {
        element.textContent = message;
        element.hidden = false;
    };

    const clearError = (element) => {
        element.textContent = '';
        element.hidden = true;
    };

    const showAuthenticated = (user) => {
        loginView.hidden = true;
        authenticatedView.hidden = false;
        authenticatedView.querySelector('[data-user-name]').textContent = user.name;
        authenticatedView.querySelector('[data-user-roles]').textContent = user.roles.join(' · ');
        const isOwner = user.roles.includes('PEMILIK');
        const isCashier = user.roles.includes('KASIR') && !user.roles.includes('PEMILIK');
        authenticatedView.querySelector('[data-owner-dashboard-link]').hidden = !isOwner;
        authenticatedView.querySelector('[data-cashier-dashboard-link]').hidden = !isCashier;

        if (isOwner) {
            window.location.assign('/owner-dashboard');
        } else if (isCashier) {
            window.location.assign('/dashboard');
        }
    };

    const readResponse = async (response) => {
        let payload;

        try {
            payload = await response.json();
        } catch {
            throw new Error('Server mengirim respons yang tidak dapat dibaca.');
        }

        if (!response.ok) {
            const validationMessage = Object.values(payload.errors ?? {})[0]?.[0];
            throw new Error(validationMessage ?? payload.message ?? 'Permintaan gagal. Coba lagi.');
        }

        return payload;
    };

    const loadSession = async () => {
        const token = sessionStorage.getItem(tokenKey);

        if (!token) {
            return;
        }

        try {
            const response = await fetch('/api/auth/me', {
                headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
            });

            if (response.status === 401) {
                sessionStorage.removeItem(tokenKey);
                return;
            }

            const payload = await readResponse(response);
            showAuthenticated(payload.user);
        } catch (error) {
            showError(loginError, error instanceof Error ? error.message : 'Sesi tidak dapat diperiksa.');
        }
    };

    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearError(loginError);
        submitButton.disabled = true;
        submitButton.textContent = 'Memeriksa...';

        const formData = new FormData(loginForm);

        try {
            const response = await fetch('/session/login', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    username: formData.get('username'),
                    password: formData.get('password'),
                }),
            });
            const payload = await readResponse(response);
            sessionStorage.setItem(tokenKey, payload.token);
            showAuthenticated(payload.user);
        } catch (error) {
            showError(loginError, error instanceof Error ? error.message : 'Login gagal. Coba lagi.');
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = 'Masuk';
        }
    });

    logoutButton.addEventListener('click', async () => {
        clearError(logoutError);
        logoutButton.disabled = true;
        const token = sessionStorage.getItem(tokenKey);

        try {
            const response = await fetch('/api/auth/logout', {
                method: 'POST',
                headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
            });

            if (!response.ok && response.status !== 401) {
                await readResponse(response);
            }

            await logoutWebSession();
            sessionStorage.removeItem(tokenKey);
            authenticatedView.hidden = true;
            loginView.hidden = false;
            loginForm.reset();
        } catch (error) {
            showError(logoutError, error instanceof Error ? error.message : 'Logout gagal. Coba lagi.');
        } finally {
            logoutButton.disabled = false;
        }
    });

    loadSession();
}

const ordersApp = document.querySelector('[data-orders-app]');

if (ordersApp instanceof HTMLElement) {
    const token = sessionStorage.getItem(tokenKey);
    const feedback = ordersApp.querySelector('[data-orders-feedback]');
    const userLabel = ordersApp.querySelector('[data-orders-user]');
    const dashboardHomeLink = ordersApp.querySelector('[data-orders-dashboard-home]');
    const dashboardLink = ordersApp.querySelector('[data-orders-dashboard-link]');
    const roleLabel = ordersApp.querySelector('[data-orders-role-label]');
    const newOrderLink = ordersApp.querySelector('[data-orders-new-order]');
    const editor = ordersApp.querySelector('[data-order-editor]');
    const dashboardShell = ordersApp.closest('[data-cashier-dashboard], [data-owner-dashboard]');
    const dashboardContent = dashboardShell?.querySelector('[data-dashboard-content]');
    const dashboardViewLinks = dashboardShell?.querySelectorAll('[data-dashboard-view-link]');
    const servicesPage = dashboardShell?.querySelector('[data-service-manager]');
    const form = ordersApp.querySelector('[data-order-form]');
    const submitButton = ordersApp.querySelector('[data-order-submit]');
    const cancelEditButton = ordersApp.querySelector('[data-order-cancel-edit]');
    const customerSelect = ordersApp.querySelector('[data-order-customer-select]');
    const orderItemsContainer = ordersApp.querySelector('[data-order-items]');
    const addOrderItemButton = ordersApp.querySelector('[data-order-add-item]');
    const orderStatusField = ordersApp.querySelector('[data-order-status-field]');
    const serviceSummary = ordersApp.querySelector('[data-order-service-summary]');
    const ordersList = ordersApp.querySelector('[data-orders-list]');
    const ordersCount = ordersApp.querySelector('[data-orders-count]');
    const ordersSearch = ordersApp.querySelector('[data-orders-search]');
    const statusFilter = ordersApp.querySelector('[data-orders-status-filter]');
    const statusTabs = ordersApp.querySelectorAll('[data-orders-status-tab]');
    const ordersPagePrevious = ordersApp.querySelector('[data-orders-page-previous]');
    const ordersPageNext = ordersApp.querySelector('[data-orders-page-next]');
    const ordersPageLabel = ordersApp.querySelector('[data-orders-page-label]');
    const detailPanel = ordersApp.querySelector('[data-order-detail-panel]');
    const detailContent = ordersApp.querySelector('[data-order-detail]');
    const ownerNote = ordersApp.querySelector('[data-owner-note]');
    const summaryTotal = ordersApp.querySelector('[data-summary-total]');
    const summaryActive = ordersApp.querySelector('[data-summary-active]');
    const summaryPending = ordersApp.querySelector('[data-summary-pending]');
    const summaryLate = ordersApp.querySelector('[data-summary-late]');
    let canManageOrders = false;
    let editingOrderId = null;
    let allOrders = [];
    let currentOrdersPage = 1;
    let lastOrdersPage = 1;
    let orderSearchTimer = null;
    let availableServices = [];
    let managedCustomers = [];
    let serviceLoadPromise = null;
    let loadManagedServices = async () => {};
    let loadManagedCustomers = async () => {};

    const setDashboardView = () => {
        const isNewOrderView = window.location.hash === '#order-form';
        const isOrdersView = isNewOrderView || window.location.hash === '#orders';
        const isServicesView = window.location.hash === '#services' && Boolean(servicesPage);
        const activeView = isOrdersView ? 'orders' : isServicesView ? 'services' : 'dashboard';

        if (dashboardContent) {
            dashboardContent.hidden = isOrdersView || isServicesView;
        }
        if (ordersApp.classList.contains('orders-embedded')) {
            ordersApp.hidden = !isOrdersView;
        }
        if (servicesPage) {
            servicesPage.hidden = !isServicesView;
        }

        dashboardViewLinks?.forEach((link) => {
            const isCurrent = link.dataset.dashboardViewLink === activeView;
            link.classList.toggle('is-current', isCurrent);
            if (isCurrent) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        if (!isOrdersView) {
            editor.hidden = true;
            newOrderLink.textContent = '+ Pesanan baru';
            newOrderLink.setAttribute('aria-expanded', 'false');
        } else if (isNewOrderView && canManageOrders) {
            editor.hidden = false;
            newOrderLink.textContent = 'Tutup form';
            newOrderLink.setAttribute('aria-expanded', 'true');
            window.requestAnimationFrame(() => editor.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        } else if (isOrdersView && dashboardShell) {
            window.requestAnimationFrame(() => ordersApp.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        } else if (isServicesView && servicesPage) {
            window.requestAnimationFrame(() => servicesPage.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        }

        if (!isOrdersView && dashboardShell && window.location.hash) {
            const target = document.getElementById(window.location.hash.slice(1));
            if (target && dashboardShell.contains(target)) {
                window.requestAnimationFrame(() => target.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            }
        }


    };

    window.addEventListener('hashchange', setDashboardView);
    setDashboardView();

    const showOrdersFeedback = (message, isError = false) => {
        feedback.textContent = message;
        feedback.classList.toggle('is-error', isError);
        feedback.hidden = false;
    };

    const request = async (path, method = 'GET', body = null) => {
        const headers = {
            Accept: 'application/json',
            Authorization: `Bearer ${token}`,
        };
        const options = { method, headers };

        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const response = await fetch(path, options);
        let payload = {};

        try {
            payload = await response.json();
        } catch {
            throw new Error('Server mengirim respons yang tidak dapat dibaca.');
        }

        if (response.status === 401) {
            sessionStorage.removeItem(tokenKey);
            window.location.assign('/login');
            throw new Error('Sesi berakhir. Silakan masuk kembali.');
        }

        if (!response.ok) {
            const validationMessage = Object.values(payload.errors ?? {})[0]?.[0];
            throw new Error(validationMessage ?? payload.message ?? 'Permintaan gagal. Coba lagi.');
        }

        return payload;
    };

    const formatCurrency = (amount) => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 2,
    }).format(Number(amount));

    loadManagedCustomers = async () => {
        try {
            const selectedCustomerId = customerSelect.value;
            const { data: customers } = await request('/api/customers');
            managedCustomers = customers;
            customerSelect.replaceChildren(new Option('Pelanggan baru atau isi manual', ''));

            customers.forEach((customer) => {
                const option = new Option(`${customer.name} · ${customer.phone_number}`, String(customer.id));
                customerSelect.add(option);
            });

            customerSelect.value = selectedCustomerId;
            return true;
        } catch (error) {
            showOrdersFeedback(`Daftar pelanggan gagal dimuat: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`, true);
            return false;
        }
    };

    if (servicesPage) {
        const servicesTable = servicesPage.querySelector('[data-services-list]');
        const servicesCount = servicesPage.querySelector('[data-services-count]');
        const serviceForm = servicesPage.querySelector('[data-service-form]');
        const serviceFeedback = servicesPage.querySelector('[data-services-feedback]');
        const serviceNewButton = servicesPage.querySelector('[data-service-new]');
        const serviceCancelButton = servicesPage.querySelector('[data-service-cancel]');
        const serviceSubmitButton = servicesPage.querySelector('[data-service-submit]');
        let editingServiceId = null;

        const showServiceFeedback = (message, isError = false) => {
            serviceFeedback.textContent = message;
            serviceFeedback.classList.toggle('is-error', isError);
            serviceFeedback.classList.toggle('is-success', !isError);
            serviceFeedback.hidden = !message;
        };

        const resetServiceForm = () => {
            serviceForm.reset();
            serviceForm.hidden = true;
            editingServiceId = null;
            serviceSubmitButton.textContent = 'Simpan layanan';
            serviceCancelButton.hidden = true;
        };

        const renderServices = (services) => {
            servicesCount.textContent = `${services.length} layanan`;
            servicesTable.replaceChildren();

            if (services.length === 0) {
                const row = cloneTemplate(servicesPage, '[data-service-empty-template]');
                row.querySelector('[data-empty-message]').textContent = 'Belum ada layanan. Tambahkan layanan pertama.';
                servicesTable.append(row);
                return;
            }

            services.forEach((service) => {
                const row = cloneTemplate(servicesPage, '[data-service-row-template]');
                row.querySelector('[data-service-name]').textContent = service.name;
                row.querySelector('[data-service-price]').textContent = formatCurrency(Number(service.price));
                row.querySelector('[data-service-unit]').textContent = service.unit;
                row.querySelector('[data-service-estimate]').textContent = `${service.estimated_days} hari`;

                const editButton = row.querySelector('[data-service-edit]');
                editButton.addEventListener('click', () => {
                    editingServiceId = service.id;
                    serviceForm.elements.name.value = service.name;
                    serviceForm.elements.price.value = service.price;
                    serviceForm.elements.unit.value = service.unit;
                    serviceForm.elements.estimated_days.value = service.estimated_days;
                    serviceForm.hidden = false;
                    serviceSubmitButton.textContent = 'Simpan perubahan';
                    serviceCancelButton.hidden = false;
                    serviceForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                });

                const deleteButton = row.querySelector('[data-service-delete]');
                deleteButton.addEventListener('click', async () => {
                    if (!window.confirm(`Hapus layanan ${service.name}?`)) {
                        return;
                    }

                    deleteButton.disabled = true;
                    try {
                        const result = await request(`/api/services/${service.id}`, 'DELETE');
                        showServiceFeedback(result.message);
                        await loadManagedServices();
                    } catch (error) {
                        showServiceFeedback(error instanceof Error ? error.message : 'Layanan gagal dihapus.', true);
                    } finally {
                        deleteButton.disabled = false;
                    }
                });

                servicesTable.append(row);
            });
        };

        loadManagedServices = async () => {
            try {
                const { data: services } = await request('/api/services');
                renderServices(services);
            } catch (error) {
                servicesCount.textContent = 'Layanan gagal dimuat';
                showServiceFeedback(error instanceof Error ? error.message : 'Daftar layanan gagal dimuat.', true);
            }
        };

        serviceNewButton.addEventListener('click', () => {
            if (!serviceForm.hidden && editingServiceId === null) {
                resetServiceForm();
                return;
            }

            resetServiceForm();
            serviceForm.hidden = false;
            serviceForm.elements.name.focus();
        });

        serviceCancelButton.addEventListener('click', resetServiceForm);
        serviceForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            serviceSubmitButton.disabled = true;
            const values = Object.fromEntries(new FormData(serviceForm).entries());
            values.price = Number(values.price);
            values.estimated_days = Number(values.estimated_days);

            try {
                const result = editingServiceId
                    ? await request(`/api/services/${editingServiceId}`, 'PATCH', values)
                    : await request('/api/services', 'POST', values);
                resetServiceForm();
                showServiceFeedback(result.message);
                await loadManagedServices();
            } catch (error) {
                showServiceFeedback(error instanceof Error ? error.message : 'Layanan gagal disimpan.', true);
            } finally {
                serviceSubmitButton.disabled = false;
            }
        });
    }

    const itemRows = () => Array.from(orderItemsContainer.querySelectorAll('[data-order-item-row]'));

    const updateItemRemoveButtons = () => {
        const rows = itemRows();
        rows.forEach((row) => {
            row.querySelector('[data-order-remove-item]').hidden = rows.length === 1;
        });
    };

    const fillServiceSelect = (select) => {
        const selected = select.value;
        select.replaceChildren();
        const placeholder = cloneTemplate(ordersApp, '[data-order-service-option-template]');
        placeholder.value = '';
        placeholder.textContent = availableServices.length > 0 ? 'Pilih layanan' : 'Belum ada layanan';
        select.append(placeholder);

        availableServices.forEach((service) => {
            const option = cloneTemplate(ordersApp, '[data-order-service-option-template]');
            option.value = String(service.id);
            option.textContent = `${service.name} · ${formatCurrency(service.price)}/${service.unit}`;
            option.dataset.name = service.name;
            option.dataset.price = service.price;
            option.dataset.unit = service.unit;
            option.dataset.estimatedDays = String(service.estimated_days);
            select.append(option);
        });
        select.disabled = availableServices.length === 0;
        if (selected && Array.from(select.options).some((option) => option.value === selected)) {
            select.value = selected;
        }
    };

    const updateServiceSummary = () => {
        const selectedItems = itemRows().map((row) => {
            const option = row.querySelector('[data-order-service]').selectedOptions[0];
            const quantity = Number(row.querySelector('[data-order-quantity]').value);

            if (!option || !option.value || quantity <= 0) {
                return null;
            }

            return {
                price: Number(option.dataset.price),
                estimatedDays: Number(option.dataset.estimatedDays),
                quantity,
            };
        }).filter(Boolean);

        if (selectedItems.length === 0) {
            serviceSummary.textContent = 'Pilih layanan dan jumlah untuk melihat total serta estimasi.';
            return;
        }

        const total = selectedItems.reduce((sum, item) => sum + item.price * item.quantity, 0);
        const estimatedDays = Math.max(...selectedItems.map((item) => item.estimatedDays));
        serviceSummary.textContent =
            `${selectedItems.length} item layanan · Total ${formatCurrency(total)} · Estimasi sampai ${estimatedDays} hari`;
    };

    const bindOrderItemRow = (row) => {
        row.querySelector('[data-order-service]').addEventListener('change', updateServiceSummary);
        row.querySelector('[data-order-quantity]').addEventListener('input', updateServiceSummary);
        row.querySelector('[data-order-remove-item]').addEventListener('click', () => {
            if (itemRows().length > 1) {
                row.remove();
                updateItemRemoveButtons();
                updateServiceSummary();
            }
        });
    };

    const addOrderItemRow = (item = null) => {
        const row = cloneTemplate(ordersApp, '[data-order-item-template]');
        const select = row.querySelector('[data-order-service]');
        fillServiceSelect(select);
        if (item) {
            select.value = String(item.service_id ?? '');
            row.querySelector('[data-order-quantity]').value = item.quantity;
        }
        bindOrderItemRow(row);
        orderItemsContainer.append(row);
        updateItemRemoveButtons();
        updateServiceSummary();
        return row;
    };

    const resetOrderForm = () => {
        form.reset();
        editingOrderId = null;
        form.elements.customer_phone.required = true;
        const rows = itemRows();
        rows.slice(1).forEach((row) => row.remove());
        const firstRow = itemRows()[0];
        itemRows().forEach((row) => clearLegacyServiceOption(row.querySelector('[data-order-service]')));
        firstRow.querySelector('[data-order-service]').value = '';
        firstRow.querySelector('[data-order-quantity]').value = '';
        orderStatusField.hidden = true;
        const statusSelect = form.elements.status;
        statusSelect.replaceChildren(
            new Option('Menunggu', 'menunggu', true, true),
            new Option('Diproses', 'diproses'),
            new Option('Selesai', 'selesai'),
            new Option('Diambil', 'diambil'),
        );
        statusSelect.disabled = false;
        addOrderItemButton.hidden = false;
        submitButton.disabled = availableServices.length === 0;
        updateItemRemoveButtons();
        updateServiceSummary();
        submitButton.textContent = 'Simpan pesanan';
        cancelEditButton.hidden = true;
        ordersApp.querySelector('#order-form-title').textContent = 'Buat pesanan';
    };

    async function loadServices() {
        try {
            const { data: services } = await request('/api/services');
            availableServices = services;
            itemRows().forEach((row) => fillServiceSelect(row.querySelector('[data-order-service]')));
            submitButton.disabled = services.length === 0 && editingOrderId === null;
            addOrderItemButton.disabled = services.length === 0;
            if (services.length === 0) {
                showOrdersFeedback('Belum ada layanan. Minta pemilik menambahkan layanan terlebih dahulu.', true);
            }
            updateServiceSummary();
        } catch (error) {
            itemRows().forEach((row) => {
                row.querySelector('[data-order-service]').disabled = true;
            });
            submitButton.disabled = editingOrderId === null;
            showOrdersFeedback(error instanceof Error ? error.message : 'Daftar layanan gagal dimuat.', true);
        }
    }

    const clearLegacyServiceOption = (select) => {
        select.querySelectorAll('option[value="legacy"]').forEach((option) => option.remove());
    };

    const addLegacyServiceOption = (order, select) => {
        clearLegacyServiceOption(select);
        const option = cloneTemplate(ordersApp, '[data-order-legacy-service-option-template]');
        option.textContent = `Layanan tersimpan: ${order.service_type}`;
        option.dataset.name = order.service_type;
        option.dataset.price = String(order.unit_price ?? order.price_per_kg);
        option.dataset.unit = order.unit ?? 'kg';
        option.dataset.estimatedDays = String(order.estimated_days ?? 0);
        select.append(option);
    };

    bindOrderItemRow(itemRows()[0]);
    addOrderItemButton.addEventListener('click', () => addOrderItemRow());

    const showOrderDetail = async (id) => {
        try {
            const { data: order } = await request(`/api/orders/${id}`);
            const fields = [
                ['Kode order', order.order_code],
                ['Pelanggan', order.customer_name],
                ['Layanan', order.service_type],
                ['Nomor WhatsApp', order.customer_phone || '—'],
                ['Jumlah', `${order.quantity ?? order.weight_kg} ${order.unit ?? 'kg'}`],
                ['Harga per satuan', formatCurrency(order.unit_price ?? order.price_per_kg)],
                ['Estimasi', order.estimated_days ? `${order.estimated_days} hari` : '—'],
                ['Perkiraan selesai', formatDateOnly(order.estimated_ready_at)],
                ['Ketepatan', getOrderTimeliness(order).label],
                ['Total', formatCurrency(order.total)],
                ['Status', order.status],
                ['Dibuat', new Date(order.created_at).toLocaleString('id-ID')],
            ];
            (order.items ?? []).forEach((item, index) => {
                fields.push([
                    `Item ${index + 1}`,
                    `${item.service_name} · ${item.quantity} ${item.unit} × ${formatCurrency(item.unit_price)} = ${formatCurrency(item.subtotal)}`,
                ]);
            });
            (order.status_histories ?? []).forEach((history) => {
                fields.push([
                    'Riwayat status',
                    `${history.from_status ?? 'Pesanan dibuat'} → ${history.to_status} · ${new Date(history.created_at).toLocaleString('id-ID')}`,
                ]);
            });
            (order.notifications ?? []).forEach((notification) => {
                fields.push([
                    notification.event === 'late' ? 'Notifikasi terlambat' : 'Notifikasi selesai',
                    notification.status === 'sent'
                        ? `Terkirim${notification.sent_at ? ` (${new Date(notification.sent_at).toLocaleString('id-ID')})` : ''}`
                        : notification.status === 'queued'
                            ? 'Dalam antrean'
                            : notification.status === 'failed'
                                ? `Gagal dikirim: ${notification.reason || 'Periksa konfigurasi WhatsApp.'}`
                                : notification.status === 'skipped'
                                    ? 'Dilewati'
                                    : 'Menunggu konfigurasi',
                ]);
            });
            detailContent.replaceChildren();

            fields.forEach(([label, value]) => {
                const item = cloneTemplate(ordersApp, '[data-order-detail-item-template]');
                item.querySelector('[data-detail-label]').textContent = label;
                item.querySelector('[data-detail-value]').textContent = value;
                detailContent.append(item);
            });

            detailPanel.hidden = false;
            detailPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } catch (error) {
            showOrdersFeedback(error instanceof Error ? error.message : 'Detail pesanan gagal dimuat.', true);
        }
    };

    const editOrder = async (id) => {
        try {
            if (serviceLoadPromise) {
                await serviceLoadPromise;
            }
            const { data: order } = await request(`/api/orders/${id}`);
            editingOrderId = order.id;
            editor.hidden = false;
            submitButton.disabled = false;
            newOrderLink.textContent = 'Tutup form';
            newOrderLink.setAttribute('aria-expanded', 'true');
            form.elements.customer_name.value = order.customer_name;
            form.elements.customer_phone.value = order.customer_phone ?? '';
            const orderPhone = (order.customer_phone ?? '').replace(/\D/g, '');
            const matchedCustomer = managedCustomers.find((customer) => customer.phone_number.replace(/\D/g, '') === orderPhone);
            customerSelect.value = matchedCustomer ? String(matchedCustomer.id) : '';
            form.elements.customer_phone.required = !order.customer_phone;
            form.elements.customer_whatsapp_opt_in.checked = Boolean(order.customer_whatsapp_opt_in);
            const existingRows = itemRows();
            existingRows.slice(1).forEach((row) => row.remove());
            const savedItems = order.items?.length
                ? order.items
                : [{
                    service_id: order.service_id,
                    service_name: order.service_type,
                    quantity: order.quantity ?? order.weight_kg,
                    unit: order.unit ?? 'kg',
                    unit_price: order.unit_price ?? order.price_per_kg,
                    estimated_days: order.estimated_days,
                }];
            savedItems.forEach((savedItem, index) => {
                const row = index === 0 ? itemRows()[0] : addOrderItemRow();
                const select = row.querySelector('[data-order-service]');
                const service = availableServices.find((candidate) => candidate.id === Number(savedItem.service_id));
                if (service) {
                    select.value = String(service.id);
                } else if (savedItems.length === 1 && !savedItem.service_id) {
                    addLegacyServiceOption({
                        service_type: savedItem.service_name ?? order.service_type,
                        unit_price: savedItem.unit_price ?? order.unit_price,
                        price_per_kg: order.price_per_kg,
                        unit: savedItem.unit ?? order.unit,
                        estimated_days: savedItem.estimated_days ?? order.estimated_days,
                    }, select);
                    select.value = 'legacy';
                } else {
                    select.value = '';
                }
                row.querySelector('[data-order-quantity]').value = savedItem.quantity;
            });
            updateItemRemoveButtons();
            updateServiceSummary();
            orderStatusField.hidden = false;
            const statusSelect = form.elements.status;
            const nextStatus = {
                menunggu: ['diproses'],
                diproses: ['selesai'],
                selesai: ['diambil'],
                diambil: [],
            }[order.status] ?? [];
            statusSelect.replaceChildren(new Option(order.status, order.status));
            nextStatus.forEach((status) => statusSelect.add(new Option(status, status)));
            statusSelect.value = order.status;
            statusSelect.disabled = nextStatus.length === 0;
            form.elements.status.value = order.status;
            submitButton.textContent = 'Simpan perubahan';
            cancelEditButton.hidden = false;
            ordersApp.querySelector('#order-form-title').textContent = `Ubah ${order.order_code}`;
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (error) {
            showOrdersFeedback(error instanceof Error ? error.message : 'Pesanan gagal dimuat untuk diubah.', true);
        }
    };

    const cancelOrder = async (order) => {
        if (!window.confirm(`Batalkan pesanan ${order.order_code}? Riwayatnya tetap tersimpan.`)) {
            return;
        }

        try {
            const result = await request(`/api/orders/${order.id}`, 'DELETE');
            showOrdersFeedback(result.message);
            await loadOrders();
        } catch (error) {
            showOrdersFeedback(error instanceof Error ? error.message : 'Pesanan gagal dibatalkan.', true);
        }
    };

    const renderOrders = (orders, total) => {
        ordersList.replaceChildren();
        ordersCount.textContent = `${orders.length} ditampilkan dari ${total} pesanan`;

        if (orders.length === 0) {
            const row = cloneTemplate(ordersApp, '[data-order-empty-template]');
            row.querySelector('[data-empty-message]').textContent = allOrders.length === 0
                ? 'Belum ada pesanan.'
                : 'Tidak ada pesanan yang cocok dengan pencarian.';
            ordersList.append(row);
            return;
        }

        orders.forEach((order) => {
            const row = cloneTemplate(ordersApp, '[data-order-row-template]');
            row.querySelector('[data-order-code]').textContent = order.order_code;
            row.querySelector('[data-order-customer]').textContent = order.customer_name;
            row.querySelector('[data-order-service-name]').textContent = order.service_type;
            row.querySelector('[data-order-quantity]').textContent = `${order.quantity ?? order.weight_kg} ${order.unit ?? 'kg'}`;
            row.querySelector('[data-order-total]').textContent = formatCurrency(order.total);

            const statusBadge = row.querySelector('[data-order-status]');
            statusBadge.className = `order-status order-status-${order.status}`;
            statusBadge.textContent = order.status;
            renderOrderTimeliness(row.querySelector('[data-order-timeliness]'), order);
            row.querySelector('[data-order-estimate]').textContent = order.estimated_ready_at
                ? `Estimasi ${formatDateOnly(order.estimated_ready_at)}`
                : 'Estimasi belum tersedia';
            row.querySelector('[data-order-action="detail"]').addEventListener('click', () => showOrderDetail(order.id));
            const editButton = row.querySelector('[data-order-action="edit"]');
            const cancelButton = row.querySelector('[data-order-action="cancel"]');
            editButton.hidden = !canManageOrders || order.status === 'dibatalkan';
            cancelButton.hidden = !canManageOrders || !['menunggu', 'diproses'].includes(order.status);
            editButton.addEventListener('click', () => editOrder(order.id));
            cancelButton.addEventListener('click', () => cancelOrder(order));
            ordersList.append(row);
        });
    };

    const updateSummary = (summary) => {
        if (!summaryTotal || !summaryActive || !summaryPending || !summaryLate) {
            return;
        }
        summaryTotal.textContent = String(summary.total);
        summaryActive.textContent = String(summary.active);
        summaryPending.textContent = String(summary.pending);
        summaryLate.textContent = String(summary.late);
    };

    async function loadOrders() {
        try {
            const params = new URLSearchParams({
                page: String(currentOrdersPage),
                per_page: '25',
            });
            if (ordersSearch.value.trim()) {
                params.set('search', ordersSearch.value.trim());
            }
            if (statusFilter.value) {
                params.set('status', statusFilter.value);
            }
            const { data: orders, meta } = await request(`/api/orders?${params}`);
            if (meta.current_page > meta.last_page && meta.last_page > 0) {
                currentOrdersPage = meta.last_page;
                await loadOrders();
                return;
            }
            allOrders = orders;
            currentOrdersPage = meta.current_page;
            lastOrdersPage = meta.last_page;
            updateSummary(meta.summary);
            renderOrders(orders, meta.total);
            ordersPageLabel.textContent = `Halaman ${currentOrdersPage} dari ${lastOrdersPage}`;
            ordersPagePrevious.disabled = currentOrdersPage <= 1;
            ordersPageNext.disabled = currentOrdersPage >= lastOrdersPage;
        } catch (error) {
            showOrdersFeedback(error instanceof Error ? error.message : 'Daftar pesanan gagal dimuat.', true);
        }
    }

    if (!token) {
        window.location.assign('/login');
    } else {
        request('/api/auth/me')
            .then(({ user }) => {
                const roles = user.roles ?? [];
                canManageOrders = roles.includes('KASIR') && !roles.includes('PEMILIK');
                const isOwner = roles.includes('PEMILIK');
                const dashboardPath = isOwner ? '/owner-dashboard' : '/dashboard';
                if (dashboardHomeLink) {
                    dashboardHomeLink.href = dashboardPath;
                }
                if (dashboardLink) {
                    dashboardLink.href = dashboardPath;
                    dashboardLink.textContent = isOwner ? 'Dashboard Pemilik' : 'Dashboard Kasir';
                }
                roleLabel.textContent = isOwner ? 'PEMILIK' : 'KASIR';
                newOrderLink.hidden = !canManageOrders;
                ordersApp.dataset.ordersRole = isOwner ? 'owner' : 'cashier';
                if (userLabel) {
                    userLabel.textContent = `${user.name} · ${roles.join(', ')}`;
                }
                if (!canManageOrders) {
                    editor.hidden = true;
                }
                ownerNote.hidden = canManageOrders;
                setDashboardView();
                loadManagedCustomers();
                if (canManageOrders) {
                    serviceLoadPromise = loadServices();
                } else if (isOwner) {
                    loadManagedServices();
                }
                loadOrders();
            })
            .catch((error) => {
                showOrdersFeedback(error instanceof Error ? error.message : 'Sesi tidak dapat diperiksa.', true);
            });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            submitButton.disabled = true;
            const values = Object.fromEntries(new FormData(form).entries());
            values.customer_whatsapp_opt_in = form.elements.customer_whatsapp_opt_in.checked;
            if (!values.customer_phone) {
                delete values.customer_phone;
            }

            const rows = itemRows();
            const firstSelect = rows[0].querySelector('[data-order-service]');
            if (rows.length === 1 && firstSelect.value === 'legacy') {
                delete values.service_id;
                delete values.quantity;
                values.service_type = firstSelect.selectedOptions[0].dataset.name;
                values.weight_kg = Number(rows[0].querySelector('[data-order-quantity]').value);
                values.price_per_kg = Number(firstSelect.selectedOptions[0].dataset.price);
            } else {
                values.items = rows.map((row) => ({
                    service_id: Number(row.querySelector('[data-order-service]').value),
                    quantity: Number(row.querySelector('[data-order-quantity]').value),
                }));
                delete values.service_id;
                delete values.quantity;
                if (editingOrderId === null) {
                    delete values.status;
                }
            }

            try {
                const result = editingOrderId
                    ? await request(`/api/orders/${editingOrderId}`, 'PATCH', values)
                    : await request('/api/orders', 'POST', values);
                resetOrderForm();
                showOrdersFeedback(result.message);
                await loadOrders();
                await loadManagedCustomers();
            } catch (error) {
                showOrdersFeedback(error instanceof Error ? error.message : 'Pesanan gagal disimpan.', true);
            } finally {
                submitButton.disabled = availableServices.length === 0 && editingOrderId === null;
            }
        });

        cancelEditButton.addEventListener('click', resetOrderForm);
        customerSelect.addEventListener('change', () => {
            const customer = managedCustomers.find((item) => String(item.id) === customerSelect.value);
            if (!customer) {
                return;
            }

            form.elements.customer_name.value = customer.name;
            form.elements.customer_phone.value = customer.phone_number;
        });
        ordersApp.querySelector('[data-orders-refresh]').addEventListener('click', loadOrders);
        ordersSearch.addEventListener('input', () => {
            window.clearTimeout(orderSearchTimer);
            orderSearchTimer = window.setTimeout(() => {
                currentOrdersPage = 1;
                loadOrders();
            }, 250);
        });
        statusFilter.addEventListener('change', () => {
            statusTabs.forEach((tab) => {
                const isCurrent = tab.dataset.ordersStatusTab === statusFilter.value;
                tab.classList.toggle('is-current', isCurrent);
                tab.setAttribute('aria-pressed', String(isCurrent));
            });
            currentOrdersPage = 1;
            loadOrders();
        });
        ordersPagePrevious.addEventListener('click', () => {
            if (currentOrdersPage > 1) {
                currentOrdersPage--;
                loadOrders();
            }
        });
        ordersPageNext.addEventListener('click', () => {
            if (currentOrdersPage < lastOrdersPage) {
                currentOrdersPage++;
                loadOrders();
            }
        });
        statusTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                statusFilter.value = tab.dataset.ordersStatusTab;
                statusFilter.dispatchEvent(new Event('change'));
            });
        });
        newOrderLink.addEventListener('click', () => {
            if (!editor.hidden) {
                editor.hidden = true;
                newOrderLink.textContent = '+ Pesanan baru';
                newOrderLink.setAttribute('aria-expanded', 'false');
                if (window.location.hash === '#order-form') {
                    window.location.hash = 'orders';
                }
                return;
            }

            if (window.location.hash !== '#order-form') {
                window.location.hash = 'order-form';
            } else {
                setDashboardView();
            }
        });
        ordersApp.querySelector('[data-order-detail-close]').addEventListener('click', () => {
            detailPanel.hidden = true;
        });
        const logoutButton = ordersApp.querySelector('[data-orders-logout]');
        if (logoutButton) {
            logoutButton.addEventListener('click', async (event) => {
                const button = event.currentTarget;
                button.disabled = true;

                try {
                    await request('/api/auth/logout', 'POST');
                    await logoutWebSession();
                } catch (error) {
                    showOrdersFeedback(error instanceof Error ? error.message : 'Logout gagal.', true);
                    button.disabled = false;
                    return;
                }

                sessionStorage.removeItem(tokenKey);
                window.location.assign('/login');
            });
        }
    }
}

const cashierDashboard = document.querySelector('[data-cashier-dashboard]');

if (cashierDashboard instanceof HTMLElement) {
    const token = sessionStorage.getItem(tokenKey);
    const feedback = cashierDashboard.querySelector('[data-cashier-feedback]');
    const ordersList = cashierDashboard.querySelector('[data-cashier-orders]');
    const countLabel = cashierDashboard.querySelector('[data-cashier-count]');
    const nameLabel = cashierDashboard.querySelector('[data-cashier-name]');
    const statusLabels = {
        menunggu: 'Menunggu',
        diproses: 'Diproses',
        selesai: 'Selesai',
        diambil: 'Diambil',
    };
    const nextStatuses = {
        menunggu: ['diproses', '→ Diproses'],
        diproses: ['selesai', '→ Selesai'],
        selesai: ['diambil', 'Tandai diambil'],
    };
    let canManageOrders = false;

    const showDashboardError = (message) => {
        feedback.textContent = message;
        feedback.hidden = false;
    };

    const request = async (path, method = 'GET', body = null) => {
        const headers = {
            Accept: 'application/json',
            Authorization: `Bearer ${token}`,
        };
        const options = { method, headers };

        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const response = await fetch(path, options);
        let payload;

        try {
            payload = await response.json();
        } catch {
            throw new Error('Server mengirim respons yang tidak dapat dibaca.');
        }

        if (response.status === 401) {
            sessionStorage.removeItem(tokenKey);
            window.location.assign('/login');
            throw new Error('Sesi berakhir. Silakan masuk kembali.');
        }

        if (!response.ok) {
            const validationMessage = Object.values(payload.errors ?? {})[0]?.[0];
            throw new Error(validationMessage ?? payload.message ?? 'Permintaan gagal. Coba lagi.');
        }

        return payload;
    };

    const updateStats = (summary) => {
        const statusCounts = summary.status_counts ?? {};
        cashierDashboard.querySelector('[data-cashier-waiting]').textContent = String(statusCounts.menunggu ?? 0);
        cashierDashboard.querySelector('[data-cashier-processing]').textContent = String(statusCounts.diproses ?? 0);
        cashierDashboard.querySelector('[data-cashier-ready]').textContent = String(statusCounts.selesai ?? 0);
        cashierDashboard.querySelector('[data-cashier-picked]').textContent = String(statusCounts.diambil ?? 0);
        cashierDashboard.querySelector('[data-cashier-late]').textContent = String(summary.late_count ?? 0);
    };

    const renderOrders = (activeOrders, total) => {
        ordersList.replaceChildren();
        countLabel.textContent = `${activeOrders.length} ditampilkan dari ${total} pesanan aktif`;

        if (activeOrders.length === 0) {
            const row = cloneTemplate(cashierDashboard, '[data-cashier-order-empty-template]');
            row.querySelector('[data-empty-message]').textContent = total === 0
                ? 'Belum ada pesanan.'
                : 'Tidak ada pesanan yang perlu diproses.';
            ordersList.append(row);
            return;
        }

        activeOrders.forEach((order) => {
            const row = cloneTemplate(cashierDashboard, '[data-cashier-order-row-template]');
            row.querySelector('[data-order-code]').textContent = order.order_code;
            row.querySelector('[data-order-customer]').textContent = order.customer_name;
            row.querySelector('[data-order-service-name]').textContent = order.service_type;
            const statusBadge = row.querySelector('[data-order-status]');
            statusBadge.className = `cashier-status cashier-status-${order.status}`;
            statusBadge.textContent = statusLabels[order.status] ?? order.status;
            renderOrderTimeliness(row.querySelector('[data-order-timeliness]'), order);
            const nextStatus = nextStatuses[order.status];

            if (nextStatus && canManageOrders) {
                const button = row.querySelector('[data-order-advance]');
                button.hidden = false;
                button.textContent = nextStatus[1];
                button.addEventListener('click', async () => {
                    button.disabled = true;

                    try {
                        await request(`/api/orders/${order.id}`, 'PATCH', { status: nextStatus[0] });
                        await loadOrders();
                    } catch (error) {
                        showDashboardError(error instanceof Error ? error.message : 'Status pesanan gagal diperbarui.');
                        button.disabled = false;
                    }
                });
            }
            ordersList.append(row);
        });
    };

    async function loadOrders() {
        try {
            const { data } = await request('/api/orders/dashboard');
            updateStats(data);
            renderOrders(data.active_orders, data.active_count);
            feedback.hidden = true;
        } catch (error) {
            showDashboardError(error instanceof Error ? error.message : 'Daftar pesanan gagal dimuat.');
        }
    }

    if (!token) {
        window.location.assign('/login');
    } else {
        request('/api/auth/me')
            .then(({ user }) => {
                const roles = user.roles ?? [];
                canManageOrders = roles.includes('KASIR') && !roles.includes('PEMILIK');

                if (!canManageOrders) {
                    const destination = roles.includes('PEMILIK')
                        ? '/owner-dashboard'
                        : roles.includes('KASIR') ? '/dashboard' : '/login';
                    window.location.replace(destination);
                    return;
                }

                nameLabel.textContent = user.name;
                cashierDashboard.querySelector('.cashier-profile span').textContent = 'Kasir';
                loadOrders();
            })
            .catch((error) => {
                showDashboardError(error instanceof Error ? error.message : 'Sesi tidak dapat diperiksa.');
            });

        cashierDashboard.querySelector('[data-cashier-refresh]').addEventListener('click', loadOrders);
        cashierDashboard.querySelector('[data-cashier-logout]').addEventListener('click', async (event) => {
            const button = event.currentTarget;
            button.disabled = true;

            try {
                await request('/api/auth/logout', 'POST');
                await logoutWebSession();
            } catch (error) {
                showDashboardError(error instanceof Error ? error.message : 'Logout gagal.');
                button.disabled = false;
                return;
            }

            sessionStorage.removeItem(tokenKey);
            window.location.assign('/login');
        });
    }
}

    const ownerDashboard = document.querySelector('[data-owner-dashboard]');

    if (ownerDashboard instanceof HTMLElement) {
        const token = sessionStorage.getItem(tokenKey);
        const feedback = ownerDashboard.querySelector('[data-owner-feedback]');
        const ordersTable = ownerDashboard.querySelector('[data-owner-orders]');
        const chart = ownerDashboard.querySelector('[data-owner-chart]');

        const request = async (path, method = 'GET') => {
            const response = await fetch(path, {
                method,
                headers: {
                    Accept: 'application/json',
                    Authorization: `Bearer ${token}`,
                },
            });
            let payload;

            try {
                payload = await response.json();
            } catch {
                throw new Error('Server mengirim respons yang tidak dapat dibaca.');
            }

            if (response.status === 401) {
                sessionStorage.removeItem(tokenKey);
                window.location.assign('/login');
                throw new Error('Sesi berakhir. Silakan masuk kembali.');
            }

            if (!response.ok) {
                const validationMessage = Object.values(payload.errors ?? {})[0]?.[0];
                throw new Error(validationMessage ?? payload.message ?? 'Permintaan gagal. Coba lagi.');
            }

            return payload;
        };

        const showOwnerErrors = (messages) => {
            feedback.textContent = messages.join(' ');
            feedback.hidden = messages.length === 0;
        };

        const formatCurrency = (amount) => new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0,
        }).format(amount);

        const formatDate = (value) => {
            const date = new Date(value);

            if (Number.isNaN(date.getTime())) {
                return '—';
            }

            return new Intl.DateTimeFormat('id-ID', {
                day: 'numeric',
                month: 'short',
                hour: '2-digit',
                minute: '2-digit',
            }).format(date);
        };

        const renderChart = (dailyCounts) => {
            const days = dailyCounts.map(({ date, count }) => ({
                key: date,
                label: new Intl.DateTimeFormat('id-ID', { weekday: 'short' })
                    .format(new Date(`${date}T12:00:00`)),
                count: Number(count),
            }));
            const maximum = Math.max(1, ...days.map((day) => Number(day.count)));
            chart.replaceChildren();

            days.forEach((day) => {
                const column = cloneTemplate(ownerDashboard, '[data-owner-chart-day-template]');
                column.setAttribute('aria-label', `${day.key}: ${day.count} pesanan`);
                const bar = column.querySelector('[data-chart-bar]');
                bar.className = 'owner-chart-bar';
                bar.style.height = `${Math.max(6, (day.count / maximum) * 100)}%`;
                bar.title = `${day.count} pesanan`;
                const label = column.querySelector('[data-chart-label]');
                label.textContent = day.label;
                chart.append(column);
            });
        };

        const renderOrders = (data) => {
            const attentionOrders = data.attention_orders;
            const recentCount = data.daily_counts.reduce((sum, day) => sum + Number(day.count), 0);

            ownerDashboard.querySelector('[data-owner-attention]').textContent = String(data.attention_count);
            ownerDashboard.querySelector('[data-owner-late]').textContent = String(data.late_count);
            ownerDashboard.querySelector('[data-owner-active]').textContent = String(data.active_count);
            ownerDashboard.querySelector('[data-owner-week]').textContent = String(recentCount);
            ownerDashboard.querySelector('[data-owner-value]').textContent = formatCurrency(data.active_total);

            const alert = ownerDashboard.querySelector('[data-owner-alert]');
            alert.hidden = data.attention_count === 0 && data.late_count === 0;
            ownerDashboard.querySelector('[data-owner-alert-text]').textContent = data.attention_count > 0
                ? `${data.late_count > 0 ? `${data.late_count} pesanan terlambat. ` : ''}${data.attention_count} pesanan masih menunggu atau diproses.`
                : '';

            ordersTable.replaceChildren();
            ownerDashboard.querySelector('[data-owner-orders-count]').textContent =
                `${data.attention_count} pesanan menunggu atau diproses · ${data.late_count} terlambat`;

            if (attentionOrders.length === 0) {
                const row = cloneTemplate(ownerDashboard, '[data-owner-order-empty-template]');
                row.querySelector('[data-empty-message]').textContent = 'Tidak ada pesanan yang perlu perhatian.';
                ordersTable.append(row);
            } else {
                attentionOrders.slice(0, 8).forEach((order) => {
                    const row = cloneTemplate(ownerDashboard, '[data-owner-order-row-template]');
                    row.querySelector('[data-order-code]').textContent = order.order_code;
                    row.querySelector('[data-order-customer]').textContent = order.customer_name;
                    const status = row.querySelector('[data-order-status]');
                    status.className = `owner-order-status owner-order-status-${order.status}`;
                    status.textContent = order.status === 'menunggu' ? 'Menunggu' : 'Diproses';
                    renderOrderTimeliness(row.querySelector('[data-order-timeliness]'), order);
                    row.querySelector('[data-order-service-name]').textContent = order.service_type;
                    row.querySelector('[data-order-estimate]').textContent = order.estimated_ready_at
                        ? formatDateOnly(order.estimated_ready_at)
                        : '—';
                    ordersTable.append(row);
                });
            }

            renderChart(data.daily_counts);
        };

        const loadOwnerData = async () => {
            try {
                const { data } = await request('/api/orders/dashboard');
                renderOrders(data);
                showOwnerErrors([]);
            } catch (error) {
                showOwnerErrors([
                    `Pesanan gagal dimuat: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`,
                ]);
            }
        };

        if (!token) {
            window.location.assign('/login');
        } else {
            request('/api/auth/me')
                .then(({ user }) => {
                    const roles = user.roles ?? [];

                    if (!roles.includes('PEMILIK')) {
                        window.location.replace(roles.includes('KASIR') ? '/dashboard' : '/login');
                        return;
                    }

                    ownerDashboard.querySelector('[data-owner-name]').textContent = user.name;
                    ownerDashboard.querySelector('[data-owner-laundry-name]').textContent = user.laundry_name || user.name;
                    loadOwnerData();
                })
                .catch((error) => {
                    showOwnerErrors([error instanceof Error ? error.message : 'Sesi tidak dapat diperiksa.']);
                });

            ownerDashboard.querySelector('[data-owner-refresh]').addEventListener('click', loadOwnerData);
            ownerDashboard.querySelector('[data-owner-logout]').addEventListener('click', async (event) => {
                const button = event.currentTarget;
                button.disabled = true;

                try {
                    await request('/api/auth/logout', 'POST');
                    await logoutWebSession();
                } catch (error) {
                    showOwnerErrors([error instanceof Error ? error.message : 'Logout gagal.']);
                    button.disabled = false;
                    return;
                }

                sessionStorage.removeItem(tokenKey);
                window.location.assign('/login');
            });
        }
    }

    const ownerUsersPage = document.querySelector('[data-owner-users-page]');

    if (ownerUsersPage instanceof HTMLElement) {
        const token = sessionStorage.getItem(tokenKey);
        const feedback = ownerUsersPage.querySelector('[data-owner-users-feedback]');
        const usersTable = ownerUsersPage.querySelector('[data-owner-users]');
        const usersCount = ownerUsersPage.querySelector('[data-owner-users-count]');
        const userForm = ownerUsersPage.querySelector('[data-owner-user-form]');
        const userFormTitle = ownerUsersPage.querySelector('#owner-user-form-title');
        const newUserButton = ownerUsersPage.querySelector('[data-owner-user-new]');
        const submitUserButton = ownerUsersPage.querySelector('[data-owner-user-submit]');
        const cancelUserButton = ownerUsersPage.querySelector('[data-owner-user-cancel]');
        let editingUserId = null;

        const resetPasswordToggles = () => {
            userForm.querySelectorAll('[data-password-toggle]').forEach((button) => {
                const input = document.getElementById(button.dataset.passwordToggle);
                if (input instanceof HTMLInputElement) {
                    input.type = 'password';
                }
                button.textContent = 'Lihat';
                button.setAttribute('aria-label', `Tampilkan ${button.dataset.passwordLabel}`);
                button.setAttribute('aria-pressed', 'false');
            });
        };

        const request = async (path, method = 'GET', body = null) => {
            const headers = {
                Accept: 'application/json',
                Authorization: `Bearer ${token}`,
            };
            const options = { method, headers };

            if (body !== null) {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(body);
            }

            const response = await fetch(path, options);
            let payload;

            try {
                payload = await response.json();
            } catch {
                throw new Error('Server mengirim respons yang tidak dapat dibaca.');
            }

            if (response.status === 401) {
                sessionStorage.removeItem(tokenKey);
                window.location.assign('/login');
                throw new Error('Sesi berakhir. Silakan masuk kembali.');
            }

            if (!response.ok) {
                const validationMessage = Object.values(payload.errors ?? {})[0]?.[0];
                throw new Error(validationMessage ?? payload.message ?? 'Permintaan gagal. Coba lagi.');
            }

            return payload;
        };

        const showUsersFeedback = (message, isError = false) => {
            feedback.textContent = message;
            feedback.classList.toggle('is-error', isError);
            feedback.classList.toggle('is-success', !isError);
            feedback.hidden = !message;
        };

        const resetUserForm = () => {
            userForm.reset();
            resetPasswordToggles();
            userForm.hidden = true;
            editingUserId = null;
            userForm.elements.password.required = true;
            userForm.elements.password_confirmation.required = true;
            userFormTitle.textContent = 'Tambah akun kasir';
            submitUserButton.textContent = 'Simpan pengguna';
            newUserButton.textContent = '+ Tambah pengguna';
        };

        const editUser = (user) => {
            userForm.reset();
            resetPasswordToggles();
            editingUserId = user.id;
            userForm.elements.name.value = user.name;
            userForm.elements.username.value = user.username;
            userForm.elements.email.value = user.email;
            userForm.elements.password.required = false;
            userForm.elements.password_confirmation.required = false;
            userForm.hidden = false;
            userFormTitle.textContent = `Ubah akun ${user.name}`;
            submitUserButton.textContent = 'Simpan perubahan';
            newUserButton.textContent = '+ Tambah pengguna';
            userForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        };

        const renderUsers = (users) => {
            const activeUsers = users.filter((user) => user.is_active).length;
            usersCount.textContent = `${activeUsers} aktif dari ${users.length} akun kasir`;
            usersTable.replaceChildren();

            if (users.length === 0) {
                const row = cloneTemplate(ownerUsersPage, '[data-owner-user-empty-template]');
                row.querySelector('[data-empty-message]').textContent = 'Belum ada akun kasir.';
                usersTable.append(row);
                return;
            }

            users.forEach((user) => {
                const row = cloneTemplate(ownerUsersPage, '[data-owner-user-row-template]');
                row.querySelector('[data-user-name]').textContent = user.name;
                row.querySelector('[data-user-username]').textContent = user.username;
                row.querySelector('[data-user-email]').textContent = user.email;
                const status = row.querySelector('[data-user-status]');
                status.className = `owner-user-status ${user.is_active ? 'owner-user-active' : 'owner-user-inactive'}`;
                status.textContent = user.is_active ? 'Aktif' : 'Nonaktif';
                row.querySelector('[data-user-edit]').addEventListener('click', () => editUser(user));

                const toggleButton = row.querySelector('[data-user-toggle]');
                toggleButton.textContent = user.is_active ? 'Nonaktifkan' : 'Aktifkan';
                toggleButton.classList.toggle('service-delete-button', user.is_active);
                toggleButton.addEventListener('click', async () => {
                    if (user.is_active && !window.confirm(`Nonaktifkan akun ${user.name}? Akun ini tidak dapat masuk sampai diaktifkan kembali.`)) {
                        return;
                    }

                    toggleButton.disabled = true;
                    try {
                        const result = user.is_active
                            ? await request(`/api/owner/cashiers/${user.id}`, 'DELETE')
                            : await request(`/api/owner/cashiers/${user.id}`, 'PATCH', { is_active: true });
                        const loaded = await loadUsers();
                        if (loaded) {
                            showUsersFeedback(result.message);
                        } else {
                            toggleButton.disabled = false;
                        }


                    } catch (error) {
                        showUsersFeedback(error instanceof Error ? error.message : 'Status akun gagal diperbarui.', true);
                        toggleButton.disabled = false;
                    }
                });
                usersTable.append(row);
            });
        };

        const loadUsers = async () => {
            showUsersFeedback('');
            try {
                const { data: users } = await request('/api/owner/cashiers');
                renderUsers(users);
                return true;
            } catch (error) {
                showUsersFeedback(`Pengguna gagal dimuat: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`, true);
                return false;
            }
        };

        newUserButton.addEventListener('click', () => {
            if (!userForm.hidden && editingUserId === null) {
                resetUserForm();
                return;
            }

            resetUserForm();
            userForm.hidden = false;
            userForm.elements.name.focus();
        });
        cancelUserButton.addEventListener('click', resetUserForm);

        userForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            submitUserButton.disabled = true;

            const values = Object.fromEntries(new FormData(userForm).entries());
            if (!values.password) {
                delete values.password;
                delete values.password_confirmation;
            }

            try {
                const result = editingUserId
                    ? await request(`/api/owner/cashiers/${editingUserId}`, 'PATCH', values)
                    : await request('/api/owner/cashiers', 'POST', values);
                resetUserForm();
                const loaded = await loadUsers();
                if (loaded) {
                    showUsersFeedback(result.message);
                }
            } catch (error) {
                showUsersFeedback(error instanceof Error ? error.message : 'Akun gagal disimpan.', true);
            } finally {
                submitUserButton.disabled = false;
            }
        });

        if (!token) {
            window.location.assign('/login');
        } else {
            request('/api/auth/me')
                .then(({ user }) => {
                    const roles = user.roles ?? [];

                    if (!roles.includes('PEMILIK')) {
                        window.location.replace(roles.includes('KASIR') ? '/dashboard' : '/login');
                        return;
                    }

                    ownerUsersPage.querySelector('[data-owner-users-name]').textContent = user.name;
                    ownerUsersPage.querySelector('[data-owner-laundry-name]').textContent = user.laundry_name || user.name;
                    loadUsers();
                })
                .catch((error) => {
                    showUsersFeedback(`Sesi tidak dapat diperiksa: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`, true);
                });

            ownerUsersPage.querySelector('[data-owner-users-refresh]').addEventListener('click', loadUsers);
            ownerUsersPage.querySelector('[data-owner-users-logout]').addEventListener('click', async (event) => {
                const button = event.currentTarget;
                button.disabled = true;

                try {
                    await request('/api/auth/logout', 'POST');
                    await logoutWebSession();
                } catch (error) {
                    showUsersFeedback(error instanceof Error ? error.message : 'Logout gagal.', true);
                    button.disabled = false;
                    return;
                }

                sessionStorage.removeItem(tokenKey);
                window.location.assign('/login');
            });
        }
    }

    const ownerReportsPage = document.querySelector('[data-owner-reports-page]');

    if (ownerReportsPage instanceof HTMLElement) {
        const token = sessionStorage.getItem(tokenKey);
        const feedback = ownerReportsPage.querySelector('[data-owner-reports-feedback]');
        const reportForm = ownerReportsPage.querySelector('[data-owner-report-form]');
        const reportStart = ownerReportsPage.querySelector('#owner-report-start');
        const reportEnd = ownerReportsPage.querySelector('#owner-report-end');
        const reportTable = ownerReportsPage.querySelector('[data-report-orders]');
        const reportPagePrevious = ownerReportsPage.querySelector('[data-report-page-previous]');
        const reportPageNext = ownerReportsPage.querySelector('[data-report-page-next]');
        const reportPageLabel = ownerReportsPage.querySelector('[data-report-page-label]');
        const currency = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0,
        });
        const reportDateKey = (date) => {
            const parts = new Intl.DateTimeFormat('en', {
                timeZone: 'Asia/Jakarta',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
            }).formatToParts(date);
            const values = Object.fromEntries(parts.map((part) => [part.type, part.value]));

            return `${values.year}-${values.month}-${values.day}`;
        };
        const reportDateLabel = (value) => {
            const date = new Date(value);

            if (Number.isNaN(date.getTime())) {
                return '—';
            }

            return new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                day: 'numeric',
                month: 'short',
                year: 'numeric',
            }).format(date);
        };
        const statusLabels = {
            menunggu: 'Menunggu',
            diproses: 'Diproses',
            selesai: 'Selesai',
            diambil: 'Diambil',
            dibatalkan: 'Dibatalkan',
        };

        const request = async (path, method = 'GET') => {
            const response = await fetch(path, {
                method,
                headers: {
                    Accept: 'application/json',
                    Authorization: `Bearer ${token}`,
                },
            });
            let payload;

            try {
                payload = await response.json();
            } catch {
                throw new Error('Server mengirim respons yang tidak dapat dibaca.');
            }

            if (response.status === 401) {
                sessionStorage.removeItem(tokenKey);
                window.location.assign('/login');
                throw new Error('Sesi berakhir. Silakan masuk kembali.');
            }

            if (!response.ok) {
                throw new Error(payload.message ?? 'Permintaan gagal. Coba lagi.');
            }

            return payload;
        };

        const showReportFeedback = (message, isError = false) => {
            feedback.textContent = message;
            feedback.classList.toggle('is-error', isError);
            feedback.classList.toggle('is-success', !isError);
            feedback.hidden = !message;
        };

        const renderReport = (orders, meta) => {
            const startDate = reportStart.value;
            const endDate = reportEnd.value;
            if (!startDate || !endDate || startDate > endDate) {
                showReportFeedback('Rentang tanggal tidak valid. Pastikan tanggal awal tidak melewati tanggal akhir.', true);
                return;
            }

            ownerReportsPage.querySelector('[data-report-order-count]').textContent = String(meta.total);
            ownerReportsPage.querySelector('[data-report-order-total]').textContent = currency.format(meta.summary.order_total);
            ownerReportsPage.querySelector('[data-report-paid-total]').textContent = currency.format(meta.summary.paid_total);
            ownerReportsPage.querySelector('[data-report-unpaid-total]').textContent = currency.format(meta.summary.unpaid_total);
            ownerReportsPage.querySelector('[data-report-orders-count]').textContent =
                `${meta.total} pesanan · ${reportDateLabel(`${startDate}T00:00:00+07:00`)} – ${reportDateLabel(`${endDate}T00:00:00+07:00`)}`;
            reportTable.replaceChildren();

            if (orders.length === 0) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.className = 'owner-empty';
                cell.colSpan = 7;
                cell.textContent = 'Tidak ada pesanan pada periode ini.';
                row.append(cell);
                reportTable.append(row);
                return;
            }

            orders.forEach((order) => {
                const row = document.createElement('tr');
                const values = [
                    reportDateLabel(order.created_at),
                    order.order_code,
                    order.customer_name,
                    order.service_type,
                    statusLabels[order.status] ?? order.status,
                    order.payment_status === 'lunas' ? 'Lunas' : 'Belum dibayar',
                    currency.format(Number(order.total)),
                ];

                values.forEach((value, index) => {
                    const cell = document.createElement('td');
                    cell.dataset.label = ['Tanggal', 'Kode', 'Pelanggan', 'Layanan', 'Status', 'Pembayaran', 'Total'][index];
                    cell.textContent = value;
                    row.append(cell);
                });
                reportTable.append(row);
            });
        };

        let currentReportPage = 1;
        let lastReportPage = 1;
        const loadReport = async () => {
            showReportFeedback('');
            const startDate = reportStart.value;
            const endDate = reportEnd.value;
            if (!startDate || !endDate || startDate > endDate) {
                showReportFeedback('Rentang tanggal tidak valid. Pastikan tanggal awal tidak melewati tanggal akhir.', true);
                return;
            }

            try {
                const params = new URLSearchParams({
                    start_date: startDate,
                    end_date: endDate,
                    page: String(currentReportPage),
                    per_page: '25',
                });
                const { data: orders, meta } = await request(`/api/owner/reports?${params}`);
                if (meta.current_page > meta.last_page && meta.last_page > 0) {
                    currentReportPage = meta.last_page;
                    await loadReport();
                    return;
                }
                currentReportPage = meta.current_page;
                lastReportPage = meta.last_page;
                renderReport(orders, meta);
                reportPageLabel.textContent = `Halaman ${currentReportPage} dari ${lastReportPage}`;
                reportPagePrevious.disabled = currentReportPage <= 1;
                reportPageNext.disabled = currentReportPage >= lastReportPage;
            } catch (error) {
                showReportFeedback(`Laporan gagal dimuat: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`, true);
            }
        };

        const today = reportDateKey(new Date());
        reportStart.value = `${today.slice(0, 7)}-01`;
        reportEnd.value = today;
        reportForm.addEventListener('submit', (event) => {
            event.preventDefault();
            currentReportPage = 1;
            loadReport();
        });
        reportPagePrevious.addEventListener('click', () => {
            if (currentReportPage > 1) {
                currentReportPage--;
                loadReport();
            }
        });
        reportPageNext.addEventListener('click', () => {
            if (currentReportPage < lastReportPage) {
                currentReportPage++;
                loadReport();
            }
        });

        if (!token) {
            window.location.assign('/login');
        } else {
            request('/api/auth/me')
                .then(({ user }) => {
                    const roles = user.roles ?? [];

                    if (!roles.includes('PEMILIK')) {
                        window.location.replace(roles.includes('KASIR') ? '/dashboard' : '/login');
                        return;
                    }

                    ownerReportsPage.querySelector('[data-owner-reports-name]').textContent = user.name;
                    ownerReportsPage.querySelector('[data-owner-reports-laundry-name]').textContent = user.laundry_name || user.name;
                    loadReport();
                })
                .catch((error) => {
                    showReportFeedback(`Sesi tidak dapat diperiksa: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`, true);
                });

            ownerReportsPage.querySelector('[data-owner-reports-refresh]').addEventListener('click', loadReport);
            ownerReportsPage.querySelector('[data-owner-reports-logout]').addEventListener('click', async (event) => {
                const button = event.currentTarget;
                button.disabled = true;

                try {
                    await request('/api/auth/logout', 'POST');
                    await logoutWebSession();
                } catch (error) {
                    showReportFeedback(error instanceof Error ? error.message : 'Logout gagal.', true);
                    button.disabled = false;
                    return;
                }

                sessionStorage.removeItem(tokenKey);
                window.location.assign('/login');
            });
        }
    }

const customersPage = document.querySelector('[data-customers-page]');

if (customersPage instanceof HTMLElement) {
    const token = sessionStorage.getItem(tokenKey);
    const feedback = customersPage.querySelector('[data-customers-feedback]');
    const customersList = customersPage.querySelector('[data-customers-list]');
    const customersCount = customersPage.querySelector('[data-customers-count]');
    const customersSearch = customersPage.querySelector('[data-customers-search]');
    const customerForm = customersPage.querySelector('[data-customer-form]');
    const customerFormPanel = customersPage.querySelector('[data-customer-form-panel]');
    const customerFormTitle = customersPage.querySelector('#customer-form-title');
    const newCustomerButton = customersPage.querySelector('[data-customer-new]');
    const submitCustomerButton = customersPage.querySelector('[data-customer-submit]');
    const cancelCustomerButton = customersPage.querySelector('[data-customer-cancel]');
    const cashierNav = customersPage.querySelector('[data-customers-cashier-nav]');
    const ownerNav = customersPage.querySelector('[data-customers-owner-nav]');
    let allCustomers = [];
    let canManageCustomers = false;
    let editingCustomerId = null;

    const request = async (path, method = 'GET', body = null) => {
        const headers = {
            Accept: 'application/json',
            Authorization: `Bearer ${token}`,
        };
        const options = { method, headers };

        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const response = await fetch(path, options);
        let payload;

        try {
            payload = await response.json();
        } catch {
            throw new Error('Server mengirim respons yang tidak dapat dibaca.');
        }

        if (response.status === 401) {
            sessionStorage.removeItem(tokenKey);
            window.location.assign('/login');
            throw new Error('Sesi berakhir. Silakan masuk kembali.');
        }

        if (!response.ok) {
            const validationMessage = Object.values(payload.errors ?? {})[0]?.[0];
            throw new Error(validationMessage ?? payload.message ?? 'Permintaan gagal. Coba lagi.');
        }

        return payload;
    };

    const showCustomersFeedback = (message, isError = false) => {
        feedback.textContent = message;
        feedback.classList.toggle('is-error', isError);
        feedback.classList.toggle('is-success', !isError);
        feedback.hidden = !message;
    };

    const resetCustomerForm = () => {
        customerForm.reset();
        customerForm.hidden = true;
        customerFormPanel.hidden = true;
        editingCustomerId = null;
        customerFormTitle.textContent = 'Tambah pelanggan';
        submitCustomerButton.textContent = 'Simpan pelanggan';
        newCustomerButton.textContent = '+ Tambah pelanggan';
    };

    const editCustomer = (customer) => {
        customerForm.reset();
        editingCustomerId = customer.id;
        customerForm.elements.name.value = customer.name;
        customerForm.elements.phone_number.value = customer.phone_number;
        customerForm.hidden = false;
        customerFormPanel.hidden = false;
        customerFormTitle.textContent = `Ubah data ${customer.name}`;
        submitCustomerButton.textContent = 'Simpan perubahan';
        customerForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    const renderCustomers = () => {
        const query = customersSearch.value.trim().toLocaleLowerCase('id-ID');
        const visibleCustomers = allCustomers.filter((customer) => (
            customer.name.toLocaleLowerCase('id-ID').includes(query)
            || customer.phone_number.toLocaleLowerCase('id-ID').includes(query)
        ));

        customersCount.textContent = `${allCustomers.length} pelanggan`;
        customersList.replaceChildren();

        if (visibleCustomers.length === 0) {
            const row = cloneTemplate(customersPage, '[data-customer-empty-template]');
            row.querySelector('.owner-empty').colSpan = canManageCustomers ? 4 : 3;
            row.querySelector('[data-empty-message]').textContent = allCustomers.length === 0
                ? 'Belum ada data pelanggan.'
                : 'Pelanggan tidak ditemukan.';
            customersList.append(row);
            return;
        }

        visibleCustomers.forEach((customer) => {
            const row = cloneTemplate(customersPage, '[data-customer-row-template]');
            row.querySelector('[data-customer-name]').textContent = customer.name;
            row.querySelector('[data-customer-phone]').textContent = customer.phone_number;
            const createdAt = new Date(customer.created_at);
            row.querySelector('[data-customer-created]').textContent = Number.isNaN(createdAt.getTime())
                ? '—'
                : createdAt.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
            if (canManageCustomers) {
                row.querySelector('[data-customer-edit]').addEventListener('click', () => editCustomer(customer));

                const deleteButton = row.querySelector('[data-customer-delete]');
                deleteButton.addEventListener('click', async () => {
                    if (!window.confirm(`Hapus data pelanggan ${customer.name}?`)) {
                        return;
                    }

                    deleteButton.disabled = true;
                    try {
                        const result = await request(`/api/customers/${customer.id}`, 'DELETE');
                        if (await loadCustomers()) {
                            showCustomersFeedback(result.message);
                        } else {
                            deleteButton.disabled = false;
                        }
                    } catch (error) {
                        showCustomersFeedback(error instanceof Error ? error.message : 'Pelanggan gagal dihapus.', true);
                        deleteButton.disabled = false;
                    }
                });
            } else {
                row.querySelector('[data-customer-actions]').remove();
            }
            customersList.append(row);
        });
    };

    const loadCustomers = async () => {
        showCustomersFeedback('');
        try {
            const { data } = await request('/api/customers');
            allCustomers = data;
            renderCustomers();
            return true;
        } catch (error) {
            showCustomersFeedback(`Data pelanggan gagal dimuat: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`, true);
            return false;
        }
    };

    newCustomerButton.addEventListener('click', () => {
        if (!customerForm.hidden && editingCustomerId === null) {
            resetCustomerForm();
            return;
        }

        resetCustomerForm();
        customerForm.hidden = false;
        customerFormPanel.hidden = false;
        customerForm.elements.name.focus();
    });
    cancelCustomerButton.addEventListener('click', resetCustomerForm);
    customersSearch.addEventListener('input', renderCustomers);

    customerForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        submitCustomerButton.disabled = true;
        const values = Object.fromEntries(new FormData(customerForm).entries());

        try {
            const result = editingCustomerId
                ? await request(`/api/customers/${editingCustomerId}`, 'PATCH', values)
                : await request('/api/customers', 'POST', values);
            resetCustomerForm();
            const loaded = await loadCustomers();
            if (loaded) {
                showCustomersFeedback(result.message);
            }
        } catch (error) {
            showCustomersFeedback(error instanceof Error ? error.message : 'Pelanggan gagal disimpan.', true);
        } finally {
            submitCustomerButton.disabled = false;
        }
    });

    if (!token) {
        window.location.assign('/login');
    } else {
        request('/api/auth/me')
            .then(({ user }) => {
                const roles = user.roles ?? [];
                const isOwner = roles.includes('PEMILIK');
                const isCashier = roles.includes('KASIR');

                if (!isOwner && !isCashier) {
                    window.location.replace('/login');
                    return;
                }

                customersPage.querySelector('[data-customers-user-name]').textContent = user.name;
                customersPage.querySelector('[data-customers-user-role]').textContent = isOwner ? 'Pemilik' : 'Kasir';
                canManageCustomers = isCashier && !isOwner;
                newCustomerButton.hidden = !canManageCustomers;
                customersPage.querySelector('[data-customer-actions-heading]').hidden = !canManageCustomers;
                customersPage.querySelectorAll('[data-customers-dashboard-link]').forEach((link) => {
                    link.href = isOwner ? '/owner-dashboard' : '/dashboard';
                });
                customersPage.querySelectorAll('[data-customers-orders-link]').forEach((link) => {
                    link.href = isOwner ? '/owner-dashboard#orders' : '/dashboard#orders';
                });
                cashierNav.hidden = isOwner;
                ownerNav.hidden = !isOwner;
                loadCustomers();
            })
            .catch((error) => {
                showCustomersFeedback(`Sesi tidak dapat diperiksa: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`, true);
            });

        customersPage.querySelector('[data-customers-refresh]').addEventListener('click', loadCustomers);
        customersPage.querySelector('[data-customers-logout]').addEventListener('click', async (event) => {
            const button = event.currentTarget;
            button.disabled = true;

            try {
                await request('/api/auth/logout', 'POST');
                await logoutWebSession();
            } catch (error) {
                showCustomersFeedback(error instanceof Error ? error.message : 'Logout gagal.', true);
                button.disabled = false;
                return;
            }

            sessionStorage.removeItem(tokenKey);
            window.location.assign('/login');
        });
    }
}

const paymentsPage = document.querySelector('[data-payments-page]');

if (paymentsPage instanceof HTMLElement) {
    const token = sessionStorage.getItem(tokenKey);
    const feedback = paymentsPage.querySelector('[data-payments-feedback]');
    const paymentsList = paymentsPage.querySelector('[data-payments-list]');
    const paymentsCount = paymentsPage.querySelector('[data-payments-count]');
    const paymentsSearch = paymentsPage.querySelector('[data-payments-search]');
    const paymentFilters = paymentsPage.querySelectorAll('[data-payment-filter]');
    const paymentsPagePrevious = paymentsPage.querySelector('[data-payments-page-previous]');
    const paymentsPageNext = paymentsPage.querySelector('[data-payments-page-next]');
    const paymentsPageLabel = paymentsPage.querySelector('[data-payments-page-label]');
    const cashierNav = paymentsPage.querySelector('[data-payments-cashier-nav]');
    const ownerNav = paymentsPage.querySelector('[data-payments-owner-nav]');
    const methodLabels = { tunai: 'Tunai', transfer: 'Transfer', qris: 'QRIS' };
    let canRecordPayments = false;
    let activePaymentFilter = 'all';
    let currentPaymentsPage = 1;
    let lastPaymentsPage = 1;
    let paymentsSearchTimer = null;

    const request = async (path, method = 'GET', body = null) => {
        const headers = {
            Accept: 'application/json',
            Authorization: `Bearer ${token}`,
        };
        const options = { method, headers };

        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const response = await fetch(path, options);
        let payload;

        try {
            payload = await response.json();
        } catch {
            throw new Error('Server mengirim respons yang tidak dapat dibaca.');
        }

        if (response.status === 401) {
            sessionStorage.removeItem(tokenKey);
            window.location.assign('/login');
            throw new Error('Sesi berakhir. Silakan masuk kembali.');
        }

        if (!response.ok) {
            const validationMessage = Object.values(payload.errors ?? {})[0]?.[0];
            throw new Error(validationMessage ?? payload.message ?? 'Permintaan gagal. Coba lagi.');
        }

        return payload;
    };

    const showPaymentsFeedback = (message, isError = false) => {
        feedback.textContent = message;
        feedback.classList.toggle('is-error', isError);
        feedback.classList.toggle('is-success', !isError);
        feedback.hidden = !message;
    };

    const formatPaymentCurrency = (value) => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value));

    const formatPaymentDate = (value, includeTime = false) => {
        if (!value) {
            return '—';
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return '—';
        }

        return date.toLocaleString('id-ID', includeTime
            ? { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }
            : { day: 'numeric', month: 'short', year: 'numeric' });
    };

    const renderPayments = (orders, summary, meta) => {
        paymentsPage.querySelector('[data-payments-unpaid-count]').textContent = String(summary.unpaid_count);
        paymentsPage.querySelector('[data-payments-unpaid-total]').textContent = formatPaymentCurrency(
            summary.unpaid_total,
        );
        paymentsPage.querySelector('[data-payments-paid-count]').textContent = String(summary.paid_count);
        paymentsPage.querySelector('[data-payments-paid-total]').textContent = formatPaymentCurrency(
            summary.paid_total,
        );
        paymentsPage.querySelector('[data-payments-order-count]').textContent = String(summary.total);
        paymentsCount.textContent = `${orders.length} ditampilkan dari ${meta.total} transaksi`;
        paymentsList.replaceChildren();

        if (orders.length === 0) {
            const row = cloneTemplate(paymentsPage, '[data-payment-empty-template]');
            row.querySelector('[data-empty-message]').textContent = meta.total === 0
                ? 'Belum ada pesanan untuk ditagihkan.'
                : 'Tidak ada pembayaran yang cocok dengan filter atau pencarian.';
            paymentsList.append(row);
            return;
        }

        orders.forEach((order) => {
            const row = cloneTemplate(paymentsPage, '[data-payment-row-template]');
            const isPaid = order.payment_status === 'lunas';
            row.querySelector('[data-payment-code]').textContent = order.order_code;
            row.querySelector('[data-payment-customer]').textContent = order.customer_name;
            row.querySelector('[data-payment-phone]').textContent = order.customer_phone ?? 'Nomor tidak tersedia';
            row.querySelector('[data-payment-created]').textContent = formatPaymentDate(order.created_at);
            row.querySelector('[data-payment-total]').textContent = formatPaymentCurrency(order.total);
            const status = row.querySelector('[data-payment-status]');
            status.classList.add(isPaid ? 'payment-status-paid' : 'payment-status-unpaid');
            status.textContent = isPaid ? 'Lunas' : 'Belum dibayar';
            row.querySelector('[data-payment-method]').textContent = methodLabels[order.payment_method] ?? '—';
            row.querySelector('[data-payment-amount]').textContent = formatPaymentCurrency(order.payment_amount ?? 0);
            row.querySelector('[data-payment-paid-at]').textContent = formatPaymentDate(order.paid_at, true);

            const form = row.querySelector('[data-payment-form]');
            const readOnly = row.querySelector('[data-payment-readonly]');
            const methodSelect = form.elements.method;
            methodSelect.hidden = isPaid;
            methodSelect.required = !isPaid;
            form.hidden = !canRecordPayments;
            readOnly.hidden = !form.hidden;
            readOnly.textContent = canRecordPayments ? '—' : 'Kasir';
            form.querySelector('button').textContent = isPaid ? 'Tandai belum dibayar' : 'Catat lunas';
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const button = form.querySelector('button');
                button.disabled = true;

                try {
                    const result = isPaid
                        ? await request(`/api/orders/${order.id}/payment`, 'PATCH', { status: 'belum_dibayar' })
                        : await request(`/api/orders/${order.id}/payment`, 'POST', {
                            method: methodSelect.value,
                        });
                    currentPaymentsPage = 1;
                    if (await loadPayments()) {
                        showPaymentsFeedback(result.message);
                    }
                } catch (error) {
                    showPaymentsFeedback(error instanceof Error ? error.message : 'Pembayaran gagal dicatat.', true);
                } finally {
                    button.disabled = false;
                }
            });
            paymentsList.append(row);
        });
    };

    const loadPayments = async () => {
        showPaymentsFeedback('');
        try {
            const params = new URLSearchParams({
                page: String(currentPaymentsPage),
                per_page: '25',
                filter: activePaymentFilter,
            });
            if (paymentsSearch.value.trim()) {
                params.set('search', paymentsSearch.value.trim());
            }
            const { data, meta } = await request(`/api/orders/payments?${params}`);
            if (meta.current_page > meta.last_page && meta.last_page > 0) {
                currentPaymentsPage = meta.last_page;
                await loadPayments();
                return true;
            }
            currentPaymentsPage = meta.current_page;
            lastPaymentsPage = meta.last_page;
            renderPayments(data, meta.summary, meta);
            paymentsPageLabel.textContent = `Halaman ${currentPaymentsPage} dari ${lastPaymentsPage}`;
            paymentsPagePrevious.disabled = currentPaymentsPage <= 1;
            paymentsPageNext.disabled = currentPaymentsPage >= lastPaymentsPage;
            return true;
        } catch (error) {
            showPaymentsFeedback(`Pembayaran gagal dimuat: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`, true);
            return false;
        }
    };

    paymentFilters.forEach((button) => {
        button.addEventListener('click', () => {
            activePaymentFilter = button.dataset.paymentFilter;
            currentPaymentsPage = 1;
            paymentFilters.forEach((filter) => {
                const isCurrent = filter === button;
                filter.classList.toggle('is-current', isCurrent);
                filter.setAttribute('aria-pressed', String(isCurrent));
            });
            loadPayments();
        });
    });
    paymentsSearch.addEventListener('input', () => {
        window.clearTimeout(paymentsSearchTimer);
        paymentsSearchTimer = window.setTimeout(() => {
            currentPaymentsPage = 1;
            loadPayments();
        }, 250);
    });
    paymentsPage.querySelector('[data-payments-refresh]').addEventListener('click', loadPayments);
    paymentsPagePrevious.addEventListener('click', () => {
        if (currentPaymentsPage > 1) {
            currentPaymentsPage--;
            loadPayments();
        }
    });
    paymentsPageNext.addEventListener('click', () => {
        if (currentPaymentsPage < lastPaymentsPage) {
            currentPaymentsPage++;
            loadPayments();
        }
    });

    if (!token) {
        window.location.assign('/login');
    } else {
        request('/api/auth/me')
            .then(({ user }) => {
                const roles = user.roles ?? [];
                const isOwner = roles.includes('PEMILIK');
                const isCashier = roles.includes('KASIR') && !isOwner;

                if (!isOwner && !isCashier) {
                    window.location.replace('/login');
                    return;
                }

                paymentsPage.querySelector('[data-payments-user-name]').textContent = user.name;
                paymentsPage.querySelector('[data-payments-user-role]').textContent = isOwner ? 'Pemilik' : 'Kasir';
                paymentsPage.querySelectorAll('[data-payments-dashboard-link]').forEach((link) => {
                    link.href = isOwner ? '/owner-dashboard' : '/dashboard';
                });
                cashierNav.hidden = isOwner;
                ownerNav.hidden = !isOwner;
                canRecordPayments = isCashier;
                loadPayments();
            })
            .catch((error) => {
                showPaymentsFeedback(`Sesi tidak dapat diperiksa: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`, true);
            });

        paymentsPage.querySelector('[data-payments-logout]').addEventListener('click', async (event) => {
            const button = event.currentTarget;
            button.disabled = true;

            try {
                await request('/api/auth/logout', 'POST');
                await logoutWebSession();
            } catch (error) {
                showPaymentsFeedback(error instanceof Error ? error.message : 'Logout gagal.', true);
                button.disabled = false;
                return;
            }

            sessionStorage.removeItem(tokenKey);
            window.location.assign('/login');
        });
    }
}
