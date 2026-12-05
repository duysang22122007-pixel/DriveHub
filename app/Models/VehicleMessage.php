<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use Throwable;

final class VehicleMessage
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forCustomerVehicle(int $vehicleId, int $customerId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT m.id, m.vehicle_id, m.sender_id, m.message, m.is_read, m.read_at, m.created_at,
                    sender.full_name AS sender_name, sender.role AS sender_role
             FROM vehicle_messages AS m
             INNER JOIN vehicles AS v ON v.id = m.vehicle_id
             INNER JOIN users AS sender ON sender.id = m.sender_id
             WHERE m.vehicle_id = :vehicle_id
               AND v.user_id = :customer_id
               AND (
                    sender.role = 'admin'
                    OR (sender.role = 'customer' AND sender.id = v.user_id)
               )
             ORDER BY m.created_at ASC, m.id ASC"
        );
        $statement->execute(['vehicle_id' => $vehicleId, 'customer_id' => $customerId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forAdminVehicle(int $vehicleId, int $customerId, int $adminId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT m.id, m.vehicle_id, m.sender_id, m.message, m.is_read, m.read_at, m.created_at,
                    sender.full_name AS sender_name, sender.role AS sender_role
             FROM vehicle_messages AS m
             INNER JOIN vehicles AS v ON v.id = m.vehicle_id
             INNER JOIN users AS sender ON sender.id = m.sender_id
             WHERE m.vehicle_id = :vehicle_id
               AND v.user_id = :customer_id
               AND (
                    sender.role = 'admin'
                    OR (sender.role = 'customer' AND sender.id = v.user_id)
               )
               AND EXISTS (
                    SELECT 1 FROM users AS admin
                    WHERE admin.id = :admin_id AND admin.role = 'admin'
               )
             ORDER BY m.created_at ASC, m.id ASC"
        );
        $statement->execute([
            'vehicle_id' => $vehicleId,
            'customer_id' => $customerId,
            'admin_id' => $adminId,
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int, int>
     */
    public function unreadCountsForCustomer(int $customerId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT m.vehicle_id, COUNT(*) AS unread_count
             FROM vehicle_messages AS m
             INNER JOIN vehicles AS v ON v.id = m.vehicle_id
             INNER JOIN users AS sender ON sender.id = m.sender_id AND sender.role = 'admin'
             WHERE v.user_id = :customer_id AND m.is_read = 0
             GROUP BY m.vehicle_id"
        );
        $statement->execute(['customer_id' => $customerId]);

        $counts = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[(int) $row['vehicle_id']] = (int) $row['unread_count'];
        }

        return $counts;
    }

    public function unreadCountForAdminVehicle(int $vehicleId, int $customerId, int $adminId): int
    {
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM vehicle_messages AS m
             INNER JOIN vehicles AS v ON v.id = m.vehicle_id
             INNER JOIN users AS sender
                ON sender.id = m.sender_id AND sender.role = 'customer' AND sender.id = v.user_id
             WHERE m.vehicle_id = :vehicle_id
               AND v.user_id = :customer_id
               AND m.is_read = 0
               AND EXISTS (
                    SELECT 1 FROM users AS admin
                    WHERE admin.id = :admin_id AND admin.role = 'admin'
               )"
        );
        $statement->execute([
            'vehicle_id' => $vehicleId,
            'customer_id' => $customerId,
            'admin_id' => $adminId,
        ]);

        return (int) $statement->fetchColumn();
    }

    public function markReadForCustomerVehicle(int $vehicleId, int $customerId): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE vehicle_messages AS m
             INNER JOIN vehicles AS v ON v.id = m.vehicle_id
             INNER JOIN users AS sender ON sender.id = m.sender_id AND sender.role = 'admin'
             SET m.is_read = 1, m.read_at = COALESCE(m.read_at, CURRENT_TIMESTAMP)
             WHERE m.vehicle_id = :vehicle_id AND v.user_id = :customer_id AND m.is_read = 0"
        );
        $statement->execute(['vehicle_id' => $vehicleId, 'customer_id' => $customerId]);

        $notifications = $this->pdo->prepare(
            'UPDATE notifications
             SET is_read = 1
             WHERE user_id = :customer_id
               AND type = :type
               AND is_read = 0
               AND EXISTS (
                    SELECT 1 FROM vehicles AS v
                    WHERE v.id = :vehicle_id AND v.user_id = :owner_id
               )'
        );
        $notifications->execute([
            'customer_id' => $customerId,
            'type' => 'vehicle_message:' . $vehicleId,
            'vehicle_id' => $vehicleId,
            'owner_id' => $customerId,
        ]);
    }

    public function markReadForAdminVehicle(int $vehicleId, int $customerId, int $adminId): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE vehicle_messages AS m
             INNER JOIN vehicles AS v ON v.id = m.vehicle_id
             INNER JOIN users AS sender
                ON sender.id = m.sender_id AND sender.role = 'customer' AND sender.id = v.user_id
             SET m.is_read = 1, m.read_at = COALESCE(m.read_at, CURRENT_TIMESTAMP)
             WHERE m.vehicle_id = :vehicle_id
               AND v.user_id = :customer_id
               AND m.is_read = 0
               AND EXISTS (
                    SELECT 1 FROM users AS admin
                    WHERE admin.id = :admin_id AND admin.role = 'admin'
               )"
        );
        $statement->execute([
            'vehicle_id' => $vehicleId,
            'customer_id' => $customerId,
            'admin_id' => $adminId,
        ]);

        $notifications = $this->pdo->prepare(
            "UPDATE notifications AS n
             INNER JOIN users AS recipient
                ON recipient.id = n.user_id AND recipient.role = 'admin' AND recipient.id = :admin_id
             SET n.is_read = 1
             WHERE n.type = :type
               AND n.is_read = 0
               AND EXISTS (
                    SELECT 1 FROM vehicles AS v
                    WHERE v.id = :vehicle_id AND v.user_id = :customer_id
               )"
        );
        $notifications->execute([
            'type' => 'vehicle_reply:' . $vehicleId,
            'admin_id' => $adminId,
            'vehicle_id' => $vehicleId,
            'customer_id' => $customerId,
        ]);
    }

    public function sendFromCustomer(int $vehicleId, int $customerId, string $message): bool
    {
        $this->pdo->beginTransaction();
        try {
            $insert = $this->pdo->prepare(
                "INSERT INTO vehicle_messages (vehicle_id, sender_id, message)
                 SELECT v.id, :sender_id, :message
                 FROM vehicles AS v
                 INNER JOIN users AS sender ON sender.id = :role_sender_id AND sender.role = 'customer'
                 WHERE v.id = :vehicle_id AND v.user_id = :customer_id"
            );
            $insert->execute([
                'sender_id' => $customerId,
                'role_sender_id' => $customerId,
                'message' => $message,
                'vehicle_id' => $vehicleId,
                'customer_id' => $customerId,
            ]);
            if ($insert->rowCount() !== 1) {
                $this->pdo->rollBack();

                return false;
            }

            $notification = $this->pdo->prepare(
                "INSERT INTO notifications (user_id, title, content, type, is_read)
                 SELECT admin.id, 'Phản hồi mới của khách hàng',
                        CONCAT('Có tin nhắn mới về xe ', v.license_plate, '.'),
                        :type, 0
                 FROM users AS admin
                 CROSS JOIN vehicles AS v
                 WHERE admin.role = 'admin' AND v.id = :vehicle_id AND v.user_id = :customer_id"
            );
            $notification->execute([
                'type' => 'vehicle_reply:' . $vehicleId,
                'vehicle_id' => $vehicleId,
                'customer_id' => $customerId,
            ]);

            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function sendFromAdmin(int $vehicleId, int $customerId, int $adminId, string $message): bool
    {
        $this->pdo->beginTransaction();
        try {
            $insert = $this->pdo->prepare(
                "INSERT INTO vehicle_messages (vehicle_id, sender_id, message)
                 SELECT v.id, :sender_id, :message
                 FROM vehicles AS v
                 INNER JOIN users AS customer ON customer.id = v.user_id AND customer.role = 'customer'
                 INNER JOIN users AS sender ON sender.id = :role_sender_id AND sender.role = 'admin'
                 WHERE v.id = :vehicle_id AND v.user_id = :customer_id"
            );
            $insert->execute([
                'sender_id' => $adminId,
                'role_sender_id' => $adminId,
                'message' => $message,
                'vehicle_id' => $vehicleId,
                'customer_id' => $customerId,
            ]);
            if ($insert->rowCount() !== 1) {
                $this->pdo->rollBack();

                return false;
            }

            $notification = $this->pdo->prepare(
                "INSERT INTO notifications (user_id, title, content, type, is_read)
                 SELECT customer.id, 'Gara đã phản hồi',
                        CONCAT('Có tin nhắn mới về xe ', v.license_plate, '.'),
                        :type, 0
                 FROM vehicles AS v
                 INNER JOIN users AS customer ON customer.id = v.user_id AND customer.role = 'customer'
                 WHERE v.id = :vehicle_id AND v.user_id = :customer_id"
            );
            $notification->execute([
                'type' => 'vehicle_message:' . $vehicleId,
                'vehicle_id' => $vehicleId,
                'customer_id' => $customerId,
            ]);

            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}
