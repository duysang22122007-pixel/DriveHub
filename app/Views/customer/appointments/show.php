<?php

declare(strict_types=1);

$type = $appointmentTypeLabels[$appointment['appointment_type']] ?? 'Lịch cũ';
$statusLabel = $statuses[$appointment['status']] ?? 'Chưa xác định';
$cancellationStatus = $appointment['cancellation_status'] ?? 'none';
$cancellationStatusLabels = [
    'none' => 'Chưa yêu cầu hủy',
    'requested' => 'Muốn hủy lịch (đang chờ Admin xử lý)',
    'approved' => 'Đã hủy',
    'rejected' => 'Yêu cầu hủy bị từ chối',
];
$cancellationRequestedAt = $appointment['cancellation_requested_at'] === null
    ? null
    : date('d/m/Y H:i', strtotime((string) $appointment['cancellation_requested_at']));
$cancellationDecidedAt = $appointment['cancellation_decided_at'] === null
    ? null
    : date('d/m/Y H:i', strtotime((string) $appointment['cancellation_decided_at']));
$maintenanceStatus = $maintenanceStatuses[$appointment['maintenance_ticket_status'] ?? ''] ?? null;
$date = date('d/m/Y', strtotime((string) $appointment['appointment_date']));
$time = substr((string) $appointment['appointment_time'], 0, 5);
$referenceTotal = array_sum(array_map(
    static fn (array $service): float => (float) $service['price'] * (int) $service['quantity'],
    $services
));
$hasCompleteReferencePrices = $services !== []
    && count(array_filter($services, static fn (array $service): bool => (float) $service['price'] > 0)) === count($services);

?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chi tiết lịch hẹn <?= e($appointment['appointment_code']) ?> | AutoCare Hub</title>
    <?php require __DIR__ . '/_styles.php'; ?>
