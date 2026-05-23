// ===== MOBILE MENU TOGGLE =====
function toggleMenu() {
    const menu = document.getElementById('navbarMenu');
    const hamburger = document.getElementById('hamburger');
    menu.classList.toggle('active');
    hamburger.classList.toggle('active');
}

// Close menu when a link is clicked on mobile
document.addEventListener('DOMContentLoaded', function () {
    const navLinks = document.querySelectorAll('.navbar-menu a');
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            document.getElementById('navbarMenu').classList.remove('active');
            document.getElementById('hamburger').classList.remove('active');
        });
    });
});

// ===== STICKY HEADER SHADOW =====
window.addEventListener('scroll', function () {
    const header = document.querySelector('header');
    if (window.scrollY > 50) {
        header.style.boxShadow = '0 4px 20px rgba(0,0,0,0.3)';
    } else {
        header.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
    }
});

// ===== PASSWORD TOGGLE =====
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const eye   = document.getElementById(fieldId + '-eye');

    if (field.type === 'password') {
        field.type = 'text';
        eye.classList.remove('fa-eye');
        eye.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        eye.classList.remove('fa-eye-slash');
        eye.classList.add('fa-eye');
    }
}

// ===== DASHBOARD TABS =====
function showTab(tabName) {
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    document.getElementById('tab-' + tabName).classList.add('active');
    event.target.closest('.tab-btn').classList.add('active');
}

// ===== HOMES - AUTO CALCULATE DAYS =====
function calculateDays() {
    const checkin   = document.getElementById('checkin_date');
    const checkout  = document.getElementById('checkout_date');
    const daysField = document.getElementById('total_days');
    const summary   = document.getElementById('price_summary');

    if (checkin && checkout && checkin.value && checkout.value) {
        const d1   = new Date(checkin.value);
        const d2   = new Date(checkout.value);
        const diff = Math.ceil((d2 - d1) / (1000 * 60 * 60 * 24));

        if (diff > 0) {
            daysField.value = diff;
            updatePrice();
        } else {
            daysField.value = '';
            if (summary) summary.style.display = 'none';
        }
    }
}

function updatePrice() {
    const select  = document.getElementById('flat_select');
    const days    = document.getElementById('total_days');
    const summary = document.getElementById('price_summary');

    if (!select || !days || !days.value) return;

    const selected = select.options[select.selectedIndex];
    const price    = parseFloat(selected.getAttribute('data-price')) || 0;
    const numDays  = parseInt(days.value) || 0;
    const total    = price * numDays;

    if (price > 0 && numDays > 0) {
        document.getElementById('price_per_day').textContent = '₦' + price.toLocaleString();
        document.getElementById('summary_days').textContent  = numDays;
        document.getElementById('total_amount').textContent  = '₦' + total.toLocaleString();
        if (summary) summary.style.display = 'block';
    }
}

// ===== COPY ACCOUNT NUMBER =====
function copyAccount(number) {
    navigator.clipboard.writeText(number).then(() => {
        alert('Account number ' + number + ' copied to clipboard!');
    }).catch(() => {
        prompt('Copy this account number:', number);
    });
}

// ===== WATER ORDER - CALCULATE TOTAL =====
function calculateWaterTotal() {
    const sachetQty    = parseInt(document.getElementById('sachet_qty').value) || 0;
    const bottleQty    = parseInt(document.getElementById('bottle_qty').value) || 0;
    const sachet_price = 600;
    const bottle_price = 1000;

    const sachetTotal = sachetQty * sachet_price;
    const bottleTotal = bottleQty * bottle_price;
    const grandTotal  = sachetTotal + bottleTotal;

    const summary = document.getElementById('water_summary');

    if (sachetQty > 0 || bottleQty > 0) {
        document.getElementById('sachet_total').textContent = '₦' + sachetTotal.toLocaleString();
        document.getElementById('bottle_total').textContent = '₦' + bottleTotal.toLocaleString();
        document.getElementById('water_total').textContent  = '₦' + grandTotal.toLocaleString();
        if (summary) summary.style.display = 'block';
    } else {
        if (summary) summary.style.display = 'none';
    }
}

// ===== FANZONE MENU TABS =====
function showMenuTab(tabName) {
    document.querySelectorAll('.menu-tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    document.querySelectorAll('.menu-tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    document.getElementById('menu-' + tabName).classList.add('active');
    event.target.closest('.menu-tab-btn').classList.add('active');
}

// ===== FANZONE ORDER PRICE CALCULATOR =====
function updateOrderPrice() {
    const select   = document.getElementById('item_select');
    const quantity = document.getElementById('order_quantity');
    const summary  = document.getElementById('order_summary');

    if (!select || !quantity) return;

    const selected = select.options[select.selectedIndex];
    const price    = parseFloat(selected.getAttribute('data-price')) || 0;
    const qty      = parseInt(quantity.value) || 0;
    const total    = price * qty;

    if (price > 0 && qty > 0) {
        document.getElementById('order_unit_price').textContent  = '₦' + price.toLocaleString();
        document.getElementById('order_qty_display').textContent = qty;
        document.getElementById('order_total').textContent       = '₦' + total.toLocaleString();
        if (summary) summary.style.display = 'block';
    } else {
        if (summary) summary.style.display = 'none';
    }
}

// ===== TYPEWRITER LOGO EFFECT =====
document.addEventListener('DOMContentLoaded', function () {
    setTimeout(function () {
        const logoText = document.querySelector('.logo-text');
        if (!logoText) return;

        const fullText = 'D-WOL';
        const subText  = 'CONSULTING';
        let   i        = 0;
        let   j        = 0;

        logoText.innerHTML = '<span class="logo-main-type"></span><span class="logo-sub-type"></span>';

        const mainEl = logoText.querySelector('.logo-main-type');
        const subEl  = logoText.querySelector('.logo-sub-type');

        const typeMain = setInterval(() => {
            if (i < fullText.length) {
                mainEl.textContent += fullText[i];
                i++;
            } else {
                clearInterval(typeMain);
                const typeSub = setInterval(() => {
                    if (j < subText.length) {
                        subEl.textContent += subText[j];
                        j++;
                    } else {
                        clearInterval(typeSub);
                    }
                }, 80);
            }
        }, 120);
    }, 2500);
});

// ===== FLOAT-IN ON SCROLL =====
document.addEventListener('DOMContentLoaded', function () {
    const targets = [
        '.card', '.flat-card', '.product-card', '.property-card',
        '.menu-item-card', '.feature-item', '.why-item', '.step-item',
        '.stat-item', '.dash-stat', '.account-card', '.ceo-wrapper',
        '.developer-card', '.auth-card', '.auth-info', '.dash-card',
        '.section-title', '.hero-content', '.sub-hero-content',
        '.help-item', '.cta-content', '.footer-col'
    ];

    targets.forEach(selector => {
        document.querySelectorAll(selector).forEach((el, index) => {
            el.classList.add('float-in');
            const delay = (index % 6) + 1;
            el.classList.add('delay-' + delay);
        });
    });

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -50px 0px'
    });

    document.querySelectorAll('.float-in, .float-in-left, .float-in-right').forEach(el => {
        observer.observe(el);
    });
});

// ===== PAGE LOADER =====
document.addEventListener('DOMContentLoaded', function () {
    const loader = document.createElement('div');
    loader.classList.add('page-loader');
    loader.id = 'pageLoader';
    loader.innerHTML = `
        <div class="loader-logo">D-Wol</div>
        <div class="loader-sub">Consulting Limited</div>
        <div class="loader-bar-wrap">
            <div class="loader-bar"></div>
        </div>
        <div class="loader-tagline">The goal is to grow together 🇳🇬</div>
    `;
    document.body.prepend(loader);

    setTimeout(() => {
        loader.classList.add('hidden');
        setTimeout(() => loader.remove(), 600);
    }, 1800);
});

