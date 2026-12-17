<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use PDO;
use PDOException;
use Throwable;

final class PaymentMethod
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<array{id: int, card_brand: string, last_four: string, status: string, created_at: string|null}>
     */
    public function listActiveForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT id, card_brand, last_four, status, created_at
             FROM payment_methods
             WHERE user_id = :user_id AND status = 'active'
             ORDER BY created_at DESC, id DESC"
        );
        $statement->execute(['user_id' => $userId]);

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'card_brand' => (string) $row['card_brand'],
                'last_four' => (string) $row['last_four'],
                'status' => (string) $row['status'],
                'created_at' => $row['created_at'] !== null ? (string) $row['created_at'] : null,
            ],
            $statement->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /**
     * @return array{id: int, card_brand: string, last_four: string, status: string}|null
     */
    public function findForUser(int $id, int $userId, bool $activeOnly = true): ?array
    {
        $sql = 'SELECT id, card_brand, last_four, status FROM payment_methods'
            . ' WHERE id = :id AND user_id = :user_id';
        if ($activeOnly) {
            $sql .= " AND status = 'active'";
        }
        $sql .= ' LIMIT 1';

        $statement = $this->pdo->prepare($sql);
        $statement->execute(['id' => $id, 'user_id' => $userId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : [
                'id' => (int) $row['id'],
                'card_brand' => (string) $row['card_brand'],
                'last_four' => (string) $row['last_four'],
                'status' => (string) $row['status'],
            ];
    }

    /**
     * @return array{id: int, card_brand: string, last_four: string, status: string, request_identity: string|null}|null
     */
    public function findByIdempotencyKey(int $userId, string $idempotencyKey): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, card_brand, last_four, status, request_identity
             FROM payment_methods
             WHERE user_id = :user_id AND idempotency_key = :idempotency_key
             LIMIT 1'
        );
        $statement->execute(['user_id' => $userId, 'idempotency_key' => $idempotencyKey]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? null
            : [
                'id' => (int) $row['id'],
                'card_brand' => (string) $row['card_brand'],
                'last_four' => (string) $row['last_four'],
                'status' => (string) $row['status'],
                'request_identity' => $row['request_identity'] !== null
                    ? (string) $row['request_identity']
                    : null,
            ];
    }

    /**
     * @return array{id: int, card_brand: string, last_four: string, status: string}
     */
    public function createForUser(
        int $userId,
        string $brand,
        string $lastFour,
        string $idempotencyKey,
        string $requestIdentity
    ): array {
        if ($userId < 1 || !in_array($brand, ['Visa', 'Mastercard', 'American Express', 'Discover'], true)) {
            throw new InvalidArgumentException('Thông tin phương thức Demo không hợp lệ.');
        }
        if (!preg_match('/\A[0-9]{4}\z/', $lastFour)
            || !preg_match('/\A[a-f0-9]{64}\z/', $idempotencyKey)
            || !preg_match('/\A[a-f0-9]{64}\z/', $requestIdentity)) {
            throw new InvalidArgumentException('Yêu cầu lưu phương thức Demo không hợp lệ.');
        }

        $statement = $this->pdo->prepare(
            'SELECT id, card_brand, last_four, status, request_identity
             FROM payment_methods
             WHERE user_id = :user_id AND idempotency_key = :idempotency_key
             LIMIT 1'
        );
        $statement->execute(['user_id' => $userId, 'idempotency_key' => $idempotencyKey]);
        $existing = $statement->fetch(PDO::FETCH_ASSOC);
        if ($existing !== false) {
            return $this->existingResult($existing, $brand, $lastFour, $requestIdentity);
        }

        try {
            $this->pdo->beginTransaction();
            $statement = $this->pdo->prepare(
                "INSERT INTO payment_methods
                    (user_id, provider, provider_token, card_brand, last_four, status,
                     idempotency_key, request_identity)
                 VALUES
                    (:user_id, 'demo', :provider_token, :card_brand, :last_four, 'active',
                     :idempotency_key, :request_identity)"
            );
            $statement->execute([
                'user_id' => $userId,
                'provider_token' => bin2hex(random_bytes(32)),
                'card_brand' => $brand,
                'last_four' => $lastFour,
                'idempotency_key' => $idempotencyKey,
                'request_identity' => $requestIdentity,
            ]);
            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            return [
                'id' => $id,
                'card_brand' => $brand,
                'last_four' => $lastFour,
                'status' => 'active',
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1062) {
                $existing = $this->findByIdempotencyKey($userId, $idempotencyKey);
                if ($existing !== null) {
                    return $this->existingResult($existing, $brand, $lastFour, $requestIdentity);
                }
            }

            throw $exception;
        }
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE payment_methods
             SET status = 'deleted'
             WHERE id = :id AND user_id = :user_id AND status = 'active'"
        );
        $statement->execute(['id' => $id, 'user_id' => $userId]);
        if ($statement->rowCount() > 0) {
            return true;
        }

        return $this->findForUser($id, $userId, false) !== null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{id: int, card_brand: string, last_four: string, status: string}
     */
    private function existingResult(
        array $row,
        string $brand,
        string $lastFour,
        string $requestIdentity
    ): array {
        if (!hash_equals((string) $row['card_brand'], $brand)
            || !hash_equals((string) $row['last_four'], $lastFour)
            || !is_string($row['request_identity'] ?? null)
            || !hash_equals($row['request_identity'], $requestIdentity)) {
            throw new InvalidArgumentException('Khóa yêu cầu lưu thẻ đã được dùng cho dữ liệu khác.');
        }

        return [
            'id' => (int) $row['id'],
            'card_brand' => (string) $row['card_brand'],
            'last_four' => (string) $row['last_four'],
            'status' => (string) $row['status'],
        ];
    }
}
