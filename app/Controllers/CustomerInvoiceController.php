<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\Review;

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
        ]);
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
                $invoiceModel->recordPayment(
                    (int) $invoice['ticket_id'],
                    'cash',
                    $remaining,
                    'CASH-' . $invoice['invoice_code'],
                    'pending'
                );
                flash('success', 'Đã ghi nhận yêu cầu thanh toán tiền mặt tại gara. Vui lòng thanh toán tại quầy thu ngân.');
            } else {
                $billingName = trim((string) $request->input('billing_name', ''));
                $cardNumber = preg_replace('/\s+/', '', (string) $request->input('card_number', ''));
                $cardExpiry = trim((string) $request->input('card_expiry', ''));
                $cardCvc = trim((string) $request->input('card_cvc', ''));

                if ($billingName === '' || $cardNumber === '' || strlen($cardNumber) < 12 || $cardExpiry === '' || $cardCvc === '') {
                    flash('error', 'Vui lòng nhập đầy đủ thông tin thanh toán online (Họ tên, Số thẻ, Ngày hết hạn và Mã bảo mật).');

                    return Response::redirect(url('invoices/' . $invoiceId));
                }

                $txCode = 'ONLINE-' . $invoice['invoice_code'] . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                $invoiceModel->recordPayment(
                    (int) $invoice['ticket_id'],
                    'bank_transfer',
                    $remaining,
                    $txCode,
                    'success'
                );
                flash('success', 'Giao dịch thanh toán demo đã được mô phỏng thành công; hệ thống không xác minh giao dịch ngân hàng thực.');
            }
        } catch (\InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());
        } catch (\PDOException $exception) {
            error_log('Customer invoice payment failed: ' . $exception->getMessage());
            flash('error', 'Không thể xử lý thanh toán lúc này. Vui lòng thử lại.');
        }

        return Response::redirect(url('invoices/' . $invoiceId));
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
