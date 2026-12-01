<?php

declare(strict_types=1);

$pageTitle = 'Chi tiết phương tiện';
$activeNav = 'customers';
$pageEyebrow = 'Phương tiện khách hàng';
$pageDescription = $vehicle['brand_name'] . ' ' . $vehicle['model'] . ' · ' . $vehicle['license_plate'];
$pageActions = '<a class="button secondary" href="' . e(url('admin/vehicles?customer_id=' . (int) $customer['id'])) . '">← Danh sách xe</a>'
    . '<a class="button" href="' . e(url('admin/vehicles/' . (int) $customer['id'] . '/' . (int) $vehicle['id'] . '/edit')) . '">Sửa phương tiện</a>';

ob_start();
?>
<?php if (is_string($success) && $success !== ''): ?><p class="notice" role="status"><?= e($success) ?></p><?php endif; ?>
<?php if (is_string($error) && $error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
<section class="panel">
    <div class="panel-head"><div><h2 class="panel-title">Thông tin phương tiện</h2><p class="panel-description">Chủ sở hữu và thông tin đăng ký hiện tại.</p></div></div>
    <div class="panel-body">
        <dl class="detail-summary">
            <div class="detail-item"><dt class="detail-label">Khách hàng</dt><dd class="detail-value"><strong><?= e($customer['full_name']) ?></strong><br><?= e($customer['email']) ?> · <?= e($customer['phone'] ?? 'Chưa có số điện thoại') ?></dd></div>
            <div class="detail-item"><dt class="detail-label">Phương tiện</dt><dd class="detail-value"><?= e($vehicle['brand_name']) ?> <?= e($vehicle['model']) ?></dd></div>
            <div class="detail-item"><dt class="detail-label">Biển số</dt><dd class="detail-value"><?= e($vehicle['license_plate']) ?></dd></div>
            <div class="detail-item"><dt class="detail-label">Năm sản xuất</dt><dd class="detail-value"><?= e($vehicle['manufacture_year'] ?: 'Chưa cập nhật') ?></dd></div>
            <div class="detail-item"><dt class="detail-label">Màu sắc</dt><dd class="detail-value"><?= e($vehicle['color'] ?: 'Chưa cập nhật') ?></dd></div>
            <div class="detail-item"><dt class="detail-label">Số km hiện tại</dt><dd class="detail-value"><?= e(number_format((int) $vehicle['current_mileage'], 0, ',', '.')) ?> km</dd></div>
        </dl>
    </div>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Lịch sử bảo dưỡng &amp; sửa chữa</h2>
            <p class="panel-description">Toàn bộ các lần tiếp nhận, hạng mục đã thực hiện, chi phí và nhật ký bảo dưỡng của xe.</p>
        </div>
    </div>
    <div class="panel-body">
        <?php if (empty($maintenanceHistory)): ?>
            <div class="empty-state">Xe này chưa có lịch sử bảo dưỡng hoặc phiếu sửa chữa nào.</div>
        <?php else: ?>
            <div style="display:grid;gap:16px;">
                <?php foreach ($maintenanceHistory as $entry): ?>
                    <?php
                        $tStatus = (string) $entry['status'];
                        $tLabel = $ticketStatuses[$tStatus] ?? $tStatus;
                        $invStatus = $entry['invoice_status'] ?? null;
                    ?>
                    <article style="border:1px solid #e3eaf1;border-radius:10px;padding:16px;background:#fff;">
                        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:12px;">
                            <div>
                                <a class="link" href="<?= e(url('admin/tickets/' . (int) $entry['id'])) ?>" style="font-size:15px;">Phiếu <?= e($entry['ticket_code']) ?></a>
                                <span class="muted"> · Lịch hẹn <?= e($entry['appointment_code']) ?></span>
                                <div class="muted" style="margin-top:4px;">
                                    Tiếp nhận: <?= e(date('d/m/Y H:i', strtotime((string) $entry['received_at']))) ?>
                                    <?php if (!empty($entry['completed_at'])): ?>
                                        · Hoàn thành: <?= e(date('d/m/Y H:i', strtotime((string) $entry['completed_at']))) ?>
                                    <?php endif; ?>
                                    · Số km: <strong><?= number_format((int) $entry['mileage'], 0, ',', '.') ?> km</strong>
                                </div>
                            </div>
                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                <span class="status <?= e($tStatus === 'completed' ? 'completed' : ($tStatus === 'cancelled' ? 'cancelled' : 'checked-in')) ?>"><?= e($tLabel) ?></span>
                                <?php if ($invStatus !== null): ?>
                                    <span class="status <?= e($invStatus === 'paid' ? 'confirmed' : ($invStatus === 'cancelled' ? 'cancelled' : 'pending')) ?>">
                                        HĐ <?= e($entry['invoice_code']) ?>: <?= e($invoiceStatuses[$invStatus] ?? $invStatus) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($entry['diagnosis']) || !empty($entry['result'])): ?>
                            <div style="background:#f8fafc;border-radius:8px;padding:10px 12px;margin-bottom:12px;font-size:13px;">
                                <?php if (!empty($entry['diagnosis'])): ?>
                                    <div><strong>Chẩn đoán:</strong> <?= nl2br(e($entry['diagnosis'])) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($entry['result'])): ?>
                                    <div style="margin-top:4px;"><strong>Kết quả xử lý:</strong> <?= nl2br(e($entry['result'])) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($entry['items'])): ?>
                            <div class="table-wrap" style="margin-bottom:12px;">
                                <table class="data-table" style="min-width:600px;">
                                    <thead>
                                        <tr>
                                            <th>Hạng mục / Phụ tùng</th>
                                            <th>SL</th>
                                            <th>Đơn giá</th>
                                            <th>Thành tiền</th>
                                            <th>Trạng thái</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($entry['items'] as $item): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= e($item['item_name']) ?></strong>
                                                    <?php if (!empty($item['description'])): ?><div class="cell-sub"><?= e($item['description']) ?></div><?php endif; ?>
                                                </td>
                                                <td><?= (int) $item['quantity'] ?></td>
                                                <td><?= number_format((float) $item['unit_price'], 0, ',', '.') ?> ₫</td>
                                                <td><strong><?= number_format((float) $item['line_total'], 0, ',', '.') ?> ₫</strong></td>
                                                <td><?= e($itemStatuses[$item['status']] ?? $item['status']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;font-size:13px;">
                            <span class="muted">
                                Tổng chi phí phiếu: <strong style="color:#067647;"><?= number_format((float) $entry['total_cost'], 0, ',', '.') ?> ₫</strong>
                                <?php if (!empty($entry['invoice_total'])): ?>
                                    · Hóa đơn: <strong><?= number_format((float) $entry['invoice_total'], 0, ',', '.') ?> ₫</strong>
                                <?php endif; ?>
                            </span>
                            <a class="button small secondary" href="<?= e(url('admin/tickets/' . (int) $entry['id'])) ?>">Mở phiếu sửa chữa →</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
require BASE_PATH . '/app/Views/admin/_layout.php';
