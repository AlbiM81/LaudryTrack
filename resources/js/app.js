import './bootstrap';

const tokenKey = 'laundrytrack.auth.token';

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
    const customerSelect = ordersApp.querySelector('[data-order-customer-select]');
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
    const summaryLate = ordersApp.querySelector('[data-summary-late]');
    let canManageOrders = false;
    let editingOrderId = null;
    let allOrders = [];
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

    const resetOrderForm = () => {
        form.reset();
        editingOrderId = null;
        form.elements.customer_phone.required = true;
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

            const placeholder = cloneTemplate(ordersApp, '[data-order-service-option-template]');
            placeholder.value = '';
            placeholder.textContent = services.length > 0 ? 'Pilih layanan' : 'Belum ada layanan';
            serviceSelect.append(placeholder);

            services.forEach((service) => {
                const option = cloneTemplate(ordersApp, '[data-order-service-option-template]');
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
        const option = cloneTemplate(ordersApp, '[data-order-legacy-service-option-template]');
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
            cancelButton.hidden = !canManageOrders || order.status === 'dibatalkan';
            editButton.addEventListener('click', () => editOrder(order.id));
            cancelButton.addEventListener('click', () => cancelOrder(order));
            ordersList.append(row);
        });
    };

    const updateSummary = () => {
        if (!summaryTotal || !summaryActive || !summaryPending || !summaryLate) {
            return;
        }
        summaryTotal.textContent = String(allOrders.length);
        summaryActive.textContent = String(allOrders.filter((order) => (
            order.status !== 'dibatalkan' && order.status !== 'diambil'
        )).length);
        summaryPending.textContent = String(allOrders.filter((order) => order.status === 'menunggu').length);
        summaryLate.textContent = String(allOrders.filter((order) => order.is_late).length);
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

            const matchesStatus = !selectedStatus
                || (selectedStatus === 'terlambat' ? order.is_late : order.status === selectedStatus);
            return matchesSearch && matchesStatus;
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
            const selectedService = serviceSelect.selectedOptions[0];
            values.quantity = Number(values.quantity);
            values.customer_whatsapp_opt_in = form.elements.customer_whatsapp_opt_in.checked;
            if (!values.customer_phone) {
                delete values.customer_phone;
            }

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
        cashierDashboard.querySelector('[data-cashier-late]').textContent = String(
            orders.filter((order) => order.is_late && ['menunggu', 'diproses'].includes(order.status)).length,
        );
    };

    const renderOrders = (orders) => {
        const activeOrders = orders.filter((order) => order.status !== 'dibatalkan' && order.status !== 'diambil');
        ordersList.replaceChildren();
        countLabel.textContent = `${activeOrders.length} pesanan aktif`;

        if (activeOrders.length === 0) {
            const row = cloneTemplate(cashierDashboard, '[data-cashier-order-empty-template]');
            row.querySelector('[data-empty-message]').textContent = orders.length === 0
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
            const { data: orders } = await request('/api/orders');
            updateStats(orders);
            renderOrders(orders);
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

        const renderOrders = (orders) => {
            const activeOrders = orders.filter(isActiveOrder);
            const lateOrders = activeOrders.filter((order) => order.is_late);
            const attentionOrders = activeOrders
                .filter(isAttentionOrder)
                .sort((left, right) => Number(right.is_late) - Number(left.is_late)
                    || new Date(left.created_at) - new Date(right.created_at));
            const lastSevenDays = new Date();
            lastSevenDays.setHours(0, 0, 0, 0);
            lastSevenDays.setDate(lastSevenDays.getDate() - 6);
            const recentOrders = orders.filter((order) => {
                const createdAt = new Date(order.created_at);

                return !Number.isNaN(createdAt.getTime()) && createdAt >= lastSevenDays;
            });
            const activeValue = activeOrders.reduce((sum, order) => sum + Number(order.total), 0);

            ownerDashboard.querySelector('[data-owner-attention]').textContent = String(attentionOrders.length);
            ownerDashboard.querySelector('[data-owner-late]').textContent = String(lateOrders.length);
            ownerDashboard.querySelector('[data-owner-active]').textContent = String(activeOrders.length);
            ownerDashboard.querySelector('[data-owner-week]').textContent = String(recentOrders.length);
            ownerDashboard.querySelector('[data-owner-value]').textContent = formatCurrency(activeValue);

            const alert = ownerDashboard.querySelector('[data-owner-alert]');
            alert.hidden = attentionOrders.length === 0 && lateOrders.length === 0;
            ownerDashboard.querySelector('[data-owner-alert-text]').textContent = attentionOrders.length > 0
                ? `${lateOrders.length > 0 ? `${lateOrders.length} pesanan terlambat. ` : ''}${attentionOrders.length} pesanan masih menunggu atau diproses.`
                : '';

            ordersTable.replaceChildren();
            ownerDashboard.querySelector('[data-owner-orders-count]').textContent =
                `${attentionOrders.length} pesanan menunggu atau diproses · ${lateOrders.length} terlambat`;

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

            renderChart(recentOrders);
        };

        const loadOwnerData = async () => {
            try {
                const { data: orders } = await request('/api/orders');
                renderOrders(orders);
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

        const renderReport = (orders) => {
            const startDate = reportStart.value;
            const endDate = reportEnd.value;
            if (!startDate || !endDate || startDate > endDate) {
                showReportFeedback('Rentang tanggal tidak valid. Pastikan tanggal awal tidak melewati tanggal akhir.', true);
                return;
            }

            const filteredOrders = orders.filter((order) => {
                const createdAt = new Date(order.created_at);

                return !Number.isNaN(createdAt.getTime())
                    && reportDateKey(createdAt) >= startDate
                    && reportDateKey(createdAt) <= endDate;
            });
            const billableOrders = filteredOrders.filter((order) => order.status !== 'dibatalkan');
            const paidTotal = billableOrders
                .filter((order) => order.payment_status === 'lunas')
                .reduce((total, order) => total + Number(order.total), 0);
            const orderTotal = billableOrders.reduce((total, order) => total + Number(order.total), 0);
            const unpaidTotal = billableOrders
                .filter((order) => order.payment_status !== 'lunas')
                .reduce((total, order) => total + Number(order.total), 0);

            ownerReportsPage.querySelector('[data-report-order-count]').textContent = String(filteredOrders.length);
            ownerReportsPage.querySelector('[data-report-order-total]').textContent = currency.format(orderTotal);
            ownerReportsPage.querySelector('[data-report-paid-total]').textContent = currency.format(paidTotal);
            ownerReportsPage.querySelector('[data-report-unpaid-total]').textContent = currency.format(unpaidTotal);
            ownerReportsPage.querySelector('[data-report-orders-count]').textContent =
                `${filteredOrders.length} pesanan · ${reportDateLabel(`${startDate}T00:00:00+07:00`)} – ${reportDateLabel(`${endDate}T00:00:00+07:00`)}`;
            reportTable.replaceChildren();

            if (filteredOrders.length === 0) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.className = 'owner-empty';
                cell.colSpan = 7;
                cell.textContent = 'Tidak ada pesanan pada periode ini.';
                row.append(cell);
                reportTable.append(row);
                return;
            }

            filteredOrders.forEach((order) => {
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

        let reportOrders = [];
        const loadReport = async () => {
            showReportFeedback('');
            try {
                const { data: orders } = await request('/api/orders');
                reportOrders = orders;
                renderReport(reportOrders);
            } catch (error) {
                showReportFeedback(`Laporan gagal dimuat: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`, true);
            }
        };

        const today = reportDateKey(new Date());
        reportStart.value = `${today.slice(0, 7)}-01`;
        reportEnd.value = today;
        reportForm.addEventListener('submit', (event) => {
            event.preventDefault();
            renderReport(reportOrders);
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
    const cashierNav = paymentsPage.querySelector('[data-payments-cashier-nav]');
    const ownerNav = paymentsPage.querySelector('[data-payments-owner-nav]');
    const methodLabels = { tunai: 'Tunai', transfer: 'Transfer', qris: 'QRIS' };
    let allOrders = [];
    let canRecordPayments = false;
    let activePaymentFilter = 'all';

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

    const relevantOrders = () => allOrders.filter((order) => (
        order.status !== 'dibatalkan' || order.payment_status === 'lunas'
    ));

    const renderPayments = () => {
        const orders = relevantOrders();
        const paidOrders = orders.filter((order) => order.payment_status === 'lunas');
        const unpaidOrders = orders.filter((order) => order.payment_status !== 'lunas');
        const filteredOrders = orders.filter((order) => {
            const matchesFilter = activePaymentFilter === 'all'
                || (activePaymentFilter === 'paid' && order.payment_status === 'lunas')
                || (activePaymentFilter === 'unpaid' && order.payment_status !== 'lunas');
            const query = paymentsSearch.value.trim().toLocaleLowerCase('id-ID');
            const matchesSearch = `${order.order_code} ${order.customer_name} ${order.customer_phone ?? ''}`
                .toLocaleLowerCase('id-ID')
                .includes(query);

            return matchesFilter && matchesSearch;
        });

        paymentsPage.querySelector('[data-payments-unpaid-count]').textContent = String(unpaidOrders.length);
        paymentsPage.querySelector('[data-payments-unpaid-total]').textContent = formatPaymentCurrency(
            unpaidOrders.reduce((sum, order) => sum + Number(order.total), 0),
        );
        paymentsPage.querySelector('[data-payments-paid-count]').textContent = String(paidOrders.length);
        paymentsPage.querySelector('[data-payments-paid-total]').textContent = formatPaymentCurrency(
            paidOrders.reduce((sum, order) => sum + Number(order.total), 0),
        );
        paymentsPage.querySelector('[data-payments-order-count]').textContent = String(orders.length);
        paymentsCount.textContent = `${filteredOrders.length} dari ${orders.length} transaksi`;
        paymentsList.replaceChildren();

        if (filteredOrders.length === 0) {
            const row = cloneTemplate(paymentsPage, '[data-payment-empty-template]');
            row.querySelector('[data-empty-message]').textContent = orders.length === 0
                ? 'Belum ada pesanan untuk ditagihkan.'
                : 'Tidak ada pembayaran yang cocok dengan filter atau pencarian.';
            paymentsList.append(row);
            return;
        }

        filteredOrders.forEach((order) => {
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
            row.querySelector('[data-payment-paid-at]').textContent = formatPaymentDate(order.paid_at, true);

            const form = row.querySelector('[data-payment-form]');
            const readOnly = row.querySelector('[data-payment-readonly]');
            form.hidden = isPaid || !canRecordPayments;
            readOnly.hidden = !form.hidden;
            readOnly.textContent = canRecordPayments ? '—' : 'Kasir';
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const button = form.querySelector('button');
                button.disabled = true;

                try {
                    const result = await request(`/api/orders/${order.id}/payment`, 'POST', {
                        method: form.elements.method.value,
                    });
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
            const { data } = await request('/api/orders');
            allOrders = data;
            renderPayments();
            return true;
        } catch (error) {
            showPaymentsFeedback(`Pembayaran gagal dimuat: ${error instanceof Error ? error.message : 'Terjadi kesalahan.'}`, true);
            return false;
        }
    };

    paymentFilters.forEach((button) => {
        button.addEventListener('click', () => {
            activePaymentFilter = button.dataset.paymentFilter;
            paymentFilters.forEach((filter) => {
                const isCurrent = filter === button;
                filter.classList.toggle('is-current', isCurrent);
                filter.setAttribute('aria-pressed', String(isCurrent));
            });
            renderPayments();
        });
    });
    paymentsSearch.addEventListener('input', renderPayments);
    paymentsPage.querySelector('[data-payments-refresh]').addEventListener('click', loadPayments);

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
