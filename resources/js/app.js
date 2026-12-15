import * as bootstrap from 'bootstrap';

const syncThemeToggle = (toggle) => {
    const isDark = document.documentElement.dataset.theme === 'dark';
    toggle.setAttribute('aria-pressed', String(isDark));
    toggle.setAttribute('aria-label', `Aktifkan tema ${isDark ? 'terang' : 'gelap'}`);
};

document.querySelectorAll('[data-reloo-theme-toggle]').forEach(syncThemeToggle);

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-reloo-theme-toggle]');
    if (!toggle) return;

    const theme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = theme;
    syncThemeToggle(toggle);

    try {
        window.localStorage.setItem('reloo_t', theme);
    } catch {}
});

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-reference-filter-toggle]');
    if (!toggle) return;

    const sidebar = document.getElementById('kside');
    if (!sidebar) return;
    const isOpen = sidebar.classList.toggle('open');
    toggle.setAttribute('aria-expanded', String(isOpen));
});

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
        if (form.dataset.confirmed === 'true') return;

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
        form.dataset.confirmed = 'true';
        form.requestSubmit();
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
            const moveControls = document.createElement('div');
            moveControls.className = 'd-flex gap-1 mt-2';
            [['up', 'Naikkan', index > 0], ['down', 'Turunkan', index < files.length - 1]].forEach(([direction, label, enabled]) => {
                const move = document.createElement('button');
                move.type = 'button';
                move.className = 'btn btn-sm btn-outline-secondary';
                move.textContent = label;
                move.disabled = !enabled;
                move.setAttribute('aria-label', `${label} foto ${index + 1}`);
                move.addEventListener('click', () => {
                    const target = direction === 'up' ? index - 1 : index + 1;
                    [files[index], files[target]] = [files[target], files[index]];
                    syncInput();
                });
                moveControls.append(move);
            });
            tile.append(moveControls);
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

    document.querySelectorAll('a.reloo-filter-chip, .reloo-pagination a').forEach((link) => {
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

/**
 * Minimalist Toast Notification Helper (#198754 / #2D6A4F).
 */
function showRelooToast(message) {
    const stack = document.querySelector('[data-reloo-toast-stack]');
    if (!stack || !message) return;

    const toast = document.createElement('div');
    toast.className = 'reloo-toast';
    toast.setAttribute('role', 'status');
    toast.innerHTML = `
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#198754" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m5 12 4 4L19 6"/>
        </svg>
        <span></span>
    `;
    toast.querySelector('span').textContent = message;
    stack.append(toast);

    window.setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(6px)';
        toast.style.transition = 'opacity 180ms ease, transform 180ms ease';
        window.setTimeout(() => toast.remove(), 200);
    }, 2800);
}

/**
 * Hero Banner Carousel (5s auto-progress bar + pause on hover).
 */
function initializeHeroCarousel() {
    const carousel = document.querySelector('[data-reloo-hero-carousel]');
    if (!carousel) return;

    const track = carousel.querySelector('[data-reloo-hero-track]');
    const dots = Array.from(carousel.querySelectorAll('[data-hero-dot]'));
    const prev = carousel.querySelector('[data-hero-prev]');
    const next = carousel.querySelector('[data-hero-next]');
    const progressBar = carousel.querySelector('[data-hero-progress]');
    if (!track || dots.length === 0) return;

    const DURATION = 5000;
    let current = 0;
    const total = dots.length;
    let rafId = null;
    let startTime = performance.now();
    let elapsedBeforePause = 0;
    let paused = false;

    const goTo = (index) => {
        current = (index + total) % total;
        track.style.transform = `translateX(-${current * 100}%)`;
        dots.forEach((dot, idx) => dot.classList.toggle('is-active', idx === current));
        elapsedBeforePause = 0;
        startTime = performance.now();
        if (progressBar) progressBar.style.width = '0%';
    };

    const tick = (now) => {
        if (!paused) {
            const elapsed = elapsedBeforePause + (now - startTime);
            const pct = Math.min(100, (elapsed / DURATION) * 100);
            if (progressBar) progressBar.style.width = `${pct}%`;
            if (elapsed >= DURATION) {
                goTo(current + 1);
            }
        }
        rafId = window.requestAnimationFrame(tick);
    };

    const handleControlClick = (event) => {
        const prevBtn = event.target.closest('[data-hero-prev]');
        if (prevBtn && carousel.contains(prevBtn)) {
            event.preventDefault();
            goTo(current - 1);
            return;
        }
        const nextBtn = event.target.closest('[data-hero-next]');
        if (nextBtn && carousel.contains(nextBtn)) {
            event.preventDefault();
            goTo(current + 1);
            return;
        }
        const dotBtn = event.target.closest('[data-hero-dot]');
        if (dotBtn && carousel.contains(dotBtn)) {
            event.preventDefault();
            goTo(Number(dotBtn.dataset.heroDot) || 0);
        }
    };

    document.addEventListener('click', handleControlClick);

    const pause = () => {
        if (paused) return;
        paused = true;
        elapsedBeforePause += performance.now() - startTime;
    };
    const resume = () => {
        if (!paused) return;
        paused = false;
        startTime = performance.now();
    };

    carousel.addEventListener('mouseenter', pause);
    carousel.addEventListener('mouseleave', resume);
    carousel.addEventListener('focusin', pause);
    carousel.addEventListener('focusout', resume);

    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        rafId = window.requestAnimationFrame(tick);
    }
    window.addEventListener('pagehide', () => {
        if (rafId !== null) window.cancelAnimationFrame(rafId);
    }, { once: true });
}

/**
 * Horizontal "Jelajahi RELOO" Category Carousel (drag-to-scroll + edge fades + arrows).
 */
