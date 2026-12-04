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
            ? 'Vui lòng chọn 1 trong 2 hình thức thanh toán bên dưới.'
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
                <strong style="color:#123b5d;display:block">2. Thanh toán tài khoản (Mã QR)</strong>
                <small style="color:#667788;line-height:1.45">Quét mã QR chuyển khoản tới tài khoản ngân hàng mẫu của AutoCare Hub.</small>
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

    <div id="panel-bank" hidden style="margin-top:14px;padding:16px;border:1px solid #dce5ee;border-radius:12px;background:#fff">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:18px;align-items:center">
            <div style="display:grid;place-items:center;padding:12px;border:1px solid #e3eaf1;border-radius:12px;background:#fff">
                <svg viewBox="0 0 180 180" width="176" height="176" role="img" aria-label="Mã QR thanh toán mẫu AutoCare Hub" style="display:block">
                    <rect width="180" height="180" fill="#ffffff"/>
                    <rect x="10" y="10" width="46" height="46" fill="#0b2740"/>
                    <rect x="16" y="16" width="34" height="34" fill="#ffffff"/>
                    <rect x="22" y="22" width="22" height="22" fill="#0b2740"/>
                    <rect x="124" y="10" width="46" height="46" fill="#0b2740"/>
                    <rect x="130" y="16" width="34" height="34" fill="#ffffff"/>
                    <rect x="136" y="22" width="22" height="22" fill="#0b2740"/>
                    <rect x="10" y="124" width="46" height="46" fill="#0b2740"/>
                    <rect x="16" y="130" width="34" height="34" fill="#ffffff"/>
                    <rect x="22" y="136" width="22" height="22" fill="#0b2740"/>
                    <rect x="66" y="12" width="8" height="8" fill="#0b2740"/>
                    <rect x="82" y="12" width="16" height="8" fill="#0b2740"/>
                    <rect x="106" y="12" width="8" height="8" fill="#0b2740"/>
                    <rect x="66" y="28" width="16" height="8" fill="#0b2740"/>
                    <rect x="90" y="28" width="8" height="8" fill="#0b2740"/>
                    <rect x="106" y="28" width="10" height="16" fill="#0b2740"/>
                    <rect x="66" y="44" width="8" height="12" fill="#0b2740"/>
                    <rect x="82" y="44" width="16" height="8" fill="#0b2740"/>
                    <rect x="12" y="66" width="16" height="8" fill="#0b2740"/>
                    <rect x="36" y="66" width="8" height="16" fill="#0b2740"/>
                    <rect x="52" y="66" width="14" height="8" fill="#0b2740"/>
                    <rect x="74" y="66" width="32" height="32" rx="6" fill="#2563eb"/>
                    <text x="90" y="87" text-anchor="middle" fill="#ffffff" font-size="14" font-weight="800" font-family="Arial,sans-serif">AH</text>
                    <rect x="114" y="66" width="16" height="8" fill="#0b2740"/>
                    <rect x="138" y="66" width="8" height="16" fill="#0b2740"/>
                    <rect x="154" y="66" width="16" height="8" fill="#0b2740"/>
                    <rect x="12" y="82" width="8" height="16" fill="#0b2740"/>
                    <rect x="28" y="90" width="16" height="8" fill="#0b2740"/>
                    <rect x="52" y="82" width="14" height="16" fill="#0b2740"/>
                    <rect x="114" y="82" width="8" height="24" fill="#0b2740"/>
                    <rect x="130" y="90" width="24" height="8" fill="#0b2740"/>
                    <rect x="162" y="82" width="8" height="16" fill="#0b2740"/>
                    <rect x="12" y="106" width="24" height="8" fill="#0b2740"/>
                    <rect x="44" y="106" width="22" height="8" fill="#0b2740"/>
                    <rect x="74" y="106" width="16" height="8" fill="#0b2740"/>
                    <rect x="98" y="106" width="8" height="16" fill="#0b2740"/>
                    <rect x="130" y="106" width="16" height="16" fill="#0b2740"/>
                    <rect x="154" y="106" width="16" height="8" fill="#0b2740"/>
                    <rect x="66" y="124" width="16" height="8" fill="#0b2740"/>
                    <rect x="90" y="124" width="16" height="16" fill="#0b2740"/>
                    <rect x="114" y="124" width="16" height="8" fill="#0b2740"/>
                    <rect x="138" y="124" width="8" height="24" fill="#0b2740"/>
                    <rect x="154" y="124" width="16" height="16" fill="#0b2740"/>
                    <rect x="66" y="140" width="8" height="24" fill="#0b2740"/>
                    <rect x="82" y="148" width="24" height="8" fill="#0b2740"/>
                    <rect x="114" y="140" width="16" height="16" fill="#0b2740"/>
                    <rect x="146" y="154" width="24" height="16" fill="#0b2740"/>
                    <rect x="82" y="162" width="16" height="8" fill="#0b2740"/>
                    <rect x="106" y="162" width="24" height="8" fill="#0b2740"/>
                </svg>
                <small style="margin-top:8px;color:#526678;font-size:.76rem;font-weight:700">Mã QR Website (Mẫu)</small>
            </div>
            <div style="display:grid;gap:8px;font-size:.9rem;color:#253f55">
                <div style="display:flex;justify-content:space-between;gap:12px;padding:6px 0;border-bottom:1px dashed #e7edf3"><span>Ngân hàng</span><strong>Vietcombank (Tài khoản mẫu)</strong></div>
                <div style="display:flex;justify-content:space-between;gap:12px;padding:6px 0;border-bottom:1px dashed #e7edf3"><span>Số tài khoản</span><strong>1029384756</strong></div>
                <div style="display:flex;justify-content:space-between;gap:12px;padding:6px 0;border-bottom:1px dashed #e7edf3"><span>Chủ tài khoản</span><strong>AUTOCARE HUB GARAGE</strong></div>
                <?php if ($paymentAmount > 0): ?>
                    <div style="display:flex;justify-content:space-between;gap:12px;padding:6px 0;border-bottom:1px dashed #e7edf3"><span>Số tiền<?= $isPayable ? '' : ' (tham khảo)' ?></span><strong style="color:#b42318"><?= number_format($paymentAmount, 0, ',', '.') ?> ₫</strong></div>
                <?php endif; ?>
                <div style="display:flex;justify-content:space-between;gap:12px;padding:6px 0">
                    <span>Nội dung CK</span>
                    <span>
                        <strong id="transfer-note-text"><?= e($paymentReference) ?></strong>
                        <button type="button" id="copy-note-btn" style="margin-left:6px;padding:2px 8px;border:1px solid #cbd6e1;border-radius:6px;background:#f8fafc;color:#123b5d;font-size:.75rem;font-weight:700;cursor:pointer">Sao chép</button>
                    </span>
                </div>
                <?php if ($isPayable): ?>
                    <div style="margin-top:8px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                        <button class="button" type="submit">Tôi đã chuyển khoản (Xác nhận)</button>
                        <small style="color:#667788">Hệ thống mẫu sẽ ghi nhận giao dịch chuyển khoản ngay.</small>
                    </div>
                <?php else: ?>
                    <small style="color:#667788;margin-top:4px">Khi gara lập hóa đơn chính thức, nút xác nhận thanh toán sẽ xuất hiện tại đây hoặc trong mục Hóa đơn.</small>
                <?php endif; ?>
            </div>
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
        var copyBtn = document.getElementById('copy-note-btn');
        var noteEl = document.getElementById('transfer-note-text');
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

        if (copyBtn && noteEl && navigator.clipboard) {
            copyBtn.addEventListener('click', function () {
                navigator.clipboard.writeText(noteEl.textContent.trim()).then(function () {
                    copyBtn.textContent = 'Đã chép';
                    window.setTimeout(function () {
                        copyBtn.textContent = 'Sao chép';
                    }, 1500);
                });
            });
        }

        syncPanels();
    }());
</script>
