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
}