function initializeCategoryCarousel() {
    const wrap = document.querySelector('[data-reloo-cat-carousel]');
    if (!wrap) return;

    const track = wrap.querySelector('[data-cat-track]');
    const prev = wrap.querySelector('[data-cat-prev]');
    const next = wrap.querySelector('[data-cat-next]');
    if (!track) return;

    const syncFades = () => {
        const maxScroll = track.scrollWidth - track.clientWidth;
        wrap.classList.toggle('is-can-scroll-left', track.scrollLeft > 8);
        wrap.classList.toggle('is-can-scroll-right', maxScroll > 8 && track.scrollLeft < maxScroll - 8);
    };

    const scrollStep = () => Math.max(240, track.clientWidth * 0.72);
    document.addEventListener('click', (event) => {
        const prevBtn = event.target.closest('[data-cat-prev]');
        if (prevBtn && wrap.contains(prevBtn)) {
            event.preventDefault();
            track.scrollBy({ left: -scrollStep(), behavior: 'smooth' });
            return;
        }
        const nextBtn = event.target.closest('[data-cat-next]');
        if (nextBtn && wrap.contains(nextBtn)) {
            event.preventDefault();
            track.scrollBy({ left: scrollStep(), behavior: 'smooth' });
        }
    });
    track.addEventListener('scroll', syncFades, { passive: true });
    window.addEventListener('resize', syncFades, { passive: true });
    syncFades();

    // Drag-to-scroll with mouse
    let isDown = false;
    let startX = 0;
    let scrollLeft = 0;
    let dragged = false;

    track.addEventListener('mousedown', (e) => {
        isDown = true;
        dragged = false;
        startX = e.pageX - track.offsetLeft;
        scrollLeft = track.scrollLeft;
        track.classList.add('is-dragging');
    });

    window.addEventListener('mouseup', () => {
        if (!isDown) return;
        isDown = false;
        track.classList.remove('is-dragging');
    });

    track.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        const x = e.pageX - track.offsetLeft;
        const walk = x - startX;
        if (Math.abs(walk) > 4) dragged = true;
        track.scrollLeft = scrollLeft - walk;
    });

    track.addEventListener('click', (e) => {
        if (dragged) {
            e.preventDefault();
            e.stopPropagation();
            dragged = false;
        }
    }, true);
}

/**
 * Live Search Autocomplete & 5-item localStorage Search History.
 */
function initializeLiveSearch() {
    const wrap = document.querySelector('[data-reloo-search-wrap]');
    if (!wrap) return;

    const form = wrap.querySelector('[data-reloo-search-form]');
    const input = wrap.querySelector('[data-reloo-search-input]');
    const dropdown = wrap.querySelector('[data-reloo-search-dropdown]');
    if (!form || !input || !dropdown) return;

    const HISTORY_KEY = 'reloo_search_history';
    const POPULAR_CATS = ['Jaket Vintage', 'Sneakers', 'Outerwear', 'Tas Kuliah', 'Kemeja Flanel'];

    const readHistory = () => {
        try {
            const parsed = JSON.parse(window.localStorage.getItem(HISTORY_KEY) || '[]');
            return Array.isArray(parsed) ? parsed.slice(0, 5) : [];
        } catch {
            return [];
        }
    };

    const saveHistory = (term) => {
        const clean = term.trim();
        if (!clean) return;
        const next = [clean, ...readHistory().filter((item) => item.toLowerCase() !== clean.toLowerCase())].slice(0, 5);
        try {
            window.localStorage.setItem(HISTORY_KEY, JSON.stringify(next));
        } catch {
            // ignore
        }
    };

    const getCardsData = () => {
        return Array.from(document.querySelectorAll('[data-product-card]')).map((el) => {
            try {
                return JSON.parse(el.dataset.productJson || '{}');
            } catch {
                return null;
            }
        }).filter(Boolean);
    };

    const escapeHtml = (str) => str.replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

    const highlightMatch = (text, query) => {
        const safeText = escapeHtml(text);
        if (!query) return safeText;
        const escapedQ = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        return safeText.replace(new RegExp(`(${escapedQ})`, 'gi'), '<mark>$1</mark>');
    };

    const renderDropdown = () => {
        const query = input.value.trim();
        dropdown.replaceChildren();

        if (!query) {
            const history = readHistory();
            if (history.length > 0) {
                const header = document.createElement('div');
                header.className = 'reloo-search-sec-label';
                header.innerHTML = '<span>Pencarian Terakhir</span><button type="button" class="btn btn-link btn-sm p-0 text-secondary text-decoration-none" style="font-size:.68rem;" data-clear-history>Hapus</button>';
                dropdown.append(header);

                const chips = document.createElement('div');
                chips.className = 'reloo-search-history-chips mb-2';
                history.forEach((term) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'reloo-history-chip';
                    btn.textContent = term;
                    btn.addEventListener('click', () => {
                        input.value = term;
                        form.submit();
                    });
                    chips.append(btn);
                });
                dropdown.append(chips);
            }

            const popHeader = document.createElement('div');
            popHeader.className = 'reloo-search-sec-label';
            popHeader.innerHTML = '<span>Populer di Kampus</span>';
            dropdown.append(popHeader);

            const popChips = document.createElement('div');
            popChips.className = 'reloo-search-history-chips';
            POPULAR_CATS.forEach((term) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'reloo-history-chip';
                btn.textContent = term;
                btn.addEventListener('click', () => {
                    input.value = term;
                    saveHistory(term);
                    form.submit();
                });
                popChips.append(btn);
            });
            dropdown.append(popChips);
            dropdown.hidden = false;
            return;
        }

        const qLower = query.toLowerCase();
        const products = getCardsData().filter((p) => (p.title || '').toLowerCase().includes(qLower) || (p.category || '').toLowerCase().includes(qLower)).slice(0, 5);
        const cats = POPULAR_CATS.filter((c) => c.toLowerCase().includes(qLower));

        if (cats.length > 0) {
            const cLabel = document.createElement('div');
            cLabel.className = 'reloo-search-sec-label';
            cLabel.innerHTML = '<span>Saran Kategori</span>';
            dropdown.append(cLabel);
            cats.forEach((cat) => {
                const a = document.createElement('a');
                a.className = 'reloo-search-suggest-item';
                a.href = `${form.action}?q=${encodeURIComponent(cat)}`;
                a.innerHTML = `<span>${highlightMatch(cat, query)}</span><span class="small text-secondary">Kategori</span>`;
                dropdown.append(a);
            });
        }

        const pLabel = document.createElement('div');
        pLabel.className = 'reloo-search-sec-label mt-1';
        pLabel.innerHTML = '<span>Produk Cocok</span>';
        dropdown.append(pLabel);

        if (products.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'small text-secondary py-2 px-1';
            empty.textContent = `Tekan Enter untuk mencari "${query}" di seluruh katalog.`;
            dropdown.append(empty);
        } else {
            products.forEach((p) => {
                const a = document.createElement('a');
                a.className = 'reloo-search-suggest-item';
                a.href = p.url;
                a.innerHTML = `<span class="text-truncate">${highlightMatch(p.title, query)}</span><span class="fw-bold reloo-tabular" style="color:var(--reloo-green); white-space:nowrap;">${escapeHtml(p.priceFormatted)}</span>`;
                dropdown.append(a);
            });
        }

        dropdown.hidden = false;
    };

    input.addEventListener('focus', renderDropdown);
    input.addEventListener('input', renderDropdown);
    form.addEventListener('submit', () => saveHistory(input.value));

    dropdown.addEventListener('click', (e) => {
        if (e.target.closest('[data-clear-history]')) {
            window.localStorage.removeItem(HISTORY_KEY);
            renderDropdown();
        }
    });

    document.addEventListener('click', (e) => {
        if (!wrap.contains(e.target)) dropdown.hidden = true;
    });
}

