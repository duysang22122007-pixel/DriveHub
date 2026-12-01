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
        ]);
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
