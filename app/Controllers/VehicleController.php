<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\CustomerGarageDashboard;
use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\Vehicle;
use App\Models\VehicleMessage;
use App\Models\VehicleModel;
use App\Services\VehicleFormValidator;
use App\Services\VehicleImageStorage;
use PDOException;

final class VehicleController extends Controller
{
    /**
     * @param array<string, string|int> $databaseConfig
     */
    public function __construct(private readonly array $databaseConfig)
    {
    }

    public function index(): Response
    {
        return Response::redirect(url('profile'));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function history(Request $request, array $parameters): Response
    {
        $vehicleId = $this->vehicleId($parameters);
        $pdo = Database::connection($this->databaseConfig);
        $customerId = $this->customerId();
        $vehicle = (new Vehicle($pdo))->findForCustomer($vehicleId, $customerId);
        if ($vehicle === null) {
            return Response::notFound();
        }

        return Response::redirect(url('profile?vehicle_id=' . (int) $vehicle['id'] . '#vehicle-progress'));
    }

    public function create(): Response
    {
        return Response::redirect(url('profile?add_vehicle=1#vehicle-form'));
    }

    public function models(Request $request): Response
    {
        $brandId = filter_var($request->input('brand_id'), FILTER_VALIDATE_INT);
        if ($brandId === false || $brandId < 1) {
            return Response::json(
                json_encode(['error' => 'Vui lòng chọn hãng xe hợp lệ.'], JSON_THROW_ON_ERROR),
                422
            );
        }

        $pdo = Database::connection($this->databaseConfig);
        if (!(new Vehicle($pdo))->hasActiveBrand($brandId)) {
            return Response::json(
                json_encode(['error' => 'Hãng xe không tồn tại hoặc đang ngừng hoạt động.'], JSON_THROW_ON_ERROR),
                404
            );
        }

        $keywordInput = $request->input('q', '');
        $keyword = is_string($keywordInput) ? trim($keywordInput) : '';
        if (mb_strlen($keyword, 'UTF-8') > 100) {
            return Response::json(
                json_encode(['error' => 'Từ khóa tìm kiếm quá dài.'], JSON_THROW_ON_ERROR),
                422
            );
        }

        return Response::json(json_encode(
            (new VehicleModel($pdo))->activeForBrand($brandId, $keyword),
            JSON_THROW_ON_ERROR
        ));
    }

    public function store(Request $request): Response
    {
        $pdo = Database::connection($this->databaseConfig);
        $data = (new VehicleFormValidator($pdo))->validate($request, true);
        if (isset($data['errors'])) {
            return $this->dashboardForm('create', null, $data['errors'], $data['old'], 422);
        }

        $images = new VehicleImageStorage();
        try {
            $imagePath = $this->resolveNewImage($request, $images);
        } catch (\InvalidArgumentException $exception) {
            return $this->dashboardForm('create', null, ['image' => $exception->getMessage()], $data['old'], 422);
        }
        if ($imagePath === null) {
            return $this->dashboardForm('create', null, ['image' => 'Vui lòng chọn ảnh phương tiện.'], $data['old'], 422);
        }
        $data['vehicle']['image_path'] = $imagePath;

        try {
            $vehicleId = (new Vehicle($pdo))->create($this->customerId(), $data['vehicle']);
        } catch (PDOException $exception) {
            $this->cleanupImage($pdo, $images, $imagePath);
            if ($this->isDuplicateKey($exception)) {
                return $this->dashboardForm(
                    'create',
                    null,
                    ['license_plate' => 'Biển số xe đã được đăng ký trong hệ thống.'],
                    $data['old'],
                    422
                );
            }

            throw $exception;
        } catch (\Throwable $exception) {
            $this->cleanupImage($pdo, $images, $imagePath);
            throw $exception;
        }

        flash('success', 'Đã thêm xe vào tài khoản.');

        return Response::redirect(url('profile?vehicle_id=' . $vehicleId . '#selected-vehicle'));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function edit(Request $request, array $parameters): Response
    {
        $vehicleId = $this->vehicleId($parameters);
        $model = new Vehicle(Database::connection($this->databaseConfig));
        $vehicle = $model->findForCustomer($vehicleId, $this->customerId());
        if ($vehicle === null) {
            return Response::notFound();
        }

        return Response::redirect(url('profile?vehicle_id=' . $vehicleId . '&edit_vehicle=' . $vehicleId . '#vehicle-form'));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function update(Request $request, array $parameters): Response
    {
        $vehicleId = $this->vehicleId($parameters);
        $pdo = Database::connection($this->databaseConfig);
        $model = new Vehicle($pdo);
        $existing = $model->findForCustomer($vehicleId, $this->customerId());
        if ($existing === null) {
            return Response::notFound();
        }

        $data = (new VehicleFormValidator($pdo))->validate($request);
        if (isset($data['errors'])) {
            return $this->dashboardForm(
                'edit',
                $vehicleId,
                $data['errors'],
                $this->withExistingImage($data['old'], $existing),
                422
            );
        }

        $images = new VehicleImageStorage();
        try {
            $newImagePath = $this->resolveNewImage($request, $images);
        } catch (\InvalidArgumentException $exception) {
            return $this->dashboardForm(
                'edit',
                $vehicleId,
                ['image' => $exception->getMessage()],
                $this->withExistingImage($data['old'], $existing),
                422
            );
        }

        $removingImage = $newImagePath === null && $request->input('remove_image') === '1';
        if ($newImagePath !== null) {
            // REPLACE: a validated new image wins over a simultaneous remove request.
            $imagePath = $newImagePath;
        } elseif ($removingImage) {
            // REMOVE: no new upload, explicit removal requested.
            $imagePath = null;
        } else {
            // KEEP: no new upload, keep the stored image.
            $imagePath = $existing['image_path'];
        }
        $data['vehicle']['image_path'] = $imagePath;

        try {
            $model->updateForCustomer($vehicleId, $this->customerId(), $data['vehicle']);
        } catch (PDOException $exception) {
            $this->cleanupImage($pdo, $images, $newImagePath);
            if ($this->isDuplicateKey($exception)) {
                return $this->dashboardForm(
                    'edit',
                    $vehicleId,
                    ['license_plate' => 'Biển số xe đã được đăng ký cho một xe khác.'],
                    $this->withExistingImage($data['old'], $existing),
                    422
                );
            }

            throw $exception;
        } catch (\Throwable $exception) {
            $this->cleanupImage($pdo, $images, $newImagePath);
            throw $exception;
        }

        $message = 'Đã cập nhật thông tin xe.';
        $oldImagePath = is_string($existing['image_path']) && $existing['image_path'] !== ''
            ? $existing['image_path']
            : null;
        if ($oldImagePath !== null && $oldImagePath !== $imagePath) {
            // Delete the old file only after the database update has succeeded.
            if (!$images->deleteIfUnused($pdo, $oldImagePath)) {
                error_log('Unable to remove replaced customer vehicle image: ' . $oldImagePath);
                $message .= ' Tuy nhiên, chưa thể dọn ảnh cũ.';
            }
        }

        flash('success', $message);

        return Response::redirect(url('profile?vehicle_id=' . $vehicleId . '#selected-vehicle'));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function delete(Request $request, array $parameters): Response
    {
        $vehicleId = $this->vehicleId($parameters);
        $pdo = Database::connection($this->databaseConfig);
        $vehicleModel = new Vehicle($pdo);
        $deleted = $vehicleModel->deleteUnusedForOwner($vehicleId, $this->customerId());

        if ($deleted === null) {
            return Response::notFound();
        }

        if (!$deleted['deleted']) {
            flash('error', 'Không thể xóa xe đã có lịch hẹn hoặc lịch sử tiếp nhận.');

            return Response::redirect(url('profile?vehicle_id=' . $vehicleId . '#vehicle-details'));
        }

        $message = 'Đã xóa xe khỏi tài khoản.';
        if (!(new VehicleImageStorage())->deleteIfUnused($pdo, $deleted['image_path'])) {
            error_log('Unable to remove deleted customer vehicle image: ' . (string) $deleted['image_path']);
            $message .= ' Tuy nhiên, chưa thể dọn ảnh phương tiện.';
        }
        flash('success', $message);

        return Response::redirect(url('profile#vehicles'));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function sendMessage(Request $request, array $parameters): Response
    {
        $vehicleId = $this->vehicleId($parameters);
        $customerId = $this->customerId();
        $pdo = Database::connection($this->databaseConfig);
        if ((new Vehicle($pdo))->findForCustomer($vehicleId, $customerId) === null) {
            return Response::notFound();
        }

        $messageInput = $request->input('message');
        $message = is_string($messageInput) ? trim($messageInput) : '';
        $returnUrl = url('profile?vehicle_id=' . $vehicleId . '#vehicle-inbox');
        if (!Validator::stringLength($message, 1, 4000)) {
            flash('error', 'Tin nhắn phải có từ 1 đến 4.000 ký tự.');

            return Response::redirect($returnUrl);
        }

        if (!(new VehicleMessage($pdo))->sendFromCustomer($vehicleId, $customerId, $message)) {
            return Response::notFound();
        }

        flash('success', 'Đã gửi phản hồi cho gara.');

        return Response::redirect($returnUrl);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    private function dashboardForm(
        string $mode,
        ?int $vehicleId,
        array $errors = [],
        array $old = [],
        int $status = 422
    ): Response {
        $pdo = Database::connection($this->databaseConfig);
        $customerId = $this->customerId();
        $data = (new CustomerGarageDashboard($pdo))->forCustomer($customerId, $vehicleId, false);

        return $this->view('profile/customer-dashboard', array_merge($data, [
            'brands' => (new Vehicle($pdo))->activeBrands(),
            'ticketStatuses' => MaintenanceTicket::STATUS_LABELS,
            'invoiceStatuses' => Invoice::STATUS_LABELS,
            'vehicleFormMode' => $mode,
            'vehicleFormId' => $vehicleId,
            'vehicleFormOld' => $old,
            'vehicleFormErrors' => $errors,
            'profileErrors' => [],
            'passwordErrors' => [],
            'success' => flash('success'),
            'error' => flash('error'),
        ]), $status);
    }

    /**
     * @param array<string, string> $parameters
     */
    private function vehicleId(array $parameters): int
    {
        $vehicleId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($vehicleId === false || $vehicleId < 1) {
            return 0;
        }

        return $vehicleId;
    }

    private function customerId(): int
    {
        return (int) $_SESSION['user_id'];
    }

    /**
     * Resolve a pending image from an uploaded file (device or clipboard) or an image URL.
     */
    private function resolveNewImage(Request $request, VehicleImageStorage $images): ?string
    {
        $uploaded = $images->store($request, true);
        if ($uploaded !== null) {
            return $uploaded;
        }

        $urlInput = $request->input('image_url');
        $url = is_string($urlInput) ? trim($urlInput) : '';

        return $url === '' ? null : $images->storeFromUrl($url);
    }

    /**
     * Keep the stored image visible when the edit form is re-rendered after an error.
     *
     * @param array<string, mixed> $old
     * @param array<string, mixed> $existing
     * @return array<string, mixed>
     */
    private function withExistingImage(array $old, array $existing): array
    {
        $old['id'] = (int) ($existing['id'] ?? 0);
        $old['image_path'] = $existing['image_path'] ?? null;

        return $old;
    }

    private function cleanupImage(\PDO $pdo, VehicleImageStorage $images, ?string $path): void
    {
        if ($path !== null && !$images->deleteIfUnused($pdo, $path)) {
            error_log('Unable to remove unreferenced vehicle image: ' . $path);
        }
    }

    private function isDuplicateKey(PDOException $exception): bool
    {
        return ($exception->errorInfo[0] ?? null) === '23000'
            && (int) ($exception->errorInfo[1] ?? 0) === 1062;
    }
}
