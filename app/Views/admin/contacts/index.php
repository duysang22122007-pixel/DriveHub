<?php

declare(strict_types=1);

$subjectLabels = [
    'tuvan' => 'Tư vấn',
    'lichhen' => 'Lịch hẹn',
    'baogia' => 'Báo giá',
    'khac' => 'Khác',
];
$statusLabels = [
    'new' => 'Mới',
    'read' => 'Đã xem',
    'closed' => 'Đã đóng',
];

$activeNav = 'contacts';
$pageTitle = 'Nội dung liên hệ';
$pageDescription = 'Theo dõi và xử lý các tin nhắn khách hàng gửi từ trang liên hệ.';
$content = '';
ob_start();
?>
<?php if ($success): ?><div class="notice"><?= e($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

<form class="filter-bar" method="get" action="<?= e(url('admin/contacts')) ?>">
    <div class="filter-grid">
        <div class="filter-field">
            <label for="contact-query">Tìm kiếm</label>
            <input id="contact-query" type="search" name="q" value="<?= e($keyword) ?>" placeholder="Tên, email, số điện thoại, chủ đề">
        </div>

        <?php
        $totalPages = (int) ceil($total / $perPage);
        if ($totalPages > 1):
            $baseQuery = http_build_query(array_filter([
                'q' => $keyword,
                'status' => $statusFilter,
            ], static fn (string $value): bool => $value !== ''));
            $baseQuery = $baseQuery !== '' ? '&' . $baseQuery : '';
        ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="<?= e(url('admin/contacts?page=' . ($page - 1) . $baseQuery)) ?>">Trước</a>
                <?php endif; ?>
                <span>Trang <?= (int) $page ?> / <?= (int) $totalPages ?></span>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= e(url('admin/contacts?page=' . ($page + 1) . $baseQuery)) ?>">Sau</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="filter-field">
            <label for="contact-status">Trạng thái</label>
            <select id="contact-status" name="status">
                <option value="">Tất cả</option>
                <?php foreach ($statusLabels as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button class="btn-search" type="submit">Lọc</button>
            <a class="btn-reset" href="<?= e(url('admin/contacts')) ?>">Xóa lọc</a>
        </div>
    </div>
</form>

<div class="table-wrap">
    <table class="data-table">
        <thead>
        <tr>
            <th>Khách hàng</th>
            <th>Chủ đề</th>
            <th>Nội dung</th>
            <th>Thời gian</th>
            <th>Trạng thái</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($items === []): ?>
            <tr><td colspan="5" class="empty">Chưa có nội dung liên hệ phù hợp.</td></tr>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <span class="cell-main"><?= e($item['full_name']) ?></span>
                        <span class="cell-sub"><?= e($item['email']) ?> · <?= e($item['phone']) ?></span>
                    </td>
                    <td><?= e($subjectLabels[$item['subject']] ?? $item['subject']) ?></td>
                    <td class="note"><?= e($item['message']) ?></td>
                    <td><?= e((new DateTimeImmutable((string) $item['created_at']))->format('d/m/Y H:i')) ?></td>
                    <td>
                        <form method="post" action="<?= e(url('admin/contacts/' . $item['id'] . '/status')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <select name="status" aria-label="Trạng thái liên hệ">
                                <?php foreach ($statusLabels as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $item['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="button small" type="submit">Cập nhật</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/_layout.php';
