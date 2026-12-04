<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use PDOException;

final class Faq
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array{id: int, question: string, answer: string, category: string|null, sort_order: int, status: int}> */
    public function listActive(?string $category = null): array
    {
        $sql = 'SELECT id, question, answer, category, sort_order, status
                 FROM faqs
                 WHERE status = 1';
        $parameters = [];

        if ($category !== null && $category !== '') {
            $sql .= ' AND category = :category';
            $parameters[':category'] = $category;
        }

        $sql .= ' ORDER BY sort_order ASC, id ASC';

        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($parameters);

            return $statement->fetchAll();
        } catch (PDOException $exception) {
            if ($this->isMissingTable($exception)) {
                return [];
            }
            throw $exception;
        }
    }

    /** @return list<array{id: int, question: string, answer: string, category: string|null, sort_order: int, status: int}> */
    public function listAll(): array
    {
        try {
            $statement = $this->pdo->query(
                'SELECT id, question, answer, category, sort_order, status
                 FROM faqs
                 ORDER BY category IS NULL, category, sort_order ASC, id ASC'
            );

            return $statement->fetchAll();
        } catch (PDOException $exception) {
            if ($this->isMissingTable($exception)) {
                return [];
            }
            throw $exception;
        }
    }

    /** @return list<string> */
    public function listCategories(): array
    {
        try {
            $statement = $this->pdo->query(
                'SELECT DISTINCT category FROM faqs WHERE category IS NOT NULL AND category <> \'\' ORDER BY category ASC'
            );

            return array_map(
                static fn (array $row): string => (string) $row['category'],
                $statement->fetchAll()
            );
        } catch (PDOException $exception) {
            if ($this->isMissingTable($exception)) {
                return [];
            }
            throw $exception;
        }
    }

    /** @return array{id: int, question: string, answer: string, category: string|null, sort_order: int, status: int}|null */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, question, answer, category, sort_order, status
             FROM faqs
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute([':id' => $id]);

        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function save(?int $id, string $question, string $answer, ?string $category, int $sortOrder, int $status): void
    {
        if ($id === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO faqs (question, answer, category, sort_order, status)
                 VALUES (:question, :answer, :category, :sort_order, :status)'
            );
            $statement->execute([
                ':question' => $question,
                ':answer' => $answer,
                ':category' => $category,
                ':sort_order' => $sortOrder,
                ':status' => $status,
            ]);

            return;
        }

        $statement = $this->pdo->prepare(
            'UPDATE faqs
             SET question = :question, answer = :answer, category = :category, sort_order = :sort_order, status = :status
             WHERE id = :id'
        );
        $statement->execute([
            ':id' => $id,
            ':question' => $question,
            ':answer' => $answer,
            ':category' => $category,
            ':sort_order' => $sortOrder,
            ':status' => $status,
        ]);
        if ($statement->rowCount() === 0 && !$this->exists($id)) {
            throw new \InvalidArgumentException('Không tìm thấy câu hỏi cần cập nhật.');
        }
    }

    public function delete(int $id): void
    {
        $this->pdo->beginTransaction();
        try {
            $check = $this->pdo->prepare('SELECT id FROM faqs WHERE id = :id LIMIT 1');
            $check->execute([':id' => $id]);
            if ($check->fetchColumn() === false) {
                throw new \InvalidArgumentException('Không tìm thấy câu hỏi cần xóa.');
            }

            $this->pdo->prepare('DELETE FROM faqs WHERE id = :id')->execute([':id' => $id]);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function toggleStatus(int $id): ?int
    {
        $statement = $this->pdo->prepare('SELECT status FROM faqs WHERE id = :id LIMIT 1');
        $statement->execute([':id' => $id]);
        $current = $statement->fetchColumn();
        if ($current === false) {
            return null;
        }

        $next = (int) $current === 1 ? 0 : 1;
        $update = $this->pdo->prepare('UPDATE faqs SET status = :status WHERE id = :id');
        $update->execute([':status' => $next, ':id' => $id]);

        return $next;
    }

    private function exists(int $id): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM faqs WHERE id = :id');
        $statement->execute([':id' => $id]);

        return $statement->fetchColumn() !== false;
    }

    private function isMissingTable(PDOException $exception): bool
    {
        return $exception->getCode() === '42S02'
            || str_contains($exception->getMessage(), '42S02');
    }
}
