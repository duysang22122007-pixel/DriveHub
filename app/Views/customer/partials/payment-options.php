<?php

declare(strict_types=1);

/**
 * Shared payment block for appointment previews and payable invoices.
 *
 * Expected variables:
 * - $paymentAmount (float)
 * - $paymentReference (string)
 * - $paymentInvoiceId (int|null)
 */
$paymentAmount = max(0.0, (float) ($paymentAmount ?? 0.0));
$paymentReference = (string) ($paymentReference ?? 'AUTOCARE');
$paymentInvoiceId = isset($paymentInvoiceId) && is_int($paymentInvoiceId) && $paymentInvoiceId > 0
    ? $paymentInvoiceId
    : null;
$paymentFieldErrors = is_array($paymentFieldErrors ?? null) ? $paymentFieldErrors : [];
$isPayable = $paymentInvoiceId !== null && $paymentAmount > 0;
$paymentMethodsUrl = url('payment-methods');
$paymentRequestKey = bin2hex(random_bytes(32));
$paymentMethodRequestKey = bin2hex(random_bytes(32));
$paymentRequestIdentity = bin2hex(random_bytes(32));
?>
<section class="no-print" id="payment-section" style="margin-top:22px;padding:20px;border:1px solid #d5e3f3;border-radius:14px;background:#f8fbff">
    <style>
        #payment-section .payment-field-error { margin:5px 0 0;color:#b91c1c;font-size:.82rem;line-height:1.45; }
        #payment-section input[aria-invalid="true"] { border-color:#dc2626 !important; }
        #payment-section .payment-visibility-toggle { flex:0 0 auto;padding:8px 10px;border:1px solid #cbd6e1;border-radius:8px;background:#f8fafc;color:#123b5d;font-weight:600;cursor:pointer; }
        #payment-section .payment-visibility-toggle:focus-visible { outline:2px solid #2563eb;outline-offset:2px; }
        #payment-section .payment-visibility-toggle:disabled { cursor:not-allowed;opacity:.6; }
    </style>
    <h3 style="margin:0 0 4px;color:#123b5d">
        <?= $isPayable ? 'Thanh toán hóa đơn (Còn lại: ' . number_format($paymentAmount, 0, ',', '.') . ' ₫)' : 'Hình thức thanh toán hỗ trợ' ?>
    </h3>
    <p class="muted" style="margin:0;font-size:.88rem">
        <?= $isPayable
            ? 'Vui lòng chọn thanh toán tiền mặt hoặc thẻ Demo. Đây chỉ là mô phỏng; website không kết nối ngân hàng hoặc xác minh giao dịch thực.'
            : 'Bạn có thể chọn trước hình thức thanh toán tiền mặt tại gara.' ?>
    </p>

    <?php if ($isPayable): ?>
        <form method="post" action="<?= e(url('invoices/' . $paymentInvoiceId . '/pay')) ?>"
              id="customer-pay-form" data-no-draft data-payment-methods-url="<?= e($paymentMethodsUrl) ?>"
              data-has-card-errors="<?= $paymentFieldErrors !== [] ? '1' : '0' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="payment_idempotency_key" value="<?= e($paymentRequestKey) ?>">
            <input type="hidden" name="payment_method_idempotency_key" value="<?= e($paymentMethodRequestKey) ?>">
            <input type="hidden" name="payment_request_identity" value="<?= e($paymentRequestIdentity) ?>">
            <input type="hidden" name="payment_amount" value="<?= e(number_format($paymentAmount, 2, '.', '')) ?>">
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;margin-top:14px">
        <label id="opt-cash" style="display:flex;align-items:flex-start;gap:10px;padding:14px;border:2px solid #2563eb;border-radius:12px;background:#f0f6ff;cursor:pointer">
            <input type="radio" name="payment_method" value="cash"<?= $paymentFieldErrors === [] ? ' checked' : '' ?> style="margin-top:3px;width:18px;height:18px;accent-color:#2563eb">
            <div>
                <strong style="color:#123b5d;display:block">1. Thanh toán tiền mặt</strong>
                <small style="color:#667788;line-height:1.45">Thanh toán trực tiếp bằng tiền mặt tại quầy thu ngân của gara khi nhận xe.</small>
            </div>
        </label>
        <label id="opt-bank" style="display:flex;align-items:flex-start;gap:10px;padding:14px;border:2px solid #dce5ee;border-radius:12px;background:#fff;cursor:pointer">
            <input type="radio" name="payment_method" value="bank_transfer"<?= $paymentFieldErrors !== [] ? ' checked' : '' ?> style="margin-top:3px;width:18px;height:18px;accent-color:#2563eb">
            <div>
                <strong style="color:#123b5d;display:block">2. Thanh toán online (Thẻ Demo)</strong>
                <small style="color:#667788;line-height:1.45">Mô phỏng thanh toán bằng Visa, Mastercard, American Express hoặc Discover; không gửi giao dịch đến ngân hàng.</small>
            </div>
        </label>
    </div>

    <div id="panel-cash"<?= $paymentFieldErrors !== [] ? ' hidden' : '' ?> style="margin-top:14px;padding:16px;border:1px solid #dce5ee;border-radius:12px;background:#fff">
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

    <?php if ($isPayable): ?>
    <div id="panel-bank"<?= $paymentFieldErrors === [] ? ' hidden' : '' ?> style="margin-top:14px;padding:20px;border:1px solid #dce5ee;border-radius:12px;background:#fff;max-width:620px">
        <h4 style="margin:0 0 8px;color:#111827;font-size:1.05rem;font-weight:700">Thanh toán online Demo</h4>
        <p style="margin:0 0 14px;padding:10px 12px;border:1px solid #bfdbfe;border-radius:8px;background:#eff6ff;color:#1e3a8a;font-size:.86rem">
            Đây là phương thức thanh toán Demo, không thực hiện giao dịch ngân hàng thực tế. Chỉ sử dụng dữ liệu thẻ giả lập.
        </p>
        <div id="online-payment-error" role="alert" hidden style="margin-bottom:12px;padding:10px 12px;border-radius:8px;border:1px solid #fecaca;background:#fef2f2;color:#b91c1c;font-size:.86rem;font-weight:500"></div>
        <div id="online-payment-message" role="status" hidden style="margin-bottom:12px;padding:10px 12px;border-radius:8px;border:1px solid #bbf7d0;background:#f0fdf4;color:#166534;font-size:.86rem;font-weight:500"></div>
        <div id="saved-payment-methods" data-endpoint="<?= e($paymentMethodsUrl) ?>" style="margin-bottom:16px">
            <p class="muted" role="status">Đang tải phương thức Demo đã lưu…</p>
        </div>

        <label for="payment_method_id" style="display:block;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">Thẻ đã lưu</label>
        <select id="payment_method_id" name="payment_method_id" style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;font-size:.92rem;color:#111827">
            <option value="">Sử dụng thẻ khác</option>
        </select>

        <fieldset id="new-card-fields" style="display:grid;gap:12px;margin:14px 0 0;padding:14px;border:1px solid #e5e7eb;border-radius:10px">
            <legend style="padding:0 6px;font-weight:700;color:#1f2937">Thông tin thẻ Demo mới</legend>
            <div>
                <label for="billing_name" style="display:block;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">Tên chủ thẻ <span style="color:#dc2626">*</span></label>
                <input type="text" id="billing_name" name="billing_name" maxlength="100" autocomplete="name" aria-describedby="billing_name-error"<?= isset($paymentFieldErrors['billing_name']) ? ' aria-invalid="true"' : '' ?> style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;font-size:.92rem;color:#111827">
                <p class="payment-field-error" id="billing_name-error" role="alert"<?= isset($paymentFieldErrors['billing_name']) ? '' : ' hidden' ?>><?= e($paymentFieldErrors['billing_name'] ?? '') ?></p>
            </div>
            <div>
                <label for="billing_address" style="display:block;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">Địa chỉ thanh toán Demo <span style="color:#dc2626">*</span></label>
                <input type="text" id="billing_address" name="billing_address" maxlength="255" autocomplete="street-address" aria-describedby="billing_address-error"<?= isset($paymentFieldErrors['billing_address']) ? ' aria-invalid="true"' : '' ?> style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;font-size:.92rem;color:#111827">
                <p class="payment-field-error" id="billing_address-error" role="alert"<?= isset($paymentFieldErrors['billing_address']) ? '' : ' hidden' ?>><?= e($paymentFieldErrors['billing_address'] ?? '') ?></p>
            </div>
            <div>
                <label for="card_number" style="display:block;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">Số thẻ Demo <span style="color:#dc2626">*</span></label>
                <div style="display:flex;gap:8px">
                    <input type="password" id="card_number" name="card_number" inputmode="numeric" maxlength="19" autocomplete="off" placeholder="Chỉ nhập số thẻ giả lập" aria-describedby="card_number-error"<?= isset($paymentFieldErrors['card_number']) ? ' aria-invalid="true"' : '' ?> style="flex:1;min-width:0;box-sizing:border-box;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;font-size:.92rem;color:#111827">
                    <button class="payment-visibility-toggle" type="button" data-sensitive-toggle="card_number" aria-label="Hiện số thẻ" aria-pressed="false">Hiện</button>
                </div>
                <p class="payment-field-error" id="card_number-error" role="alert"<?= isset($paymentFieldErrors['card_number']) ? '' : ' hidden' ?>><?= e($paymentFieldErrors['card_number'] ?? '') ?></p>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px">
                <div>
                    <label for="card_expiry" style="display:block;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">Ngày hết hạn <span style="color:#dc2626">*</span></label>
                    <input type="text" id="card_expiry" name="card_expiry" inputmode="numeric" maxlength="7" autocomplete="off" placeholder="MM/YY" aria-describedby="card_expiry-error"<?= isset($paymentFieldErrors['card_expiry']) ? ' aria-invalid="true"' : '' ?> style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;font-size:.92rem;color:#111827">
                    <p class="payment-field-error" id="card_expiry-error" role="alert"<?= isset($paymentFieldErrors['card_expiry']) ? '' : ' hidden' ?>><?= e($paymentFieldErrors['card_expiry'] ?? '') ?></p>
                </div>
                <div>
                    <label for="card_cvc" style="display:block;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">CVC Demo <span style="color:#dc2626">*</span></label>
                    <div style="display:flex;gap:8px">
                        <input type="password" id="card_cvc" name="card_cvc" inputmode="numeric" maxlength="4" autocomplete="off" aria-describedby="card_cvc-error"<?= isset($paymentFieldErrors['card_cvc']) ? ' aria-invalid="true"' : '' ?> style="flex:1;min-width:0;box-sizing:border-box;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;font-size:.92rem;color:#111827">
                        <button class="payment-visibility-toggle" type="button" data-sensitive-toggle="card_cvc" aria-label="Hiện CVC" aria-pressed="false">Hiện</button>
                    </div>
                    <p class="payment-field-error" id="card_cvc-error" role="alert"<?= isset($paymentFieldErrors['card_cvc']) ? '' : ' hidden' ?>><?= e($paymentFieldErrors['card_cvc'] ?? '') ?></p>
                </div>
            </div>
            <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;color:#374151;cursor:pointer">
                <input type="checkbox" id="save_payment_info" name="save_payment_info" value="1" style="width:16px;height:16px;accent-color:#2563eb">
                <span>Lưu phương thức thanh toán cho lần sau</span>
            </label>
            <button type="button" id="add-payment-method-btn" style="justify-self:start;padding:9px 13px;border:1px solid #cbd6e1;border-radius:8px;background:#f8fafc;color:#123b5d;font-weight:600;cursor:pointer">Lưu thẻ Demo</button>
        </fieldset>

        <div id="pending-method-request" hidden role="status" style="margin-top:12px;padding:12px;border:1px solid #fcd34d;border-radius:8px;background:#fffbeb;color:#92400e">
            <p id="pending-method-request-message" style="margin:0 0 10px">Có yêu cầu lưu thẻ trước đó chưa xác nhận được kết quả. Để retry, nhập lại đúng thông tin thẻ của yêu cầu đó. Nếu muốn dùng thông tin khác, hãy bắt đầu yêu cầu mới.</p>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="button" id="retry-pending-method-btn" style="padding:7px 10px;border:1px solid #d97706;border-radius:7px;background:#fff;color:#92400e;font-weight:600;cursor:pointer">Retry yêu cầu cũ</button>
                <button type="button" id="new-pending-method-btn" style="padding:7px 10px;border:1px solid #cbd6e1;border-radius:7px;background:#fff;color:#334155;font-weight:600;cursor:pointer">Bắt đầu yêu cầu mới</button>
            </div>
        </div>

        <label for="demo_result" style="display:block;margin-top:16px;font-size:.86rem;font-weight:600;color:#1f2937;margin-bottom:5px">Kết quả mô phỏng</label>
        <select id="demo_result" name="demo_result" style="width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;font-size:.92rem;color:#111827">
            <option value="success">Demo thành công</option>
            <option value="failure">Demo thất bại</option>
        </select>

        <?php if ($isPayable): ?>
            <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                <button class="button" id="online-pay-button" type="submit">Thanh toán Demo (<?= number_format($paymentAmount, 0, ',', '.') ?> ₫)</button>
                <small style="color:#667788">Không thực hiện giao dịch thật.</small>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($isPayable): ?>
        </form>
    <?php else: ?>
        <div id="panel-bank" hidden style="margin-top:14px;padding:16px;border:1px solid #dce5ee;border-radius:12px;background:#fff">
            <p style="margin:0;color:#526678">Thẻ Demo có thể được sử dụng khi hóa đơn chính thức được lập.</p>
            <p style="margin:8px 0 0;color:#1e3a8a;font-size:.86rem">Đây là phương thức thanh toán Demo, không thực hiện giao dịch ngân hàng thực tế.</p>
        </div>
    <?php endif; ?>
