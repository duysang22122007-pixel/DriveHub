<?php

declare(strict_types=1);

$activeCustomerNav = is_string($activeCustomerNav ?? null) ? $activeCustomerNav : '';
$customerHeaderRole = $_SESSION['user_role'] ?? null;
$customerHeaderName = is_string($_SESSION['user_name'] ?? null) ? trim($_SESSION['user_name']) : '';
$customerHeaderOnHome = ($customerHeaderOnHome ?? false) === true;
$customerHeaderBookingStepTwo = ($customerHeaderBookingStepTwo ?? false) === true;
$customerHeaderHomeUrl = $customerHeaderRole === 'admin'
    ? url('admin')
    : ($customerHeaderRole === 'customer' ? url('customer') : url('services'));
$customerSectionHref = static function (string $section) use (
    $customerHeaderHomeUrl,
    $customerHeaderOnHome,
    $customerHeaderRole
): string {
    if ($customerHeaderOnHome && $customerHeaderRole === 'customer') {
        return '#' . $section;
    }

    return $customerHeaderRole === 'customer'
        ? $customerHeaderHomeUrl . '#' . $section
        : url('services');
};
$customerServicesHref = $customerHeaderBookingStepTwo
    ? url('appointments/create?step=2')
    : ($activeCustomerNav === 'services' ? url('services') : $customerSectionHref('services'));
$customerAppointmentsHref = $customerHeaderRole === 'admin'
    ? url('admin/appointments')
    : ($customerHeaderRole === 'customer' ? url('appointments') : url('login'));
$customerPrimaryHref = $customerHeaderRole === 'admin'
    ? url('admin')
    : ($customerHeaderRole === 'customer' ? url('profile') : url('register'));
$customerPrimaryLabel = $customerHeaderRole === 'admin'
    ? 'Mở quản trị'
    : ($customerHeaderRole === 'customer' ? 'Hồ sơ & Xe của tôi' : 'Đăng ký');
$customerAccountHref = url('profile');
$customerAccountLabel = $customerHeaderName !== ''
    ? $customerHeaderName
    : ($customerHeaderRole === 'admin' ? 'Quản trị viên' : 'Tài khoản');
$customerHeaderGarage = is_array($garage ?? null)
    ? $garage
    : require dirname(__DIR__, 3) . '/config/garage.php';
?>
<div class="customer-topline">
    <div class="customer-header-container customer-topline-inner">
        <span class="customer-topline-note">Chăm sóc xe chuyên nghiệp, đồng hành trên mọi hành trình</span>
        <?php if (is_string($customerHeaderGarage['phone'] ?? null) && $customerHeaderGarage['phone'] !== ''): ?>
            <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $customerHeaderGarage['phone'])) ?>">Hotline: <?= e($customerHeaderGarage['phone']) ?></a>
        <?php else: ?>
            <span>Trung tâm chăm sóc và sửa chữa ô tô</span>
        <?php endif; ?>
    </div>
