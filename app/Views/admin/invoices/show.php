<?php

declare(strict_types=1);

$pageTitle = 'Hóa đơn ' . $invoice['invoice_code'];
$activeNav = 'invoices';
$pageEyebrow = 'Hóa đơn & Thanh toán';
$pageDescription = 'Phiếu sửa chữa ' . $invoice['ticket_code'] . ' · Lịch hẹn ' . $invoice['appointment_code'];
$pageActions = '<a class="button secondary" href="' . e(url('admin/invoices')) . '">← Danh sách hóa đơn</a>'
    . '<a class="button secondary" href="' . e(url('admin/tickets/' . (int) $invoice['ticket_id'])) . '">Mở phiếu sửa chữa</a>'
    . '<button class="button" type="button" onclick="window.print()">In hóa đơn</button>';

$invStatus = (string) $invoice['status'];
$subtotal = (float) $invoice['subtotal'];
$discount = (float) $invoice['discount'];
$totalAmount = (float) $invoice['total_amount'];
$amountPaid = (float) $invoice['amount_paid'];
$remaining = max(0.0, $totalAmount - $amountPaid);

$statusBadgeMap = [
    'unpaid' => 'pending',
    'partial' => 'pending',
    'paid' => 'confirmed',
    'cancelled' => 'cancelled',
];

$paymentBadgeMap = [
    'pending' => 'pending',
    'success' => 'confirmed',
    'failed' => 'rejected',
    'refunded' => 'cancelled',
];

