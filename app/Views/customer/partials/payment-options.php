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
            ? 'Chọn hình thức thanh toán. Giao dịch chuyển khoản và tiền mặt đều được ghi nhận để Admin xác nhận.'
            : 'Bạn có thể chọn trước hình thức thanh toán tiền mặt tại gara hoặc chuyển khoản ngân hàng.' ?>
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
                <strong style="color:#123b5d;display:block">2. Chuyển khoản ngân hàng</strong>
                <small style="color:#667788;line-height:1.45">Ghi nhận yêu cầu thanh toán chờ xác nhận; không thu thập thông tin thẻ hoặc dữ liệu tài khoản ngân hàng.</small>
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
        <h4 style="margin:0 0 10px;color:#111827;font-size:1.05rem">Ghi nhận chuyển khoản</h4>
        <p style="margin:0 0 12px;color:#667788;line-height:1.55">
            Giao dịch chỉ được ghi nhận là <strong>Chờ xác nhận</strong>. Không nhập số thẻ, CVV hay mật khẩu ngân hàng trên website này.
        </p>
        <div style="display:grid;gap:8px;color:#253f55">
            <div><strong>Số tiền:</strong> <?= number_format($paymentAmount, 0, ',', '.') ?> ₫</div>
            <div><strong>Mã tham chiếu:</strong> <?= e($paymentReference) ?></div>
            <?php if ($isPayable): ?>
                <button class="button" type="submit" style="justify-self:start;margin-top:6px">Ghi nhận chuyển khoản chờ xác nhận</button>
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
        }

        radios.forEach(function (radio) {
            radio.addEventListener('change', syncPanels);
        });

        syncPanels();
    }());
</script>