</div>
<header class="customer-site-header">
    <div class="customer-header-container customer-header-inner">
        <a class="customer-brand" href="<?= e($customerHeaderHomeUrl) ?>" aria-label="AutoCare Hub - Trang chủ">
            <span class="customer-brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"><path d="M3 13.5h18l-1.6-5a2 2 0 0 0-1.9-1.4H6.5a2 2 0 0 0-1.9 1.4L3 13.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M4 13.5v4a1.5 1.5 0 0 0 1.5 1.5H7m13-5.5v4a1.5 1.5 0 0 1-1.5 1.5H17M3 15h2m14 0h2m-13-8 1 4m7-4-1 4m-5 5h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            </span>
            <span>AutoCare Hub</span>
        </a>
        <input class="customer-menu-toggle" type="checkbox" id="customer-menu-toggle" aria-label="Bật hoặc tắt menu">
        <label class="customer-menu-label" for="customer-menu-toggle" aria-label="Mở menu">☰</label>
        <nav class="customer-header-nav" aria-label="Điều hướng chính">
            <a href="<?= e($customerSectionHref('home')) ?>"<?= $activeCustomerNav === 'home' ? ' aria-current="page"' : '' ?>>Trang chủ</a>
            <a href="<?= e($customerServicesHref) ?>"<?= $activeCustomerNav === 'services' ? ' aria-current="page"' : '' ?>>Dịch vụ</a>
            <a href="<?= e($customerSectionHref('process')) ?>">Quy trình</a>
            <a href="<?= e(url('about')) ?>">Giới thiệu</a>
            <a href="<?= e(url('faq')) ?>"<?= $activeCustomerNav === 'faq' ? ' aria-current="page"' : '' ?>>Câu hỏi thường gặp</a>
            <a href="<?= e($customerSectionHref('contact')) ?>">Liên hệ</a>
            <?php if ($customerHeaderRole === 'customer' || $customerHeaderRole === 'admin'): ?>
                <a href="<?= e($customerAppointmentsHref) ?>"<?= $activeCustomerNav === 'appointments' ? ' aria-current="page"' : '' ?>><?= $customerHeaderRole === 'admin' ? 'Quản lý lịch' : 'Lịch hẹn' ?></a>
            <?php endif; ?>
            <?php if ($customerHeaderRole === 'customer'): ?>
                <a href="<?= e(url('repairs')) ?>"<?= $activeCustomerNav === 'repairs' ? ' aria-current="page"' : '' ?>>Tiến độ</a>
                <a href="<?= e(url('invoices')) ?>"<?= $activeCustomerNav === 'invoices' ? ' aria-current="page"' : '' ?>>Hóa đơn</a>
            <?php endif; ?>
            <div class="customer-header-actions">
                <a class="customer-nav-primary" href="<?= e($customerPrimaryHref) ?>"<?= ($customerHeaderRole === 'customer' && in_array($activeCustomerNav, ['vehicles', 'account'], true)) ? ' aria-current="page"' : '' ?>><?= e($customerPrimaryLabel) ?></a>
                <?php if ($customerHeaderRole === 'admin'): ?>
                    <a class="customer-nav-account" href="<?= e($customerAccountHref) ?>"<?= $activeCustomerNav === 'account' ? ' aria-current="page"' : '' ?>><?= e($customerAccountLabel) ?></a>
                <?php endif; ?>
                <?php if ($customerHeaderRole === 'customer' || $customerHeaderRole === 'admin'): ?>
                    <form class="customer-logout-form" method="post" action="<?= e(url('logout')) ?>">
                        <?= csrf_field() ?>
                        <button class="customer-header-link customer-nav-logout" type="submit">Đăng xuất</button>
                    </form>
                <?php else: ?>
                    <a class="customer-nav-account" href="<?= e(url('login')) ?>">Đăng nhập</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
