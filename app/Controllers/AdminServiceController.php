<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Service;
use InvalidArgumentException;
use PDOException;

final class AdminServiceController extends Controller
{
    /**
     * @param array<string, string|int> $databaseConfig
     */
    public function __construct(private readonly array $databaseConfig)
    {
    }

    public function index(Request $request): Response
    {
        $keywordInput = $request->input('q', '');
        $keyword = is_string($keywordInput) ? trim($keywordInput) : '';

        $model = new Service(Database::connection($this->databaseConfig));
        $categories = $model->adminCategories();
        $servicesByCategory = [];
        foreach ($model->adminServices($keyword) as $service) {
            $servicesByCategory[(int) $service['category_id']][] = $service;
        }

        return $this->view('admin/services/index', [
            'categories' => $categories,
            'servicesByCategory' => $servicesByCategory,
            'keyword' => $keyword,
            'success' => flash('success'),
            'error' => flash('error'),
        ]);
    }

    public function saveCategory(Request $request): Response
    {
        $name = $request->input('name');
        $description = $request->input('description', '');
        if (
            !is_string($name)
            || !$this->validLength(trim($name), 1, 150)
            || !is_string($description)
            || !$this->validLength($description, 0, 5000)
        ) {
            flash('error', 'Tên nhóm phải có từ 1 đến 150 ký tự; mô tả tối đa 5.000 ký tự.');

            return Response::redirect(url('admin/services'));
        }

        try {
            (new Service(Database::connection($this->databaseConfig)))->saveCategory(
                null,
                trim($name),
                trim($description) === '' ? null : trim($description)
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                flash('error', 'Tên nhóm dịch vụ này đã được sử dụng.');

                return Response::redirect(url('admin/services'));
            }
            error_log('Service category creation failed: ' . $exception->getMessage());
            flash('error', 'Không thể tạo nhóm dịch vụ do lỗi cơ sở dữ liệu.');

            return Response::redirect(url('admin/services'));
        }

        flash('success', 'Đã tạo nhóm dịch vụ.');

        return Response::redirect(url('admin/services'));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function updateCategory(Request $request, array $parameters): Response
    {
        $categoryId = $this->positiveId($parameters['id'] ?? null);
        $name = $request->input('name');
        $description = $request->input('description', '');
        $statusInput = $request->input('status', '1');
        $status = $statusInput === '0' ? 0 : ($statusInput === '1' ? 1 : null);
        if (
            $categoryId === null
            || $status === null
            || !is_string($name)
            || !$this->validLength(trim($name), 1, 150)
            || !is_string($description)
            || !$this->validLength($description, 0, 5000)
        ) {
            flash('error', 'Thông tin nhóm dịch vụ không hợp lệ.');

            return Response::redirect(url('admin/services'));
        }

        try {
            (new Service(Database::connection($this->databaseConfig)))->saveCategory(
                $categoryId,
                trim($name),
                trim($description) === '' ? null : trim($description),
                $status
            );
        } catch (InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());

            return Response::redirect(url('admin/services'));
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                flash('error', 'Tên nhóm dịch vụ này đã được sử dụng.');

                return Response::redirect(url('admin/services'));
            }
            error_log('Service category update failed: ' . $exception->getMessage());
            flash('error', 'Không thể cập nhật nhóm dịch vụ do lỗi cơ sở dữ liệu.');

            return Response::redirect(url('admin/services'));
        }

        flash('success', 'Đã cập nhật nhóm dịch vụ.');

        return Response::redirect(url('admin/services'));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function toggleCategoryStatus(Request $request, array $parameters): Response
    {
        $categoryId = $this->positiveId($parameters['id'] ?? null);
        if ($categoryId === null) {
            flash('error', 'Mã nhóm dịch vụ không hợp lệ.');

            return Response::redirect(url('admin/services'));
        }

        $next = (new Service(Database::connection($this->databaseConfig)))->toggleCategoryStatus($categoryId);
        if ($next === null) {
            flash('error', 'Không tìm thấy nhóm dịch vụ.');
        } else {
            flash('success', $next === 1 ? 'Đã hiện lại nhóm dịch vụ.' : 'Đã ẩn nhóm dịch vụ khỏi danh mục công khai.');
        }

        return Response::redirect(url('admin/services'));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function deleteCategory(Request $request, array $parameters): Response
    {
        $categoryId = $this->positiveId($parameters['id'] ?? null);
        if ($categoryId === null) {
            flash('error', 'Mã nhóm dịch vụ không hợp lệ.');

            return Response::redirect(url('admin/services'));
        }

        try {
            (new Service(Database::connection($this->databaseConfig)))->deleteCategoryIfEmpty($categoryId);
        } catch (InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());

            return Response::redirect(url('admin/services'));
        } catch (PDOException $exception) {
            error_log('Service category deletion failed: ' . $exception->getMessage());
            flash('error', 'Không thể xóa nhóm dịch vụ do lỗi cơ sở dữ liệu.');

            return Response::redirect(url('admin/services'));
        }

        flash('success', 'Đã xóa nhóm dịch vụ trống.');

        return Response::redirect(url('admin/services'));
    }

