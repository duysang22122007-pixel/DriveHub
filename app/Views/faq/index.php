<?php

declare(strict_types=1);

$pageTitle = 'Câu hỏi thường gặp';
$activeCustomerNav = 'faq';
$userRole = is_string($userRole ?? null) ? $userRole : null;
$isCustomer = $userRole === 'customer';
$accountAction = $userRole === 'admin'
    ? url('admin')
    : ($isCustomer ? url('profile') : url('login'));
$accountLabel = $userRole === null ? 'Đăng nhập' : ($userRole === 'admin' ? 'Quản trị' : 'Tài khoản');

$categoryInput = isset($category) && is_string($category) ? $category : '';
$faqs = isset($faqs) && is_array($faqs) ? $faqs : [];
$categories = isset($categories) && is_array($categories) ? $categories : [];

?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Câu hỏi thường gặp về AutoCare Hub - dịch vụ chăm sóc và sửa chữa ô tô.">
    <title><?= e($pageTitle) ?> | AutoCare Hub</title>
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
        .faq-filter { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-bottom: 32px; }
        .faq-chip { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border: 1px solid var(--line); border-radius: 999px; background: #fff; color: var(--muted); font-size: .85rem; cursor: pointer; transition: all .18s ease; }
        .faq-chip:hover { border-color: var(--blue); color: var(--blue); }
        .faq-chip.active { background: var(--blue); color: #fff; border-color: var(--blue); }
        .faq-grid { display: grid; gap: 14px; max-width: 800px; margin: 0 auto; }
        .faq-item { border: 1px solid var(--line); border-radius: 12px; background: #fff; overflow: hidden; transition: box-shadow .18s ease; }
        .faq-item:hover { box-shadow: 0 8px 24px rgba(18,59,93,.08); }
        .faq-question { padding: 18px 20px; font-weight: 700; color: var(--navy); cursor: pointer; border-bottom: 1px solid var(--line); display: flex; align-items: center; justify-content: space-between; }
        .faq-question:hover { background: var(--surface); }
        .faq-q-icon { width: 20px; height: 20px; flex: 0 0 20px; display: grid; place-items: center; font-size: .9rem; }
        .faq-answer { padding: 0 20px; max-height: 0; overflow: hidden; transition: max-height .3s ease, padding .3s ease; color: var(--muted); line-height: 1.7; }
        .faq-answer.open { padding: 0 20px 18px; max-height: 400px; }
        .faq-answer p { margin: 0; }
        .faq-empty { text-align: center; padding: 40px; color: var(--muted); }
        .faq-category-badge { display: inline-block; padding: 2px 8px; border-radius: 6px; background: var(--blue-light); color: var(--blue); font-size: .7rem; font-weight: 700; margin-left: 8px; }
        @media (max-width: 680px) {
            .container { width: min(100% - 32px, 560px); }
            .faq-grid { max-width: 100%; }
        }
    </style>
</head>
<body>
<?php
require __DIR__ . '/../partials/customer-header.php';
?>

<main>
    <section class="section">
        <div class="container">
            <div class="section-heading">
                <span class="section-kicker">Hỗ trợ &amp; Trợ giúp</span>
                <h2>Câu hỏi thường gặp</h2>
                <p>Tìm thấy câu trả lời cho các thắc mắc về dịch vụ chăm sóc và sửa chữa xe tại AutoCare Hub.</p>
            </div>

            <div class="faq-filter">
                <a class="faq-chip<?= $categoryInput === '' ? ' active' : '' ?>" href="<?= e(url('faq')) ?>">Tất cả</a>
                <?php foreach ($categories as $cat): ?>
                    <a class="faq-chip<?= $categoryInput === $cat ? ' active' : '' ?>" href="<?= e(url('faq?category=' . urlencode($cat))) ?>"><?= e($cat) ?></a>
                <?php endforeach; ?>
            </div>

            <div class="faq-grid">
                <?php if (empty($faqs)): ?>
                    <div class="faq-empty">
                        <p>Hiện chưa có câu hỏi thường gặp nào trong danh mục này.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($faqs as $faq): ?>
                        <div class="faq-item">
                            <div class="faq-question" role="button" tabindex="0" aria-expanded="false" aria-controls="faq-answer-<?= (int) $faq['id'] ?>">
                                <?= e($faq['question']) ?>
                                <?php if ($faq['category']): ?><span class="faq-category-badge"><?= e($faq['category']) ?></span><?php endif; ?>
                                <span class="faq-q-icon">+</span>
                            </div>
                            <div id="faq-answer-<?= (int) $faq['id'] ?>" class="faq-answer">
                                <p><?= e($faq['answer']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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
                <a href="<?= e(url('faq')) ?>" aria-current="page">Câu hỏi thường gặp</a>
                <a href="<?= e(url('contact')) ?>">Liên hệ</a>
                <a href="<?= e($accountAction) ?>"><?= e($accountLabel) ?></a>
            </nav>
        </div>
        <div class="copyright">© <?= e(date('Y')) ?> AutoCare Hub. Chăm xe an tâm, hành trình trọn vẹn.</div>
    </div>
</footer>

<script>
(() => {
    const items = document.querySelectorAll('.faq-item');
    items.forEach(item => {
        const question = item.querySelector('.faq-question');
        const answer = item.querySelector('.faq-answer');
        const icon = question.querySelector('.faq-q-icon');
        let open = false;

        question.addEventListener('click', () => {
            items.forEach(other => {
                if (other !== item) {
                    const oAnswer = other.querySelector('.faq-answer');
                    const oIcon = other.querySelector('.faq-q-icon');
                    const oQuestion = other.querySelector('.faq-question');
                    oAnswer.classList.remove('open');
                    oIcon.textContent = '+';
                    oQuestion.setAttribute('aria-expanded', 'false');
                }
            });

            open = !open;
            answer.classList.toggle('open', open);
            icon.textContent = open ? '−' : '+';
            question.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        question.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                question.click();
            }
        });
    });
})();
</script>
</body>
</html>
