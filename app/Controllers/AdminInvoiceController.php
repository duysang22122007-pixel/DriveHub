<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Invoice;
use App\Models\Review;
use DateTimeImmutable;
use Throwable;

final class AdminInvoiceController extends Controller
{
    private const PAGE_SIZE = 20;

    /**
     * @param array<string, string|int> $databaseConfig
     */
    public function __construct(private readonly array $databaseConfig)
    {
    }

    public function index(Request $request): Response
    {
        $keywordInput = $request->input('q', '');
        $keyword = is_string($keywordInput) ? trim($keywordInput) : '';
        $status = is_string($request->input('status', '')) ? (string) $request->input('status', '') : '';
        if ($status !== '' && !array_key_exists($status, Invoice::STATUS_LABELS)) {
            $status = '';
        }

        $errors = [];
        $fromDate = is_string($request->input('from_date', '')) ? trim((string) $request->input('from_date', '')) : '';
        $toDate = is_string($request->input('to_date', '')) ? trim((string) $request->input('to_date', '')) : '';
        if ($fromDate !== '' && !$this->isValidDate($fromDate)) {
            $errors[] = 'Ngày bắt đầu lọc không hợp lệ.';
            $fromDate = '';
        }
        if ($toDate !== '' && !$this->isValidDate($toDate)) {
            $errors[] = 'Ngày kết thúc lọc không hợp lệ.';
            $toDate = '';
        }

        $pageInput = filter_var($request->input('page', 1), FILTER_VALIDATE_INT);
        $page = $pageInput === false || $pageInput < 1 ? 1 : $pageInput;

        $model = new Invoice(Database::connection($this->databaseConfig));
        $summary = $model->adminSummary();
        $pageData = $model->adminPage(
            $keyword,
            $status === '' ? null : $status,
            $fromDate === '' ? null : $fromDate,
            $toDate === '' ? null : $toDate,
            $page,
            self::PAGE_SIZE
        );
        $pageCount = max(1, (int) ceil($pageData['total'] / self::PAGE_SIZE));

        return $this->view('admin/invoices/index', [
            'invoices' => $pageData['items'],
            'total' => $pageData['total'],
            'summary' => $summary,
            'pendingTickets' => $model->ticketsWithoutInvoice(),
            'page' => $page,
            'pageCount' => $pageCount,
            'q' => $keyword,
            'statusFilter' => $status,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'statuses' => Invoice::STATUS_LABELS,
            'errors' => $errors,
            'success' => flash('success'),
            'error' => flash('error'),
        ]);
    }

    public function store(Request $request): Response
    {
        $ticketId = filter_var($request->input('ticket_id'), FILTER_VALIDATE_INT);
        $discount = filter_var($request->input('discount', 0), FILTER_VALIDATE_FLOAT);
        if ($ticketId === false || $ticketId < 1 || $discount === false || $discount < 0) {
            flash('error', 'Vui lòng chọn phiếu sửa chữa hợp lệ và mức giảm giá không âm.');

            return Response::redirect(url('admin/invoices'));
        }

        try {
            $invoiceId = (new Invoice(Database::connection($this->databaseConfig)))
                ->createOrSyncFromTicket((int) $ticketId, (float) $discount);
            flash('success', 'Đã lập hóa đơn từ phiếu sửa chữa.');

            return Response::redirect(url('admin/invoices/' . $invoiceId));
        } catch (Throwable $e) {
            flash('error', 'Không thể lập hóa đơn: ' . $e->getMessage());

            return Response::redirect(url('admin/invoices'));
        }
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

        $pdo = Database::connection($this->databaseConfig);
        $model = new Invoice($pdo);
        $invoice = $model->findByIdForAdmin((int) $invoiceId);
        if ($invoice === null) {
            return Response::notFound();
        }

        return $this->view('admin/invoices/show', [
            'invoice' => $invoice,
            'details' => $model->getDetails((int) $invoiceId),
            'payments' => $model->getPayments((int) $invoiceId),
            'invoiceStatuses' => Invoice::STATUS_LABELS,
            'paymentMethods' => Invoice::PAYMENT_METHOD_LABELS,
            'paymentStatuses' => Invoice::PAYMENT_STATUS_LABELS,
            'review' => (new Review($pdo))->findByTicketId((int) $invoice['ticket_id']),
            'success' => flash('success'),
            'error' => flash('error'),
        ]);
    }