// ===== SCROLL TO TOP BUTTON =====
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.createElement('button');
    btn.classList.add('scroll-top-btn');
    btn.id        = 'scrollTopBtn';
    btn.title     = 'Back to top';
    btn.innerHTML = '<i class="fas fa-chevron-up"></i>';
    document.body.appendChild(btn);

    window.addEventListener('scroll', () => {
        if (window.scrollY > 300) {
            btn.classList.add('visible');
        } else {
            btn.classList.remove('visible');
        }
    });

    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
});

// ===== ACTIVE NAV HIGHLIGHT =====
document.addEventListener('DOMContentLoaded', function () {
    const currentPath = window.location.pathname;
    const navLinks    = document.querySelectorAll('.navbar-menu a');

    navLinks.forEach(link => {
        const linkPath = new URL(link.href).pathname;
        if (
            linkPath === currentPath ||
            (currentPath.includes(linkPath) && linkPath !== '/')
        ) {
            link.classList.add('active-nav');
        }
    });
});

// ===== TOAST NOTIFICATION SYSTEM =====
(function () {
    const container = document.createElement('div');
    container.classList.add('toast-container');
    container.id = 'toastContainer';
    document.body.appendChild(container);

    window.showToast = function (message, type = 'success', title = '') {
        const icons = {
            success: 'fa-check-circle',
            error:   'fa-times-circle',
            info:    'fa-info-circle',
            warning: 'fa-exclamation-triangle'
        };

        const titles = {
            success: title || 'Success',
            error:   title || 'Error',
            info:    title || 'Info',
            warning: title || 'Warning'
        };

        const toast = document.createElement('div');
        toast.classList.add('toast', 'toast-' + type);
        toast.style.position = 'relative';
        toast.style.overflow = 'hidden';
        toast.innerHTML = `
            <div class="toast-icon"><i class="fas ${icons[type]}"></i></div>
            <div class="toast-body">
                <div class="toast-title">${titles[type]}</div>
                <div class="toast-message">${message}</div>
            </div>
            <button class="toast-close" onclick="this.closest('.toast').remove()">
                <i class="fas fa-times"></i>
            </button>
            <div class="toast-progress"></div>
        `;

        container.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 400);
        }, 3000);
    };

    window.copyAccount = function (number) {
        navigator.clipboard.writeText(number).then(() => {
            showToast('Account number ' + number + ' copied!', 'success', 'Copied!');
        }).catch(() => {
            prompt('Copy this account number:', number);
        });
    };
})();

// ===== DARK MODE TOGGLE =====
(function () {
    document.addEventListener('DOMContentLoaded', function () {
        const saved = localStorage.getItem('dewol_dark_mode');
        const btn   = document.getElementById('darkToggle');
        if (saved === 'true') {
            document.body.classList.add('dark-mode');
            if (btn) btn.innerHTML = '<i class="fas fa-sun"></i>';
        }
    });
})();

window.toggleDark = function () {
    const btn = document.getElementById('darkToggle');
    document.body.classList.toggle('dark-mode');
    const isDark = document.body.classList.contains('dark-mode');
    localStorage.setItem('dewol_dark_mode', isDark);
    if (btn) btn.innerHTML = isDark
        ? '<i class="fas fa-sun"></i>'
        : '<i class="fas fa-moon"></i>';
    showToast(
        isDark ? 'Dark mode enabled' : 'Light mode enabled',
        'info',
        'Display'
    );
};