ob_start();
?>
<?php if (is_string($success) && $success !== ''): ?><p class="notice" role="status"><?= e($success) ?></p><?php endif; ?>
<?php if (is_string($error) && $error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>

<div class="detail-layout">
    <div>
        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">Thông tin hóa đơn <?= e($invoice['invoice_code']) ?></h2>
                    <p class="panel-description">Lập ngày <?= e(date('d/m/Y H:i', strtotime((string) $invoice['created_at']))) ?></p>
                </div>
                <script src="<?= e(url('assets/vnd-format.js')) ?>" defer></script>
                <span class="status <?= e($statusBadgeMap[$invStatus] ?? 'pending') ?>"><?= e($invoiceStatuses[$invStatus] ?? $invStatus) ?></span>
            </div>
            <div class="panel-body">
                <dl class="detail-summary">
                    <div class="detail-item"><dt class="detail-label">Khách hàng</dt><dd class="detail-value"><strong><?= e($invoice['customer_name']) ?></strong><br><?= e($invoice['customer_phone'] ?: 'Chưa có SĐT') ?> · <?= e($invoice['customer_email']) ?></dd></div>
                    <div class="detail-item"><dt class="detail-label">Phương tiện</dt><dd class="detail-value"><strong><?= e($invoice['brand_name'] . ' ' . $invoice['model']) ?></strong><br><?= e($invoice['license_plate']) ?> · Odo <?= number_format((int) $invoice['mileage'], 0, ',', '.') ?> km</dd></div>
                    <div class="detail-item"><dt class="detail-label">Tạm tính</dt><dd class="detail-value"><strong><?= number_format($subtotal, 0, ',', '.') ?> ₫</strong></dd></div>
                    <div class="detail-item"><dt class="detail-label">Giảm giá</dt><dd class="detail-value"><?= number_format($discount, 0, ',', '.') ?> ₫</dd></div>
                    <div class="detail-item"><dt class="detail-label">Tổng tiền hóa đơn</dt><dd class="detail-value"><strong style="font-size:1.15rem;color:#123b5d;"><?= number_format($totalAmount, 0, ',', '.') ?> ₫</strong></dd></div>
                    <div class="detail-item"><dt class="detail-label">Đã thanh toán / Còn lại</dt><dd class="detail-value"><strong style="color:#067647;"><?= number_format($amountPaid, 0, ',', '.') ?> ₫</strong> / Còn <strong><?= number_format($remaining, 0, ',', '.') ?> ₫</strong></dd></div>
                </dl>

                <h3 style="margin:20px 0 10px;color:#123b5d;font-size:.96rem;">Chi tiết hạng mục &amp; dịch vụ</h3>
                <div class="table-wrap">
                    <table class="data-table" style="min-width:600px;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tên hạng mục / Dịch vụ</th>
                                <th>Loại</th>
                                <th>SL</th>
                                <th style="text-align:right">Đơn giá</th>
                                <th style="text-align:right">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $idx => $line): ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td><strong><?= e($line['item_name']) ?></strong></td>
                                    <td><?= $line['item_type'] === 'service' ? 'Dịch vụ' : ($line['item_type'] === 'part' ? 'Phụ tùng / Vật tư' : 'Khác') ?></td>
                                    <td><?= (int) $line['quantity'] ?></td>
                                    <td style="text-align:right"><?= number_format((float) $line['unit_price'], 0, ',', '.') ?> ₫</td>
                                    <td style="text-align:right"><strong><?= number_format((float) $line['total_price'], 0, ',', '.') ?> ₫</strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">Lịch sử giao dịch thanh toán</h2>
                    <p class="panel-description">Ghi nhận phương thức thanh toán và cập nhật trạng thái từng giao dịch.</p>
                </div>
            </div>
            <div class="panel-body">
                <?php if ($payments === []): ?>
                    <div class="empty-state">Chưa có giao dịch thanh toán nào cho hóa đơn này.</div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table" style="min-width:680px;">
                            <thead>
                                <tr>
                                    <th>Mã thanh toán</th>
                                    <th>Phương thức</th>
                                    <th>Mã GD</th>
                                    <th style="text-align:right">Số tiền</th>
                                    <th>Trạng thái</th>
                                    <th>Thời gian</th>
                                    <th>Cập nhật trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $pay): ?>
                                    <?php $pStatus = (string) $pay['status']; ?>
                                    <tr>
                                        <td><strong><?= e($pay['payment_code']) ?></strong></td>
                                        <td><?= e($paymentMethods[$pay['payment_method']] ?? $pay['payment_method']) ?></td>
                                        <td><?= e($pay['transaction_code'] ?: '—') ?></td>
                                        <td style="text-align:right"><strong style="color:#067647;"><?= number_format((float) $pay['amount'], 0, ',', '.') ?> ₫</strong></td>
                                        <td><span class="status <?= e($paymentBadgeMap[$pStatus] ?? 'pending') ?>"><?= e($paymentStatuses[$pStatus] ?? $pStatus) ?></span></td>
                                        <td><?= !empty($pay['paid_at']) ? date('d/m/Y H:i', strtotime((string) $pay['paid_at'])) : date('d/m/Y H:i', strtotime((string) $pay['created_at'])) ?></td>
                                        <td>
                                            <?php if ($invStatus !== 'cancelled'): ?>
                                                <form method="post" action="<?= e(url('admin/invoices/' . (int) $invoice['id'] . '/payments/' . (int) $pay['id'] . '/status')) ?>" class="inline-form" style="gap:6px;align-items:center;">
                                                    <?= csrf_field() ?>
                                                    <select name="status" aria-label="Trạng thái thanh toán" style="min-height:32px;padding:4px 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:12px;">
                                                        <?php foreach ($paymentStatuses as $psKey => $psLabel): ?>
                                                            <option value="<?= e($psKey) ?>" <?= $pStatus === $psKey ? 'selected' : '' ?>><?= e($psLabel) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button class="button secondary small" type="submit">Cập nhật</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <aside class="side-panel">
        <?php if ($invStatus !== 'paid' && $invStatus !== 'cancelled'): ?>
            <section class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title">Ghi nhận thanh toán</h2>
                        <p class="panel-description">Còn phải thu: <strong><?= number_format($remaining, 0, ',', '.') ?> ₫</strong>. DriveHub demo: trạng thái giao dịch không xác minh tiền đã vào tài khoản.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <form method="post" action="<?= e(url('admin/invoices/' . (int) $invoice['id'] . '/payment')) ?>" style="display:grid;gap:12px;">
                        <?= csrf_field() ?>
                        <div class="field">
                            <label for="pay-method">Phương thức thanh toán</label>
                            <select id="pay-method" name="payment_method" required>
                                <?php foreach ($paymentMethods as $mKey => $mLabel): ?>
                                    <option value="<?= e($mKey) ?>"><?= e($mLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="pay-amount">Số tiền (₫)</label>
                            <input id="pay-amount" name="amount" type="text" inputmode="numeric" data-vnd-input value="<?= (int) round($remaining) ?>" required>
                        </div>
                        <div class="field">
                            <label for="pay-status">Trạng thái giao dịch</label>
                            <select id="pay-status" name="payment_status">
                                <option value="success">Thành công (mô phỏng)</option>
                                <option value="pending">Chờ xác nhận</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="pay-tx">Mã giao dịch (tùy chọn)</label>
                            <input id="pay-tx" name="transaction_code" maxlength="150" placeholder="VD: VNPAY123456">
                        </div>
                        <button class="button" type="submit">Ghi nhận thanh toán</button>
                    </form>
                </div>
            </section>
        <?php endif; ?>

        <section class="panel" style="margin-top:16px;">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">Quản lý hóa đơn</h2>
                    <p class="panel-description">Đồng bộ lại hạng mục, giảm giá hoặc hủy hóa đơn chưa thanh toán.</p>
                </div>
            </div>
            <div class="panel-body" style="display:grid;gap:12px;">
                <?php if ($invStatus === 'unpaid' && $amountPaid <= 0): ?>
                    <form method="post" action="<?= e(url('admin/invoices/' . (int) $invoice['id'] . '/sync')) ?>" style="display:grid;gap:10px;">
                        <?= csrf_field() ?>
                        <div class="field">
                            <label for="sync-discount">Giảm giá (₫)</label>
                            <input id="sync-discount" name="discount" type="text" inputmode="numeric" data-vnd-input value="<?= (int) $discount ?>">
                        </div>
                        <button class="button secondary" type="submit">Tính lại tổng &amp; đồng bộ hạng mục</button>
                    </form>
                    <form method="post" action="<?= e(url('admin/invoices/' . (int) $invoice['id'] . '/status')) ?>" onsubmit="return confirm('Hủy hóa đơn này?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="cancelled">
                        <button class="button danger" type="submit" style="width:100%;">Hủy hóa đơn</button>
                    </form>
                <?php elseif ($invStatus === 'cancelled'): ?>
                    <form method="post" action="<?= e(url('admin/invoices/' . (int) $invoice['id'] . '/status')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="unpaid">
                        <button class="button secondary" type="submit" style="width:100%;">Khôi phục hóa đơn</button>
                    </form>
                <?php else: ?>
                    <p class="muted" style="margin:0;">Hóa đơn có giao dịch ở trạng thái thành công (mô phỏng). Để điều chỉnh trạng thái, hãy cập nhật giao dịch ở bảng bên trái.</p>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</div>
<?php
$content = ob_get_clean();
require BASE_PATH . '/app/Views/admin/_layout.php';
