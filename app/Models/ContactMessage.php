<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class ContactMessage
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(string $fullName, string $email, string $phone, string $subject, string $message): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO contact_messages (full_name, email, phone, subject, message)
             VALUES (:full_name, :email, :phone, :subject, :message)'
        );
        $statement->execute([
            ':full_name' => $fullName,
            ':email' => $email,
            ':phone' => $phone,
            ':subject' => $subject,
            ':message' => $message,
        ]);
    }

    /**
     * @return array{items:list<array<string,mixed>>,total:int}
     */
    public function page(string $keyword = '', string $status = '', int $page = 1, int $perPage = 20): array
    {
        $where = ['1=1'];
        $params = [];
        if (in_array($status, ['new', 'read', 'closed'], true)) {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }
        $keyword = trim($keyword);
        if ($keyword !== '') {
            $where[] = '(full_name LIKE :keyword OR email LIKE :keyword OR phone LIKE :keyword OR subject LIKE :keyword)';
            $params['keyword'] = '%' . $keyword . '%';
        }
        $whereSql = ' WHERE ' . implode(' AND ', $where);

        $count = $this->pdo->prepare('SELECT COUNT(*) FROM contact_messages' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $stmt = $this->pdo->prepare(
            'SELECT id, full_name, email, phone, subject, message, status, created_at
             FROM contact_messages' . $whereSql
             . ' ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
        );
        $stmt->execute($params);

        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }

    public function updateStatus(int $id, string $status): bool
    {
        if ($id < 1 || !in_array($status, ['new', 'read', 'closed'], true)) {
            return false;
        }
        $exists = $this->pdo->prepare('SELECT 1 FROM contact_messages WHERE id = :id');
        $exists->execute(['id' => $id]);
        if ($exists->fetchColumn() === false) {
            return false;
        }
        $stmt = $this->pdo->prepare('UPDATE contact_messages SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $id]);

        return true;
    }
}