// ===== CONFIRMATION MODAL =====
(function () {
    const overlay = document.createElement('div');
    overlay.classList.add('confirm-overlay');
    overlay.id = 'confirmOverlay';
    overlay.innerHTML = `
        <div class="confirm-modal">
            <div class="confirm-modal-icon">⚠️</div>
            <h3 id="confirmTitle">Are you sure?</h3>
            <p id="confirmMessage">This action cannot be undone.</p>
            <div class="confirm-modal-actions">
                <button class="confirm-no" id="confirmNo">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button class="confirm-yes" id="confirmYes">
                    <i class="fas fa-check"></i> Yes, Proceed
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);

    let resolvePromise = null;

    window.dewolConfirm = function (message, title = 'Are you sure?') {
        document.getElementById('confirmTitle').textContent   = title;
        document.getElementById('confirmMessage').textContent = message;
        overlay.classList.add('show');
        return new Promise((resolve) => {
            resolvePromise = resolve;
        });
    };

    document.getElementById('confirmYes').addEventListener('click', () => {
        overlay.classList.remove('show');
        if (resolvePromise) resolvePromise(true);
    });

    document.getElementById('confirmNo').addEventListener('click', () => {
        overlay.classList.remove('show');
        if (resolvePromise) resolvePromise(false);
    });

    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) {
            overlay.classList.remove('show');
            if (resolvePromise) resolvePromise(false);
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('a[onclick*="confirm"]').forEach(link => {
            const original = link.getAttribute('onclick');
            const match    = original.match(/confirm\(['"](.+?)['"]\)/);
            if (!match) return;
            const msg = match[1];
            link.removeAttribute('onclick');
            link.addEventListener('click', async function (e) {
                e.preventDefault();
                const confirmed = await dewolConfirm(msg);
                if (confirmed) window.location.href = link.href;
            });
        });

        document.querySelectorAll('button[onclick*="confirm"]').forEach(btn => {
            const original = btn.getAttribute('onclick');
            const match    = original.match(/confirm\(['"](.+?)['"]\)/);
            if (!match) return;
            const msg  = match[1];
            const form = btn.closest('form');
            btn.removeAttribute('onclick');
            btn.addEventListener('click', async function (e) {
                e.preventDefault();
                const confirmed = await dewolConfirm(msg);
                if (confirmed && form) form.submit();
            });
        });
    });
})();

// ===== ANIMATED PAGE TITLE =====
(function () {
    const originalTitle = document.title;
    const taglines = [
        '🏠 Book a flat today!',
        '💧 Order clean water!',
        '🍽️ Reserve the lounge!',
        '🏢 Find your dream property!',
        '🇳🇬 Proudly Ile-Oluji based!',
    ];

    let taglineIndex  = 0;
    let titleInterval = null;

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            titleInterval = setInterval(() => {
                document.title = taglines[taglineIndex];
                taglineIndex   = (taglineIndex + 1) % taglines.length;
            }, 2000);
        } else {
            clearInterval(titleInterval);
            document.title = originalTitle;
        }
    });
})();

// ===== FOOTER LOGIN/LOGOUT SWAP =====
document.addEventListener('DOMContentLoaded', function () {
    const footerLinks = document.querySelectorAll('.footer-col a');
    footerLinks.forEach(link => {
        if (link.textContent.trim().includes('Login')) {
            const isLoggedIn = document.querySelector('.navbar-actions a[href*="logout"]');
            if (isLoggedIn) {
                link.innerHTML   = '<i class="fas fa-sign-out-alt"></i> Logout';
                link.href        = isLoggedIn.href;
                link.style.color = '#ff6a00';
            }
        }
    });
});

// ===== INLINE ACCOUNT EDIT =====
function enableEdit(id) {
    document.querySelectorAll('.view-mode-' + id).forEach(el => el.style.display = 'none');
    document.querySelectorAll('.edit-mode-' + id).forEach(el => el.style.display = 'inline-block');
}

function cancelEdit(id) {
    document.querySelectorAll('.view-mode-' + id).forEach(el => el.style.display = 'inline-block');
    document.querySelectorAll('.edit-mode-' + id).forEach(el => el.style.display = 'none');
}

function prepareSubmit(id) {
    const inputs = document.querySelectorAll('.edit-mode-' + id + '.inline-edit');
    document.getElementById('save-bank-'    + id).value = inputs[0].value;
    document.getElementById('save-accname-' + id).value = inputs[1].value;
    document.getElementById('save-accnum-'  + id).value = inputs[2].value;
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('a[id^="del-"]').forEach(link => {
        link.addEventListener('click', async function (e) {
            e.preventDefault();
            const confirmed = await dewolConfirm(
                'Delete this payment account permanently?',
                'Delete Account'
            );
            if (confirmed) window.location.href = link.href;
        });
    });
});

// ===== INJECT QUICK ACTION LINKS =====
document.addEventListener('DOMContentLoaded', function () {
    const header = document.querySelector('.dashboard-header');
    if (!header) return;

    const path = window.location.pathname;

    if (path.includes('/admin/') && !path.includes('accounts')) {
        const div = document.createElement('div');
        div.classList.add('quick-actions');
        div.style.marginTop = '15px';
        div.innerHTML = `
            <a href="/admin/accounts.php" class="quick-action-btn">
                <i class="fas fa-university"></i> Manage Payment Accounts
            </a>
        `;
        header.after(div);
    }

    if (path.includes('/water/manager')) {
        const div = document.createElement('div');
        div.classList.add('quick-actions');
        div.style.marginTop = '15px';
        div.innerHTML = `
            <a href="/water/stock.php" class="quick-action-btn">
                <i class="fas fa-boxes"></i> Manage Stock Status
            </a>
        `;
        header.after(div);
    }
});

// ===== HERO BACKGROUND SLIDESHOW =====
document.addEventListener('DOMContentLoaded', function () {
    const hero = document.querySelector('.hero');
    if (!hero) return;

    const slides = [
        { image: '/dewol/assets/images/hero1.jpg' },
        { image: '/dewol/assets/images/hero2.jpg' },
        { image: '/dewol/assets/images/hero3.jpg' }
    ];

    let currentSlide = 0;

    const slideEls = slides.map((slide, index) => {
        const div = document.createElement('div');
        div.classList.add('hero-slide');
        if (index === 0) div.classList.add('active');
        div.style.backgroundImage = `url('${slide.image}')`;
        hero.prepend(div);
        return div;
    });

    const dotsWrapper = document.createElement('div');
    dotsWrapper.classList.add('hero-dots');

    const dotEls = slides.map((_, index) => {
        const dot = document.createElement('div');
        dot.classList.add('hero-dot');
        if (index === 0) dot.classList.add('active');
        dot.addEventListener('click', () => goToSlide(index));
        dotsWrapper.appendChild(dot);
        return dot;
    });

    hero.appendChild(dotsWrapper);

    function goToSlide(index) {
        slideEls[currentSlide].classList.remove('active');
        dotEls[currentSlide].classList.remove('active');
        currentSlide = index;
        slideEls[currentSlide].classList.add('active');
        dotEls[currentSlide].classList.add('active');
    }

    setInterval(() => {
        goToSlide((currentSlide + 1) % slides.length);
    }, 5000);
});

// ===== INTERACTIVE PENDING BADGES - WATER MANAGER =====
document.addEventListener('DOMContentLoaded', function () {
    if (!window.location.pathname.includes('/water/manager')) return;

    const rows = document.querySelectorAll('.dash-table tbody tr');

    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        if (cells.length < 11) return;

        const paymentCell  = cells[9];
        const statusCell   = cells[10];
        const actionCell   = cells[11];
        const paymentBadge = paymentCell.querySelector('.badge');
        const statusBadge  = statusCell.querySelector('.badge');

        if (paymentBadge && paymentBadge.textContent.trim() === 'Pending') {
            paymentBadge.style.cursor    = 'pointer';
            paymentBadge.style.border    = '2px dashed #856404';
            paymentBadge.title           = 'Click to confirm payment';
            paymentBadge.style.animation = 'pendingPulse 1.5s infinite';

            paymentBadge.addEventListener('click', async function () {
                const confirmed = await dewolConfirm('Confirm payment for this order?', 'Confirm Payment');
                if (confirmed) {
                    const confirmBtn = actionCell.querySelector('button[name="confirm_payment"]');
                    if (confirmBtn) confirmBtn.closest('form').submit();
                }
            });
        }

        if (statusBadge && statusBadge.textContent.trim() === 'Pending') {
            statusBadge.style.cursor    = 'pointer';
            statusBadge.style.border    = '2px dashed #856404';
            statusBadge.title           = 'Click to cancel this order';
            statusBadge.style.animation = 'pendingPulse 1.5s infinite';

            statusBadge.addEventListener('click', async function () {
                const confirmed = await dewolConfirm('Cancel this order?', 'Cancel Order');
                if (confirmed) {
                    const cancelBtn = actionCell.querySelector('button[name="cancel_order"]');
                    if (cancelBtn) cancelBtn.closest('form').submit();
                }
            });
        }

        if (statusBadge && statusBadge.textContent.trim().includes('On the way')) {
            statusBadge.style.cursor    = 'pointer';
            statusBadge.style.border    = '2px dashed #0c5460';
            statusBadge.title           = 'Click to mark as delivered';
            statusBadge.style.animation = 'pendingPulse 1.5s infinite';

            statusBadge.addEventListener('click', async function () {
                const confirmed = await dewolConfirm('Mark this order as delivered?', 'Mark Delivered');
                if (confirmed) {
                    const deliverBtn = actionCell.querySelector('button[name="mark_delivered"]');
                    if (deliverBtn) deliverBtn.closest('form').submit();
                }
            });
        }
    });
});

// ===== WATER MANAGER - INLINE STATUS DROPDOWNS =====
document.addEventListener('DOMContentLoaded', function () {
    if (!window.location.pathname.includes('/water/manager')) return;

    const headers = document.querySelectorAll('.dash-table thead th');
    let paymentIndex = -1;
    let statusIndex  = -1;

    headers.forEach((th, i) => {
        const text = th.textContent.trim().toLowerCase();
        if (text === 'payment') paymentIndex = i;
        if (text === 'status')  statusIndex  = i;
    });

    if (paymentIndex === -1 || statusIndex === -1) return;

    const rows = document.querySelectorAll('.dash-table tbody tr');

    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        if (cells.length < 3) return;

        const paymentCell = cells[paymentIndex];
        const statusCell  = cells[statusIndex];

        let orderId = null;
        row.querySelectorAll('input[type="hidden"]').forEach(input => {
            if (input.name === 'order_id') orderId = input.value;
        });

        if (!orderId) return;

        if (paymentCell) {
            const badge          = paymentCell.querySelector('.badge');
            const currentText    = badge ? badge.textContent.trim().toLowerCase() : '';
            const currentPayment = currentText.includes('paid') ? 'confirmed' : 'pending';

            paymentCell.innerHTML = `
                <div style="display:flex; flex-direction:column; align-items:flex-start;">
                    <select class="status-select theme-${currentPayment === 'confirmed' ? 'paid' : 'unpaid'}"
                            data-order="${orderId}" data-field="payment_status">
                        <option value="pending"   ${currentPayment === 'pending'   ? 'selected' : ''}>⏳ Pending</option>
                        <option value="confirmed" ${currentPayment === 'confirmed' ? 'selected' : ''}>✅ Paid</option>
                    </select>
                    <span class="status-saving" id="pay-saving-${orderId}">Saving...</span>
                </div>
            `;
        }

        if (statusCell) {
            const badge       = statusCell.querySelector('.badge');
            const currentText = badge ? badge.textContent.trim().toLowerCase() : '';

            let currentStatus = 'pending';
            if (currentText.includes('on the way') || currentText.includes('confirmed')) currentStatus = 'confirmed';
            if (currentText.includes('delivered')) currentStatus = 'delivered';
            if (currentText.includes('cancelled')) currentStatus = 'cancelled';

            const themeMap = {
                pending:   'theme-pending',
                confirmed: 'theme-confirmed',
                delivered: 'theme-delivered',
                cancelled: 'theme-cancelled'
            };

            statusCell.innerHTML = `
                <div style="display:flex; flex-direction:column; align-items:flex-start;">
                    <select class="status-select ${themeMap[currentStatus]}"
                            data-order="${orderId}" data-field="order_status">
                        <option value="pending"   ${currentStatus === 'pending'   ? 'selected' : ''}>⏳ Pending</option>
                        <option value="confirmed" ${currentStatus === 'confirmed' ? 'selected' : ''}>🚚 On The Way</option>
                        <option value="delivered" ${currentStatus === 'delivered' ? 'selected' : ''}>✅ Delivered</option>
                        <option value="cancelled" ${currentStatus === 'cancelled' ? 'selected' : ''}>❌ Cancelled</option>
                    </select>
                    <span class="status-saving" id="stat-saving-${orderId}">Saving...</span>
                </div>
            `;
        }
    });

    document.addEventListener('change', async function (e) {
        if (!e.target.classList.contains('status-select')) return;

        const orderId = e.target.getAttribute('data-order');
        const field   = e.target.getAttribute('data-field');
        const value   = e.target.value;

        const labels = {
            pending:   'Pending',
            confirmed: field === 'payment_status' ? 'Paid' : 'On The Way',
            delivered: 'Delivered',
            cancelled: 'Cancelled'
        };

        const confirmed = await dewolConfirm(
            `Update ${field === 'payment_status' ? 'payment' : 'order'} status to "${labels[value]}"?`,
            'Update Status'
        );

        if (!confirmed) { location.reload(); return; }

        const savingEl = document.getElementById(
            field === 'payment_status' ? `pay-saving-${orderId}` : `stat-saving-${orderId}`
        );
        if (savingEl) savingEl.classList.add('show');

        const themeMap = {
            pending:   field === 'payment_status' ? 'theme-unpaid'  : 'theme-pending',
            confirmed: field === 'payment_status' ? 'theme-paid'    : 'theme-confirmed',
            delivered: 'theme-delivered',
            cancelled: 'theme-cancelled'
        };

        e.target.className = `status-select ${themeMap[value] || 'theme-pending'}`;
        e.target.setAttribute('data-order', orderId);
        e.target.setAttribute('data-field', field);

        const formData = new FormData();
        formData.append('order_id', orderId);
        formData.append('field',    field);
        formData.append('value',    value);

        try {
            const response = await fetch('/dewol/water/update_order.php', { method: 'POST', body: formData });
            const result   = await response.json();
            if (result.success) {
                showToast(`Status updated to "${labels[value]}"!`, 'success', 'Updated!');
            } else {
                showToast('Update failed: ' + result.message, 'error', 'Error');
                location.reload();
            }
        } catch (err) {
            showToast('Network error. Please try again.', 'error', 'Error');
            location.reload();
        } finally {
            if (savingEl) savingEl.classList.remove('show');
        }
    });
});

// ===== HOMES MANAGER - INLINE STATUS DROPDOWN =====
document.addEventListener('DOMContentLoaded', function () {
    if (!window.location.pathname.includes('/homes/manager')) return;

    const headers = document.querySelectorAll('.dash-table thead th');
    let statusIndex = -1;
    headers.forEach((th, i) => {
        if (th.textContent.trim().toLowerCase() === 'status') statusIndex = i;
    });

    if (statusIndex === -1) return;

    const rows = document.querySelectorAll('.dash-table tbody tr');

    rows.forEach(row => {
        const cells      = row.querySelectorAll('td');
        if (cells.length < 3) return;
        const statusCell = cells[statusIndex];
        const badge      = statusCell ? statusCell.querySelector('.badge') : null;
        if (!badge) return;

        let reservationId = null;
        row.querySelectorAll('input[type="hidden"]').forEach(input => {
            if (input.name === 'reservation_id') reservationId = input.value;
        });

        if (!reservationId) return;

        const currentText   = badge.textContent.trim().toLowerCase();
        let   currentStatus = 'pending';
        if (currentText.includes('confirm')) currentStatus = 'confirmed';
        if (currentText.includes('reject'))  currentStatus = 'rejected';

        const themeMap = {
            pending:   'theme-pending',
            confirmed: 'theme-delivered',
            rejected:  'theme-cancelled'
        };

        statusCell.innerHTML = `
            <div style="display:flex; flex-direction:column; align-items:flex-start;">
                <select class="status-select ${themeMap[currentStatus]}"
                        data-reservation="${reservationId}" data-type="homes">
                    <option value="pending"   ${currentStatus === 'pending'   ? 'selected' : ''}>⏳ Pending</option>
                    <option value="confirmed" ${currentStatus === 'confirmed' ? 'selected' : ''}>✅ Confirmed</option>
                    <option value="rejected"  ${currentStatus === 'rejected'  ? 'selected' : ''}>❌ Rejected</option>
                </select>
                <span class="status-saving" id="homes-saving-${reservationId}">Saving...</span>
            </div>
        `;
    });

    document.addEventListener('change', async function (e) {
        if (!e.target.getAttribute('data-type') === 'homes') return;
        if (!e.target.hasAttribute('data-reservation')) return;

        const reservationId = e.target.getAttribute('data-reservation');
        const value         = e.target.value;
        const labels        = { pending: 'Pending', confirmed: 'Confirmed', rejected: 'Rejected' };

        const confirmed = await dewolConfirm(
            `Update reservation status to "${labels[value]}"?`, 'Update Status'
        );

        if (!confirmed) { location.reload(); return; }

        const savingEl = document.getElementById(`homes-saving-${reservationId}`);
        if (savingEl) savingEl.classList.add('show');

        const themeMap = { pending: 'theme-pending', confirmed: 'theme-delivered', rejected: 'theme-cancelled' };
        e.target.className = `status-select ${themeMap[value] || 'theme-pending'}`;
        e.target.setAttribute('data-reservation', reservationId);
        e.target.setAttribute('data-type', 'homes');

        const formData = new FormData();
        formData.append('reservation_id', reservationId);
        formData.append('value',          value);

        try {
            const response = await fetch('/dewol/homes/update_reservation.php', { method: 'POST', body: formData });
            const result   = await response.json();
            if (result.success) {
                showToast(`Reservation ${labels[value]} successfully!`, 'success', 'Updated!');
            } else {
                showToast('Update failed: ' + result.message, 'error', 'Error');
                location.reload();
            }
        } catch (err) {
            showToast('Network error. Please try again.', 'error', 'Error');
            location.reload();
        } finally {
            if (savingEl) savingEl.classList.remove('show');
        }
    });
});

// ===== LIVE SEARCH ON ALL MANAGER TABLES =====
document.addEventListener('DOMContentLoaded', function () {
    const path      = window.location.pathname;
    const isManager = path.includes('/manager') || path.includes('/admin/');
    if (!isManager) return;

    const tables = document.querySelectorAll('.dash-table');

    tables.forEach((table, tableIndex) => {
        const tbody = table.querySelector('tbody');
        if (!tbody) return;

        const rows = tbody.querySelectorAll('tr');
        if (rows.length < 2) return;

        const wrap = document.createElement('div');
        wrap.classList.add('table-search-wrap');
        wrap.innerHTML = `
            <input type="text"
                class="table-search-input"
                placeholder="🔍 Search by name, status, amount, date..."
                data-table="${tableIndex}"
                id="search-${tableIndex}">
            <span class="table-search-count" id="count-${tableIndex}">
                ${rows.length} record(s)
            </span>
        `;

        const noResults = document.createElement('tr');
        noResults.classList.add('table-no-results');
        noResults.innerHTML = `
            <td colspan="20" style="text-align:center; padding:30px; color:var(--text-grey);">
                <i class="fas fa-search" style="font-size:24px; margin-bottom:10px; display:block;"></i>
                No records found matching your search.
            </td>
        `;
        tbody.appendChild(noResults);

        const card = table.closest('.dash-card');
        if (card) {
            const h3 = card.querySelector('h3');
            if (h3) h3.after(wrap);
        }

        document.getElementById(`search-${tableIndex}`).addEventListener('input', function () {
            const query   = this.value.trim().toLowerCase();
            let   visible = 0;

            rows.forEach(row => {
                if (row.classList.contains('table-no-results')) return;
                const text = row.textContent.toLowerCase();
                if (text.includes(query)) { row.style.display = ''; visible++; }
                else                        row.style.display = 'none';
            });

            const countEl = document.getElementById(`count-${tableIndex}`);
            if (countEl) countEl.textContent = `${visible} record(s)`;
            noResults.style.display = visible === 0 ? 'table-row' : 'none';
        });
    });
});

// ===== PASSWORD STRENGTH INDICATOR =====
document.addEventListener('DOMContentLoaded', function () {
    const newPass     = document.getElementById('new_pass');
    const strengthBar = document.getElementById('strengthBar');
    const strengthTxt = document.getElementById('strengthText');

    if (!newPass) return;

    newPass.addEventListener('input', function () {
        const val      = this.value;
        let   strength = 0;

        if (val.length >= 6)          strength++;
        if (val.length >= 10)         strength++;
        if (/[A-Z]/.test(val))        strength++;
        if (/[0-9]/.test(val))        strength++;
        if (/[^A-Za-z0-9]/.test(val)) strength++;

        let label, color;
        if      (strength <= 1) { label = 'Weak';      color = '#dc3545'; }
        else if (strength <= 3) { label = 'Fair';      color = '#ffc107'; }
        else if (strength <= 4) { label = 'Good';      color = '#17a2b8'; }
        else                    { label = 'Strong 💪'; color = 'var(--primary)'; }

        if (strengthBar) { strengthBar.style.width = (strength * 20) + '%'; strengthBar.style.background = color; }
        if (strengthTxt) { strengthTxt.textContent = val.length > 0 ? 'Password strength: ' + label : ''; strengthTxt.style.color = color; }
    });
});

// ===== INJECT QUICK LINKS IN SUPERADMIN PANEL =====
document.addEventListener('DOMContentLoaded', function () {
    const path = window.location.pathname;
    if (!path.includes('/admin/') || path.includes('charts') || path.includes('accounts') || path.includes('managers') || path.includes('customers')) return;

    const existing = document.querySelector('.quick-actions');
    if (existing) {
        const chartLink = document.createElement('a');
        chartLink.href      = '/dewol/admin/charts.php';
        chartLink.className = 'quick-action-btn';
        chartLink.innerHTML = '<i class="fas fa-chart-bar"></i> View Charts & Analytics';
        existing.appendChild(chartLink);

        const customerLink = document.createElement('a');
        customerLink.href      = '/dewol/admin/customers_activity.php';
        customerLink.className = 'quick-action-btn';
        customerLink.innerHTML = '<i class="fas fa-trophy"></i> Customer Activities';
        existing.appendChild(customerLink);

        const birthdayLink = document.createElement('a');
        birthdayLink.href      = '/dewol/admin/birthdays.php';
        birthdayLink.className = 'quick-action-btn';
        birthdayLink.innerHTML = '<i class="fas fa-birthday-cake"></i> Customer Birthdays';
        existing.appendChild(birthdayLink);
    }
});

// ===== INJECT PRINT RECEIPT BUTTONS IN MANAGER TABLES =====
document.addEventListener('DOMContentLoaded', function () {
    const path = window.location.pathname;

    if (path.includes('/water/manager')) {
        document.querySelectorAll('.dash-table tbody tr').forEach(row => {
            const cells       = row.querySelectorAll('td');
            if (cells.length < 3) return;
            const lastCell    = cells[cells.length - 1];
            const hiddenInput = row.querySelector('input[name="order_id"]');
            if (!hiddenInput) return;
            const orderId     = hiddenInput.value;
            const receiptBtn  = document.createElement('a');
            receiptBtn.href      = `/dewol/includes/receipt.php?type=water&id=${orderId}`;
            receiptBtn.target    = '_blank';
            receiptBtn.className = 'btn-sm btn-green-sm';
            receiptBtn.style.cssText = 'margin-top:5px; display:inline-block;';
            receiptBtn.innerHTML = '<i class="fas fa-print"></i> Receipt';
            if (lastCell.textContent.trim() === 'No action') lastCell.innerHTML = '';
            lastCell.appendChild(receiptBtn);
        });
    }

    if (path.includes('/homes/manager')) {
        document.querySelectorAll('.dash-table tbody tr').forEach(row => {
            const cells       = row.querySelectorAll('td');
            if (cells.length < 3) return;
            const lastCell    = cells[cells.length - 1];
            const hiddenInput = row.querySelector('input[name="reservation_id"]');
            if (!hiddenInput) return;
            const resId       = hiddenInput.value;
            const receiptBtn  = document.createElement('a');
            receiptBtn.href      = `/dewol/includes/receipt.php?type=homes&id=${resId}`;
            receiptBtn.target    = '_blank';
            receiptBtn.className = 'btn-sm btn-green-sm';
            receiptBtn.style.cssText = 'margin-top:5px; display:inline-block;';
            receiptBtn.innerHTML = '<i class="fas fa-print"></i> Receipt';
            if (lastCell.textContent.trim() === 'No action') lastCell.innerHTML = '';
            lastCell.appendChild(receiptBtn);
        });
    }

    if (path.includes('/fanzone/manager')) {
        document.querySelectorAll('.dash-table tbody tr').forEach(row => {
            const cells       = row.querySelectorAll('td');
            if (cells.length < 3) return;
            const lastCell    = cells[cells.length - 1];
            const hiddenInput = row.querySelector('input[name="order_id"]');
            if (!hiddenInput) return;
            const orderId     = hiddenInput.value;
            const receiptBtn  = document.createElement('a');
            receiptBtn.href      = `/dewol/includes/receipt.php?type=fanzone&id=${orderId}`;
            receiptBtn.target    = '_blank';
            receiptBtn.className = 'btn-sm btn-green-sm';
            receiptBtn.style.cssText = 'margin-top:5px; display:inline-block;';
            receiptBtn.innerHTML = '<i class="fas fa-print"></i> Receipt';
            if (lastCell.textContent.trim() === 'No action') lastCell.innerHTML = '';
            lastCell.appendChild(receiptBtn);
        });
    }
});

// ===== FANZONE MANAGER - INLINE STATUS DROPDOWNS =====
document.addEventListener('DOMContentLoaded', async function () {
    if (!window.location.pathname.includes('/fanzone/manager')) return;

    let bookingIds = [];
    let orderIds   = [];

    try {
        const bRes = await fetch('/dewol/fanzone/get_ids.php?type=booking');
        bookingIds = await bRes.json();
        const oRes = await fetch('/dewol/fanzone/get_ids.php?type=order');
        orderIds   = await oRes.json();
    } catch (err) {
        console.error('Could not fetch fanzone IDs:', err);
        return;
    }

    function buildDropdown(attrs, options, savingId) {
        const opts = options.map(o =>
            `<option value="${o.value}" ${o.selected ? 'selected' : ''}>${o.label}</option>`
        ).join('');
        return `
            <div style="display:flex;flex-direction:column;align-items:flex-start;">
                <select class="status-select ${attrs.theme}"
                        data-id="${attrs.id}" data-type="${attrs.type}" data-field="${attrs.field}">
                    ${opts}
                </select>
                <span class="status-saving" id="${savingId}">Saving...</span>
            </div>`;
    }

    function getColIndex(table, text) {
        let idx = -1;
        table.querySelectorAll('thead th').forEach((th, i) => {
            if (th.textContent.trim().toLowerCase() === text.toLowerCase()) idx = i;
        });
        return idx;
    }

    const bookingTab = document.getElementById('tab-bookings');
    if (bookingTab && bookingIds.length > 0) {
        const table = bookingTab.querySelector('.dash-table');
        if (table) {
            const statusIdx = getColIndex(table, 'status');
            const payIdx    = getColIndex(table, 'payment');

            table.querySelectorAll('tbody tr').forEach((row, index) => {
                const cells  = row.querySelectorAll('td');
                if (cells.length < 3) return;
                const record = bookingIds[index];
                if (!record) return;
                const bookingId = record.id;

                if (statusIdx > -1 && cells[statusIdx]) {
                    const current  = record.booking_status || 'pending';
                    const themeMap = { pending: 'theme-pending', approved: 'theme-delivered', rejected: 'theme-cancelled' };
                    cells[statusIdx].innerHTML = buildDropdown(
                        { id: bookingId, type: 'booking', field: 'booking_status', theme: themeMap[current] || 'theme-pending' },
                        [
                            { value: 'pending',  label: '⏳ Pending',  selected: current === 'pending'  },
                            { value: 'approved', label: '✅ Approved', selected: current === 'approved' },
                            { value: 'rejected', label: '❌ Rejected', selected: current === 'rejected' }
                        ],
                        `fb-status-${bookingId}`
                    );
                }

                if (payIdx > -1 && cells[payIdx]) {
                    const current = record.payment_status || 'pending';
                    cells[payIdx].innerHTML = buildDropdown(
                        { id: bookingId, type: 'booking', field: 'payment_status', theme: current === 'confirmed' ? 'theme-paid' : 'theme-unpaid' },
                        [
                            { value: 'pending',   label: '⏳ Pending', selected: current === 'pending'   },
                            { value: 'confirmed', label: '✅ Paid',    selected: current === 'confirmed' }
                        ],
                        `fb-pay-${bookingId}`
                    );
                }
            });
        }
    }

    const ordersTab = document.getElementById('tab-orders');
    if (ordersTab && orderIds.length > 0) {
        const table = ordersTab.querySelector('.dash-table');
        if (table) {
            const statusIdx = getColIndex(table, 'status');
            table.querySelectorAll('tbody tr').forEach((row, index) => {
                const cells  = row.querySelectorAll('td');
                if (cells.length < 3) return;
                const record = orderIds[index];
                if (!record) return;
                const orderId = record.id;

                if (statusIdx > -1 && cells[statusIdx]) {
                    const current  = record.order_status || 'pending';
                    const themeMap = { pending: 'theme-pending', confirmed: 'theme-delivered', unavailable: 'theme-cancelled' };
                    cells[statusIdx].innerHTML = buildDropdown(
                        { id: orderId, type: 'order', field: 'order_status', theme: themeMap[current] || 'theme-pending' },
                        [
                            { value: 'pending',     label: '⏳ Pending',     selected: current === 'pending'     },
                            { value: 'confirmed',   label: '✅ Confirmed',   selected: current === 'confirmed'   },
                            { value: 'unavailable', label: '❌ Unavailable', selected: current === 'unavailable' }
                        ],
                        `fo-status-${orderId}`
                    );
                }
            });
        }
    }

    document.addEventListener('change', async function (e) {
        const el = e.target;
        if (!el.classList.contains('status-select')) return;
        if (!el.hasAttribute('data-type') || !el.hasAttribute('data-field')) return;

        const type  = el.getAttribute('data-type');
        const field = el.getAttribute('data-field');
        if (type !== 'booking' && type !== 'order') return;

        const id    = el.getAttribute('data-id');
        const value = el.value;

        if (!id || id.startsWith('visual-') || id.startsWith('row-')) {
            showToast('Could not detect record ID. Please refresh.', 'warning', 'Warning');
            return;
        }

        const labels = {
            pending: 'Pending', approved: 'Approved', rejected: 'Rejected',
            confirmed: field === 'payment_status' ? 'Paid' : 'Confirmed',
            unavailable: 'Unavailable'
        };

        const confirmed = await dewolConfirm(`Update status to "${labels[value]}"?`, 'Update Status');
        if (!confirmed) { location.reload(); return; }

        const savingId = type === 'booking'
            ? (field === 'payment_status' ? `fb-pay-${id}` : `fb-status-${id}`)
            : `fo-status-${id}`;

        const savingEl = document.getElementById(savingId);
        if (savingEl) savingEl.classList.add('show');

        const themeMap = {
            pending: field === 'payment_status' ? 'theme-unpaid' : 'theme-pending',
            approved: 'theme-delivered',
            confirmed: field === 'payment_status' ? 'theme-paid' : 'theme-delivered',
            rejected: 'theme-cancelled', unavailable: 'theme-cancelled'
        };

        el.className = `status-select ${themeMap[value] || 'theme-pending'}`;
        el.setAttribute('data-id', id);
        el.setAttribute('data-type', type);
        el.setAttribute('data-field', field);

        const formData = new FormData();
        formData.append('id', id); formData.append('type', type);
        formData.append('field', field); formData.append('value', value);

        try {
            const response = await fetch('/dewol/fanzone/update_fanzone.php', { method: 'POST', body: formData });
            const result   = await response.json();
            if (result.success) {
                showToast(`Status updated to "${labels[value]}"!`, 'success', 'Updated!');
            } else {
                showToast('Update failed: ' + result.message, 'error', 'Error');
                location.reload();
            }
        } catch (err) {
            showToast('Network error. Please try again.', 'error', 'Error');
            location.reload();
        } finally {
            if (savingEl) savingEl.classList.remove('show');
        }
    });
});

// ===== STOCK COUNTER +/- BUTTONS =====
function adjustStock(btn, direction) {
    const counter = btn.closest('.stock-counter');
    const input   = counter.querySelector('.stock-qty-input');
    let   current = parseInt(input.value) || 0;
    current      += direction;
    if (current < 0) current = 0;
    input.value = current;
}

// ===== INJECT STOCK MANAGER LINK IN FANZONE MANAGER =====
document.addEventListener('DOMContentLoaded', function () {
    const path = window.location.pathname;
    if (!path.includes('/fanzone/manager')) return;

    const header   = document.querySelector('.dashboard-header');
    if (!header) return;

    const existing = document.querySelector('.quick-actions');
    if (existing) {
        const stockLink     = document.createElement('a');
        stockLink.href      = '/fanzone/stock.php';
        stockLink.className = 'quick-action-btn';
        stockLink.innerHTML = '<i class="fas fa-boxes"></i> Manage Stock';
        existing.appendChild(stockLink);
        return;
    }

    const div = document.createElement('div');
    div.classList.add('quick-actions');
    div.style.marginTop = '15px';
    div.innerHTML = `<a href="/fanzone/stock.php" class="quick-action-btn"><i class="fas fa-boxes"></i> Manage Stock</a>`;
    header.after(div);
});

// ===== NOTE MODAL =====
function openNoteModal(managerId, managerName) {
    const overlay = document.getElementById('noteOverlay');
    if (!overlay) { showToast('Note modal not found. Please refresh.', 'error', 'Error'); return; }
    document.getElementById('noteManagerId').value         = managerId;
    document.getElementById('noteManagerName').textContent = 'Adding note for: ' + managerName;
    overlay.style.display    = 'flex';
    overlay.style.opacity    = '1';
    overlay.style.visibility = 'visible';
    overlay.classList.add('show');
    setTimeout(() => {
        const textarea = overlay.querySelector('textarea[name="note"]');
        if (textarea) textarea.focus();
    }, 200);
}

function closeNoteModal() {
    const overlay = document.getElementById('noteOverlay');
    if (!overlay) return;
    overlay.classList.remove('show');
    overlay.style.display    = '';
    overlay.style.opacity    = '';
    overlay.style.visibility = '';
}

// ===== DELETE NOTE CONFIRMATION =====
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('a[id^="del-note-"]').forEach(link => {
        link.addEventListener('click', async function (e) {
            e.preventDefault();
            const confirmed = await dewolConfirm('Delete this note permanently?', 'Delete Note');
            if (confirmed) window.location.href = link.href;
        });
    });
});

// ===== INJECT MANAGER INSIGHTS LINK IN SUPERADMIN =====
document.addEventListener('DOMContentLoaded', function () {
    const path = window.location.pathname;
    if (!path.includes('/admin/') || path.includes('managers') || path.includes('charts') || path.includes('accounts')) return;

    const existing = document.querySelector('.quick-actions');
    if (existing) {
        const link     = document.createElement('a');
        link.href      = '/admin/managers.php';
        link.className = 'quick-action-btn';
        link.innerHTML = '<i class="fas fa-user-tie"></i> Manager Insights';
        existing.appendChild(link);
    }
});

// ===== INJECT NAVBAR ACTIONS INTO MOBILE MENU =====
document.addEventListener('DOMContentLoaded', function () {
    const navbarMenu    = document.getElementById('navbarMenu');
    const navbarActions = document.querySelector('.navbar-actions');
    if (!navbarMenu || !navbarActions) return;

    const mobileActions = document.createElement('li');
    mobileActions.id    = 'mobileActionsItem';
    mobileActions.style.cssText = `
        border-top: 1px solid rgba(255,255,255,0.3);
        padding-top: 15px;
        margin-top: 5px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    `;

    const actionItems = navbarActions.querySelectorAll('a, button');
    actionItems.forEach(item => {
        const clone = item.cloneNode(true);
        clone.style.cssText = `
            display: flex; align-items: center; gap: 10px;
            padding: 10px 15px; border-radius: 8px;
            background: rgba(255,255,255,0.15); color: white !important;
            font-size: 14px; font-weight: 600; cursor: pointer;
            border: 1px solid rgba(255,255,255,0.3);
            font-family: 'Poppins', sans-serif; text-decoration: none;
            transition: all 0.3s ease; width: 100%;
            -webkit-text-fill-color: white;
        `;

        if (clone.id === 'darkToggle' || clone.classList.contains('dark-toggle')) {
            clone.id = 'mobileDarkToggle';
            clone.removeAttribute('onclick');
            const isDark = document.body.classList.contains('dark-mode');
            clone.innerHTML = isDark
                ? '<i class="fas fa-sun" style="color:white;"></i> <span>Light Mode</span>'
                : '<i class="fas fa-moon" style="color:white;"></i> <span>Dark Mode</span>';

            clone.addEventListener('click', function () {
                document.body.classList.toggle('dark-mode');
                const isNowDark = document.body.classList.contains('dark-mode');
                localStorage.setItem('dewol_dark_mode', isNowDark);
                const desktopToggle = document.getElementById('darkToggle');
                const mobileToggle  = document.getElementById('mobileDarkToggle');
                if (desktopToggle) desktopToggle.innerHTML = isNowDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
                if (mobileToggle)  mobileToggle.innerHTML  = isNowDark ? '<i class="fas fa-sun" style="color:white;"></i> <span>Light Mode</span>' : '<i class="fas fa-moon" style="color:white;"></i> <span>Dark Mode</span>';
                showToast(isNowDark ? 'Dark mode enabled' : 'Light mode enabled', 'info', 'Display');
                navbarMenu.classList.remove('active');
            });
        }

        if (clone.href && clone.href.includes('profile')) clone.innerHTML = '<i class="fas fa-user-circle" style="color:white;"></i> <span>My Profile</span>';
        if (clone.href && clone.href.includes('logout'))  clone.innerHTML = '<i class="fas fa-sign-out-alt" style="color:white;"></i> <span>Logout</span>';
        if (clone.href && clone.href.includes('login'))   clone.innerHTML = '<i class="fas fa-sign-in-alt" style="color:white;"></i> <span>Login</span>';
        if (clone.href && clone.href.includes('register')) {
            clone.innerHTML        = '<i class="fas fa-user-plus" style="color:white;"></i> <span>Register</span>';
            clone.style.background = 'rgba(255,255,255,0.25)';
        }

        clone.addEventListener('mouseenter', function () { this.style.background = 'rgba(255,255,255,0.25)'; });
        clone.addEventListener('mouseleave', function () {
            this.style.background = clone.href && clone.href.includes('register')
                ? 'rgba(255,255,255,0.25)' : 'rgba(255,255,255,0.15)';
        });

        mobileActions.appendChild(clone);
    });

    navbarMenu.appendChild(mobileActions);

    const observer = new MutationObserver(() => {
        const isOpen = navbarMenu.classList.contains('active');
        mobileActions.style.display = isOpen ? 'flex' : 'none';
    });

    observer.observe(navbarMenu, { attributes: true, attributeFilter: ['class'] });
    mobileActions.style.display = 'none';
});

// ===== EXPENSE IMAGE PREVIEW =====
function previewExpenseImage(input) {
    const preview = document.getElementById('imagePreview');
    const img     = document.getElementById('previewImg');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src               = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// ===== RECEIPT MODAL =====
function openReceiptModal(src) {
    const modal = document.getElementById('receiptModal');
    const img   = document.getElementById('receiptModalImg');
    if (modal && img) {
        img.src                = src;
        modal.style.display    = 'flex';
        modal.style.opacity    = '1';
        modal.style.visibility = 'visible';
        modal.classList.add('show');
    }
}

function closeReceiptModal() {
    const modal = document.getElementById('receiptModal');
    if (modal) {
        modal.classList.remove('show');
        modal.style.display    = '';
        modal.style.opacity    = '';
        modal.style.visibility = '';
    }
}

// ===== DELETE EXPENSE CONFIRMATION =====
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('a[id^="del-exp-"]').forEach(link => {
        link.addEventListener('click', async function (e) {
            e.preventDefault();
            const confirmed = await dewolConfirm('Delete this expense record permanently?', 'Delete Expense');
            if (confirmed) window.location.href = link.href;
        });
    });
});

// ===== INJECT EXPENSES LINK IN MANAGER DASHBOARDS =====
document.addEventListener('DOMContentLoaded', function () {
    const path      = window.location.pathname;
    const isManager = path.includes('/manager') && !path.includes('update_') && !path.includes('get_ids');
    if (!isManager) return;

    const header   = document.querySelector('.dashboard-header');
    if (!header) return;

    const existing = document.querySelector('.quick-actions');
    if (existing) {
        const expLink     = document.createElement('a');
        expLink.href      = '/dewol/includes/expenses.php';
        expLink.className = 'quick-action-btn';
        expLink.innerHTML = '<i class="fas fa-receipt"></i> Daily Expenses';
        existing.appendChild(expLink);
        return;
    }

    const div = document.createElement('div');
    div.classList.add('quick-actions');
    div.style.marginTop = '15px';
    div.innerHTML = `<a href="/dewol/includes/expenses.php" class="quick-action-btn"><i class="fas fa-receipt"></i> Daily Expenses</a>`;
    header.after(div);
});

// ===== INJECT EXPENSES LINK IN SUPERADMIN =====
document.addEventListener('DOMContentLoaded', function () {
    const path = window.location.pathname;
    if (!path.includes('/admin/') || path.includes('charts') || path.includes('accounts') ||
        path.includes('managers') || path.includes('customers') || path.includes('birthdays') ||
        path.includes('expenses')) return;

    const existing = document.querySelector('.quick-actions');
    if (existing) {
        const expLink     = document.createElement('a');
        expLink.href      = '/dewol/admin/expenses.php';
        expLink.className = 'quick-action-btn';
        expLink.innerHTML = '<i class="fas fa-receipt"></i> View All Expenses';
        existing.appendChild(expLink);
    }
});

// ===== INJECT RATINGS LINK IN SUPERADMIN =====
document.addEventListener('DOMContentLoaded', function () {
    const path = window.location.pathname;
    if (!path.includes('/admin/') || path.includes('charts') || path.includes('accounts') ||
        path.includes('managers') || path.includes('customers') || path.includes('birthdays') ||
        path.includes('expenses') || path.includes('ratings')) return;

    const existing = document.querySelector('.quick-actions');
    if (existing) {
        const ratingLink     = document.createElement('a');
        ratingLink.href      = '/dewol/admin/ratings.php';
        ratingLink.className = 'quick-action-btn';
        ratingLink.innerHTML = '<i class="fas fa-star"></i> Customer Ratings';
        existing.appendChild(ratingLink);
    }
});

// ===== STAR RATING LABELS =====
document.addEventListener('DOMContentLoaded', function () {
    const labels  = { 1: '⭐ Poor', 2: '⭐⭐ Fair', 3: '⭐⭐⭐ Good', 4: '⭐⭐⭐⭐ Very Good', 5: '⭐⭐⭐⭐⭐ Excellent!' };
    const stars   = document.querySelectorAll('.star-rating input');
    const labelEl = document.getElementById('ratingLabel');
    if (!stars.length || !labelEl) return;

    stars.forEach(star => {
        star.addEventListener('change', function () {
            labelEl.textContent = labels[this.value] || '';
            labelEl.style.color = this.value >= 4 ? 'var(--primary)' : this.value >= 3 ? '#ffc107' : '#dc3545';
        });
    });
});

// ===== DASHBOARD SIDEBAR =====
(function () {
    window.toggleSidebar = function () {
        const sidebar = document.getElementById('dashboardSidebar');
        const main    = document.getElementById('dashboardMain');
        const icon    = document.getElementById('sidebarToggleIcon');
        if (!sidebar) return;
        sidebar.classList.toggle('collapsed');
        if (main) main.classList.toggle('expanded');
        if (sidebar.classList.contains('collapsed')) {
            if (icon) { icon.classList.remove('fa-chevron-left'); icon.classList.add('fa-chevron-right'); }
            localStorage.setItem('sidebar_collapsed', 'true');
        } else {
            if (icon) { icon.classList.remove('fa-chevron-right'); icon.classList.add('fa-chevron-left'); }
            localStorage.setItem('sidebar_collapsed', 'false');
        }
    };

    window.toggleMobileSidebar = function () {
        const sidebar = document.getElementById('dashboardSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (!sidebar) return;
        sidebar.classList.toggle('mobile-open');
        if (overlay) overlay.classList.toggle('show');
    };

    window.closeSidebar = function () {
        const sidebar = document.getElementById('dashboardSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (sidebar) sidebar.classList.remove('mobile-open');
        if (overlay) overlay.classList.remove('show');
    };

    document.addEventListener('DOMContentLoaded', function () {
        const sidebar = document.getElementById('dashboardSidebar');
        const main    = document.getElementById('dashboardMain');
        const icon    = document.getElementById('sidebarToggleIcon');
        if (!sidebar) return;
        const isCollapsed = localStorage.getItem('sidebar_collapsed') === 'true';
        if (isCollapsed) {
            sidebar.classList.add('collapsed');
            if (main) main.classList.add('expanded');
            if (icon) { icon.classList.remove('fa-chevron-left'); icon.classList.add('fa-chevron-right'); }
        }
    });
})();

// ===== PROFILE PICTURE PREVIEW =====
function previewProfilePic(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview     = document.getElementById('picPreview');
            const placeholder = document.getElementById('picPlaceholder');
            if (preview) {
                preview.src                    = e.target.result;
                preview.style.display          = 'block';
                preview.style.width            = '90px';
                preview.style.height           = '90px';
                preview.style.borderRadius     = '50%';
                preview.style.objectFit        = 'cover';
                preview.style.border           = '3px solid var(--primary)';
            }
            if (placeholder) placeholder.style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// ===== NUMBER COUNTER ANIMATION =====
document.addEventListener('DOMContentLoaded', function () {
    function animateCounter(el) {
        const target   = parseInt(el.getAttribute('data-count'));
        const duration = 2000;
        const step     = target / (duration / 16);
        let   current  = 0;

        const timer = setInterval(() => {
            current += step;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            el.textContent = Math.floor(current).toLocaleString() +
                (el.getAttribute('data-suffix') || '');
        }, 16);
    }

    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.classList.contains('counted')) {
                entry.target.classList.add('counted');
                animateCounter(entry.target);
            }
        });
    }, { threshold: 0.5 });

    document.querySelectorAll('[data-count]').forEach(el => {
        counterObserver.observe(el);
    });
});

// ===== PAGE SCROLL PROGRESS BAR =====
(function () {
    const bar = document.createElement('div');
    bar.id = 'scrollProgressBar';
    bar.style.cssText = `
        position: fixed; top: 0; left: 0; width: 0%; height: 3px;
        background: linear-gradient(90deg, var(--primary), #f5cc5a, var(--primary));
        background-size: 200% 100%; z-index: 999999; transition: width 0.1s ease;
        animation: progressShimmer 2s linear infinite;
        border-radius: 0 2px 2px 0; box-shadow: 0 0 8px rgba(235,181,29,0.6);
    `;
    document.body.appendChild(bar);

    const style = document.createElement('style');
    style.textContent = `
        @keyframes progressShimmer {
            0%   { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
    `;
    document.head.appendChild(style);

    window.addEventListener('scroll', () => {
        const scrollTop     = window.scrollY;
        const docHeight     = document.documentElement.scrollHeight - window.innerHeight;
        const scrollPercent = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
        bar.style.width     = scrollPercent + '%';
    });
})();

// ===== CONFETTI ON SUCCESS =====
(function () {
    window.dewolConfetti = function () {
        const colors = ['#EBB51D', '#f5cc5a', '#2C2D3B', '#3B444B', '#ffffff'];

        confetti({ particleCount: 80, spread: 70, origin: { x: 0.5, y: 0.6 }, colors, shapes: ['circle', 'square'], scalar: 1.2 });

        setTimeout(() => {
            confetti({ particleCount: 50, angle: 60, spread: 55, origin: { x: 0, y: 0.65 }, colors });
        }, 200);

        setTimeout(() => {
            confetti({ particleCount: 50, angle: 120, spread: 55, origin: { x: 1, y: 0.65 }, colors });
        }, 400);

        setTimeout(() => {
            confetti({ particleCount: 100, spread: 100, origin: { x: 0.5, y: 0 }, colors, gravity: 0.8, scalar: 0.9 });
        }, 600);
    };

    document.addEventListener('DOMContentLoaded', function () {
        const successAlerts = document.querySelectorAll('.alert-success');
        if (successAlerts.length > 0) {
            setTimeout(() => dewolConfetti(), 500);
        }
    });
})();