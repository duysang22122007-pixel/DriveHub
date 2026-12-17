<?php

declare(strict_types=1);

$pageTitle = 'Tạo phiếu sửa chữa mới';
$activeNav = 'tickets';
$pageEyebrow = 'Vận hành';
$pageDescription = 'Khởi tạo phiếu tiếp nhận và sửa chữa xe tại xưởng.';
$pageActions = '<a class="button secondary" href="' . e(url('admin/tickets')) . '">← Danh sách phiếu</a>';

ob_start();
?>
<?php if (is_string($success) && $success !== ''): ?><p class="notice" role="status"><?= e($success) ?></p><?php endif; ?>
<?php if (is_string($error) && $error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>

<?php
$groupedServices = [];
foreach (($services ?? []) as $service) {
    $categoryName = (string) ($service['category_name'] ?? 'Khác');
    $groupedServices[$categoryName][] = $service;
}

$initialItems = [];
if ($selectedAppointment !== null) {
    $bookedForSelected = $appointmentServicesMap[(int) $selectedAppointment['id']] ?? [];
    foreach ($bookedForSelected as $booked) {
        $initialItems[] = [
            'service_id' => (int) $booked['service_id'],
            'item_name' => (string) $booked['service_name'],
            'description' => '',
            'quantity' => max(1, (int) $booked['quantity']),
            'unit_price' => (float) $booked['price'],
            'from_appointment' => true,
        ];
    }
}

$initialTotalCost = array_sum(array_map(
    static fn (array $item): float => (float) $item['unit_price'] * (int) $item['quantity'],
    $initialItems
));
$draftKey = '/admin/tickets/create' . ($selectedId ? '?appointment_id=' . (int) $selectedId : '');
?>

<style>
    .ticket-service-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding: 12px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        margin-bottom: 12px;
    }
    .ticket-service-toolbar select {
        flex: 1;
        min-width: 240px;
        padding: 9px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #fff;
        font-size: 14px;
    }
    .ticket-service-banner {
        padding: 9px 12px;
        border-radius: 6px;
        font-size: 13px;
        margin-bottom: 12px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
    }
    .ticket-service-banner.is-empty {
        background: #f8fafc;
        border-color: #e2e8f0;
        color: #475569;
    }
    .ticket-service-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
    }
    .ticket-service-table th,
    .ticket-service-table td {
        padding: 10px;
        border-bottom: 1px solid #e7edf3;
        vertical-align: top;
    }
    .ticket-service-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        text-align: left;
    }
    .ticket-service-table input[type="text"],
    .ticket-service-table input[type="number"] {
        width: 100%;
        padding: 7px 9px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 13px;
        background: #fff;
    }
    .ticket-service-table tr.is-highlighted {
        background: #ecfdf3;
        transition: background 0.4s ease;
    }
    .service-source-tag {
        display: inline-block;
        margin-top: 4px;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }
    .service-source-tag.from-appointment {
        background: #eff6ff;
        color: #1d4ed8;
    }
    .service-source-tag.from-catalog {
        background: #ecfdf3;
        color: #067647;
    }
    .service-source-tag.custom-item {
        background: #f1f5f9;
        color: #475569;
    }
    .ticket-service-empty {
        padding: 20px 14px;
        text-align: center;
        color: #667788;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        background: #fbfdff;
    }
    .ticket-service-summary {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 12px;
        padding: 12px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
    }
</style>

