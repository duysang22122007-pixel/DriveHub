<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use PDO;
use Throwable;

final class Invoice
{
    private const MAX_VND_AMOUNT = 9999999999;

    public const STATUS_LABELS = [
        'unpaid' => 'Chưa thanh toán',
        'partial' => 'Thanh toán một phần',
        'paid' => 'Đã thanh toán',
        'cancelled' => 'Đã hủy',
    ];

    public const PAYMENT_METHOD_LABELS = [
        'cash' => 'Tiền mặt',
        'bank_transfer' => 'Chuyển khoản ngân hàng',
        'online' => 'Thanh toán trực tuyến',
    ];

    public const PAYMENT_STATUS_LABELS = [
        'pending' => 'Chờ xác nhận',
        'success' => 'Thành công',
        'failed' => 'Thất bại',
        'refunded' => 'Đã hoàn tiền',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByTicketId(int $ticketId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, ticket_id, invoice_code, subtotal, discount, total_amount, amount_paid,
                    status, created_at, updated_at
             FROM invoices
             WHERE ticket_id = :ticket_id
             LIMIT 1'
        );
        $stmt->execute(['ticket_id' => $ticketId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByAppointmentId(int $appointmentId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT inv.id, inv.ticket_id, inv.invoice_code, inv.subtotal, inv.discount,
                    inv.total_amount, inv.amount_paid, inv.status, inv.created_at, inv.updated_at
             FROM invoices AS inv
             INNER JOIN maintenance_tickets AS t ON t.id = inv.ticket_id
             WHERE t.appointment_id = :appointment_id
             LIMIT 1'
        );
        $stmt->execute(['appointment_id' => $appointmentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getDetails(int $invoiceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, invoice_id, item_name, item_type, quantity, unit_price, total_price
             FROM invoice_details
             WHERE invoice_id = :invoice_id
             ORDER BY id ASC'
        );
        $stmt->execute(['invoice_id' => $invoiceId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPayments(int $invoiceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, invoice_id, payment_code, payment_method, provider, transaction_code,
                    amount, status, paid_at, created_at
             FROM payments
             WHERE invoice_id = :invoice_id
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute(['invoice_id' => $invoiceId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{id: int, amount: float, status: string, request_fingerprint: string}|null
     */
    public function findPaymentByIdempotencyKey(int $invoiceId, string $idempotencyKey): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, amount, status, request_fingerprint
             FROM payments
             WHERE invoice_id = :invoice_id AND idempotency_key = :idempotency_key
             LIMIT 1'
        );
        $statement->execute([
            'invoice_id' => $invoiceId,
            'idempotency_key' => $idempotencyKey,
        ]);
        $payment = $statement->fetch(PDO::FETCH_ASSOC);

        return $payment === false
            ? null
            : [
                'id' => (int) $payment['id'],
                'amount' => (float) $payment['amount'],
                'status' => (string) $payment['status'],
                'request_fingerprint' => (string) $payment['request_fingerprint'],
            ];
    }

    /**
     * Tạo mới hoặc đồng bộ hóa đơn chưa thanh toán từ các hạng mục của phiếu sửa chữa.
     */
    public function createOrSyncFromTicket(int $ticketId, int $discount = 0): int
    {
        if ($ticketId < 1) {
            throw new InvalidArgumentException('Phiếu sửa chữa không hợp lệ.');
        }
        if ($discount < 0) {
            throw new InvalidArgumentException('Giảm giá không được nhỏ hơn 0.');
        }

        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $ticketStmt = $this->pdo->prepare(
                'SELECT t.id, t.appointment_id, t.status, t.ticket_code
                 FROM maintenance_tickets AS t
                 WHERE t.id = :id
                 LIMIT 1 FOR UPDATE'
            );
            $ticketStmt->execute(['id' => $ticketId]);
            $ticket = $ticketStmt->fetch(PDO::FETCH_ASSOC);

            if (!$ticket) {
                throw new InvalidArgumentException('Không tìm thấy phiếu sửa chữa.');
            }
            if ($ticket['status'] === 'cancelled') {
                throw new InvalidArgumentException('Không thể lập hóa đơn cho phiếu sửa chữa đã hủy.');
            }

            $itemsStmt = $this->pdo->prepare(
                "SELECT service_id, item_name, quantity, unit_price
                 FROM maintenance_details
                 WHERE ticket_id = :ticket_id AND status <> 'skipped'
                 ORDER BY id ASC"
            );
            $itemsStmt->execute(['ticket_id' => $ticketId]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            if ($items === []) {
                $appItemsStmt = $this->pdo->prepare(
                    'SELECT service_id, service_name AS item_name, quantity, price AS unit_price
                     FROM appointment_details
                     WHERE appointment_id = :appointment_id
                     ORDER BY id ASC'
                );
                $appItemsStmt->execute(['appointment_id' => (int) $ticket['appointment_id']]);
                $items = $appItemsStmt->fetchAll(PDO::FETCH_ASSOC);
            }

            if ($items === []) {
                throw new InvalidArgumentException('Phiếu sửa chữa chưa có hạng mục hoặc dịch vụ nào để lập hóa đơn.');
            }

            $subtotal = 0;
            $normalizedItems = [];
            foreach ($items as $item) {
                $qty = max(1, (int) $item['quantity']);
                $unitPrice = parseVndAmount($item['unit_price']);
                if ($unitPrice === null || $unitPrice < 0) {
                    throw new InvalidArgumentException('Đơn giá hạng mục không hợp lệ.');
                }
                if ($unitPrice > intdiv(self::MAX_VND_AMOUNT, $qty)) {
                    throw new InvalidArgumentException('Thành tiền hạng mục vượt quá giới hạn lưu trữ.');
                }
                $lineTotal = $qty * $unitPrice;
                if ($lineTotal > self::MAX_VND_AMOUNT - $subtotal) {
                    throw new InvalidArgumentException('Tổng hóa đơn vượt quá giới hạn lưu trữ.');
                }
                $subtotal += $lineTotal;
                $normalizedItems[] = [
                    'item_name' => (string) $item['item_name'],
                    'item_type' => $item['service_id'] !== null ? 'service' : 'part',
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => $lineTotal,
                ];
            }

            $appliedDiscount = min($subtotal, $discount);
            $totalAmount = max(0, $subtotal - $appliedDiscount);

            $existingStmt = $this->pdo->prepare(
                'SELECT id, status, amount_paid FROM invoices WHERE ticket_id = :ticket_id LIMIT 1 FOR UPDATE'
            );
            $existingStmt->execute(['ticket_id' => $ticketId]);
            $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                if ($existing['status'] !== 'unpaid' || (float) $existing['amount_paid'] > 0) {
                    throw new InvalidArgumentException('Hóa đơn đã phát sinh thanh toán, không thể đồng bộ lại hạng mục.');
                }

                $invoiceId = (int) $existing['id'];
                $newStatus = $totalAmount <= 0 ? 'paid' : 'unpaid';
                $upd = $this->pdo->prepare(
                    'UPDATE invoices
                     SET subtotal = :subtotal, discount = :discount, total_amount = :total_amount, status = :status
                     WHERE id = :id'
                );
                $upd->execute([
                    'subtotal' => $subtotal,
                    'discount' => $appliedDiscount,
                    'total_amount' => $totalAmount,
                    'status' => $newStatus,
                    'id' => $invoiceId,
                ]);

                $this->pdo->prepare('DELETE FROM invoice_details WHERE invoice_id = :invoice_id')
                    ->execute(['invoice_id' => $invoiceId]);
            } else {
                $invoiceCode = 'HD-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
                $newStatus = $totalAmount <= 0 ? 'paid' : 'unpaid';
                $ins = $this->pdo->prepare(
                    'INSERT INTO invoices (ticket_id, invoice_code, subtotal, discount, total_amount, amount_paid, status)
                     VALUES (:ticket_id, :invoice_code, :subtotal, :discount, :total_amount, 0.00, :status)'
                );
                $ins->execute([
                    'ticket_id' => $ticketId,
                    'invoice_code' => $invoiceCode,
                    'subtotal' => $subtotal,
                    'discount' => $appliedDiscount,
                    'total_amount' => $totalAmount,
                    'status' => $newStatus,
                ]);
                $invoiceId = (int) $this->pdo->lastInsertId();
            }

            $insDetail = $this->pdo->prepare(
                'INSERT INTO invoice_details (invoice_id, item_name, item_type, quantity, unit_price, total_price)
                 VALUES (:invoice_id, :item_name, :item_type, :quantity, :unit_price, :total_price)'
            );
            foreach ($normalizedItems as $line) {
                $insDetail->execute([
                    'invoice_id' => $invoiceId,
                    'item_name' => $line['item_name'],
                    'item_type' => $line['item_type'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'total_price' => $line['total_price'],
                ]);
            }

            if ($newStatus === 'paid') {
                $this->createReviewNotificationIfNeeded($ticketId);
            }

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $invoiceId;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Ghi nhận thanh toán cho hóa đơn của phiếu sửa chữa.
     * Khi hóa đơn chuyển sang trạng thái 'paid', tự động gửi biểu mẫu đánh giá tới khách hàng.
     *
     * @return array{invoice_status: string, payment_status: string, review_sent: bool, idempotent_replay: bool}
     */
    public function recordPayment(
        int $ticketId,
        string $paymentMethod,
        int $amount,
        ?string $transactionCode = null,
        string $paymentStatus = 'success',
        ?string $idempotencyKey = null,
        ?string $requestFingerprint = null
    ): array {
        if (!array_key_exists($paymentMethod, self::PAYMENT_METHOD_LABELS)) {
            throw new InvalidArgumentException('Phương thức thanh toán không hợp lệ.');
        }
        if (!in_array($paymentStatus, ['pending', 'success', 'failed'], true)
            || ($paymentStatus === 'failed' && $idempotencyKey === null)) {
            throw new InvalidArgumentException('Trạng thái thanh toán khởi tạo không hợp lệ.');
        }
        if (($idempotencyKey === null) !== ($requestFingerprint === null)
            || ($idempotencyKey !== null && !preg_match('/\A[a-f0-9]{64}\z/', $idempotencyKey))
            || ($requestFingerprint !== null && !preg_match('/\A[a-f0-9]{64}\z/', $requestFingerprint))) {
            throw new InvalidArgumentException('Khóa yêu cầu thanh toán không hợp lệ.');
        }
        if ($amount < 0 || ($amount === 0 && $idempotencyKey === null)) {
            throw new InvalidArgumentException('Số tiền thanh toán phải lớn hơn 0.');
        }

        $trimmedTxCode = $transactionCode !== null ? trim($transactionCode) : '';
        if (mb_strlen($trimmedTxCode, 'UTF-8') > 150) {
            throw new InvalidArgumentException('Mã giao dịch không được vượt quá 150 ký tự.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, total_amount, amount_paid, status
                 FROM invoices
                 WHERE ticket_id = :ticket_id
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute(['ticket_id' => $ticketId]);
            $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$invoice) {
                throw new InvalidArgumentException('Vui lòng lập hóa đơn trước khi ghi nhận thanh toán.');
            }

            $invoiceId = (int) $invoice['id'];
            if ($idempotencyKey !== null && $requestFingerprint !== null) {
                $existingStatement = $this->pdo->prepare(
                    'SELECT request_fingerprint, status
                     FROM payments
                     WHERE invoice_id = :invoice_id AND idempotency_key = :idempotency_key
                     LIMIT 1 FOR UPDATE'
                );
                $existingStatement->execute([
                    'invoice_id' => $invoiceId,
                    'idempotency_key' => $idempotencyKey,
                ]);
                $existingPayment = $existingStatement->fetch(PDO::FETCH_ASSOC);
                if ($existingPayment !== false) {
                    if (!hash_equals((string) $existingPayment['request_fingerprint'], $requestFingerprint)) {
                        throw new InvalidArgumentException('Khóa yêu cầu đã được sử dụng cho nội dung khác.');
                    }

                    $this->pdo->commit();

                    return [
                        'invoice_status' => (string) $invoice['status'],
                        'payment_status' => (string) $existingPayment['status'],
                        'review_sent' => false,
                        'idempotent_replay' => true,
                    ];
                }
            }

            if ($invoice['status'] === 'cancelled') {
                throw new InvalidArgumentException('Hóa đơn đã hủy, không thể thanh toán.');
            }
            if ($invoice['status'] === 'paid') {
                throw new InvalidArgumentException('Hóa đơn này đã được thanh toán đủ.');
            }

            $totalAmount = parseVndAmount($invoice['total_amount']);
            $currentPaid = parseVndAmount($invoice['amount_paid']);
            if ($totalAmount === null || $currentPaid === null) {
                throw new InvalidArgumentException('Dữ liệu hóa đơn không phải số tiền VND nguyên.');
            }
            $remaining = max(0, $totalAmount - $currentPaid);

            if (
                $paymentMethod === 'cash'
                && $paymentStatus === 'pending'
                && $idempotencyKey !== null
                && $trimmedTxCode !== ''
            ) {
                $pendingCashStatement = $this->pdo->prepare(
                    "SELECT amount
                     FROM payments
                     WHERE invoice_id = :invoice_id
                       AND payment_method = 'cash'
                       AND transaction_code = :transaction_code
                       AND status = 'pending'
                     ORDER BY id ASC
                     LIMIT 1 FOR UPDATE"
                );
                $pendingCashStatement->execute([
                    'invoice_id' => $invoiceId,
                    'transaction_code' => $trimmedTxCode,
                ]);
                $pendingCashPayment = $pendingCashStatement->fetch(PDO::FETCH_ASSOC);
                if ($pendingCashPayment !== false) {
                    $pendingCashAmount = parseVndAmount($pendingCashPayment['amount']);
                    if ($pendingCashAmount === null || $pendingCashAmount !== $remaining) {
                        throw new InvalidArgumentException(
                            'Đã có yêu cầu thanh toán tiền mặt đang chờ xử lý. Vui lòng liên hệ gara trước khi gửi yêu cầu khác.'
                        );
                    }

                    $this->pdo->commit();

                    return [
                        'invoice_status' => (string) $invoice['status'],
                        'payment_status' => 'pending',
                        'review_sent' => false,
                        'idempotent_replay' => true,
                    ];
                }
            }

            if ($idempotencyKey !== null && $amount !== $remaining) {
                throw new InvalidArgumentException('Số dư hóa đơn đã thay đổi. Hãy tải lại trang và thử lại.');
            }
            if ($amount <= 0) {
                throw new InvalidArgumentException('Số tiền thanh toán phải lớn hơn 0.');
            }
            $paidNow = min($amount, $remaining > 0 ? $remaining : $amount);

            if ($paidNow <= 0) {
                throw new InvalidArgumentException('Số tiền còn lại cần thanh toán không hợp lệ.');
            }

            $pendingPayment = $this->pdo->prepare(
                'SELECT id FROM payments
                 WHERE invoice_id = :invoice_id AND status = :status
                 LIMIT 1'
            );
            $pendingPayment->execute([
                'invoice_id' => $invoiceId,
                'status' => 'pending',
            ]);
            if ($pendingPayment->fetchColumn() !== false) {
                throw new InvalidArgumentException('Hóa đơn đang có một giao dịch thanh toán chờ xác nhận. Vui lòng cập nhật giao dịch này trước khi tạo yêu cầu mới.');
            }

            $paymentCode = 'TT-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $idempotencyColumns = $idempotencyKey !== null
                ? ', idempotency_key, request_fingerprint'
                : '';
            $idempotencyValues = $idempotencyKey !== null
                ? ', :idempotency_key, :request_fingerprint'
                : '';
            $insPay = $this->pdo->prepare(
                'INSERT INTO payments
                    (invoice_id, payment_code, payment_method, provider, transaction_code'
                    . $idempotencyColumns . ', amount, status, paid_at)
                 VALUES
                    (:invoice_id, :payment_code, :payment_method, :provider, :transaction_code'
                    . $idempotencyValues . ', :amount, :status, '
                    . ($paymentStatus === 'success' ? 'NOW()' : 'NULL') . ')'
            );
            $paymentParameters = [
                'invoice_id' => $invoiceId,
                'payment_code' => $paymentCode,
                'payment_method' => $paymentMethod,
                'provider' => $paymentMethod === 'cash' ? 'Gara' : ($paymentMethod === 'bank_transfer' ? 'Ngân hàng' : 'Online'),
                'transaction_code' => $trimmedTxCode !== '' ? $trimmedTxCode : null,
                'amount' => $paidNow,
                'status' => $paymentStatus,
            ];
            if ($idempotencyKey !== null && $requestFingerprint !== null) {
                $paymentParameters['idempotency_key'] = $idempotencyKey;
                $paymentParameters['request_fingerprint'] = $requestFingerprint;
            }
            $insPay->execute($paymentParameters);

            $syncResult = $this->recalculateInvoicePaymentTotals($invoiceId, $ticketId, $totalAmount);

            $this->pdo->commit();

            return [
                'invoice_status' => $syncResult['invoice_status'],
                'payment_status' => $paymentStatus,
                'review_sent' => $syncResult['review_sent'],
                'idempotent_replay' => false,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cập nhật trạng thái một giao dịch thanh toán và tự động đồng bộ lại trạng thái hóa đơn.
     *
     * @return array{invoice_id: int, ticket_id: int, invoice_status: string, payment_status: string, amount_paid: int, review_sent: bool}
     */
    public function updatePaymentStatus(
        int $paymentId,
        string $newStatus,
        ?int $expectedTicketId = null,
        ?int $expectedInvoiceId = null
    ): array {
        if ($paymentId < 1 || !array_key_exists($newStatus, self::PAYMENT_STATUS_LABELS)) {
            throw new InvalidArgumentException('Trạng thái thanh toán không hợp lệ.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT p.id, p.invoice_id, p.status, p.amount, p.paid_at,
                        inv.ticket_id, inv.total_amount, inv.status AS invoice_status
                 FROM payments AS p
                 INNER JOIN invoices AS inv ON inv.id = p.invoice_id
                 WHERE p.id = :payment_id
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute(['payment_id' => $paymentId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new InvalidArgumentException('Không tìm thấy giao dịch thanh toán.');
            }

            $invoiceId = (int) $row['invoice_id'];
            $ticketId = (int) $row['ticket_id'];
            if ($expectedTicketId !== null && $ticketId !== $expectedTicketId) {
                throw new InvalidArgumentException('Giao dịch không thuộc phiếu sửa chữa này.');
            }
            if ($expectedInvoiceId !== null && $invoiceId !== $expectedInvoiceId) {
                throw new InvalidArgumentException('Giao dịch không thuộc hóa đơn này.');
            }
            if ($row['invoice_status'] === 'cancelled') {
                throw new InvalidArgumentException('Hóa đơn đã hủy, không thể cập nhật trạng thái thanh toán.');
            }

            $updPay = $this->pdo->prepare(
                'UPDATE payments
                 SET status = :status,
                     paid_at = CASE WHEN :paid_flag = 1 THEN COALESCE(paid_at, NOW()) ELSE NULL END
                 WHERE id = :id'
            );
            $updPay->execute([
                'status' => $newStatus,
                'paid_flag' => $newStatus === 'success' ? 1 : 0,
                'id' => $paymentId,
            ]);

            $totalAmount = parseVndAmount($row['total_amount']);
            if ($totalAmount === null) {
                throw new InvalidArgumentException('Dữ liệu hóa đơn không phải số tiền VND nguyên.');
            }
            $syncResult = $this->recalculateInvoicePaymentTotals($invoiceId, $ticketId, $totalAmount);

            $this->pdo->commit();

            return [
                'invoice_id' => $invoiceId,
                'ticket_id' => $ticketId,
                'invoice_status' => $syncResult['invoice_status'],
                'payment_status' => $newStatus,
                'amount_paid' => $syncResult['amount_paid'],
                'review_sent' => $syncResult['review_sent'],
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Hủy hoặc khôi phục hóa đơn chưa phát sinh thanh toán thành công.
     */
    public function updateInvoiceStatus(int $invoiceId, string $newStatus): string
    {
        if ($invoiceId < 1 || !in_array($newStatus, ['cancelled', 'unpaid'], true)) {
            throw new InvalidArgumentException('Trạng thái hóa đơn không hợp lệ.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, ticket_id, total_amount, amount_paid, status
                 FROM invoices
                 WHERE id = :id
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute(['id' => $invoiceId]);
            $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$invoice) {
                throw new InvalidArgumentException('Không tìm thấy hóa đơn.');
            }

            $paidSumStmt = $this->pdo->prepare(
                "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = :invoice_id AND status = 'success'"
            );
            $paidSumStmt->execute(['invoice_id' => $invoiceId]);
            $paidSum = parseVndAmount($paidSumStmt->fetchColumn());
            if ($paidSum === null) {
                throw new InvalidArgumentException('Tổng giao dịch không phải số tiền VND nguyên.');
            }

            if ($newStatus === 'cancelled') {
                if ($paidSum > 0) {
                    throw new InvalidArgumentException('Hóa đơn đã có giao dịch thanh toán thành công, hãy hoàn tiền các giao dịch trước khi hủy.');
                }
                $this->pdo->prepare("UPDATE invoices SET status = 'cancelled', amount_paid = 0.00 WHERE id = :id")
                    ->execute(['id' => $invoiceId]);
                $finalStatus = 'cancelled';
            } else {
                $totalAmount = parseVndAmount($invoice['total_amount']);
                if ($totalAmount === null) {
                    throw new InvalidArgumentException('Dữ liệu hóa đơn không phải số tiền VND nguyên.');
                }
                $syncResult = $this->recalculateInvoicePaymentTotals($invoiceId, (int) $invoice['ticket_id'], $totalAmount);
                $finalStatus = $syncResult['invoice_status'];
            }

            $this->pdo->commit();

            return $finalStatus;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array{invoice_status: string, amount_paid: int, review_sent: bool}
     */
    private function recalculateInvoicePaymentTotals(int $invoiceId, int $ticketId, int $totalAmount): array
    {
        $sumStmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = :invoice_id AND status = 'success'"
        );
        $sumStmt->execute(['invoice_id' => $invoiceId]);
        $amountPaid = parseVndAmount($sumStmt->fetchColumn());
        if ($amountPaid === null) {
            throw new InvalidArgumentException('Tổng giao dịch không phải số tiền VND nguyên.');
        }

        if ($totalAmount <= 0 || $amountPaid >= $totalAmount) {
            $invoiceStatus = 'paid';
        } elseif ($amountPaid > 0) {
            $invoiceStatus = 'partial';
        } else {
            $invoiceStatus = 'unpaid';
        }

        $this->pdo->prepare('UPDATE invoices SET amount_paid = :amount_paid, status = :status WHERE id = :id')
            ->execute([
                'amount_paid' => $amountPaid,
                'status' => $invoiceStatus,
                'id' => $invoiceId,
            ]);

        $reviewSent = false;
        if ($invoiceStatus === 'paid') {
            $reviewSent = $this->createReviewNotificationIfNeeded($ticketId);
        }

        return [
            'invoice_status' => $invoiceStatus,
            'amount_paid' => $amountPaid,
            'review_sent' => $reviewSent,
        ];
    }

    /**
     * @return array{total_count: int, paid_count: int, unpaid_or_partial_count: int, total_billed: float, total_collected: float}
     */
    public function adminSummary(): array
    {
        $row = $this->pdo->query(
            "SELECT COUNT(*) AS total_count,
                    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) AS paid_count,
                    SUM(CASE WHEN status IN ('unpaid', 'partial') THEN 1 ELSE 0 END) AS unpaid_or_partial_count,
                    COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total_amount ELSE 0 END), 0) AS total_billed,
                    COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN amount_paid ELSE 0 END), 0) AS total_collected
             FROM invoices"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'total_count' => (int) ($row['total_count'] ?? 0),
            'paid_count' => (int) ($row['paid_count'] ?? 0),
            'unpaid_or_partial_count' => (int) ($row['unpaid_or_partial_count'] ?? 0),
            'total_billed' => (float) ($row['total_billed'] ?? 0),
            'total_collected' => (float) ($row['total_collected'] ?? 0),
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function adminPage(
        string $keyword = '',
        ?string $status = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        int $page = 1,
        int $perPage = 20
    ): array {
        $perPage = max(1, min($perPage, 100));
        $conditions = [];
        $parameters = [];

        $trimmed = trim($keyword);
        if ($trimmed !== '') {
            $conditions[] = '(inv.invoice_code LIKE :kw_inv OR t.ticket_code LIKE :kw_tkt OR u.full_name LIKE :kw_name OR u.phone LIKE :kw_phone OR v.license_plate LIKE :kw_plate)';
            $kw = '%' . $trimmed . '%';
            $parameters['kw_inv'] = $kw;
            $parameters['kw_tkt'] = $kw;
            $parameters['kw_name'] = $kw;
            $parameters['kw_phone'] = $kw;
            $parameters['kw_plate'] = $kw;
        }
        if ($status !== null && array_key_exists($status, self::STATUS_LABELS)) {
            $conditions[] = 'inv.status = :status';
            $parameters['status'] = $status;
        }
        if ($fromDate !== null && $fromDate !== '') {
            $conditions[] = 'DATE(inv.created_at) >= :from_date';
            $parameters['from_date'] = $fromDate;
        }
        if ($toDate !== null && $toDate !== '') {
            $conditions[] = 'DATE(inv.created_at) <= :to_date';
            $parameters['to_date'] = $toDate;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $joins = ' FROM invoices AS inv
                   INNER JOIN maintenance_tickets AS t ON t.id = inv.ticket_id
                   INNER JOIN appointments AS a ON a.id = t.appointment_id
                   INNER JOIN vehicles AS v ON v.id = t.vehicle_id
                   INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
                   INNER JOIN users AS u ON u.id = v.user_id';

        $countStmt = $this->pdo->prepare('SELECT COUNT(*)' . $joins . $where);
        $countStmt->execute($parameters);
        $total = (int) $countStmt->fetchColumn();

        $lastPage = max(1, (int) ceil($total / $perPage));
        $effectivePage = min(max(1, $page), $lastPage);
        $offset = ($effectivePage - 1) * $perPage;

        $sql = 'SELECT inv.*, t.ticket_code, t.status AS ticket_status, t.appointment_id,
                       a.appointment_code, v.model, v.license_plate, b.name AS brand_name,
                       u.full_name AS customer_name, u.phone AS customer_phone,
                       (SELECT COUNT(*) FROM payments AS p WHERE p.invoice_id = inv.id) AS payment_count'
            . $joins
            . $where
            . ' ORDER BY inv.created_at DESC, inv.id DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($parameters as $name => $value) {
            $stmt->bindValue($name, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdForAdmin(int $invoiceId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT inv.*, t.ticket_code, t.status AS ticket_status, t.appointment_id, t.mileage,
                    t.received_at, t.completed_at, t.diagnosis, t.result,
                    a.appointment_code, v.id AS vehicle_id, v.model, v.license_plate, v.color, b.name AS brand_name,
                    u.id AS customer_id, u.full_name AS customer_name, u.phone AS customer_phone, u.email AS customer_email
             FROM invoices AS inv
             INNER JOIN maintenance_tickets AS t ON t.id = inv.ticket_id
             INNER JOIN appointments AS a ON a.id = t.appointment_id
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             INNER JOIN users AS u ON u.id = v.user_id
             WHERE inv.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $invoiceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Danh sách phiếu sửa chữa chưa có hóa đơn để Admin lập nhanh hóa đơn.
     *
     * @return list<array<string, mixed>>
     */
    public function ticketsWithoutInvoice(int $limit = 30): array
    {
        $limit = max(1, min($limit, 100));
        $stmt = $this->pdo->query(
            "SELECT t.id, t.ticket_code, t.status, t.received_at,
                    u.full_name AS customer_name, b.name AS brand_name, v.model, v.license_plate,
                    COALESCE((SELECT SUM(d.quantity * d.unit_price) FROM maintenance_details AS d WHERE d.ticket_id = t.id AND d.status <> 'skipped'), 0) AS estimated_total,
                    (SELECT COUNT(*) FROM maintenance_details AS d WHERE d.ticket_id = t.id AND d.status <> 'skipped') AS item_count
             FROM maintenance_tickets AS t
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             INNER JOIN users AS u ON u.id = v.user_id
             LEFT JOIN invoices AS inv ON inv.ticket_id = t.id
             WHERE inv.id IS NULL AND t.status <> 'cancelled'
             ORDER BY t.received_at DESC, t.id DESC
             LIMIT {$limit}"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Danh sách hóa đơn của khách hàng.
     *
     * @return list<array<string, mixed>>
     */
    public function listForCustomer(int $customerId, ?string $status = null): array
    {
        $conditions = ['v.user_id = :customer_id'];
        $params = ['customer_id' => $customerId];
        if ($status !== null && array_key_exists($status, self::STATUS_LABELS)) {
            $conditions[] = 'inv.status = :status';
            $params['status'] = $status;
        }

        $stmt = $this->pdo->prepare(
            'SELECT inv.*, t.ticket_code, t.status AS ticket_status, t.appointment_id,
                    a.appointment_code, v.model, v.license_plate, b.name AS brand_name
             FROM invoices AS inv
             INNER JOIN maintenance_tickets AS t ON t.id = inv.ticket_id
             INNER JOIN appointments AS a ON a.id = t.appointment_id
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY inv.created_at DESC, inv.id DESC'
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Chi tiết hóa đơn thuộc khách hàng.
     *
     * @return array<string, mixed>|null
     */
    public function findForCustomer(int $invoiceId, int $customerId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT inv.*, t.ticket_code, t.status AS ticket_status, t.appointment_id, t.mileage,
                    t.received_at, t.completed_at, t.diagnosis, t.result,
                    a.appointment_code, v.id AS vehicle_id, v.model, v.license_plate, v.color, b.name AS brand_name,
                    u.full_name AS customer_name, u.phone AS customer_phone, u.email AS customer_email
             FROM invoices AS inv
             INNER JOIN maintenance_tickets AS t ON t.id = inv.ticket_id
             INNER JOIN appointments AS a ON a.id = t.appointment_id
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             INNER JOIN users AS u ON u.id = v.user_id
             WHERE inv.id = :id AND v.user_id = :customer_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $invoiceId, 'customer_id' => $customerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Toàn bộ lịch sử giao dịch thanh toán của khách hàng.
     *
     * @return list<array<string, mixed>>
     */
    public function paymentsForCustomer(int $customerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.invoice_id, p.payment_code, p.payment_method, p.provider,
                    p.transaction_code, p.amount, p.status, p.paid_at, p.created_at,
                    inv.id AS invoice_id, inv.invoice_code, inv.total_amount AS invoice_total,
                    inv.status AS invoice_status, t.ticket_code, t.appointment_id,
                    a.appointment_code, v.model, v.license_plate, b.name AS brand_name
             FROM payments AS p
             INNER JOIN invoices AS inv ON inv.id = p.invoice_id
             INNER JOIN maintenance_tickets AS t ON t.id = inv.ticket_id
             INNER JOIN appointments AS a ON a.id = t.appointment_id
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             WHERE v.user_id = :customer_id
             ORDER BY COALESCE(p.paid_at, p.created_at) DESC, p.id DESC'
        );
        $stmt->execute(['customer_id' => $customerId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Gửi hoặc gửi lại thông báo mời khách hàng điền biểu mẫu đánh giá sau thanh toán.
     */
    public function sendReviewReminder(int $ticketId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT inv.status AS invoice_status, t.id AS ticket_id, t.appointment_id, t.ticket_code,
                    v.user_id, b.name AS brand_name, v.model, v.license_plate,
                    r.id AS review_id
             FROM maintenance_tickets AS t
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             LEFT JOIN invoices AS inv ON inv.ticket_id = t.id
             LEFT JOIN reviews AS r ON r.ticket_id = t.id
             WHERE t.id = :ticket_id
             LIMIT 1"
        );
        $stmt->execute(['ticket_id' => $ticketId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || $row['invoice_status'] !== 'paid') {
            throw new InvalidArgumentException('Chỉ gửi biểu mẫu đánh giá sau khi hóa đơn đã thanh toán đủ.');
        }
        if ($row['review_id'] !== null) {
            throw new InvalidArgumentException('Khách hàng đã hoàn tất đánh giá cho phiếu này.');
        }

        $ins = $this->pdo->prepare(
            'INSERT INTO notifications (user_id, title, content, type, is_read)
             VALUES (:user_id, :title, :content, :type, 0)'
        );
        $ins->execute([
            'user_id' => (int) $row['user_id'],
            'title' => 'Mời đánh giá dịch vụ phiếu ' . $row['ticket_code'],
            'content' => 'Cảm ơn quý khách đã thanh toán dịch vụ cho xe '
                . $row['brand_name'] . ' ' . $row['model'] . ' (' . $row['license_plate'] . '). '
                . 'Vui lòng mở chi tiết lịch hẹn #' . (int) $row['appointment_id'] . ' để gửi đánh giá trải nghiệm tại AutoCare Hub.',
            'type' => 'review_request:' . $ticketId,
        ]);

        return true;
    }

    public function reviewRequestSentAt(int $ticketId): ?string
    {
        $stmt = $this->pdo->prepare(
            'SELECT MAX(created_at) FROM notifications WHERE type = :type'
        );
        $stmt->execute(['type' => 'review_request:' . $ticketId]);
        $value = $stmt->fetchColumn();

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function createReviewNotificationIfNeeded(int $ticketId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.id, t.appointment_id, t.ticket_code, v.user_id, b.name AS brand_name, v.model, v.license_plate,
                    r.id AS review_id
             FROM maintenance_tickets AS t
             INNER JOIN vehicles AS v ON v.id = t.vehicle_id
             INNER JOIN vehicle_brands AS b ON b.id = v.brand_id
             LEFT JOIN reviews AS r ON r.ticket_id = t.id
             WHERE t.id = :ticket_id
             LIMIT 1'
        );
        $stmt->execute(['ticket_id' => $ticketId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || $row['review_id'] !== null) {
            return false;
        }

        $notifType = 'review_request:' . $ticketId;
        $existsStmt = $this->pdo->prepare(
            'SELECT 1 FROM notifications WHERE user_id = :user_id AND type = :type LIMIT 1'
        );
        $existsStmt->execute([
            'user_id' => (int) $row['user_id'],
            'type' => $notifType,
        ]);
        if ($existsStmt->fetchColumn() !== false) {
            return true;
        }

        $ins = $this->pdo->prepare(
            'INSERT INTO notifications (user_id, title, content, type, is_read)
             VALUES (:user_id, :title, :content, :type, 0)'
        );
        $ins->execute([
            'user_id' => (int) $row['user_id'],
            'title' => 'Thanh toán thành công · Mời bạn đánh giá dịch vụ (' . $row['ticket_code'] . ')',
            'content' => 'Hóa đơn sửa chữa xe ' . $row['brand_name'] . ' ' . $row['model']
                . ' (' . $row['license_plate'] . ') đã được thanh toán. Hãy dành ít phút đánh giá chất lượng phục vụ để AutoCare Hub phục vụ bạn tốt hơn.',
            'type' => $notifType,
        ]);

        return true;
    }
}