/**
 * Real-Time Multi-Filter & Auto-Sorting on Landing Page.
 */
function initializeLiveProductFilter() {
    const grid = document.querySelector('[data-reloo-live-grid]');
    if (!grid) return;

    const getCards = () => Array.from(grid.querySelectorAll('[data-product-card]'));
    const countEl = document.querySelector('[data-reloo-result-count]');
    const emptyEl = document.querySelector('[data-reloo-filter-empty]');
    const sortSelect = document.querySelector('[data-reloo-live-sort]');

    let activeCat = 'all';
    let activePill = 'all';

    const syncCount = (count) => {
        if (countEl) countEl.textContent = `${count} barang ditampilkan`;
    };

    const applyFilterAndSort = (animate = true) => {
        const cards = getCards();
        const catButtons = Array.from(document.querySelectorAll('[data-cat-filter]'));
        const pillButtons = Array.from(document.querySelectorAll('[data-pill-filter]'));
        const sortBy = sortSelect?.value || 'latest';

        catButtons.forEach((b) => {
            const active = (b.dataset.catFilter || 'all') === activeCat;
            b.classList.toggle('is-active', active);
            b.classList.toggle('on', active);
            b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        pillButtons.forEach((b) => {
            const active = (b.dataset.pillFilter || 'all') === activePill;
            b.classList.toggle('is-active', active);
            b.classList.toggle('on', active);
            b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        const visibleCards = cards.filter((card) => {
            const title = card.dataset.title || '';
            const category = card.dataset.category || '';
            const condition = card.dataset.condition || '';
            const price = Number(card.dataset.price || 0);

            if (activeCat !== 'all') {
                const matchCat = category.includes(activeCat) || title.includes(activeCat);
                if (!matchCat) return false;
            }

            if (activePill === 'like_new' && condition !== 'like_new') return false;
            if (activePill === 'vintage' && condition !== 'vintage') return false;
            if (activePill === 'under_150k' && price > 150000) return false;

            return true;
        });

        visibleCards.sort((a, b) => {
            const priceA = Number(a.dataset.price || 0);
            const priceB = Number(b.dataset.price || 0);
            const timeA = Number(a.dataset.created || 0);
            const timeB = Number(b.dataset.created || 0);
            if (sortBy === 'cheapest') return priceA - priceB;
            if (sortBy === 'expensive') return priceB - priceA;
            return timeB - timeA;
        });

        cards.forEach((card) => {
            card.hidden = true;
            card.classList.remove('reloo-animate-in');
            card.style.animationDelay = '';
        });

        visibleCards.forEach((card, index) => {
            card.hidden = false;
            if (animate) {
                card.style.animationDelay = `${Math.min(index, 12) * 35}ms`;
                void card.offsetWidth;
                card.classList.add('reloo-animate-in');
            }
            grid.append(card);
        });

        syncCount(visibleCards.length);
        if (emptyEl) emptyEl.hidden = visibleCards.length > 0;
        grid.hidden = visibleCards.length === 0;
    };

    syncCount(getCards().length);

    document.addEventListener('click', (event) => {
        const catBtn = event.target.closest('[data-cat-filter]');
        if (catBtn) {
            event.preventDefault();
            activeCat = catBtn.dataset.catFilter || 'all';
            applyFilterAndSort(true);
            return;
        }

        const pillBtn = event.target.closest('[data-pill-filter]');
        if (pillBtn) {
            event.preventDefault();
            activePill = pillBtn.dataset.pillFilter || 'all';
            applyFilterAndSort(true);
            return;
        }

        const resetBtn = event.target.closest('[data-reloo-filter-reset]');
        if (resetBtn) {
            event.preventDefault();
            activeCat = 'all';
            activePill = 'all';
            if (sortSelect) sortSelect.value = 'latest';
            applyFilterAndSort(true);
            return;
        }

        const bentoBtn = event.target.closest('[data-bento-filter]');
        if (bentoBtn) {
            event.preventDefault();
            const mode = bentoBtn.dataset.bentoFilter || 'latest';
            activeCat = 'all';
            if (mode === 'latest') {
                activePill = 'all';
                if (sortSelect) sortSelect.value = 'latest';
            } else {
                activePill = mode;
            }
            applyFilterAndSort(true);
            document.getElementById('rekomendasi-produk')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    document.addEventListener('change', (event) => {
        if (event.target.matches('[data-reloo-live-sort]')) {
            applyFilterAndSort(true);
        }
    });
}

function initializeReferenceDeck() {
    const deck = document.querySelector('#deck');
    if (!deck) return;

    deck.addEventListener('click', (event) => {
        const card = event.target.closest('.dc');
        if (!card || !deck.contains(card)) return;

        const cards = Array.from(deck.querySelectorAll('.dc'));
        if (cards[0] === card) {
            const quickView = document.querySelector(
                `[data-reloo-live-grid] [data-product-id="${card.dataset.productId}"] [data-quickview-trigger]`,
            );
            if (!quickView) return;
            event.preventDefault();
            quickView.click();
            return;
        }

        event.preventDefault();
        deck.prepend(card);
        [card, ...cards.filter((item) => item !== card)].forEach((item, index) => {
            item.dataset.referenceDeckCard = String(index);
            item.classList.toggle('f', index === 0);
        });
    });
}

/**
 * Interactive Kampus PCR COD Location Selector in Navbar.
 */
function initializeLocationSelector() {
    document.addEventListener('click', (event) => {
        const option = event.target.closest('[data-reloo-location-option]');
        if (!option) return;
        event.preventDefault();
        const label = option.dataset.relooLocationOption || 'Kampus PCR';
        const labelEl = document.querySelector('[data-reloo-location-label]');
        if (labelEl) labelEl.textContent = label;
        document.querySelectorAll('[data-reloo-location-option]').forEach((el) => {
            el.classList.toggle('is-selected', el === option);
        });
        showRelooToast(`Area COD dipilih: ${label}`);
    });
}

/**
 * Interactive Wishlist Heart buttons with localStorage persistence & Toast.
 */
function initializeWishlistToggle() {
    const STORAGE_KEY = 'reloo_wishlist_ids';
    const readIds = () => {
        try {
            const parsed = JSON.parse(window.localStorage.getItem(STORAGE_KEY) || '[]');
            return Array.isArray(parsed) ? parsed.map(String) : [];
        } catch {
            return [];
        }
    };
    const writeIds = (ids) => {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(ids));
        } catch {
            // ignore
        }
    };

    const syncUI = (ids) => {
        const badge = document.querySelector('[data-reloo-wishlist-count]');
        if (badge) {
            badge.textContent = ids.length > 99 ? '99+' : String(ids.length);
            badge.hidden = ids.length === 0;
        }

        document.querySelectorAll('[data-wishlist-toggle]').forEach((btn) => {
            const id = String(btn.dataset.productId || '');
            const liked = ids.includes(id);
            btn.classList.toggle('is-liked', liked);
            btn.setAttribute('aria-pressed', liked ? 'true' : 'false');
        });
    };

    let currentIds = readIds();
    syncUI(currentIds);

    document.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-wishlist-toggle]');
        if (!btn) return;
        event.preventDefault();
        const id = String(btn.dataset.productId || '');
        if (!id) return;

        if (currentIds.includes(id)) {
            currentIds = currentIds.filter((item) => item !== id);
            showRelooToast('Dihapus dari wishlist');
        } else {
            currentIds = [...currentIds, id];
            showRelooToast('Tersimpan ke wishlist');
        }
        writeIds(currentIds);
        syncUI(currentIds);
    });
}

/**
 * Quick-View Slide-Over Drawer (Intip Cepat) + Auto-Persisted "Terakhir Dilihat".
 */
function initializeQuickViewAndRecent() {
    const RECENT_KEY = 'reloo_recently_viewed';
    const drawer = document.querySelector('[data-reloo-drawer]');
    const backdrop = document.querySelector('[data-reloo-drawer-backdrop]');
    const recentStrip = document.querySelector('[data-reloo-recent-strip]');
    const recentTrack = document.querySelector('[data-reloo-recent-track]');
    const recentClear = document.querySelector('[data-reloo-recent-clear]');

    const readRecent = () => {
        try {
            const parsed = JSON.parse(window.localStorage.getItem(RECENT_KEY) || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    };

    const renderRecent = () => {
        if (!recentStrip || !recentTrack) return;
        const items = readRecent();
        if (items.length === 0) {
            recentStrip.hidden = true;
            return;
        }
        recentTrack.replaceChildren();
        items.forEach((item) => {
            const a = document.createElement('a');
            a.className = 'reloo-recent-item';
            a.href = item.url;
            const img = document.createElement('img');
            img.src = item.thumb || '';
            img.alt = item.title || '';
            img.loading = 'lazy';
            const copy = document.createElement('div');
            copy.className = 'reloo-recent-copy';
            const strong = document.createElement('strong');
            strong.textContent = item.title;
            const span = document.createElement('span');
            span.className = 'reloo-tabular';
            span.textContent = item.priceFormatted;
            copy.append(strong, span);
            a.append(img, copy);
            recentTrack.append(a);
        });
        recentStrip.hidden = false;
    };

    const saveRecent = (product) => {
        const entry = {
            id: product.id,
            title: product.title,
            priceFormatted: product.priceFormatted,
            url: product.url,
            thumb: (product.images && product.images[0]) || '',
        };
        const next = [entry, ...readRecent().filter((i) => String(i.id) !== String(entry.id))].slice(0, 8);
        try {
            window.localStorage.setItem(RECENT_KEY, JSON.stringify(next));
        } catch {
            // ignore
        }
        renderRecent();
    };

    recentClear?.addEventListener('click', () => {
        window.localStorage.removeItem(RECENT_KEY);
        renderRecent();
        showRelooToast('Riwayat terakhir dilihat dihapus');
    });

    renderRecent();

    if (!drawer || !backdrop) return;

    const titleEl = drawer.querySelector('[data-drawer-title]');
    const mainImg = drawer.querySelector('[data-drawer-main-img]');
    const thumbsEl = drawer.querySelector('[data-drawer-thumbs]');
    const conditionEl = drawer.querySelector('[data-drawer-condition]');
    const timeEl = drawer.querySelector('[data-drawer-time]');
    const priceEl = drawer.querySelector('[data-drawer-price]');
    const sellerEl = drawer.querySelector('[data-drawer-seller]');
    const descEl = drawer.querySelector('[data-drawer-desc]');
    const fullLink = drawer.querySelector('[data-drawer-full-link]');
    const copyBtn = drawer.querySelector('[data-drawer-copy-link]');
    const offerForm = drawer.querySelector('[data-drawer-offer-form]');
    const offerInput = drawer.querySelector('#relooDrawerOfferInput');
    const offerChips = drawer.querySelector('[data-drawer-offer-chips]');

    let activeProduct = null;

    const closeDrawer = () => {
        drawer.classList.remove('is-open');
        backdrop.classList.remove('is-open');
    };

    const openDrawer = (product) => {
        activeProduct = product;
        saveRecent(product);

        titleEl.textContent = product.title;
        conditionEl.textContent = product.condition;
        timeEl.textContent = product.postedAgo;
        priceEl.textContent = product.priceFormatted;
        sellerEl.textContent = `@${product.seller}`;
        sellerEl.href = product.sellerUrl || product.url;
        descEl.textContent = product.description;
        fullLink.href = product.url;
        fullLink.textContent = product.isOwner ? 'Lihat Produk Anda' : 'Lihat Detail & Chat Penjual';
        offerForm.hidden = Boolean(product.isOwner);

        const imgs = Array.isArray(product.images) && product.images.length > 0 ? product.images : [''];
        mainImg.src = imgs[0];
        mainImg.alt = product.title;

        thumbsEl.replaceChildren();
        if (imgs.length > 1) {
            imgs.forEach((src, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `reloo-drawer-thumb${idx === 0 ? ' is-active' : ''}`;
                btn.innerHTML = `<img src="${src}" alt="">`;
                btn.addEventListener('click', () => {
                    mainImg.src = src;
                    thumbsEl.querySelectorAll('.reloo-drawer-thumb').forEach((t) => t.classList.remove('is-active'));
                    btn.classList.add('is-active');
                });
                thumbsEl.append(btn);
            });
        }

        // Quick offer chips (-10%, -15%)
        offerChips.replaceChildren();
        const basePrice = Number(product.price || 0);
        if (basePrice > 20000) {
            [0.9, 0.85].forEach((ratio) => {
                const val = Math.round((basePrice * ratio) / 1000) * 1000;
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'reloo-history-chip reloo-tabular';
                chip.textContent = `Rp ${val.toLocaleString('id-ID')}`;
                chip.addEventListener('click', () => {
                    if (offerInput) offerInput.value = String(val);
                });
                offerChips.append(chip);
            });
        }
        if (offerInput) offerInput.value = '';

        backdrop.classList.add('is-open');
        drawer.classList.add('is-open');
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-quickview-trigger]');
        if (!trigger) return;
        const card = trigger.closest('[data-product-card]');
        if (!card) return;
        try {
            const payload = JSON.parse(card.dataset.productJson || '{}');
            if (payload.id) openDrawer(payload);
        } catch {
            // ignore
        }
    });

    backdrop.addEventListener('click', closeDrawer);
    drawer.querySelector('[data-drawer-close]')?.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && drawer.classList.contains('is-open')) closeDrawer();
    });

    copyBtn?.addEventListener('click', async () => {
        if (!activeProduct?.url) return;
        try {
            await navigator.clipboard.writeText(activeProduct.url);
            showRelooToast('Tautan produk disalin');
        } catch {
            showRelooToast('Tautan siap dibagikan');
        }
    });

    offerForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const val = Number(offerInput?.value || 0);
        if (!val || val < 1000) return;
        showRelooToast(`Tawaran Rp ${val.toLocaleString('id-ID')} dicatat — lanjutkan di Chat`);
        closeDrawer();
    });
}

