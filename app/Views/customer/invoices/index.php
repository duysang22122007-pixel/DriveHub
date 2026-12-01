<?php

declare(strict_types=1);

$invoiceBadgeClass = [
    'unpaid' => 'pending',
    'partial' => 'pending',
    'paid' => 'completed',
    'cancelled' => 'cancelled',
];

$paymentBadgeClass = [
    'pending' => 'pending',
    'success' => 'completed',
    'failed' => 'rejected',
    'refunded' => 'cancelled',
];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hóa đơn &amp; Lịch sử thanh toán | AutoCare Hub</title>
    <?php require __DIR__ . '/../appointments/_styles.php'; ?>
    <style>
        .stats-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:20px}
        .stat-box{background:#fff;border:1px solid #e3eaf1;border-radius:14px;padding:18px;box-shadow:0 7px 22px #123b5d07}
        .stat-box small{display:block;color:#667788;font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
        .stat-box strong{display:block;margin-top:8px;color:#123b5d;font-size:1.5rem}
        .table-wrap{overflow:auto;border:1px solid #e3eaf1;border-radius:12px;background:#fff}
        .cust-table{width:100%;min-width:740px;border-collapse:collapse;font-size:.9rem;text-align:left}
        .cust-table th,.cust-table td{padding:12px 14px;border-bottom:1px solid #edf1f5;vertical-align:middle}
        .cust-table th{background:#f8fafc;color:#526678;font-size:.75rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
        .cust-table tr:last-child td{border-bottom:0}
        @media(max-width:760px){.stats-row{grid-template-columns:1fr}}
    </style>
</head>
<body>
<?php
$activeCustomerNav = 'invoices';
require __DIR__ . '/../../partials/customer-header.php';
?>
<main>
    <div class="page-heading">
        <div>
            <span class="eyebrow">Tài chính &amp; Giao dịch</span>
            <h1>Hóa đơn &amp; Lịch sử thanh toán</h1>
            <p>Xem toàn bộ hóa đơn sửa chữa và chi tiết các lần thanh toán của bạn tại AutoCare Hub.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="button secondary" href="<?= e(url('repairs')) ?>">Tiến độ sửa chữa</a>
            <a class="button secondary" href="<?= e(url('appointments')) ?>">Lịch hẹn của tôi</a>
        </div>
    </div>

    <section class="stats-row" aria-label="Tổng quan thanh toán">
        <article class="stat-box">
            <small>Tổng giá trị hóa đơn</small>
            <strong><?= e(number_format($totalBilled, 0, ',', '.')) ?> ₫</strong>
        </article>
        <article class="stat-box">
            <small>Đã thanh toán</small>
            <strong style="color:#067647"><?= e(number_format($totalPaid, 0, ',', '.')) ?> ₫</strong>
        </article>
        <article class="stat-box">
            <small>Còn cần thanh toán</small>
            <strong style="color:#b42318"><?= e(number_format($totalRemaining, 0, ',', '.')) ?> ₫</strong>
        </article>
    </section>

    <section class="panel" style="margin-bottom:22px">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px">
            <h2 style="margin:0">Danh sách hóa đơn</h2>
            <form method="get" action="<?= e(url('invoices')) ?>" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                <select name="status" aria-label="Lọc trạng thái hóa đơn" style="min-height:38px;padding:6px 10px;border:1px solid #cbd6e1;border-radius:8px;background:#fff;font:inherit;font-size:.88rem">
                    <option value="">Tất cả trạng thái</option>
                    <?php foreach ($invoiceStatuses as $sKey => $sLabel): ?>
                        <option value="<?= e($sKey) ?>" <?= $statusFilter === $sKey ? 'selected' : '' ?>><?= e($sLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="button secondary" style="min-height:38px;padding:0 14px" type="submit">Lọc</button>
                <?php if ($statusFilter !== ''): ?><a class="button secondary" style="min-height:38px;padding:0 14px" href="<?= e(url('invoices')) ?>">Tất cả</a><?php endif; ?>
            </form>
        </div>

        <?php if ($invoices === []): ?>
            <div class="empty-state" style="padding:28px 16px">
                <strong>Chưa có hóa đơn nào</strong>
                <p>Hóa đơn sẽ được gara lập từ phiếu sửa chữa sau khi kiểm tra hoặc hoàn tất dịch vụ.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="cust-table">
                    <thead>
                        <tr>
                            <th>Mã hóa đơn</th>
                            <th>Phiếu / Xe</th>
                            <th>Tổng tiền</th>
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
                                $remain = max(0.0, $totalAmt - $paidAmt);
                                $invStatus = (string) $inv['status'];
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e($inv['invoice_code']) ?></strong>
                                    <div style="font-size:.78rem;color:#667788">Lịch <?= e($inv['appointment_code']) ?></div>
                                </td>
                                <td>
                                    <strong><?= e($inv['brand_name'] . ' ' . $inv['model']) ?></strong>
                                    <div style="font-size:.8rem;color:#667788"><?= e($inv['license_plate']) ?> · Phiếu <?= e($inv['ticket_code']) ?></div>
                                </td>
                                <td><strong><?= e(number_format($totalAmt, 0, ',', '.')) ?> ₫</strong></td>
                                <td>
                                    <strong style="color:#067647"><?= e(number_format($paidAmt, 0, ',', '.')) ?> ₫</strong>
                                    <?php if ($remain > 0 && $invStatus !== 'cancelled'): ?>
                                        <div style="font-size:.78rem;color:#b42318">Còn <?= e(number_format($remain, 0, ',', '.')) ?> ₫</div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="status <?= e($invoiceBadgeClass[$invStatus] ?? 'pending') ?>"><?= e($invoiceStatuses[$invStatus] ?? $invStatus) ?></span></td>
                                <td><?= e(date('d/m/Y H:i', strtotime((string) $inv['created_at']))) ?></td>
                                <td>
                                    <a class="button" style="min-height:34px;padding:0 12px;font-size:.82rem" href="<?= e(url('invoices/' . (int) $inv['id'])) ?>">Xem hóa đơn</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel" id="payments">
        <h2 style="margin-top:0">Lịch sử thanh toán</h2>
        <?php if ($payments === []): ?>
            <div class="empty-state" style="padding:28px 16px">
                <strong>Chưa có giao dịch thanh toán nào</strong>
                <p>Lịch sử các lần thanh toán bằng tiền mặt, chuyển khoản hoặc trực tuyến sẽ hiển thị tại đây.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="cust-table">
                    <thead>
                        <tr>
                            <th>Mã giao dịch TT</th>
                            <th>Hóa đơn / Xe</th>
                            <th>Phương thức</th>
                            <th>Mã tham chiếu</th>
                            <th>Số tiền</th>
                            <th>Trạng thái</th>
                            <th>Thời gian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $pay): ?>
                            <?php $pStatus = (string) $pay['status']; ?>
                            <tr>
                                <td><strong><?= e($pay['payment_code']) ?></strong></td>
                                <td>
                                    <a href="<?= e(url('invoices/' . (int) $pay['invoice_id'])) ?>" style="color:#2563eb;font-weight:700;text-decoration:none"><?= e($pay['invoice_code']) ?></a>
                                    <div style="font-size:.78rem;color:#667788"><?= e($pay['brand_name'] . ' ' . $pay['model']) ?> (<?= e($pay['license_plate']) ?>)</div>
                                </td>
                                <td><?= e($paymentMethods[$pay['payment_method']] ?? $pay['payment_method']) ?></td>
                                <td><?= e($pay['transaction_code'] ?: '—') ?></td>
                                <td><strong style="color:#067647"><?= e(number_format((float) $pay['amount'], 0, ',', '.')) ?> ₫</strong></td>
                                <td><span class="status <?= e($paymentBadgeClass[$pStatus] ?? 'pending') ?>"><?= e($paymentStatuses[$pStatus] ?? $pStatus) ?></span></td>
                                <td><?= !empty($pay['paid_at']) ? e(date('d/m/Y H:i', strtotime((string) $pay['paid_at']))) : e(date('d/m/Y H:i', strtotime((string) $pay['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<footer class="site-footer">AutoCare Hub · Minh bạch chi phí và lịch sử thanh toán.</footer>
</body>
</html>
