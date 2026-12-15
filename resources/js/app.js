import * as bootstrap from 'bootstrap';

function initializeFlashAlerts() {
    document.querySelectorAll('[data-flash-alert]').forEach((element) => {
        const dismissAfter = Number(element.dataset.autoDismiss) || 4000;
        let timeoutId = window.setTimeout(() => {
            timeoutId = null;
            observer.disconnect();

            if (element.isConnected) {
                bootstrap.Alert.getOrCreateInstance(element).close();
            }
        }, dismissAfter);

        const clearTimer = () => {
            if (timeoutId !== null) {
                window.clearTimeout(timeoutId);
                timeoutId = null;
            }
        };

        const observer = new MutationObserver(() => {
            if (!element.isConnected) {
                clearTimer();
                observer.disconnect();
            }
        });

        observer.observe(document.body, { childList: true, subtree: true });
        element.addEventListener('closed.bs.alert', () => {
            clearTimer();
            observer.disconnect();
        }, { once: true });
        element.querySelector('[data-bs-dismiss="alert"]')?.addEventListener('click', clearTimer, { once: true });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeFlashAlerts, { once: true });
} else {
    initializeFlashAlerts();
}

function initializeNotificationMenu() {
    const menu = document.querySelector('[data-notification-menu]');
    if (!menu) return;

    const toggle = menu.querySelector('[data-notification-toggle]');
    const list = menu.querySelector('.notification-list');
    const feedback = menu.querySelector('[data-notification-feedback]');
    let pollingTimer = null;
    let inFlight = false;
    let disposed = false;
    let activeController = null;
    const removalObserver = new MutationObserver(() => {
        if (!menu.isConnected) cleanup();
    });
    removalObserver.observe(document.body, { childList: true, subtree: true });

    const showFeedback = (message) => {
        feedback.textContent = message;
        feedback.hidden = false;
    };

    const setUnreadCount = (count) => {
        const safeCount = Math.max(0, Number(count) || 0);
        toggle.setAttribute('aria-label', `Notifikasi, ${safeCount} belum dibaca`);
        let badge = menu.querySelector('[data-notification-badge]');

        if (safeCount === 0) {
            badge?.remove();
            return;
        }

        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'notification-count';
            badge.setAttribute('aria-hidden', 'true');
            badge.dataset.notificationBadge = '';
            toggle.append(badge);
        }

        badge.textContent = safeCount > 99 ? '99+' : String(safeCount);
    };

    const renderNotifications = (notifications) => {
        list.replaceChildren();

        if (!Array.isArray(notifications) || notifications.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'notification-empty';
            empty.dataset.notificationEmpty = '';
            empty.textContent = 'Belum ada notifikasi';
            list.append(empty);
            return;
        }

        notifications.forEach((notification) => {
            const item = document.createElement('div');
            item.className = `notification-item${notification.unread ? ' is-unread' : ''}`;
            item.dataset.notificationItem = '';
            item.dataset.unread = notification.unread ? 'true' : 'false';

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = menu.dataset.readUrlTemplate.replace('__notification__', encodeURIComponent(notification.id));
            form.dataset.notificationAction = 'read-one';
            form.dataset.notificationUrl = notification.url || '';

            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = token || '';
            form.append(csrf);

            const button = document.createElement('button');
            button.type = 'submit';
            button.className = 'notification-item-button';

            const title = document.createElement('span');
            title.className = 'notification-item-title';
            title.textContent = notification.title || 'Notifikasi';
            const message = document.createElement('span');
            message.className = 'notification-item-message';
            message.textContent = notification.message || '';
            button.append(title, message);
            form.append(button);
            item.append(form);

            const meta = document.createElement('div');
            meta.className = 'notification-item-meta';
            const time = document.createElement('time');
            time.dateTime = notification.created_at || '';
            time.textContent = notification.time_label || '';
            meta.append(time);
            if (notification.unread) {
                const dot = document.createElement('span');
                dot.className = 'notification-unread-dot';
                dot.setAttribute('aria-label', 'Belum dibaca');
                dot.title = 'Belum dibaca';
                meta.append(dot);
            }
            item.append(meta);
            list.append(item);
        });
    };

    const applySnapshot = (snapshot) => {
        setUnreadCount(snapshot.unread_count);
        renderNotifications(snapshot.notifications);
    };

    const poll = async () => {
        if (disposed || inFlight || document.visibilityState !== 'visible') return;
        inFlight = true;
        activeController = new AbortController();
        try {
            const response = await fetch(menu.dataset.pollUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: activeController.signal,
            });
            if (!response.ok) throw new Error('Polling failed');
            applySnapshot(await response.json());
        } catch (error) {
            if (error.name !== 'AbortError') console.warn('RELOO notification polling failed.', error);
        } finally {
            inFlight = false;
            activeController = null;
        }
    };

    const stopPolling = () => {
        if (pollingTimer !== null) {
            window.clearInterval(pollingTimer);
            pollingTimer = null;
        }
        activeController?.abort();
    };

    const startPolling = () => {
        if (disposed || document.visibilityState !== 'visible' || pollingTimer !== null) return;
        poll();
        pollingTimer = window.setInterval(poll, 5000);
    };

    const onVisibilityChange = () => {
        if (document.visibilityState === 'visible') startPolling();
        else stopPolling();
    };

    const onSubmit = async (event) => {
        const form = event.target.closest('form[data-notification-action]');
        if (!form || !menu.contains(form)) return;

        event.preventDefault();
        if (form.dataset.pending === 'true') return;
        activeController?.abort();
        form.dataset.pending = 'true';
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) submitButton.disabled = true;
        feedback.hidden = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error('Notification action failed');
            const result = await response.json();
            applySnapshot(result);
            if (form.dataset.notificationAction === 'read-one' && result.navigate_to) {
                window.location.assign(result.navigate_to);
                return;
            }
            if (form.dataset.notificationAction === 'read-one') showFeedback('Notifikasi ditandai dibaca.');
        } catch {
            showFeedback('Notifikasi gagal diperbarui. Coba lagi.');
        } finally {
            form.dataset.pending = 'false';
            if (submitButton?.isConnected) submitButton.disabled = false;
        }
    };

    menu.addEventListener('submit', onSubmit);
    document.addEventListener('visibilitychange', onVisibilityChange);
    const cleanup = () => {
        disposed = true;
        stopPolling();
        menu.removeEventListener('submit', onSubmit);
        document.removeEventListener('visibilitychange', onVisibilityChange);
        window.removeEventListener('pagehide', cleanup);
        removalObserver.disconnect();
    };
    window.addEventListener('pagehide', cleanup, { once: true });
    startPolling();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeNotificationMenu, { once: true });
} else {
    initializeNotificationMenu();
}