</section>
<script>
    (function () {
        var section = document.getElementById('payment-section');
        if (!section) return;

        var form = document.getElementById('customer-pay-form');
        var optCash = document.getElementById('opt-cash');
        var optBank = document.getElementById('opt-bank');
        var panelCash = document.getElementById('panel-cash');
        var panelBank = document.getElementById('panel-bank');
        var radios = section.querySelectorAll('input[name="payment_method"]');
        var savedMethods = document.getElementById('saved-payment-methods');
        var savedMethodSelect = document.getElementById('payment_method_id');
        var newCardFields = document.getElementById('new-card-fields');
        var cardNumber = document.getElementById('card_number');
        var cardExpiry = document.getElementById('card_expiry');
        var cardCvc = document.getElementById('card_cvc');
        var saveCheckbox = document.getElementById('save_payment_info');
        var errorBox = document.getElementById('online-payment-error');
        var statusBox = document.getElementById('online-payment-message');
        var addButton = document.getElementById('add-payment-method-btn');
        var payButton = document.getElementById('online-pay-button');
        var payButtonDefaultText = payButton ? payButton.textContent : '';
        var pendingMethodRequest = document.getElementById('pending-method-request');
        var pendingMethodRequestMessage = document.getElementById('pending-method-request-message');
        var retryPendingMethodButton = document.getElementById('retry-pending-method-btn');
        var newPendingMethodButton = document.getElementById('new-pending-method-btn');

        if (!form) {
            radios.forEach(function (radio) {
                radio.addEventListener('change', function () {
                    var online = radio.checked && radio.value === 'bank_transfer';
                    if (!radio.checked) return;
                    panelCash.hidden = online;
                    panelBank.hidden = !online;
                    optCash.style.borderColor = online ? '#dce5ee' : '#2563eb';
                    optCash.style.background = online ? '#fff' : '#f0f6ff';
                    optBank.style.borderColor = online ? '#2563eb' : '#dce5ee';
                    optBank.style.background = online ? '#f0f6ff' : '#fff';
                });
            });
            return;
        }

        var fieldControls = {
            billing_name: document.getElementById('billing_name'),
            billing_address: document.getElementById('billing_address'),
            card_number: cardNumber,
            card_expiry: cardExpiry,
            card_cvc: cardCvc
        };
        var fieldErrorNodes = {
            billing_name: document.getElementById('billing_name-error'),
            billing_address: document.getElementById('billing_address-error'),
            card_number: document.getElementById('card_number-error'),
            card_expiry: document.getElementById('card_expiry-error'),
            card_cvc: document.getElementById('card_cvc-error')
        };

        var methodRequestStorageKey = 'drivehub:payment-method-idempotency:v1:'
            + encodeURIComponent(String(window.DriveHubFormDraftScope || 'guest'))
            + ':' + window.location.pathname + ':' + form.action;
        var methodRequestIdentityStorageKey = methodRequestStorageKey + ':identity';
        var methodRequestPending = false;
        var methodRequestNeedsChoice = false;
        var methodSaveInProgress = false;
        var paymentSubmitting = false;
        var disabledSensitiveSelections = {};
        var pendingSensitiveSelections = {};

        try {
            if (window.DriveHubFormDrafts && typeof window.DriveHubFormDrafts.clear === 'function') {
                window.DriveHubFormDrafts.clear(form);
            } else {
                var legacyDraftIdentity = form.dataset.draftKey || [
                    window.location.pathname,
                    form.action,
                    form.querySelector('input[name="action"][type="hidden"]')?.value || '',
                    form.querySelector('input[name="closed_date"][type="hidden"]')?.value || ''
                ].join('|');
                var legacyDraftKey = 'drivehub:form-draft:v1:'
                    + encodeURIComponent(String(window.DriveHubFormDraftScope || 'guest'))
                    + ':' + encodeURIComponent(legacyDraftIdentity);
                window.sessionStorage.removeItem(legacyDraftKey);
            }
        } catch (error) {
            console.error('Unable to clear an old payment form draft.', error);
        }

        try {
            var storedMethodKey = window.sessionStorage.getItem(methodRequestStorageKey);
            var storedRequestIdentity = window.sessionStorage.getItem(methodRequestIdentityStorageKey);
            if (storedMethodKey && /^[a-f0-9]{64}$/.test(storedMethodKey)
                && storedRequestIdentity && /^[a-f0-9]{64}$/.test(storedRequestIdentity)) {
                form.elements.namedItem('payment_method_idempotency_key').value = storedMethodKey;
                form.elements.namedItem('payment_request_identity').value = storedRequestIdentity;
                methodRequestPending = true;
                methodRequestNeedsChoice = true;
                pendingMethodRequest.hidden = false;
            } else if (storedMethodKey !== null || storedRequestIdentity !== null) {
                window.sessionStorage.removeItem(methodRequestStorageKey);
                window.sessionStorage.removeItem(methodRequestIdentityStorageKey);
            }
        } catch (error) {
            console.error('Unable to access the pending payment method request key.', error);
        }

        function csrfValue() {
            var token = form.querySelector('input[name="_token"]');
            return token ? token.value : '';
        }

        function showError(message) {
            errorBox.textContent = message;
            errorBox.hidden = false;
        }

        function clearError() {
            errorBox.textContent = '';
            errorBox.hidden = true;
        }

        function showStatus(message) {
            statusBox.textContent = message;
            statusBox.hidden = false;
        }

        function clearStatus() {
            statusBox.textContent = '';
            statusBox.hidden = true;
        }

        function setFieldError(name, message) {
            var control = fieldControls[name];
            var errorNode = fieldErrorNodes[name];
            if (!control || !errorNode) return;

            control.setAttribute('aria-invalid', 'true');
            errorNode.textContent = message;
            errorNode.hidden = false;
        }

        function restoreSensitiveInputSelection(input, selection) {
            if (!input || !selection || selection.start === null || selection.end === null) return;

            var savedValue = input.value;
            var restoreSelection = function () {
                if (input.value !== savedValue) return;
                var start = Math.min(selection.start, input.value.length);
                var end = Math.min(selection.end, input.value.length);
                input.setSelectionRange(start, end, selection.direction || 'none');
            };

            restoreSelection();
            window.requestAnimationFrame(restoreSelection);
        }

        function setSensitiveInputType(input, type, selection, restoreFocus) {
            if (!input) return;

            var savedSelection = selection || pendingSensitiveSelections[input.name] || {
                start: input.selectionStart,
                end: input.selectionEnd,
                direction: input.selectionDirection
            };
            if (input.type !== type) input.type = type;
            if (restoreFocus) input.focus();

            if (restoreFocus) {
                delete pendingSensitiveSelections[input.name];
                window.requestAnimationFrame(function () {
                    input.focus();
                    restoreSensitiveInputSelection(input, savedSelection);
                });
            }
            restoreSensitiveInputSelection(input, savedSelection);
        }

        function restorePendingSensitiveSelection(input) {
            var selection = pendingSensitiveSelections[input.name];
            if (!selection) return;

            delete pendingSensitiveSelections[input.name];
            restoreSensitiveInputSelection(input, selection);
        }

        function clearFieldError(name) {
            var control = fieldControls[name];
            var errorNode = fieldErrorNodes[name];
            if (!control || !errorNode) return;

            control.removeAttribute('aria-invalid');
            errorNode.textContent = '';
            errorNode.hidden = true;
        }

        function demoCardBrand(number) {
            if (/^4(?:[0-9]{12}|[0-9]{15})$/.test(number)) return 'Visa';
            if (/^5[1-5][0-9]{14}$/.test(number)) return 'Mastercard';
            if (/^3[47][0-9]{13}$/.test(number)) return 'American Express';
            if (/^(?:6011|65[0-9]{2})[0-9]{12}$/.test(number)) return 'Discover';
            return null;
        }

        function hasValidCardChecksum(number) {
            var sum = 0;
            var doubleDigit = false;
            for (var index = number.length - 1; index >= 0; index--) {
                var digit = Number(number[index]);
                if (doubleDigit) {
                    digit *= 2;
                    if (digit > 9) digit -= 9;
                }
                sum += digit;
                doubleDigit = !doubleDigit;
            }
            return sum % 10 === 0;
        }

        function validateNewCardFields() {
            Object.keys(fieldControls).forEach(clearFieldError);
            var firstInvalid = null;
            var valid = true;

            function invalid(name, message) {
                setFieldError(name, message);
                if (firstInvalid === null) firstInvalid = fieldControls[name];
                valid = false;
            }

            var billingName = fieldControls.billing_name.value.trim();
            if (billingName === '') {
                invalid('billing_name', 'Vui lòng nhập tên chủ thẻ.');
            } else if (Array.from(billingName).length > 100) {
                invalid('billing_name', 'Tên chủ thẻ không được vượt quá 100 ký tự.');
            }

            var billingAddress = fieldControls.billing_address.value.trim();
            if (billingAddress === '') {
                invalid('billing_address', 'Vui lòng nhập địa chỉ thanh toán Demo.');
            } else if (Array.from(billingAddress).length > 255) {
                invalid('billing_address', 'Địa chỉ thanh toán không được vượt quá 255 ký tự.');
            }

            var number = cardNumber.value.replace(/\D/g, '');
            var brand = demoCardBrand(number);
            if (number.length < 13 || number.length > 16 || brand === null) {
                invalid('card_number', 'Nhập số thẻ Demo 13–16 chữ số thuộc thương hiệu được hỗ trợ.');
            } else if (!hasValidCardChecksum(number)) {
                invalid('card_number', 'Số thẻ Demo không hợp lệ.');
            }

            var expiryMatch = cardExpiry.value.replace(/\s+/g, '').match(/^(0[1-9]|1[0-2])\/([0-9]{2})$/);
            if (!expiryMatch) {
                invalid('card_expiry', 'Ngày hết hạn Demo phải đúng định dạng MM / YY.');
            } else {
                var expiryYear = 2000 + Number(expiryMatch[2]);
                var expiryMonth = Number(expiryMatch[1]);
                var now = new Date();
                if (expiryYear < now.getFullYear()
                    || (expiryYear === now.getFullYear() && expiryMonth < now.getMonth() + 1)) {
                    invalid('card_expiry', 'Thẻ Demo đã hết hạn.');
                }
            }

            if (brand !== null) {
                var cvcLength = brand === 'American Express' ? 4 : 3;
                if (!new RegExp('^[0-9]{' + cvcLength + '}$').test(cardCvc.value.trim())) {
                    invalid('card_cvc', 'Mã bảo mật Demo không đúng số chữ số của thương hiệu thẻ.');
                }
            }

            if (firstInvalid) firstInvalid.focus();
            return valid;
        }

        form.addEventListener('invalid', function (event) {
            if (event.target && Object.prototype.hasOwnProperty.call(fieldControls, event.target.name)) {
                event.preventDefault();
                validateNewCardFields();
            }
        }, true);

        function readJson(response, message) {
            return response.text().then(function (text) {
                var data;
                try {
                    data = JSON.parse(text);
                } catch (error) {
                    throw new Error(message);
                }
                if (!response.ok) {
                    var requestError = new Error(data.error || message);
                    requestError.status = response.status;
                    requestError.field = typeof data.field === 'string' ? data.field : null;
                    throw requestError;
                }
                return data;
            });
        }

        function setNewCardEnabled(enabled) {
            enabled = enabled && !methodRequestNeedsChoice && !methodSaveInProgress && !paymentSubmitting;
            if (!enabled) {
                Array.prototype.forEach.call(newCardFields.querySelectorAll('[data-sensitive-toggle]'), function (button) {
                    var name = button.getAttribute('data-sensitive-toggle');
                    var input = fieldControls[name];
                    if (input) {
                        disabledSensitiveSelections[name] = {
                            start: input.selectionStart,
                            end: input.selectionEnd,
                            direction: input.selectionDirection
                        };
                    }
                });
            }
            Array.prototype.forEach.call(newCardFields.querySelectorAll('input'), function (input) {
                input.disabled = !enabled;
                if (['billing_name', 'billing_address', 'card_number', 'card_expiry', 'card_cvc'].indexOf(input.name) !== -1) {
                    input.required = enabled;
                }
            });
            Array.prototype.forEach.call(newCardFields.querySelectorAll('[data-sensitive-toggle]'), function (button) {
                button.disabled = !enabled;
                if (!enabled) {
                    var name = button.getAttribute('data-sensitive-toggle');
                    var input = fieldControls[name];
                    setSensitiveInputType(input, 'password', disabledSensitiveSelections[name]);
                    button.textContent = 'Hiện';
                    button.setAttribute('aria-pressed', 'false');
                    button.setAttribute('aria-label', button.getAttribute('data-sensitive-toggle') === 'card_number'
                        ? 'Hiện số thẻ'
                        : 'Hiện CVC');
                } else {
                    var enabledName = button.getAttribute('data-sensitive-toggle');
                    var enabledInput = fieldControls[enabledName];
                    var savedSelection = disabledSensitiveSelections[enabledName];
                    if (enabledInput && savedSelection) {
                        pendingSensitiveSelections[enabledName] = savedSelection;
                        restoreSensitiveInputSelection(enabledInput, savedSelection);
                        delete disabledSensitiveSelections[enabledName];
                    }
                }
            });
            addButton.disabled = !enabled;
        }

        function newKey() {
            var bytes = new Uint8Array(32);
            window.crypto.getRandomValues(bytes);
            return Array.prototype.map.call(bytes, function (byte) {
                return byte.toString(16).padStart(2, '0');
            }).join('');
        }

        function rotatePaymentRequestKey() {
            form.elements.namedItem('payment_idempotency_key').value = newKey();
        }

        function rotatePaymentMethodRequestKey() {
            form.elements.namedItem('payment_method_idempotency_key').value = newKey();
        }

        function rotatePaymentRequestIdentity() {
            form.elements.namedItem('payment_request_identity').value = newKey();
        }

        function persistPendingMethodRequestKey() {
            var key = form.elements.namedItem('payment_method_idempotency_key').value;
            var identity = form.elements.namedItem('payment_request_identity').value;
            if (!/^[a-f0-9]{64}$/.test(key) || !/^[a-f0-9]{64}$/.test(identity)) return false;

            try {
                window.sessionStorage.setItem(methodRequestStorageKey, key);
                window.sessionStorage.setItem(methodRequestIdentityStorageKey, identity);
                methodRequestPending = true;
                return true;
            } catch (error) {
                try {
                    window.sessionStorage.removeItem(methodRequestStorageKey);
                    window.sessionStorage.removeItem(methodRequestIdentityStorageKey);
                } catch (cleanupError) {
                    console.error('Unable to clear an incomplete payment method request key.', cleanupError);
                }
                console.error('Unable to persist the pending payment method request key.', error);
                return false;
            }
        }

        function completeMethodRequest() {
            try {
                window.sessionStorage.removeItem(methodRequestStorageKey);
                window.sessionStorage.removeItem(methodRequestIdentityStorageKey);
                methodRequestPending = false;
                methodRequestNeedsChoice = false;
                pendingMethodRequest.hidden = true;
                rotatePaymentMethodRequestKey();
                rotatePaymentRequestIdentity();
                syncPanels();
                return true;
            } catch (error) {
                console.error('Unable to clear the completed payment method request key.', error);
                return false;
            }
        }

        function syncPanels() {
            var selected = section.querySelector('input[name="payment_method"]:checked');
            var online = selected && selected.value === 'bank_transfer';
            optCash.style.borderColor = online ? '#dce5ee' : '#2563eb';
            optCash.style.background = online ? '#fff' : '#f0f6ff';
            optBank.style.borderColor = online ? '#2563eb' : '#dce5ee';
            optBank.style.background = online ? '#f0f6ff' : '#fff';
            panelCash.hidden = online;
            panelBank.hidden = !online;
            setNewCardEnabled(Boolean(online && !savedMethodSelect.value));
        }

        retryPendingMethodButton.addEventListener('click', function () {
            methodRequestNeedsChoice = false;
            retryPendingMethodButton.hidden = true;
            pendingMethodRequestMessage.textContent = 'Đang retry yêu cầu cũ. Nhập lại đúng thông tin ban đầu; nếu muốn lưu thẻ khác, hãy chọn “Bắt đầu yêu cầu mới” trước.';
            syncPanels();
            clearError();
            showStatus('Nhập lại đúng thông tin của yêu cầu cũ để retry cùng key.');
        });

        newPendingMethodButton.addEventListener('click', function () {
            if (!completeMethodRequest()) {
                showError('Không thể xóa key đang chờ khỏi sessionStorage; chưa thể bắt đầu yêu cầu mới.');
                return;
            }
            clearError();
            showStatus('Đã bắt đầu yêu cầu lưu thẻ mới.');
        });

        function renderMethods(methods) {
            while (savedMethodSelect.options.length > 1) savedMethodSelect.remove(1);
            while (savedMethods.firstChild) savedMethods.removeChild(savedMethods.firstChild);

            if (!methods.length) {
                var empty = document.createElement('p');
                empty.className = 'muted';
                empty.textContent = 'Bạn chưa có thẻ Demo đã lưu.';
                savedMethods.appendChild(empty);
                return;
            }

            var list = document.createElement('div');
            list.style.display = 'grid';
            list.style.gap = '8px';
            methods.forEach(function (method) {
                var option = document.createElement('option');
                option.value = String(method.id);
                option.textContent = method.card_brand + ' **** ' + method.last_four;
                savedMethodSelect.appendChild(option);

                var row = document.createElement('div');
                row.style.cssText = 'display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 10px;border:1px solid #e5e7eb;border-radius:8px;background:#fff';
                var name = document.createElement('span');
                name.textContent = method.card_brand + ' **** **** **** ' + method.last_four;
                var remove = document.createElement('button');
                remove.type = 'button';
                remove.textContent = 'Xóa';
                remove.style.cssText = 'padding:6px 10px;border:1px solid #fecaca;border-radius:7px;background:#fff;color:#b42318;font-weight:600;cursor:pointer';
                remove.addEventListener('click', function () {
                    if (!window.confirm('Bạn có chắc muốn xóa thẻ Demo này?')) return;
                    clearError();
                    clearStatus();
                    remove.disabled = true;
                    remove.textContent = 'Đang xóa…';
                    var body = new URLSearchParams();
                    body.set('_token', csrfValue());
                    fetch(<?= json_encode(url('payment-methods/'), JSON_THROW_ON_ERROR) ?> + encodeURIComponent(method.id) + '/delete', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
                        body: body.toString(),
                        credentials: 'same-origin'
                    }).then(function (response) {
                        return readJson(response, 'Không thể xóa thẻ Demo.');
                    }).then(function (data) {
                            if (!data.success) throw new Error(data.error || 'Không thể xóa thẻ Demo.');
                            return fetchMethods();
                    }).then(function () {
                        showStatus('Đã xóa phương thức thanh toán Demo.');
                    }).catch(function (error) {
                        remove.disabled = false;
                        remove.textContent = 'Xóa';
                        showError(error.message);
                    });
                });
                row.appendChild(name);
                row.appendChild(remove);
                list.appendChild(row);
            });
            savedMethods.appendChild(list);
        }

        function fetchMethods() {
            savedMethods.textContent = 'Đang tải phương thức Demo đã lưu…';
            return fetch(savedMethods.getAttribute('data-endpoint'), {credentials: 'same-origin'})
                .then(function (response) {
                    return readJson(response, 'Không thể tải phương thức Demo đã lưu.');
                })
                .then(function (data) {
                    if (!Array.isArray(data.methods)) throw new Error('Dữ liệu phương thức Demo không hợp lệ.');
                    renderMethods(data.methods);
                    savedMethods.setAttribute('role', 'status');
                    syncPanels();
                })
                .catch(function (error) {
                    while (savedMethodSelect.options.length > 1) savedMethodSelect.remove(1);
                    savedMethodSelect.value = '';
                    savedMethods.setAttribute('role', 'alert');
                    savedMethods.textContent = error.message;
                    syncPanels();
                    throw error;
                });
        }

        function saveNewPaymentMethod() {
            if (methodSaveInProgress) {
                showStatus('Yêu cầu lưu thẻ Demo đang được xử lý.');
                return Promise.resolve(false);
            }
            if (!persistPendingMethodRequestKey()) {
                showError('Không thể lưu trạng thái yêu cầu trong phiên trình duyệt. Hãy bật sessionStorage rồi thử lại.');
                return Promise.resolve(false);
            }

            methodSaveInProgress = true;
            var body = new URLSearchParams();
            ['_token', 'payment_method_idempotency_key', 'payment_request_identity', 'billing_name', 'billing_address', 'card_number', 'card_expiry', 'card_cvc']
                .forEach(function (name) {
                    var field = form.elements.namedItem(name);
                    if (field) body.set(name, field.value);
                });
            setNewCardEnabled(false);

            return fetch(<?= json_encode($paymentMethodsUrl, JSON_THROW_ON_ERROR) ?>, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
                body: body.toString(),
                credentials: 'same-origin'
            }).then(function (response) {
                return readJson(response, 'Không thể lưu thẻ Demo.');
            }).then(function (data) {
                if (!data.success) throw new Error(data.error || 'Không thể lưu thẻ Demo.');
                var method = data.method;
                return fetchMethods().then(function () {
                    if (!completeMethodRequest()) {
                        showError('Thẻ đã được lưu, nhưng chưa thể hoàn tất trạng thái yêu cầu. Tải lại trang và thử lại trước khi lưu thẻ khác.');
                        return false;
                    }
                    savedMethodSelect.value = String(method.id);
                    cardNumber.value = '';
                    cardExpiry.value = '';
                    cardCvc.value = '';
                    Object.keys(fieldControls).forEach(clearFieldError);
                    saveCheckbox.checked = false;
                    rotatePaymentRequestKey();
                    syncPanels();
                    clearError();
                    showStatus('Đã lưu phương thức thanh toán Demo.');
                    return true;
                });
            }).catch(function (error) {
                if (error.status === 409 || error.status === 422) {
                    if (!completeMethodRequest()) {
                        showError(error.message + ' Không thể xóa key đã hoàn tất khỏi sessionStorage; hãy thử lại sau.');
                        return false;
                    }
                } else if (methodRequestPending) {
                    methodRequestNeedsChoice = true;
                    pendingMethodRequest.hidden = false;
                    retryPendingMethodButton.hidden = false;
                    pendingMethodRequestMessage.textContent = 'Có yêu cầu lưu thẻ trước đó chưa xác nhận được kết quả. Để retry, nhập lại đúng thông tin thẻ của yêu cầu đó. Nếu muốn dùng thông tin khác, hãy bắt đầu yêu cầu mới.';
                    syncPanels();
                }
                if (error.field) setFieldError(error.field, error.message);
                showError(error.message);
                return false;
            }).finally(function () {
                methodSaveInProgress = false;
                syncPanels();
            });
        }

        newCardFields.querySelectorAll('[data-sensitive-toggle]').forEach(function (button) {
            button.addEventListener('mousedown', function (event) {
                if (event.button === 0) event.preventDefault();
            });
            var sensitiveInput = fieldControls[button.getAttribute('data-sensitive-toggle')];
            if (sensitiveInput) {
                sensitiveInput.addEventListener('pointerdown', function () {
                    delete pendingSensitiveSelections[sensitiveInput.name];
                });
                sensitiveInput.addEventListener('focus', function () {
                    var pendingSelection = pendingSensitiveSelections[sensitiveInput.name];
                    if (!pendingSelection) return;

                    restoreSensitiveInputSelection(sensitiveInput, pendingSelection);
                });
            }
            button.addEventListener('click', function () {
                var name = button.getAttribute('data-sensitive-toggle');
                var input = fieldControls[name];
                if (!input || input.disabled) return;

                var visible = input.type === 'password';
                setSensitiveInputType(input, visible ? 'text' : 'password', null, true);
                button.textContent = visible ? 'Ẩn' : 'Hiện';
                button.setAttribute('aria-pressed', String(visible));
                button.setAttribute('aria-label', (visible ? 'Ẩn ' : 'Hiện ')
                    + (name === 'card_number' ? 'số thẻ' : 'CVC'));
            });
        });

        radios.forEach(function (radio) {
            radio.addEventListener('change', syncPanels);
        });
        savedMethodSelect.addEventListener('change', syncPanels);

        function digitCountBefore(value, position) {
            return value.slice(0, position).replace(/\D/g, '').length;
        }

        function positionAfterDigits(value, digitCount) {
            if (digitCount <= 0) return 0;

            var found = 0;
            for (var index = 0; index < value.length; index++) {
                if (/[0-9]/.test(value.charAt(index)) && ++found === digitCount) return index + 1;
            }

            return value.length;
        }

        function formatDigitInput(field, maxDigits, formatter) {
            var value = field.value;
            var start = field.selectionStart === null ? value.length : field.selectionStart;
            var end = field.selectionEnd === null ? start : field.selectionEnd;
            var startDigitCount = digitCountBefore(value, start);
            var endDigitCount = digitCountBefore(value, end);
            var digits = value.replace(/\D/g, '').slice(0, maxDigits);
            var formatted = formatter(digits);

            if (formatted !== value) field.value = formatted;
            field.setSelectionRange(
                positionAfterDigits(formatted, Math.min(startDigitCount, digits.length)),
                positionAfterDigits(formatted, Math.min(endDigitCount, digits.length)),
                field.selectionDirection || 'none'
            );
        }

        function moveCaretAcrossSeparator(event, field, separator) {
            if (event.key !== 'Backspace' && event.key !== 'Delete') return;

            var start = field.selectionStart;
            var end = field.selectionEnd;
            if (start === null || start !== end) return;

            if (event.key === 'Backspace' && start > 0 && field.value.charAt(start - 1) === separator) {
                field.setSelectionRange(start - 1, start - 1);
            } else if (event.key === 'Delete' && start < field.value.length && field.value.charAt(start) === separator) {
                field.setSelectionRange(start + 1, start + 1);
            }
        }

        var formatCardNumber = function (digits) {
            return digits.replace(/(\d{4})(?=\d)/g, '$1 ');
        };
        var formatCardExpiry = function (digits) {
            return digits.length > 2 ? digits.slice(0, 2) + '/' + digits.slice(2) : digits;
        };
        [cardNumber, cardCvc].forEach(function (field) {
            field.addEventListener('keydown', function (event) {
                restorePendingSensitiveSelection(field);
                if (field === cardNumber) {
                    moveCaretAcrossSeparator(event, cardNumber, ' ');
                }
            });
            field.addEventListener('beforeinput', function () {
                restorePendingSensitiveSelection(field);
            });
        });
        cardExpiry.addEventListener('keydown', function (event) {
            moveCaretAcrossSeparator(event, cardExpiry, '/');
        });
        cardNumber.addEventListener('input', function () {
            formatDigitInput(cardNumber, 16, formatCardNumber);
        });
        cardExpiry.addEventListener('input', function () {
            formatDigitInput(cardExpiry, 4, formatCardExpiry);
        });
        cardCvc.addEventListener('input', function () {
            cardCvc.value = cardCvc.value.replace(/\D/g, '').slice(0, 4);
        });
        [cardNumber, cardExpiry, cardCvc].forEach(function (field) {
            field.addEventListener('input', function () {
                clearFieldError(field.name);
                clearError();
                rotatePaymentRequestKey();
                if (!methodRequestPending) rotatePaymentRequestIdentity();
            });
        });
        [fieldControls.billing_name, fieldControls.billing_address].forEach(function (field) {
            field.addEventListener('input', function () {
                clearFieldError(field.name);
                clearError();
            });
        });

        addButton.addEventListener('click', function () {
            clearError();
            clearStatus();
            if (!validateNewCardFields()) return;
            addButton.disabled = true;
            addButton.textContent = 'Đang lưu…';
            saveNewPaymentMethod().finally(function () {
                addButton.textContent = 'Lưu thẻ Demo';
                syncPanels();
            });
        });

        form.addEventListener('submit', function (event) {
            var selected = section.querySelector('input[name="payment_method"]:checked');
            if (selected && selected.value === 'bank_transfer') {
                if (paymentSubmitting) {
                    event.preventDefault();
                    return;
                }
                if (methodSaveInProgress) {
                    event.preventDefault();
                    showStatus('Đang lưu phương thức Demo. Vui lòng chờ hoàn tất trước khi thanh toán.');
                    return;
                }
                if (!savedMethodSelect.value && methodRequestNeedsChoice) {
                    event.preventDefault();
                    showError('Hãy retry yêu cầu lưu thẻ cũ hoặc bắt đầu yêu cầu mới trước khi thanh toán.');
                    return;
                }
                if (!savedMethodSelect.value && !validateNewCardFields()) {
                    event.preventDefault();
                    return;
                }
                if (!savedMethodSelect.value && saveCheckbox.checked) {
                    event.preventDefault();
                    paymentSubmitting = true;
                    if (payButton) {
                        payButton.disabled = true;
                        payButton.textContent = 'Đang lưu thẻ Demo…';
                    }
                    saveNewPaymentMethod().then(function (saved) {
                        if (!saved) {
                            paymentSubmitting = false;
                            if (payButton) {
                                payButton.disabled = false;
                                payButton.textContent = payButtonDefaultText;
                            }
                            syncPanels();
                            return;
                        }
                        form.submit();
                    }).catch(function (error) {
                        paymentSubmitting = false;
                        if (payButton) {
                            payButton.disabled = false;
                            payButton.textContent = payButtonDefaultText;
                        }
                        syncPanels();
                        showError(error.message || 'Không thể lưu phương thức Demo.');
                    });
                    return;
                }
                paymentSubmitting = true;
                if (payButton) {
                    payButton.disabled = true;
                    payButton.textContent = 'Đang xử lý Demo…';
                }
            }
        });

        if (form.dataset.hasCardErrors === '1') {
            radios.forEach(function (radio) {
                if (radio.value === 'bank_transfer') radio.checked = true;
            });
        }
        syncPanels();
        fetchMethods().catch(function (error) {
            showError(error.message + ' Bạn vẫn có thể nhập thẻ Demo mới.');
        });
    }());
</script>
