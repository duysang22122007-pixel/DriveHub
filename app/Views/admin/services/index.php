<?php

declare(strict_types=1);

$pageTitle = 'Quản lý dịch vụ';
$activeNav = 'services';
$pageEyebrow = 'Danh mục dịch vụ';
$pageDescription = 'Quản lý mã dịch vụ, nhóm dịch vụ, giá dịch vụ, ẩn/hiện hoặc xóa dịch vụ chưa phát sinh lịch sử.';
$keyword = isset($keyword) && is_string($keyword) ? $keyword : '';
$pageStyles = '
.service-editor{min-width:860px}
.category-editor{display:grid;grid-template-columns:minmax(180px,1fr) minmax(220px,1.7fr) 150px auto;align-items:end;gap:10px}
.service-card-row{padding:16px 0;border-bottom:1px solid #edf1f5}
.service-card-row:last-child{border-bottom:0}
.service-form-grid{display:grid;grid-template-columns:130px minmax(180px,1.3fr) minmax(160px,1fr) 135px 95px 135px;align-items:end;gap:9px}
.service-card-row .field{margin:0}
.service-card-row label{display:block;margin-bottom:5px;color:#526678;font-size:.72rem;font-weight:800}
.service-card-row input,.service-card-row select,.service-card-row textarea,.category-editor input,.category-editor select,.category-editor textarea{width:100%;min-height:38px;padding:7px 9px;border:1px solid #d1dbe5;border-radius:7px;background:#fff;font:inherit}
.service-card-row textarea,.category-editor textarea{min-height:38px;resize:vertical}
.service-row-footer{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-top:10px}
.service-checkbox{display:inline-flex;align-items:center;gap:6px;color:#526678;font-size:.82rem;font-weight:700}
.service-checkbox input{width:auto;min-height:auto}
.service-code-pill{display:inline-flex;align-items:center;padding:3px 8px;border-radius:6px;background:#eef4fb;color:#123b5d;font-family:ui-monospace,monospace;font-size:.76rem;font-weight:800}
.bulk-move{display:flex;flex-wrap:wrap;align-items:end;gap:9px;padding:12px;border:1px solid #e3eaf1;border-radius:8px;background:#f8fafc;margin-bottom:14px}
.bulk-move select{min-width:220px;min-height:38px;padding:7px;border:1px solid #d1dbe5;border-radius:7px;background:#fff}
@media(max-width:1050px){.service-form-grid{grid-template-columns:1fr 1fr}.category-editor{grid-template-columns:1fr 1fr}}
@media(max-width:680px){.service-form-grid,.category-editor{grid-template-columns:1fr}}
';

ob_start();
?>
<?php if (is_string($success) && $success !== ''): ?><p class="notice" role="status"><?= e($success) ?></p><?php endif; ?>
<?php if (is_string($error) && $error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Thêm dịch vụ mới</h2>
            <p class="panel-description">Dịch vụ đang hoạt động sẽ được đồng bộ lên trang khách hàng và biểu mẫu đặt lịch. Mã dịch vụ tự động sinh nếu để trống.</p>
        </div>
        <script src="<?= e(url('assets/vnd-format.js')) ?>" defer></script>
    </div>
    <div class="panel-body">
        <?php if ($categories === []): ?>
            <p class="empty-state">Hãy tạo nhóm dịch vụ trước khi thêm dịch vụ.</p>
        <?php else: ?>
            <form method="post" action="<?= e(url('admin/services')) ?>" enctype="multipart/form-data" class="form-grid">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="new-service-code">Mã dịch vụ (tùy chọn)</label>
                    <input id="new-service-code" name="service_code" maxlength="40" placeholder="VD: BD-5K (tự động nếu trống)" style="text-transform:uppercase">
                </div>
                <div class="field">
                    <label for="new-service-name">Tên dịch vụ</label>
                    <input id="new-service-name" name="name" maxlength="150" required>
                </div>
                <div class="field">
                    <label for="new-service-category">Nhóm dịch vụ</label>
                    <select id="new-service-category" name="category_id" required>
                        <?php foreach ($categories as $category): ?>
                            <?php if ((int) $category['status'] === 1): ?>
                                <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="new-service-price">Giá dịch vụ (VND)</label>
                    <input id="new-service-price" name="price" type="text" inputmode="numeric" maxlength="13" data-vnd-input value="0" required>
                </div>
                <div class="field">
                    <label for="new-service-duration">Thời lượng (phút)</label>
                    <input id="new-service-duration" name="duration" type="number" min="0" max="65535" value="0" required>
                </div>
                <div class="field">
                    <label for="new-service-status">Trạng thái</label>
                    <select id="new-service-status" name="status">
                        <option value="active">Đang hoạt động</option>
                        <option value="inactive">Ẩn (ngừng hiển thị)</option>
                    </select>
                </div>
                <div class="field" style="grid-column:1/-1">
                    <label for="new-service-image">Ảnh dịch vụ (JPG, PNG, WEBP, tối đa 5MB)</label>
                    <input id="new-service-image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
                </div>
                <div class="field" style="grid-column:1/-1">
                    <label for="new-service-description">Mô tả</label>
                    <textarea id="new-service-description" name="description" maxlength="5000" rows="2"></textarea>
                </div>
                <div class="form-actions"><button class="button" type="submit">+ Thêm dịch vụ</button></div>
            </form>
        <?php endif; ?>
    </div>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Quản lý nhóm dịch vụ</h2>
            <p class="panel-description">Thêm, sửa tên/mô tả, ẩn/hiện nhóm dịch vụ. Nhóm còn dịch vụ không thể xóa vĩnh viễn để tránh mất liên kết.</p>
        </div>
    </div>
    <div class="panel-body">
        <form method="post" action="<?= e(url('admin/service-categories')) ?>" class="category-editor" style="grid-template-columns:minmax(180px,1fr) minmax(220px,2fr) auto;">
            <?= csrf_field() ?>
            <div class="field"><label for="new-category-name">Tên nhóm mới</label><input id="new-category-name" name="name" maxlength="150" required></div>
            <div class="field"><label for="new-category-description">Mô tả</label><textarea id="new-category-description" name="description" maxlength="5000" rows="1"></textarea></div>
            <button class="button" type="submit">Tạo nhóm</button>
        </form>
        <?php if ($categories === []): ?>
            <div class="empty-state">Chưa có nhóm dịch vụ.</div>
        <?php else: ?>
            <div class="table-wrap" style="margin-top:16px">
                <table class="data-table">
                    <thead><tr><th>Nhóm dịch vụ</th><th>Mô tả</th><th>Trạng thái</th><th>Số dịch vụ &amp; Thao tác</th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td colspan="4">
                                <form method="post" action="<?= e(url('admin/service-categories/' . (int) $category['id'] . '/update')) ?>" class="category-editor">
                                    <?= csrf_field() ?>
                                    <div class="field"><label for="category-name-<?= (int) $category['id'] ?>">Tên nhóm</label><input id="category-name-<?= (int) $category['id'] ?>" name="name" maxlength="150" required value="<?= e($category['name']) ?>"></div>
                                    <div class="field"><label for="category-description-<?= (int) $category['id'] ?>">Mô tả</label><textarea id="category-description-<?= (int) $category['id'] ?>" name="description" maxlength="5000" rows="1"><?= e($category['description']) ?></textarea></div>
                                    <div class="field">
                                        <label for="category-status-<?= (int) $category['id'] ?>">Trạng thái</label>
                                        <select id="category-status-<?= (int) $category['id'] ?>" name="status">
                                            <option value="1" <?= (int) $category['status'] === 1 ? 'selected' : '' ?>>Hoạt động</option>
                                            <option value="0" <?= (int) $category['status'] !== 1 ? 'selected' : '' ?>>Đã ẩn</option>
                                        </select>
                                    </div>
                                    <div class="actions">
                                        <span class="muted"><?= (int) $category['service_count'] ?> dịch vụ</span>
                                        <button class="button small" type="submit">Lưu nhóm</button>
                                        <button class="button secondary small" type="submit" form="toggle-category-<?= (int) $category['id'] ?>"><?= (int) $category['status'] === 1 ? 'Ẩn nhóm' : 'Hiện nhóm' ?></button>
                                        <button class="button danger small" type="submit" form="delete-category-<?= (int) $category['id'] ?>" <?= (int) $category['service_count'] > 0 ? 'disabled title="Nhóm còn dịch vụ"' : '' ?>>Xóa</button>
                                    </div>
                                </form>
                                <form id="toggle-category-<?= (int) $category['id'] ?>" method="post" action="<?= e(url('admin/service-categories/' . (int) $category['id'] . '/status')) ?>" hidden><?= csrf_field() ?></form>
                                <form id="delete-category-<?= (int) $category['id'] ?>" method="post" action="<?= e(url('admin/service-categories/' . (int) $category['id'] . '/delete')) ?>" hidden><?= csrf_field() ?></form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Danh sách dịch vụ theo nhóm</h2>
            <p class="panel-description">Tìm theo mã dịch vụ hoặc tên, cập nhật mã, giá, trạng thái ẩn/hiện, chuyển nhóm hoặc xóa dịch vụ chưa có lịch sử.</p>
        </div>
    </div>
    <div class="panel-body">
        <form method="get" action="<?= e(url('admin/services')) ?>" class="filter-bar">
            <input type="search" name="q" value="<?= e($keyword) ?>" placeholder="Tìm theo mã dịch vụ (VD: DV-0001), tên dịch vụ hoặc nhóm...">
            <div class="filter-actions">
                <button class="btn-search" type="submit">Tìm kiếm</button>
                <?php if ($keyword !== ''): ?>
                    <a class="btn-reset" href="<?= e(url('admin/services')) ?>">Xóa lọc</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($categories === []): ?>
            <div class="empty-state">Chưa có nhóm để hiển thị dịch vụ.</div>
        <?php else: ?>
            <form id="bulk-move" method="post" action="<?= e(url('admin/services/move')) ?>" class="bulk-move">
                <?= csrf_field() ?>
                <label for="bulk-category"><strong>Chuyển các dịch vụ đã chọn sang</strong></label>
                <select id="bulk-category" name="category_id" required>
                    <option value="">Chọn nhóm đích</option>
                    <?php foreach ($categories as $category): ?><?php if ((int) $category['status'] === 1): ?><option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option><?php endif; ?><?php endforeach; ?>
                </select>
                <button class="button secondary" type="submit">Chuyển nhóm</button>
            </form>

            <?php foreach ($categories as $category): ?>
                <?php $groupServices = $servicesByCategory[(int) $category['id']] ?? []; ?>
                <?php if ($keyword !== '' && $groupServices === []) { continue; } ?>
                <section class="panel" aria-label="Nhóm <?= e($category['name']) ?>">
                    <div class="panel-head">
                        <div>
                            <h3 class="panel-title"><?= e($category['name']) ?><?= (int) $category['status'] !== 1 ? ' · Đã ẩn' : '' ?></h3>
                            <p class="panel-description"><?= count($groupServices) ?> dịch vụ<?= $keyword !== '' ? ' khớp tìm kiếm' : '' ?></p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <?php if ($groupServices === []): ?>
                            <div class="empty-state">Nhóm này chưa có dịch vụ.</div>
                        <?php else: ?>
                            <?php foreach ($groupServices as $service): ?>
                                <?php
                                    $sid = (int) $service['id'];
                                    $usageCount = (int) ($service['usage_count'] ?? 0);
                                    $serviceCode = (string) ($service['service_code'] ?? ('DV-' . str_pad((string) $sid, 4, '0', STR_PAD_LEFT)));
                                ?>
                                <div class="service-card-row">
                                    <form method="post" action="<?= e(url('admin/services/' . $sid . '/update')) ?>" enctype="multipart/form-data">
                                        <?= csrf_field() ?>
                                        <div class="service-form-grid">
                                            <div class="field">
                                                <label for="service-code-<?= $sid ?>">Mã dịch vụ</label>
                                                <input id="service-code-<?= $sid ?>" name="service_code" maxlength="40" required value="<?= e($serviceCode) ?>" style="text-transform:uppercase;font-family:ui-monospace,monospace;font-weight:700;">
                                            </div>
                                            <div class="field">
                                                <label for="service-name-<?= $sid ?>">Tên dịch vụ</label>
                                                <input id="service-name-<?= $sid ?>" name="name" maxlength="150" required value="<?= e($service['name']) ?>">
                                            </div>
                                            <div class="field">
                                                <label for="service-category-<?= $sid ?>">Nhóm</label>
                                                <select id="service-category-<?= $sid ?>" name="category_id" required>
                                                    <?php foreach ($categories as $option): ?>
                                                        <?php if ((int) $option['status'] === 1 || (int) $option['id'] === (int) $service['category_id']): ?>
                                                            <option value="<?= (int) $option['id'] ?>" <?= (int) $option['id'] === (int) $service['category_id'] ? 'selected' : '' ?>><?= e($option['name']) ?></option>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="field">
                                                <label for="service-price-<?= $sid ?>">Giá dịch vụ (₫)</label>
                                                <input id="service-price-<?= $sid ?>" name="price" type="text" inputmode="numeric" maxlength="13" data-vnd-input required value="<?= e(parseVndAmount($service['price']) ?? 0) ?>">
                                            </div>
                                            <div class="field">
                                                <label for="service-duration-<?= $sid ?>">Phút</label>
                                                <input id="service-duration-<?= $sid ?>" name="duration" type="number" min="0" max="65535" required value="<?= (int) $service['duration'] ?>">
                                            </div>
                                            <div class="field">
                                                <label for="service-status-<?= $sid ?>">Trạng thái</label>
                                                <select id="service-status-<?= $sid ?>" name="status">
                                                    <option value="active" <?= $service['status'] === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                                                    <option value="inactive" <?= $service['status'] === 'inactive' ? 'selected' : '' ?>>Đã ẩn</option>
                                                </select>
                                            </div>
                                            <div class="field" style="grid-column:1/-1">
                                                <label for="service-description-<?= $sid ?>">Mô tả dịch vụ</label>
                                                <textarea id="service-description-<?= $sid ?>" name="description" maxlength="5000" rows="2"><?= e($service['description']) ?></textarea>
                                            </div>
                                            <?php $serviceImageUrl = service_image_url($service['image'] ?? null); ?>
                                            <div class="field" style="grid-column:1/-1">
                                                <label for="service-image-<?= $sid ?>">Ảnh dịch vụ</label>
                                                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                                                    <?php if ($serviceImageUrl !== null): ?>
                                                        <img src="<?= e($serviceImageUrl) ?>" alt="<?= e($service['name']) ?>" style="width:72px;height:48px;object-fit:cover;border-radius:6px;border:1px solid #d1dbe5">
                                                        <label class="service-checkbox" style="margin:0"><input type="checkbox" name="remove_image" value="1"> Xóa ảnh hiện tại</label>
                                                    <?php endif; ?>
                                                    <input id="service-image-<?= $sid ?>" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" style="flex:1;min-width:220px">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="service-row-footer">
                                            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
                                                <label class="service-checkbox"><input type="checkbox" name="service_ids[]" value="<?= $sid ?>" form="bulk-move"> Chọn chuyển nhóm</label>
                                                <span class="service-code-pill"><?= e($serviceCode) ?></span>
                                                <span class="status <?= $service['status'] === 'active' ? 'active' : 'inactive' ?>"><?= $service['status'] === 'active' ? 'Đang hiển thị' : 'Đang ẩn' ?></span>
                                                <span class="muted"><?= $usageCount > 0 ? $usageCount . ' lượt sử dụng trong lịch sử' : 'Chưa phát sinh lịch sử' ?></span>
                                            </div>
                                            <div class="actions">
                                                <button class="button small" type="submit">Lưu thay đổi &amp; Giá</button>
                                                <button class="button secondary small" type="submit" form="toggle-service-<?= $sid ?>"><?= $service['status'] === 'active' ? 'Ẩn dịch vụ' : 'Hiện lại' ?></button>
                                                <button class="button danger small" type="submit" form="destroy-service-<?= $sid ?>" <?= $usageCount > 0 ? 'disabled title="Dịch vụ đã có lịch sử, chỉ có thể ẩn"' : 'onclick="return confirm(\'Xóa vĩnh viễn dịch vụ này?\');"' ?>>Xóa</button>
                                            </div>
                                        </div>
                                    </form>
                                    <form id="toggle-service-<?= $sid ?>" method="post" action="<?= e(url('admin/services/' . $sid . '/toggle')) ?>" hidden><?= csrf_field() ?></form>
                                    <form id="destroy-service-<?= $sid ?>" method="post" action="<?= e(url('admin/services/' . $sid . '/destroy')) ?>" hidden><?= csrf_field() ?></form>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
require BASE_PATH . '/app/Views/admin/_layout.php';