/**
 * Mobile Expandable Search Bar Toggle (< 992px).
 */
function initializeMobileSearch() {
    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-reloo-mobile-search-toggle]');
        if (!toggle) return;
        const panel = document.querySelector('[data-reloo-mobile-search-panel]');
        if (!panel) return;

        const isOpen = !panel.hidden;
        panel.hidden = isOpen;
        toggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        if (!isOpen) {
            panel.querySelector('[data-reloo-mobile-search-input]')?.focus();
        }
    });
}

/**
 * Subtle Cursor Parallax for Hero Layered Showcase Cards.
 */
function initializeHeroParallax() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (window.matchMedia('(hover: none)').matches) return;

    const carousel = document.querySelector('[data-reloo-hero-carousel]');
    if (!carousel) return;

    const layers = Array.from(carousel.querySelectorAll('[data-hero-depth]'));
    if (layers.length === 0) return;

    carousel.addEventListener('mousemove', (event) => {
        const rect = carousel.getBoundingClientRect();
        const nx = (event.clientX - rect.left) / rect.width - 0.5;
        const ny = (event.clientY - rect.top) / rect.height - 0.5;
        layers.forEach((el) => {
            const depth = Number(el.dataset.heroDepth || 1);
            const tx = (nx * 14 * depth).toFixed(1);
            const ty = (ny * 10 * depth).toFixed(1);
            el.style.setProperty('--hero-px', `${tx}px`);
            el.style.setProperty('--hero-py', `${ty}px`);
        });
    });

    carousel.addEventListener('mouseleave', () => {
        layers.forEach((el) => {
            el.style.setProperty('--hero-px', '0px');
            el.style.setProperty('--hero-py', '0px');
        });
    });
}

