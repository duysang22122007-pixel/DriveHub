<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;
use PDOException;
use Throwable;

final class Appointment
{
    private const BOOKING_TIMEZONE = 'Asia/Ho_Chi_Minh';
    private const ADMIN_TRANSITIONS = [
        'pending' => ['confirmed', 'rejected', 'cancelled'],
        'confirmed' => ['checked_in', 'cancelled'],
        'checked_in' => ['completed'],
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<string>
     */
    public static function adminTransitionsFrom(string $status): array
    {
        return self::ADMIN_TRANSITIONS[$status] ?? [];
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function adminPage(
        string $keyword,
        ?string $status,
        ?string $appointmentDate,
        int $page,
        int $pageSize = 25
    ): array {
        $pageSize = max(1, min($pageSize, 100));
        $conditions = [];
        $parameters = [];
        if ($keyword !== '') {
            $conditions[] = '(a.appointment_code LIKE :code_keyword
                OR u.full_name LIKE :name_keyword
                OR u.phone LIKE :phone_keyword
                OR v.license_plate LIKE :plate_keyword)';
            $pattern = '%' . $keyword . '%';
            $parameters['code_keyword'] = $pattern;
            $parameters['name_keyword'] = $pattern;
            $parameters['phone_keyword'] = $pattern;
            $parameters['plate_keyword'] = $pattern;
        }
        if ($status === 'cancellation_requested') {
            $conditions[] = "a.cancellation_status = 'requested' AND a.status IN ('pending', 'confirmed')";
        } elseif ($status !== null) {
            $conditions[] = 'a.status = :status';
            $parameters['status'] = $status;
        }
        if ($appointmentDate !== null) {
            $conditions[] = 'a.appointment_date = :appointment_date';
            $parameters['appointment_date'] = $appointmentDate;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $from = ' FROM appointments AS a
                  INNER JOIN users AS u ON u.id = a.user_id
                  INNER JOIN vehicles AS v ON v.id = a.vehicle_id
                  INNER JOIN vehicle_brands AS b ON b.id = v.brand_id';

        $count = $this->pdo->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $lastPage = max(1, (int) ceil($total / $pageSize));
        $effectivePage = min(max(1, $page), $lastPage);

        $statement = $this->pdo->prepare(
            'SELECT a.id, a.appointment_code, a.appointment_type,
                    a.appointment_date, a.appointment_time, a.note, a.admin_note,
                    a.status, a.created_at, a.updated_at,
                    a.cancellation_status, a.cancellation_reason,
                    a.cancellation_requested_at, a.cancellation_decided_by,
                    a.cancellation_decided_at,
                    u.full_name, u.phone, b.name AS brand_name,
                    v.model, v.license_plate,
                    t.id AS maintenance_ticket_id, t.ticket_code,
                    t.status AS maintenance_ticket_status
             ' . $from . '
             LEFT JOIN maintenance_tickets AS t ON t.appointment_id = a.id'
                . $where .
                " ORDER BY (a.cancellation_status = 'requested') DESC,
                           a.cancellation_requested_at DESC, a.created_at DESC, a.id DESC
                  LIMIT :limit OFFSET :offset"
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue($name, $value, PDO::PARAM_STR);
        }
        $statement->bindValue('limit', $pageSize, PDO::PARAM_INT);
        $statement->bindValue('offset', ($effectivePage - 1) * $pageSize, PDO::PARAM_INT);
        $statement->execute();

        return ['items' => $statement->fetchAll(), 'total' => $total];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForAdmin(int $appointmentId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT a.id, a.user_id, a.vehicle_id, a.appointment_code, a.appointment_type,
                    a.appointment_date, a.appointment_time, a.note, a.admin_note,
                    a.status, a.created_at, a.updated_at,
                    a.cancellation_status, a.cancellation_reason,
                    a.cancellation_requested_at, a.cancellation_decided_by,
                    a.cancellation_decided_at,
                    u.full_name, u.phone, u.email,
                    b.name AS brand_name, v.model, v.license_plate, v.manufacture_year,
                    t.id AS maintenance_ticket_id, t.ticket_code,
                    t.status AS maintenance_ticket_status
             FROM appointments AS a
             INNER JOIN users AS u ON u.id = a.user_id
             INNER JOIN vehicles AS v ON v.id = a.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             LEFT JOIN maintenance_tickets AS t ON t.appointment_id = a.id
             WHERE a.id = :appointment_id
             LIMIT 1'
        );
        $statement->execute(['appointment_id' => $appointmentId]);
        $appointment = $statement->fetch();

        return $appointment === false ? null : $appointment;
    }

    public function updateStatusByAdmin(
        int $appointmentId,
        string $status,
        ?string $reason,
        int $adminId,
        ?bool &$ticketCreated = null
    ): bool {
        $ticketCreated = false;
        if (
            $appointmentId < 1
            || $adminId < 1
            || !in_array($status, ['confirmed', 'rejected', 'checked_in', 'completed', 'cancelled'], true)
        ) {
            throw new InvalidArgumentException('Trạng thái lịch hẹn không hợp lệ.');
        }
        if ($status === 'rejected' && (
            $reason === null
            || trim($reason) === ''
            || preg_match('/\A.{1,2000}\z/us', $reason) !== 1
        )) {
            throw new InvalidArgumentException('Vui lòng nhập lý do từ chối, tối đa 2.000 ký tự.');
        }
        if ($status === 'cancelled' && $reason !== null && (
            trim($reason) === ''
            || preg_match('/\A.{1,500}\z/us', $reason) !== 1
        )) {
            throw new InvalidArgumentException('Lý do hủy không được vượt quá 500 ký tự.');
        }

        $this->pdo->beginTransaction();
        try {
            $select = $this->pdo->prepare(
                'SELECT status, user_id, vehicle_id, appointment_code, note
                 FROM appointments
                 WHERE id = :id
                 LIMIT 1 FOR UPDATE'
            );
            $select->execute(['id' => $appointmentId]);
            $currentRow = $select->fetch();
            if ($currentRow === false) {
                $this->pdo->rollBack();

                return false;
            }
            $currentStatus = (string) $currentRow['status'];
            $customerId = (int) $currentRow['user_id'];
            $appointmentCode = (string) $currentRow['appointment_code'];
            $vehicleId = (int) $currentRow['vehicle_id'];
            if (!in_array($status, self::adminTransitionsFrom($currentStatus), true)) {
                throw new InvalidArgumentException('Không thể chuyển lịch hẹn từ trạng thái hiện tại sang trạng thái đã chọn.');
            }

            $existingTicket = null;
            $vehicleMileage = 0;
            if ($status === 'checked_in') {
                $identity = $this->pdo->prepare(
                    'SELECT u.id AS customer_id, v.id AS vehicle_id, v.user_id AS vehicle_owner_id,
                            v.current_mileage
                     FROM users AS u
                     INNER JOIN vehicles AS v ON v.id = :vehicle_id
                     WHERE u.id = :customer_id
                     LIMIT 1 FOR UPDATE'
                );
                $identity->execute([
                    'vehicle_id' => $vehicleId,
                    'customer_id' => $customerId,
                ]);
                $customerVehicle = $identity->fetch();
                if (
                    $customerVehicle === false
                    || (int) $customerVehicle['vehicle_owner_id'] !== $customerId
                ) {
                    throw new InvalidArgumentException('Lịch hẹn thiếu thông tin khách hàng hoặc xe hợp lệ; không thể tiếp nhận.');
                }
                $vehicleMileage = (int) $customerVehicle['current_mileage'];

                $ticket = $this->pdo->prepare(
                    'SELECT id, ticket_code, vehicle_id
                     FROM maintenance_tickets
                     WHERE appointment_id = :appointment_id
                     LIMIT 1 FOR UPDATE'
                );
                $ticket->execute(['appointment_id' => $appointmentId]);
                $existingTicket = $ticket->fetch();
                if (
                    $existingTicket !== false
                    && (int) $existingTicket['vehicle_id'] !== $vehicleId
                ) {
                    throw new InvalidArgumentException('Phiếu sửa chữa hiện có không liên kết đúng với xe của lịch hẹn.');
                }
            }

            if ($status === 'completed') {
                $ticket = $this->pdo->prepare(
                    'SELECT status FROM maintenance_tickets WHERE appointment_id = :appointment_id LIMIT 1'
                );
                $ticket->execute(['appointment_id' => $appointmentId]);
                $ticketStatus = $ticket->fetchColumn();
                if ($ticketStatus !== false && $ticketStatus !== 'completed') {
                    throw new InvalidArgumentException('Chỉ hoàn thành lịch khi phiếu sửa chữa liên kết đã hoàn thành.');
                }
            }

            $cancellationAudit = $status === 'cancelled'
                ? ",
                     cancellation_reason = :cancellation_reason,
                     cancellation_status = 'approved',
                     cancellation_decided_by = :admin_id,
                     cancellation_decided_at = CURRENT_TIMESTAMP"
                : '';
            $parameters = [
                'status' => $status,
                'admin_note' => $status === 'rejected' ? trim((string) $reason) : null,
                'id' => $appointmentId,
                'current_status' => $currentStatus,
            ];
            if ($status === 'cancelled') {
                $parameters['admin_id'] = $adminId;
                $parameters['cancellation_reason'] = trim((string) $reason) === '' ? null : trim((string) $reason);
            }
            $update = $this->pdo->prepare(
                'UPDATE appointments
                 SET status = :status,
                     admin_note = :admin_note' . $cancellationAudit . '
                 WHERE id = :id AND status = :current_status'
            );
            $update->execute($parameters);
            if ($status === 'cancelled' && $update->rowCount() === 1) {
                $this->recordCancellationEvent(
                    $appointmentId,
                    $adminId,
                    'approved',
                    trim((string) $reason) === '' ? null : trim((string) $reason)
                );
            }
            if ($update->rowCount() !== 1) {
                $this->pdo->rollBack();

                return false;
            }

            $verification = $this->pdo->prepare(
                'SELECT status FROM appointments WHERE id = :id LIMIT 1'
            );
            $verification->execute(['id' => $appointmentId]);
            $persistedStatus = $verification->fetchColumn();
            if ($persistedStatus !== $status) {
                $this->pdo->rollBack();

                return false;
            }

            if ($status === 'checked_in' && $existingTicket === false) {
                (new MaintenanceTicket($this->pdo))->createTicket([
                    'appointment_id' => $appointmentId,
                    'admin_id' => $adminId,
                    'mileage' => $vehicleMileage,
                    'initial_condition' => $currentRow['note'],
                ]);
                $ticketCreated = true;
            }

            $this->createStatusNotification($appointmentId, $customerId, $appointmentCode, $status);

            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param list<int> $serviceIds
     */
    public function createForCustomer(
        int $customerId,
        int $vehicleId,
        string $appointmentCode,
        string $date,
        string $time,
        ?string $note,
        array $serviceIds
    ): int {
        if (
            $customerId < 1
            || $vehicleId < 1
            || !preg_match('/\AAC[0-9A-F]{24}\z/', $appointmentCode)
            || !$this->isFutureDateTime($date, $time)
        ) {
            throw new \InvalidArgumentException('Thông tin đặt lịch không hợp lệ.');
        }

        $serviceIds = array_values(array_unique($serviceIds));
        $hasOtherNote = $note !== null && trim($note) !== '';
        if (
            ($serviceIds === [] && !$hasOtherNote)
            || count($serviceIds) > 20
            || array_filter($serviceIds, static fn (int $id): bool => $id < 1) !== []
        ) {
            throw new \InvalidArgumentException('Vui lòng chọn ít nhất một dịch vụ hoặc nhập mô tả cho Dịch vụ khác.');
        }

        $existing = $this->pdo->prepare(
            'SELECT id FROM appointments
             WHERE user_id = :user_id AND appointment_code = :appointment_code
             LIMIT 1'
        );
        $existing->execute([
            'user_id' => $customerId,
            'appointment_code' => $appointmentCode,
        ]);
        $existingId = $existing->fetchColumn();
        if ($existingId !== false) {
            return (int) $existingId;
        }

        $this->pdo->beginTransaction();
        try {
            $timezone = new DateTimeZone(self::BOOKING_TIMEZONE);
            $requestedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
            if ($requestedDate === false) {
                throw new \InvalidArgumentException('Ngày đặt lịch không hợp lệ.');
            }

            $scheduleModel = new GarageSchedule($this->pdo);
            $schedule = $scheduleModel->lockWeekday((int) $requestedDate->format('N'));

            $existing->execute([
                'user_id' => $customerId,
                'appointment_code' => $appointmentCode,
            ]);
            $existingId = $existing->fetchColumn();
            if ($existingId !== false) {
                $this->pdo->commit();

                return (int) $existingId;
            }

            if ($schedule === null || (int) $schedule['is_open'] !== 1) {
                throw new \InvalidArgumentException('Gara không nhận lịch vào ngày đã chọn.');
            }
            if ($scheduleModel->isClosedDate($date)) {
                throw new \InvalidArgumentException('Gara nghỉ vào ngày đã chọn.');
            }
            if (!$this->isWithinSchedule($time, $schedule)) {
                throw new \InvalidArgumentException('Khung giờ đã chọn không nằm trong giờ hoạt động của gara.');
            }

            $capacity = $this->bookingCapacity($date, $time);
            if ($capacity['daily'] >= (int) $schedule['daily_capacity']) {
                throw new \InvalidArgumentException(
                    'Gara đã đủ ' . (int) $schedule['daily_capacity'] . ' lịch trong ngày. Vui lòng chọn ngày khác.'
                );
            }
            if ($capacity['slot'] >= (int) $schedule['slot_capacity']) {
                throw new \InvalidArgumentException('Khung giờ đã đủ chỗ. Vui lòng chọn khung giờ khác.');
            }

            $vehicle = $this->pdo->prepare(
                'SELECT id FROM vehicles WHERE id = :vehicle_id AND user_id = :user_id LIMIT 1 FOR UPDATE'
            );
            $vehicle->execute(['vehicle_id' => $vehicleId, 'user_id' => $customerId]);
            if ($vehicle->fetchColumn() === false) {
                throw new \InvalidArgumentException('Xe không thuộc tài khoản hoặc không còn khả dụng.');
            }

            $services = $this->activeServicesForUpdate($serviceIds);
            if (count($services) !== count($serviceIds)) {
                throw new \InvalidArgumentException('Một hoặc nhiều dịch vụ đã ngừng hoạt động. Vui lòng tải lại.');
            }

            try {
                $insert = $this->pdo->prepare(
                    "INSERT INTO appointments
                        (user_id, vehicle_id, appointment_code, appointment_type,
                         appointment_date, appointment_time, note, status)
                     VALUES
                        (:user_id, :vehicle_id, :appointment_code, :appointment_type,
                         :appointment_date, :appointment_time, :note, 'pending')"
                );
                $insert->execute([
                    'user_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'appointment_code' => $appointmentCode,
                    'appointment_type' => 'onsite',
                    'appointment_date' => $date,
                    'appointment_time' => $time,
                    'note' => $note,
                ]);
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }

                $this->pdo->rollBack();
                $existingId = $this->findBySubmissionCode($customerId, $appointmentCode);
                if ($existingId !== null) {
                    return $existingId;
                }

                throw $exception;
            }

            $appointmentId = (int) $this->pdo->lastInsertId();
            if ($services !== []) {
                $detail = $this->pdo->prepare(
                    'INSERT INTO appointment_details
                        (appointment_id, service_id, service_name, price, quantity)
                     VALUES (:appointment_id, :service_id, :service_name, :price, 1)'
                );
                foreach ($services as $service) {
                    $detail->execute([
                        'appointment_id' => $appointmentId,
                        'service_id' => $service['id'],
                        'service_name' => $service['name'],
                        'price' => $service['price'],
                    ]);
                }
            }

            $this->pdo->commit();

            return $appointmentId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function historyForCustomer(int $customerId, ?string $status = null): array
    {
        $conditions = ['a.user_id = :user_id'];
        $parameters = ['user_id' => $customerId];
        if ($status === 'cancellation_requested') {
            $conditions[] = "a.cancellation_status = 'requested' AND a.status IN ('pending', 'confirmed')";
        } elseif ($status !== null) {
            $conditions[] = 'a.status = :status';
            $parameters['status'] = $status;
        }

        $statement = $this->pdo->prepare(
            'SELECT a.id, a.appointment_code, a.appointment_type, a.appointment_date,
                   a.appointment_time, a.note, a.status, a.created_at,
                   a.cancellation_status, a.cancellation_reason,
                   a.cancellation_requested_at, a.cancellation_decided_at,
                   CASE WHEN a.status = \'rejected\' THEN a.admin_note ELSE NULL END AS rejection_reason,
                    v.model, v.license_plate, b.name AS brand_name,
                   t.id AS maintenance_ticket_id, t.status AS maintenance_ticket_status,
                   inv.status AS invoice_status, inv.total_amount AS invoice_total,
                   r.rating AS review_rating,
                    COALESCE(details.service_count, 0) AS service_count,
                    COALESCE(details.reference_total, 0) AS reference_total
             FROM appointments AS a
             INNER JOIN vehicles AS v ON v.id = a.vehicle_id AND v.user_id = a.user_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             LEFT JOIN maintenance_tickets AS t ON t.appointment_id = a.id
             LEFT JOIN invoices AS inv ON inv.ticket_id = t.id
             LEFT JOIN reviews AS r ON r.ticket_id = t.id
             LEFT JOIN (
                 SELECT appointment_id, COUNT(*) AS service_count,
                        SUM(price * quantity) AS reference_total
                 FROM appointment_details
                 GROUP BY appointment_id
             ) AS details ON details.appointment_id = a.id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY a.created_at DESC, a.id DESC'
        );
        $statement->execute($parameters);
        $appointments = $statement->fetchAll();
        if ($appointments === []) {
            return [];
        }

        $serviceStatement = $this->pdo->prepare(
            'SELECT d.appointment_id, d.service_name
             FROM appointment_details AS d
             INNER JOIN appointments AS a ON a.id = d.appointment_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY d.appointment_id, d.id'
        );
        $serviceStatement->execute($parameters);
        $serviceNames = [];
        foreach ($serviceStatement->fetchAll() as $service) {
            $serviceNames[(int) $service['appointment_id']][] = $service['service_name'];
        }
        foreach ($appointments as &$appointment) {
            $appointment['service_names'] = implode(', ', $serviceNames[(int) $appointment['id']] ?? []);
        }
        unset($appointment);

        return $appointments;
    }

    /**
     * @return list<int>
     */
    public function confirmedAppointmentIdsForCustomer(int $customerId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT id
             FROM appointments
             WHERE user_id = :user_id AND status = 'confirmed'
             ORDER BY updated_at DESC, id DESC"
        );
        $statement->execute(['user_id' => $customerId]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * @return array<int, string>
     */
    public function appointmentStatusesForCustomer(int $customerId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, status FROM appointments WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $customerId]);

        $map = [];
        foreach ($statement->fetchAll() as $row) {
            $map[(int) $row['id']] = (string) $row['status'];
        }

        return $map;
    }

    /**
     * @return list<array{id: int, appointment_id: int, title: string, content: string, created_at: string}>
     */
    public function unreadStatusNotificationsForCustomer(int $customerId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT id, title, content, type, created_at
             FROM notifications
             WHERE user_id = :user_id
               AND is_read = 0
               AND type LIKE 'appointment_status:%'
             ORDER BY created_at DESC, id DESC
             LIMIT 5"
        );
        $statement->execute(['user_id' => $customerId]);

        $items = [];
        foreach ($statement->fetchAll() as $row) {
            $parts = explode(':', (string) $row['type']);
            $appointmentId = isset($parts[1]) ? (int) $parts[1] : 0;
            if ($appointmentId < 1) {
                continue;
            }
            $items[] = [
                'id' => (int) $row['id'],
                'appointment_id' => $appointmentId,
                'title' => (string) $row['title'],
                'content' => (string) $row['content'],
                'created_at' => (string) $row['created_at'],
            ];
        }

        return $items;
    }

    public function markAppointmentNotificationsRead(int $appointmentId, int $customerId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE notifications
             SET is_read = 1
             WHERE user_id = :user_id
               AND is_read = 0
               AND type LIKE :type_prefix'
        );
        $statement->execute([
            'user_id' => $customerId,
            'type_prefix' => 'appointment_status:' . $appointmentId . ':%',
        ]);
    }

    private function createStatusNotification(
        int $appointmentId,
        int $customerId,
        string $appointmentCode,
        string $status
    ): void {
        $messages = [
            'confirmed' => [
                'title' => 'Lịch hẹn ' . $appointmentCode . ' đã được gara xác nhận',
                'content' => 'Lịch hẹn ' . $appointmentCode . ' của bạn đã được gara xác nhận. Vui lòng đưa xe đến đúng thời gian đã đặt.',
            ],
            'checked_in' => [
                'title' => 'Xe của lịch hẹn ' . $appointmentCode . ' đã được tiếp nhận',
                'content' => 'Gara đã tiếp nhận xe cho lịch hẹn ' . $appointmentCode . ' và đang tiến hành kiểm tra.',
            ],
            'rejected' => [
                'title' => 'Lịch hẹn ' . $appointmentCode . ' không thể tiếp nhận',
                'content' => 'Lịch hẹn ' . $appointmentCode . ' đã bị từ chối. Vui lòng xem chi tiết lý do trong mục Lịch hẹn.',
            ],
        ];
        if (!isset($messages[$status])) {
            return;
        }

        $type = 'appointment_status:' . $appointmentId . ':' . $status;
        $exists = $this->pdo->prepare(
            'SELECT 1 FROM notifications WHERE user_id = :user_id AND type = :type AND is_read = 0 LIMIT 1'
        );
        $exists->execute(['user_id' => $customerId, 'type' => $type]);
        if ($exists->fetchColumn() !== false) {
            return;
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO notifications (user_id, title, content, type, is_read)
             VALUES (:user_id, :title, :content, :type, 0)'
        );
        $insert->execute([
            'user_id' => $customerId,
            'title' => $messages[$status]['title'],
            'content' => $messages[$status]['content'],
            'type' => $type,
        ]);
    }

    /**
     * Khách hàng gửi trạng thái muốn hủy lịch hoặc hủy lịch ngay (khi chưa tiếp nhận).
     *
     * @param string $mode 'request' (Muốn hủy lịch) | 'immediate' (Hủy luôn)
     * @throws \InvalidArgumentException khi không thể hủy ở trạng thái hiện tại
     */
    public function requestCancellationByCustomer(
        int $appointmentId,
        int $customerId,
        ?string $reason,
        string $mode = 'request'
    ): bool {
        if ($appointmentId < 1 || $customerId < 1) {
            throw new \InvalidArgumentException('Thông tin lịch hẹn không hợp lệ.');
        }
        if (!in_array($mode, ['request', 'immediate'], true)) {
            throw new \InvalidArgumentException('Thao tác hủy lịch không hợp lệ.');
        }

        if ($reason !== null && trim($reason) !== '' && preg_match('/\A.{1,500}\z/us', $reason) !== 1) {
            throw new \InvalidArgumentException('Lý do hủy không được vượt quá 500 ký tự.');
        }

        $cleanReason = ($reason !== null && trim($reason) !== '') ? trim($reason) : null;
        if ($cleanReason === null) {
            throw new \InvalidArgumentException('Vui lòng nhập lý do hủy lịch.');
        }

        $this->pdo->beginTransaction();
        try {
            $select = $this->pdo->prepare(
                'SELECT status, user_id, cancellation_status, cancellation_reason
                 FROM appointments WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $select->execute(['id' => $appointmentId]);
            $row = $select->fetch(\PDO::FETCH_ASSOC);

            if ($row === false || (int) $row['user_id'] !== $customerId) {
                $this->pdo->rollBack();

                return false;
            }

            if (!in_array($row['status'], ['pending', 'confirmed'], true)) {
                $this->pdo->rollBack();
                throw new \InvalidArgumentException('Không thể hủy khi lịch đã tiếp nhận tại gara hoặc đã kết thúc.');
            }
            if ($row['cancellation_status'] === 'approved') {
                $this->pdo->rollBack();
                throw new \InvalidArgumentException('Lịch hẹn này đã được hủy.');
            }

            if ($mode === 'immediate') {
                $ticketCheck = $this->pdo->prepare(
                    'SELECT 1 FROM maintenance_tickets WHERE appointment_id = :appointment_id LIMIT 1'
                );
                $ticketCheck->execute(['appointment_id' => $appointmentId]);
                if ($ticketCheck->fetchColumn() !== false) {
                    $this->pdo->rollBack();
                    throw new \InvalidArgumentException('Lịch hẹn đã có phiếu sửa chữa nên không thể hủy trực tiếp; vui lòng gửi yêu cầu hủy để Admin xử lý.');
                }

                $finalReason = $cleanReason ?? (is_string($row['cancellation_reason']) && trim($row['cancellation_reason']) !== '' ? trim($row['cancellation_reason']) : null);
                $update = $this->pdo->prepare(
                    "UPDATE appointments
                     SET status = 'cancelled',
                         cancellation_status = 'approved',
                         cancellation_reason = :reason,
                         cancellation_requested_at = COALESCE(cancellation_requested_at, CURRENT_TIMESTAMP),
                         cancellation_decided_by = NULL,
                         cancellation_decided_at = CURRENT_TIMESTAMP
                     WHERE id = :id AND user_id = :user_id
                       AND status IN ('pending', 'confirmed')"
                );
                $update->execute([
                    'reason'  => $finalReason,
                    'id'      => $appointmentId,
                    'user_id' => $customerId,
                ]);

                if ($update->rowCount() !== 1) {
                    $this->pdo->rollBack();

                    return false;
                }

                $this->recordCancellationEvent(
                    $appointmentId,
                    $customerId,
                    'approved',
                    $finalReason
                );
                $this->pdo->commit();

                return true;
            }

            if ($row['cancellation_status'] === 'requested') {
                $this->pdo->rollBack();
                throw new \InvalidArgumentException('Lịch hẹn đang ở trạng thái Muốn hủy lịch.');
            }

            $update = $this->pdo->prepare(
                "UPDATE appointments
                 SET cancellation_status = 'requested',
                     cancellation_reason = :reason,
                     cancellation_requested_at = CURRENT_TIMESTAMP,
                     cancellation_decided_by = NULL,
                     cancellation_decided_at = NULL
                 WHERE id = :id AND user_id = :user_id
                   AND status IN ('pending', 'confirmed')
                   AND cancellation_status IN ('none', 'rejected')"
            );
            $update->execute([
                'reason'  => $cleanReason,
                'id'      => $appointmentId,
                'user_id' => $customerId,
            ]);

            if ($update->rowCount() !== 1) {
                $this->pdo->rollBack();

                return false;
            }

            $this->recordCancellationEvent(
                $appointmentId,
                $customerId,
                'requested',
                $cleanReason
            );
            $this->pdo->commit();

            return true;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Khách hàng rút lại trạng thái muốn hủy lịch để giữ lịch hẹn ban đầu.
     */
    public function withdrawCancellationByCustomer(int $appointmentId, int $customerId): bool
    {
        if ($appointmentId < 1 || $customerId < 1) {
            throw new \InvalidArgumentException('Thông tin lịch hẹn không hợp lệ.');
        }

        $this->pdo->beginTransaction();
        try {
            $select = $this->pdo->prepare(
                'SELECT status, user_id, cancellation_status
                 FROM appointments WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $select->execute(['id' => $appointmentId]);
            $row = $select->fetch(\PDO::FETCH_ASSOC);

            if ($row === false || (int) $row['user_id'] !== $customerId) {
                $this->pdo->rollBack();

                return false;
            }

            if ($row['cancellation_status'] !== 'requested' || !in_array($row['status'], ['pending', 'confirmed'], true)) {
                $this->pdo->rollBack();
                throw new \InvalidArgumentException('Lịch hẹn không ở trạng thái Muốn hủy lịch để hoàn tác.');
            }

            $update = $this->pdo->prepare(
                "UPDATE appointments
                 SET cancellation_status = 'none',
                     cancellation_reason = NULL,
                     cancellation_requested_at = NULL,
                     cancellation_decided_by = NULL,
                     cancellation_decided_at = NULL
                 WHERE id = :id AND user_id = :user_id AND cancellation_status = 'requested'"
            );
            $update->execute(['id' => $appointmentId, 'user_id' => $customerId]);

            if ($update->rowCount() !== 1) {
                $this->pdo->rollBack();

                return false;
            }

            $this->pdo->commit();

            return true;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function decideCancellationByAdmin(int $appointmentId, int $adminId, string $decision): bool
    {
        if (
            $appointmentId < 1
            || $adminId < 1
            || !in_array($decision, ['approved', 'rejected'], true)
        ) {
            throw new InvalidArgumentException('Quyết định hủy lịch không hợp lệ.');
        }

        $this->pdo->beginTransaction();
        try {
            $select = $this->pdo->prepare(
                'SELECT status, cancellation_status
                 FROM appointments WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $select->execute(['id' => $appointmentId]);
            $row = $select->fetch(PDO::FETCH_ASSOC);
            if ($row === false) {
                $this->pdo->rollBack();

                return false;
            }
            if (
                $row['cancellation_status'] !== 'requested'
                || !in_array($row['status'], ['pending', 'confirmed'], true)
            ) {
                throw new InvalidArgumentException('Yêu cầu hủy đã được xử lý hoặc lịch không còn đủ điều kiện.');
            }

            if ($decision === 'approved') {
                $update = $this->pdo->prepare(
                    "UPDATE appointments
                     SET status = 'cancelled',
                         cancellation_status = 'approved',
                         cancellation_decided_by = :admin_id,
                         cancellation_decided_at = CURRENT_TIMESTAMP
                     WHERE id = :id AND cancellation_status = 'requested'"
                );
            } else {
                $update = $this->pdo->prepare(
                    "UPDATE appointments
                     SET cancellation_status = 'rejected',
                         cancellation_decided_by = :admin_id,
                         cancellation_decided_at = CURRENT_TIMESTAMP
                     WHERE id = :id AND cancellation_status = 'requested'"
                );
            }
            $update->execute(['admin_id' => $adminId, 'id' => $appointmentId]);
            if ($update->rowCount() !== 1) {
                throw new InvalidArgumentException('Yêu cầu hủy vừa được xử lý bởi một quản trị viên khác.');
            }
            $this->recordCancellationEvent(
                $appointmentId,
                $adminId,
                $decision,
                null
            );
            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForCustomer(int $appointmentId, int $customerId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT a.id, a.user_id, a.vehicle_id, a.appointment_code, a.appointment_type,
                   a.appointment_date, a.appointment_time, a.note, a.admin_note,
                   CASE WHEN a.status = 'rejected' THEN a.admin_note ELSE NULL END AS rejection_reason,
                   a.status, a.created_at, a.cancellation_status, a.cancellation_reason,
                   a.cancellation_requested_at, a.cancellation_decided_at,
                   v.brand_id, b.name AS brand_name,
                   v.model, v.license_plate, v.manufacture_year,
                   t.id AS maintenance_ticket_id, t.status AS maintenance_ticket_status
             FROM appointments AS a
             INNER JOIN vehicles AS v ON v.id = a.vehicle_id AND v.user_id = a.user_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             LEFT JOIN maintenance_tickets AS t ON t.appointment_id = a.id
             WHERE a.id = :appointment_id AND a.user_id = :user_id
             LIMIT 1"
        );
        $statement->execute(['appointment_id' => $appointmentId, 'user_id' => $customerId]);
        $appointment = $statement->fetch();

        return $appointment === false ? null : $appointment;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function details(int $appointmentId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT service_name, price, quantity
            FROM appointment_details
            WHERE appointment_id = :appointment_id
            ORDER BY id'
        );
        $statement->execute(['appointment_id' => $appointmentId]);

        return $statement->fetchAll();
    }

    /**
     * @return list<array{action: string, reason: string|null, actor_name: string|null, created_at: string}>
     */
    public function cancellationHistory(int $appointmentId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT e.action, e.reason, u.full_name AS actor_name, e.created_at
             FROM appointment_cancellation_events AS e
             LEFT JOIN users AS u ON u.id = e.actor_id
             WHERE e.appointment_id = :appointment_id
             ORDER BY e.id'
        );
        $statement->execute(['appointment_id' => $appointmentId]);

        return $statement->fetchAll();
    }

    private function recordCancellationEvent(
        int $appointmentId,
        int $actorId,
        string $action,
        ?string $reason
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO appointment_cancellation_events
                (appointment_id, actor_id, action, reason)
             VALUES (:appointment_id, :actor_id, :action, :reason)'
        );
        $statement->execute([
            'appointment_id' => $appointmentId,
            'actor_id' => $actorId,
            'action' => $action,
            'reason' => $reason,
        ]);
    }

    /**
     * @param list<int> $serviceIds
     * @return list<array{id: int, name: string, price: string}>
     */
    private function activeServicesForUpdate(array $serviceIds): array
    {
        if ($serviceIds === []) {
            return [];
        }

        $placeholders = [];
        $parameters = [];
        foreach ($serviceIds as $index => $serviceId) {
            $placeholder = 'service_id_' . $index;
            $placeholders[] = ':' . $placeholder;
            $parameters[$placeholder] = $serviceId;
        }

        $statement = $this->pdo->prepare(
            "SELECT s.id, s.name, s.price
            FROM services AS s
            INNER JOIN service_categories AS c ON c.id = s.category_id AND c.status = 1
            WHERE s.status = 'active' AND s.id IN (" . implode(', ', $placeholders) . ')
            ORDER BY s.id FOR UPDATE'
        );
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    private function findBySubmissionCode(int $customerId, string $appointmentCode): ?int
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM appointments
            WHERE user_id = :user_id AND appointment_code = :appointment_code
            LIMIT 1'
        );
        $statement->execute([
            'user_id' => $customerId,
            'appointment_code' => $appointmentCode,
        ]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    private function isFutureDateTime(string $date, string $time): bool
    {
        if (
            !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date)
            || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $time)
        ) {
            return false;
        }

        $timezone = new DateTimeZone(self::BOOKING_TIMEZONE);
        $requested = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time, $timezone);
        $errors = DateTimeImmutable::getLastErrors();

        return $requested !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $requested->format('Y-m-d H:i') === $date . ' ' . $time
            && $requested > new DateTimeImmutable('now', $timezone);
    }

    /**
     * @param array<string, mixed> $schedule
     */
    private function isWithinSchedule(string $time, array $schedule): bool
    {
        if (!preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $time)) {
            return false;
        }

        [$hours, $minutes] = array_map('intval', explode(':', $time));
        $minutesOfDay = $hours * 60 + $minutes;
        $openingMinutes = $this->minutesFromTime((string) $schedule['opens_at']);
        $closingMinutes = $this->minutesFromTime((string) $schedule['closes_at']);
        $interval = (int) $schedule['slot_interval_minutes'];

        return $minutesOfDay >= $openingMinutes
            && $minutesOfDay <= $closingMinutes
            && ($minutesOfDay - $openingMinutes) % $interval === 0;
    }

    /**
     * @return array{daily: int, slot: int}
     */
    private function bookingCapacity(string $date, string $time): array
    {
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*) AS daily_count,
                    SUM(CASE WHEN appointment_time = :appointment_time THEN 1 ELSE 0 END) AS slot_count
             FROM appointments
             WHERE appointment_date = :appointment_date
               AND status IN ('pending', 'confirmed', 'checked_in')"
        );
        $statement->execute([
            'appointment_time' => $time,
            'appointment_date' => $date,
        ]);
        $counts = $statement->fetch();

        return [
            'daily' => (int) ($counts['daily_count'] ?? 0),
            'slot' => (int) ($counts['slot_count'] ?? 0),
        ];
    }

    private function minutesFromTime(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', substr($time, 0, 5)));

        return $hours * 60 + $minutes;
    }
}