    public function store(Request $request): Response
    {
        return $this->saveService($request, null);
    }

    /**
     * @param array<string, string> $parameters
     */
    public function update(Request $request, array $parameters): Response
    {
        $serviceId = $this->positiveId($parameters['id'] ?? null);
        if ($serviceId === null) {
            flash('error', 'Mã dịch vụ không hợp lệ.');

            return Response::redirect(url('admin/services'));
        }

        return $this->saveService($request, $serviceId);
    }

    /**
     * @param array<string, string> $parameters
     */
    public function deactivate(Request $request, array $parameters): Response
    {
        $serviceId = $this->positiveId($parameters['id'] ?? null);
        if ($serviceId === null) {
            flash('error', 'Mã dịch vụ không hợp lệ.');

            return Response::redirect(url('admin/services'));
        }

        try {
            $found = (new Service(Database::connection($this->databaseConfig)))->deactivateService($serviceId);
        } catch (PDOException $exception) {
            error_log('Service deactivation failed: ' . $exception->getMessage());
            flash('error', 'Không thể ẩn dịch vụ do lỗi cơ sở dữ liệu.');

            return Response::redirect(url('admin/services'));
        }

        flash($found ? 'success' : 'error', $found ? 'Đã ẩn dịch vụ; dữ liệu lịch sử được giữ nguyên.' : 'Không tìm thấy dịch vụ.');

        return Response::redirect(url('admin/services'));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function toggleStatus(Request $request, array $parameters): Response
    {
        $serviceId = $this->positiveId($parameters['id'] ?? null);
        if ($serviceId === null) {
            flash('error', 'Mã dịch vụ không hợp lệ.');

            return Response::redirect(url('admin/services'));
        }

        $next = (new Service(Database::connection($this->databaseConfig)))->toggleServiceStatus($serviceId);
        if ($next === null) {
            flash('error', 'Không tìm thấy dịch vụ.');
        } else {
            flash('success', $next === 'active' ? 'Đã hiển thị lại dịch vụ.' : 'Đã ẩn dịch vụ khỏi trang khách hàng.');
        }

        return Response::redirect(url('admin/services'));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function destroy(Request $request, array $parameters): Response
    {
        $serviceId = $this->positiveId($parameters['id'] ?? null);
        if ($serviceId === null) {
            flash('error', 'Mã dịch vụ không hợp lệ.');

            return Response::redirect(url('admin/services'));
        }

        try {
            (new Service(Database::connection($this->databaseConfig)))->deleteServicePermanently($serviceId);
            flash('success', 'Đã xóa vĩnh viễn dịch vụ khỏi danh mục.');
        } catch (InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());
        } catch (PDOException $exception) {
            error_log('Service permanent delete failed: ' . $exception->getMessage());
            flash('error', 'Không thể xóa dịch vụ do đang liên kết với dữ liệu lịch sử.');
        }

        return Response::redirect(url('admin/services'));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function updatePrice(Request $request, array $parameters): Response
    {
        $serviceId = $this->positiveId($parameters['id'] ?? null);
        $price = parseVndAmount($request->input('price'));
        if ($serviceId === null || $price === null || $price > 9999999999) {
            flash('error', 'Giá dịch vụ không hợp lệ.');

            return Response::redirect(url('admin/services'));
        }

        $found = (new Service(Database::connection($this->databaseConfig)))->updateServicePrice($serviceId, (string) $price);
        flash($found ? 'success' : 'error', $found ? 'Đã cập nhật giá dịch vụ.' : 'Không tìm thấy dịch vụ.');

        return Response::redirect(url('admin/services'));
    }

    public function move(Request $request): Response
    {
        $rawIds = $request->input('service_ids');
        $categoryId = $this->positiveId($request->input('category_id'));
        if (!is_array($rawIds) || count($rawIds) > 100 || $categoryId === null) {
            flash('error', 'Danh sách chuyển nhóm không hợp lệ.');

            return Response::redirect(url('admin/services'));
        }

        $serviceIds = [];
        foreach ($rawIds as $rawId) {
            $serviceId = $this->positiveId($rawId);
            if ($serviceId === null) {
                flash('error', 'Danh sách dịch vụ cần chuyển không hợp lệ.');

                return Response::redirect(url('admin/services'));
            }
            $serviceIds[] = $serviceId;
        }

        try {
            (new Service(Database::connection($this->databaseConfig)))->moveServices($serviceIds, $categoryId);
        } catch (InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());

            return Response::redirect(url('admin/services'));
        } catch (PDOException $exception) {
            error_log('Service category transfer failed: ' . $exception->getMessage());
            flash('error', 'Không thể chuyển dịch vụ do lỗi cơ sở dữ liệu.');

            return Response::redirect(url('admin/services'));
        }

        flash('success', 'Đã chuyển các dịch vụ được chọn sang nhóm mới.');

        return Response::redirect(url('admin/services'));
    }

    private function saveService(Request $request, ?int $serviceId): Response
    {
        $categoryId = $this->positiveId($request->input('category_id'));
        $rawCode = $request->input('service_code', '');
        $serviceCode = is_string($rawCode) ? strtoupper(trim($rawCode)) : '';
        $name = $request->input('name');
        $description = $request->input('description', '');
        $price = $request->input('price');
        $parsedPrice = parseVndAmount($price);
        $duration = filter_var($request->input('duration'), FILTER_VALIDATE_INT);
        $status = $request->input('status', 'active');

        if (
            $categoryId === null
            || ($serviceCode !== '' && preg_match('/\A[A-Z0-9][A-Z0-9_-]{1,39}\z/', $serviceCode) !== 1)
            || !is_string($name)
            || !$this->validLength(trim($name), 1, 150)
            || !is_string($description)
            || !$this->validLength($description, 0, 5000)
            || $parsedPrice === null
            || $parsedPrice > 9999999999
            || $duration === false
            || $duration < 0
            || $duration > 65535
            || !is_string($status)
            || !in_array($status, ['active', 'inactive'], true)
        ) {
            flash('error', 'Thông tin dịch vụ không hợp lệ; vui lòng kiểm tra mã dịch vụ (2-40 ký tự chữ/số/-/_), tên, giá, thời lượng và trạng thái.');

            return Response::redirect(url('admin/services'));
        }

        try {
            $uploadedImage = $this->handleImageUpload('image');
        } catch (InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());

            return Response::redirect(url('admin/services'));
        }

        $removeImage = $request->input('remove_image') === '1';
        $updateImage = $uploadedImage !== null || $removeImage;
        $imagePath = $uploadedImage;

        try {
            (new Service(Database::connection($this->databaseConfig)))->saveService(
                $serviceId,
                $categoryId,
                $serviceCode === '' ? null : $serviceCode,
                trim($name),
                trim($description) === '' ? null : trim($description),
                (string) $parsedPrice,
                $duration,
                $status,
                $imagePath,
                $updateImage
            );
        } catch (InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());

            return Response::redirect(url('admin/services'));
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $message = str_contains($exception->getMessage(), 'uq_services_code')
                    ? 'Mã dịch vụ này đã tồn tại trong hệ thống.'
                    : 'Dịch vụ trùng tên hoặc mã với một dịch vụ khác.';
                flash('error', $message);

                return Response::redirect(url('admin/services'));
            }
            error_log('Service save failed: ' . $exception->getMessage());
            flash('error', 'Không thể lưu dịch vụ do lỗi cơ sở dữ liệu.');