/**
 * Upgrade forms marked with data-confirm="..." to the shared RELOO confirmation
 * modal. The original form, method, action and CSRF token are submitted unchanged.
 */
function initializeConfirmModal() {
    const modalElement = document.querySelector('[data-reloo-confirm-modal]');
    if (!modalElement) return;

    const titleElement = modalElement.querySelector('[data-reloo-confirm-title]');
    const messageElement = modalElement.querySelector('[data-reloo-confirm-message]');
    const badgeElement = modalElement.querySelector('[data-reloo-confirm-badge]');
    const acceptButton = modalElement.querySelector('[data-reloo-confirm-accept]');
    const cancelButton = modalElement.querySelector('[data-reloo-confirm-cancel]');
    const reasonContainer = modalElement.querySelector('.reloo-confirm-reason');
    const reasonInput = modalElement.querySelector('#relooConfirmModalReason');
    const reasonFeedback = reasonContainer?.querySelector('.invalid-feedback');
    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
    let pendingForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('form[data-confirm]')) return;

        event.preventDefault();
        pendingForm = form;
        titleElement.textContent = form.dataset.confirmTitle || 'Konfirmasi';
        messageElement.textContent = form.dataset.confirm || 'Lanjutkan tindakan ini?';
        const variant = form.dataset.confirmVariant || 'danger';
        acceptButton.textContent = form.dataset.confirmLabel || 'Ya, Lanjutkan';
        acceptButton.className = `btn btn-${variant}`;
        if (badgeElement) {
            badgeElement.classList.remove('reloo-confirm-badge--danger', 'reloo-confirm-badge--warning');
            badgeElement.classList.add(variant === 'warning' ? 'reloo-confirm-badge--warning' : 'reloo-confirm-badge--danger');
        }

        const requiresReason = form.dataset.confirmReason === 'true';
        if (requiresReason && reasonContainer && reasonInput) {
            reasonContainer.style.display = '';
            reasonInput.value = '';
            reasonInput.classList.remove('is-invalid', 'is-valid');
            reasonFeedback?.classList.remove('d-block');
            reasonFeedback?.classList.add('d-none');
        } else if (reasonContainer) {
            reasonContainer.style.display = 'none';
        }

        modal.show();
    });

    acceptButton.addEventListener('click', () => {
        if (!pendingForm) return;

        const requiresReason = pendingForm.dataset.confirmReason === 'true';
        if (requiresReason && reasonInput) {
            const reason = reasonInput.value.trim();
            if (!reason) {
                reasonInput.classList.add('is-invalid');
                reasonFeedback?.classList.remove('d-none');
                reasonFeedback?.classList.add('d-block');
                return;
            }
            reasonInput.classList.remove('is-invalid');
            reasonFeedback?.classList.remove('d-block');

            // Append reason as hidden input before submitting.
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'reason';
            hidden.value = reason;
            pendingForm.append(hidden);
            pendingForm.dataset.reasonAppended = 'true';
        }

        const form = pendingForm;
        pendingForm = null;
        modal.hide();

        HTMLFormElement.prototype.submit.call(form);
    });

    modalElement.addEventListener('shown.bs.modal', () => {
        cancelButton?.focus();
        if (reasonInput && reasonContainer.style.display !== 'none') {
            setTimeout(() => reasonInput.focus(), 100);
        }
    });

    modalElement.addEventListener('hidden.bs.modal', () => {
        pendingForm = null;
        if (reasonContainer) reasonContainer.style.display = 'none';
        if (reasonInput) {
            reasonInput.value = '';
            reasonInput.classList.remove('is-invalid', 'is-valid');
            reasonFeedback?.classList.remove('d-block');
            reasonFeedback?.classList.add('d-none');
        }
        // Clean up any appended hidden input so re-submission is safe.
        if (pendingForm && pendingForm.dataset.reasonAppended === 'true') {
            const hidden = pendingForm.querySelector('input[name="reason"]');
            if (hidden) hidden.remove();
            delete pendingForm.dataset.reasonAppended;
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeConfirmModal, { once: true });
} else {
    initializeConfirmModal();
}

/** Stage 4: upload previews with removable and reorderable selected files. */
function initializeProductPhotoUpload() {
    const input = document.querySelector('input[name="images[]"]');
    const preview = document.querySelector('[data-upload-previews]');
    const zone = document.querySelector('.reloo-upload-zone');
    if (!input || !preview || !zone) return;

    let files = [];
    let draggedIndex = null;
    const syncInput = () => {
        const transfer = new DataTransfer();
        files.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
        render();
    };
    const render = () => {
        preview.replaceChildren();
        files.forEach((file, index) => {
            const tile = document.createElement('article');
            tile.className = 'reloo-photo-tile reloo-photo-preview';
            tile.draggable = true;
            tile.dataset.index = String(index);
            const image = document.createElement('img');
            image.alt = `Pratinjau foto ${index + 1}`;
            const reader = new FileReader();
            reader.onload = () => { image.src = String(reader.result); };
            reader.readAsDataURL(file);
            tile.append(image);
            if (index === 0) {
                const badge = document.createElement('span');
                badge.className = 'reloo-primary-photo-badge';
                badge.textContent = 'Foto utama';
                tile.append(badge);
            }
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'reloo-preview-remove';
            remove.setAttribute('aria-label', `Hapus foto ${index + 1}`);
            remove.textContent = '×';
            remove.addEventListener('click', () => {
                files.splice(index, 1);
                syncInput();
            });
            tile.append(remove);
            tile.addEventListener('dragstart', (event) => {
                draggedIndex = index;
                tile.classList.add('is-dragging');
                event.dataTransfer.effectAllowed = 'move';
            });
            tile.addEventListener('dragend', () => tile.classList.remove('is-dragging'));
            tile.addEventListener('dragover', (event) => event.preventDefault());
            tile.addEventListener('drop', (event) => {
                event.preventDefault();
                const target = Number(tile.dataset.index);
                if (draggedIndex === null || draggedIndex === target) return;
                const [moved] = files.splice(draggedIndex, 1);
                files.splice(target, 0, moved);
                draggedIndex = null;
                syncInput();
            });
            preview.append(tile);
        });
    };

    input.addEventListener('change', () => {
        files = Array.from(input.files || []).slice(0, 8);
        syncInput();
    });
    ['dragenter', 'dragover'].forEach((name) => zone.addEventListener(name, (event) => {
        event.preventDefault();
        zone.classList.add('is-dragover');
    }));
    ['dragleave', 'drop'].forEach((name) => zone.addEventListener(name, (event) => {
        event.preventDefault();
        zone.classList.remove('is-dragover');
    }));
    zone.addEventListener('drop', (event) => {
        const dropped = Array.from(event.dataTransfer?.files || []).filter((file) => /image\/(jpeg|png|webp)/.test(file.type));
        files = [...files, ...dropped].slice(0, 8);
        syncInput();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeProductPhotoUpload, { once: true });
} else {
    initializeProductPhotoUpload();
}

/**
 * Sticky navbar scroll state and dynamic sliding active indicator.
 */
function initializeNavbarEffects() {
    const navbar = document.querySelector('.navbar-reloo');
    if (navbar) {
        const syncScroll = () => {
            navbar.classList.toggle('is-scrolled', window.scrollY > 12);
        };
        syncScroll();
        window.addEventListener('scroll', syncScroll, { passive: true });
    }

    const track = document.querySelector('[data-reloo-nav-track]');
    const indicator = track?.querySelector('[data-reloo-nav-indicator]');
    if (!track || !indicator) return;

    const links = Array.from(track.querySelectorAll('.nav-link'));
    const activeLink = links.find((link) => link.classList.contains('active'));

    const moveIndicator = (target) => {
        if (!target || window.innerWidth < 992) {
            indicator.classList.remove('is-ready');
            return;
        }
        const trackRect = track.getBoundingClientRect();
        const targetRect = target.getBoundingClientRect();
        const left = targetRect.left - trackRect.left;
        indicator.style.width = `${targetRect.width}px`;
        indicator.style.transform = `translateX(${left}px)`;
        indicator.classList.add('is-ready');
    };

    if (activeLink) {
        requestAnimationFrame(() => moveIndicator(activeLink));
    }

    links.forEach((link) => {
        link.addEventListener('mouseenter', () => moveIndicator(link));
        link.addEventListener('focus', () => moveIndicator(link));
    });

    track.addEventListener('mouseleave', () => {
        if (activeLink) moveIndicator(activeLink);
        else indicator.classList.remove('is-ready');
    });

    window.addEventListener('resize', () => {
        if (activeLink) moveIndicator(activeLink);
    }, { passive: true });
}

/**
 * Subtle 3D cursor tilt for contextual showcase cards and empty states.
 */
function initializeInteractiveTilt() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (window.matchMedia('(hover: none)').matches) return;

    document.querySelectorAll('[data-reloo-tilt]').forEach((element) => {
        element.addEventListener('mousemove', (event) => {
            const rect = element.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;
            const rotateX = (-y * 5).toFixed(2);
            const rotateY = (x * 5).toFixed(2);
            element.style.transform = `rotateX(${rotateX}deg) rotateY(${rotateY}deg)`;
        });

        element.addEventListener('mouseleave', () => {
            element.style.transform = '';
        });
    });
}

/**
 * Show skeleton cards smoothly when navigating via catalog filter chips or sort forms.
 */
function initializeFilterSkeleton() {
    const grid = document.querySelector('[data-reloo-product-grid]');
    if (!grid) return;

    const showSkeletons = () => {
        const count = Math.min(8, Math.max(4, grid.children.length || 4));
        const fragments = document.createDocumentFragment();
        for (let i = 0; i < count; i++) {
            const card = document.createElement('div');
            card.className = 'reloo-skeleton-card';
            card.setAttribute('aria-hidden', 'true');
            card.innerHTML = `
                <div class="reloo-skeleton reloo-skeleton-thumb"></div>
                <div class="reloo-skeleton reloo-skeleton-line reloo-skeleton-line--short"></div>
                <div class="reloo-skeleton reloo-skeleton-line reloo-skeleton-line--medium"></div>
                <div class="reloo-skeleton reloo-skeleton-line reloo-skeleton-line--short mb-0"></div>
            `;
            fragments.appendChild(card);
        }
        grid.replaceChildren(fragments);
    };

    document.querySelectorAll('.reloo-filter-chip, .reloo-pagination a').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey) return;
            showSkeletons();
        });
    });

    document.querySelectorAll('.reloo-sort-form select, .reloo-catalog-search, .reloo-advanced-filter-form').forEach((el) => {
        el.addEventListener('submit', showSkeletons);
        if (el.tagName === 'SELECT') {
            el.addEventListener('change', showSkeletons);
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initializeNavbarEffects();
        initializeInteractiveTilt();
        initializeFilterSkeleton();
    }, { once: true });
} else {
    initializeNavbarEffects();
    initializeInteractiveTilt();
    initializeFilterSkeleton();
}
