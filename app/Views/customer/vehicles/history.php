<?php

declare(strict_types=1);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lịch sử bảo dưỡng <?= e($vehicle['license_plate']) ?> | AutoCare Hub</title>
    <?php require __DIR__ . '/../appointments/_styles.php'; ?>
    <style>
        .history-card{background:#fff;border:1px solid #e3eaf1;border-radius:16px;padding:22px;box-shadow:0 7px 22px #123b5d07;margin-bottom:18px}
        .table-wrap{overflow:auto;border:1px solid #e3eaf1;border-radius:10px;margin:12px 0}
        .hist-table{width:100%;min-width:560px;border-collapse:collapse;font-size:.88rem;text-align:left}
        .hist-table th,.hist-table td{padding:10px 12px;border-bottom:1px solid #edf1f5}
        .hist-table th{background:#f8fafc;color:#526678;font-size:.74rem;font-weight:800;text-transform:uppercase}
        .hist-table tr:last-child td{border-bottom:0}
    </style>
</head>
<body>
<?php
$activeCustomerNav = 'vehicles';
require __DIR__ . '/../../partials/customer-header.php';
?>
<main>
    <div class="page-heading">
        <div>
            <span class="eyebrow">Hồ sơ bảo dưỡng xe</span>
            <h1><?= e($vehicle['brand_name'] ?? '') ?> <?= e($vehicle['model']) ?> · <?= e($vehicle['license_plate']) ?></h1>
            <p>Số km hiện tại: <strong><?= number_format((int) $vehicle['current_mileage'], 0, ',', '.') ?> km</strong> · Lưu trữ toàn bộ lịch sử bảo dưỡng và sửa chữa.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="button secondary" href="<?= e(url('vehicles')) ?>">← Xe của tôi</a>
            <a class="button" href="<?= e(url('appointments/create')) ?>">Đặt lịch bảo dưỡng</a>
        </div>
    </div>

    <?php if ($history === []): ?>
        <section class="panel empty-state">
            <strong>Xe chưa có lịch sử bảo dưỡng</strong>
            <p>Các lần kiểm tra, bảo dưỡng định kỳ và sửa chữa sẽ được lưu tự động tại đây sau khi gara tiếp nhận xe.</p>
        </section>
    <?php else: ?>
        <?php foreach ($history as $entry): ?>
            <?php
                $tStatus = (string) $entry['status'];
                $items = is_array($entry['items'] ?? null) ? $entry['items'] : [];
                $logs = is_array($entry['histories'] ?? null) ? $entry['histories'] : [];
            ?>
            <article class="history-card">
                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:12px">
                    <div>
                        <h2 style="margin:0;color:#123b5d;font-size:1.12rem">Phiếu <?= e($entry['ticket_code']) ?></h2>
                        <div style="color:#667788;font-size:.88rem;margin-top:4px">
                            Tiếp nhận: <?= e(date('d/m/Y H:i', strtotime((string) $entry['received_at']))) ?>
                            <?php if (!empty($entry['completed_at'])): ?> · Hoàn thành: <?= e(date('d/m/Y H:i', strtotime((string) $entry['completed_at']))) ?><?php endif; ?>
                            · Odo: <strong><?= number_format((int) $entry['mileage'], 0, ',', '.') ?> km</strong>
                        </div>
                    </div>
                    <span class="status <?= e($tStatus === 'completed' ? 'completed' : ($tStatus === 'cancelled' ? 'cancelled' : 'checked_in')) ?>"><?= e($ticketStatuses[$tStatus] ?? $tStatus) ?></span>
                </div>

                <?php if (!empty($entry['diagnosis']) || !empty($entry['result'])): ?>
                    <div style="background:#f8fafc;border-radius:10px;padding:12px;margin-bottom:12px;font-size:.9rem">
                        <?php if (!empty($entry['diagnosis'])): ?><div><strong>Chẩn đoán:</strong> <?= nl2br(e($entry['diagnosis'])) ?></div><?php endif; ?>
                        <?php if (!empty($entry['result'])): ?><div style="margin-top:4px"><strong>Kết quả xử lý:</strong> <?= nl2br(e($entry['result'])) ?></div><?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($items !== []): ?>
                    <div class="table-wrap">
                        <table class="hist-table">
                            <thead>
                                <tr>
                                    <th>Hạng mục / Dịch vụ</th>
                                    <th style="text-align:center">SL</th>
                                    <th style="text-align:right">Đơn giá</th>
                                    <th style="text-align:right">Thành tiền</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><strong><?= e($item['item_name']) ?></strong></td>
                                        <td style="text-align:center"><?= (int) $item['quantity'] ?></td>
                                        <td style="text-align:right"><?= number_format((float) $item['unit_price'], 0, ',', '.') ?> ₫</td>
                                        <td style="text-align:right"><strong><?= number_format((float) $item['line_total'], 0, ',', '.') ?> ₫</strong></td>
                                        <td><?= e($itemStatuses[$item['status']] ?? $item['status']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if ($logs !== []): ?>
                    <details style="margin-top:8px">
                        <summary style="cursor:pointer;font-weight:700;color:#123b5d;font-size:.88rem">Nhật ký trạng thái (<?= count($logs) ?>)</summary>
                        <ul style="margin:8px 0 0;padding-left:18px;color:#475569;font-size:.86rem">
                            <?php foreach ($logs as $log): ?>
                                <li style="margin-bottom:4px">
                                    <strong><?= e(date('d/m/Y H:i', strtotime((string) $log['created_at']))) ?></strong> · <?= e($ticketStatuses[$log['new_status']] ?? $log['new_status']) ?>
                                    <?php if (!empty($log['description'])): ?> — <?= e($log['description']) ?><?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                <?php endif; ?>

                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:12px;padding-top:12px;border-top:1px solid #edf1f5">
                    <div>
                        <span style="color:#667788;font-size:.88rem">Tổng chi phí:</span>
                        <strong style="color:#067647"> <?= number_format((float) $entry['total_cost'], 0, ',', '.') ?> ₫</strong>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                        <?php if (!empty($entry['invoice_id'])): ?>
                            <a class="button" style="min-height:34px;padding:0 12px;font-size:.82rem" href="<?= e(url('invoices/' . (int) $entry['invoice_id'])) ?>">Xem hóa đơn</a>
                        <?php endif; ?>
                        <a class="button secondary" style="min-height:34px;padding:0 12px;font-size:.82rem" href="<?= e(url('appointments/' . (int) $entry['appointment_id'])) ?>">Chi tiết lịch hẹn</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<footer class="site-footer">AutoCare Hub · Hồ sơ bảo dưỡng lưu trữ theo từng phương tiện.</footer>
</body>
</html>