            return Response::redirect(url('admin/services'));
        }

        flash('success', $serviceId === null ? 'Đã thêm dịch vụ.' : 'Đã cập nhật dịch vụ.');

        return Response::redirect(url('admin/services'));
    }

    private function handleImageUpload(string $fieldName): ?string
    {
        if (!isset($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) {
            return null;
        }

        $file = $_FILES[$fieldName];
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Tải ảnh dịch vụ thất bại. Vui lòng thử lại.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmpPath === '' || !is_uploaded_file($tmpPath) || $size <= 0) {
            throw new InvalidArgumentException('Tệp ảnh dịch vụ không hợp lệ.');
        }
        if ($size > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Ảnh dịch vụ không được vượt quá 5MB.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo !== false ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        if (!isset($extensions[$mime])) {
            throw new InvalidArgumentException('Chỉ hỗ trợ ảnh JPG, PNG, WEBP hoặc GIF.');
        }

        $uploadDir = dirname(__DIR__, 2) . '/public/assets/images/services';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new InvalidArgumentException('Không thể tạo thư mục lưu ảnh dịch vụ.');
        }

        $filename = 'service_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extensions[$mime];
        $targetPath = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($tmpPath, $targetPath)) {
            throw new InvalidArgumentException('Không thể lưu tệp ảnh dịch vụ lên máy chủ.');
        }

        return 'assets/images/services/' . $filename;
    }

    private function positiveId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);

        return $id !== false && $id > 0 ? $id : null;
    }

    private function validLength(string $value, int $min, int $max): bool
    {
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);

        return $length >= $min && $length <= $max;
    }
}