/**
 * Lightweight Staggered Scroll Reveal via IntersectionObserver.
 */
function initializeScrollReveal() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (!('IntersectionObserver' in window)) return;

    const targets = Array.from(document.querySelectorAll('[data-reloo-reveal], [data-reloo-live-grid] [data-product-card]'));
    if (targets.length === 0) return;

    targets.forEach((el, idx) => {
        if (el.hasAttribute('data-product-card')) {
            el.style.setProperty('--reveal-delay', `${Math.min(idx % 8, 7) * 40}ms`);
        }
        el.classList.add('reloo-reveal-pending');
    });

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-revealed');
            entry.target.classList.remove('reloo-reveal-pending');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

    targets.forEach((el) => observer.observe(el));
}

/**
 * Back-to-top smooth scroll, Password toggle, Catalog Sheet/Density, and Live Form Preview.
 */
function initializeGlobalPolishControls() {
    // 1. Back to Top
    document.addEventListener('click', (event) => {
        const backBtn = event.target.closest('[data-reloo-back-to-top]');
        if (!backBtn) return;
        event.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // 2. Password Show / Hide Toggle
    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-reloo-password-toggle]');
        if (!toggle) return;
        const wrap = toggle.closest('.reloo-password-wrap');
        const input = wrap?.querySelector('input');
        if (!input) return;
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        toggle.textContent = showing ? 'Lihat' : 'Tutup';
        toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
    });

    // 3. Catalog Mobile Filter Bottom Sheet
    const sheet = document.querySelector('[data-reloo-filter-sheet]');
    const sheetBackdrop = document.querySelector('[data-reloo-filter-backdrop]');
    const closeSheet = () => {
        sheet?.classList.remove('is-open');
        sheetBackdrop?.classList.remove('is-open');
    };

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-reloo-open-filter-sheet]')) {
            event.preventDefault();
            sheetBackdrop?.classList.add('is-open');
            sheet?.classList.add('is-open');
            return;
        }
        if (event.target.closest('[data-reloo-close-filter-sheet]') || event.target === sheetBackdrop) {
            closeSheet();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sheet?.classList.contains('is-open')) closeSheet();
    });

    // 4. Catalog Price Presets
    document.addEventListener('click', (event) => {
        const preset = event.target.closest('[data-price-preset]');
        if (!preset) return;
        const form = preset.closest('form');
        if (!form) return;
        const [minVal, maxVal] = (preset.dataset.pricePreset || '').split('-');
        const minInput = form.querySelector('input[name="min_price"]');
        const maxInput = form.querySelector('input[name="max_price"]');
        if (minInput) minInput.value = minVal || '';
        if (maxInput) maxInput.value = maxVal || '';
        form.submit();
    });

    // 5. Catalog Grid Density Switcher (4 cols vs 3 cols)
    const catalogGrid = document.querySelector('[data-reloo-catalog-grid]');
    if (catalogGrid) {
        try {
            const savedDensity = window.localStorage.getItem('reloo_catalog_density');
            if (savedDensity === '3') {
                catalogGrid.classList.add('is-dense-3');
                document.querySelectorAll('[data-density-btn]').forEach((b) => {
                    const active = b.dataset.densityBtn === '3';
                    b.classList.toggle('is-active', active);
                    b.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            }
        } catch {
            // ignore
        }

        document.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-density-btn]');
            if (!btn) return;
            const mode = btn.dataset.densityBtn || '4';
            catalogGrid.classList.toggle('is-dense-3', mode === '3');
            document.querySelectorAll('[data-density-btn]').forEach((b) => {
                const active = b === btn;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            try {
                window.localStorage.setItem('reloo_catalog_density', mode);
            } catch {
                // ignore
            }
        });
    }

    // 6. Product Create/Edit Live Card Preview + Quick Size Pills
    const productForm = document.querySelector('[data-reloo-product-form]');
    const previewCard = document.querySelector('[data-live-preview-card]');
    if (productForm && previewCard) {
        const titleInput = productForm.querySelector('#title');
        const priceInput = productForm.querySelector('#price');
        const catSelect = productForm.querySelector('#category_id');
        const descInput = productForm.querySelector('#description');
        const imgInput = productForm.querySelector('input[name="images[]"]');

        const pTitle = previewCard.querySelector('[data-preview-title]');
        const pPrice = previewCard.querySelector('[data-preview-price]');
        const pCat = previewCard.querySelector('[data-preview-category]');
        const pCond = previewCard.querySelector('[data-preview-condition]');
        const pImg = previewCard.querySelector('[data-preview-img]');
        const pPlaceholder = previewCard.querySelector('[data-preview-placeholder]');

        const syncPreview = () => {
            if (pTitle && titleInput) {
                pTitle.textContent = titleInput.value.trim() || 'Nama barang preloved akan tampil di sini';
            }
            if (pPrice && priceInput) {
                const num = Math.max(0, Number(priceInput.value || 0));
                pPrice.textContent = `Rp ${num.toLocaleString('id-ID')}`;
            }
            if (pCat && catSelect) {
                const opt = catSelect.options[catSelect.selectedIndex];
                pCat.textContent = opt && opt.value ? opt.textContent : 'Kategori';
            }
            const checkedCond = productForm.querySelector('input[name="condition"]:checked');
            if (pCond && checkedCond) {
                const label = checkedCond.closest('label')?.querySelector('span')?.textContent;
                if (label) pCond.textContent = label;
            }
        };

        productForm.addEventListener('input', syncPreview);
        productForm.addEventListener('change', syncPreview);
        syncPreview();

        imgInput?.addEventListener('change', () => {
            const file = imgInput.files?.[0];
            if (!file || !pImg) return;
            const reader = new FileReader();
            reader.onload = () => {
                pImg.src = String(reader.result);
                pImg.classList.remove('d-none');
                pPlaceholder?.classList.add('d-none');
            };
            reader.readAsDataURL(file);
        });

        document.addEventListener('click', (event) => {
            const sizeBtn = event.target.closest('[data-form-size-pill]');
            if (!sizeBtn || !descInput) return;
            const size = sizeBtn.dataset.formSizePill;
            document.querySelectorAll('[data-form-size-pill]').forEach((b) => b.classList.toggle('is-active', b === sizeBtn));
            const cleaned = descInput.value.replace(/\n?Ukuran:\s*[^\n]+/i, '').trim();
            descInput.value = cleaned ? `${cleaned}\nUkuran: ${size}` : `Ukuran: ${size}`;
        });
    }
}