</head>
<body>
<?php
$activeCustomerNav = 'appointments';
require __DIR__ . '/../../partials/customer-header.php';
?>
<main>
    <div class="page-heading">
        <div><span class="eyebrow">Thông tin yêu cầu</span><h1>Lịch <?= e($appointment['appointment_code']) ?></h1><p>Thông tin này chỉ hiển thị trong tài khoản đã gửi lịch.</p></div>
        <a class="button secondary" href="<?= e(url('appointments')) ?>">Lịch hẹn của tôi</a>
    </div>
    <?php if (is_string($success) && $success !== ''): ?><div class="notice" role="status"><?= e($success) ?></div><?php endif; ?>
    <?php if (is_string($error ?? null) && $error !== ''): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <div class="layout">
        <section class="panel">
            <h2>Trạng thái</h2>
            <p style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
                <?php if ($cancellationStatus === 'requested' && in_array($appointment['status'], ['pending', 'confirmed'], true)): ?>
                    <span class="status want-cancel">Muốn hủy lịch</span>
                <?php endif; ?>
                <span id="customer-appointment-status-badge" class="status <?= e($appointment['status']) ?>"><?= e($statusLabel) ?></span>
            </p>
            <?php if ($cancellationStatus !== 'none'): ?>
                <div class="notice <?= $cancellationStatus === 'rejected' ? 'error' : '' ?>" role="status">
                    <strong><?= e($cancellationStatusLabels[$cancellationStatus] ?? 'Yêu cầu hủy chưa xác định') ?></strong>
                    <?php if ($cancellationRequestedAt !== null): ?><br>Gửi lúc <?= e($cancellationRequestedAt) ?><?php endif; ?>
                    <?php if ($cancellationDecidedAt !== null): ?><br>Cập nhật lúc <?= e($cancellationDecidedAt) ?><?php endif; ?>
                    <?php if (is_string($appointment['cancellation_reason']) && trim($appointment['cancellation_reason']) !== ''): ?><br>Lý do: <?= nl2br(e($appointment['cancellation_reason'])) ?><?php endif; ?>
                </div>
            <?php endif; ?>
            <div id="customer-appointment-confirmed-notice" class="notice" role="status" style="background:#ecfdf3;color:#067647;border-color:#abefc6"<?= $appointment['status'] === 'confirmed' ? '' : ' hidden' ?>>
                <strong>Lịch hẹn của bạn đã được gara xác nhận.</strong>
            </div>
            <?php if ($maintenanceStatus !== null): ?><p>Phiếu sửa chữa: <?= e($maintenanceStatus) ?></p><?php endif; ?>
            <?php if ($appointment['status'] === 'rejected' && is_string($appointment['rejection_reason'] ?? null) && trim($appointment['rejection_reason']) !== ''): ?>
                <div class="notice error" role="status"><strong>Lý do từ chối:</strong><br><?= nl2br(e($appointment['rejection_reason'])) ?></div>
            <?php endif; ?>
            <p class="panel-intro">Thời gian hiển thị là đề xuất của bạn. Chỉ được xác nhận khi trạng thái lịch thay đổi sau phản hồi của gara.</p>

            <h2>Thông tin đặt lịch</h2>
            <dl class="summary-list">
                <div class="summary-row"><dt>Hình thức</dt><dd><?= e($type) ?></dd></div>
                <div class="summary-row"><dt>Xe</dt><dd><?= e($appointment['brand_name'] . ' ' . $appointment['model']) ?><br><?= e($appointment['license_plate']) ?> · Năm <?= e($appointment['manufacture_year'] ?: 'Chưa cập nhật') ?></dd></div>
                <div class="summary-row"><dt>Ngày, giờ mong muốn</dt><dd><?= e($date) ?> · <?= e($time) ?></dd></div>
                <div class="summary-row"><dt>Thông tin liên hệ</dt><dd><?= e($customer['full_name'] ?? '') ?><br><?= e($customer['phone'] ?? '') ?><br><?= e($customer['email'] ?? '') ?></dd></div>
                <div class="summary-row">
                    <dt>Dịch vụ</dt>
                    <dd>
                        <?php $hasOtherServiceNote = is_string($appointment['note'] ?? null) && str_contains($appointment['note'], 'Dịch vụ khác'); ?>
                        <?php if ($services === []): ?>
                            <?= $hasOtherServiceNote ? 'Dịch vụ khác (xem mô tả ở mục Ghi chú bên dưới).' : 'Chưa chọn dịch vụ; gara sẽ liên hệ làm rõ nhu cầu.' ?>
                        <?php else: ?>
                            <?php foreach ($services as $service): ?>
                                <?= e($service['service_name']) ?> · <?= (float) $service['price'] > 0 ? 'Từ ' . e(number_format((float) $service['price'], 0, ',', '.')) . ' ₫' : 'Chưa có giá tham khảo' ?>
                                <?= (int) $service['quantity'] > 1 ? '× ' . (int) $service['quantity'] : '' ?><br>
                            <?php endforeach; ?>
                            <?php if ($hasOtherServiceNote): ?>+ Dịch vụ khác (xem mô tả ở mục Ghi chú)<br><?php endif; ?>
                        <?php endif; ?>
                    </dd>
                </div>
                <div class="summary-row"><dt>Mô tả và ghi chú</dt><dd><?= $appointment['note'] !== null && $appointment['note'] !== '' ? nl2br(e($appointment['note'])) : 'Chưa có ghi chú.' ?></dd></div>
            </dl>
            <div class="summary-total">Tổng khởi điểm tham khảo <span><?= !$hasCompleteReferencePrices ? 'Chưa đủ giá tham khảo' : e(number_format($referenceTotal, 0, ',', '.') . ' ₫') ?></span></div>
            <p class="summary-note">Đây là giá tham khảo đã lưu tại thời điểm gửi; không thay thế báo giá cuối cùng của gara.</p>

            <?php if ($invoice === null && !in_array($appointment['status'], ['rejected', 'cancelled'], true)): ?>
                <?php
                $paymentAmount = $referenceTotal;
                $paymentReference = (string) $appointment['appointment_code'] . ' ' . (string) $appointment['license_plate'];
                $paymentInvoiceId = null;
                require __DIR__ . '/../partials/payment-options.php';
                ?>
            <?php endif; ?>

            <?php if (!empty($ticket)): ?>
                <?php
                    $tStatus = (string) $ticket['status'];
                    $repairSteps = [
                        'received' => 'Tiếp nhận',
                        'diagnosing' => 'Chẩn đoán',
                        'in_progress' => 'Sửa chữa',
                        'waiting_parts' => 'Chờ phụ tùng',
                        'quality_check' => 'Kiểm tra',
                        'completed' => 'Hoàn thành',
                    ];
                    $stepKeys = array_keys($repairSteps);
                    $currentStepIdx = array_search($tStatus, $stepKeys, true);
                    $ticketItemsList = is_array($ticketItems ?? null) ? $ticketItems : [];
                    $ticketHistoriesList = is_array($ticketHistories ?? null) ? $ticketHistories : [];
                    $cancellationReason = null;
                    if ($tStatus === 'cancelled') {
                        foreach ($ticketHistoriesList as $history) {
                            $historyDescription = (string) ($history['description'] ?? '');
                            $reasonPrefix = 'Lý do hủy: ';
                            if (($history['new_status'] ?? null) === 'cancelled'
                                && str_starts_with($historyDescription, $reasonPrefix)) {
                                $cancellationReason = substr($historyDescription, strlen($reasonPrefix));
                                break;
                            }
                        }
                    }
                    $ticketTotalCost = array_sum(array_map(
                        static fn (array $item): float => (float) ($item['line_total'] ?? 0),
                        array_filter($ticketItemsList, static fn (array $item): bool => $item['status'] !== 'skipped')
                    ));
                ?>
                <hr style="border:0;border-top:1px solid #edf1f5;margin:24px 0">
                <div id="repair-progress">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                        <h2 style="margin:0">Tiến độ sửa chữa · <?= e($ticket['ticket_code']) ?></h2>
                        <span class="status <?= e($tStatus === 'completed' ? 'completed' : ($tStatus === 'cancelled' ? 'cancelled' : 'checked_in')) ?>"><?= e($maintenanceStatuses[$tStatus] ?? $tStatus) ?></span>
                    </div>
                    <?php if ($cancellationReason !== null): ?>
                        <div class="notice error" role="status"><strong>Lý do hủy phiếu:</strong><br><?= nl2br(e($cancellationReason)) ?></div>
                    <?php endif; ?>

                    <?php if ($tStatus !== 'cancelled'): ?>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(95px,1fr));gap:6px;margin-bottom:14px">
                            <?php foreach ($repairSteps as $sKey => $sLbl): ?>
                                <?php
                                    $idx = array_search($sKey, $stepKeys, true);
                                    $isDone = $currentStepIdx !== false && ($idx < $currentStepIdx || ($tStatus === 'completed' && $sKey === 'completed'));
                                    $isCur = $currentStepIdx !== false && $idx === $currentStepIdx && $tStatus !== 'completed';
                                    $bg = $isDone ? '#ecfdf3' : ($isCur ? '#eaf2ff' : '#f8fafc');
                                    $bd = $isDone ? '#c9f0d9' : ($isCur ? '#93c5fd' : '#e3eaf1');
                                    $cl = $isDone ? '#067647' : ($isCur ? '#175cd3' : '#667788');
                                ?>
                                <div style="padding:7px 8px;border:1px solid <?= $bd ?>;border-radius:8px;background:<?= $bg ?>;color:<?= $cl ?>;font-size:.76rem;font-weight:700;text-align:center"><?= e($sLbl) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <dl class="summary-list">
                        <div class="summary-row"><dt>Tiếp nhận / Odo</dt><dd><?= e(date('d/m/Y H:i', strtotime((string) $ticket['received_at']))) ?> · <strong><?= number_format((int) $ticket['mileage'], 0, ',', '.') ?> km</strong></dd></div>
                        <?php if (!empty($ticket['completed_at'])): ?>
                            <div class="summary-row"><dt>Hoàn thành lúc</dt><dd><?= e(date('d/m/Y H:i', strtotime((string) $ticket['completed_at']))) ?></dd></div>
                        <?php endif; ?>
                        <?php if (!empty($ticket['diagnosis'])): ?>
                            <div class="summary-row"><dt>Chẩn đoán kỹ thuật</dt><dd><?= nl2br(e($ticket['diagnosis'])) ?></dd></div>
                        <?php endif; ?>
                        <?php if (!empty($ticket['result'])): ?>
                            <div class="summary-row"><dt>Kết quả xử lý</dt><dd><?= nl2br(e($ticket['result'])) ?></dd></div>
                        <?php endif; ?>
                    </dl>

                    <?php if ($ticketItemsList !== []): ?>
                        <h3 style="margin:14px 0 8px;color:#123b5d;font-size:.96rem">Hạng mục sửa chữa &amp; chi phí (<?= e(number_format($ticketTotalCost, 0, ',', '.')) ?> ₫)</h3>
                        <div style="overflow-x:auto;border:1px solid #e3eaf1;border-radius:10px;margin-bottom:14px">
                            <table style="width:100%;min-width:520px;border-collapse:collapse;font-size:.86rem;text-align:left">
                                <thead>
                                    <tr style="background:#f8fafc;border-bottom:1px solid #e3eaf1">
                                        <th style="padding:9px 10px">Hạng mục</th>
                                        <th style="padding:9px 10px;text-align:center">SL</th>
                                        <th style="padding:9px 10px;text-align:right">Thành tiền</th>
                                        <th style="padding:9px 10px">Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ticketItemsList as $tItem): ?>
                                        <tr style="border-bottom:1px solid #edf1f5;<?= $tItem['status'] === 'skipped' ? 'opacity:.6;text-decoration:line-through' : '' ?>">
                                            <td style="padding:9px 10px"><strong><?= e($tItem['item_name']) ?></strong></td>
                                            <td style="padding:9px 10px;text-align:center"><?= (int) $tItem['quantity'] ?></td>
                                            <td style="padding:9px 10px;text-align:right"><strong><?= number_format((float) $tItem['line_total'], 0, ',', '.') ?> ₫</strong></td>
                                            <td style="padding:9px 10px"><?= e(($itemStatuses ?? [])[$tItem['status']] ?? $tItem['status']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <?php if ($ticketHistoriesList !== []): ?>
                        <details>
                            <summary style="cursor:pointer;font-weight:700;color:#123b5d;font-size:.9rem">Nhật ký cập nhật tiến độ (<?= count($ticketHistoriesList) ?>)</summary>
                            <ul style="margin:10px 0 0;padding-left:18px;color:#475569;font-size:.86rem">
                                <?php foreach ($ticketHistoriesList as $hist): ?>
                                    <li style="margin-bottom:6px">
                                        <strong><?= e(date('d/m/Y H:i', strtotime((string) $hist['created_at']))) ?></strong> · <?= e($maintenanceStatuses[$hist['new_status']] ?? $hist['new_status']) ?>
                                        <?php if (!empty($hist['description'])): ?> — <?= e($hist['description']) ?><?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($invoice !== null): ?>
                <hr style="border:0;border-top:1px solid #edf1f5;margin:24px 0">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                    <h2 style="margin:0">Hóa đơn &amp; Thanh toán</h2>
                    <a class="button secondary" style="min-height:36px;padding:0 12px;font-size:.84rem" href="<?= e(url('invoices/' . (int) $invoice['id'])) ?>">Xem &amp; In hóa đơn →</a>
                </div>
                <dl class="summary-list">
                    <div class="summary-row"><dt>Mã hóa đơn</dt><dd><strong><?= e($invoice['invoice_code']) ?></strong> · <span class="status <?= $invoice['status'] === 'paid' ? 'completed' : ($invoice['status'] === 'cancelled' ? 'cancelled' : '') ?>"><?= e($invoiceStatuses[$invoice['status']] ?? $invoice['status']) ?></span></dd></div>
                    <?php if ($invoiceDetails !== []): ?>
                        <div class="summary-row">
                            <dt>Chi tiết hóa đơn</dt>
                            <dd>
                                <?php foreach ($invoiceDetails as $line): ?>
                                    <?= e($line['item_name']) ?> (×<?= (int) $line['quantity'] ?>) · <strong><?= e(number_format((float) $line['total_price'], 0, ',', '.')) ?> ₫</strong><br>
                                <?php endforeach; ?>
                            </dd>
                        </div>
                    <?php endif; ?>
                    <div class="summary-row"><dt>Tạm tính / Giảm giá</dt><dd><?= e(number_format((float) $invoice['subtotal'], 0, ',', '.')) ?> ₫<?php if ((float) $invoice['discount'] > 0): ?> · Giảm -<?= e(number_format((float) $invoice['discount'], 0, ',', '.')) ?> ₫<?php endif; ?></dd></div>
                    <div class="summary-row"><dt>Tổng thanh toán</dt><dd><strong><?= e(number_format((float) $invoice['total_amount'], 0, ',', '.')) ?> ₫</strong> (Đã thanh toán: <?= e(number_format((float) $invoice['amount_paid'], 0, ',', '.')) ?> ₫ · Còn lại: <?= e(number_format(max(0.0, (float) $invoice['total_amount'] - (float) $invoice['amount_paid']), 0, ',', '.')) ?> ₫)</dd></div>
                    <?php if ($payments !== []): ?>
                        <div class="summary-row">
                            <dt>Lịch sử giao dịch</dt>
                            <dd>
                                <?php foreach ($payments as $pay): ?>
                                    <?= e($pay['payment_code']) ?> · <?= e($paymentMethods[$pay['payment_method']] ?? $pay['payment_method']) ?> · <strong><?= e(number_format((float) $pay['amount'], 0, ',', '.')) ?> ₫</strong>
                                    · <?= e(($paymentStatuses ?? [])[$pay['status']] ?? $pay['status']) ?>
                                    <?= !empty($pay['paid_at']) ? ' (' . e(date('d/m/Y H:i', strtotime((string) $pay['paid_at']))) . ')' : '' ?><br>
                                <?php endforeach; ?>
                                <a href="<?= e(url('invoices#payments')) ?>" style="font-size:.84rem;font-weight:700;color:#2563eb">Xem tất cả lịch sử thanh toán →</a>
                            </dd>
                        </div>
                    <?php endif; ?>
                </dl>

                <?php
                $invoiceRemaining = max(0.0, (float) $invoice['total_amount'] - (float) $invoice['amount_paid']);
                if ($invoiceRemaining > 0 && $invoice['status'] !== 'cancelled'):
                    $paymentAmount = $invoiceRemaining;
                    $paymentReference = (string) $invoice['invoice_code'] . ' ' . (string) $invoice['license_plate'];
                    $paymentInvoiceId = (int) $invoice['id'];
                    require __DIR__ . '/../partials/payment-options.php';
                endif;
                ?>

                <?php if ($invoice['status'] === 'paid'): ?>
                    <div id="review-form" style="margin-top:22px;padding:18px;border:1px solid #c9f0d9;border-radius:12px;background:#f7fcf9">
                        <h2 style="margin:0 0 8px">Biểu mẫu đánh giá dịch vụ</h2>
                        <?php if ($review !== null): ?>
                            <?php $stars = max(1, min(5, (int) $review['rating'])); ?>
                            <p style="margin:0 0 8px;color:#067647;font-weight:700">Cảm ơn bạn đã gửi đánh giá! (<?= e(date('d/m/Y H:i', strtotime((string) $review['created_at']))) ?>)</p>
                            <p style="margin:0 0 6px;font-size:1.15rem;color:#d97706;letter-spacing:.08em"><?= str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) ?> <span style="font-size:.9rem;color:#123b5d;font-weight:700">(<?= $stars ?>/5)</span></p>
                            <?php if (is_string($review['comment']) && trim($review['comment']) !== ''): ?>
                                <p style="margin:0;color:#253f55;line-height:1.6"><?= nl2br(e($review['comment'])) ?></p>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="muted" style="margin:0 0 14px">
                                Hóa đơn của bạn đã được thanh toán hoàn tất<?= $reviewRequestSentAt !== null ? ' (biểu mẫu được gửi lúc ' . e(date('d/m/Y H:i', strtotime((string) $reviewRequestSentAt))) . ')' : '' ?>. Hãy đánh giá mức độ hài lòng của bạn về chất lượng dịch vụ tại AutoCare Hub.
                            </p>
                            <form method="post" action="<?= e(url('appointments/' . (int) $appointment['id'] . '/review')) ?>">
                                <?= csrf_field() ?>
                                <div style="margin-bottom:12px">
                                    <span style="display:block;font-size:.86rem;font-weight:700;color:#123b5d;margin-bottom:6px">Mức độ hài lòng <span style="color:#b42318">*</span></span>
                                    <div style="display:flex;flex-wrap:wrap;gap:8px">
                                        <?php
                                            $ratingLabels = [
                                                5 => '5 ★ · Rất hài lòng',
                                                4 => '4 ★ · Hài lòng',
                                                3 => '3 ★ · Bình thường',
                                                2 => '2 ★ · Chưa hài lòng',
                                                1 => '1 ★ · Không hài lòng',
                                            ];
                                        ?>
                                        <?php foreach ($ratingLabels as $rVal => $rText): ?>
                                            <label style="display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border:1px solid #cbd6e1;border-radius:8px;background:#fff;cursor:pointer;font-size:.84rem;font-weight:600">
                                                <input type="radio" name="rating" value="<?= $rVal ?>" <?= $rVal === 5 ? 'checked' : '' ?> required>
                                                <span><?= e($rText) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div style="margin-bottom:12px">
                                    <label for="review-comment" style="display:block;font-size:.86rem;font-weight:700;color:#123b5d;margin-bottom:6px">Nhận xét chi tiết (không bắt buộc)</label>
                                    <textarea id="review-comment" name="comment" maxlength="2000" placeholder="Chia sẻ cảm nhận về thái độ phục vụ, tay nghề kỹ thuật viên, thời gian bàn giao..." style="width:100%;min-height:90px;padding:9px 11px;border:1px solid #cbd6e1;border-radius:8px;font:inherit;font-size:.9rem;resize:vertical"></textarea>
                                </div>
                                <button class="button" type="submit">Gửi đánh giá dịch vụ</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <aside class="aside">
            <?php if (in_array($appointment['status'], ['pending', 'confirmed'], true)): ?>
                <?php $canImmediateCancel = empty($appointment['maintenance_ticket_id']); ?>
                <section class="panel">
                    <h2>Hủy lịch hẹn</h2>
                    <?php if ($cancellationStatus === 'requested'): ?>
                        <p class="muted" style="margin:0 0 12px">Lịch đang ở trạng thái <strong>Muốn hủy lịch</strong> và đã hiển thị bên Admin.</p>
                        <?php if ($canImmediateCancel): ?>
                            <form method="post" action="<?= e(url('appointments/' . (int) $appointment['id'] . '/cancel')) ?>" onsubmit="return confirm('Xác nhận hủy lịch luôn ngay bây giờ? Trạng thái ở cả bạn và Admin sẽ chuyển thành Đã hủy.');" style="margin-bottom:8px">
                                <?= csrf_field() ?>
                                <input type="hidden" name="cancel_mode" value="immediate">
                                <button class="button" type="submit" style="width:100%;background:#b42318;border-color:#b42318">Hủy lịch luôn</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('appointments/' . (int) $appointment['id'] . '/cancel-withdraw')) ?>" onsubmit="return confirm('Bạn muốn giữ lại lịch hẹn này và bỏ trạng thái Muốn hủy lịch?');">
                            <?= csrf_field() ?>
                            <button class="button secondary" type="submit" style="width:100%">Giữ lại lịch hẹn</button>
                        </form>
                    <?php else: ?>
                        <p class="muted" style="margin:0 0 12px">Bạn có thể cập nhật trạng thái <strong>Muốn hủy lịch</strong> để gara nắm thông tin, hoặc bấm <strong>Hủy lịch luôn</strong> (khi xe chưa tiếp nhận) để hủy ngay trên cả hệ thống Admin.</p>
                        <form method="post" action="<?= e(url('appointments/' . (int) $appointment['id'] . '/cancel')) ?>">
                            <?= csrf_field() ?>
                            <div style="margin-bottom:10px">
                                <label style="display:block;margin-bottom:4px;font-size:.8rem;font-weight:700;color:#526678">Lý do hủy (không bắt buộc)</label>
                                <textarea name="cancellation_reason" maxlength="500" required placeholder="Bắt buộc nhập lý do hủy" style="width:100%;min-height:80px;padding:8px 10px;border:1px solid #d1dbe5;border-radius:8px;font:inherit;font-size:.86rem;resize:vertical;box-sizing:border-box"><?= $cancellationStatus === 'rejected' ? e($appointment['cancellation_reason']) : '' ?></textarea>
                            </div>
                            <div style="display:grid;gap:8px">
                                <button class="button secondary" type="submit" name="cancel_mode" value="request" style="width:100%;background:#fff1e6;color:#c2410c;border-color:#fed7aa" onclick="return confirm('Cập nhật trạng thái Muốn hủy lịch cho lịch hẹn này?');">Cập nhật: Muốn hủy lịch</button>
                                <?php if ($canImmediateCancel): ?>
                                    <button class="button" type="submit" name="cancel_mode" value="immediate" style="width:100%;background:#b42318;border-color:#b42318" onclick="return confirm('Bạn có chắc muốn hủy lịch ngay lập tức? Lịch sẽ chuyển sang Đã hủy ở cả phía Admin.');">Hủy lịch luôn</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
            <section class="panel">
                <h2>Bạn cần hỗ trợ?</h2>
                <?php if (is_string($garage['phone'] ?? null) && $garage['phone'] !== ''): ?>
                    <p class="muted">Liên hệ gara qua số điện thoại đã cấu hình:</p>
                    <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $garage['phone'])) ?>"><?= e($garage['phone']) ?></a>
                <?php else: ?>
                    <p class="muted">Gara chưa cấu hình số điện thoại hỗ trợ. Bạn có thể gửi yêu cầu mới để bổ sung thông tin.</p>
                <?php endif; ?>
                <p><a href="<?= e(url('appointments/create')) ?>">Tạo yêu cầu đặt lịch khác</a></p>
            </section>
        </aside>
    </div>
