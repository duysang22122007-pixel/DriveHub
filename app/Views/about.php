<?php

declare(strict_types=1);

$isCustomer = $userRole === 'customer';
$accountAction = $userRole === 'admin'
    ? url('admin')
    : ($isCustomer ? url('profile') : url('login'));
$accountLabel = $userRole === null ? 'Đăng nhập' : ($userRole === 'admin' ? 'Quản trị' : 'Tài khoản');

?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Về AutoCare Hub - Nền tảng quản lý chăm sóc và sửa chữa ô tô chuyên nghiệp.">
    <title>Về chúng tôi | AutoCare Hub</title>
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
        .btn-outline { color: var(--navy); border-color: #cbd6e1; background: #fff; }
        .section { padding: 90px 0; }
        .section-heading { max-width: 650px; margin: 0 auto 42px; text-align: center; }
        .section-kicker { color: var(--blue); text-transform: uppercase; letter-spacing: .13em; font-size: .75rem; font-weight: 800; }
        h2 { margin: 12px 0; color: var(--navy); font-size: clamp(2rem, 3.2vw, 2.8rem); line-height: 1.15; letter-spacing: -.04em; }
        .section-heading p { margin: 0; color: var(--muted); line-height: 1.75; }
        .about-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: start; }
        .about-image { position: relative; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 50px rgba(18,59,93,.15); }
        .about-image img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .about-badge { position: absolute; bottom: 20px; left: 20px; background: #fff; padding: 12px 16px; border-radius: 10px; box-shadow: 0 8px 20px rgba(0,0,0,.1); }
        .about-badge strong { display: block; color: var(--navy); font-size: 1rem; }
        .about-badge span { color: var(--muted); font-size: .85rem; }
        .feature-list { display: grid; gap: 16px; }
        .feature-item { display: flex; gap: 14px; align-items: flex-start; padding: 16px; border: 1px solid var(--line); border-radius: 12px; background: #fff; }
        .feature-icon { width: 40px; height: 40px; flex: 0 0 40px; display: grid; place-items: center; border-radius: 10px; background: var(--blue-light); color: var(--blue); font-size: 1.1rem; }
        .feature-item h4 { margin: 0 0 6px; color: var(--navy); font-size: 1rem; }
        .feature-item p { margin: 0; color: var(--muted); font-size: .88rem; line-height: 1.6; }
        .values-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 30px; }
        .value-card { padding: 24px; border: 1px solid var(--line); border-radius: 12px; background: #fff; text-align: center; }
        .value-card .value-number { font-size: 1.75rem; font-weight: 800; color: var(--blue); }
        .value-card .value-label { margin-top: 8px; color: var(--muted); font-size: .85rem; line-height: 1.5; }
        .cta-band { display: flex; align-items: center; justify-content: space-between; gap: 28px; padding: 38px 42px; border-radius: 20px; background: linear-gradient(110deg, var(--navy), #1a527a); color: #fff; margin-top: 40px; }
        .cta-band h2 { margin: 0 0 8px; color: #fff; font-size: clamp(1.6rem, 3vw, 2.1rem); }
        .cta-band p { margin: 0; color: #d4e4f0; line-height: 1.65; }
        .cta-band .btn { background: #fff; color: var(--navy); }
        @media (max-width: 680px) {
            .container { width: min(100% - 32px, 560px); }
            .about-grid { grid-template-columns: 1fr; }
            .values-grid { grid-template-columns: 1fr; }
            .cta-band { flex-direction: column; align-items: stretch; text-align: center; gap: 16px; padding: 29px 24px; }
        }
    </style>
</head>
<body>
<?php
$activeCustomerNav = 'about';
require __DIR__ . '/partials/customer-header.php';
?>

<main>
    <section class="section">
        <div class="container">
            <div class="section-heading">
                <span class="section-kicker">Về AutoCare Hub</span>
                <h2>Đồng hành cùng bạn trên mọi hành trình</h2>
                <p>Chúng tôi ra đời với mục tiêu mang lại trải nghiệm chăm sóc, bảo dưỡng và sửa chữa ô tô rõ ràng, minh bạch và dễ dàng quản lý cho mọi chủ xe.</p>
            </div>

            <div class="about-grid">
                <div class="about-image">
                    <img src="<?= e(url('assets/images/d6036d73ca06c0f44b8b851c343eafdd.jpg')) ?>" alt="AutoCare Hub - Trung tâm chăm sóc xe">
                    <div class="about-badge">
                        <strong>Chuyên nghiệp &amp; Tin cậy</strong>
                        <span>Đội ngũ kỹ thuật viên được đào tạo theo tiêu chuẩn nhà sản xuất</span>
                    </div>
                </div>
                <div>
                    <h3 style="color:var(--navy);font-size:1.3rem;margin-bottom:16px;">Tại sao chọn AutoCare Hub?</h3>
                    <div class="feature-list">
                        <div class="feature-item">
                            <span class="feature-icon">⚙</span>
                            <div>
                                <h4>Quy trình minh bạch</h4>
                                <p>Mỗi bước từ tiếp nhận xe, chẩn đoán đến hoàn thành đều được ghi lại và cập nhật realtime trên tài khoản của bạn.</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <span class="feature-icon">📋</span>
                            <div>
                                <h4>Lịch sử bảo dưỡng tập trung</h4>
                                <p>Tất cả hóa đơn, phiếu sửa chữa và lịch hẹn được lưu trữ an toàn, dễ dàng tra cứu bất cứ khi nào cần.</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <span class="feature-icon">💰</span>
                            <div>
                                <h4>Báo giá trước khi thực hiện</h4>
                                <p>Hệ thống tính toán chi phí rõ ràng từ hạng mục dịch vụ, giảm bớt bất ngờ về tiền cho khách hàng.</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <span class="feature-icon">📱</span>
                            <div>
                                <h4>Quản lý trên mọi thiết bị</h4>
                                <p>Truy cập và theo dõi tiến độ sửa chữa xe từ điện thoại, máy tính bảng hoặc máy tính.</p>
                            </div>
                        </div>
                    </div>

                    <div class="values-grid">
                        <div class="value-card">
                            <div class="value-number">5+</div>
                            <div class="value-label">Nhóm dịch vụ chính</div>
                        </div>
                        <div class="value-card">
                            <div class="value-number">24/7</div>
                            <div class="value-label">Hỗ trợ cứu hộ giao thông</div>
                        </div>
                        <div class="value-card">
                            <div class="value-number">100%</div>
                            <div class="value-label">Hồ sơ xe được lưu trữ kỹ thuật số</div>
                        </div>
                    </div>

                    <div class="cta-band">
                        <div>
                            <h2>Sẵn sàng chăm sóc chiếc xe của bạn?</h2>
                            <p>Tạo tài khoản và đặt lịch hẹn ngay hôm để được gara xác nhận thời gian phù hợp.</p>
                        </div>
                        <a class="btn" href="<?= e($isCustomer ? url('appointments/create') : url('login')) ?>">
                            <?= $isCustomer ? 'Đặt lịch sửa chữa' : 'Đăng nhập để đặt lịch' ?>
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </div>
                </div>
            </div>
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
                <a href="<?= e(url('contact')) ?>">Liên hệ</a>
                <a href="<?= e($accountAction) ?>"><?= e($accountLabel) ?></a>
            </nav>
        </div>
        <div class="copyright">© <?= e(date('Y')) ?> AutoCare Hub. Chăm xe an tâm, hành trình trọn vẹn.</div>
    </div>
</footer>
</body>
</html>