function initializeAjaxCatalog() {
    const results = document.querySelector('#catalog-results');
    if (!results) return;

    const load = async (url, updateHistory = true) => {
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error('Katalog gagal dimuat.');
            const data = await response.json();
            results.innerHTML = data.html;
            const urlObject = new URL(url, location.href);
            document.querySelectorAll('#kside [name]').forEach((input) => {
                if (input.type === 'checkbox') input.checked = urlObject.searchParams.has(input.name);
                else input.value = urlObject.searchParams.get(input.name) || '';
            });
            document.querySelector('#kcnt')?.replaceChildren(String(data.total));
            if (updateHistory) history.pushState({}, '', url);
        } catch (error) {
            showRelooToast(error.message || 'Katalog gagal dimuat.');
        } finally {
            results.removeAttribute('aria-busy');
        }
    };

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-catalog-ajax]');
        if (!form) return;
        event.preventDefault();
        const url = new URL(form.action, location.href);
        new FormData(form).forEach((value, key) => {
            if (value !== '') url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        });
        url.searchParams.delete('page');
        load(url);
    });

    document.addEventListener('change', (event) => {
        const form = event.target.closest('form[data-catalog-ajax]');
        if (form) form.requestSubmit();
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('#catalog-results .pagination a');
        if (!link) return;
        event.preventDefault();
        load(link.href);
    });

    window.addEventListener('popstate', () => load(location.href, false));
}

