<?php

declare(strict_types=1);

$selectedVehicle = null;
foreach ($vehicles as $vehicle) {
    if ((int) $vehicle['id'] === (int) $selectedVehicleId) {
        $selectedVehicle = $vehicle;
        break;
    }
}
$resolveVehicleImage = static function (array $vehicle): string {
    $path = $vehicle['image_path'] ?? null;
    if (is_string($path) && $path !== '' && !str_contains($path, '..') && !str_contains($path, '\\')) {
        $publicRoot = dirname(__DIR__, 3) . '/public/';
        $allowedPrefix = 'assets/uploads/vehicles/';
        $name = str_starts_with($path, $allowedPrefix) ? substr($path, strlen($allowedPrefix)) : '';
        if (str_starts_with($path, $allowedPrefix) && preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $name) === 1 && is_file($publicRoot . $path)) {
            return url($path);
        }
        if (str_starts_with($path, 'assets/images/') && is_file($publicRoot . $path)) {
            return url($path);
        }
    }
    $catalog = $vehicle['catalog_image'] ?? null;
    if (is_string($catalog) && $catalog !== '' && !str_contains($catalog, '..') && !str_contains($catalog, '\\') && str_starts_with($catalog, 'assets/images/') && is_file(dirname(__DIR__, 3) . '/public/' . $catalog)) {
        return url($catalog);
    }
    return url('assets/images/vehicle-placeholder.svg');
};
$totalUnreadMessages = array_sum($unreadMessagesByVehicle);
$totalUnreadUpdates = array_sum($unreadUpdatesByVehicle);
$vehicleFormOld = is_array($vehicleFormOld ?? null) ? $vehicleFormOld : [];
$vehicleFormErrors = is_array($vehicleFormErrors ?? null) ? $vehicleFormErrors : [];
$profileErrors = is_array($profileErrors ?? null) ? $profileErrors : [];
$passwordErrors = is_array($passwordErrors ?? null) ? $passwordErrors : [];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Hồ sơ &amp; Xe của tôi | AutoCare Hub</title>
    <link rel="stylesheet" href="<?= e(url('assets/customer-header.css')) ?>">
    <style>
        :root{font-family:Inter,Arial,sans-serif;color:#172b3b;background:#f4f7fb;color-scheme:light}*{box-sizing:border-box}body{margin:0}a{color:#2563eb;text-decoration:none}
        main,footer{width:min(1200px,calc(100% - 36px));margin:0 auto}main{padding:34px 0 58px}.hero{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;margin-bottom:22px}.eyebrow{color:#2563eb;font-size:.76rem;font-weight:800;letter-spacing:.13em;text-transform:uppercase}.hero h1{margin:7px 0;color:#123b5d;font-size:clamp(1.9rem,4vw,2.7rem);letter-spacing:-.04em}.hero p,.muted{margin:0;color:#667788;line-height:1.6}.quick-stats{display:flex;flex-wrap:wrap;gap:8px}.pill,.status{display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border:1px solid #dce5ee;border-radius:999px;background:#fff;color:#34495e;font-size:.8rem;font-weight:750}.pill.alert{border-color:#fed7aa;background:#fff7ed;color:#9a3412}
        .notice{margin:13px 0;padding:12px 15px;border-radius:10px;background:#ecfdf3;color:#067647;line-height:1.5}.notice.error{background:#fff0ef;color:#b42318}.section{margin-top:22px;padding:22px;border:1px solid #e3eaf1;border-radius:16px;background:#fff;box-shadow:0 8px 24px #123b5d08}.section-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin-bottom:16px}.section h2{margin:0;color:#123b5d;font-size:1.18rem}.section-head p{margin:5px 0 0;color:#667788;line-height:1.55}.button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:40px;padding:0 14px;border:1px solid transparent;border-radius:9px;background:#2563eb;color:#fff;font:inherit;font-weight:750;cursor:pointer}.button:hover{background:#1d4ed8}.button.secondary{background:#e8eef5;color:#123b5d}.button.secondary:hover{background:#dce7f1}.button.danger{background:#fff0ef;color:#b42318}.button.small{min-height:34px;padding:0 11px;font-size:.84rem}
        .profile-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.form-card{padding:18px;border:1px solid #e6edf3;border-radius:12px;background:#fbfdff}.form-card h3{margin:0 0 4px;color:#123b5d;font-size:1rem}.form-card>p{margin:0 0 12px;color:#667788;font-size:.87rem}.field-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.field{display:grid;gap:6px}.field.full{grid-column:1/-1}.field label{color:#29445b;font-size:.86rem;font-weight:700}.field input,.field select,.field textarea{width:100%;min-height:42px;padding:9px 11px;border:1px solid #cbd6e1;border-radius:8px;background:#fff;color:#172b3b;font:inherit}.field textarea{min-height:92px;resize:vertical;line-height:1.5}.field-error{margin:0;color:#b42318;font-size:.8rem}.form-actions{display:flex;flex-wrap:wrap;gap:9px;margin-top:14px}.vehicle-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}.vehicle-card{display:flex;flex-direction:column;gap:10px;padding:16px;border:1px solid #dfe7ef;border-radius:13px;background:#fff}.vehicle-card.is-selected{border-color:#2563eb;box-shadow:0 0 0 2px #2563eb18;background:#f7faff}.vehicle-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:8px}.vehicle-card h3{margin:0;color:#123b5d;font-size:1rem}.plate{display:inline-block;margin-top:7px;padding:4px 8px;border:1px solid #cbd6e1;border-radius:6px;color:#34495e;font-size:.8rem;font-weight:850;letter-spacing:.05em}.vehicle-facts{display:flex;flex-wrap:wrap;gap:6px 12px;color:#667788;font-size:.82rem}.vehicle-card .button{width:100%;margin-top:auto}.status.received,.status.in_progress,.status.diagnosing,.status.waiting_parts,.status.quality_check{background:#eff6ff;color:#1d4ed8}.status.completed{background:#ecfdf3;color:#067647}.status.cancelled{background:#fff0ef;color:#b42318}.empty{padding:22px;border:1px dashed #cbd6e1;border-radius:12px;color:#667788;text-align:center}.selected-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:18px}.selected-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:14px 0}.fact{padding:11px;border-radius:9px;background:#f5f8fb}.fact span{display:block;color:#667788;font-size:.76rem}.fact strong{display:block;margin-top:3px;color:#123b5d;overflow-wrap:anywhere}.vehicle-actions{display:flex;flex-wrap:wrap;gap:8px}
        .ticket-list{display:grid;gap:14px}.ticket{padding:15px;border:1px solid #e4ebf2;border-radius:12px;background:#fff}.ticket-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px}.ticket-head h3{margin:0;color:#123b5d;font-size:.98rem}.ticket-meta{margin-top:5px;color:#667788;font-size:.8rem}.timeline{display:grid;gap:0;margin:13px 0 0;padding:0;list-style:none}.timeline li{position:relative;padding:0 0 15px 23px;border-left:2px solid #dbe7f3;color:#475569;font-size:.86rem}.timeline li:last-child{padding-bottom:0;border-left-color:transparent}.timeline li:before{position:absolute;top:2px;left:-6px;width:10px;height:10px;border:2px solid #fff;border-radius:50%;background:#2563eb;box-shadow:0 0 0 1px #93c5fd;content:""}.timeline time{display:block;color:#667788;font-size:.76rem}.timeline strong{display:block;margin-top:2px;color:#123b5d}.timeline p{margin:3px 0 0;white-space:pre-line}.ticket-note{margin-top:12px;padding:11px;border-radius:9px;background:#f5f8fb;color:#475569;font-size:.84rem;line-height:1.5}.ticket-footer{display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;margin-top:12px;padding-top:10px;border-top:1px solid #edf1f5;color:#475569;font-size:.84rem}
        .message-list{display:grid;gap:10px;max-height:430px;overflow:auto;padding-right:3px}.message{max-width:92%;padding:11px 13px;border:1px solid #dce5ee;border-radius:12px;background:#f7f9fc}.message.from-customer{justify-self:end;border-color:#bfdbfe;background:#eff6ff}.message-meta{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;color:#667788;font-size:.74rem}.message-meta strong{color:#123b5d}.message p{margin:7px 0 0;color:#253f55;white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.5}.message-compose{margin-top:14px;padding-top:14px;border-top:1px solid #edf1f5}.message-compose .button{margin-top:8px}.footer{padding:18px 0 26px;border-top:1px solid #e3eaf1;color:#748395;font-size:.84rem}
        @media(max-width:900px){.vehicle-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.selected-grid{grid-template-columns:1fr}}
        @media(max-width:640px){main,footer{width:calc(100% - 28px)}main{padding-top:24px}.hero,.section-head{align-items:flex-start;flex-direction:column}.section{padding:16px}.profile-grid,.vehicle-grid,.field-grid,.selected-facts{grid-template-columns:1fr}.field.full{grid-column:auto}.vehicle-card .button{width:100%}.form-actions .button{flex:1}.message{max-width:100%}}
    </style>
    <style id="vehicle-image-styles">
        #vehicle-form .vehicle-image-field{grid-column:1/-1;display:grid;gap:10px;margin-top:4px}
        .vehicle-image-label{color:#29445b;font-size:.86rem;font-weight:700}
        .vehicle-upload{display:grid;grid-template-columns:minmax(0,320px) minmax(0,1fr);gap:18px;align-items:start;padding:16px;border:1.5px dashed #cbd6e1;border-radius:14px;background:#FAF9F6;transition:border-color .15s ease,background .15s ease}
        .vehicle-upload.is-dragover{border-color:#C88955;background:#F0ECE4}
        .vehicle-upload-preview{position:relative;display:grid;place-items:center;width:100%;max-width:480px;aspect-ratio:4/3;overflow:hidden;border:1px solid #e3eaf1;border-radius:12px;background:#F0ECE4}
        .vehicle-upload-preview img{display:block;width:100%;height:100%;object-fit:contain;background:#F0ECE4}
        .vehicle-upload-badge{position:absolute;top:10px;left:10px;padding:4px 9px;border-radius:999px;background:#20313B;color:#FAF9F6;font-size:.72rem;font-weight:800;letter-spacing:.02em}
        .vehicle-upload-body{display:grid;gap:10px;min-width:0}
        .vehicle-image-tabs{display:flex;flex-wrap:wrap;gap:7px}
        .vehicle-image-tab{flex:0 0 auto;min-height:34px;padding:0 12px;border:1px solid #d5dee7;border-radius:999px;background:#FAF9F6;color:#20313B;font:inherit;font-size:.82rem;font-weight:750;cursor:pointer;transition:background .15s ease,border-color .15s ease,color .15s ease}
        .vehicle-image-tab:hover{border-color:#C88955;color:#C88955}
        .vehicle-image-tab.is-active{background:#20313B;border-color:#20313B;color:#FAF9F6}
        .vehicle-image-panels{display:grid;gap:6px}
        .vehicle-image-panels [hidden]{display:none}
        .vehicle-image-panels label{color:#29445b;font-size:.82rem;font-weight:700}
        .vehicle-upload-title{margin:0;color:#20313B;font-size:.92rem;font-weight:800}
        .vehicle-upload-copy{margin:0;color:#667788;font-size:.83rem;line-height:1.55}
        .vehicle-upload-actions{display:flex;flex-wrap:wrap;gap:8px}
        .vehicle-upload-input{position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}
        .vehicle-image-url{width:100%;min-height:42px;padding:9px 11px;border:1px solid #cbd6e1;border-radius:8px;background:#fff;color:#172b3b;font:inherit}
        .vehicle-upload-footer{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
        .vehicle-image-remove{min-height:34px;padding:0 12px;border:1px solid #C88955;border-radius:8px;background:#F0ECE4;color:#20313B;font:inherit;font-size:.82rem;font-weight:750;cursor:pointer}
        .vehicle-image-remove:hover{background:#C88955;color:#FAF9F6}
        .vehicle-image-status{font-size:.8rem;color:#667788}
        .vehicle-image-status.is-error{color:#b42318}
        .vehicle-image-status.is-success{color:#067647}
        .vehicle-upload-note{margin:0;color:#748395;font-size:.78rem}
        .vehicle-upload-hint{margin:0;padding:9px 12px;border:1px dashed #C88955;border-radius:8px;background:#F0ECE4;color:#20313B;font-size:.8rem;font-weight:700}
        .vehicle-card-media{aspect-ratio:16/9;overflow:hidden;border:1px solid #e3eaf1;border-radius:12px;background:#F0ECE4}
        .vehicle-card-media img{display:block;width:100%;height:100%;object-fit:cover}
        .selected-visual{width:100%;max-width:960px;aspect-ratio:16/9;overflow:hidden;margin:0 auto 16px;border:1px solid #e3eaf1;border-radius:14px;background:#F0ECE4}
        .selected-visual img{display:block;width:100%;height:100%;object-fit:cover}
        @media(max-width:900px){
            .vehicle-upload{grid-template-columns:1fr}
            .vehicle-upload-preview{max-width:none}
        }
        @media(max-width:640px){
            .vehicle-upload{padding:13px;gap:13px}
            .vehicle-image-tab{flex:1 1 auto}
            .vehicle-image-remove,.vehicle-upload-actions .button{width:100%}
            .selected-visual{border-radius:12px}
        }
    </style>
</head>
<body>
<?php
$activeCustomerNav = 'account';
require __DIR__ . '/../partials/customer-header.php';
?>
<main>
    <header class="hero">
        <div>
            <span class="eyebrow">Tài khoản khách hàng</span>
            <h1>Hồ sơ &amp; Xe của tôi</h1>
            <p>Quản lý thông tin, phương tiện, tiến trình sửa chữa và trao đổi với gara.</p>
        </div>
        <div class="quick-stats" aria-label="Thông báo tài khoản">
            <span class="pill"><?= count($vehicles) ?> xe</span>
            <?php if ($totalUnreadMessages > 0): ?><span class="pill alert"><?= $totalUnreadMessages ?> tin nhắn chưa đọc</span><?php endif; ?>
            <?php if ($totalUnreadUpdates > 0): ?><span class="pill alert"><?= $totalUnreadUpdates ?> cập nhật tiến trình mới</span><?php endif; ?>
        </div>
    </header>

    <?php if (is_string($success) && $success !== ''): ?><div class="notice" role="status"><?= e($success) ?></div><?php endif; ?>
    <?php if (is_string($error) && $error !== ''): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?>

    <section class="section" id="profile">
        <div class="section-head">
            <div><h2>Thông tin cá nhân</h2><p>Cập nhật thông tin liên hệ và bảo mật tài khoản của bạn.</p></div>
        </div>
        <div class="profile-grid">
            <form class="form-card" method="post" action="<?= e(url('profile')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="active_vehicle_id" value="<?= e((int) ($selectedVehicleId ?? 0)) ?>">
                <h3>Thông tin liên hệ</h3>
                <p>Thông tin này được dùng để gara liên hệ về lịch và phương tiện.</p>
                <div class="field-grid">
                    <div class="field full">
                        <label for="profile-full-name">Họ và tên</label>
                        <input id="profile-full-name" name="full_name" type="text" maxlength="100" required autocomplete="name" value="<?= e((string) ($user['full_name'] ?? '')) ?>">
                        <?php if (isset($profileErrors['full_name'])): ?><p class="field-error"><?= e($profileErrors['full_name']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="profile-email">Email</label>
                        <input id="profile-email" name="email" type="email" maxlength="150" required autocomplete="email" value="<?= e((string) ($user['email'] ?? '')) ?>">
                        <?php if (isset($profileErrors['email'])): ?><p class="field-error"><?= e($profileErrors['email']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="profile-phone">Số điện thoại</label>
                        <input id="profile-phone" name="phone" type="tel" maxlength="20" required autocomplete="tel" value="<?= e((string) ($user['phone'] ?? '')) ?>">
                        <?php if (isset($profileErrors['phone'])): ?><p class="field-error"><?= e($profileErrors['phone']) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="form-actions"><button class="button" type="submit">Lưu thông tin</button></div>
            </form>

            <form class="form-card" id="change-password" method="post" action="<?= e(url('profile/change-password')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="active_vehicle_id" value="<?= e((int) ($selectedVehicleId ?? 0)) ?>">
                <h3>Đổi mật khẩu</h3>
                <p>Dùng mật khẩu mới có tối thiểu 8 ký tự.</p>
                <div class="field-grid">
                    <div class="field full">
                        <label for="current-password">Mật khẩu hiện tại</label>
                        <input id="current-password" name="current_password" type="password" autocomplete="current-password" required>
                        <?php if (isset($passwordErrors['current_password'])): ?><p class="field-error"><?= e($passwordErrors['current_password']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="new-password">Mật khẩu mới</label>
                        <input id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                        <?php if (isset($passwordErrors['new_password'])): ?><p class="field-error"><?= e($passwordErrors['new_password']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="confirm-password">Nhập lại mật khẩu mới</label>
                        <input id="confirm-password" name="new_password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                        <?php if (isset($passwordErrors['new_password_confirmation'])): ?><p class="field-error"><?= e($passwordErrors['new_password_confirmation']) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="form-actions"><button class="button secondary" type="submit">Cập nhật mật khẩu</button></div>
            </form>
        </div>
    </section>

    <section class="section" id="vehicles">
        <div class="section-head">
            <div><h2>Xe của tôi</h2><p>Mỗi xe có hồ sơ tiến trình và hộp thư trao đổi riêng với gara.</p></div>
            <a class="button" href="<?= e(url('profile?add_vehicle=1#vehicle-form')) ?>">+ Thêm xe</a>
        </div>
                <?php if ($vehicles === []): ?>
            <div class="empty">
                <strong>Bạn chưa có phương tiện nào.</strong>
                <p>Thêm xe để bắt đầu theo dõi thông tin, hình ảnh và tiến trình sửa chữa tại AutoCare Hub.</p>
                <div style="margin-top:14px"><a class="button" href="<?= e(url('profile?add_vehicle=1#vehicle-form')) ?>">+ Đăng ký xe ngay</a></div>
            </div>
        <?php else: ?>
            <div class="vehicle-grid" aria-label="Danh sách xe của tôi">
                <?php foreach ($vehicles as $vehicle): ?>
                    <?php
                    $vehicleId = (int) $vehicle['id'];
                    $activeTicket = $activeTicketByVehicle[$vehicleId] ?? null;
                    $vehicleStatus = is_array($activeTicket) ? (string) $activeTicket['status'] : '';
                    $statusLabel = $vehicleStatus !== ''
                        ? ($ticketStatuses[$vehicleStatus] ?? $vehicleStatus)
                        : 'Chưa có phiếu sửa chữa';
                    $unreadMessages = (int) ($unreadMessagesByVehicle[$vehicleId] ?? 0);
                    $unreadUpdates = (int) ($unreadUpdatesByVehicle[$vehicleId] ?? 0);
                    ?>
                                        <article class="vehicle-card <?= $vehicleId === (int) $selectedVehicleId ? 'is-selected' : '' ?>">
                        <div class="vehicle-card-media">
                            <img src="<?= e($resolveVehicleImage($vehicle)) ?>" alt="Ảnh phương tiện <?= e($vehicle['brand_name']) ?> <?= e($vehicle['model']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= e(url('assets/images/vehicle-placeholder.svg')) ?>';">
                        </div>
                        <div class="vehicle-card-body">
                            <div class="vehicle-card-head">
                                <div>
                                    <h3><?= e($vehicle['brand_name']) ?> <?= e($vehicle['model']) ?></h3>
                                    <span class="plate"><?= e($vehicle['license_plate']) ?></span>
                                </div>
                            </div>
                            <div class="vehicle-facts">
                                <span><?= e($vehicle['manufacture_year'] ?: 'Chưa có năm sản xuất') ?></span>
                                <span><?= e($vehicle['color'] ?: 'Chưa có màu xe') ?></span>
                                <span><?= e(number_format((int) $vehicle['current_mileage'], 0, ',', '.')) ?> km</span>
                            </div>
                            <span class="status <?= e($vehicleStatus) ?>"><?= e($statusLabel) ?></span>
                            <?php if ($unreadMessages > 0 || $unreadUpdates > 0): ?>
                                <div class="vehicle-facts">
                                    <?php if ($unreadMessages > 0): ?><span class="pill alert"><?= $unreadMessages ?> tin nhắn mới</span><?php endif; ?>
                                    <?php if ($unreadUpdates > 0): ?><span class="pill alert"><?= $unreadUpdates ?> cập nhật mới</span><?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <a class="button secondary" href="<?= e(url('profile?vehicle_id=' . $vehicleId . '#selected-vehicle')) ?>">Xem xe &amp; tiến trình</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($vehicleFormMode !== ''): ?>
        <?php
        $editingVehicle = $vehicleFormMode === 'edit' && $vehicleFormId !== null;
        $vehicleFormAction = $editingVehicle
            ? 'vehicles/' . (int) $vehicleFormId . '/update'
            : 'vehicles';
        ?>
        <section class="section" id="vehicle-form">
            <div class="section-head">
                <div><h2><?= $editingVehicle ? 'Cập nhật xe' : 'Đăng ký xe mới' ?></h2><p>Thông tin được lưu vào hồ sơ xe của bạn.</p></div>
            </div>
            <form class="form-card" method="post" enctype="multipart/form-data" action="<?= e(url($vehicleFormAction)) ?>" id="vehicle-main-form">
                <?= csrf_field() ?>
                <div class="field-grid">
                    <div class="field">
                        <label for="vehicle-brand">Hãng xe</label>
                        <select id="vehicle-brand" name="brand_id" required>
                            <option value="">-- Chọn hãng xe --</option>
                            <?php foreach ($brands as $brand): ?>
                                <option value="<?= (int) $brand['id'] ?>" <?= (string) ($vehicleFormOld['brand_id'] ?? '') === (string) $brand['id'] ? 'selected' : '' ?>><?= e($brand['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($vehicleFormErrors['brand_id'])): ?><p class="field-error"><?= e($vehicleFormErrors['brand_id']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="vehicle-model"><?= $editingVehicle ? 'Dòng xe' : 'Chọn dòng xe' ?></label>
                        <?php if ($editingVehicle): ?>
                            <input id="vehicle-model" name="model" maxlength="100" required value="<?= e($vehicleFormOld['model'] ?? '') ?>">
                        <?php else: ?>
                            <input id="vehicle-model-search" type="search" maxlength="100" placeholder="Tìm dòng xe" aria-label="Tìm dòng xe" disabled>
                            <select id="vehicle-model" name="model_id" required disabled>
                                <option value="">-- Chọn hãng xe trước --</option>
                            </select>
                            <p id="vehicle-model-load-error" class="field-error" role="status" hidden></p>
                        <?php endif; ?>
                        <?php if (isset($vehicleFormErrors['model'])): ?><p class="field-error"><?= e($vehicleFormErrors['model']) ?></p><?php endif; ?>
                        <?php if (isset($vehicleFormErrors['model_id'])): ?><p class="field-error"><?= e($vehicleFormErrors['model_id']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="vehicle-plate">Biển số</label>
                        <input id="vehicle-plate" name="license_plate" maxlength="20" required value="<?= e($vehicleFormOld['license_plate'] ?? '') ?>">
                        <?php if (isset($vehicleFormErrors['license_plate'])): ?><p class="field-error"><?= e($vehicleFormErrors['license_plate']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="vehicle-year">Năm sản xuất</label>
                        <input id="vehicle-year" name="manufacture_year" type="number" min="1901" max="<?= (int) date('Y') + 1 ?>" value="<?= e($vehicleFormOld['manufacture_year'] ?? '') ?>">
                        <?php if (isset($vehicleFormErrors['manufacture_year'])): ?><p class="field-error"><?= e($vehicleFormErrors['manufacture_year']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="vehicle-color">Màu xe</label>
                        <input id="vehicle-color" name="color" maxlength="50" value="<?= e($vehicleFormOld['color'] ?? '') ?>">
                        <?php if (isset($vehicleFormErrors['color'])): ?><p class="field-error"><?= e($vehicleFormErrors['color']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="vehicle-mileage">Số km hiện tại</label>
                        <input id="vehicle-mileage" name="current_mileage" type="number" min="0" max="4294967295" required value="<?= e($vehicleFormOld['current_mileage'] ?? 0) ?>">
                        <?php if (isset($vehicleFormErrors['current_mileage'])): ?><p class="field-error"><?= e($vehicleFormErrors['current_mileage']) ?></p><?php endif; ?>
                    </div>
                </div>
                    <div class="field vehicle-image-field">
                        <span class="vehicle-image-label">Ảnh phương tiện <?= $editingVehicle ? '(tùy chọn khi thay ảnh)' : '(bắt buộc)' ?></span>
                        <?php
                        $hasSavedImage = $editingVehicle
                            && is_string($vehicleFormOld['image_path'] ?? null)
                            && $vehicleFormOld['image_path'] !== '';
                        $formImage = $editingVehicle && isset($vehicleFormOld['id'])
                            ? $resolveVehicleImage($vehicleFormOld)
                            : url('assets/images/vehicle-placeholder.svg');
                        ?>
                        <div class="vehicle-upload" id="vehicle-upload" data-has-image="<?= $hasSavedImage ? '1' : '0' ?>">
                            <div class="vehicle-upload-preview" id="vehicle-image-preview" data-placeholder="<?= e(url('assets/images/vehicle-placeholder.svg')) ?>">
                                <img id="vehicle-image-preview-img" src="<?= e($formImage) ?>" alt="<?= $editingVehicle ? 'Ảnh hiện tại của phương tiện' : 'Ảnh xem trước phương tiện' ?>">
                                <span class="vehicle-upload-badge" id="vehicle-image-badge" hidden>Ảnh mới (chưa lưu)</span>
                            </div>
                            <div class="vehicle-upload-body">
                                <div class="vehicle-image-tabs" role="tablist" aria-label="Cách thêm ảnh phương tiện">
                                    <button type="button" class="vehicle-image-tab is-active" data-image-tab="device" role="tab" aria-selected="true">Thiết bị</button>
                                    <button type="button" class="vehicle-image-tab" data-image-tab="clipboard" role="tab" aria-selected="false">Clipboard</button>
                                    <button type="button" class="vehicle-image-tab" data-image-tab="url" role="tab" aria-selected="false">URL</button>
                                </div>
                                <div class="vehicle-image-panels">
                                    <div data-image-panel="device">
                                        <p class="vehicle-upload-title">Tải ảnh thực tế của xe</p>
                                        <p class="vehicle-upload-copy">Kéo thả ảnh vào khung bên cạnh hoặc chọn từ thiết bị. Ảnh giúp nhận diện phương tiện nhanh hơn trong hồ sơ.</p>
                                        <div class="vehicle-upload-actions">
                                            <label class="button secondary small" for="vehicle-image">Chọn ảnh</label>
                                            <button class="button secondary small" type="button" id="vehicle-image-clear" hidden>Gỡ ảnh đã chọn</button>
                                        </div>
                                    </div>
                                    <div data-image-panel="clipboard" hidden>
                                        <p class="vehicle-upload-title">Dán ảnh từ Clipboard</p>
                                        <p class="vehicle-upload-hint" id="vehicle-image-paste-hint" role="status">Sao chép một ảnh, sau đó nhấn Ctrl + V để dán vào đây.</p>
                                    </div>
                                    <div data-image-panel="url" hidden>
                                        <label for="vehicle-image-url">URL ảnh (HTTPS)</label>
                                        <input class="vehicle-image-url" id="vehicle-image-url" name="image_url" type="url" inputmode="url" maxlength="2048" placeholder="https://..." autocomplete="off">
                                        <p class="vehicle-upload-note">Hệ thống tải ảnh từ URL về máy chủ, kiểm tra và lưu thành tệp nội bộ.</p>
                                    </div>
                                </div>
                                <div class="vehicle-upload-footer">
                                    <button type="button" class="vehicle-image-remove" id="vehicle-image-remove" <?= $hasSavedImage ? '' : 'hidden' ?>>Xóa ảnh hiện tại</button>
                                    <span class="vehicle-image-status" id="vehicle-image-status" role="status" aria-live="polite"></span>
                                </div>
                                <p class="vehicle-upload-note">Định dạng: JPG, JPEG, PNG, WEBP. Dung lượng tối đa 5 MB.</p>
                                <?php if (isset($vehicleFormErrors['image'])): ?><p class="field-error"><?= e($vehicleFormErrors['image']) ?></p><?php endif; ?>
                            </div>
                        </div>
                        <input type="hidden" name="remove_image" id="vehicle-image-remove-flag" value="0">
                        <input class="vehicle-upload-input" id="vehicle-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="button" type="submit"><?= $editingVehicle ? 'Lưu thay đổi' : 'Thêm xe' ?></button>
                    <a class="button secondary" href="<?= e(url('profile' . ($selectedVehicleId !== null ? '?vehicle_id=' . (int) $selectedVehicleId : '') . '#vehicles')) ?>">Hủy</a>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($selectedVehicle !== null): ?>
        <?php
        $selectedId = (int) $selectedVehicle['id'];
        $vehicleTickets = $ticketsByVehicle[$selectedId] ?? [];
        $vehicleUnread = (int) ($unreadMessagesByVehicle[$selectedId] ?? 0);
        ?>
        <section class="section" id="selected-vehicle">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Hồ sơ phương tiện</span>
                    <h2><?= e($selectedVehicle['brand_name']) ?> <?= e($selectedVehicle['model']) ?> · <?= e($selectedVehicle['license_plate']) ?></h2>
                    <p>Thông tin, tiến trình thực tế và trao đổi với gara được gắn với riêng xe này.</p>
                </div>
                <div class="vehicle-actions">
                    <a class="button secondary small" href="<?= e(url('vehicles/' . $selectedId . '/edit')) ?>">Sửa xe</a>
                    <form method="post" action="<?= e(url('vehicles/' . $selectedId . '/delete')) ?>" onsubmit="return confirm('Xóa xe này khỏi tài khoản? Xe đã có lịch hẹn sẽ không thể xóa.');">
                        <?= csrf_field() ?><button class="button danger small" type="submit">Xóa xe</button>
                    </form>
                </div>
            </div>
            <div class="selected-visual">
                <img src="<?= e($resolveVehicleImage($selectedVehicle)) ?>" alt="Ảnh phương tiện <?= e($selectedVehicle['brand_name']) ?> <?= e($selectedVehicle['model']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= e(url('assets/images/vehicle-placeholder.svg')) ?>';">
            </div>
            <div class="selected-facts">
                <div class="fact"><span>Hãng xe</span><strong><?= e($selectedVehicle['brand_name']) ?></strong></div>
                <div class="fact"><span>Dòng xe</span><strong><?= e($selectedVehicle['model']) ?></strong></div>
                <div class="fact"><span>Biển số</span><strong><?= e($selectedVehicle['license_plate']) ?></strong></div>
                <div class="fact"><span>Năm sản xuất</span><strong><?= e($selectedVehicle['manufacture_year'] ?: 'Chưa cập nhật') ?></strong></div>
                <div class="fact"><span>Màu sắc</span><strong><?= e($selectedVehicle['color'] ?: 'Chưa cập nhật') ?></strong></div>
                <div class="fact"><span>Số km hiện tại</span><strong><?= e(number_format((int) $selectedVehicle['current_mileage'], 0, ',', '.')) ?> km</strong></div>
            </div>
        </section>

        <div class="selected-grid">
            <section class="section" id="vehicle-progress">
                <div class="section-head"><div><h2>Tiến trình sửa chữa &amp; bảo dưỡng</h2><p>Chỉ hiển thị mốc thời gian và trạng thái đã được ghi nhận trong hệ thống.</p></div></div>
                <?php if ($vehicleTickets === []): ?>
                    <div class="empty">Xe chưa có phiếu sửa chữa hoặc bảo dưỡng được gara tiếp nhận.</div>
                <?php else: ?>
                    <div class="ticket-list">
                        <?php foreach ($vehicleTickets as $ticket): ?>
                            <?php
                            $ticketStatus = (string) $ticket['status'];
                            $ticketLogs = is_array($ticket['histories'] ?? null) ? array_reverse($ticket['histories']) : [];
                            $hasReceivedHistory = false;
                            $cancellationReason = null;
                            foreach ($ticketLogs as $ticketLog) {
                                if (($ticketLog['new_status'] ?? null) === 'received') {
                                    $hasReceivedHistory = true;
                                }
                                if ($ticketStatus === 'cancelled'
                                    && ($ticketLog['new_status'] ?? null) === 'cancelled') {
                                    $historyDescription = (string) ($ticketLog['description'] ?? '');
                                    $reasonPrefix = 'Lý do hủy: ';
                                    if (str_starts_with($historyDescription, $reasonPrefix)) {
                                        $cancellationReason = substr($historyDescription, strlen($reasonPrefix));
                                    }
                                }
                            }
                            ?>
                            <article class="ticket">
                                <div class="ticket-head">
                                    <div>
                                        <h3>Phiếu <?= e($ticket['ticket_code']) ?></h3>
                                        <div class="ticket-meta">Tiếp nhận <?= e(date('d/m/Y H:i', strtotime((string) $ticket['received_at']))) ?></div>
                                    </div>
                                    <span class="status <?= e($ticketStatus) ?>"><?= e($ticketStatuses[$ticketStatus] ?? $ticketStatus) ?></span>
                                </div>
                                <?php if ($cancellationReason !== null): ?>
                                    <div class="notice error" role="status"><strong>Lý do hủy phiếu:</strong><br><?= nl2br(e($cancellationReason)) ?></div>
                                <?php endif; ?>
                                <ol class="timeline" aria-label="Các cập nhật tiến trình đã ghi nhận">
                                    <?php if (!$hasReceivedHistory): ?>
                                        <li>
                                            <time><?= e(date('d/m/Y H:i', strtotime((string) $ticket['received_at']))) ?></time>
                                            <strong>Đã tiếp nhận xe</strong>
                                            <?php if (!empty($ticket['initial_condition'])): ?><p><?= e($ticket['initial_condition']) ?></p><?php endif; ?>
                                        </li>
                                    <?php endif; ?>
                                    <?php foreach ($ticketLogs as $log): ?>
                                        <li>
                                            <time><?= e(date('d/m/Y H:i', strtotime((string) $log['created_at']))) ?></time>
                                            <strong><?= e($ticketStatuses[$log['new_status']] ?? $log['new_status']) ?><?= !empty($log['admin_name']) ? ' · ' . e($log['admin_name']) : '' ?></strong>
                                            <?php if (!empty($log['description'])): ?><p><?= e($log['description']) ?></p><?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                                <?php if (!empty($ticket['diagnosis']) || !empty($ticket['result'])): ?>
                                    <div class="ticket-note">
                                        <?php if (!empty($ticket['diagnosis'])): ?><div><strong>Chẩn đoán:</strong> <?= nl2br(e($ticket['diagnosis'])) ?></div><?php endif; ?>
                                        <?php if (!empty($ticket['result'])): ?><div><strong>Kết quả:</strong> <?= nl2br(e($ticket['result'])) ?></div><?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($ticket['invoice_id'])): ?>
                                    <?php $invoiceStatus = (string) ($ticket['invoice_status'] ?? ''); ?>
                                    <div class="ticket-footer">
                                        <span>Hóa đơn <?= e($ticket['invoice_code']) ?> · <?= e($invoiceStatuses[$invoiceStatus] ?? $invoiceStatus) ?>
                                            <?php if ($invoiceStatus === 'paid' && !empty($ticket['invoice_updated_at'])): ?> · <?= e(date('d/m/Y H:i', strtotime((string) $ticket['invoice_updated_at']))) ?><?php endif; ?>
                                        </span>
                                        <span>Đã thanh toán <?= e(number_format((float) ($ticket['invoice_paid'] ?? 0), 0, ',', '.')) ?> ₫ / <?= e(number_format((float) ($ticket['invoice_total'] ?? 0), 0, ',', '.')) ?> ₫</span>
                                        <a href="<?= e(url('invoices/' . (int) $ticket['invoice_id'])) ?>">Xem hóa đơn</a>
                                    </div>
                                <?php endif; ?>
                                <div class="ticket-footer">
                                    <span><?= e(number_format((float) ($ticket['total_cost'] ?? 0), 0, ',', '.')) ?> ₫ chi phí dự kiến</span>
                                    <a href="<?= e(url('appointments/' . (int) $ticket['appointment_id'])) ?>">Chi tiết lịch hẹn</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="section" id="vehicle-inbox">
                <div class="section-head">
                    <div><h2>Hộp thư với gara</h2><p>Tin nhắn chỉ hiển thị với chủ sở hữu xe và quản trị viên.</p></div>
                    <?php if ($vehicleUnread > 0): ?><span class="pill alert"><?= $vehicleUnread ?> chưa đọc</span><?php endif; ?>
                </div>
                <?php if ($messages === []): ?>
                    <div class="empty">Chưa có trao đổi nào về xe này.</div>
                <?php else: ?>
                    <div class="message-list" aria-live="polite">
                        <?php foreach ($messages as $message): ?>
                            <?php $fromCustomer = $message['sender_role'] === 'customer'; ?>
                            <article class="message <?= $fromCustomer ? 'from-customer' : '' ?>">
                                <div class="message-meta">
                                    <strong><?= e($message['sender_name']) ?> · <?= $fromCustomer ? 'Khách hàng' : 'Gara' ?></strong>
                                    <span><?= e(date('d/m/Y H:i', strtotime((string) $message['created_at']))) ?></span>
                                </div>
                                <p><?= e($message['message']) ?></p>
                                <div class="message-meta" style="margin-top:7px">
                                    <span><?= (int) $message['is_read'] === 1 ? 'Đã đọc' : 'Chưa đọc' ?></span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <form class="message-compose" method="post" action="<?= e(url('vehicles/' . $selectedId . '/messages')) ?>">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="vehicle-message">Gửi phản hồi cho gara</label>
                        <textarea id="vehicle-message" name="message" maxlength="4000" required placeholder="Nhập nội dung cần trao đổi về xe này..."></textarea>
                    </div>
                    <button class="button" type="submit">Gửi tin nhắn</button>
                </form>
            </section>
        </div>
    <?php endif; ?>
    <?php if ($selectedVehicle === null && $vehicles !== []): ?>
        <section class="section" aria-label="Chọn phương tiện">
            <div class="empty">Chọn một xe ở danh sách phía trên để xem thông tin, tiến trình sửa chữa và hộp thư.</div>
        </section>
    <?php endif; ?>
</main>
<footer class="footer">AutoCare Hub · Hồ sơ xe, tiến trình và trao đổi được lưu theo từng phương tiện.</footer>
<?php if ($vehicleFormMode !== ''): ?>
<script>
(() => {
    const input = document.getElementById('vehicle-image');
    const preview = document.getElementById('vehicle-image-preview-img');
    const previewWrap = document.getElementById('vehicle-image-preview');
    const clearBtn = document.getElementById('vehicle-image-clear');
    const drop = document.getElementById('vehicle-upload');
    const removeBtn = document.getElementById('vehicle-image-remove');
    const removeFlag = document.getElementById('vehicle-image-remove-flag');
    const urlInput = document.getElementById('vehicle-image-url');
    const badge = document.getElementById('vehicle-image-badge');
    const status = document.getElementById('vehicle-image-status');
    const hint = document.getElementById('vehicle-image-paste-hint');
    const form = document.getElementById('vehicle-main-form');
    if (!input || !preview || !previewWrap || !clearBtn || !drop || !removeBtn || !removeFlag || !urlInput || !badge || !status) return;

    const placeholder = previewWrap.dataset.placeholder || '';
    const originalSrc = preview.getAttribute('src') || placeholder;
    const maxSize = 5 * 1024 * 1024;
    let objectUrl = null;
    let removed = false;

    const setStatus = (message, tone = '') => {
        status.textContent = message;
        status.classList.remove('is-error', 'is-success');
        if (tone !== '') status.classList.add(tone === 'error' ? 'is-error' : 'is-success');
    };
    const selectTab = (name) => {
        document.querySelectorAll('[data-image-tab]').forEach((tab) => {
            const active = tab.dataset.imageTab === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        document.querySelectorAll('[data-image-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.imagePanel !== name;
        });
    };
    const resetRemoveState = () => {
        removed = false;
        removeFlag.value = '0';
        removeBtn.textContent = 'Xóa ảnh hiện tại';
    };
    const discardObjectUrl = () => {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
    };
    const assignFile = (file) => {
        try {
            const dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            return Boolean(input.files && input.files.length > 0);
        } catch (error) {
            return false;
        }
    };
    const applyFile = (file) => {
        if (!file) return false;
        if (!file.type || !file.type.startsWith('image/')) {
            setStatus('Tệp đã chọn không phải là hình ảnh hợp lệ.', 'error');
            return false;
        }
        if (file.size > maxSize) {
            setStatus('Hình ảnh phải có dung lượng tối đa 5 MB.', 'error');
            input.value = '';
            return false;
        }
        discardObjectUrl();
        objectUrl = URL.createObjectURL(file);
        preview.src = objectUrl;
        badge.textContent = 'Ảnh mới (chưa lưu)';
        badge.hidden = false;
        clearBtn.hidden = false;
        resetRemoveState();
        urlInput.value = '';
        setStatus('Đã chọn ảnh mới. Ảnh sẽ được lưu khi bạn bấm Lưu thay đổi.');
        return true;
    };

    document.querySelectorAll('[data-image-tab]').forEach((tab) => {
        tab.addEventListener('click', () => selectTab(tab.dataset.imageTab));
    });

    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (file) {
            applyFile(file);
            return;
        }
        discardObjectUrl();
        badge.hidden = true;
        clearBtn.hidden = true;
        preview.src = removed ? placeholder : originalSrc;
    });

    clearBtn.addEventListener('click', () => {
        input.value = '';
        discardObjectUrl();
        badge.hidden = true;
        clearBtn.hidden = true;
        preview.src = removed ? placeholder : originalSrc;
        setStatus(removed ? 'Ảnh hiện tại sẽ bị xóa khi bạn bấm Lưu thay đổi.' : '');
    });

    removeBtn.addEventListener('click', () => {
        removed = !removed;
        removeFlag.value = removed ? '1' : '0';
        removeBtn.textContent = removed ? 'Hoàn tác xóa ảnh' : 'Xóa ảnh hiện tại';
        if (removed) {
            discardObjectUrl();
            input.value = '';
            urlInput.value = '';
            clearBtn.hidden = true;
            badge.hidden = true;
            preview.src = placeholder;
            setStatus('Ảnh sẽ bị xóa khi bạn bấm Lưu thay đổi. Hủy chỉnh sửa sẽ giữ nguyên ảnh cũ.');
        } else {
            preview.src = originalSrc;
            setStatus('');
        }
    });

    urlInput.addEventListener('input', () => {
        const value = urlInput.value.trim();
        if (value === '') {
            badge.hidden = true;
            discardObjectUrl();
            input.value = '';
            clearBtn.hidden = true;
            preview.src = removed ? placeholder : originalSrc;
            setStatus('');
            return;
        }
        discardObjectUrl();
        input.value = '';
        clearBtn.hidden = true;
        resetRemoveState();
        preview.src = value;
        badge.textContent = 'Ảnh từ URL (chưa lưu)';
        badge.hidden = false;
        setStatus('Ảnh sẽ được tải và kiểm tra từ URL khi bạn bấm Lưu thay đổi.');
    });

    preview.addEventListener('error', () => {
        if (preview.getAttribute('src') !== placeholder) {
            preview.src = placeholder;
        }
    });

    ['dragenter', 'dragover'].forEach((evt) => drop.addEventListener(evt, (e) => {
        e.preventDefault();
        drop.classList.add('is-dragover');
    }));
    ['dragleave', 'drop'].forEach((evt) => drop.addEventListener(evt, (e) => {
        e.preventDefault();
        drop.classList.remove('is-dragover');
    }));
    drop.addEventListener('drop', (e) => {
        const file = e.dataTransfer && e.dataTransfer.files ? e.dataTransfer.files[0] : null;
        if (!file) return;
        if (!assignFile(file)) {
            setStatus('Trình duyệt không hỗ trợ thêm ảnh này, vui lòng chọn ảnh từ thiết bị.', 'error');
            return;
        }
        applyFile(file);
    });

    document.addEventListener('paste', (event) => {
        const clipboard = event.clipboardData;
        if (!clipboard) return;
        let file = null;
        if (clipboard.items) {
            for (const item of clipboard.items) {
                if (item.kind === 'file' && typeof item.type === 'string' && item.type.startsWith('image/')) {
                    file = item.getAsFile();
                    if (file) break;
                }
            }
        }
        if (!file && clipboard.files && clipboard.files.length) {
            for (const candidate of clipboard.files) {
                if (candidate.type && candidate.type.startsWith('image/')) {
                    file = candidate;
                    break;
                }
            }
        }
        if (!file) {
            if (drop.contains(event.target)) {
                setStatus('Clipboard không chứa hình ảnh. Hãy sao chép một ảnh rồi thử lại.', 'error');
            }
            return;
        }
        event.preventDefault();
        if (!assignFile(file)) {
            try {
                if (clipboard.files && clipboard.files.length) {
                    input.files = clipboard.files;
                }
            } catch (error) {
                // Ignore: handled by the check below.
            }
        }
        if (!input.files || input.files.length === 0) {
            setStatus('Trình duyệt không hỗ trợ dán ảnh. Vui lòng chọn ảnh từ thiết bị.', 'error');
            return;
        }
        applyFile(file);
        selectTab('clipboard');
        if (hint) {
            hint.textContent = 'Đã dán ảnh từ clipboard. Ảnh sẽ được lưu khi bạn bấm Lưu thay đổi.';
        }
    });

    if (form) {
        form.addEventListener('submit', () => {
            const hasFile = Boolean(input.files && input.files.length > 0);
            const hasUrl = urlInput.value.trim() !== '';
            if (hasFile) {
                setStatus('Đang xử lý ảnh tải lên...');
            } else if (hasUrl && !removed) {
                setStatus('Đang tải ảnh từ URL...');
            }
        });
    }
})();
</script>
<?php endif; ?>
<?php if ($vehicleFormMode === 'create'): ?>
<script>
(() => {
    const form = document.querySelector('#vehicle-form form');
    const brandSelect = document.getElementById('vehicle-brand');
    const modelSelect = document.getElementById('vehicle-model');
    const modelSearch = document.getElementById('vehicle-model-search');
    const modelError = document.getElementById('vehicle-model-load-error');
    if (!form || !brandSelect || !modelSelect || !modelSearch || !modelError) return;

    const modelsUrl = <?= json_encode(url('vehicle-models'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;
    const selectedModelId = window.DriveHubFormDrafts.value(
        form,
        'model_id',
        <?= json_encode((string) ($vehicleFormOld['model_id'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
    );
    let requestId = 0;

    async function loadModels(brandId, selectedId = '', keyword = '') {
        const currentRequest = ++requestId;
        modelSelect.replaceChildren(new Option('-- Đang tải dòng xe --', ''));
        modelSelect.disabled = true;
        modelError.hidden = true;
        modelSearch.disabled = !brandId;
        if (!brandId) {
            modelSelect.replaceChildren(new Option('-- Chọn hãng xe trước --', ''));
            return;
        }

        try {
            const query = new URLSearchParams({ brand_id: brandId, q: keyword });
            const response = await fetch(`${modelsUrl}?${query.toString()}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const result = await response.json();
            if (currentRequest !== requestId) return;
            if (!response.ok) throw new Error(result.error || 'Không thể tải danh sách dòng xe.');

            modelSelect.replaceChildren(new Option('-- Chọn dòng xe --', ''));
            result.forEach((model) => modelSelect.add(new Option(model.name, String(model.id))));
            if (result.length === 0) {
                modelSelect.replaceChildren(new Option(
                    keyword ? '-- Không tìm thấy dòng xe --' : '-- Hãng xe chưa có dòng xe hoạt động --',
                    ''
                ));
            }
            modelSelect.value = selectedId;
            modelSelect.disabled = result.length === 0;
        } catch (error) {
            if (currentRequest !== requestId) return;
            modelSelect.replaceChildren(new Option('-- Không tải được dòng xe --', ''));
            modelError.textContent = error instanceof Error ? error.message : 'Không thể tải danh sách dòng xe.';
            modelError.hidden = false;
        }
    }

    brandSelect.addEventListener('change', () => {
        modelSearch.value = '';
        loadModels(brandSelect.value);
    });
    let searchTimer;
    modelSearch.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(
            () => loadModels(brandSelect.value, '', modelSearch.value.trim()),
            250
        );
    });
    loadModels(brandSelect.value, selectedModelId);
})();
</script>
<?php endif; ?>
</body>
</html>
