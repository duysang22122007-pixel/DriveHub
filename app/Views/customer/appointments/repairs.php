<?php

declare(strict_types=1);

$progressSteps = [
    'received' => 'Tiếp nhận',
    'diagnosing' => 'Chẩn đoán',
    'in_progress' => 'Sửa chữa',
    'waiting_parts' => 'Chờ phụ tùng',
    'quality_check' => 'Kiểm tra',
    'completed' => 'Hoàn thành',
];
$stepOrder = array_keys($progressSteps);

$itemBadgeClass = [
    'pending' => 'pending',
    'in_progress' => 'checked_in',
    'completed' => 'completed',
    'skipped' => 'cancelled',
];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Theo dõi tiến độ sửa chữa | AutoCare Hub</title>
    <?php require __DIR__ . '/_styles.php'; ?>
    <style>
        .repair-card{background:#fff;border:1px solid #e3eaf1;border-radius:16px;padding:24px;box-shadow:0 7px 22px #123b5d07;margin-bottom:20px}
        .repair-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:18px}
        .stepper{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:8px;margin-bottom:18px}
        .step-pill{padding:9px 10px;border:1px solid #dbe4ee;border-radius:10px;background:#f8fafc;color:#667788;font-size:.78rem;font-weight:700;text-align:center}
        .step-pill.is-done{border-color:#c9f0d9;background:#ecfdf3;color:#067647}
        .step-pill.is-current{border-color:#93c5fd;background:#eaf2ff;color:#175cd3;box-shadow:0 0 0 2px rgba(37,99,235,.12)}
        .table-wrap{overflow:auto;border:1px solid #e3eaf1;border-radius:10px;margin:14px 0}
        .repair-table{width:100%;min-width:580px;border-collapse:collapse;font-size:.88rem;text-align:left}
        .repair-table th,.repair-table td{padding:10px 12px;border-bottom:1px solid #edf1f5}
        .repair-table th{background:#f8fafc;color:#526678;font-size:.74rem;font-weight:800;text-transform:uppercase}
        .repair-table tr:last-child td{border-bottom:0}
        .timeline{position:relative;padding-left:16px;border-left:2px solid #dbe4ee;display:grid;gap:12px;margin-top:12px}
        .timeline-item{position:relative}
        .timeline-item::before{content:"";position:absolute;left:-22px;top:5px;width:9px;height:9px;border-radius:50%;background:#2563eb;border:2px solid #fff}
        @media(max-width:780px){.stepper{grid-template-columns:repeat(2,minmax(0,1fr))}}
    </style>
</head>
<body>
<?php
$activeCustomerNav = 'repairs';
require __DIR__ . '/../../partials/customer-header.php';
?>
<main>
    <div class="page-heading">
        <div>
            <span class="eyebrow">Theo dõi xưởng</span>
            <h1>Tiến độ sửa chữa xe</h1>
            <p>Cập nhật trực tiếp trạng thái từng công đoạn, hạng mục thực hiện và nhật ký bảo dưỡng từ gara.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="button secondary" href="<?= e(url('invoices')) ?>">Hóa đơn &amp; Thanh toán</a>
            <a class="button secondary" href="<?= e(url('appointments')) ?>">Lịch hẹn của tôi</a>
        </div>
    </div>

    <?php if ($tickets === []): ?>
        <section class="panel empty-state">
            <strong>Bạn chưa có phiếu sửa chữa nào</strong>
            <p>Khi xe được tiếp nhận tại gara từ lịch hẹn đã xác nhận, bạn có thể theo dõi từng bước sửa chữa tại đây.</p>
            <p><a class="button" href="<?= e(url('appointments/create')) ?>">Đặt lịch dịch vụ</a></p>
        </section>
    <?php else: ?>
        <?php foreach ($tickets as $ticket): ?>
            <?php
                $tStatus = (string) $ticket['status'];
                $currentIndex = array_search($tStatus, $stepOrder, true);
                $items = is_array($ticket['items'] ?? null) ? $ticket['items'] : [];
                $histories = is_array($ticket['histories'] ?? null) ? $ticket['histories'] : [];
            ?>
            <article class="repair-card">
                <div class="repair-head">
                    <div>
                        <h2 style="margin:0;color:#123b5d;font-size:1.18rem">
                            Phiếu <?= e($ticket['ticket_code']) ?> · <?= e($ticket['brand_name'] . ' ' . $ticket['model']) ?> (<?= e($ticket['license_plate']) ?>)
                        </h2>
                        <div style="margin-top:5px;color:#667788;font-size:.88rem">
                            Lịch hẹn <?= e($ticket['appointment_code']) ?> · Tiếp nhận: <?= e(date('d/m/Y H:i', strtotime((string) $ticket['received_at']))) ?>
                            <?php if (!empty($ticket['completed_at'])): ?> · Hoàn thành: <?= e(date('d/m/Y H:i', strtotime((string) $ticket['completed_at']))) ?><?php endif; ?>
                            · Số km: <strong><?= number_format((int) $ticket['mileage'], 0, ',', '.') ?> km</strong>
                        </div>
                    </div>
                    <span class="status <?= e($tStatus === 'completed' ? 'completed' : ($tStatus === 'cancelled' ? 'cancelled' : 'checked_in')) ?>">
                        <?= e($ticketStatuses[$tStatus] ?? $tStatus) ?>
                    </span>
                </div>

                <?php if ($tStatus !== 'cancelled'): ?>
                    <div class="stepper" aria-label="Tiến độ các bước sửa chữa">
                        <?php foreach ($progressSteps as $sKey => $sLabel): ?>
                            <?php
                                $idx = array_search($sKey, $stepOrder, true);
                                $cls = 'step-pill';
                                if ($currentIndex !== false) {
                                    if ($idx < $currentIndex || ($tStatus === 'completed' && $sKey === 'completed')) {
                                        $cls .= ' is-done';
                                    } elseif ($idx === $currentIndex) {
                                        $cls .= ' is-current';
                                    }
                                }
                            ?>
                            <div class="<?= e($cls) ?>"><?= e($sLabel) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($ticket['initial_condition']) || !empty($ticket['diagnosis']) || !empty($ticket['result'])): ?>
                    <div style="background:#f8fafc;border:1px solid #e3eaf1;border-radius:10px;padding:12px 14px;font-size:.9rem;display:grid;gap:6px;margin-bottom:14px">
                        <?php if (!empty($ticket['initial_condition'])): ?><div><strong>Tình trạng tiếp nhận:</strong> <?= nl2br(e($ticket['initial_condition'])) ?></div><?php endif; ?>
                        <?php if (!empty($ticket['diagnosis'])): ?><div><strong>Chẩn đoán kỹ thuật:</strong> <?= nl2br(e($ticket['diagnosis'])) ?></div><?php endif; ?>
                        <?php if (!empty($ticket['result'])): ?><div><strong>Kết quả xử lý:</strong> <?= nl2br(e($ticket['result'])) ?></div><?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($items !== []): ?>
                    <h3 style="margin:0;color:#123b5d;font-size:.96rem">Hạng mục sửa chữa (<?= (int) $ticket['completed_item_count'] ?>/<?= (int) $ticket['active_item_count'] ?> hoàn tất)</h3>
                    <div class="table-wrap">
                        <table class="repair-table">
                            <thead>
                                <tr>
                                    <th>Hạng mục / Vật tư</th>
                                    <th style="text-align:center">SL</th>
                                    <th style="text-align:right">Đơn giá</th>
                                    <th style="text-align:right">Thành tiền</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr style="<?= $item['status'] === 'skipped' ? 'opacity:.6;text-decoration:line-through' : '' ?>">
                                        <td>
                                            <strong><?= e($item['item_name']) ?></strong>
                                            <?php if (!empty($item['description'])): ?><div style="font-size:.8rem;color:#667788"><?= e($item['description']) ?></div><?php endif; ?>
                                        </td>
                                        <td style="text-align:center"><?= (int) $item['quantity'] ?></td>
                                        <td style="text-align:right"><?= number_format((float) $item['unit_price'], 0, ',', '.') ?> ₫</td>
                                        <td style="text-align:right"><strong><?= number_format((float) $item['line_total'], 0, ',', '.') ?> ₫</strong></td>
                                        <td><span class="status <?= e($itemBadgeClass[$item['status']] ?? 'pending') ?>"><?= e($itemStatuses[$item['status']] ?? $item['status']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if ($histories !== []): ?>
                    <details style="margin-top:8px" <?= $tStatus !== 'completed' ? 'open' : '' ?>>
                        <summary style="cursor:pointer;font-weight:700;color:#123b5d;font-size:.92rem">Nhật ký cập nhật tiến độ (<?= count($histories) ?>)</summary>
                        <div class="timeline">
                            <?php foreach ($histories as $h): ?>
                                <div class="timeline-item">
                                    <div style="font-size:.8rem;color:#667788"><?= e(date('d/m/Y H:i', strtotime((string) $h['created_at']))) ?> · <strong><?= e($ticketStatuses[$h['new_status']] ?? $h['new_status']) ?></strong></div>
                                    <?php if (!empty($h['description'])): ?><div style="font-size:.88rem;color:#253f55;margin-top:2px"><?= nl2br(e($h['description'])) ?></div><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endif; ?>

                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:16px;padding-top:14px;border-top:1px solid #edf1f5">
                    <div>
                        <span style="color:#667788;font-size:.88rem">Tổng chi phí sửa chữa:</span>
                        <strong style="color:#067647;font-size:1.06rem"> <?= number_format((float) $ticket['total_cost'], 0, ',', '.') ?> ₫</strong>
                        <?php if (!empty($ticket['invoice_id'])): ?>
                            · <span class="status <?= $ticket['invoice_status'] === 'paid' ? 'completed' : 'pending' ?>"><?= e($invoiceStatuses[$ticket['invoice_status']] ?? $ticket['invoice_status']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                        <?php if (!empty($ticket['invoice_id'])): ?>
                            <a class="button" style="min-height:36px;padding:0 14px;font-size:.84rem" href="<?= e(url('invoices/' . (int) $ticket['invoice_id'])) ?>">Xem hóa đơn</a>
                        <?php endif; ?>
                        <a class="button secondary" style="min-height:36px;padding:0 14px;font-size:.84rem" href="<?= e(url('appointments/' . (int) $ticket['appointment_id'])) ?>">Chi tiết lịch hẹn</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<footer class="site-footer">AutoCare Hub · Theo dõi tiến độ minh bạch theo thời gian thực.</footer>
</body>
</html>