function initializeCartPage() {
    const page = document.querySelector('[data-reloo-cart-page]');
    if (!page?.querySelector('#select-all-items')) return;

    const formatPrice = (value) => `Rp${new Intl.NumberFormat('id-ID').format(value)}`;
    const updateSummary = () => {
        const items = [...page.querySelectorAll('.cart-item-checkbox:not(:disabled)')];
        const selected = items.filter((item) => item.checked);
        const total = selected.reduce((sum, item) => sum + Number(item.dataset.price) * Number(item.dataset.quantity), 0);
        const sellers = new Set(selected.map((item) => item.dataset.sellerId));
        const mixedSellers = sellers.size > 1;
        const selectAll = page.querySelector('#select-all-items');
        const submit = page.querySelector('#checkout-submit');
        const sellerError = page.querySelector('#seller-selection-error');

        page.querySelector('#selected-count').textContent = `${selected.length} produk dipilih`;
        page.querySelector('#selected-total').textContent = formatPrice(total);
        selectAll.checked = items.length > 0 && selected.length === items.length;
        selectAll.indeterminate = selected.length > 0 && selected.length < items.length;
        sellerError.hidden = !mixedSellers;
        submit.disabled = mixedSellers || submit.dataset.meetingPointAvailable !== '1';
    };

    const updateBadge = (count) => {
        const link = document.querySelector('[data-reloo-cart-link]');
        if (!link) return;
        link.setAttribute('aria-label', `Keranjang, ${count} barang`);
        let badge = link.querySelector('[data-reloo-cart-count]');
        if (count < 1) {
            badge?.remove();
            return;
        }
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'reloo-v2-badge';
            badge.dataset.relooCartCount = '';
            link.append(badge);
        }
        badge.textContent = String(count);
    };

    page.addEventListener('change', (event) => {
        if (event.target.matches('.cart-item-checkbox')) updateSummary();
        if (event.target.matches('#select-all-items')) {
            page.querySelectorAll('.cart-item-checkbox:not(:disabled)').forEach((item) => {
                item.checked = event.target.checked;
            });
            updateSummary();
        }
    });

    page.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-cart-ajax]');
        if (!form) return;
        if (form.matches('form[data-confirm]') && form.dataset.confirmed !== 'true') return;
        event.preventDefault();
        if (form.dataset.pending === 'true') return;
        form.dataset.pending = 'true';
        const button = form.querySelector('button[type="submit"]');
        if (button) button.disabled = true;
        let succeeded = false;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const result = await response.json();
            if (!response.ok) {
                const validationMessage = Object.values(result.errors || {}).flat()[0];
                throw new Error(validationMessage || result.message || 'Keranjang gagal diperbarui.');
            }

            const data = result.data || {};
            succeeded = true;
            const card = form.closest('[data-cart-item-card]');
            if (form.dataset.cartAjax === 'delete') {
                card.remove();
                if (!page.querySelector('[data-cart-item-card]')) {
                    page.querySelector('[data-reloo-cart-layout]').hidden = true;
                    page.querySelector('[data-reloo-cart-empty]').hidden = false;
                }
            } else if (card) {
                const quantity = Number(new FormData(form).get('quantity'));
                const checkbox = card.querySelector('.cart-item-checkbox');
                checkbox.dataset.quantity = String(quantity);
                card.querySelector('[data-cart-quantity]').textContent = String(quantity);
                card.querySelector('[data-cart-subtotal]').textContent = formatPrice(Number(checkbox.dataset.price) * quantity);
                card.querySelectorAll('form[data-cart-ajax="update"]').forEach((quantityForm) => {
                    const decrement = quantityForm.querySelector('[aria-label="Kurangi jumlah"]');
                    const quantityInput = quantityForm.querySelector('input[name="quantity"]');
                    const isDecrement = Boolean(decrement);
                    quantityInput.value = String(isDecrement ? Math.max(1, quantity - 1) : quantity + 1);
                    quantityForm.querySelector('button').disabled = isDecrement ? quantity <= 1 : quantity >= Number(card.dataset.stock);
                });
            }
            updateBadge(Number(data.cart_count || 0));
            updateSummary();
            showRelooToast(result.message || 'Keranjang diperbarui.');
        } catch (error) {
            showRelooToast(error.message || 'Keranjang gagal diperbarui.');
        } finally {
            form.dataset.pending = 'false';
            delete form.dataset.confirmed;
            if (form.dataset.reasonAppended === 'true') {
                form.querySelector('input[name="reason"]')?.remove();
                delete form.dataset.reasonAppended;
            }
            if (button?.isConnected && (!succeeded || form.dataset.cartAjax === 'delete')) button.disabled = false;
        }
    });

    updateSummary();
}

