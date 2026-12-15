<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use Throwable;

final class MaintenanceTicket
{
    public const STATUS_LABELS = [
        'received' => 'Đã tiếp nhận xe',
        'diagnosing' => 'Đang chẩn đoán',
        'in_progress' => 'Đang sửa chữa',
        'waiting_parts' => 'Chờ phụ tùng',
        'quality_check' => 'Đang kiểm tra chất lượng',
        'completed' => 'Đã hoàn thành',
        'cancelled' => 'Đã hủy',
    ];

    public const ITEM_STATUS_LABELS = [
        'pending' => 'Chờ xử lý',
        'in_progress' => 'Đang thực hiện',
        'completed' => 'Đã hoàn tất',
        'skipped' => 'Bỏ qua',
    ];

    private const STATUS_TRANSITIONS = [
        'received' => ['diagnosing', 'cancelled'],
        'diagnosing' => ['in_progress', 'waiting_parts', 'cancelled'],
        'in_progress' => ['waiting_parts', 'quality_check'],
        'waiting_parts' => ['in_progress'],
        'quality_check' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array<string, string>
     */
    public static function allowedStatusTransitions(string $status): array
    {
        $allowedStatuses = [];
        foreach (self::STATUS_TRANSITIONS[$status] ?? [] as $nextStatus) {
            $allowedStatuses[$nextStatus] = self::STATUS_LABELS[$nextStatus];
        }

        return $allowedStatuses;
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function adminPage(
        string $keyword = '',
        ?string $status = null,
        ?string $date = null,
        int $page = 1,
        int $perPage = 20
    ): array {
        $whereClauses = ['1=1'];
        $parameters = [];

        if ($status !== null && array_key_exists($status, self::STATUS_LABELS)) {
            $whereClauses[] = 't.status = :status';
            $parameters['status'] = $status;
        }

        if ($date !== null && $date !== '') {
            $whereClauses[] = 'DATE(t.received_at) = :received_date';
            $parameters['received_date'] = $date;
        }

        $trimmed = trim($keyword);
        if ($trimmed !== '') {
            $whereClauses[] = '(t.ticket_code LIKE :kw_code OR v.license_plate LIKE :kw_plate OR u.full_name LIKE :kw_name OR u.phone LIKE :kw_phone)';
            $kw = '%' . $trimmed . '%';
            $parameters['kw_code'] = $kw;
            $parameters['kw_plate'] = $kw;
            $parameters['kw_name'] = $kw;
            $parameters['kw_phone'] = $kw;
        }

        $where = ' WHERE ' . implode(' AND ', $whereClauses);

        $countStmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM maintenance_tickets AS t
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             INNER JOIN users AS u ON u.id = v.user_id' . $where
        );
        $countStmt->execute($parameters);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT t.id, t.ticket_code, t.status, t.mileage, t.received_at, t.completed_at,
                       v.id AS vehicle_id, v.model, v.license_plate,
                       b.name AS brand_name,
                       u.id AS customer_id, u.full_name AS customer_name, u.phone AS customer_phone,
                       adm.full_name AS admin_name,
                       COALESCE((SELECT SUM(d.quantity * d.unit_price) FROM maintenance_details d WHERE d.ticket_id = t.id AND d.status <> 'skipped'), 0) AS total_estimated_cost,
                       (SELECT COUNT(*) FROM maintenance_details d WHERE d.ticket_id = t.id) AS total_items
                FROM maintenance_tickets AS t
                INNER JOIN vehicles AS v ON v.id = t.vehicle_id
                INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
                INNER JOIN users AS u ON u.id = v.user_id
                LEFT JOIN users AS adm ON adm.id = t.admin_id
                {$where}
                ORDER BY t.created_at DESC, t.id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parameters);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*,
                    v.model, v.license_plate, v.color, v.manufacture_year, v.current_mileage AS vehicle_current_mileage,
                    b.name AS brand_name,
                    u.id AS customer_id, u.full_name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
                    adm.full_name AS admin_name,
                    a.appointment_code, a.appointment_date, a.appointment_time, a.note AS appointment_note
             FROM maintenance_tickets AS t
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             INNER JOIN users AS u ON u.id = v.user_id
             LEFT JOIN users AS adm ON adm.id = t.admin_id
             LEFT JOIN appointments AS a ON a.id = t.appointment_id
             WHERE t.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByAppointmentId(int $appointmentId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, ticket_code, status, mileage, received_at, completed_at
             FROM maintenance_tickets
             WHERE appointment_id = :appointment_id
             LIMIT 1'
        );
        $stmt->execute(['appointment_id' => $appointmentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getItems(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, ticket_id, service_id, item_name, description, quantity, unit_price,
                    status, note, (quantity * unit_price) AS line_total
             FROM maintenance_details
             WHERE ticket_id = :ticket_id
             ORDER BY id ASC'
        );
        $stmt->execute(['ticket_id' => $ticketId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getHistories(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT h.*, u.full_name AS admin_name
             FROM maintenance_histories AS h
             LEFT JOIN users AS u ON u.id = h.admin_id
             WHERE h.ticket_id = :ticket_id
             ORDER BY h.created_at DESC, h.id DESC'
        );
        $stmt->execute(['ticket_id' => $ticketId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tạo phiếu sửa chữa mới
     *
     * @param array{
     *     appointment_id: int,
     *     admin_id: int,
     *     mileage?: int,
     *     initial_condition?: string|null,
     *     diagnosis?: string|null,
     *     items?: list<array{
     *         service_id?: int|null,
     *         item_name: string,
     *         description?: string|null,
     *         quantity?: int,
     *         unit_price?: int,
     *         note?: string|null
     *     }>,
     *     use_submitted_items?: bool
     * } $data
     */
    public function createTicket(array $data): int
    {
        $appointmentId = (int) $data['appointment_id'];
        $adminId = (int) $data['admin_id'];
        $mileage = max(0, (int) ($data['mileage'] ?? 0));
        $initialCondition = isset($data['initial_condition']) && trim((string) $data['initial_condition']) !== ''
            ? trim((string) $data['initial_condition'])
            : null;
        $diagnosis = isset($data['diagnosis']) && trim((string) $data['diagnosis']) !== ''
            ? trim((string) $data['diagnosis'])
            : null;
        $useSubmittedItems = !empty($data['use_submitted_items']);
        $submittedItems = is_array($data['items'] ?? null) ? $data['items'] : [];

        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            // 1. Kiểm tra lịch hẹn tồn tại
            $appStmt = $this->pdo->prepare(
                'SELECT a.id, a.user_id, a.vehicle_id, a.status, a.note,
                        v.user_id AS vehicle_owner_id, v.current_mileage
                 FROM appointments AS a
                 INNER JOIN vehicles AS v ON v.id = a.vehicle_id
                 INNER JOIN users AS u ON u.id = a.user_id
                 WHERE a.id = :id
                 LIMIT 1 FOR UPDATE'
            );
            $appStmt->execute(['id' => $appointmentId]);
            $appointment = $appStmt->fetch(PDO::FETCH_ASSOC);

            if (!$appointment) {
                throw new InvalidArgumentException('Không tìm thấy lịch hẹn tương ứng.');
            }
            if ((int) $appointment['user_id'] !== (int) $appointment['vehicle_owner_id']) {
                throw new InvalidArgumentException('Xe không thuộc khách hàng đã đặt lịch hẹn.');
            }
            if (!in_array((string) $appointment['status'], ['confirmed', 'checked_in'], true)) {
                throw new InvalidArgumentException('Chỉ có thể lập phiếu cho lịch hẹn đã xác nhận hoặc đã tiếp nhận.');
            }

            // Kiểm tra xem lịch hẹn đã có phiếu sửa chữa chưa
            $checkStmt = $this->pdo->prepare(
                'SELECT id, ticket_code FROM maintenance_tickets WHERE appointment_id = :id LIMIT 1'
            );
            $checkStmt->execute(['id' => $appointmentId]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                throw new InvalidArgumentException('Lịch hẹn này đã có phiếu sửa chữa: ' . $existing['ticket_code']);
            }

            $vehicleId = (int) $appointment['vehicle_id'];
            if ($mileage === 0 && (int) $appointment['current_mileage'] > 0) {
                $mileage = (int) $appointment['current_mileage'];
            }

            if ($initialCondition === null && !empty($appointment['note'])) {
                $initialCondition = (string) $appointment['note'];
            }

            // 2. Tạo mã phiếu ngẫu nhiên không trùng (SC-YYMMDD-XXXX)
            $ticketCode = 'SC-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

            // 3. Insert phiếu sửa chữa
            $insertTicket = $this->pdo->prepare(
                'INSERT INTO maintenance_tickets
                    (appointment_id, vehicle_id, admin_id, ticket_code, mileage, initial_condition, diagnosis, status, received_at)
                 VALUES
                    (:appointment_id, :vehicle_id, :admin_id, :ticket_code, :mileage, :initial_condition, :diagnosis, :status, NOW())'
            );
            $insertTicket->execute([
                'appointment_id' => $appointmentId,
                'vehicle_id' => $vehicleId,
                'admin_id' => $adminId,
                'ticket_code' => $ticketCode,
                'mileage' => $mileage,
                'initial_condition' => $initialCondition,
                'diagnosis' => $diagnosis,
                'status' => 'received',
            ]);
            $ticketId = (int) $this->pdo->lastInsertId();

            // 4. Cập nhật số km của xe nếu km tiếp nhận lớn hơn
            if ($mileage > 0) {
                $updVeh = $this->pdo->prepare(
                    'UPDATE vehicles SET current_mileage = GREATEST(current_mileage, :mileage) WHERE id = :id'
                );
                $updVeh->execute(['mileage' => $mileage, 'id' => $vehicleId]);
            }

            // 5. Cập nhật trạng thái lịch hẹn sang checked_in nếu đang pending hoặc confirmed
            $updApp = $this->pdo->prepare(
                "UPDATE appointments SET status = 'checked_in' WHERE id = :id AND status IN ('pending', 'confirmed')"
            );
            $updApp->execute(['id' => $appointmentId]);

            // 6. Thêm dịch vụ/hạng mục vào maintenance_details
            $addedItemCount = 0;
            if ($useSubmittedItems) {
                $normalizedItems = $this->normalizeSubmittedTicketItems($submittedItems);
                if ($normalizedItems !== []) {
                    $insItem = $this->pdo->prepare(
                        'INSERT INTO maintenance_details
                            (ticket_id, service_id, item_name, description, quantity, unit_price, status, note)
                         VALUES
                            (:ticket_id, :service_id, :item_name, :description, :quantity, :unit_price, :status, :note)'
                    );
                    foreach ($normalizedItems as $item) {
                        $insItem->execute([
                            'ticket_id' => $ticketId,
                            'service_id' => $item['service_id'],
                            'item_name' => $item['item_name'],
                            'description' => $item['description'],
                            'quantity' => $item['quantity'],
                            'unit_price' => $item['unit_price'],
                            'status' => 'pending',
                            'note' => $item['note'],
                        ]);
                        $addedItemCount++;
                    }
                }
            } else {
                // Sao chép các dịch vụ khách đã đặt từ appointment_details sang maintenance_details
                $servStmt = $this->pdo->prepare(
                    'SELECT service_id, service_name, price, quantity FROM appointment_details WHERE appointment_id = :app_id'
                );
                $servStmt->execute(['app_id' => $appointmentId]);
                $bookedServices = $servStmt->fetchAll(PDO::FETCH_ASSOC);

                if (!empty($bookedServices)) {
                    $insItem = $this->pdo->prepare(
                        'INSERT INTO maintenance_details (ticket_id, service_id, item_name, quantity, unit_price, status)
                         VALUES (:ticket_id, :service_id, :item_name, :quantity, :unit_price, :status)'
                    );
                    foreach ($bookedServices as $serv) {
                        $insItem->execute([
                            'ticket_id' => $ticketId,
                            'service_id' => $serv['service_id'],
                            'item_name' => $serv['service_name'],
                            'quantity' => max(1, (int) $serv['quantity']),
                            'unit_price' => $serv['price'],
                            'status' => 'pending',
                        ]);
                        $addedItemCount++;
                    }
                }
            }

            // 7. Ghi nhận lịch sử tiếp nhận
            $historyDescription = 'Tiếp nhận xe tại gara và khởi tạo phiếu sửa chữa ' . $ticketCode
                . ' (Số km: ' . number_format($mileage, 0, ',', '.') . ' km'
                . ($addedItemCount > 0 ? ', ' . $addedItemCount . ' dịch vụ/hạng mục' : '')
                . ')';
            $insHist = $this->pdo->prepare(
                'INSERT INTO maintenance_histories (ticket_id, admin_id, old_status, new_status, description, created_at)
                 VALUES (:ticket_id, :admin_id, NULL, :new_status, :description, NOW())'
            );
            $insHist->execute([
                'ticket_id' => $ticketId,
                'admin_id' => $adminId,
                'new_status' => 'received',
                'description' => $historyDescription,
            ]);

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $ticketId;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Cập nhật tình trạng sửa chữa & số km hoàn thành
     */
    public function updateStatus(
        int $ticketId,
        int $adminId,
        string $newStatus,
        string $description,
        ?int $completedMileage = null,
        ?string $cancellationReason = null
    ): bool {
        if (!array_key_exists($newStatus, self::STATUS_LABELS)) {
            throw new InvalidArgumentException('Trạng thái sửa chữa không hợp lệ.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, appointment_id, vehicle_id, status, mileage, completed_at FROM maintenance_tickets WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $stmt->execute(['id' => $ticketId]);
            $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ticket) {
                throw new InvalidArgumentException('Không tìm thấy phiếu sửa chữa.');
            }

            $oldStatus = (string) $ticket['status'];
            $vehicleId = (int) $ticket['vehicle_id'];
            $appointmentId = (int) $ticket['appointment_id'];

            if ($oldStatus === $newStatus) {
                $this->pdo->rollBack();

                return true;
            }
            $allowedStatuses = self::allowedStatusTransitions($oldStatus);
            if (!array_key_exists($newStatus, $allowedStatuses)) {
                throw new InvalidArgumentException('Không thể chuyển tiến trình sửa chữa từ trạng thái hiện tại sang trạng thái đã chọn.');
            }

            $cleanCancellationReason = '';
            if ($newStatus === 'cancelled') {
                $cleanCancellationReason = preg_replace(
                    '/\A[\s\p{Z}]+|[\s\p{Z}]+\z/u',
                    '',
                    (string) $cancellationReason
                );
                if (!is_string($cleanCancellationReason)) {
                    throw new InvalidArgumentException('Lý do hủy không hợp lệ.');
                }
                if ($oldStatus === 'diagnosing' && $cleanCancellationReason === '') {
                    throw new InvalidArgumentException('Vui lòng nhập lý do hủy phiếu sửa chữa.');
                }
                if (mb_strlen($cleanCancellationReason, 'UTF-8') > 500) {
                    throw new InvalidArgumentException('Lý do hủy không được vượt quá 500 ký tự.');
                }
            }

            // Chuẩn bị cập nhật ticket
            $completedAtSql = '';
            $params = [
                'status' => $newStatus,
                'id' => $ticketId,
                'old_status' => $oldStatus,
            ];

            if ($newStatus === 'completed') {
                $completedAtSql = ', completed_at = NOW()';
                if ($completedMileage !== null && $completedMileage > 0) {
                    if ($completedMileage < (int) $ticket['mileage']) {
                        throw new InvalidArgumentException('Số km bàn giao không được nhỏ hơn số km tiếp nhận ban đầu.');
                    }
                    $completedAtSql .= ', mileage = :mileage';
                    $params['mileage'] = $completedMileage;

                    // Đồng bộ sang xe
                    $updVeh = $this->pdo->prepare(
                        'UPDATE vehicles SET current_mileage = GREATEST(current_mileage, :m) WHERE id = :v_id'
                    );
                    $updVeh->execute(['m' => $completedMileage, 'v_id' => $vehicleId]);
                }

                // Cập nhật lịch hẹn tương ứng thành completed
                $updApp = $this->pdo->prepare(
                    "UPDATE appointments SET status = 'completed' WHERE id = :app_id AND status = 'checked_in'"
                );
                $updApp->execute(['app_id' => $appointmentId]);
            } elseif ($newStatus === 'cancelled') {
                $invStmt = $this->pdo->prepare(
                    'SELECT id, status, amount_paid FROM invoices WHERE ticket_id = :ticket_id LIMIT 1'
                );
                $invStmt->execute(['ticket_id' => $ticketId]);
                $invoice = $invStmt->fetch(PDO::FETCH_ASSOC);
                if ($invoice && ($invoice['status'] === 'paid' || (float) $invoice['amount_paid'] > 0)) {
                    throw new InvalidArgumentException('Không thể hủy phiếu sửa chữa đã phát sinh thanh toán.');
                }

                // Nếu hủy phiếu sửa chữa
                $updApp = $this->pdo->prepare(
                    "UPDATE appointments SET status = 'cancelled' WHERE id = :app_id AND status = 'checked_in'"
                );
                $updApp->execute(['app_id' => $appointmentId]);
            }

            $updateTicket = $this->pdo->prepare(
                "UPDATE maintenance_tickets SET status = :status {$completedAtSql} WHERE id = :id AND status = :old_status"
            );
            $updateTicket->execute($params);
            if ($updateTicket->rowCount() !== 1) {
                throw new InvalidArgumentException('Phiếu sửa chữa đã thay đổi trạng thái; vui lòng tải lại trang và thử lại.');
            }

            // Ghi nhận lịch sử bảo dưỡng
            $statusLabel = self::STATUS_LABELS[$newStatus];
            if ($newStatus === 'cancelled') {
                $desc = $cleanCancellationReason !== ''
                    ? 'Lý do hủy: ' . $cleanCancellationReason
                    : 'Phiếu sửa chữa đã được hủy.';
            } else {
                $desc = trim($description) !== '' ? trim($description) : "Chuyển trạng thái sang: {$statusLabel}";
            }
            if ($newStatus === 'completed' && $completedMileage !== null && $completedMileage > 0) {
                $desc .= " (Số km bàn giao: " . number_format($completedMileage, 0, ',', '.') . " km)";
            }

            $insHist = $this->pdo->prepare(
                'INSERT INTO maintenance_histories (ticket_id, admin_id, old_status, new_status, description, created_at)
                 VALUES (:ticket_id, :admin_id, :old_status, :new_status, :description, NOW())'
            );
            $insHist->execute([
                'ticket_id' => $ticketId,
                'admin_id' => $adminId,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'description' => $desc,
            ]);

            $notifInfo = $this->pdo->prepare(
                'SELECT v.user_id, t.ticket_code, b.name AS brand_name, v.model, v.license_plate
                 FROM maintenance_tickets AS t
                 INNER JOIN vehicles AS v ON v.id = t.vehicle_id
                 INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
                 WHERE t.id = :ticket_id
                 LIMIT 1'
            );
            $notifInfo->execute(['ticket_id' => $ticketId]);
            $info = $notifInfo->fetch(PDO::FETCH_ASSOC);
            if ($info) {
                $isCompleted = $newStatus === 'completed';
                $isCancelled = $newStatus === 'cancelled';
                $this->pdo->prepare(
                    'INSERT INTO notifications (user_id, title, content, type, is_read)
                     VALUES (:user_id, :title, :content, :type, 0)'
                )->execute([
                    'user_id' => (int) $info['user_id'],
                    'title' => $isCompleted
                        ? 'Xe đã sửa chữa hoàn tất (' . $info['ticket_code'] . ')'
                        : ($isCancelled
                            ? 'Phiếu sửa chữa đã hủy (' . $info['ticket_code'] . ')'
                            : 'Tiến trình xe đã được cập nhật'),
                    'content' => 'Phiếu sửa chữa ' . $info['ticket_code'] . ' cho xe '
                        . $info['brand_name'] . ' ' . $info['model'] . ' (' . $info['license_plate']
                        . ') đang ở trạng thái "' . $statusLabel . '". ' . $desc,
                    'type' => ($isCompleted ? 'ticket_completed:' : 'ticket_status:') . $ticketId,
                ]);
            }

            $this->pdo->commit();

            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Cập nhật thông tin chẩn đoán lỗi & số km tiếp nhận
     */
    public function updateDiagnosisAndMileage(
        int $ticketId,
        int $mileage,
        ?string $initialCondition,
        ?string $diagnosis,
        ?string $result
    ): bool {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, vehicle_id FROM maintenance_tickets WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $stmt->execute(['id' => $ticketId]);
            $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ticket) {
                throw new InvalidArgumentException('Không tìm thấy phiếu sửa chữa.');
            }

            $vehicleId = (int) $ticket['vehicle_id'];

            $upd = $this->pdo->prepare(
                'UPDATE maintenance_tickets
                 SET mileage = :mileage,
                     initial_condition = :initial_condition,
                     diagnosis = :diagnosis,
                     result = :result
                 WHERE id = :id'
            );
            $upd->execute([
                'mileage' => max(0, $mileage),
                'initial_condition' => ($initialCondition !== null && trim($initialCondition) !== '') ? trim($initialCondition) : null,
                'diagnosis' => ($diagnosis !== null && trim($diagnosis) !== '') ? trim($diagnosis) : null,
                'result' => ($result !== null && trim($result) !== '') ? trim($result) : null,
                'id' => $ticketId,
            ]);

            if ($mileage > 0) {
                $updVeh = $this->pdo->prepare(
                    'UPDATE vehicles SET current_mileage = GREATEST(current_mileage, :mileage) WHERE id = :id'
                );
                $updVeh->execute(['mileage' => $mileage, 'id' => $vehicleId]);
            }

            $this->pdo->commit();

            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Thêm hạng mục sửa chữa
     */
    public function addItem(
        int $ticketId,
        ?int $serviceId,
        string $itemName,
        ?string $description,
        int $quantity,
        int $unitPrice,
        ?string $note
    ): int {
        $name = trim($itemName);
        if ($name === '') {
            throw new InvalidArgumentException('Tên hạng mục sửa chữa không được để trống.');
        }
        if ($ticketId < 1 || $quantity < 1 || $unitPrice < 0 || $unitPrice > 9999999999) {
            throw new InvalidArgumentException('Số lượng hoặc đơn giá hạng mục không hợp lệ.');
        }
        if ($serviceId !== null && $serviceId < 1) {
            throw new InvalidArgumentException('Dịch vụ không hợp lệ.');
        }

        return $this->withTransaction(function () use (
            $ticketId,
            $serviceId,
            $name,
            $description,
            $quantity,
            $unitPrice,
            $note
        ): int {
            $ticket = $this->lockEditableTicket($ticketId);
            if ($serviceId !== null) {
                $this->assertServiceIsActive($serviceId);
                $this->assertServiceNotAttached($ticketId, $serviceId);
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO maintenance_details
                    (ticket_id, service_id, item_name, description, quantity, unit_price, status, note)
                 VALUES
                    (:ticket_id, :service_id, :item_name, :description, :quantity, :unit_price, :status, :note)'
            );
            $stmt->execute([
                'ticket_id' => $ticketId,
                'service_id' => $serviceId,
                'item_name' => $name,
                'description' => ($description !== null && trim($description) !== '') ? trim($description) : null,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'status' => 'pending',
                'note' => ($note !== null && trim($note) !== '') ? trim($note) : null,
            ]);
            $itemId = (int) $this->pdo->lastInsertId();

            $this->syncUnpaidInvoice($ticketId, $ticket);

            return $itemId;
        });
    }

    /**
     * Add active services to a ticket using prices and descriptions from the database.
     *
     * @param array<int, int> $serviceQuantities Service ID mapped to quantity
     */
    public function addServicesToTicket(int $ticketId, array $serviceQuantities): int
    {
        if ($ticketId < 1 || $serviceQuantities === [] || count($serviceQuantities) > 100) {
            throw new InvalidArgumentException('Hãy chọn từ 1 đến 100 dịch vụ hợp lệ.');
        }

        $normalizedQuantities = [];
        foreach ($serviceQuantities as $serviceId => $quantity) {
            $normalizedId = filter_var((string) $serviceId, FILTER_VALIDATE_INT);
            if ($normalizedId === false || $normalizedId < 1 || !is_int($quantity) || $quantity < 1) {
                throw new InvalidArgumentException('Dịch vụ hoặc số lượng không hợp lệ.');
            }
            if (array_key_exists($normalizedId, $normalizedQuantities)) {
                throw new InvalidArgumentException('Không thể chọn trùng một dịch vụ trong cùng một lần thêm.');
            }

            $normalizedQuantities[$normalizedId] = $quantity;
        }

        return $this->withTransaction(function () use ($ticketId, $normalizedQuantities): int {
            $ticket = $this->lockEditableTicket($ticketId);
            $serviceIds = array_keys($normalizedQuantities);
            $placeholders = [];
            $parameters = [];
            foreach ($serviceIds as $index => $serviceId) {
                $key = 'service_id_' . $index;
                $placeholders[] = ':' . $key;
                $parameters[$key] = $serviceId;
            }

            $servicesStmt = $this->pdo->prepare(
                "SELECT s.id, s.name, s.description, s.price
                 FROM services AS s
                 INNER JOIN service_categories AS c ON c.id = s.category_id
                 WHERE s.status = 'active' AND c.status = 1
                   AND s.id IN (" . implode(', ', $placeholders) . ')
                 FOR UPDATE'
            );
            $servicesStmt->execute($parameters);
            $services = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($services) !== count($normalizedQuantities)) {
                throw new InvalidArgumentException('Một hoặc nhiều dịch vụ không còn hoạt động hoặc không tồn tại.');
            }

            $attachedStmt = $this->pdo->prepare(
                'SELECT service_id
                 FROM maintenance_details
                 WHERE ticket_id = :ticket_id AND service_id IN (' . implode(', ', $placeholders) . ')
                 FOR UPDATE'
            );
            $attachedStmt->execute(['ticket_id' => $ticketId] + $parameters);
            if ($attachedStmt->fetchColumn() !== false) {
                throw new InvalidArgumentException('Dịch vụ đã có trong phiếu sửa chữa; hãy sửa số lượng tại danh sách hạng mục.');
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO maintenance_details
                    (ticket_id, service_id, item_name, description, quantity, unit_price, status)
                 VALUES
                    (:ticket_id, :service_id, :item_name, :description, :quantity, :unit_price, :status)'
            );
            foreach ($services as $service) {
                $serviceId = (int) $service['id'];
                $insert->execute([
                    'ticket_id' => $ticketId,
                    'service_id' => $serviceId,
                    'item_name' => (string) $service['name'],
                    'description' => is_string($service['description']) && trim($service['description']) !== ''
                        ? $service['description']
                        : null,
                    'quantity' => $normalizedQuantities[$serviceId],
                    'unit_price' => $service['price'],
                    'status' => 'pending',
                ]);
            }

            $this->syncUnpaidInvoice($ticketId, $ticket);

            return count($services);
        });
    }

    /**
     * Cập nhật hạng mục sửa chữa
     */
    public function updateItem(
        int $itemId,
        int $ticketId,
        string $itemName,
        ?string $description,
        int $quantity,
        int $unitPrice,
        string $status,
        ?string $note
    ): bool {
        $name = trim($itemName);
        if ($name === '' || $ticketId < 1 || $itemId < 1 || $quantity < 1
            || $unitPrice < 0 || $unitPrice > 9999999999) {
            throw new InvalidArgumentException('Thông tin hạng mục sửa chữa không hợp lệ.');
        }
        if (!array_key_exists($status, self::ITEM_STATUS_LABELS)) {
            $status = 'pending';
        }

        return $this->withTransaction(function () use (
            $itemId,
            $ticketId,
            $name,
            $description,
            $quantity,
            $unitPrice,
            $status,
            $note
        ): bool {
            $ticket = $this->lockEditableTicket($ticketId);
            $itemStmt = $this->pdo->prepare(
                'SELECT id FROM maintenance_details
                 WHERE id = :id AND ticket_id = :ticket_id
                 LIMIT 1 FOR UPDATE'
            );
            $itemStmt->execute(['id' => $itemId, 'ticket_id' => $ticketId]);
            if ($itemStmt->fetchColumn() === false) {
                throw new InvalidArgumentException('Không tìm thấy hạng mục trong phiếu sửa chữa.');
            }

            $stmt = $this->pdo->prepare(
                'UPDATE maintenance_details
                 SET item_name = :item_name,
                     description = :description,
                     quantity = :quantity,
                     unit_price = :unit_price,
                     status = :status,
                     note = :note
                 WHERE id = :id AND ticket_id = :ticket_id'
            );
            $stmt->execute([
                'item_name' => $name,
                'description' => ($description !== null && trim($description) !== '') ? trim($description) : null,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'status' => $status,
                'note' => ($note !== null && trim($note) !== '') ? trim($note) : null,
                'id' => $itemId,
                'ticket_id' => $ticketId,
            ]);

            $this->syncUnpaidInvoice($ticketId, $ticket);

            return true;
        });
    }

    /**
     * Xóa hạng mục sửa chữa
     */
    public function deleteItem(int $itemId, int $ticketId): bool
    {
        if ($itemId < 1 || $ticketId < 1) {
            throw new InvalidArgumentException('Phiếu hoặc hạng mục không hợp lệ.');
        }

        return $this->withTransaction(function () use ($itemId, $ticketId): bool {
            $ticket = $this->lockEditableTicket($ticketId);
            $itemStmt = $this->pdo->prepare(
                'SELECT status FROM maintenance_details
                 WHERE id = :id AND ticket_id = :ticket_id
                 LIMIT 1 FOR UPDATE'
            );
            $itemStmt->execute(['id' => $itemId, 'ticket_id' => $ticketId]);
            $status = $itemStmt->fetchColumn();
            if ($status === false) {
                throw new InvalidArgumentException('Không tìm thấy hạng mục trong phiếu sửa chữa.');
            }
            if ($status !== 'pending') {
                throw new InvalidArgumentException('Chỉ có thể xóa hạng mục chưa bắt đầu thực hiện.');
            }

            $stmt = $this->pdo->prepare(
                'DELETE FROM maintenance_details WHERE id = :id AND ticket_id = :ticket_id'
            );
            $stmt->execute(['id' => $itemId, 'ticket_id' => $ticketId]);
            $this->syncUnpaidInvoice($ticketId, $ticket);

            return true;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function lockEditableTicket(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.id, t.status, inv.id AS invoice_id, inv.status AS invoice_status,
                    inv.amount_paid, inv.discount
             FROM maintenance_tickets AS t
             LEFT JOIN invoices AS inv ON inv.ticket_id = t.id
             WHERE t.id = :id
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['id' => $ticketId]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($ticket === false) {
            throw new InvalidArgumentException('Không tìm thấy phiếu sửa chữa.');
        }
        if (in_array($ticket['status'], ['completed', 'cancelled'], true)) {
            throw new InvalidArgumentException('Không thể thay đổi hạng mục của phiếu đã hoàn tất hoặc đã hủy.');
        }
        if (
            $ticket['invoice_status'] !== null
            && ($ticket['invoice_status'] !== 'unpaid' || (float) $ticket['amount_paid'] > 0)
        ) {
            throw new InvalidArgumentException('Hóa đơn đã phát sinh thanh toán hoặc đã khóa, không thể thay đổi hạng mục.');
        }

        return $ticket;
    }

    private function assertServiceIsActive(int $serviceId): void
    {
        $stmt = $this->pdo->prepare(
            "SELECT s.id
             FROM services AS s
             INNER JOIN service_categories AS c ON c.id = s.category_id
             WHERE s.id = :id AND s.status = 'active' AND c.status = 1
             LIMIT 1 FOR UPDATE"
        );
        $stmt->execute(['id' => $serviceId]);
        if ($stmt->fetchColumn() === false) {
            throw new InvalidArgumentException('Dịch vụ không tồn tại hoặc đã ngừng hoạt động.');
        }
    }

    private function assertServiceNotAttached(int $ticketId, int $serviceId): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM maintenance_details
             WHERE ticket_id = :ticket_id AND service_id = :service_id
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['ticket_id' => $ticketId, 'service_id' => $serviceId]);
        if ($stmt->fetchColumn() !== false) {
            throw new InvalidArgumentException('Dịch vụ đã có trong phiếu sửa chữa.');
        }
    }

    /**
     * Keep an existing unpaid invoice in sync with its ticket lines.
     *
     * @param array<string, mixed> $ticket
     */
    private function syncUnpaidInvoice(int $ticketId, array $ticket): void
    {
        if ($ticket['invoice_id'] !== null) {
            $discount = parseVndAmount($ticket['discount']);
            if ($discount === null) {
                throw new InvalidArgumentException('Mức giảm giá trong hóa đơn không phải số tiền VND nguyên.');
            }
            (new Invoice($this->pdo))->createOrSyncFromTicket($ticketId, $discount);
        }
    }

    private function withTransaction(callable $operation): mixed
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $result = $operation();
            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $result;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Danh sách lịch hẹn đã xác nhận/tiếp nhận nhưng chưa có phiếu sửa chữa
     *
     * @return list<array<string, mixed>>
     */
    public function listAppointmentsReadyForTicket(): array
    {
        $stmt = $this->pdo->query(
            "SELECT a.id, a.appointment_code, a.appointment_date, a.appointment_time, a.status, a.note,
                    u.full_name, u.phone,
                    v.model, v.license_plate, v.current_mileage,
                    b.name AS brand_name
             FROM appointments AS a
             INNER JOIN users AS u ON u.id = a.user_id
             INNER JOIN vehicles AS v ON v.id = a.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             LEFT JOIN maintenance_tickets AS t ON t.appointment_id = a.id
             WHERE t.id IS NULL
               AND a.status IN ('confirmed', 'checked_in')
             ORDER BY a.appointment_date ASC, a.appointment_time ASC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy thông tin lịch hẹn đủ điều kiện lập phiếu sửa chữa
     *
     * @return array<string, mixed>|null
     */
    public function findAppointmentReadyForTicket(int $appointmentId): ?array
    {
        if ($appointmentId < 1) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            "SELECT a.id, a.appointment_code, a.appointment_date, a.appointment_time, a.status, a.note,
                    u.full_name, u.phone,
                    v.model, v.license_plate, v.current_mileage,
                    b.name AS brand_name
             FROM appointments AS a
             INNER JOIN users AS u ON u.id = a.user_id
             INNER JOIN vehicles AS v ON v.id = a.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             LEFT JOIN maintenance_tickets AS t ON t.appointment_id = a.id
             WHERE a.id = :id
               AND t.id IS NULL
               AND a.status IN ('confirmed', 'checked_in')
             LIMIT 1"
        );
        $stmt->execute(['id' => $appointmentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Lấy danh sách dịch vụ khách đã đặt theo từng lịch hẹn
     *
     * @param list<int> $appointmentIds
     * @return array<int, list<array{service_id: int, service_name: string, price: float, quantity: int}>>
     */
    public function getAppointmentServicesMap(array $appointmentIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $appointmentIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($ids as $index => $id) {
            $key = 'app_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }

        $stmt = $this->pdo->prepare(
            'SELECT appointment_id, service_id, service_name, price, quantity
             FROM appointment_details
             WHERE appointment_id IN (' . implode(', ', $placeholders) . ')
             ORDER BY id ASC'
        );
        $stmt->execute($params);

        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $appId = (int) $row['appointment_id'];
            $map[$appId][] = [
                'service_id' => (int) $row['service_id'],
                'service_name' => (string) $row['service_name'],
                'price' => (float) $row['price'],
                'quantity' => max(1, (int) $row['quantity']),
            ];
        }

        return $map;
    }

    /**
     * Chuẩn hóa và kiểm tra danh sách dịch vụ/hạng mục gửi lên khi khởi tạo phiếu
     *
     * @param list<mixed> $rawItems
     * @return list<array{
     *     service_id: int|null,
     *     item_name: string,
     *     description: string|null,
     *     quantity: int,
     *     unit_price: int,
     *     note: string|null
     * }>
     */
    private function normalizeSubmittedTicketItems(array $rawItems): array
    {
        $serviceIds = [];
        foreach ($rawItems as $rawItem) {
            if (!is_array($rawItem)) {
                continue;
            }
            $sid = (int) ($rawItem['service_id'] ?? 0);
            if ($sid > 0) {
                $serviceIds[] = $sid;
            }
        }
        $serviceIds = array_values(array_unique($serviceIds));

        $catalogById = [];
        if ($serviceIds !== []) {
            $placeholders = [];
            $params = [];
            foreach ($serviceIds as $index => $sid) {
                $key = 'sid_' . $index;
                $placeholders[] = ':' . $key;
                $params[$key] = $sid;
            }
            $stmt = $this->pdo->prepare(
                'SELECT id, name, price FROM services WHERE id IN (' . implode(', ', $placeholders) . ')'
            );
            $stmt->execute($params);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $price = parseVndAmount($row['price']);
                if ($price === null || $price > 9999999999) {
                    throw new InvalidArgumentException('Giá dịch vụ trong danh mục không phải số nguyên VND hợp lệ.');
                }
                $catalogById[(int) $row['id']] = [
                    'name' => (string) $row['name'],
                    'price' => $price,
                ];
            }
        }

        $normalized = [];
        foreach ($rawItems as $rawItem) {
            if (!is_array($rawItem)) {
                continue;
            }

            $sid = (int) ($rawItem['service_id'] ?? 0);
            $validServiceId = ($sid > 0 && isset($catalogById[$sid])) ? $sid : null;
            $itemName = trim((string) ($rawItem['item_name'] ?? ''));

            if ($itemName === '' && $validServiceId !== null) {
                $itemName = $catalogById[$validServiceId]['name'];
            }
            if ($itemName === '') {
                continue;
            }

            if (function_exists('mb_substr')) {
                $itemName = mb_substr($itemName, 0, 150, 'UTF-8');
            } else {
                $itemName = substr($itemName, 0, 150);
            }

            $description = isset($rawItem['description']) && trim((string) $rawItem['description']) !== ''
                ? trim((string) $rawItem['description'])
                : null;
            $note = isset($rawItem['note']) && trim((string) $rawItem['note']) !== ''
                ? trim((string) $rawItem['note'])
                : null;
            $quantity = max(1, (int) ($rawItem['quantity'] ?? 1));
            $rawPrice = $rawItem['unit_price'] ?? ($validServiceId !== null ? $catalogById[$validServiceId]['price'] : 0);
            $unitPrice = parseVndAmount($rawPrice);
            if ($unitPrice === null || $unitPrice > 9999999999) {
                throw new InvalidArgumentException('Đơn giá hạng mục không phải số nguyên VND hợp lệ.');
            }

            $normalized[] = [
                'service_id' => $validServiceId,
                'item_name' => $itemName,
                'description' => $description,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'note' => $note,
            ];
        }

        return $normalized;
    }

    /**
     * Lấy chi tiết phiếu sửa chữa theo lịch hẹn thuộc khách hàng sở hữu.
     *
     * @return array<string, mixed>|null
     */
    public function findForCustomerByAppointment(int $appointmentId, int $customerId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*
             FROM maintenance_tickets AS t
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             WHERE t.appointment_id = :appointment_id AND v.user_id = :customer_id
             LIMIT 1'
        );
        $stmt->execute([
            'appointment_id' => $appointmentId,
            'customer_id' => $customerId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Danh sách phiếu sửa chữa của khách hàng để theo dõi tiến độ.
     *
     * @return list<array<string, mixed>>
     */
    public function listForCustomer(int $customerId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT t.id, t.appointment_id, t.vehicle_id, t.ticket_code, t.mileage, t.initial_condition,
                    t.diagnosis, t.result, t.status, t.received_at, t.completed_at, t.updated_at,
                    a.appointment_code, a.appointment_date, a.appointment_time,
                    v.model, v.license_plate, b.name AS brand_name,
                    inv.id AS invoice_id, inv.invoice_code, inv.total_amount AS invoice_total,
                    inv.amount_paid AS invoice_paid, inv.status AS invoice_status,
                    inv.updated_at AS invoice_updated_at,
                    COALESCE((SELECT SUM(d.quantity * d.unit_price) FROM maintenance_details AS d WHERE d.ticket_id = t.id AND d.status <> 'skipped'), 0) AS total_cost,
                    (SELECT COUNT(*) FROM maintenance_details AS d WHERE d.ticket_id = t.id AND d.status <> 'skipped') AS active_item_count,
                    (SELECT COUNT(*) FROM maintenance_details AS d WHERE d.ticket_id = t.id AND d.status = 'completed') AS completed_item_count
             FROM maintenance_tickets AS t
             INNER JOIN appointments AS a ON a.id = t.appointment_id
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             LEFT JOIN invoices AS inv ON inv.ticket_id = t.id
             WHERE v.user_id = :customer_id
             ORDER BY FIELD(t.status, 'in_progress', 'diagnosing', 'waiting_parts', 'quality_check', 'received', 'completed', 'cancelled'),
                      t.received_at DESC, t.id DESC"
        );
        $stmt->execute(['customer_id' => $customerId]);
        $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->hydrateTicketsWithItemsAndHistories($tickets);
    }

    /**
     * @return array<int, int>
     */
    public function unreadProgressCountsByVehicleForCustomer(int $customerId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT t.vehicle_id, COUNT(n.id) AS unread_count
             FROM maintenance_tickets AS t
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id AND v.user_id = :customer_id
             INNER JOIN notifications AS n
                ON n.user_id = v.user_id
               AND n.is_read = 0
               AND n.type IN (CONCAT('ticket_status:', t.id), CONCAT('ticket_completed:', t.id))
             GROUP BY t.vehicle_id"
        );
        $statement->execute(['customer_id' => $customerId]);

        $counts = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[(int) $row['vehicle_id']] = (int) $row['unread_count'];
        }

        return $counts;
    }

    /**
     * Mark only status notifications for tickets belonging to this customer's vehicle as read.
     */
    public function markProgressNotificationsReadForCustomerVehicle(int $vehicleId, int $customerId): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE notifications AS n
             INNER JOIN maintenance_tickets AS t
                ON n.type IN (CONCAT('ticket_status:', t.id), CONCAT('ticket_completed:', t.id))
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             SET n.is_read = 1
             WHERE v.id = :vehicle_id
               AND v.user_id = :customer_id
               AND n.user_id = :notification_customer_id
               AND n.is_read = 0"
        );
        $statement->execute([
            'vehicle_id' => $vehicleId,
            'customer_id' => $customerId,
            'notification_customer_id' => $customerId,
        ]);
    }

    /**
     * Lịch sử bảo dưỡng của một xe (Admin).
     *
     * @return list<array<string, mixed>>
     */
    public function historyByVehicleForAdmin(int $vehicleId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT t.*, a.appointment_code, a.appointment_date, a.appointment_time,
                    adm.full_name AS admin_name,
                    inv.id AS invoice_id, inv.invoice_code, inv.total_amount AS invoice_total,
                    inv.amount_paid AS invoice_paid, inv.status AS invoice_status,
                    COALESCE((SELECT SUM(d.quantity * d.unit_price) FROM maintenance_details AS d WHERE d.ticket_id = t.id AND d.status <> 'skipped'), 0) AS total_cost
             FROM maintenance_tickets AS t
             INNER JOIN appointments AS a ON a.id = t.appointment_id
             LEFT JOIN users AS adm ON adm.id = t.admin_id
             LEFT JOIN invoices AS inv ON inv.ticket_id = t.id
             WHERE t.vehicle_id = :vehicle_id
             ORDER BY t.received_at DESC, t.id DESC"
        );
        $stmt->execute(['vehicle_id' => $vehicleId]);

        return $this->hydrateTicketsWithItemsAndHistories($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Lịch sử bảo dưỡng của một xe thuộc khách hàng.
     *
     * @return list<array<string, mixed>>
     */
    public function historyByVehicleForCustomer(int $vehicleId, int $customerId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT t.*, a.appointment_code, a.appointment_date, a.appointment_time,
                    inv.id AS invoice_id, inv.invoice_code, inv.total_amount AS invoice_total,
                    inv.amount_paid AS invoice_paid, inv.status AS invoice_status,
                    COALESCE((SELECT SUM(d.quantity * d.unit_price) FROM maintenance_details AS d WHERE d.ticket_id = t.id AND d.status <> 'skipped'), 0) AS total_cost
             FROM maintenance_tickets AS t
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             INNER JOIN appointments AS a ON a.id = t.appointment_id
             LEFT JOIN invoices AS inv ON inv.ticket_id = t.id
             WHERE t.vehicle_id = :vehicle_id AND v.user_id = :customer_id
             ORDER BY t.received_at DESC, t.id DESC"
        );
        $stmt->execute(['vehicle_id' => $vehicleId, 'customer_id' => $customerId]);

        return $this->hydrateTicketsWithItemsAndHistories($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * @param list<array<string, mixed>> $tickets
     * @return list<array<string, mixed>>
     */
    private function hydrateTicketsWithItemsAndHistories(array $tickets): array
    {
        if ($tickets === []) {
            return [];
        }

        $ticketIds = array_map(static fn (array $t): int => (int) $t['id'], $tickets);
        $placeholders = [];
        $params = [];
        foreach ($ticketIds as $index => $tid) {
            $key = 'tid_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $tid;
        }
        $inClause = implode(', ', $placeholders);

        $itemStmt = $this->pdo->prepare(
            "SELECT id, ticket_id, service_id, item_name, description, quantity, unit_price,
                    status, note, (quantity * unit_price) AS line_total
             FROM maintenance_details
             WHERE ticket_id IN ({$inClause})
             ORDER BY id ASC"
        );
        $itemStmt->execute($params);
        $itemsByTicket = [];
        foreach ($itemStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $itemsByTicket[(int) $row['ticket_id']][] = $row;
        }

        $histStmt = $this->pdo->prepare(
            "SELECT h.*, u.full_name AS admin_name
             FROM maintenance_histories AS h
             LEFT JOIN users AS u ON u.id = h.admin_id
             WHERE h.ticket_id IN ({$inClause})
             ORDER BY h.created_at DESC, h.id DESC"
        );
        $histStmt->execute($params);
        $historiesByTicket = [];
        foreach ($histStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $historiesByTicket[(int) $row['ticket_id']][] = $row;
        }

        foreach ($tickets as &$ticket) {
            $tid = (int) $ticket['id'];
            $ticket['items'] = $itemsByTicket[$tid] ?? [];
            $ticket['histories'] = $historiesByTicket[$tid] ?? [];
        }
        unset($ticket);

        return $tickets;
    }
}
