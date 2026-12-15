<?php

declare(strict_types=1);

$pageTitle = 'Hóa đơn & Thanh toán';
$activeNav = 'invoices';
$pageEyebrow = 'Vận hành';
$pageDescription = 'Lập hóa đơn từ phiếu sửa chữa, tính tổng tiền, ghi nhận phương thức và cập nhật trạng thái thanh toán.';
$pageActions = '<a class="button secondary" href="' . e(url('admin/tickets')) . '">Phiếu sửa chữa</a>';

$statusClass = [
    'unpaid' => 'pending',
    'partial' => 'pending',
    'paid' => 'confirmed',
    'cancelled' => 'cancelled',
];

$filters = [
    'q' => $q,
    'status' => $statusFilter,
    'from_date' => $fromDate,
    'to_date' => $toDate,
];

ob_start();
?>
<?php foreach ($errors as $errorMessage): ?><p class="notice error" role="alert"><?= e($errorMessage) ?></p><?php endforeach; ?>
<?php if (is_string($success) && $success !== ''): ?><p class="notice" role="status"><?= e($success) ?></p><?php endif; ?>
<?php if (is_string($error) && $error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>

<section class="metrics-grid" aria-label="Thống kê hóa đơn">
    <article class="metric">
        <div class="metric-top"><p class="metric-label">Tổng hóa đơn</p></div>
        <p class="metric-value"><?= e((string) $summary['total_count']) ?></p>
        <p class="metric-note">Hóa đơn đã lập từ phiếu sửa chữa</p>
    </article>
    <article class="metric revenue">
        <div class="metric-top"><p class="metric-label">Ghi nhận thành công (demo)</p></div>
        <p class="metric-value"><?= e(number_format((float) $summary['total_collected'], 0, ',', '.')) ?> ₫</p>
        <p class="metric-note">Trạng thái mô phỏng; trên tổng <?= e(number_format((float) $summary['total_billed'], 0, ',', '.')) ?> ₫ phải thu</p>
    </article>
    <article class="metric">
        <div class="metric-top"><p class="metric-label">Đã thanh toán đủ</p></div>
        <p class="metric-value"><?= e((string) $summary['paid_count']) ?></p>
        <p class="metric-note">Hóa đơn hoàn tất thanh toán</p>
    </article>
    <article class="metric pending">
        <div class="metric-top"><p class="metric-label">Chờ thanh toán</p></div>
        <p class="metric-value"><?= e((string) $summary['unpaid_or_partial_count']) ?></p>
        <p class="metric-note">Chưa thanh toán hoặc thanh toán một phần</p>
    </article>
</section>

<?php if ($pendingTickets !== []): ?>
<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Tạo hóa đơn nhanh từ phiếu sửa chữa</h2>
            <p class="panel-description">Chọn phiếu sửa chữa đã có hạng mục để tổng hợp chi phí và lập hóa đơn mới.</p>
        </div>
        <script src="<?= e(url('assets/vnd-format.js')) ?>" defer></script>
    </div>
    <div class="panel-body">
        <form method="post" action="<?= e(url('admin/invoices')) ?>" class="form-grid">
            <?= csrf_field() ?>
            <div class="field" style="grid-column:span 2">
                <label for="invoice-ticket-id">Phiếu sửa chữa</label>
                <select id="invoice-ticket-id" name="ticket_id" required>
                    <option value="">-- Chọn phiếu sửa chữa --</option>
                    <?php foreach ($pendingTickets as $pt): ?>
                        <option value="<?= (int) $pt['id'] ?>">
                            <?= e($pt['ticket_code']) ?> · <?= e($pt['customer_name']) ?> · <?= e($pt['brand_name'] . ' ' . $pt['model']) ?> (<?= e($pt['license_plate']) ?>) — <?= (int) $pt['item_count'] ?> hạng mục (<?= e(number_format((float) $pt['estimated_total'], 0, ',', '.')) ?> ₫)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="invoice-discount">Giảm giá (₫)</label>
                <input id="invoice-discount" name="discount" type="text" inputmode="numeric" data-vnd-input value="0">
            </div>
            <div class="form-actions">
                <button class="button" type="submit">Lập hóa đơn</button>
            </div>
        </form>
    </div>
</section>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Danh sách hóa đơn</h2>
            <p class="panel-description">Tìm thấy <strong><?= e((string) $total) ?></strong> hóa đơn · Trang <?= e((string) $page) ?>/<?= e((string) $pageCount) ?></p>
        </div>
    </div>
    <div class="panel-body">
        <form method="get" action="<?= e(url('admin/invoices')) ?>" class="filter-bar">
            <div class="filter-field" style="flex:2;min-width:210px">
                <label for="inv-q">Tìm kiếm</label>
                <input id="inv-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Mã hóa đơn, mã phiếu, tên khách, SĐT, biển số...">
            </div>
            <div class="filter-field" style="min-width:155px">
                <label for="inv-status">Trạng thái</label>
                <select id="inv-status" name="status">
                    <option value="">Tất cả</option>
                    <?php foreach ($statuses as $sKey => $sLabel): ?>
                        <option value="<?= e($sKey) ?>" <?= $statusFilter === $sKey ? 'selected' : '' ?>><?= e($sLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field" style="min-width:140px">
                <label for="inv-from">Từ ngày</label>
                <input id="inv-from" type="date" name="from_date" value="<?= e($fromDate) ?>">
            </div>
            <div class="filter-field" style="min-width:140px">
                <label for="inv-to">Đến ngày</label>
                <input id="inv-to" type="date" name="to_date" value="<?= e($toDate) ?>">
            </div>
            <div class="filter-actions" style="align-self:end">
                <button class="btn-search" type="submit">Lọc</button>
                <?php if ($q !== '' || $statusFilter !== '' || $fromDate !== '' || $toDate !== ''): ?>
                    <a class="btn-reset" href="<?= e(url('admin/invoices')) ?>">Xóa lọc</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="table-wrap">
            <?php if ($invoices === []): ?>
                <div class="empty-state">Chưa có hóa đơn nào phù hợp với bộ lọc.</div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Mã hóa đơn</th>
                            <th>Phiếu / Lịch hẹn</th>
                            <th>Khách hàng &amp; Xe</th>
                            <th>Tổng phải thu</th>
                            <th>Đã thanh toán</th>
                            <th>Trạng thái</th>
                            <th>Ngày lập</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $inv): ?>
                            <?php
                                $totalAmt = (float) $inv['total_amount'];
                                $paidAmt = (float) $inv['amount_paid'];
                                $remainAmt = max(0.0, $totalAmt - $paidAmt);
                                $invStatus = (string) $inv['status'];
                            ?>
                            <tr>
                                <td>
                                    <p class="code"><a class="link" href="<?= e(url('admin/invoices/' . (int) $inv['id'])) ?>"><?= e($inv['invoice_code']) ?></a></p>
                                    <p class="cell-sub"><?= (int) $inv['payment_count'] ?> giao dịch</p>
                                </td>
                                <td>
                                    <p class="cell-main"><a class="link" href="<?= e(url('admin/tickets/' . (int) $inv['ticket_id'])) ?>"><?= e($inv['ticket_code']) ?></a></p>
                                    <p class="cell-sub"><?= e($inv['appointment_code']) ?></p>
                                </td>
                                <td>
                                    <p class="cell-main"><?= e($inv['customer_name']) ?></p>
                                    <p class="cell-sub"><?= e($inv['brand_name'] . ' ' . $inv['model']) ?> · <?= e($inv['license_plate']) ?></p>
                                </td>
                                <td>
                                    <strong style="color:#123b5d;"><?= e(number_format($totalAmt, 0, ',', '.')) ?> ₫</strong>
                                    <?php if ((float) $inv['discount'] > 0): ?>
                                        <div class="cell-sub">Giảm <?= e(number_format((float) $inv['discount'], 0, ',', '.')) ?> ₫</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong style="color:#067647;"><?= e(number_format($paidAmt, 0, ',', '.')) ?> ₫</strong>
                                    <?php if ($remainAmt > 0 && $invStatus !== 'cancelled'): ?>
                                        <div class="cell-sub">Còn <?= e(number_format($remainAmt, 0, ',', '.')) ?> ₫</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status <?= e($statusClass[$invStatus] ?? 'pending') ?>"><?= e($statuses[$invStatus] ?? $invStatus) ?></span>
                                </td>
                                <td><?= e(date('d/m/Y H:i', strtotime((string) $inv['created_at']))) ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="button small" href="<?= e(url('admin/invoices/' . (int) $inv['id'])) ?>">Chi tiết &amp; Thanh toán</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <?php if ($pageCount > 1): ?>
            <nav class="pagination" aria-label="Phân trang">
                <?php if ($page > 1): ?><a href="<?= e(url('admin/invoices') . '?' . http_build_query($filters + ['page' => $page - 1])) ?>">← Trước</a><?php endif; ?>
                <span>Trang <?= e((string) $page) ?> / <?= e((string) $pageCount) ?></span>
                <?php if ($page < $pageCount): ?><a href="<?= e(url('admin/invoices') . '?' . http_build_query($filters + ['page' => $page + 1])) ?>">Sau →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
require BASE_PATH . '/app/Views/admin/_layout.php';