<?php if ($customerHeaderRole === 'customer'): ?>
    <div id="customer-status-banner" hidden style="background:#ecfdf3;border-bottom:1px solid #abefc6;color:#067647;padding:10px 0;font-size:.9rem;">
        <div class="customer-header-container" id="customer-status-banner-list" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;"></div>
    </div>
    <script>
        (function () {
            var updatesUrl = <?= json_encode(url('appointments/confirmed-updates'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            var appointmentsUrl = <?= json_encode(url('appointments'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            var appointmentsPath = new URL(appointmentsUrl, window.location.href).pathname.replace(/\/$/, '');
            var appointmentBaseUrl = appointmentsUrl.replace(/\/$/, '') + '/';
            var bannerEl = document.getElementById('customer-status-banner');
            var bannerListEl = document.getElementById('customer-status-banner-list');
            var knownIds = null;
            var knownStatuses = null;
            var displayedNotificationIds = null;
            var bannerHideTimer = null;

            function renderNotifications(items) {
                if (!bannerEl || !bannerListEl) {
                    return;
                }
                if (!Array.isArray(items) || items.length === 0) {
                    if (bannerHideTimer !== null) {
                        window.clearTimeout(bannerHideTimer);
                        bannerHideTimer = null;
                    }
                    displayedNotificationIds = null;
                    bannerEl.hidden = true;
                    bannerListEl.innerHTML = '';
                    return;
                }

                var notificationIds = items.map(function (item) {
                    return String(item.id);
                }).join(',');
                if (notificationIds === displayedNotificationIds) {
                    return;
                }
                displayedNotificationIds = notificationIds;

                var first = items[0];
                bannerListEl.innerHTML = '';

                var textWrap = document.createElement('div');
                var strong = document.createElement('strong');
                strong.textContent = String(first.title || 'Lịch hẹn của bạn đã được cập nhật.');
                textWrap.appendChild(strong);
                if (items.length > 1) {
                    var extra = document.createElement('span');
                    extra.style.marginLeft = '8px';
                    extra.textContent = '(+' + (items.length - 1) + ' thông báo mới)';
                    textWrap.appendChild(extra);
                }

                var link = document.createElement('a');
                link.href = appointmentBaseUrl + encodeURIComponent(String(first.appointment_id));
                link.textContent = 'Xem chi tiết lịch hẹn →';
                link.style.fontWeight = '700';
                link.style.color = '#067647';
                link.style.textDecoration = 'underline';

                bannerListEl.appendChild(textWrap);
                bannerListEl.appendChild(link);
                bannerEl.hidden = false;
                if (bannerHideTimer !== null) {
                    window.clearTimeout(bannerHideTimer);
                }
                bannerHideTimer = window.setTimeout(function () {
                    bannerEl.hidden = true;
                    bannerHideTimer = null;
                }, 5000);
            }

            async function checkForConfirmedAppointments() {
                var nextDelay = 5000;
                try {
                    var response = await fetch(updatesUrl, {
                        cache: 'no-store',
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json' }
                    });
                    if (!response.ok) {
                        throw new Error('Không thể kiểm tra trạng thái lịch hẹn (' + response.status + ').');
                    }

                    var payload = await response.json();
                    if (!Array.isArray(payload.appointment_ids)
                        || !payload.appointment_ids.every(function (id) {
                            return Number.isSafeInteger(id) && id > 0;
                        })) {
                        throw new Error('Dữ liệu trạng thái lịch hẹn không hợp lệ.');
                    }

                    renderNotifications(payload.notifications);

                    var statusMap = payload.appointment_statuses && typeof payload.appointment_statuses === 'object'
                        ? payload.appointment_statuses
                        : null;
                    var currentPath = window.location.pathname.replace(/\/$/, '');
                    var onAppointmentsList = currentPath === appointmentsPath;
                    if (statusMap !== null) {
                        var serializedStatuses = JSON.stringify(statusMap);
                        if (knownStatuses === null) {
                            knownStatuses = serializedStatuses;
                        } else if (knownStatuses !== serializedStatuses) {
                            knownStatuses = serializedStatuses;
                            if (onAppointmentsList) {
                                window.location.reload();
                                return;
                            }
                        }
                    }

                    var currentIds = new Set(payload.appointment_ids.map(String));
                    if (knownIds === null) {
                        knownIds = currentIds;
                    } else {
                        var newlyConfirmedId = Array.from(currentIds).find(function (id) {
                            return !knownIds.has(id);
                        });
                        knownIds = currentIds;

                        if (newlyConfirmedId !== undefined) {
                            var targetPath = appointmentsPath + '/' + newlyConfirmedId;
                            if (window.location.pathname.replace(/\/$/, '') === targetPath) {
                                window.location.reload();
                            } else {
                                window.location.assign(appointmentBaseUrl + encodeURIComponent(newlyConfirmedId));
                            }
                            return;
                        }
                    }
                } catch (error) {
                    console.error('Lỗi theo dõi trạng thái xác nhận lịch hẹn:', error);
                    nextDelay = 15000;
                }

                window.setTimeout(checkForConfirmedAppointments, nextDelay);
            }

            checkForConfirmedAppointments();
        }());
    </script>
<?php endif; ?>
