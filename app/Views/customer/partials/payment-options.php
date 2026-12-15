<?php

declare(strict_types=1);

/**
 * Shared 2-option payment block (Cash vs Bank Transfer QR).
 *
 * Expected variables:
 * - $paymentAmount (float)
 * - $paymentReference (string)
 * - $paymentInvoiceId (int|null) — when set, submits to POST /invoices/{id}/pay; otherwise preview mode.
 */
$paymentAmount = max(0.0, (float) ($paymentAmount ?? 0.0));
$paymentReference = (string) ($paymentReference ?? 'AUTOCARE');
$paymentInvoiceId = isset($paymentInvoiceId) && is_int($paymentInvoiceId) && $paymentInvoiceId > 0
    ? $paymentInvoiceId
    : null;
$isPayable = $paymentInvoiceId !== null && $paymentAmount > 0;
?>
<section class="no-print" id="payment-section" style="margin-top:22px;padding:20px;border:1px solid #d5e3f3;border-radius:14px;background:#f8fbff">
    <h3 style="margin:0 0 4px;color:#123b5d">
        <?= $isPayable ? 'Thanh toán hóa đơn (Còn lại: ' . number_format($paymentAmount, 0, ',', '.') . ' ₫)' : 'Hình thức thanh toán hỗ trợ' ?>
    </h3>
    <p class="muted" style="margin:0;font-size:.88rem">
        <?= $isPayable
            ? 'Các lựa chọn thanh toán bên dưới chỉ mô phỏng; website không kết nối ngân hàng hoặc xác minh giao dịch thực.'
            : 'Bạn có thể chọn trước hình thức thanh toán tiền mặt tại gara hoặc xem mã QR chuyển khoản mẫu của website.' ?>
    </p>

    <?php if ($isPayable): ?>
        <form method="post" action="<?= e(url('invoices/' . $paymentInvoiceId . '/pay')) ?>" id="customer-pay-form">
            <?= csrf_field() ?>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;margin-top:14px">
        <label id="opt-cash" style="display:flex;align-items:flex-start;gap:10px;padding:14px;border:2px solid #2563eb;border-radius:12px;background:#f0f6ff;cursor:pointer">
            <input type="radio" name="payment_method" value="cash" checked style="margin-top:3px;width:18px;height:18px;accent-color:#2563eb">
            <div>
                <strong style="color:#123b5d;display:block">1. Thanh toán tiền mặt</strong>
                <small style="color:#667788;line-height:1.45">Thanh toán trực tiếp bằng tiền mặt tại quầy thu ngân của gara khi nhận xe.</small>
            </div>
        </label>
        <label id="opt-bank" style="display:flex;align-items:flex-start;gap:10px;padding:14px;border:2px solid #dce5ee;border-radius:12px;background:#fff;cursor:pointer">
            <input type="radio" name="payment_method" value="bank_transfer" style="margin-top:3px;width:18px;height:18px;accent-color:#2563eb">
            <div>
                <strong style="color:#123b5d;display:block">2. Thanh toán online (mô phỏng)</strong>
                <small style="color:#667788;line-height:1.45">Biểu mẫu thẻ chỉ minh họa giao diện; không gửi thông tin đến cổng thanh toán hoặc ngân hàng.</small>
            </div>
        </label>
    </div>

    <div id="panel-cash" style="margin-top:14px;padding:16px;border:1px solid #dce5ee;border-radius:12px;background:#fff">
        <p style="margin:0<?= $isPayable ? ' 0 12px' : '' ?>;color:#253f55;line-height:1.55">
            Bạn đã chọn <strong>Thanh toán tiền mặt tại gara</strong><?= $paymentAmount > 0 ? ' với số tiền <strong>' . number_format($paymentAmount, 0, ',', '.') . ' ₫</strong>' : '' ?>.
            <?= $isPayable
                ? 'Sau khi xác nhận, thu ngân sẽ đối chiếu và hoàn tất hóa đơn cho bạn tại quầy.'
                : 'Sau khi gara lập hóa đơn chính thức, bạn có thể thanh toán trực tiếp tại quầy thu ngân.' ?>
        </p>
        <?php if ($isPayable): ?>
            <button class="button" type="submit">Xác nhận thanh toán tiền mặt</button>
        <?php endif; ?>
    </div>

    <div id="panel-bank" hidden style="margin-top:14px;padding:20px;border:1px solid #dce5ee;border-radius:12px;background:#fff;max-width:560px">
        <h4 style="margin:0 0 14px;color:#111827;font-size:1.05rem;font-weight:700">Thông tin thanh toán</h4>
        <div id="online-payment-error" hidden style="margin-bottom:12px;padding:10px 12px;border-radius:8px;border:1px solid #fecaca;background:#fef2f2;color:#b91c1c;font-size:.86rem;font-weight:500"></div>
        <div style="display:grid;gap:12px">
            <div>
                <label for="billing_name" style="display:block;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">Họ và tên <span style="color:#dc2626">*</span></label>
                <input type="text" id="billing_name" name="billing_name" placeholder="Nguyễn Văn A" autocomplete="name" style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#f3f4f6;font-size:.92rem;color:#111827">
            </div>

            <div>
                <label for="billing_address" style="display:block;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">Dòng địa chỉ 1 <span style="color:#dc2626">*</span></label>
                <input type="text" id="billing_address" name="billing_address" placeholder="Số nhà, tên đường, phường/xã..." autocomplete="street-address" style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#f3f4f6;font-size:.92rem;color:#111827">
            </div>
        </div>

        <h4 style="margin:20px 0 12px;color:#111827;font-size:1.05rem;font-weight:700">Phương thức thanh toán</h4>
        <div style="display:grid;gap:12px">
            <div>
                <label for="card_number" style="display:block;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">Số thẻ <span style="color:#dc2626">*</span></label>
                <div style="position:relative;display:flex;align-items:center">
                    <input type="text" id="card_number" name="card_number" inputmode="numeric" maxlength="19" placeholder="1234 1234 1234 1234" autocomplete="cc-number" style="width:100%;box-sizing:border-box;padding:10px 150px 10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#f3f4f6;font-size:.92rem;color:#111827">
                    <div style="position:absolute;right:10px;display:flex;gap:4px;pointer-events:none">
                        <span style="padding:2px 5px;border-radius:3px;background:#1a1f71;color:#fff;font-size:.62rem;font-weight:800;letter-spacing:.3px">VISA</span>
                        <span style="padding:2px 5px;border-radius:3px;background:#eb001b;color:#fff;font-size:.62rem;font-weight:800">MC</span>
                        <span style="padding:2px 5px;border-radius:3px;background:#2e77bc;color:#fff;font-size:.62rem;font-weight:800">AMEX</span>
                        <span style="padding:2px 5px;border-radius:3px;background:#ff6000;color:#fff;font-size:.62rem;font-weight:800">DISC</span>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <div>
                    <label for="card_expiry" style="display:block;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">Ngày hết hạn <span style="color:#dc2626">*</span></label>
                    <input type="text" id="card_expiry" name="card_expiry" inputmode="numeric" maxlength="7" placeholder="MM / YY" autocomplete="cc-exp" style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#f3f4f6;font-size:.92rem;color:#111827">
                </div>
                <div>
                    <label for="card_cvc" style="display:block;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">Mã bảo mật <span style="color:#dc2626">*</span></label>
                    <input type="text" id="card_cvc" name="card_cvc" inputmode="numeric" maxlength="4" placeholder="CVC" autocomplete="cc-csc" style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#f3f4f6;font-size:.92rem;color:#111827">
                </div>
            </div>

            <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;color:#374151;cursor:pointer;margin-top:2px">
                <input type="checkbox" name="save_payment_info" value="1" style="width:16px;height:16px;accent-color:#2563eb">
                <span>Lưu thông tin thanh toán cho các giao dịch mua về sau</span>
            </label>

            <?php if ($isPayable): ?>
                <div style="margin-top:6px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                    <button class="button" type="submit">Mô phỏng thanh toán (<?= number_format($paymentAmount, 0, ',', '.') ?> ₫)</button>
                    <button type="button" id="close-online-panel-btn" style="padding:10px 16px;border:1px solid #cbd6e1;border-radius:8px;background:#f8fafc;color:#123b5d;font-weight:600;cursor:pointer">Lưu &amp; Đóng</button>
                    <small style="color:#667788">Chỉ cập nhật trạng thái mô phỏng; không xác nhận đã nhận tiền thực tế.</small>
                </div>
            <?php else: ?>
                <div style="margin-top:6px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                    <button type="button" id="close-online-panel-btn" class="button">Lưu</button>
                    <small style="color:#667788">Khi gara lập hóa đơn chính thức, nút xác nhận thanh toán online sẽ xuất hiện tại đây hoặc trong mục Hóa đơn.</small>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($isPayable): ?>
        </form>
    <?php endif; ?>
