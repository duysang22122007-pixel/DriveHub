<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\PaymentMethod;
use App\Models\Review;

final class DemoCardFieldValidationException extends \InvalidArgumentException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}

final class CustomerInvoiceController extends Controller
{
    /**
     * @param array<string, string|int> $databaseConfig
     * @param array<string, string|null> $garage
     */
    public function __construct(
        private readonly array $databaseConfig,
        private readonly array $garage
    ) {
    }

    public function index(Request $request): Response
    {
        $customerId = (int) $_SESSION['user_id'];
        $statusInput = $request->input('status', '');
        $status = is_string($statusInput) ? $statusInput : '';
        if ($status !== '' && !array_key_exists($status, Invoice::STATUS_LABELS)) {
            $status = '';
        }

        $pdo = Database::connection($this->databaseConfig);
        $invoiceModel = new Invoice($pdo);
        $invoices = $invoiceModel->listForCustomer($customerId, $status === '' ? null : $status);
        $payments = $invoiceModel->paymentsForCustomer($customerId);

        $totalBilled = 0.0;
        $totalPaid = 0.0;
        $totalRemaining = 0.0;
        foreach ($invoiceModel->listForCustomer($customerId) as $inv) {
            if ($inv['status'] === 'cancelled') {
                continue;
            }
            $total = (float) $inv['total_amount'];
            $paid = (float) $inv['amount_paid'];
            $totalBilled += $total;
            $totalPaid += $paid;
            $totalRemaining += max(0.0, $total - $paid);
        }

        return $this->view('customer/invoices/index', [
            'invoices' => $invoices,
            'payments' => $payments,
            'statusFilter' => $status,
            'invoiceStatuses' => Invoice::STATUS_LABELS,
            'paymentMethods' => Invoice::PAYMENT_METHOD_LABELS,
            'paymentStatuses' => Invoice::PAYMENT_STATUS_LABELS,
            'totalBilled' => $totalBilled,
            'totalPaid' => $totalPaid,
            'totalRemaining' => $totalRemaining,
            'garage' => $this->garage,
        ]);
    }

    /**
     * @param array<string, string> $parameters
     */
    public function show(Request $request, array $parameters): Response
    {
        $invoiceId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($invoiceId === false || $invoiceId < 1) {
            return Response::notFound();
        }

        $customerId = (int) $_SESSION['user_id'];
        $pdo = Database::connection($this->databaseConfig);
        $invoiceModel = new Invoice($pdo);
        $invoice = $invoiceModel->findForCustomer((int) $invoiceId, $customerId);
        if ($invoice === null) {
            return Response::notFound();
        }

        return $this->view('customer/invoices/show', [
            'invoice' => $invoice,
            'details' => $invoiceModel->getDetails((int) $invoiceId),
            'payments' => $invoiceModel->getPayments((int) $invoiceId),
            'invoiceStatuses' => Invoice::STATUS_LABELS,
            'paymentMethods' => Invoice::PAYMENT_METHOD_LABELS,
            'paymentStatuses' => Invoice::PAYMENT_STATUS_LABELS,
            'review' => (new Review($pdo))->findByTicketId((int) $invoice['ticket_id']),
            'garage' => $this->garage,
            'success' => flash('success'),
            'error' => flash('error'),
            'paymentFieldErrors' => errors(),
        ]);
    }

    public function paymentMethods(Request $request): Response
    {
        try {
            $customerId = (int) $_SESSION['user_id'];
            $methods = (new PaymentMethod(Database::connection($this->databaseConfig)))
                ->listActiveForUser($customerId);

            return Response::json(json_encode(['methods' => $methods], JSON_THROW_ON_ERROR));
        } catch (\PDOException $exception) {
            error_log('Customer payment method list failed.');

            return $this->paymentMethodError('Không thể tải phương thức Demo lúc này.', 500);
        }
    }

