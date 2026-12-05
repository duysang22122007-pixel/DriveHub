<?php

declare(strict_types=1);

$isCustomer = $userRole === 'customer';
$accountAction = $userRole === 'admin'
    ? url('admin')
    : ($isCustomer ? url('profile') : url('login'));
$accountLabel = $userRole === null ? 'Đăng nhập' : ($userRole === 'admin' ? 'Quản trị' : 'Tài khoản');
$bookingAction = $isCustomer ? url('appointments/create') : ($userRole === 'admin' ? url('admin') : url('login'));
$bookingLabel = $isCustomer ? 'Đặt lịch sửa chữa' : ($userRole === 'admin' ? 'Mở quản trị' : 'Đăng nhập để đặt lịch');
$success = is_string($success ?? null) ? $success : null;
$error = is_string($error ?? null) ? $error : null;
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];

?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Liên hệ với AutoCare Hub - Trung tâm chăm sóc và sửa chữa ô tô chuyên nghiệp.">
    <title>Liên hệ | AutoCare Hub</title>
    <link rel="stylesheet" href="<?= e(url('assets/customer-header.css')) ?>">
    <style>
        :root {
            color-scheme: light;
            --navy: #123b5d;
            --navy-deep: #0b2740;
            --blue: #2563eb;
            --blue-light: #eaf1ff;
            --ink: #172b3b;
            --muted: #657587;
            --line: #e5ebf1;
            --surface: #f5f8fc;
            --white: #fff;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            color: var(--ink);
            background: var(--white);
        }
        * { box-sizing: border-box; }
        body { margin: 0; }
        a { color: inherit; text-decoration: none; }
        .container { width: min(1160px, calc(100% - 40px)); margin: 0 auto; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 9px; min-height: 46px; padding: 0 19px; border: 1px solid transparent; border-radius: 9px; font-size: .92rem; font-weight: 700; transition: transform .18s ease, background .18s ease; cursor: pointer; }
        .btn:hover { transform: translateY(-1px); }
        .btn-primary { background: var(--blue); color: #fff; }
        .section { padding: 90px 0; }
        .section-heading { max-width: 650px; margin: 0 auto 42px; text-align: center; }
        .section-kicker { color: var(--blue); text-transform: uppercase; letter-spacing: .13em; font-size: .75rem; font-weight: 800; }
        h2 { margin: 12px 0; color: var(--navy); font-size: clamp(2rem, 3.2vw, 2.8rem); line-height: 1.15; letter-spacing: -.04em; }
        .section-heading p { margin: 0; color: var(--muted); line-height: 1.75; }
        .contact-grid { display: grid; grid-template-columns: 1.1fr .9fr; gap: 42px; align-items: center; }
        .contact-copy h2 { margin: 12px 0; }
        .contact-copy > p { color: var(--muted); line-height: 1.8; max-width: 550px; }
        .contact-list { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-top: 28px; }
        .contact-item { display: flex; align-items: center; gap: 13px; padding: 16px; border: 1px solid var(--line); border-radius: 14px; background: #fff; box-shadow: 0 5px 16px #123b5d08; transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease; }
        .contact-item:hover { transform: translateY(-4px); border-color: #bfdbfe; box-shadow: 0 10px 25px #123b5d12; }
        .contact-symbol { width: 46px; height: 46px; flex: 0 0 46px; display: grid; place-items: center; border: 1px solid #dbeafe; border-radius: 14px; background: linear-gradient(145deg, #eff6ff, #e5edff); color: var(--blue); }
        .contact-symbol svg { display: block; width: 21px; height: 21px; }
        .contact-item > div { min-width: 0; }
        .contact-item strong { display: block; color: var(--navy); font-size: .92rem; }
        .contact-item > div > span { display: block; margin-top: 4px; color: var(--muted); font-size: .85rem; line-height: 1.6; overflow-wrap: anywhere; }
        .contact-form { padding: 38px; border-radius: 20px; background: linear-gradient(135deg, var(--navy), #1a527a); box-shadow: 0 15px 35px #123b5d20; color: #fff; }
        .contact-form h3 { margin: 0 0 14px; color: #fff; font-size: 1.4rem; line-height: 1.4; }
        .contact-form p { margin: 0 0 24px; color: #d4e4f0; line-height: 1.75; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
        .form-field { display: grid; gap: 6px; }
        .form-field.full { grid-column: 1 / -1; }
        .form-field label { color: #a8bed0; font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
        .form-field input, .form-field select, .form-field textarea { width: 100%; min-height: 44px; padding: 10px 14px; border: 1px solid rgba(255,255,255,.2); border-radius: 8px; background: rgba(255,255,255,.1); color: #fff; font: inherit; font-size: .9rem; }
        .form-field input::placeholder, .form-field textarea::placeholder { color: rgba(255,255,255,.5); }
        .form-field input:focus, .form-field select:focus, .form-field textarea:focus { outline: none; border-color: #60a5fa; box-shadow: 0 0 0 3px rgba(96,165,250,.15); }
        .form-field textarea { min-height: 120px; resize: vertical; line-height: 1.5; }
        .contact-notice { margin: 0 0 18px; padding: 12px 14px; border-radius: 8px; background: #ecfdf3; color: #166534; font-size: .88rem; line-height: 1.5; }
        .contact-notice.error { background: #fef2f2; color: #b42318; }
        .form-field-error { color: #fecaca; font-size: .78rem; line-height: 1.4; }
        .form-actions { display: flex; gap: 10px; }
        @media (max-width: 680px) {
            .container { width: min(100% - 32px, 560px); }
            .contact-grid { grid-template-columns: 1fr; gap: 28px; }
            .contact-list { grid-template-columns: 1fr; }
            .form-grid { grid-template-columns: 1fr; }
            .form-actions { flex-direction: column; }
            .form-actions .btn { width: 100%; }
        }
    </style>
</head>
<body>
<?php
$activeCustomerNav = 'contact';
require __DIR__ . '/partials/customer-header.php';
?>

<main>
    <section class="section">
        <div class="container contact-grid">
            <div class="contact-copy">
                <span class="section-kicker">LIÊN HỆ VỚI CHÚNG TÔI</span>
                <h2>Kết nối với AutoCare Hub</h2>
                <p>
                    Chúng tôi luôn sẵn sàng đồng hành cùng bạn
                    trong quá trình chăm sóc, bảo dưỡng và sửa chữa ô tô.
                    Hãy liên hệ với gara để được hỗ trợ nhanh chóng.
                </p>

                <div class="contact-list">
                    <div class="contact-item">
                        <span class="contact-symbol" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3c0 1.1-.9 2-2 2C9.7 21 3 14.3 3 6c0-1.1.9-2 2-2Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <div>
                            <strong>Điện thoại</strong>
                            <span><?= e(($garage['phone'] ?? '') !== '' ? $garage['phone'] : 'Chưa cập nhật số điện thoại') ?></span>
                        </div>
                    </div>
                    <div class="contact-item">
                        <span class="contact-symbol" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg>
                        </span>
                        <div>
                            <strong>Địa chỉ gara</strong>
                            <span><?= e(($garage['address'] ?? '') !== '' ? $garage['address'] : 'Địa chỉ đang được cập nhật') ?></span>
                        </div>
                    </div>
                    <div class="contact-item">
                        <span class="contact-symbol" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <div>
                            <strong>Giờ hoạt động</strong>
                            <span><?= e(($garage['hours'] ?? '') !== '' ? $garage['hours'] : 'Vui lòng liên hệ gara để biết giờ hoạt động') ?></span>
                        </div>
                    </div>
                    <div class="contact-item">
                        <span class="contact-symbol" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="m3 7 9 6 9-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <div>
                            <strong>Email hỗ trợ</strong>
                            <span>support@autocarehub.vn</span>
                        </div>
                    </div>
                </div>
            </div>

            <aside class="contact-form">
                <h3>Gửi tin nhắn cho chúng tôi</h3>
                <p>Hãy để lại thông tin của bạn, chúng tôi sẽ phản hồi sớm nhất có thể.</p>
                <?php if ($success !== null && $success !== ''): ?>
                    <div class="contact-notice" role="status"><?= e($success) ?></div>
                <?php endif; ?>
                <?php if ($error !== null && $error !== ''): ?>
                    <div class="contact-notice error" role="alert"><?= e($error) ?></div>
                <?php endif; ?>
                <form method="post" action="<?= e(url('contact')) ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="contact-name">Họ và tên</label>
                            <input type="text" id="contact-name" name="full_name" maxlength="100" value="<?= e((string) ($old['full_name'] ?? '')) ?>" placeholder="Nhập họ và tên" required>
                            <?php if (isset($errors['full_name'])): ?><span class="form-field-error"><?= e($errors['full_name']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="contact-email">Email</label>
                            <input type="email" id="contact-email" name="email" maxlength="150" value="<?= e((string) ($old['email'] ?? '')) ?>" placeholder="nhanvien@email.com" required>
                            <?php if (isset($errors['email'])): ?><span class="form-field-error"><?= e($errors['email']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field full">
                            <label for="contact-phone">Số điện thoại</label>
                            <input type="tel" id="contact-phone" name="phone" maxlength="20" value="<?= e((string) ($old['phone'] ?? '')) ?>" placeholder="0901234567" required>
                            <?php if (isset($errors['phone'])): ?><span class="form-field-error"><?= e($errors['phone']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field full">
                            <label for="contact-subject">Chủ đề</label>
                            <select id="contact-subject" name="subject">
                                <?php $selectedSubject = (string) ($old['subject'] ?? 'tuvan'); ?>
                                <option value="tuvan"<?= $selectedSubject === 'tuvan' ? ' selected' : '' ?>>Tư vấn dịch vụ</option>
                                <option value="lichhen"<?= $selectedSubject === 'lichhen' ? ' selected' : '' ?>>Đặt lịch hẹn</option>
                                <option value="baogia"<?= $selectedSubject === 'baogia' ? ' selected' : '' ?>>Yêu cầu báo giá</option>
                                <option value="khac"<?= $selectedSubject === 'khac' ? ' selected' : '' ?>>Khác</option>
                            </select>
                            <?php if (isset($errors['subject'])): ?><span class="form-field-error"><?= e($errors['subject']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field full">
                            <label for="contact-message">Nội dung tin nhắn</label>
                            <textarea id="contact-message" name="message" maxlength="5000" placeholder="Hãy mô tả nhu cầu của bạn..." required><?= e((string) ($old['message'] ?? '')) ?></textarea>
                            <?php if (isset($errors['message'])): ?><span class="form-field-error"><?= e($errors['message']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Gửi tin nhắn</button>
                    </div>
                </form>
            </aside>
        </div>
    </section>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-main">
            <div>
                <a class="brand footer-brand" href="<?= e(url()) ?>"><span class="brand-mark" aria-hidden="true">A</span><span>AutoCare Hub</span></a>
                <p class="footer-copy">Nền tảng quản lý chăm sóc và sửa chữa ô tô, kết nối thông tin phương tiện, lịch dịch vụ và lịch sử bảo dưỡng.</p>
            </div>
            <nav class="footer-links" aria-label="Điều hướng chân trang">
                <a href="<?= e(url('about')) ?>">Giới thiệu</a>
                <a href="<?= e(url('services')) ?>">Dịch vụ</a>
                <a href="<?= e(url('faq')) ?>">Câu hỏi thường gặp</a>
                <a href="<?= e(url('contact')) ?>" aria-current="page">Liên hệ</a>
                <a href="<?= e($accountAction) ?>"><?= e($accountLabel) ?></a>
            </nav>
        </div>
        <div class="copyright">© <?= e(date('Y')) ?> AutoCare Hub. Chăm xe an tâm, hành trình trọn vẹn.</div>
    </div>
</footer>
</body>
</html>
