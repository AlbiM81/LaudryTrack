import './bootstrap';

const tokenKey = 'laundrytrack.auth.token';

const publicTrackingForm = document.querySelector('[data-public-tracking-form]');

if (publicTrackingForm instanceof HTMLFormElement) {
    const trackingCode = publicTrackingForm.querySelector('#tracking-code');
    const submitButton = publicTrackingForm.querySelector('[data-tracking-submit]');
    const feedback = document.querySelector('[data-tracking-feedback]');
    const result = document.querySelector('[data-tracking-result]');
    const statusLabels = {
        menunggu: 'Menunggu',
        diproses: 'Diproses',
        selesai: 'Selesai',
        diambil: 'Diambil',
        dibatalkan: 'Dibatalkan',
    };
    const progressStatuses = ['menunggu', 'diproses', 'selesai', 'diambil'];

    publicTrackingForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        feedback.hidden = true;
        result.hidden = true;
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

            result.querySelector('[data-tracking-code]').textContent = order.order_code;
            result.querySelector('[data-tracking-status]').textContent = currentStatus;
            result.querySelector('[data-tracking-status]').dataset.status = order.status;
            result.querySelector('[data-tracking-service]').textContent = order.service_type;
            result.dataset.status = order.status;

            const progress = result.querySelector('[data-tracking-progress]');
            const cancelledNote = result.querySelector('[data-tracking-cancelled]');
            const currentIndex = progressStatuses.indexOf(order.status);
            progress.hidden = order.status === 'dibatalkan';
            cancelledNote.hidden = order.status !== 'dibatalkan';
            progress.querySelectorAll('[data-tracking-step]').forEach((step) => {
                const stepIndex = progressStatuses.indexOf(step.dataset.trackingStep);
                step.classList.toggle('is-done', currentIndex >= 0 && stepIndex < currentIndex);
                step.classList.toggle('is-current', stepIndex === currentIndex);
            });

            result.hidden = false;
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
            const response = await fetch('/api/auth/login', {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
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
    const serviceSelect = ordersApp.querySelector('[data-order-service]');
    const quantityInput = ordersApp.querySelector('#quantity');
    const serviceSummary = ordersApp.querySelector('[data-order-service-summary]');
    const ordersList = ordersApp.querySelector('[data-orders-list]');
    const ordersCount = ordersApp.querySelector('[data-orders-count]');
    const ordersSearch = ordersApp.querySelector('[data-orders-search]');
    const statusFilter = ordersApp.querySelector('[data-orders-status-filter]');
    const statusTabs = ordersApp.querySelectorAll('[data-orders-status-tab]');
    const detailPanel = ordersApp.querySelector('[data-order-detail-panel]');
    const detailContent = ordersApp.querySelector('[data-order-detail]');
    const ownerNote = ordersApp.querySelector('[data-owner-note]');
    const summaryTotal = ordersApp.querySelector('[data-summary-total]');
    const summaryActive = ordersApp.querySelector('[data-summary-active]');
    const summaryPending = ordersApp.querySelector('[data-summary-pending]');
    let canManageOrders = false;
    let editingOrderId = null;
    let allOrders = [];
    let availableServices = [];
    let serviceLoadPromise = null;
    let loadManagedServices = async () => {};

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

    const createActionButton = (label, className, action) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `button button-secondary ${className}`;
        button.textContent = label;
        button.addEventListener('click', action);
        return button;
    };

    const addCell = (row, value, label) => {
        const cell = document.createElement('td');
        cell.textContent = value;
        cell.dataset.label = label;
        row.append(cell);
        return cell;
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
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.className = 'owner-empty';
                cell.colSpan = 5;
                cell.textContent = 'Belum ada layanan. Tambahkan layanan pertama.';
                row.append(cell);
                servicesTable.append(row);
                return;
            }

            services.forEach((service) => {
                const row = document.createElement('tr');
                addCell(row, service.name, 'Nama layanan');
                addCell(row, formatCurrency(Number(service.price)), 'Harga');
                addCell(row, service.unit, 'Satuan');
                addCell(row, `${service.estimated_days} hari`, 'Estimasi');

                const actionsCell = addCell(row, '', 'Aksi');
                const actions = document.createElement('div');
                actions.className = 'service-actions';
                const editButton = document.createElement('button');
                editButton.className = 'owner-button';
                editButton.type = 'button';
                editButton.textContent = 'Ubah';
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

                const deleteButton = document.createElement('button');
                deleteButton.className = 'owner-button service-delete-button';
                deleteButton.type = 'button';
                deleteButton.textContent = 'Hapus';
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

                actions.append(editButton, deleteButton);
                actionsCell.append(actions);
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

    const resetOrderForm = () => {
        form.reset();
        editingOrderId = null;
        clearLegacyServiceOption();
        serviceSelect.value = '';
        submitButton.disabled = availableServices.length === 0;
        updateServiceSummary();
        submitButton.textContent = 'Simpan pesanan';
        cancelEditButton.hidden = true;
        ordersApp.querySelector('#order-form-title').textContent = 'Buat pesanan';
    };

    const updateServiceSummary = () => {
        const option = serviceSelect.selectedOptions[0];
        if (!option || !option.value) {
            serviceSummary.textContent = 'Pilih layanan untuk melihat harga dan estimasi.';
            return;
        }

        const unit = option.dataset.unit;
        const price = Number(option.dataset.price);
        const estimatedDays = Number(option.dataset.estimatedDays);
        const quantity = Number(quantityInput.value);
        const total = quantity > 0 ? ` · Total ${formatCurrency(quantity * price)}` : '';
        const estimate = estimatedDays > 0 ? `Estimasi ${estimatedDays} hari` : 'Estimasi belum tersedia';
        serviceSummary.textContent = `${formatCurrency(price)} / ${unit} · ${estimate}${total}`;
    };

    async function loadServices() {
        try {
            const { data: services } = await request('/api/services');
            availableServices = services;
            serviceSelect.replaceChildren();

            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = services.length > 0 ? 'Pilih layanan' : 'Belum ada layanan';
            serviceSelect.append(placeholder);

            services.forEach((service) => {
                const option = document.createElement('option');
                option.value = String(service.id);
                option.textContent = `${service.name} · ${formatCurrency(service.price)}/${service.unit}`;
                option.dataset.name = service.name;
                option.dataset.price = service.price;
                option.dataset.unit = service.unit;
                option.dataset.estimatedDays = String(service.estimated_days);
                serviceSelect.append(option);
            });

            serviceSelect.disabled = services.length === 0;
            submitButton.disabled = services.length === 0 && editingOrderId === null;
            if (services.length === 0) {
                showOrdersFeedback('Belum ada layanan. Minta pemilik menambahkan layanan terlebih dahulu.', true);
            }
            updateServiceSummary();
        } catch (error) {
            serviceSelect.disabled = true;
            submitButton.disabled = editingOrderId === null;
            showOrdersFeedback(error instanceof Error ? error.message : 'Daftar layanan gagal dimuat.', true);
        }
    }

    const clearLegacyServiceOption = () => {
        serviceSelect.querySelectorAll('option[value="legacy"]').forEach((option) => option.remove());
    };

    const addLegacyServiceOption = (order) => {
        clearLegacyServiceOption();
        const option = document.createElement('option');
        option.value = 'legacy';
        option.textContent = `Layanan tersimpan: ${order.service_type}`;
        option.dataset.name = order.service_type;
        option.dataset.price = String(order.unit_price ?? order.price_per_kg);
        option.dataset.unit = order.unit ?? 'kg';
        option.dataset.estimatedDays = String(order.estimated_days ?? 0);
        serviceSelect.append(option);
    };

    const showOrderDetail = async (id) => {
        try {
            const { data: order } = await request(`/api/orders/${id}`);
            const fields = [
                ['Kode order', order.order_code],
                ['Pelanggan', order.customer_name],
                ['Layanan', order.service_type],
                ['Jumlah', `${order.quantity ?? order.weight_kg} ${order.unit ?? 'kg'}`],
                ['Harga per satuan', formatCurrency(order.unit_price ?? order.price_per_kg)],
                ['Estimasi', order.estimated_days ? `${order.estimated_days} hari` : '—'],
                ['Total', formatCurrency(order.total)],
                ['Status', order.status],
                ['Dibuat', new Date(order.created_at).toLocaleString('id-ID')],
            ];
            detailContent.replaceChildren();

            fields.forEach(([label, value]) => {
                const item = document.createElement('div');
                const term = document.createElement('dt');
                const description = document.createElement('dd');
                item.className = 'order-detail-item';
                term.textContent = label;
                description.textContent = value;
                item.append(term, description);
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
            quantityInput.value = order.quantity ?? order.weight_kg;
            if (order.service_id && availableServices.some((service) => service.id === order.service_id)) {
                serviceSelect.value = String(order.service_id);
            } else {
                addLegacyServiceOption(order);
                serviceSelect.value = 'legacy';
            }
            updateServiceSummary();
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

    const renderOrders = (orders) => {
        ordersList.replaceChildren();
        ordersCount.textContent = `${orders.length} ditampilkan dari ${allOrders.length} pesanan`;

        if (orders.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.className = 'orders-empty';
            cell.colSpan = 7;
            cell.textContent = allOrders.length === 0
                ? 'Belum ada pesanan.'
                : 'Tidak ada pesanan yang cocok dengan pencarian.';
            row.append(cell);
            ordersList.append(row);
            return;
        }

        orders.forEach((order) => {
            const row = document.createElement('tr');
            addCell(row, order.order_code, 'Kode order');
            addCell(row, order.customer_name, 'Pelanggan');
            addCell(row, order.service_type, 'Layanan');
            addCell(row, `${order.quantity ?? order.weight_kg} ${order.unit ?? 'kg'}`, 'Jumlah');
            addCell(row, formatCurrency(order.total), 'Total');

            const statusCell = addCell(row, '', 'Status');
            const statusBadge = document.createElement('span');
            statusBadge.className = `order-status order-status-${order.status}`;
            statusBadge.textContent = order.status;
            statusCell.append(statusBadge);

            const actionsCell = document.createElement('td');
            actionsCell.dataset.label = 'Aksi';
            const actions = document.createElement('div');
            actions.className = 'orders-actions';
            actions.append(createActionButton('Detail', 'order-action-detail', () => showOrderDetail(order.id)));

            if (canManageOrders && order.status !== 'dibatalkan') {
                actions.append(createActionButton('Ubah', 'order-action-edit', () => editOrder(order.id)));
                actions.append(createActionButton('Batalkan', 'order-action-cancel', () => cancelOrder(order)));
            }

            actionsCell.append(actions);
            row.append(actionsCell);
            ordersList.append(row);
        });
    };

    const updateSummary = () => {
        if (!summaryTotal || !summaryActive || !summaryPending) {
            return;
        }
        summaryTotal.textContent = String(allOrders.length);
        summaryActive.textContent = String(allOrders.filter((order) => (
            order.status !== 'dibatalkan' && order.status !== 'diambil'
        )).length);
        summaryPending.textContent = String(allOrders.filter((order) => order.status === 'menunggu').length);
    };

    const applyOrderFilters = () => {
        const searchTerm = ordersSearch.value.trim().toLocaleLowerCase('id-ID');
        const selectedStatus = statusFilter.value;
        const filteredOrders = allOrders.filter((order) => {
            const matchesSearch = [
                order.order_code,
                order.customer_name,
                order.service_type,
            ].some((value) => value.toLocaleLowerCase('id-ID').includes(searchTerm));

            return matchesSearch && (!selectedStatus || order.status === selectedStatus);
        });

        renderOrders(filteredOrders);
    };

    async function loadOrders() {
        try {
            const { data: orders } = await request('/api/orders');
            allOrders = orders;
            updateSummary();
            applyOrderFilters();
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
            const selectedService = serviceSelect.selectedOptions[0];
            values.quantity = Number(values.quantity);

            if (serviceSelect.value === 'legacy') {
                delete values.service_id;
                delete values.quantity;
                values.service_type = selectedService.dataset.name;
                values.weight_kg = Number(quantityInput.value);
                values.price_per_kg = Number(selectedService.dataset.price);
            } else {
                values.service_id = Number(values.service_id);
            }

            try {
                const result = editingOrderId
                    ? await request(`/api/orders/${editingOrderId}`, 'PATCH', values)
                    : await request('/api/orders', 'POST', values);
                resetOrderForm();
                showOrdersFeedback(result.message);
                await loadOrders();
            } catch (error) {
                showOrdersFeedback(error instanceof Error ? error.message : 'Pesanan gagal disimpan.', true);
            } finally {
                submitButton.disabled = availableServices.length === 0 && editingOrderId === null;
            }
        });

        cancelEditButton.addEventListener('click', resetOrderForm);
        serviceSelect.addEventListener('change', updateServiceSummary);
        quantityInput.addEventListener('input', updateServiceSummary);
        ordersApp.querySelector('[data-orders-refresh]').addEventListener('click', loadOrders);
        ordersSearch.addEventListener('input', applyOrderFilters);
        statusFilter.addEventListener('change', () => {
            statusTabs.forEach((tab) => {
                const isCurrent = tab.dataset.ordersStatusTab === statusFilter.value;
                tab.classList.toggle('is-current', isCurrent);
                tab.setAttribute('aria-pressed', String(isCurrent));
            });
            applyOrderFilters();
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

    const addCell = (row, value, label) => {
        const cell = document.createElement('td');
        cell.textContent = value;
        cell.dataset.label = label;
        row.append(cell);
        return cell;
    };

    const updateStats = (orders) => {
        cashierDashboard.querySelector('[data-cashier-waiting]').textContent = String(
            orders.filter((order) => order.status === 'menunggu').length,
        );
        cashierDashboard.querySelector('[data-cashier-processing]').textContent = String(
            orders.filter((order) => order.status === 'diproses').length,
        );
        cashierDashboard.querySelector('[data-cashier-ready]').textContent = String(
            orders.filter((order) => order.status === 'selesai').length,
        );
        cashierDashboard.querySelector('[data-cashier-picked]').textContent = String(
            orders.filter((order) => order.status === 'diambil').length,
        );
    };

    const renderOrders = (orders) => {
        const activeOrders = orders.filter((order) => order.status !== 'dibatalkan' && order.status !== 'diambil');
        ordersList.replaceChildren();
        countLabel.textContent = `${activeOrders.length} pesanan aktif`;

        if (activeOrders.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.className = 'cashier-empty';
            cell.colSpan = 5;
            cell.textContent = orders.length === 0 ? 'Belum ada pesanan.' : 'Tidak ada pesanan yang perlu diproses.';
            row.append(cell);
            ordersList.append(row);
            return;
        }

        activeOrders.forEach((order) => {
            const row = document.createElement('tr');
            addCell(row, order.order_code, 'Kode');
            addCell(row, order.customer_name, 'Pelanggan');
            addCell(row, order.service_type, 'Layanan');

            const statusCell = addCell(row, '', 'Status');
            const statusBadge = document.createElement('span');
            statusBadge.className = `cashier-status cashier-status-${order.status}`;
            statusBadge.textContent = statusLabels[order.status] ?? order.status;
            statusCell.append(statusBadge);

            const actionsCell = document.createElement('td');
            actionsCell.dataset.label = 'Aksi';
            const nextStatus = nextStatuses[order.status];

            if (nextStatus && canManageOrders) {
                const button = document.createElement('button');
                button.className = 'cashier-action';
                button.type = 'button';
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
                actionsCell.append(button);
            }

            const ordersLink = document.createElement('a');
            ordersLink.className = 'cashier-action';
            ordersLink.href = '#orders';
            ordersLink.textContent = 'Detail';
            actionsCell.append(ordersLink);
            row.append(actionsCell);
            ordersList.append(row);
        });
    };

    async function loadOrders() {
        try {
            const { data: orders } = await request('/api/orders');
            updateStats(orders);
            renderOrders(orders);
            feedback.hidden = true;
        } catch (error) {
            showDashboardError(error instanceof Error ? error.message : 'Daftar pesanan gagal dimuat.');
        }
    }

    const ownerDashboard = document.querySelector('[data-owner-dashboard]');

    if (ownerDashboard instanceof HTMLElement) {
        const token = sessionStorage.getItem(tokenKey);
        const feedback = ownerDashboard.querySelector('[data-owner-feedback]');
        const ordersTable = ownerDashboard.querySelector('[data-owner-orders]');
        const usersTable = ownerDashboard.querySelector('[data-owner-users]');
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

        const addCell = (row, value, label) => {
            const cell = document.createElement('td');
            cell.textContent = value;
            cell.dataset.label = label;
            row.append(cell);
            return cell;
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

        const isActiveOrder = (order) => order.status !== 'diambil' && order.status !== 'dibatalkan';
        const isAttentionOrder = (order) => order.status === 'menunggu' || order.status === 'diproses';

        const renderChart = (orders) => {
            const today = new Date();
            const days = Array.from({ length: 7 }, (_, index) => {
                const date = new Date(today);
                date.setHours(0, 0, 0, 0);
                date.setDate(today.getDate() - (6 - index));
                const key = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
                const count = orders.filter((order) => {
                    const createdAt = new Date(order.created_at);

                    return !Number.isNaN(createdAt.getTime())
                        && createdAt.getFullYear() === date.getFullYear()
                        && createdAt.getMonth() === date.getMonth()
                        && createdAt.getDate() === date.getDate();
                }).length;

                return {
                    key,
                    label: new Intl.DateTimeFormat('id-ID', { weekday: 'short' }).format(date),
                    count,
                };
            });
            const maximum = Math.max(1, ...days.map((day) => day.count));
            chart.replaceChildren();

            days.forEach((day) => {
                const column = document.createElement('div');
                const bar = document.createElement('span');
                const label = document.createElement('span');
                column.className = 'owner-chart-day';
                column.setAttribute('aria-label', `${day.key}: ${day.count} pesanan`);
                bar.className = 'owner-chart-bar';
                bar.style.height = `${Math.max(6, (day.count / maximum) * 100)}%`;
                bar.title = `${day.count} pesanan`;
                label.className = 'owner-chart-label';
                label.textContent = day.label;
                column.append(bar, label);
                chart.append(column);
            });
        };

        const renderOrders = (orders) => {
            const activeOrders = orders.filter(isActiveOrder);
            const attentionOrders = activeOrders
                .filter(isAttentionOrder)
                .sort((left, right) => new Date(left.created_at) - new Date(right.created_at));
            const lastSevenDays = new Date();
            lastSevenDays.setHours(0, 0, 0, 0);
            lastSevenDays.setDate(lastSevenDays.getDate() - 6);
            const recentOrders = orders.filter((order) => {
                const createdAt = new Date(order.created_at);

                return !Number.isNaN(createdAt.getTime()) && createdAt >= lastSevenDays;
            });
            const activeValue = activeOrders.reduce((sum, order) => sum + Number(order.total), 0);

            ownerDashboard.querySelector('[data-owner-attention]').textContent = String(attentionOrders.length);
            ownerDashboard.querySelector('[data-owner-active]').textContent = String(activeOrders.length);
            ownerDashboard.querySelector('[data-owner-week]').textContent = String(recentOrders.length);
            ownerDashboard.querySelector('[data-owner-value]').textContent = formatCurrency(activeValue);

            const alert = ownerDashboard.querySelector('[data-owner-alert]');
            alert.hidden = attentionOrders.length === 0;
            ownerDashboard.querySelector('[data-owner-alert-text]').textContent = attentionOrders.length > 0
                ? `${attentionOrders.length} pesanan masih menunggu atau diproses. Prioritaskan pesanan yang masuk paling lama.`
                : '';

            ordersTable.replaceChildren();
            ownerDashboard.querySelector('[data-owner-orders-count]').textContent =
                `${attentionOrders.length} pesanan menunggu atau diproses`;

            if (attentionOrders.length === 0) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.className = 'owner-empty';
                cell.colSpan = 5;
                cell.textContent = 'Tidak ada pesanan yang perlu perhatian.';
                row.append(cell);
                ordersTable.append(row);
            } else {
                attentionOrders.slice(0, 8).forEach((order) => {
                    const row = document.createElement('tr');
                    addCell(row, order.order_code, 'Kode');
                    addCell(row, order.customer_name, 'Pelanggan');

                    const statusCell = addCell(row, '', 'Status');
                    const status = document.createElement('span');
                    status.className = `owner-order-status owner-order-status-${order.status}`;
                    status.textContent = order.status === 'menunggu' ? 'Menunggu' : 'Diproses';
                    statusCell.append(status);

                    addCell(row, order.service_type, 'Layanan');
                    addCell(row, formatDate(order.created_at), 'Waktu masuk');
                    ordersTable.append(row);
                });
            }

            renderChart(recentOrders);
        };

        const renderUsers = (users) => {
            const activeUsers = users.filter((user) => user.is_active).length;
            ownerDashboard.querySelector('[data-owner-users-count]').textContent =
                `${activeUsers} aktif dari ${users.length} akun kasir`;
            usersTable.replaceChildren();

            if (users.length === 0) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.className = 'owner-empty';
                cell.colSpan = 3;
                cell.textContent = 'Belum ada akun kasir.';
                row.append(cell);
                usersTable.append(row);
                return;
            }

            users.forEach((user) => {
                const row = document.createElement('tr');
                addCell(row, user.name, 'Nama');
                addCell(row, user.username, 'Username');
                const statusCell = addCell(row, '', 'Status akun');
                const status = document.createElement('span');
                status.className = `owner-user-status ${user.is_active ? 'owner-user-active' : 'owner-user-inactive'}`;
                status.textContent = user.is_active ? 'Aktif' : 'Nonaktif';
                statusCell.append(status);
                usersTable.append(row);
            });
        };

        const loadOwnerData = async () => {
            const results = await Promise.allSettled([
                request('/api/orders'),
                request('/api/owner/cashiers'),
            ]);
            const errors = [];

            if (results[0].status === 'fulfilled') {
                renderOrders(results[0].value.data);
            } else {
                errors.push(`Pesanan gagal dimuat: ${results[0].reason instanceof Error ? results[0].reason.message : 'Terjadi kesalahan.'}`);
            }

            if (results[1].status === 'fulfilled') {
                renderUsers(results[1].value.data);
            } else {
                errors.push(`Pengguna gagal dimuat: ${results[1].reason instanceof Error ? results[1].reason.message : 'Terjadi kesalahan.'}`);
            }

            showOwnerErrors(errors);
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