</main>
<footer class="site-footer">AutoCare Hub · Cảm ơn bạn đã gửi yêu cầu.</footer>
<script>
    (function () {
        var appointmentId = <?= (int) $appointment['id'] ?>;
        var currentStatus = <?= json_encode((string) $appointment['status'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        var currentCancelStatus = <?= json_encode((string) $cancellationStatus, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        var currentTicketId = <?= json_encode($appointment['maintenance_ticket_id'] !== null ? (int) $appointment['maintenance_ticket_id'] : null) ?>;
        var pollUrl = <?= json_encode(url('appointments/confirmed-updates?id=' . (int) $appointment['id']), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        var badgeEl = document.getElementById('customer-appointment-status-badge');
        var noticeEl = document.getElementById('customer-appointment-confirmed-notice');

        async function syncByAppointmentId() {
            var nextDelay = 4000;
            try {
                var response = await fetch(pollUrl, {
                    cache: 'no-store',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' }
                });
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                var payload = await response.json();
                var item = payload && payload.appointment ? payload.appointment : null;
                if (item && Number(item.id) === appointmentId) {
                    var needsFullReload = item.cancellation_status !== currentCancelStatus
                        || item.maintenance_ticket_id !== currentTicketId
                        || (item.status === 'rejected' && currentStatus !== 'rejected');

                    if (needsFullReload) {
                        window.location.reload();
                        return;
                    }

                    if (item.status !== currentStatus) {
                        currentStatus = item.status;
                        if (badgeEl) {
                            badgeEl.className = 'status ' + item.status;
                            badgeEl.textContent = item.status_label || item.status;
                        }
                        if (noticeEl) {
                            noticeEl.hidden = item.status !== 'confirmed';
                        }
                    }
                }
            } catch (error) {
                nextDelay = 12000;
            }
            window.setTimeout(syncByAppointmentId, nextDelay);
        }

        window.setTimeout(syncByAppointmentId, 4000);
    }());
</script>
</body>
</html>