</section>
<script>
    (function () {
        var optCash = document.getElementById('opt-cash');
        var optBank = document.getElementById('opt-bank');
        var panelCash = document.getElementById('panel-cash');
        var panelBank = document.getElementById('panel-bank');
        var radios = document.querySelectorAll('#payment-section input[name="payment_method"]');
        var requiredOnlineFields = ['billing_name', 'billing_address', 'card_number', 'card_expiry', 'card_cvc'];
        var cardNumberInput = document.getElementById('card_number');
        var cardExpiryInput = document.getElementById('card_expiry');
        var cardCvcInput = document.getElementById('card_cvc');
        var onlineErrorBox = document.getElementById('online-payment-error');
        var payForm = document.getElementById('customer-pay-form');

        function clearOnlineError() {
            if (onlineErrorBox) {
                onlineErrorBox.hidden = true;
                onlineErrorBox.textContent = '';
            }
            requiredOnlineFields.forEach(function (id) {
                var el = document.getElementById(id);
                if (el) {
                    el.style.borderColor = '#e5e7eb';
                }
            });
        }

        function showOnlineError(message, focusEl) {
            if (onlineErrorBox) {
                onlineErrorBox.textContent = message;
                onlineErrorBox.hidden = false;
            }
            if (focusEl) {
                focusEl.style.borderColor = '#dc2626';
                focusEl.focus();
            }
        }

        function validateOnlinePanel() {
            clearOnlineError();

            var billingName = document.getElementById('billing_name');
            var billingAddress = document.getElementById('billing_address');

            if (!billingName || billingName.value.trim() === '') {
                showOnlineError('Vui lòng nhập Họ và tên.', billingName);
                return false;
            }
            if (!billingAddress || billingAddress.value.trim() === '') {
                showOnlineError('Vui lòng nhập Dòng địa chỉ 1.', billingAddress);
                return false;
            }

            var cardDigits = cardNumberInput ? cardNumberInput.value.replace(/\D/g, '') : '';
            if (cardDigits.length < 13 || cardDigits.length > 16) {
                showOnlineError('Số thẻ không hợp lệ (cần 13 đến 16 chữ số).', cardNumberInput);
                return false;
            }

            var expiryVal = cardExpiryInput ? cardExpiryInput.value.trim() : '';
            var expiryMatch = expiryVal.match(/^(\d{2})\s*\/\s*(\d{2})$/);
            if (!expiryMatch) {
                showOnlineError('Ngày hết hạn phải đúng định dạng MM / YY.', cardExpiryInput);
                return false;
            }
            var expMonth = parseInt(expiryMatch[1], 10);
            if (expMonth < 1 || expMonth > 12) {
                showOnlineError('Tháng hết hạn không hợp lệ (01 - 12).', cardExpiryInput);
                return false;
            }

            var cvcDigits = cardCvcInput ? cardCvcInput.value.replace(/\D/g, '') : '';
            if (cvcDigits.length < 3 || cvcDigits.length > 4) {
                showOnlineError('Mã bảo mật (CVC) phải gồm 3 hoặc 4 chữ số.', cardCvcInput);
                return false;
            }

            return true;
        }

        function syncPanels() {
            var selected = document.querySelector('#payment-section input[name="payment_method"]:checked');
            var isBank = selected && selected.value === 'bank_transfer';
            if (optCash) {
                optCash.style.borderColor = !isBank ? '#2563eb' : '#dce5ee';
                optCash.style.background = !isBank ? '#f0f6ff' : '#fff';
            }
            if (optBank) {
                optBank.style.borderColor = isBank ? '#2563eb' : '#dce5ee';
                optBank.style.background = isBank ? '#f0f6ff' : '#fff';
            }
            if (panelCash) panelCash.hidden = isBank;
            if (panelBank) panelBank.hidden = !isBank;

            requiredOnlineFields.forEach(function (id) {
                var el = document.getElementById(id);
                if (el) {
                    el.required = !!isBank;
                }
            });
        }

        radios.forEach(function (radio) {
            radio.addEventListener('change', syncPanels);
        });

        if (cardNumberInput) {
            cardNumberInput.addEventListener('input', function () {
                var digits = cardNumberInput.value.replace(/\D/g, '').slice(0, 16);
                cardNumberInput.value = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
            });
        }

        if (cardExpiryInput) {
            cardExpiryInput.addEventListener('input', function () {
                var digits = cardExpiryInput.value.replace(/\D/g, '').slice(0, 4);
                cardExpiryInput.value = digits.length > 2 ? digits.slice(0, 2) + ' / ' + digits.slice(2) : digits;
            });
        }

        if (cardCvcInput) {
            cardCvcInput.addEventListener('input', function () {
                cardCvcInput.value = cardCvcInput.value.replace(/\D/g, '').slice(0, 4);
            });
        }

        var closeOnlinePanelBtn = document.getElementById('close-online-panel-btn');
        if (closeOnlinePanelBtn && panelBank) {
            closeOnlinePanelBtn.addEventListener('click', function () {
                if (!validateOnlinePanel()) {
                    return;
                }
                panelBank.hidden = true;
            });
        }

        if (payForm) {
            payForm.addEventListener('submit', function (event) {
                var selected = document.querySelector('#payment-section input[name="payment_method"]:checked');
                if (selected && selected.value === 'bank_transfer' && !validateOnlinePanel()) {
                    event.preventDefault();
                }
            });
        }

        syncPanels();
    }());
</script>