function initializeOrderStatusActions() {
    const statusLabels = {
        pending_confirmation: 'Menunggu Konfirmasi',
        confirmed: 'Dikonfirmasi',
        ready_for_handover: 'Siap Diserahkan',
        completed: 'Selesai',
        cancelled: 'Dibatalkan',
    };
    const badgeClasses = {
        pending_confirmation: 'text-bg-warning',
        confirmed: 'text-bg-primary',
        ready_for_handover: 'text-bg-primary',
        completed: 'text-bg-success',
        cancelled: 'text-bg-secondary',
    };

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-order-status-ajax]');
        if (!form) return;
        if (form.matches('form[data-confirm]') && form.dataset.confirmed !== 'true') return;
        event.preventDefault();
        if (form.dataset.pending === 'true') return;
        form.dataset.pending = 'true';
        const button = form.querySelector('button[type="submit"]');
        if (button) button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const result = await response.json();
            if (!response.ok) {
                const validationMessage = Object.values(result.errors || {}).flat()[0];
                throw new Error(validationMessage || result.message || 'Status pesanan gagal diperbarui.');
            }

            const data = result.data;
            const badge = document.querySelector('[data-order-status-badge]');
            if (badge) {
                badge.textContent = data.status_label || statusLabels[data.status] || data.status;
                badge.classList.remove('text-bg-warning', 'text-bg-primary', 'text-bg-success', 'text-bg-secondary');
                badge.classList.add(badgeClasses[data.status] || 'text-bg-light');
            }

            const timeline = document.querySelector('[data-order-timeline]');
            if (timeline) {
                const previous = timeline.lastElementChild;
                previous?.querySelector('.timeline-marker')?.classList.replace('timeline-marker-active', 'timeline-marker-done');
                previous?.classList.remove('fw-semibold');
                previous?.querySelector('.timeline-status')?.classList.remove('fw-bold', 'text-primary');
                if (previous && !previous.querySelector('.timeline-line')) {
                    const line = document.createElement('span');
                    line.className = 'timeline-line position-absolute';
                    previous.append(line);
                }

                const item = document.createElement('div');
                item.className = 'timeline-item d-flex align-items-start mb-4 position-relative fw-semibold';
                const marker = document.createElement('span');
                marker.className = 'timeline-marker flex-shrink-0 timeline-marker-active';
                const content = document.createElement('div');
                content.className = 'timeline-content ms-3';
                const row = document.createElement('div');
                row.className = 'd-flex justify-content-between align-items-baseline gap-2';
                const label = document.createElement('span');
                label.className = 'timeline-status fw-bold text-primary';
                label.textContent = data.status_label || statusLabels[data.status] || data.status;
                const time = document.createElement('time');
                time.className = 'timeline-time small text-muted-reloo';
                time.dateTime = data.changed_at || '';
                time.textContent = new Intl.DateTimeFormat('id-ID', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(data.changed_at));
                row.append(label, time);
                content.append(row);
                if (data.reason) {
                    const reason = document.createElement('div');
                    reason.className = 'timeline-reason small text-muted-reloo mt-1';
                    reason.textContent = data.reason;
                    content.append(reason);
                }
                item.append(marker, content);
                timeline.append(item);
            }

            if (form.dataset.orderActor === 'seller' && data.status === 'confirmed') {
                form.querySelector('[name="status"]').value = 'ready_for_handover';
                button.textContent = 'Tandai Siap Diserahkan';
            } else if (form.dataset.orderActor === 'seller' && data.status === 'ready_for_handover') {
                form.remove();
            } else {
                document.querySelectorAll('form[data-order-status-ajax]').forEach((action) => action.remove());
            }
            showRelooToast(result.message || 'Status pesanan diperbarui.');
        } catch (error) {
            showRelooToast(error.message || 'Status pesanan gagal diperbarui.');
        } finally {
            form.dataset.pending = 'false';
            delete form.dataset.confirmed;
            if (form.dataset.reasonAppended === 'true') {
                form.querySelector('input[name="reason"]')?.remove();
                delete form.dataset.reasonAppended;
            }
            if (button?.isConnected) button.disabled = false;
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initializeNavbarEffects();
        initializeMobileSearch();
        initializeInteractiveTilt();
        initializeFilterSkeleton();
        initializeHeroCarousel();
        initializeReferenceDeck();
        initializeHeroParallax();
        initializeCategoryCarousel();
        initializeLiveSearch();
        initializeLiveProductFilter();
        initializeLocationSelector();
        initializeWishlistToggle();
        initializeQuickViewAndRecent();
        initializeScrollReveal();
        initializeGlobalPolishControls();
        initializeAjaxCatalog();
        initializeCartPage();
        initializeOrderStatusActions();
    }, { once: true });
} else {
    initializeNavbarEffects();
    initializeMobileSearch();
    initializeInteractiveTilt();
    initializeFilterSkeleton();
    initializeHeroCarousel();
    initializeReferenceDeck();
    initializeHeroParallax();
    initializeCategoryCarousel();
    initializeLiveSearch();
    initializeLiveProductFilter();
    initializeLocationSelector();
    initializeWishlistToggle();
    initializeQuickViewAndRecent();
    initializeScrollReveal();
    initializeGlobalPolishControls();
    initializeAjaxCatalog();
    initializeCartPage();
    initializeOrderStatusActions();
}
