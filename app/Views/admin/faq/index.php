<?php

declare(strict_types=1);

$pageTitle = 'Quản lý câu hỏi thường gặp';
$activeNav = 'faq';
$pageEyebrow = 'Câu hỏi thường gặp';
$pageDescription = 'Quản lý danh sách câu hỏi thường gặp (FAQ) hiển thị trên trang web cho khách hàng.';

$faqs = isset($faqs) && is_array($faqs) ? $faqs : [];
$categories = isset($categories) && is_array($categories) ? $categories : [];
$keyword = isset($keyword) && is_string($keyword) ? $keyword : '';

$pageStyles = '
.faq-form-grid{display:grid;grid-template-columns:minmax(200px,1fr) minmax(260px,1.6fr) minmax(200px,1fr) 120px 100px auto;align-items:end;gap:10px}
.faq-table{width:100%;border-collapse:collapse}
.faq-table th,.faq-table td{padding:10px 12px;border-bottom:1px solid #edf1f5;vertical-align:top;text-align:left}
.faq-table th{background:var(--surface-soft);color:#5a6c7d;font-size:.72rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase}
.faq-question{font-weight:700;color:var(--navy);max-width:320px}
.faq-answer{color:var(--muted);font-size:.86rem;line-height:1.5;max-width:400px;white-space:pre-wrap;overflow-wrap:anywhere}
.faq-category{font-size:.78rem;padding:3px 8px;border-radius:6px;background:var(--blue-light);color:var(--blue);font-weight:700;display:inline-block}
.faq-category-empty{color:var(--muted);font-style:italic}
.actions{display:flex;gap:6px}
.form-field{display:grid;gap:5px}
.form-field label{color:#526678;font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
.form-field input,.form-field select,.form-field textarea{width:100%;min-height:38px;padding:7px 9px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font:inherit;font-size:.86rem}
.form-field textarea{min-height:80px;resize:vertical}
@media(max-width:900px){.faq-form-grid{grid-template-columns:1fr 1fr}.faq-form-grid .editor-actions{grid-column:1/-1}}
@media(max-width:640px){.faq-form-grid,.faq-table{grid-template-columns:1fr;display:block;width:100%}}
';

ob_start();
?>
<?php if (is_string($success) && $success !== ''): ?><p class="notice" role="status"><?= e($success) ?></p><?php endif; ?>
<?php if (is_string($error) && $error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Thêm / Cập nhật câu hỏi thường gặp</h2>
            <p class="panel-description">Câu hỏi sẽ hiển thị trên trang Câu hỏi thường gặp cho khách hàng khi trạng thái là "Hoạt động".</p>
        </div>
    </div>
    <div class="panel-body">
        <form method="post" action="<?= e(url('admin/faq/save')) ?>" class="faq-form-grid">
            <?= csrf_field() ?>
            <div class="form-field">
                <label for="faq-id">Mã câu hỏi (chỉ khi sửa)</label>
                <input type="hidden" name="faq_id" value="">
                <input type="text" id="faq-id" name="faq_id_display" readonly placeholder="Tự động sinh khi thêm mới" style="background:#f4f7fb;color:var(--muted)">
            </div>
            <div class="form-field" style="grid-column:1/-1">
                <label for="faq-question">Câu hỏi <span style="color:var(--red);">*</span></label>
                <input id="faq-question" name="question" maxlength="255" required placeholder="Ví dụ: Gara hỗ trợ đi lại xe đến nhà không?">
            </div>
            <div class="form-field" style="grid-column:1/-1">
                <label for="faq-answer">Câu trả lời <span style="color:var(--red);">*</span></label>
                <textarea id="faq-answer" name="answer" maxlength="5000" required rows="3" placeholder="Nhập câu trả lời chi tiết..."></textarea>
            </div>
            <div class="form-field">
                <label for="faq-category">Danh mục (tùy chọn)</label>
                <input id="faq-category" name="category" maxlength="100" placeholder="Ví dụ: Dịch vụ, Lịch hẹn, Hóa đơn">
            </div>
            <div class="form-field">
                <label for="faq-sort">Thứ tự hiển thị</label>
                <input type="number" id="faq-sort" name="sort_order" min="0" value="0">
            </div>
            <div class="form-field">
                <label for="faq-status">Trạng thái</label>
                <select id="faq-status" name="status">
                    <option value="1">Hoạt động</option>
                    <option value="0">Ẩn</option>
                </select>
            </div>
            <div class="form-actions" style="grid-column:1/-1;display:flex;gap:8px;">
                <button class="button" type="submit">Lưu câu hỏi</button>
                <a class="button secondary" href="<?= e(url('admin/faq')) ?>">Hủy</a>
            </div>
        </form>
    </div>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Danh sách câu hỏi thường gặp</h2>
            <p class="panel-description">Tìm kiếm, chỉnh sửa, ẩn/hiện hoặc xóa câu hỏi thường gặp.</p>
        </div>
    </div>
    <div class="panel-body">
        <form method="get" action="<?= e(url('admin/faq')) ?>" class="filter-bar">
            <input type="search" name="q" value="<?= e($keyword) ?>" placeholder="Tìm theo câu hỏi hoặc câu trả lời...">
            <div class="filter-actions">
                <button class="btn-search" type="submit">Tìm kiếm</button>
                <?php if ($keyword !== ''): ?>
                    <a class="btn-reset" href="<?= e(url('admin/faq')) ?>">Xóa lọc</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($faqs === []): ?>
            <div class="empty-state">Chưa có câu hỏi thường gặp nào.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table faq-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Câu hỏi</th>
                            <th>Câu trả lời</th>
                            <th>Danh mục</th>
                            <th>Thứ tự</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($faqs as $idx => $faq): ?>
                            <?php
                            $statusLabel = (int) $faq['status'] === 1 ? 'Hoạt động' : 'Ẩn';
                            $statusClass = (int) $faq['status'] === 1 ? 'active' : 'inactive';
                            $catDisplay = !empty($faq['category']) ? e($faq['category']) : '<span class="faq-category-empty">—</span>';
                            ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td><div class="faq-question"><?= e($faq['question']) ?></div></td>
                                <td><div class="faq-answer"><?= e($faq['answer']) ?></div></td>
                                <td><?= $catDisplay ?></td>
                                <td><?= (int) $faq['sort_order'] ?></td>
                                <td><span class="status <?= e($statusClass) ?>"><?= e($statusLabel) ?></span></td>
                                <td>
                                    <div class="actions">
                                        <button
                                            class="button secondary small"
                                            type="button"
                                            data-edit-faq
                                            data-id="<?= (int) $faq['id'] ?>"
                                            data-question="<?= e($faq['question']) ?>"
                                            data-answer="<?= e($faq['answer']) ?>"
                                            data-category="<?= e($faq['category'] ?? '') ?>"
                                            data-sort-order="<?= (int) $faq['sort_order'] ?>"
                                            data-status="<?= (int) $faq['status'] ?>"
                                        >Sửa</button>
                                        <form method="post" action="<?= e(url('admin/faq/' . (int) $faq['id'] . '/toggle')) ?>" style="display:inline;" onsubmit="return confirm('Bạn có chắc muốn <?= (int) $faq['status'] === 1 ? 'ẩn' : 'hiện lại' ?> câu hỏi này?');">
                                            <?= csrf_field() ?>
                                            <button class="button small" type="submit"><?= (int) $faq['status'] === 1 ? 'Ẩn' : 'Hiện' ?></button>
                                        </form>
                                        <form method="post" action="<?= e(url('admin/faq/' . (int) $faq['id'] . '/delete')) ?>" style="display:inline;" onsubmit="return confirm('Bạn có chắc muốn xóa câu hỏi này?');">
                                            <?= csrf_field() ?>
                                            <button class="button danger small" type="submit">Xóa</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
function editFaq(id, question, answer, category, sortOrder, status) {
    document.querySelector('input[name="faq_id"]').value = id;
    document.querySelector('#faq-id').value = 'FAQ #' + id;
    document.querySelector('#faq-question').value = question;
    document.querySelector('#faq-answer').value = answer;
    document.querySelector('#faq-category').value = category || '';
    document.querySelector('#faq-sort').value = sortOrder;
    document.querySelector('#faq-status').value = status;
    document.querySelector('button[type="submit"]').textContent = 'Cập nhật câu hỏi';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

document.querySelectorAll('[data-edit-faq]').forEach(function (button) {
    button.addEventListener('click', function () {
        editFaq(
            Number(button.dataset.id),
            button.dataset.question || '',
            button.dataset.answer || '',
            button.dataset.category || '',
            Number(button.dataset.sortOrder),
            Number(button.dataset.status)
        );
    });
});
</script>

<?php
$content = ob_get_clean();
require BASE_PATH . '/app/Views/admin/_layout.php';