    public function storePaymentMethod(Request $request): Response
    {
        $input = $request->body();
        $idempotencyKey = $this->requestKey($input['payment_method_idempotency_key'] ?? null);
        $requestIdentity = $this->requestKey($input['payment_request_identity'] ?? null);
        if ($idempotencyKey === null || $requestIdentity === null) {
            return $this->paymentMethodError('Yêu cầu lưu phương thức không hợp lệ.', 422);
        }

        try {
            $card = $this->validatedDemoCard($input);
            $method = (new PaymentMethod(Database::connection($this->databaseConfig)))->createForUser(
                (int) $_SESSION['user_id'],
                $card['brand'],
                $card['last_four'],
                hash('sha256', $idempotencyKey),
                $this->demoCardRequestIdentity($requestIdentity, $card['fingerprint'])
            );
            if ($method['status'] !== 'active') {
                return $this->paymentMethodError(
                    'Phương thức của yêu cầu trước đó đã bị xóa. Hãy bắt đầu yêu cầu mới.',
                    409
                );
            }

            return Response::json(json_encode([
                'success' => true,
                'method' => $method,
            ], JSON_THROW_ON_ERROR));
        } catch (DemoCardFieldValidationException $exception) {
            return $this->paymentMethodError($exception->getMessage(), 422, $exception->field);
        } catch (\InvalidArgumentException $exception) {
            return $this->paymentMethodError($exception->getMessage(), 422);
        } catch (\PDOException $exception) {
            error_log('Customer payment method save failed.');

            return $this->paymentMethodError('Không thể lưu phương thức Demo lúc này.', 500);
        }
    }

    /**
     * @param array<string, string> $parameters
     */
    public function deletePaymentMethod(Request $request, array $parameters): Response
    {
        $methodId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($methodId === false || $methodId < 1) {
            return $this->paymentMethodError('Phương thức thanh toán không hợp lệ.', 404);
        }

        try {
            $deleted = (new PaymentMethod(Database::connection($this->databaseConfig)))->deleteForUser(
                (int) $methodId,
                (int) $_SESSION['user_id']
            );
            if (!$deleted) {
                return $this->paymentMethodError('Không tìm thấy phương thức thanh toán.', 404);
            }

            return Response::json(json_encode(['success' => true], JSON_THROW_ON_ERROR));
        } catch (\PDOException $exception) {
            error_log('Customer payment method deletion failed.');

            return $this->paymentMethodError('Không thể xóa phương thức Demo lúc này.', 500);
        }
    }

    /**
     * @param array<string, string> $parameters
     */
    public function pay(Request $request, array $parameters): Response
    {
        $invoiceId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($invoiceId === false || $invoiceId < 1) {
            return Response::notFound();
        }

        $customerId = (int) $_SESSION['user_id'];
        $pdo = Database::connection($this->databaseConfig);
        $invoiceModel = new Invoice($pdo);
        $invoice = $invoiceModel->findForCustomer((int) $invoiceId, $customerId);
        if ($invoice === null) {
            return Response::notFound();
        }

        $method = $request->input('payment_method');
        if (!is_string($method) || !in_array($method, ['cash', 'bank_transfer'], true)) {
            flash('error', 'Vui lòng chọn phương thức thanh toán hợp lệ.');

            return Response::redirect(url('invoices/' . $invoiceId));
        }

        $totalAmount = parseVndAmount($invoice['total_amount']);
        $amountPaid = parseVndAmount($invoice['amount_paid']);
        if ($totalAmount === null || $amountPaid === null) {
            flash('error', 'Dữ liệu hóa đơn không phải số tiền VND nguyên.');

            return Response::redirect(url('invoices/' . $invoiceId));
        }
        $remaining = max(0, $totalAmount - $amountPaid);
        if ($remaining <= 0 || $invoice['status'] === 'paid' || $invoice['status'] === 'cancelled') {
            flash('error', 'Hóa đơn này không còn số tiền cần thanh toán.');

            return Response::redirect(url('invoices/' . $invoiceId));
        }

        try {
            if ($method === 'cash') {
                $rawPaymentKey = $this->requestKey($request->input('payment_idempotency_key'));
                if ($rawPaymentKey === null) {
                    throw new \InvalidArgumentException('Yêu cầu thanh toán tiền mặt không hợp lệ.');
                }

                $result = $invoiceModel->recordPayment(
                    (int) $invoice['ticket_id'],
                    'cash',
                    $remaining,
                    'CASH-' . $invoice['invoice_code'],
                    'pending',
                    hash('sha256', $rawPaymentKey),
                    hash('sha256', 'customer-cash:v1:' . $invoiceId . ':' . $invoice['invoice_code'])
                );
                if ($result['idempotent_replay']) {
                    if ($result['payment_status'] === 'pending') {
                        flash('success', 'Yêu cầu thanh toán tiền mặt này đã được ghi nhận và đang chờ thanh toán tại quầy.');
                    } elseif ($result['payment_status'] === 'success') {
                        flash('success', 'Yêu cầu thanh toán tiền mặt này đã được xử lý thành công.');
                    } else {
                        flash('error', 'Yêu cầu thanh toán tiền mặt này đã được xử lý trước đó. Vui lòng tải lại hóa đơn.');
                    }
                } else {
                    flash('success', 'Đã ghi nhận yêu cầu thanh toán tiền mặt tại gara. Vui lòng thanh toán tại quầy thu ngân.');
                }
            } else {
                $this->processDemoPayment($request, $invoice, $invoiceModel, $invoiceId);
            }
        } catch (DemoCardFieldValidationException $exception) {
            flash_input([$exception->field => $exception->getMessage()]);
        } catch (\InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());
        } catch (\PDOException $exception) {
            error_log('Customer invoice payment failed.');
            flash('error', 'Không thể xử lý thanh toán lúc này. Vui lòng thử lại.');
        }