    /**
     * @param array<string, string> $parameters
     */
    public function sync(Request $request, array $parameters): Response
    {
        $invoiceId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($invoiceId === false || $invoiceId < 1) {
            return Response::notFound();
        }

        $discount = filter_var($request->input('discount', 0), FILTER_VALIDATE_FLOAT);
        if ($discount === false || $discount < 0) {
            flash('error', 'Số tiền giảm giá không hợp lệ.');

            return Response::redirect(url('admin/invoices/' . $invoiceId));
        }

        $model = new Invoice(Database::connection($this->databaseConfig));
        $invoice = $model->findByIdForAdmin((int) $invoiceId);
        if ($invoice === null) {
            return Response::notFound();
        }

        try {
            $model->createOrSyncFromTicket((int) $invoice['ticket_id'], (float) $discount);
            flash('success', 'Đã tính lại tổng tiền và đồng bộ chi tiết hóa đơn.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }

        return Response::redirect(url('admin/invoices/' . $invoiceId));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function recordPayment(Request $request, array $parameters): Response
    {
        $invoiceId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($invoiceId === false || $invoiceId < 1) {
            return Response::notFound();
        }

        $model = new Invoice(Database::connection($this->databaseConfig));
        $invoice = $model->findByIdForAdmin((int) $invoiceId);
        if ($invoice === null) {
            return Response::notFound();
        }

        $method = (string) $request->input('payment_method', 'cash');
        $paymentStatus = (string) $request->input('payment_status', 'success');
        $amount = filter_var($request->input('amount', 0), FILTER_VALIDATE_FLOAT);
        $transactionCode = is_string($request->input('transaction_code')) ? $request->input('transaction_code') : null;

        if ($amount === false || $amount <= 0) {
            flash('error', 'Vui lòng nhập số tiền thanh toán lớn hơn 0.');

            return Response::redirect(url('admin/invoices/' . $invoiceId));
        }

        try {
            $result = $model->recordPayment(
                (int) $invoice['ticket_id'],
                $method,
                (float) $amount,
                $transactionCode,
                $paymentStatus
            );
            if ($result['payment_status'] === 'pending') {
                flash('success', 'Đã ghi nhận giao dịch chờ xác nhận thanh toán.');
            } elseif ($result['invoice_status'] === 'paid') {
                flash('success', $result['review_sent']
                    ? 'Đã xác nhận thanh toán đủ và gửi biểu mẫu đánh giá cho khách hàng.'
                    : 'Đã xác nhận thanh toán đủ hóa đơn.');
            } else {
                flash('success', 'Đã ghi nhận thanh toán một phần.');
            }
        } catch (Throwable $e) {
            flash('error', 'Lỗi ghi nhận thanh toán: ' . $e->getMessage());
        }

        return Response::redirect(url('admin/invoices/' . $invoiceId));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function updatePaymentStatus(Request $request, array $parameters): Response
    {
        $invoiceId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        $paymentId = filter_var($parameters['paymentId'] ?? null, FILTER_VALIDATE_INT);
        if ($invoiceId === false || $invoiceId < 1 || $paymentId === false || $paymentId < 1) {
            return Response::notFound();
        }

        $newStatus = (string) $request->input('status', '');
        try {
            $result = (new Invoice(Database::connection($this->databaseConfig)))->updatePaymentStatus(
                (int) $paymentId,
                $newStatus,
                null,
                (int) $invoiceId
            );
            $statusLabel = Invoice::PAYMENT_STATUS_LABELS[$newStatus] ?? $newStatus;
            $invLabel = Invoice::STATUS_LABELS[$result['invoice_status']] ?? $result['invoice_status'];
            flash('success', 'Đã cập nhật giao dịch sang "' . $statusLabel . '" · Trạng thái hóa đơn: ' . $invLabel . '.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }

        return Response::redirect(url('admin/invoices/' . $invoiceId));
    }

    /**
     * @param array<string, string> $parameters
     */
    public function updateStatus(Request $request, array $parameters): Response
    {
        $invoiceId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($invoiceId === false || $invoiceId < 1) {
            return Response::notFound();
        }

        $newStatus = (string) $request->input('status', '');
        try {
            $finalStatus = (new Invoice(Database::connection($this->databaseConfig)))
                ->updateInvoiceStatus((int) $invoiceId, $newStatus);
            flash('success', 'Đã cập nhật trạng thái hóa đơn: ' . (Invoice::STATUS_LABELS[$finalStatus] ?? $finalStatus) . '.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }

        return Response::redirect(url('admin/invoices/' . $invoiceId));
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date)) {
            return false;
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $parsed->format('Y-m-d') === $date;
    }
}
