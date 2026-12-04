<?php

declare(strict_types=1);

$pageTitle = 'Hỗ trợ & Trả lời nhanh';
$activeCustomerNav = 'faq';
$userRole = is_string($userRole ?? null) ? $userRole : null;
$userName = is_string($userName ?? null) && trim($userName) !== '' ? trim($userName) : null;
$isCustomer = $userRole === 'customer';
$accountAction = $userRole === 'admin'
    ? url('admin')
    : ($isCustomer ? url('profile') : url('login'));
$accountLabel = $userRole === null ? 'Đăng nhập' : ($userRole === 'admin' ? 'Quản trị' : 'Tài khoản');

$categoryInput = isset($category) && is_string($category) ? $category : '';
$faqs = isset($faqs) && is_array($faqs) ? $faqs : [];
$categories = isset($categories) && is_array($categories) ? $categories : [];

$faqPayload = array_map(
    static fn (array $faq): array => [
        'id' => (int) ($faq['id'] ?? 0),
        'question' => (string) ($faq['question'] ?? ''),
        'answer' => (string) ($faq['answer'] ?? ''),
        'category' => isset($faq['category']) && is_string($faq['category']) ? $faq['category'] : '',
    ],
    $faqs
);
$faqJson = json_encode($faqPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
if ($faqJson === false) {
    $faqJson = '[]';
}

?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Hỗ trợ và trả lời nhanh câu hỏi thường gặp về AutoCare Hub.">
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
            background: var(--surface);
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--surface); }
        a { color: inherit; text-decoration: none; }
        .container { width: min(1160px, calc(100% - 40px)); margin: 0 auto; }
        .section { padding: 48px 0 72px; }
        .section-heading { max-width: 680px; margin: 0 auto 28px; text-align: center; }
        .section-kicker { color: var(--blue); text-transform: uppercase; letter-spacing: .13em; font-size: .75rem; font-weight: 800; }
        h2 { margin: 10px 0; color: var(--navy); font-size: clamp(1.75rem, 3vw, 2.4rem); line-height: 1.15; letter-spacing: -.03em; }
        .section-heading p { margin: 0; color: var(--muted); line-height: 1.7; }
        .faq-filter { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; margin-bottom: 24px; }
        .faq-chip { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border: 1px solid var(--line); border-radius: 999px; background: #fff; color: var(--muted); font-size: .84rem; font-weight: 600; cursor: pointer; transition: all .18s ease; }
        .faq-chip:hover { border-color: var(--blue); color: var(--blue); }
        .faq-chip.active { background: var(--blue); color: #fff; border-color: var(--blue); }

        .chat-shell { max-width: 860px; margin: 0 auto; border: 1px solid var(--line); border-radius: 18px; background: #fff; box-shadow: 0 14px 36px rgba(18, 59, 93, .08); overflow: hidden; display: flex; flex-direction: column; }
        .chat-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 20px; background: linear-gradient(135deg, var(--navy) 0%, var(--navy-deep) 100%); color: #fff; }
        .chat-agent { display: flex; align-items: center; gap: 12px; }
        .chat-avatar { width: 42px; height: 42px; border-radius: 12px; background: rgba(255,255,255,.16); display: grid; place-items: center; font-weight: 800; font-size: 1.05rem; color: #fff; flex: 0 0 auto; }
        .chat-agent-title { font-weight: 700; font-size: 1rem; margin: 0 0 3px; }
        .chat-agent-status { display: inline-flex; align-items: center; gap: 6px; font-size: .78rem; color: #cfe2f5; }
        .chat-dot { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; box-shadow: 0 0 0 3px rgba(34,197,94,.25); }
        .chat-head-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .chat-head-btn { padding: 7px 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,.22); background: rgba(255,255,255,.1); color: #fff; font: inherit; font-size: .8rem; font-weight: 600; cursor: pointer; transition: background .18s ease; }
        .chat-head-btn:hover { background: rgba(255,255,255,.2); }

        .chat-messages { padding: 20px; height: 420px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; background: #f8fafd; }
        .msg-row { display: flex; flex-direction: column; max-width: 82%; gap: 4px; }
        .msg-row.bot { align-self: flex-start; align-items: flex-start; }
        .msg-row.user { align-self: flex-end; align-items: flex-end; }
        .msg-bubble { padding: 12px 15px; border-radius: 14px; font-size: .92rem; line-height: 1.6; word-break: break-word; }
        .msg-row.bot .msg-bubble { background: #fff; color: var(--ink); border: 1px solid var(--line); border-bottom-left-radius: 4px; box-shadow: 0 2px 8px rgba(18,59,93,.04); }
        .msg-row.user .msg-bubble { background: var(--blue); color: #fff; border-bottom-right-radius: 4px; }
        .msg-meta { font-size: .72rem; color: #7b8a99; padding: 0 4px; display: flex; align-items: center; gap: 6px; }
        .msg-cat { display: inline-block; padding: 2px 7px; border-radius: 6px; background: var(--blue-light); color: var(--blue); font-size: .7rem; font-weight: 700; }
        .msg-cta { display: inline-flex; align-items: center; gap: 6px; margin-top: 8px; padding: 7px 12px; border-radius: 8px; background: var(--blue-light); color: var(--blue); font-size: .82rem; font-weight: 700; }
        .msg-cta:hover { background: #dbe7ff; }

        .quick-section { padding: 14px 20px; border-top: 1px solid var(--line); background: #fff; }
        .quick-label { font-size: .76rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--muted); margin-bottom: 9px; }
        .quick-list { display: flex; flex-wrap: wrap; gap: 8px; }
        .quick-btn { padding: 8px 13px; border: 1px solid #d4e0ec; border-radius: 999px; background: var(--surface); color: var(--navy); font: inherit; font-size: .83rem; font-weight: 600; cursor: pointer; text-align: left; transition: all .16s ease; }
        .quick-btn:hover { border-color: var(--blue); background: var(--blue-light); color: var(--blue); transform: translateY(-1px); }

        .chat-form { display: flex; gap: 10px; padding: 14px 20px; border-top: 1px solid var(--line); background: #fff; }
        .chat-input { flex: 1; min-height: 44px; padding: 10px 14px; border: 1px solid #cbd6e1; border-radius: 10px; font: inherit; font-size: .92rem; color: var(--ink); background: #fff; }
        .chat-input:focus { outline: none; border-color: var(--blue); box-shadow: 0 0 0 3px rgba(37, 99, 235, .14); }
        .chat-send { min-height: 44px; padding: 0 20px; border: 0; border-radius: 10px; background: var(--blue); color: #fff; font: inherit; font-weight: 700; cursor: pointer; transition: background .16s ease; }
        .chat-send:hover { background: #1d4ed8; }

        .site-footer { padding: 38px 0 22px; background: #0b2740; color: #d4e2ed; }
        .footer-main { display: flex; justify-content: space-between; gap: 32px; padding-bottom: 28px; }
        .footer-brand { color: #fff; }
        .footer-copy { max-width: 380px; margin: 13px 0 0; color: #aebfce; font-size: .88rem; line-height: 1.7; }
        .footer-links { display: flex; flex-wrap: wrap; align-content: flex-start; gap: 14px 24px; color: #d4e2ed; font-size: .88rem; }
        .footer-links a:hover { color: #fff; }
        .copyright { padding-top: 18px; border-top: 1px solid #ffffff1a; color: #aebfce; font-size: .8rem; }

        @media (max-width: 680px) {
            .container { width: min(100% - 24px, 560px); }
            .chat-head { flex-direction: column; align-items: flex-start; }
            .chat-messages { height: 360px; padding: 14px; }
            .msg-row { max-width: 92%; }
            .quick-section, .chat-form { padding: 12px 14px; }
            .footer-main { flex-direction: column; gap: 20px; }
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
                <span class="section-kicker">Hỗ trợ &amp; Trả lời nhanh</span>
                <h2>Hỏi đáp nhanh cùng AutoCare Hub</h2>
                <p>Chọn nhanh câu hỏi bên dưới hoặc nhập thắc mắc của bạn để nhận câu trả lời tức thì.</p>
            </div>

            <div class="faq-filter">
                <a class="faq-chip<?= $categoryInput === '' ? ' active' : '' ?>" href="<?= e(url('faq')) ?>">Tất cả</a>
                <?php foreach ($categories as $cat): ?>
                    <a class="faq-chip<?= $categoryInput === $cat ? ' active' : '' ?>" href="<?= e(url('faq?category=' . urlencode($cat))) ?>"><?= e($cat) ?></a>
                <?php endforeach; ?>
            </div>

            <div class="chat-shell" role="region" aria-label="Khung chat trả lời nhanh">
                <div class="chat-head">
                    <div class="chat-agent">
                        <div class="chat-avatar" aria-hidden="true">A</div>
                        <div>
                            <div class="chat-agent-title">Trợ lý hỗ trợ nhanh AutoCare Hub</div>
                            <div class="chat-agent-status"><span class="chat-dot" aria-hidden="true"></span>Trả lời tự động tức thì</div>
                        </div>
                    </div>
                    <div class="chat-head-actions">
                        <button type="button" class="chat-head-btn" id="chat-reset-btn">Làm mới chat</button>
                        <a class="chat-head-btn" href="<?= e(url('contact')) ?>">Gửi liên hệ trực tiếp →</a>
                    </div>
                </div>

                <div class="chat-messages" id="chat-messages" aria-live="polite"></div>

                <div class="quick-section">
                    <div class="quick-label">Câu hỏi trả lời nhanh</div>
                    <div class="quick-list" id="quick-replies">
                        <?php if ($faqs === []): ?>
                            <span style="color:var(--muted);font-size:.86rem">Hiện chưa có câu hỏi nào trong danh mục này.</span>
                        <?php else: ?>
                            <?php foreach ($faqs as $faq): ?>
                                <button type="button" class="quick-btn" data-faq-id="<?= (int) $faq['id'] ?>">
                                    <?= e($faq['question']) ?>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <form class="chat-form" id="chat-form" autocomplete="off">
                    <input
                        type="text"
                        id="chat-input"
                        class="chat-input"
                        placeholder="Nhập câu hỏi của bạn (vd: hủy lịch, thanh toán, giao nhận xe)..."
                        aria-label="Nhập câu hỏi của bạn"
                        maxlength="255"
                    >
                    <button type="submit" class="chat-send">Gửi</button>
                </form>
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
    const faqs = <?= $faqJson ?>;
    const contactUrl = <?= json_encode(url('contact'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    const userGreetingName = <?= json_encode($userName, JSON_UNESCAPED_UNICODE) ?>;

    const messagesEl = document.getElementById('chat-messages');
    const quickRepliesEl = document.getElementById('quick-replies');
    const formEl = document.getElementById('chat-form');
    const inputEl = document.getElementById('chat-input');
    const resetBtn = document.getElementById('chat-reset-btn');

    const normalize = (text) => text
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/[^a-z0-9\s]/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();

    const formatTime = () => {
        const now = new Date();
        return now.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
    };

    const appendMessage = (sender, text, options = {}) => {
        const row = document.createElement('div');
        row.className = 'msg-row ' + sender;

        const bubble = document.createElement('div');
        bubble.className = 'msg-bubble';
        bubble.textContent = text;

        if (options.ctaLabel && options.ctaHref) {
            const br = document.createElement('br');
            const link = document.createElement('a');
            link.className = 'msg-cta';
            link.href = options.ctaHref;
            link.textContent = options.ctaLabel;
            bubble.appendChild(br);
            bubble.appendChild(link);
        }

        const meta = document.createElement('div');
        meta.className = 'msg-meta';
        if (options.category) {
            const catBadge = document.createElement('span');
            catBadge.className = 'msg-cat';
            catBadge.textContent = options.category;
            meta.appendChild(catBadge);
        }
        const timeEl = document.createElement('span');
        timeEl.textContent = (sender === 'bot' ? 'AutoCare Hub · ' : 'Bạn · ') + formatTime();
        meta.appendChild(timeEl);

        row.appendChild(bubble);
        row.appendChild(meta);
        messagesEl.appendChild(row);
        messagesEl.scrollTop = messagesEl.scrollHeight;
    };

    const showWelcome = () => {
        messagesEl.innerHTML = '';
        const hello = userGreetingName
            ? 'Xin chào ' + userGreetingName + '! Bạn cần AutoCare Hub hỗ trợ vấn đề gì? Hãy chọn nhanh một câu hỏi bên dưới hoặc nhập nội dung cần hỏi nhé.'
            : 'Xin chào! Bạn cần AutoCare Hub hỗ trợ vấn đề gì? Hãy chọn nhanh một câu hỏi bên dưới hoặc nhập nội dung cần hỏi nhé.';
        appendMessage('bot', hello);
    };

    const findBestFaq = (query) => {
        const normQuery = normalize(query);
        if (!normQuery) return null;
        const tokens = normQuery.split(' ').filter((t) => t.length >= 2);
        let best = null;
        let bestScore = 0;

        for (const faq of faqs) {
            const normQ = normalize(faq.question);
            const normA = normalize(faq.answer);
            const normC = normalize(faq.category || '');
            let score = 0;

            if (normQ.includes(normQuery)) score += 10;
            if (normA.includes(normQuery)) score += 5;

            for (const token of tokens) {
                if (normQ.includes(token)) score += 3;
                if (normC.includes(token)) score += 2;
                if (normA.includes(token)) score += 1;
            }

            if (score > bestScore) {
                bestScore = score;
                best = faq;
            }
        }

        return bestScore >= 2 ? best : null;
    };

    const replyForFaq = (faq) => {
        appendMessage('bot', faq.answer, { category: faq.category || '' });
    };

    quickRepliesEl.addEventListener('click', (event) => {
        const btn = event.target.closest('.quick-btn');
        if (!btn) return;
        const faqId = Number(btn.getAttribute('data-faq-id'));
        const faq = faqs.find((item) => item.id === faqId);
        if (!faq) return;

        appendMessage('user', faq.question);
        replyForFaq(faq);
    });

    formEl.addEventListener('submit', (event) => {
        event.preventDefault();
        const text = inputEl.value.trim();
        if (!text) return;

        inputEl.value = '';
        appendMessage('user', text);

        const match = findBestFaq(text);
        if (match) {
            replyForFaq(match);
        } else {
            appendMessage(
                'bot',
                'Hiện tại mình chưa tìm thấy câu trả lời khớp chính xác trong mục Trả lời nhanh. Bạn có thể chọn câu hỏi gợi ý bên dưới hoặc gửi tin nhắn trực tiếp cho gara để được tư vấn chi tiết hơn.',
                { ctaLabel: 'Liên hệ trực tiếp với gara →', ctaHref: contactUrl }
            );
        }
    });

    resetBtn.addEventListener('click', showWelcome);
    showWelcome();
})();
</script>
</body>
</html>