        return Response::redirect(url('invoices/' . $invoiceId));
    }

    /**
     * @param array<string, mixed> $invoice
     */
    private function processDemoPayment(
        Request $request,
        array $invoice,
        Invoice $invoiceModel,
        int $invoiceId
    ): void {
        $input = $request->body();
        $rawPaymentKey = $this->requestKey($input['payment_idempotency_key'] ?? null);
        $demoResult = $input['demo_result'] ?? null;
        $requestedAmount = $this->requestAmount($input['payment_amount'] ?? null);
        if (
            $rawPaymentKey === null
            || $requestedAmount === null
            || !in_array($demoResult, ['success', 'failure'], true)
        ) {
            throw new \InvalidArgumentException('Thông tin thanh toán Demo không hợp lệ.');
        }

        $customerId = (int) $_SESSION['user_id'];
        $paymentKey = hash('sha256', $rawPaymentKey);
        $rawSavedMethodId = $input['payment_method_id'] ?? null;
        $savedMethodId = null;
        if ($rawSavedMethodId !== null && $rawSavedMethodId !== '') {
            $validatedSavedMethodId = is_string($rawSavedMethodId) || is_int($rawSavedMethodId)
                ? filter_var($rawSavedMethodId, FILTER_VALIDATE_INT)
                : false;
            if ($validatedSavedMethodId === false || $validatedSavedMethodId < 1) {
                throw new \InvalidArgumentException('Phương thức thanh toán đã lưu không hợp lệ.');
            }
            $savedMethodId = (int) $validatedSavedMethodId;
        }
        $saveNewMethod = ($input['save_payment_info'] ?? null) === '1';
        $card = null;
        $requestIdentity = null;
        $paymentMethods = new PaymentMethod(Database::connection($this->databaseConfig));
        $rawMethodKey = null;
        $methodKey = null;

        if ($savedMethodId === null) {
            $card = $this->validatedDemoCard($input);
            $rawRequestIdentity = $this->requestKey($input['payment_request_identity'] ?? null);
            if ($rawRequestIdentity === null) {
                throw new \InvalidArgumentException('Định danh yêu cầu thanh toán Demo không hợp lệ.');
            }
            $requestIdentity = $this->demoCardRequestIdentity($rawRequestIdentity, $card['fingerprint']);
            if ($saveNewMethod) {
                $rawMethodKey = $this->requestKey($input['payment_method_idempotency_key'] ?? null);
                if ($rawMethodKey === null) {
                    throw new \InvalidArgumentException('Yêu cầu lưu phương thức không hợp lệ.');
                }
                $methodKey = hash('sha256', $rawMethodKey);
                $savedMethod = $paymentMethods->findByIdempotencyKey($customerId, $methodKey);
                if ($savedMethod !== null) {
                    $savedMethod = $paymentMethods->createForUser(
                        $customerId,
                        $card['brand'],
                        $card['last_four'],
                        $methodKey,
                        $requestIdentity
                    );
                    $savedMethodId = $savedMethod['id'];
                }
            }
        }

        $fingerprint = $this->demoPaymentFingerprint(
            $invoiceId,
            $requestedAmount,
            $savedMethodId,
            $savedMethodId === null ? $card : null,
            $saveNewMethod,
            $requestIdentity,
            (string) $demoResult
        );
        $existing = $invoiceModel->findPaymentByIdempotencyKey($invoiceId, $paymentKey);
        if ($existing !== null) {
            if (!hash_equals($existing['request_fingerprint'], $fingerprint)) {
                throw new \InvalidArgumentException('Khóa yêu cầu đã được sử dụng cho nội dung khác.');
            }
            $this->flashExistingDemoPayment($existing['status']);

            return;
        }

        if ($savedMethodId === null && $saveNewMethod && $card !== null && $methodKey !== null) {
            $remainingBeforeStore = $this->remainingBalance($invoice);
            if ($invoice['status'] === 'paid' || $invoice['status'] === 'cancelled'
                || $requestedAmount !== $remainingBeforeStore) {
                throw new \InvalidArgumentException('Số dư hóa đơn đã thay đổi. Tải lại trang và thử lại.');
            }

            $savedMethod = $paymentMethods->createForUser(
                $customerId,
                $card['brand'],
                $card['last_four'],
                $methodKey,
                $requestIdentity
            );
            $savedMethodId = (int) $savedMethod['id'];
            if ($savedMethod['status'] !== 'active') {
                throw new \InvalidArgumentException('Phương thức của yêu cầu trước đó đã bị xóa.');
            }

            $fingerprint = $this->demoPaymentFingerprint(
                $invoiceId,
                $requestedAmount,
                $savedMethodId,
                null,
                true,
                $requestIdentity,
                (string) $demoResult
            );
        }

        if ($savedMethodId !== null) {
            $savedMethod = $paymentMethods->findForUser($savedMethodId, $customerId);
            if ($savedMethod === null) {
                throw new \InvalidArgumentException('Phương thức thanh toán không hợp lệ hoặc đã bị xóa.');
            }
        }

        $remaining = $this->remainingBalance($invoice);
        if (
            $remaining <= 0
            || $invoice['status'] === 'paid'
            || $invoice['status'] === 'cancelled'
            || $requestedAmount !== $remaining
        ) {
            throw new \InvalidArgumentException('Số dư hóa đơn đã thay đổi. Tải lại trang và thử lại.');
        }

        $txCode = 'DEMO-' . $invoiceId . '-' . $paymentKey;
        $result = $invoiceModel->recordPayment(
            (int) $invoice['ticket_id'],
            'online',
            $requestedAmount,
            $txCode,
            $demoResult === 'success' ? 'success' : 'failed',
            $paymentKey,
            $fingerprint
        );

        if ($result['payment_status'] === 'success') {
            flash(
                'success',
                $result['idempotent_replay']
                    ? 'Yêu cầu thanh toán Demo này đã được xử lý thành công.'
                    : 'Thanh toán Demo thành công! Hóa đơn đã được cập nhật.'
            );
        } else {
            flash(
                'error',
                $savedMethodId !== null
                    ? 'Thanh toán Demo thất bại. Phương thức thẻ đã được lưu; bạn có thể chọn lại để thử giao dịch mới.'
                    : 'Thanh toán Demo thất bại. Bạn có thể thử lại bằng một yêu cầu mới.'
            );
        }
    }

    private function flashExistingDemoPayment(string $status): void
    {
        if ($status === 'success') {
            flash('success', 'Yêu cầu thanh toán Demo này đã được xử lý thành công.');
            return;
        }

        flash('error', 'Yêu cầu thanh toán Demo này đã được xử lý thất bại. Hãy tạo yêu cầu mới để thử lại.');
    }

    /**
     * @param array<string, mixed> $input
     * @return array{brand: string, last_four: string, fingerprint: string}
     */
    private function validatedDemoCard(array $input): array
    {
        $billingName = is_string($input['billing_name'] ?? null) ? trim($input['billing_name']) : '';
        $billingAddress = is_string($input['billing_address'] ?? null) ? trim($input['billing_address']) : '';
        $cardNumber = is_string($input['card_number'] ?? null)
            ? preg_replace('/\D/', '', $input['card_number'])
            : '';
        $expiry = is_string($input['card_expiry'] ?? null) ? trim($input['card_expiry']) : '';
        $cvc = is_string($input['card_cvc'] ?? null) ? trim($input['card_cvc']) : '';

        if ($billingName === '') {
            throw new DemoCardFieldValidationException('billing_name', 'Vui lòng nhập tên chủ thẻ.');
        }
        if (mb_strlen($billingName, 'UTF-8') > 100) {
            throw new DemoCardFieldValidationException('billing_name', 'Tên chủ thẻ không được vượt quá 100 ký tự.');
        }
        if ($billingAddress === '') {
            throw new DemoCardFieldValidationException('billing_address', 'Vui lòng nhập địa chỉ thanh toán Demo.');
        }
        if (mb_strlen($billingAddress, 'UTF-8') > 255) {
            throw new DemoCardFieldValidationException('billing_address', 'Địa chỉ thanh toán không được vượt quá 255 ký tự.');
        }
        $rawCardNumber = is_string($input['card_number'] ?? null) ? $input['card_number'] : '';
        if (strlen($rawCardNumber) > 19 || !is_string($cardNumber) || !preg_match('/\A[0-9]{13,16}\z/', $cardNumber)) {
            throw new DemoCardFieldValidationException('card_number', 'Số thẻ Demo phải gồm từ 13 đến 16 chữ số.');
        }
        if (!preg_match('/\A(0[1-9]|1[0-2])\s*\/\s*([0-9]{2})\z/', $expiry, $expiryParts)) {
            throw new DemoCardFieldValidationException('card_expiry', 'Ngày hết hạn Demo phải đúng định dạng MM / YY.');
        }
        $expiryYear = 2000 + (int) $expiryParts[2];
        $expiryMonth = (int) $expiryParts[1];
        $currentYear = (int) date('Y');
        $currentMonth = (int) date('n');
        if ($expiryYear < $currentYear || ($expiryYear === $currentYear && $expiryMonth < $currentMonth)) {
            throw new DemoCardFieldValidationException('card_expiry', 'Thẻ Demo đã hết hạn.');
        }
        $brand = $this->demoCardBrand($cardNumber);
        if ($brand === null) {
            throw new DemoCardFieldValidationException('card_number', 'Số thẻ không thuộc các thương hiệu Demo được hỗ trợ.');
        }
        $cvcLength = $brand === 'American Express' ? 4 : 3;
        if (!preg_match('/\A[0-9]{' . $cvcLength . '}\z/', $cvc)) {
            throw new DemoCardFieldValidationException('card_cvc', 'Mã bảo mật Demo không đúng số chữ số của thương hiệu thẻ.');
        }
        if (!$this->hasValidCardChecksum($cardNumber)) {
            throw new DemoCardFieldValidationException('card_number', 'Số thẻ Demo không hợp lệ.');
        }

        $cardFingerprint = hash_hmac(
            'sha256',
            serialize([
                'billing_name' => $billingName,
                'billing_address' => $billingAddress,
                'card_number' => $cardNumber,
                'expiry' => sprintf('%02d/%02d', $expiryMonth, (int) $expiryParts[2]),
                'cvc' => $cvc,
            ]),
            $this->demoRequestFingerprintKey()
        );

        return [
            'brand' => $brand,
            'last_four' => substr($cardNumber, -4),
            'fingerprint' => $cardFingerprint,
        ];
    }

    private function demoRequestFingerprintKey(): string
    {
        $key = $_SESSION['demo_payment_fingerprint_key'] ?? null;
        if (!is_string($key) || !preg_match('/\A[a-f0-9]{64}\z/', $key)) {
            $key = bin2hex(random_bytes(32));
            $_SESSION['demo_payment_fingerprint_key'] = $key;
        }

        $binaryKey = hex2bin($key);
        if ($binaryKey === false) {
            throw new \RuntimeException('Unable to initialize the Demo payment fingerprint key.');
        }

        return $binaryKey;
    }

    private function demoCardRequestIdentity(string $requestIdentity, string $cardFingerprint): string
    {
        return hash_hmac(
            'sha256',
            $requestIdentity . ':' . $cardFingerprint,
            $this->demoRequestFingerprintKey()
        );
    }

    private function hasValidCardChecksum(string $number): bool
    {
        $sum = 0;
        $doubleDigit = false;
        for ($index = strlen($number) - 1; $index >= 0; $index--) {
            $digit = (int) $number[$index];
            if ($doubleDigit) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
            $doubleDigit = !$doubleDigit;
        }

        return $sum % 10 === 0;
    }

    private function demoCardBrand(string $number): ?string
    {
        if (preg_match('/\A4(?:[0-9]{12}|[0-9]{15})\z/', $number)) {
            return 'Visa';
        }
        if (preg_match('/\A5[1-5][0-9]{14}\z/', $number)) {
            return 'Mastercard';
        }
        if (preg_match('/\A3[47][0-9]{13}\z/', $number)) {
            return 'American Express';
        }
        if (preg_match('/\A(?:6011|65[0-9]{2})[0-9]{12}\z/', $number)) {
            return 'Discover';
        }

        return null;
    }

    /**
     * @param array{brand: string, last_four: string, fingerprint: string}|null $card
     */
    private function demoPaymentFingerprint(
        int $invoiceId,
        int $amount,
        ?int $savedMethodId,
        ?array $card,
        bool $saveNewMethod,
        ?string $requestIdentity,
        string $demoResult
    ): string {
        return hash('sha256', json_encode([
            'invoice_id' => $invoiceId,
            'amount' => number_format($amount, 2, '.', ''),
            'payment_method' => 'online',
            'payment_method_id' => $savedMethodId,
            'card_brand' => $card['brand'] ?? null,
            'last_four' => $card['last_four'] ?? null,
            'card_fingerprint' => $card['fingerprint'] ?? null,
            'card_request_identity' => $requestIdentity,
            'save_method' => $saveNewMethod,
            'demo_result' => $demoResult,
        ], JSON_THROW_ON_ERROR));
    }

    private function requestAmount(mixed $value): ?int
    {
        if (!is_string($value) || !preg_match('/\A[0-9]+(?:\.[0-9]{2})\z/', $value)) {
            return null;
        }

        $amount = parseVndAmount($value);

        return $amount === null || $amount <= 0 ? null : $amount;
    }

    private function requestKey(mixed $value): ?string
    {
        return is_string($value) && preg_match('/\A[a-f0-9]{64}\z/', $value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $invoice
     */
    private function remainingBalance(array $invoice): int
    {
        $totalAmount = parseVndAmount($invoice['total_amount']);
        $amountPaid = parseVndAmount($invoice['amount_paid']);
        if ($totalAmount === null || $amountPaid === null) {
            throw new \InvalidArgumentException('Dữ liệu hóa đơn không phải số tiền VND nguyên.');
        }

        return max(0, $totalAmount - $amountPaid);
    }

    private function paymentMethodError(string $message, int $status, ?string $field = null): Response
    {
        $payload = [
            'success' => false,
            'error' => $message,
        ];
        if ($field !== null) {
            $payload['field'] = $field;
        }

        return Response::json(json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $status);
    }

    public function repairs(Request $request): Response
    {
        $customerId = (int) $_SESSION['user_id'];
        $pdo = Database::connection($this->databaseConfig);
        $tickets = (new MaintenanceTicket($pdo))->listForCustomer($customerId);

        return $this->view('customer/appointments/repairs', [
            'tickets' => $tickets,
            'ticketStatuses' => MaintenanceTicket::STATUS_LABELS,
            'itemStatuses' => MaintenanceTicket::ITEM_STATUS_LABELS,
            'invoiceStatuses' => Invoice::STATUS_LABELS,
            'garage' => $this->garage,
        ]);
    }
}
