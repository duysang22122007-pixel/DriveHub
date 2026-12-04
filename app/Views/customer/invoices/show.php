<?php

declare(strict_types=1);

$invStatus = (string) $invoice['status'];
$subtotal = (float) $invoice['subtotal'];
$discount = (float) $invoice['discount'];
$totalAmount = (float) $invoice['total_amount'];
$amountPaid = (float) $invoice['amount_paid'];
$remaining = max(0.0, $totalAmount - $amountPaid);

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
    <title>Hóa đơn <?= e($invoice['invoice_code']) ?> | AutoCare Hub</title>
    <?php require __DIR__ . '/../appointments/_styles.php'; ?>
    <style>
        .invoice-paper{background:#fff;border:1px solid #e3eaf1;border-radius:16px;padding:28px;box-shadow:0 7px 22px #123b5d07}
        .invoice-header{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;padding-bottom:18px;border-bottom:1px solid #e3eaf1;margin-bottom:20px}
        .invoice-meta-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-bottom:22px}
        .invoice-box{background:#f8fafc;border:1px solid #e3eaf1;border-radius:10px;padding:14px}
        .invoice-box small{display:block;color:#667788;font-size:.76rem;font-weight:800;text-transform:uppercase;margin-bottom:4px}
        .table-wrap{overflow:auto;border:1px solid #e3eaf1;border-radius:10px;margin-bottom:18px}
        .inv-table{width:100%;min-width:600px;border-collapse:collapse;font-size:.9rem;text-align:left}
        .inv-table th,.inv-table td{padding:11px 13px;border-bottom:1px solid #edf1f5}
        .inv-table th{background:#f8fafc;color:#526678;font-size:.75rem;font-weight:800;text-transform:uppercase}
        .inv-table tr:last-child td{border-bottom:0}
        .totals-box{max-width:380px;margin-left:auto;display:grid;gap:8px;padding:16px;border:1px solid #e3eaf1;border-radius:12px;background:#f8fafc}
        .totals-row{display:flex;justify-content:space-between;gap:12px;font-size:.92rem}
        .totals-row.grand{padding-top:8px;border-top:1px solid #d1dbe5;font-size:1.08rem;font-weight:800;color:#123b5d}
        .pay-section{margin-top:24px;padding:22px;border:1px solid #d5e3f3;border-radius:14px;background:#f8fbff}
        .pay-methods{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:14px}
        .pay-option{display:flex;align-items:flex-start;gap:12px;padding:16px;border:2px solid #dce5ee;border-radius:12px;background:#fff;cursor:pointer;transition:border-color .16s ease,background .16s ease}
        .pay-option:hover{border-color:#93c5fd}
        .pay-option.is-active{border-color:#2563eb;background:#f0f6ff}
        .pay-option input{margin-top:3px;width:18px;height:18px;accent-color:#2563eb}
        .pay-panel{margin-top:16px;padding:18px;border:1px solid #dce5ee;border-radius:12px;background:#fff}
        .qr-layout{display:grid;grid-template-columns:210px minmax(0,1fr);gap:20px;align-items:center}
        .qr-box{display:grid;place-items:center;padding:12px;border:1px solid #e3eaf1;border-radius:12px;background:#fff}
        .bank-info{display:grid;gap:8px;font-size:.9rem;color:#253f55}
        .bank-row{display:flex;justify-content:space-between;gap:12px;padding:6px 0;border-bottom:1px dashed #e7edf3}
        .bank-row:last-child{border-bottom:0}
        @media(max-width:680px){.invoice-meta-grid,.pay-methods,.qr-layout{grid-template-columns:1fr}.totals-box{max-width:none}}
        @media print{.customer-topline,.customer-site-header,.no-print,.site-footer{display:none!important}body{background:#fff}main{width:100%;padding:0}.invoice-paper{border:0;box-shadow:none;padding:0}}
    </style>
</head>
<body>
<?php
$activeCustomerNav = 'invoices';
require __DIR__ . '/../../partials/customer-header.php';
?>
<main>
    <div class="page-heading no-print">
        <div>
            <span class="eyebrow">Chi tiết hóa đơn</span>
            <h1>Hóa đơn <?= e($invoice['invoice_code']) ?></h1>
            <p>Phiếu sửa chữa <?= e($invoice['ticket_code']) ?> · Lịch hẹn <?= e($invoice['appointment_code']) ?></p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="button secondary" href="<?= e(url('invoices')) ?>">← Danh sách hóa đơn</a>
            <a class="button secondary" href="<?= e(url('appointments/' . (int) $invoice['appointment_id'])) ?>">Chi tiết lịch &amp; tiến độ</a>
            <button class="button" type="button" onclick="window.print()">In hóa đơn</button>
        </div>
    </div>

    <?php if (is_string($success ?? null) && $success !== ''): ?>
        <div class="notice no-print" role="status" style="margin-bottom:16px"><?= e($success) ?></div>
    <?php endif; ?>
    <?php if (is_string($error ?? null) && $error !== ''): ?>
        <div class="notice error no-print" role="alert" style="margin-bottom:16px"><?= e($error) ?></div>
    <?php endif; ?>

    <article class="invoice-paper">
        <div class="invoice-header">
            <div>
                <h2 style="margin:0;color:#123b5d;font-size:1.4rem">AutoCare Hub · Hóa đơn dịch vụ</h2>
                <p style="margin:6px 0 0;color:#667788;font-size:.9rem">
                    Mã hóa đơn: <strong><?= e($invoice['invoice_code']) ?></strong> · Ngày lập: <?= e(date('d/m/Y H:i', strtotime((string) $invoice['created_at']))) ?>
                </p>
            </div>
            <span class="status <?= e($invoiceBadgeClass[$invStatus] ?? 'pending') ?>"><?= e($invoiceStatuses[$invStatus] ?? $invStatus) ?></span>
        </div>

        <div class="invoice-meta-grid">
            <div class="invoice-box">
                <small>Khách hàng</small>
                <strong><?= e($invoice['customer_name']) ?></strong>
                <div style="color:#526678;font-size:.88rem;margin-top:4px"><?= e($invoice['customer_phone'] ?: 'Chưa có SĐT') ?> · <?= e($invoice['customer_email']) ?></div>
            </div>
            <div class="invoice-box">
                <small>Phương tiện &amp; Phiếu sửa chữa</small>
                <strong><?= e($invoice['brand_name'] . ' ' . $invoice['model']) ?> (<?= e($invoice['license_plate']) ?>)</strong>
                <div style="color:#526678;font-size:.88rem;margin-top:4px">
                    Phiếu <?= e($invoice['ticket_code']) ?> · Số km: <?= number_format((int) $invoice['mileage'], 0, ',', '.') ?> km
                </div>
            </div>
        </div>

        <h3 style="margin:0 0 10px;color:#123b5d">Chi tiết dịch vụ &amp; vật tư</h3>
        <div class="table-wrap">
            <table class="inv-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Hạng mục / Dịch vụ</th>
                        <th>Loại</th>
                        <th style="text-align:center">SL</th>
                        <th style="text-align:right">Đơn giá</th>
                        <th style="text-align:right">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $idx => $line): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><strong><?= e($line['item_name']) ?></strong></td>
                            <td><?= $line['item_type'] === 'service' ? 'Dịch vụ' : ($line['item_type'] === 'part' ? 'Phụ tùng' : 'Khác') ?></td>
                            <td style="text-align:center"><?= (int) $line['quantity'] ?></td>
                            <td style="text-align:right"><?= number_format((float) $line['unit_price'], 0, ',', '.') ?> ₫</td>
                            <td style="text-align:right"><strong><?= number_format((float) $line['total_price'], 0, ',', '.') ?> ₫</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="totals-box">
            <div class="totals-row"><span>Tạm tính</span><strong><?= number_format($subtotal, 0, ',', '.') ?> ₫</strong></div>
            <div class="totals-row"><span>Giảm giá</span><span>-<?= number_format($discount, 0, ',', '.') ?> ₫</span></div>
            <div class="totals-row grand"><span>Tổng tiền hóa đơn</span><span><?= number_format($totalAmount, 0, ',', '.') ?> ₫</span></div>
            <div class="totals-row"><span>Đã thanh toán</span><strong style="color:#067647"><?= number_format($amountPaid, 0, ',', '.') ?> ₫</strong></div>
            <div class="totals-row"><span>Còn lại</span><strong style="color:<?= $remaining > 0 ? '#b42318' : '#067647' ?>"><?= number_format($remaining, 0, ',', '.') ?> ₫</strong></div>
        </div>

        <div style="margin-top:24px">
            <h3 style="margin:0 0 10px;color:#123b5d">Lịch sử giao dịch thanh toán của hóa đơn</h3>
            <?php if ($payments === []): ?>
                <p class="muted" style="margin:0">Chưa ghi nhận giao dịch thanh toán nào cho hóa đơn này.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="inv-table">
                        <thead>
                            <tr>
                                <th>Mã thanh toán</th>
                                <th>Phương thức</th>
                                <th>Mã GD</th>
                                <th style="text-align:right">Số tiền</th>
                                <th>Trạng thái</th>
                                <th>Thời gian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $pay): ?>
                                <?php $pStatus = (string) $pay['status']; ?>
                                <tr>
                                    <td><strong><?= e($pay['payment_code']) ?></strong></td>
                                    <td><?= e($paymentMethods[$pay['payment_method']] ?? $pay['payment_method']) ?></td>
                                    <td><?= e($pay['transaction_code'] ?: '—') ?></td>
                                    <td style="text-align:right"><strong style="color:#067647"><?= number_format((float) $pay['amount'], 0, ',', '.') ?> ₫</strong></td>
                                    <td><span class="status <?= e($paymentBadgeClass[$pStatus] ?? 'pending') ?>"><?= e($paymentStatuses[$pStatus] ?? $pStatus) ?></span></td>
                                    <td><?= !empty($pay['paid_at']) ? e(date('d/m/Y H:i', strtotime((string) $pay['paid_at']))) : e(date('d/m/Y H:i', strtotime((string) $pay['created_at']))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($remaining > 0 && $invStatus !== 'cancelled'): ?>
            <?php
            $paymentAmount = $remaining;
            $paymentReference = (string) $invoice['invoice_code'] . ' ' . (string) $invoice['license_plate'];
            $paymentInvoiceId = (int) $invoice['id'];
            require __DIR__ . '/../partials/payment-options.php';
            ?>
        <?php endif; ?>

        <?php if ($invStatus === 'paid' && $review === null): ?>
            <div class="no-print" style="margin-top:20px;padding:16px;border:1px solid #c9f0d9;border-radius:12px;background:#ecfdf3;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                <div>
                    <strong style="color:#067647">Hóa đơn đã thanh toán hoàn tất!</strong>
                    <div style="font-size:.88rem;color:#253f55">Bạn có thể gửi đánh giá trải nghiệm dịch vụ ngay bây giờ.</div>
                </div>
                <a class="button" href="<?= e(url('appointments/' . (int) $invoice['appointment_id'] . '#review-form')) ?>">Gửi đánh giá →</a>
            </div>
        <?php endif; ?>
    </article>
</main>
<footer class="site-footer no-print">AutoCare Hub · Hóa đơn điện tử dịch vụ gara.</footer>
</body>
</html>