<div class="panel" style="max-width:1040px;margin:0 auto;">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Tiếp nhận xe & Khởi tạo phiếu</h2>
            <p class="panel-description">Chọn lịch hẹn đã được xác nhận, ghi nhận tình trạng tiếp nhận và chọn các dịch vụ sửa chữa dự kiến.</p>
        </div>
        <script src="<?= e(url('assets/vnd-format.js')) ?>" defer></script>
    </div>
    <div class="panel-body">
        <?php if (empty($availableAppointments) && empty($selectedAppointment)): ?>
            <div style="text-align:center;padding:32px 16px;color:#667788;">
                <p>Hiện không có lịch hẹn nào đang ở trạng thái <strong>Đã xác nhận</strong> hoặc <strong>Đã tiếp nhận</strong> chưa lập phiếu.</p>
                <div style="margin-top:16px;">
                    <a href="<?= e(url('admin/appointments')) ?>" class="button">Đến danh sách lịch hẹn</a>
                </div>
            </div>
        <?php else: ?>
            <form method="post" action="<?= e(url('admin/tickets')) ?>" id="create-ticket-form" data-draft-key="<?= e($draftKey) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="has_service_rows" value="1">

                <div style="margin-bottom:20px;">
                    <label for="appointment_id" style="display:block;font-weight:600;margin-bottom:6px;">Chọn lịch hẹn tiếp nhận <span style="color:#b42318;">*</span></label>
                    <select name="appointment_id" id="appointment_id" required style="width:100%;padding:10px 12px;border:1px solid #d1dbe5;border-radius:6px;font-size:14px;">
                        <option value="">-- Chọn lịch hẹn để lập phiếu --</option>
                        <?php if ($selectedAppointment && !in_array((int) $selectedAppointment['id'], array_map('intval', array_column($availableAppointments, 'id')), true)): ?>
                            <option value="<?= (int) $selectedAppointment['id'] ?>" selected
                                    data-mileage="<?= (int) ($selectedAppointment['current_mileage'] ?? 0) ?>"
                                    data-note="<?= e((string) ($selectedAppointment['note'] ?? '')) ?>">
                                [<?= e($selectedAppointment['appointment_code']) ?>] <?= e($selectedAppointment['full_name']) ?> (<?= e($selectedAppointment['phone'] ?? '') ?>) - Xe: <?= e($selectedAppointment['brand_name'] . ' ' . $selectedAppointment['model']) ?> [<?= e($selectedAppointment['license_plate']) ?>]
                            </option>
                        <?php endif; ?>
                        <?php foreach ($availableAppointments as $app): ?>
                            <?php $isSel = ($selectedId === (int) $app['id']); ?>
                            <option value="<?= (int) $app['id'] ?>" <?= $isSel ? 'selected' : '' ?>
                                    data-mileage="<?= (int) ($app['current_mileage'] ?? 0) ?>"
                                    data-note="<?= e((string) ($app['note'] ?? '')) ?>">
                                [<?= e($app['appointment_code']) ?>] <?= e($app['full_name']) ?> (<?= e($app['phone'] ?? '') ?>) - Xe: <?= e($app['brand_name'] . ' ' . $app['model']) ?> [<?= e($app['license_plate']) ?>] - Ngày: <?= date('d/m/Y', strtotime((string) $app['appointment_date'])) ?> <?= substr((string) $app['appointment_time'], 0, 5) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom:20px;">
                    <label for="mileage_input" style="display:block;font-weight:600;margin-bottom:6px;">Số km xe khi tiếp nhận (odo) <span style="color:#b42318;">*</span></label>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input type="number" name="mileage" id="mileage_input" min="0" value="<?= $selectedAppointment ? (int) ($selectedAppointment['current_mileage'] ?? 0) : 0 ?>" required style="flex:1;padding:10px 12px;border:1px solid #d1dbe5;border-radius:6px;font-size:15px;">
                        <span style="font-weight:600;color:#667788;">km</span>
                    </div>
                    <small style="color:#667788;display:block;margin-top:4px;">Ghi lại đồng hồ công-tơ-mét thực tế của xe khi khách giao xe tại xưởng.</small>
                </div>

                <div style="margin-bottom:20px;">
                    <label for="initial_condition_input" style="display:block;font-weight:600;margin-bottom:6px;">Tình trạng ban đầu / Yêu cầu của khách</label>
                    <textarea name="initial_condition" id="initial_condition_input" rows="3" placeholder="Ví dụ: Xe kêu cọt kẹt ở gầm trước, đèn check engine sáng, có vết xước nhẹ cửa phụ..." style="width:100%;padding:10px 12px;border:1px solid #d1dbe5;border-radius:6px;font-size:14px;"><?= $selectedAppointment ? e((string) ($selectedAppointment['note'] ?? '')) : '' ?></textarea>
                </div>

                <div style="margin-bottom:24px;">
                    <label for="diagnosis_input" style="display:block;font-weight:600;margin-bottom:6px;">Chẩn đoán sơ bộ của kỹ thuật viên</label>
                    <textarea name="diagnosis" id="diagnosis_input" rows="3" placeholder="Ví dụ: Dự kiến kiểm tra rotuyn trụ đứng, má phanh mòn cần thay, đọc lỗi OBD..." style="width:100%;padding:10px 12px;border:1px solid #d1dbe5;border-radius:6px;font-size:14px;"></textarea>
                </div>

                <!-- PHẦN DỊCH VỤ & HẠNG MỤC SỬA CHỮA -->
                <div style="margin-bottom:24px;padding-top:20px;border-top:1px solid #e7edf3;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                        <div>
                            <label style="display:block;font-weight:700;font-size:15px;color:#123b5d;margin-bottom:2px;">Dịch vụ &amp; hạng mục sửa chữa</label>
                            <small style="color:#667788;">Tự động lấy các dịch vụ khách đã đặt (nếu có) và cho phép bổ sung thêm dịch vụ từ danh mục hoặc hạng mục phát sinh.</small>
                        </div>
                    </div>

                    <div id="appointment-services-status" class="ticket-service-banner <?= $initialItems === [] ? 'is-empty' : '' ?>">
                        <?php if ($selectedAppointment === null): ?>
                            Chọn lịch hẹn ở trên để nạp các dịch vụ khách đã đặt, hoặc chọn thêm dịch vụ trực tiếp bên dưới.
                        <?php elseif ($initialItems === []): ?>
                            Lịch hẹn <strong><?= e($selectedAppointment['appointment_code']) ?></strong> chưa có dịch vụ chọn trước. Bạn có thể chọn thêm dịch vụ bên dưới.
                        <?php else: ?>
                            Đã tự động nạp <strong><?= count($initialItems) ?></strong> dịch vụ từ lịch hẹn <strong><?= e($selectedAppointment['appointment_code']) ?></strong>. Bạn có thể điều chỉnh số lượng, đơn giá hoặc thêm dịch vụ mới.
                        <?php endif; ?>
                    </div>

                    <div class="ticket-service-toolbar">
                        <select id="catalog_service_picker" aria-label="Chọn dịch vụ từ danh mục">
                            <option value="">-- Chọn dịch vụ từ danh mục để thêm vào phiếu --</option>
                            <?php foreach ($groupedServices as $categoryName => $categoryServices): ?>
                                <optgroup label="<?= e($categoryName) ?>">
                                    <?php foreach ($categoryServices as $svc): ?>
                                        <?php $svcPrice = (float) $svc['price']; ?>
                                        <option value="<?= (int) $svc['id'] ?>"
                                                data-name="<?= e($svc['name']) ?>"
                                                data-price="<?= e((string) $svcPrice) ?>">
                                            <?= !empty($svc['service_code']) ? '[' . e($svc['service_code']) . '] ' : '' ?><?= e($svc['name']) ?> (<?= $svcPrice > 0 ? number_format($svcPrice, 0, ',', '.') . ' ₫' : '0 ₫ - Báo giá tại gara' ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" id="add_catalog_service_btn" class="button secondary">+ Thêm dịch vụ</button>
                        <button type="button" id="add_custom_item_btn" class="button ghost">+ Thêm mục tự nhập</button>
                    </div>

                    <div id="ticket-services-empty" class="ticket-service-empty" <?= $initialItems !== [] ? 'hidden' : '' ?>>
                        Chưa có dịch vụ nào được chọn trong phiếu. Bạn vẫn có thể khởi tạo phiếu trước rồi bổ sung dịch vụ sau, hoặc thêm ngay bằng thanh chọn phía trên.
                    </div>

                    <div id="ticket-services-table-wrap" style="overflow-x:auto;" <?= $initialItems === [] ? 'hidden' : '' ?>>
                        <table class="ticket-service-table" id="ticket-services-table">
                            <thead>
                                <tr>
                                    <th style="min-width:260px;">Tên dịch vụ / Hạng mục <span style="color:#b42318;">*</span></th>
                                    <th style="width:95px;text-align:center;">Số lượng</th>
                                    <th style="width:155px;text-align:right;">Đơn giá (₫)</th>
                                    <th style="width:140px;text-align:right;">Thành tiền</th>
                                    <th style="width:72px;text-align:center;">Xóa</th>
                                </tr>
                            </thead>
                            <tbody id="ticket-services-body">
                                <?php foreach ($initialItems as $idx => $item): ?>
                                    <?php $lineTotal = (float) $item['unit_price'] * (int) $item['quantity']; ?>
                                    <tr data-service-id="<?= (int) $item['service_id'] ?>" data-from-appointment="1">
                                        <td>
                                            <input type="hidden" name="items[<?= (int) $idx ?>][service_id]" value="<?= (int) $item['service_id'] ?>">
                                            <input type="text" name="items[<?= (int) $idx ?>][item_name]" value="<?= e($item['item_name']) ?>" maxlength="150" required placeholder="Tên dịch vụ hoặc công việc...">
                                            <input type="text" name="items[<?= (int) $idx ?>][description]" value="<?= e($item['description']) ?>" placeholder="Mô tả chi tiết / ghi chú kỹ thuật (tùy chọn)" style="margin-top:6px;font-size:12px;color:#475569;">
                                            <span class="service-source-tag from-appointment">Từ lịch hẹn</span>
                                        </td>
                                        <td>
                                            <input type="number" class="item-qty-input" name="items[<?= (int) $idx ?>][quantity]" min="1" value="<?= (int) $item['quantity'] ?>" required style="text-align:center;">
                                        </td>
                                        <td>
                                            <input type="text" inputmode="numeric" class="item-price-input" name="items[<?= (int) $idx ?>][unit_price]" data-vnd-input value="<?= e((string) (parseVndAmount($item['unit_price']) ?? 0)) ?>" required style="text-align:right;">
                                        </td>
                                        <td class="item-line-total" style="text-align:right;font-weight:700;color:#123b5d;padding-top:16px;">
                                            <?= number_format($lineTotal, 0, ',', '.') ?> ₫
                                        </td>
                                        <td style="text-align:center;padding-top:14px;">
                                            <button type="button" class="button danger small remove-item-btn">Xóa</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="ticket-service-summary">
                        <span style="font-size:13px;color:#475569;">Tổng số dịch vụ/hạng mục: <strong id="ticket-services-count"><?= count($initialItems) ?></strong></span>
                        <div style="font-size:15px;color:#123b5d;">
                            Tổng chi phí dự kiến:
                            <strong id="ticket-services-total" style="font-size:18px;color:#067647;"><?= number_format($initialTotalCost, 0, ',', '.') ?> ₫</strong>
                        </div>
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:12px;border-top:1px solid #e7edf3;padding-top:16px;">
                    <a href="<?= e(url('admin/tickets')) ?>" class="button secondary">Hủy bỏ</a>
                    <button type="submit" class="button">Khởi tạo phiếu sửa chữa</button>
                </div>
            </form>
            <script>
                (function () {
                    var form = document.getElementById('create-ticket-form');
                    var select = document.getElementById('appointment_id');
                    var mileageInput = document.getElementById('mileage_input');
                    var initialConditionInput = document.getElementById('initial_condition_input');
                    var picker = document.getElementById('catalog_service_picker');
                    var addCatalogBtn = document.getElementById('add_catalog_service_btn');
                    var addCustomBtn = document.getElementById('add_custom_item_btn');
                    var tbody = document.getElementById('ticket-services-body');
                    var tableWrap = document.getElementById('ticket-services-table-wrap');
                    var emptyBox = document.getElementById('ticket-services-empty');
                    var statusBanner = document.getElementById('appointment-services-status');
                    var totalEl = document.getElementById('ticket-services-total');
                    var countEl = document.getElementById('ticket-services-count');

                    var appointmentServicesMap = <?= json_encode($appointmentServicesMap ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;
                    var rowIndex = tbody ? tbody.querySelectorAll('tr').length : 0;
                    var lastAutoFilledNote = initialConditionInput ? initialConditionInput.value : '';

                    function formatVnd(amount) {
                        var num = Math.max(0, Math.round(Number(amount) || 0));
                        return num.toLocaleString('vi-VN') + ' ₫';
                    }

                    function updateTotals() {
                        if (!tbody) {
                            return;
                        }
                        var rows = Array.from(tbody.querySelectorAll('tr'));
                        var grandTotal = 0;

                        rows.forEach(function (row) {
                            var qtyInput = row.querySelector('.item-qty-input');
                            var priceInput = row.querySelector('.item-price-input');
                            var lineCell = row.querySelector('.item-line-total');

                            var qty = Math.max(1, parseInt(qtyInput ? qtyInput.value : '1', 10) || 1);
                            var price = Math.max(0, parseInt(String(priceInput ? priceInput.value : '0').replace(/\D/g, ''), 10) || 0);
                            var lineTotal = qty * price;
                            grandTotal += lineTotal;

                            if (lineCell) {
                                lineCell.textContent = formatVnd(lineTotal);
                            }
                        });

                        if (totalEl) {
                            totalEl.textContent = formatVnd(grandTotal);
                        }
                        if (countEl) {
                            countEl.textContent = String(rows.length);
                        }
                        if (tableWrap && emptyBox) {
                            var hasRows = rows.length > 0;
                            tableWrap.hidden = !hasRows;
                            emptyBox.hidden = hasRows;
                        }
                    }

                    function highlightRow(row) {
                        if (!row) {
                            return;
                        }
                        row.classList.add('is-highlighted');
                        setTimeout(function () {
                            row.classList.remove('is-highlighted');
                        }, 800);
                    }

                    function createServiceRow(item) {
                        var idx = rowIndex++;
                        var tr = document.createElement('tr');
                        var serviceId = item.service_id ? String(item.service_id) : '';
                        if (serviceId !== '') {
                            tr.setAttribute('data-service-id', serviceId);
                        }
                        if (item.from_appointment) {
                            tr.setAttribute('data-from-appointment', '1');
                        }

                        var sourceLabel = item.from_appointment
                            ? 'Từ lịch hẹn'
                            : (serviceId !== '' ? 'Từ danh mục' : 'Tự nhập');
                        var sourceClass = item.from_appointment
                            ? 'from-appointment'
                            : (serviceId !== '' ? 'from-catalog' : 'custom-item');

                        var tdName = document.createElement('td');

                        var hiddenId = document.createElement('input');
                        hiddenId.type = 'hidden';
                        hiddenId.name = 'items[' + idx + '][service_id]';
                        hiddenId.value = serviceId;

                        var nameInput = document.createElement('input');
                        nameInput.type = 'text';
                        nameInput.name = 'items[' + idx + '][item_name]';
                        nameInput.value = item.item_name || '';
                        nameInput.maxLength = 150;
                        nameInput.required = true;
                        nameInput.placeholder = 'Tên dịch vụ hoặc công việc...';

                        var descInput = document.createElement('input');
                        descInput.type = 'text';
                        descInput.name = 'items[' + idx + '][description]';
                        descInput.value = item.description || '';
                        descInput.placeholder = 'Mô tả chi tiết / ghi chú kỹ thuật (tùy chọn)';
                        descInput.style.marginTop = '6px';
                        descInput.style.fontSize = '12px';
                        descInput.style.color = '#475569';

                        var tag = document.createElement('span');
                        tag.className = 'service-source-tag ' + sourceClass;
                        tag.textContent = sourceLabel;

                        tdName.appendChild(hiddenId);
                        tdName.appendChild(nameInput);
                        tdName.appendChild(descInput);
                        tdName.appendChild(tag);

                        var tdQty = document.createElement('td');
                        var qtyInput = document.createElement('input');
                        qtyInput.type = 'number';
                        qtyInput.className = 'item-qty-input';
                        qtyInput.name = 'items[' + idx + '][quantity]';
                        qtyInput.min = '1';
                        qtyInput.value = String(Math.max(1, parseInt(item.quantity, 10) || 1));
                        qtyInput.required = true;
                        qtyInput.style.textAlign = 'center';
                        tdQty.appendChild(qtyInput);

                        var tdPrice = document.createElement('td');
                        var priceInput = document.createElement('input');
                        priceInput.type = 'text';
                        priceInput.inputMode = 'numeric';
                        priceInput.className = 'item-price-input';
                        priceInput.name = 'items[' + idx + '][unit_price]';
                        priceInput.setAttribute('data-vnd-input', '');
                        var legacyPrice = String(item.unit_price).match(/^(\d+)[,.](\d{1,2})$/);
                        var itemPrice = legacyPrice
                            ? (/[1-9]/.test(legacyPrice[2]) ? '' : legacyPrice[1])
                            : String(item.unit_price).replace(/\D/g, '');
                        priceInput.value = itemPrice === '' ? '' : String(Math.max(0, parseInt(itemPrice, 10) || 0));
                        priceInput.required = true;
                        priceInput.style.textAlign = 'right';
                        tdPrice.appendChild(priceInput);

                        var tdTotal = document.createElement('td');
                        tdTotal.className = 'item-line-total';
                        tdTotal.style.textAlign = 'right';
                        tdTotal.style.fontWeight = '700';
                        tdTotal.style.color = '#123b5d';
                        tdTotal.style.paddingTop = '16px';

                        var tdAction = document.createElement('td');
                        tdAction.style.textAlign = 'center';
                        tdAction.style.paddingTop = '14px';
                        var removeBtn = document.createElement('button');
                        removeBtn.type = 'button';
                        removeBtn.className = 'button danger small remove-item-btn';
                        removeBtn.textContent = 'Xóa';
                        tdAction.appendChild(removeBtn);

                        tr.appendChild(tdName);
                        tr.appendChild(tdQty);
                        tr.appendChild(tdPrice);
                        tr.appendChild(tdTotal);
                        tr.appendChild(tdAction);

                        tbody.appendChild(tr);
                        updateTotals();

                        return tr;
                    }

                    function addCatalogService() {
                        if (!picker) {
                            return;
                        }
                        var opt = picker.options[picker.selectedIndex];
                        if (!opt || !opt.value) {
                            return;
                        }

                        var serviceId = opt.value;
                        var existingRow = tbody.querySelector('tr[data-service-id="' + serviceId + '"]');
                        if (existingRow) {
                            var qtyInput = existingRow.querySelector('.item-qty-input');
                            if (qtyInput) {
                                qtyInput.value = String((parseInt(qtyInput.value, 10) || 1) + 1);
                            }
                            updateTotals();
                            highlightRow(existingRow);
                        } else {
                            var newRow = createServiceRow({
                                service_id: serviceId,
                                item_name: opt.getAttribute('data-name') || opt.textContent,
                                description: '',
                                quantity: 1,
                                unit_price: opt.getAttribute('data-price') || '0',
                                from_appointment: false
                            });
                            highlightRow(newRow);
                        }

                        picker.value = '';
                    }

                    function syncAppointmentContext() {
                        if (!select) {
                            return;
                        }
                        var opt = select.options[select.selectedIndex];
                        var appId = select.value;

                        if (opt && mileageInput) {
                            var km = opt.getAttribute('data-mileage');
                            if (km !== null && km !== '' && parseInt(km, 10) >= 0) {
                                mileageInput.value = km;
                            }
                        }

                        if (opt && initialConditionInput) {
                            var note = opt.getAttribute('data-note') || '';
                            if (initialConditionInput.value.trim() === '' || initialConditionInput.value === lastAutoFilledNote) {
                                initialConditionInput.value = note;
                                lastAutoFilledNote = note;
                            }
                        }

                        if (!tbody) {
                            return;
                        }

                        Array.from(tbody.querySelectorAll('tr[data-from-appointment="1"]')).forEach(function (row) {
                            row.remove();
                        });

                        var bookedList = appId && appointmentServicesMap[appId] ? appointmentServicesMap[appId] : [];
                        var loadedCount = 0;
                        bookedList.forEach(function (svc) {
                            var existingManual = tbody.querySelector('tr[data-service-id="' + String(svc.service_id) + '"]');
                            if (!existingManual) {
                                createServiceRow({
                                    service_id: svc.service_id,
                                    item_name: svc.service_name,
                                    description: '',
                                    quantity: svc.quantity || 1,
                                    unit_price: svc.price || 0,
                                    from_appointment: true
                                });
                            }
                            loadedCount++;
                        });

                        if (statusBanner) {
                            if (!appId) {
                                statusBanner.className = 'ticket-service-banner is-empty';
                                statusBanner.textContent = 'Chọn lịch hẹn ở trên để nạp các dịch vụ khách đã đặt, hoặc chọn thêm dịch vụ trực tiếp bên dưới.';
                            } else if (loadedCount === 0) {
                                statusBanner.className = 'ticket-service-banner is-empty';
                                statusBanner.textContent = 'Lịch hẹn này chưa có dịch vụ chọn trước. Bạn có thể chọn thêm dịch vụ bên dưới.';
                            } else {
                                statusBanner.className = 'ticket-service-banner';
                                statusBanner.textContent = 'Đã tự động nạp ' + loadedCount + ' dịch vụ khách đã đặt từ lịch hẹn. Bạn có thể điều chỉnh số lượng, đơn giá hoặc thêm dịch vụ mới.';
                            }
                        }

                        updateTotals();
                    }

                    if (select) {
                        select.addEventListener('change', syncAppointmentContext);
                    }

                    if (picker) {
                        picker.addEventListener('change', addCatalogService);
                    }

                    if (addCatalogBtn) {
                        addCatalogBtn.addEventListener('click', function () {
                            if (picker && picker.value) {
                                addCatalogService();
                            } else if (picker) {
                                picker.focus();
                            }
                        });
                    }

                    if (addCustomBtn) {
                        addCustomBtn.addEventListener('click', function () {
                            var row = createServiceRow({
                                service_id: '',
                                item_name: '',
                                description: '',
                                quantity: 1,
                                unit_price: 0,
                                from_appointment: false
                            });
                            var nameInput = row.querySelector('input[type="text"]');
                            if (nameInput) {
                                nameInput.focus();
                            }
                        });
                    }

                    if (tbody) {
                        tbody.addEventListener('input', function (event) {
                            var target = event.target;
                            if (target && (target.classList.contains('item-qty-input') || target.classList.contains('item-price-input'))) {
                                updateTotals();
                            }
                        });

                        tbody.addEventListener('click', function (event) {
                            var btn = event.target && event.target.closest('.remove-item-btn');
                            if (!btn) {
                                return;
                            }
                            var row = btn.closest('tr');
                            if (row) {
                                row.remove();
                                updateTotals();
                            }
                        });
                    }

                    if (form) {
                        form.addEventListener('drivehub:form-draft-restored', function () {
                            updateTotals();
                        });
                    }

                    updateTotals();
                }());
            </script>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
require BASE_PATH . '/app/Views/admin/_layout.php';
