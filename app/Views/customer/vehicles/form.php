<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $editing ? 'Cập nhật xe' : 'Thêm xe' ?> | AutoCare Hub</title>
    <link rel="stylesheet" href="<?= e(url('assets/customer-header.css')) ?>">
    <style>
        :root { font-family: Inter, Arial, sans-serif; color:#172b3b; background:#f4f7fb; }
        * { box-sizing:border-box; } body { margin:0; min-height:100vh; }
        main { width:min(650px,calc(100% - 40px)); margin:38px auto; padding:30px; border:1px solid #e3eaf1; border-radius:16px; background:#fff; box-shadow:0 12px 35px #123b5d0c; }
        h1 { margin:0; color:#123b5d; } p { color:#667788; line-height:1.6; }
        .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:0 16px; }
        label { display:block; margin:15px 0 7px; color:#29445b; font-size:.9rem; font-weight:700; }
        input,select { width:100%; min-height:44px; padding:10px 12px; border:1px solid #cbd6e1; border-radius:8px; background:white; font:inherit; }
        .field-error { margin:5px 0 0; color:#b42318; font-size:.84rem; } .span { grid-column:1/-1; }
        .actions { display:flex; gap:10px; margin-top:23px; } .button { display:inline-flex; align-items:center; justify-content:center; min-height:43px; padding:0 16px; border:0; border-radius:8px; background:#2563eb; color:#fff; text-decoration:none; font:inherit; font-weight:700; cursor:pointer; }
        .button.secondary { background:#e9eff6; color:#123b5d; }
        .vehicle-image-control { grid-column:1/-1; }
        .vehicle-image-control .help { margin:6px 0 0; color:#667788; font-size:.82rem; }
        .vehicle-image-preview { display:grid; place-items:center; width:100%; max-width:360px; height:190px; margin-top:10px; overflow:hidden; border:1px solid #dce5ee; border-radius:10px; background:#edf3f8; }
        .vehicle-image-preview img { width:100%; height:100%; object-fit:cover; }
        .vehicle-image-clear { margin-top:10px; }
        @media(max-width:540px){main{width:calc(100% - 32px);margin:24px auto;padding:22px}.form-grid{grid-template-columns:1fr}.span,.vehicle-image-control{grid-column:auto}.actions{flex-direction:column}.button{width:100%}}
    </style>
</head>
<body>
<?php
$activeCustomerNav = 'vehicles';
require __DIR__ . '/../../partials/customer-header.php';
?>
<main>
    <h1><?= $editing ? 'Cập nhật thông tin xe' : 'Đăng ký xe mới' ?></h1>
    <p>Thông tin này được lưu trong hồ sơ tài khoản của bạn.</p>
    <form method="post" enctype="multipart/form-data" action="<?= e(url($editing ? 'vehicles/' . (int) $vehicleId . '/update' : 'vehicles')) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="span">
                <label for="brand_id">Hãng xe</label>
                <select id="brand_id" name="brand_id" required>
                    <option value="">-- Chọn hãng xe --</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?= e((int) $brand['id']) ?>" <?= (string) ($old['brand_id'] ?? '') === (string) $brand['id'] ? 'selected' : '' ?>><?= e($brand['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['brand_id'])): ?><p class="field-error"><?= e($errors['brand_id']) ?></p><?php endif; ?>
            </div>
            <div>
                <label for="model">Dòng xe</label>
                <?php if (!$editing): ?>
                    <input id="model-search" type="search" maxlength="100" placeholder="Tìm dòng xe" aria-label="Tìm dòng xe" disabled>
                    <select id="model" name="model_id" required disabled>
                        <option value="">-- Chọn hãng xe trước --</option>
                    </select>
                    <p id="model-load-error" class="field-error" role="status" hidden></p>
                    <?php if (isset($errors['model_id'])): ?><p class="field-error"><?= e($errors['model_id']) ?></p><?php endif; ?>
                <?php else: ?>
                    <input id="model" name="model" maxlength="100" required value="<?= e($old['model'] ?? '') ?>">
                    <?php if (isset($errors['model'])): ?><p class="field-error"><?= e($errors['model']) ?></p><?php endif; ?>
                <?php endif; ?>
            </div>
            <div>
                <label for="license_plate">Biển số</label>
                <input id="license_plate" name="license_plate" maxlength="20" required value="<?= e($old['license_plate'] ?? '') ?>">
                <?php if (isset($errors['license_plate'])): ?><p class="field-error"><?= e($errors['license_plate']) ?></p><?php endif; ?>
            </div>
            <div>
                <label for="manufacture_year">Năm sản xuất</label>
                <input id="manufacture_year" name="manufacture_year" type="number" min="1901" max="<?= e((int) date('Y') + 1) ?>" value="<?= e($old['manufacture_year'] ?? '') ?>">
                <?php if (isset($errors['manufacture_year'])): ?><p class="field-error"><?= e($errors['manufacture_year']) ?></p><?php endif; ?>
            </div>
            <div>
                <label for="color">Màu xe</label>
                <input id="color" name="color" maxlength="50" value="<?= e($old['color'] ?? '') ?>">
                <?php if (isset($errors['color'])): ?><p class="field-error"><?= e($errors['color']) ?></p><?php endif; ?>
            </div>
            <div class="span">
                <label for="current_mileage">Số km hiện tại</label>
                <input id="current_mileage" name="current_mileage" type="number" min="0" max="4294967295" required value="<?= e($old['current_mileage'] ?? 0) ?>">
                <?php if (isset($errors['current_mileage'])): ?><p class="field-error"><?= e($errors['current_mileage']) ?></p><?php endif; ?>
            </div>
            <div class="span vehicle-image-control">
                <label for="vehicle-image">Ảnh phương tiện</label>
                <input id="vehicle-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <p class="help">Chỉ chấp nhận JPG, JPEG, PNG hoặc WEBP; tối đa 3 MB. Để trống để dùng ảnh mặc định.</p>
                <?php if (isset($errors['image'])): ?><p class="field-error"><?= e($errors['image']) ?></p><?php endif; ?>
                <div class="vehicle-image-preview" id="vehicle-image-preview" data-placeholder="<?= e(url('assets/images/vehicle-placeholder.svg')) ?>">
                    <img id="vehicle-image-preview-img" src="<?= e($currentImage ?? url('assets/images/vehicle-placeholder.svg')) ?>" data-current="<?= e($currentImage ?? url('assets/images/vehicle-placeholder.svg')) ?>" alt="<?= $editing ? 'Ảnh hiện tại của phương tiện' : 'Ảnh phương tiện' ?>">
                </div>
                <button class="button secondary vehicle-image-clear" type="button" id="vehicle-image-clear" hidden>Bỏ ảnh đã chọn</button>
            </div>
        </div>
        <div class="actions"><button class="button" type="submit"><?= $editing ? 'Lưu thay đổi' : 'Thêm xe' ?></button><a class="button secondary" href="<?= e(url('vehicles')) ?>">Quay lại</a></div>
    </form>
</main>
<?php if (!$editing): ?>
<script>
    const brandSelect = document.getElementById('brand_id');
    const modelSelect = document.getElementById('model');
    const modelSearch = document.getElementById('model-search');
    const modelError = document.getElementById('model-load-error');
    const modelsUrl = <?= json_encode(url('vehicle-models'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const selectedModelId = window.DriveHubFormDrafts.value(
        document.querySelector('form'),
        'model_id',
        <?= json_encode((string) ($old['model_id'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    );
    let modelRequestId = 0;

    async function loadModels(brandId, selectedId = '', keyword = '') {
        const requestId = ++modelRequestId;
        modelSelect.replaceChildren(new Option('-- Đang tải dòng xe --', ''));
        modelSelect.disabled = true;
        modelError.hidden = true;
        modelSearch.disabled = !brandId;
        if (!brandId) {
            modelSelect.replaceChildren(new Option('-- Chọn hãng xe trước --', ''));
            return;
        }

        try {
            const query = new URLSearchParams({ brand_id: brandId, q: keyword });
            const response = await fetch(`${modelsUrl}?${query.toString()}`, {
                headers: { Accept: 'application/json' }
            });
            if (requestId !== modelRequestId) {
                return;
            }
            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload.error || 'Không thể tải danh sách dòng xe.');
            }

            modelSelect.replaceChildren(new Option('-- Chọn dòng xe --', ''));
            for (const model of payload) {
                modelSelect.add(new Option(model.name, String(model.id)));
            }
            if (payload.length === 0) {
                modelSelect.replaceChildren(new Option(
                    keyword ? '-- Không tìm thấy dòng xe --' : '-- Hãng xe chưa có dòng xe hoạt động --',
                    ''
                ));
            }
            modelSelect.value = selectedId;
            modelSelect.disabled = payload.length === 0;
        } catch (error) {
            if (requestId !== modelRequestId) {
                return;
            }
            modelSelect.replaceChildren(new Option('-- Không tải được dòng xe --', ''));
            modelError.textContent = error instanceof Error ? error.message : 'Không thể tải danh sách dòng xe.';
            modelError.hidden = false;
        }
    }

    brandSelect.addEventListener('change', () => {
        modelSearch.value = '';
        loadModels(brandSelect.value);
    });
    let searchTimeout;
    modelSearch.addEventListener('input', () => {
        window.clearTimeout(searchTimeout);
        searchTimeout = window.setTimeout(() => loadModels(brandSelect.value, '', modelSearch.value.trim()), 250);
    });
    loadModels(brandSelect.value, selectedModelId);
</script>
<?php endif; ?>
<script>
    (function () {
        const input = document.getElementById('vehicle-image');
        const preview = document.getElementById('vehicle-image-preview');
        const previewImg = document.getElementById('vehicle-image-preview-img');
        const clearButton = document.getElementById('vehicle-image-clear');
        if (!input || !preview || !previewImg || !clearButton) {
            return;
        }
        const currentImage = previewImg.getAttribute('data-current') || preview.getAttribute('data-placeholder');
        const placeholder = preview.getAttribute('data-placeholder');
        let objectUrl = null;

        function releaseObjectUrl() {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }
        }

        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            releaseObjectUrl();
            if (!file) {
                previewImg.src = currentImage;
                clearButton.hidden = true;
                return;
            }
            objectUrl = URL.createObjectURL(file);
            previewImg.src = objectUrl;
            clearButton.hidden = false;
        });

        clearButton.addEventListener('click', function () {
            releaseObjectUrl();
            input.value = '';
            previewImg.src = currentImage;
            clearButton.hidden = true;
        });

        previewImg.addEventListener('error', function () {
            if (previewImg.getAttribute('src') !== placeholder) {
                releaseObjectUrl();
                previewImg.src = placeholder;
            }
        });
    }());
</script>
</body>
</html>
