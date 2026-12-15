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
use App\Models\Service;
use DateTimeImmutable;
use InvalidArgumentException;
use PDOException;
use Throwable;

final class AdminTicketController extends Controller
{
    private const PAGE_SIZE = 20;

    /**
     * @param array<string, string|int> $databaseConfig
     */
    public function __construct(private readonly array $databaseConfig)
    {
    }

    /**
     * Danh sách phiếu sửa chữa
     */
    public function index(Request $request): Response
    {
        $keyword = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', '');
        $date = trim((string) $request->input('date', ''));

        if ($status !== '' && !array_key_exists($status, MaintenanceTicket::STATUS_LABELS)) {
            $status = '';
        }

        $pageInput = filter_var($request->input('page', 1), FILTER_VALIDATE_INT);
        $page = $pageInput === false || $pageInput < 1 ? 1 : $pageInput;

        $model = new MaintenanceTicket(Database::connection($this->databaseConfig));
        $pageData = $model->adminPage(
            $keyword,
            $status === '' ? null : $status,
            $date === '' ? null : $date,
            $page,
            self::PAGE_SIZE
        );

        $pageCount = max(1, (int) ceil($pageData['total'] / self::PAGE_SIZE));

        return $this->view('admin/tickets/index', [
            'tickets' => $pageData['items'],
            'total' => $pageData['total'],
            'page' => $page,
            'pageCount' => $pageCount,
            'q' => $keyword,
            'statusFilter' => $status,
            'dateFilter' => $date,
            'statuses' => MaintenanceTicket::STATUS_LABELS,
            'success' => flash('success'),
            'error' => flash('error'),
        ]);
    }

    /**
     * Form tạo phiếu sửa chữa
     */
    public function create(Request $request): Response
    {
        $pdo = Database::connection($this->databaseConfig);
        $model = new MaintenanceTicket($pdo);
        $availableAppointments = $model->listAppointmentsReadyForTicket();

        $selectedAppointmentId = filter_var($request->input('appointment_id'), FILTER_VALIDATE_INT);
        $selectedAppointment = null;

        if ($selectedAppointmentId !== false && $selectedAppointmentId > 0) {
            $selectedAppointment = $model->findAppointmentReadyForTicket((int) $selectedAppointmentId);
        }

        $appointmentIds = array_map(
            static fn (array $app): int => (int) $app['id'],
            $availableAppointments
        );
        if ($selectedAppointment !== null) {
            $appointmentIds[] = (int) $selectedAppointment['id'];
        }

        $appointmentServicesMap = $model->getAppointmentServicesMap($appointmentIds);
        $services = (new Service($pdo))->searchActive();

        return $this->view('admin/tickets/create', [
            'availableAppointments' => $availableAppointments,
            'selectedAppointment' => $selectedAppointment,
            'selectedId' => $selectedAppointment !== null ? (int) $selectedAppointment['id'] : ($selectedAppointmentId ?: null),
            'services' => $services,
            'appointmentServicesMap' => $appointmentServicesMap,
            'success' => flash('success'),
            'error' => flash('error'),
        ]);
    }

    /**
     * Xử lý tạo phiếu sửa chữa
     */
    public function store(Request $request): Response
    {
        $appointmentId = filter_var($request->input('appointment_id'), FILTER_VALIDATE_INT);
        $mileage = filter_var($request->input('mileage', 0), FILTER_VALIDATE_INT);
        $initialCondition = (string) $request->input('initial_condition', '');
        $diagnosis = (string) $request->input('diagnosis', '');
        $hasServiceRows = (string) $request->input('has_service_rows', '') === '1';
        $rawItems = $request->input('items', []);
        $adminId = (int) ($_SESSION['user_id'] ?? 0);

        if ($appointmentId === false || $appointmentId < 1) {
            flash('error', 'Vui lòng chọn lịch hẹn hợp lệ để tạo phiếu sửa chữa.');

            return Response::redirect(url('admin/tickets/create?appointment_id=' . (int) $appointmentId));
        }

        $items = [];
        if (is_array($rawItems)) {
            foreach ($rawItems as $rawItem) {
                if (!is_array($rawItem)) {
                    continue;
                }

                $serviceId = filter_var($rawItem['service_id'] ?? null, FILTER_VALIDATE_INT);
                $itemName = trim((string) ($rawItem['item_name'] ?? ''));
                $description = trim((string) ($rawItem['description'] ?? ''));
                $quantity = filter_var($rawItem['quantity'] ?? 1, FILTER_VALIDATE_INT);
                $unitPrice = parseVndAmount($rawItem['unit_price'] ?? 0);
                $note = trim((string) ($rawItem['note'] ?? ''));

                if ($itemName === '' && ($serviceId === false || $serviceId < 1)) {
                    continue;
                }
                if ($unitPrice === null || $unitPrice > 9999999999) {
                    flash('error', 'Đơn giá hạng mục phải là số nguyên VND không vượt quá 9.999.999.999 ₫.');

                    return Response::redirect(url('admin/tickets/create'));
                }

                $items[] = [
                    'service_id' => ($serviceId !== false && $serviceId > 0) ? (int) $serviceId : null,
                    'item_name' => $itemName,
                    'description' => $description !== '' ? $description : null,
                    'quantity' => ($quantity !== false && $quantity > 0) ? (int) $quantity : 1,
                    'unit_price' => $unitPrice,
                    'note' => $note !== '' ? $note : null,
                ];
            }
        }

        try {
            $model = new MaintenanceTicket(Database::connection($this->databaseConfig));
            $ticketId = $model->createTicket([
                'appointment_id' => $appointmentId,
                'admin_id' => $adminId,
                'mileage' => max(0, (int) $mileage),
                'initial_condition' => $initialCondition,
                'diagnosis' => $diagnosis,
                'items' => $items,
                'use_submitted_items' => $hasServiceRows,
            ]);

            flash('success', 'Đã khởi tạo phiếu sửa chữa thành công!');

            return Response::redirect(url('admin/tickets/' . $ticketId));
        } catch (Throwable $e) {
            flash('error', 'Lỗi tạo phiếu sửa chữa: ' . $e->getMessage());

            return Response::redirect(url('admin/tickets/create?appointment_id=' . $appointmentId));
        }
    }

    /**
     * Chi tiết phiếu sửa chữa
     *
     * @param array<string, string> $parameters
     */
    public function show(Request $request, array $parameters): Response
    {
        $id = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return Response::notFound();
        }

        $pdo = Database::connection($this->databaseConfig);
        $model = new MaintenanceTicket($pdo);
        $ticket = $model->findById($id);
        if (!$ticket) {
            return Response::notFound();
        }

        $items = $model->getItems($id);
        $histories = $model->getHistories($id);

        $serviceModel = new Service($pdo);
        $services = $serviceModel->searchActive();

        $totalCost = array_sum(array_map(
            static fn (array $i): float => (float) ($i['line_total'] ?? 0),
            array_filter($items, static fn (array $item): bool => $item['status'] !== 'skipped')
        ));

        $invoiceModel = new Invoice($pdo);
        $invoice = $invoiceModel->findByTicketId($id);
        $attachedServiceIds = array_values(array_unique(array_map(
            static fn (array $item): int => (int) $item['service_id'],
            array_filter($items, static fn (array $item): bool => $item['service_id'] !== null)
        )));
        $canEditItems = !in_array($ticket['status'], ['completed', 'cancelled'], true)
            && ($invoice === null || (
                $invoice['status'] === 'unpaid'
                && (float) $invoice['amount_paid'] <= 0
            ));
        $invoiceDetails = $invoice !== null ? $invoiceModel->getDetails((int) $invoice['id']) : [];
        $payments = $invoice !== null ? $invoiceModel->getPayments((int) $invoice['id']) : [];
        $reviewRequestSentAt = $invoiceModel->reviewRequestSentAt($id);
        $review = (new Review($pdo))->findByTicketId($id);

        return $this->view('admin/tickets/show', [
            'ticket' => $ticket,
            'items' => $items,
            'attachedServiceIds' => $attachedServiceIds,
            'canEditItems' => $canEditItems,
            'histories' => $histories,
            'services' => $services,
            'totalCost' => $totalCost,
            'invoice' => $invoice,
            'invoiceDetails' => $invoiceDetails,
            'payments' => $payments,
            'invoiceStatuses' => Invoice::STATUS_LABELS,
            'paymentMethods' => Invoice::PAYMENT_METHOD_LABELS,
            'paymentStatuses' => Invoice::PAYMENT_STATUS_LABELS,
            'reviewRequestSentAt' => $reviewRequestSentAt,
            'review' => $review,
            'statuses' => MaintenanceTicket::STATUS_LABELS,
            'allowedStatusTransitions' => MaintenanceTicket::allowedStatusTransitions((string) $ticket['status']),
            'itemStatuses' => MaintenanceTicket::ITEM_STATUS_LABELS,
            'success' => flash('success'),
            'error' => flash('error'),
        ]);
    }

    /**
     * Cập nhật thông tin chẩn đoán lỗi & số km tiếp nhận
     *
     * @param array<string, string> $parameters
     */
    public function updateDiagnosis(Request $request, array $parameters): Response
    {
        $id = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return Response::notFound();
        }

        $mileage = filter_var($request->input('mileage', 0), FILTER_VALIDATE_INT);
        $initialCondition = (string) $request->input('initial_condition', '');
        $diagnosis = (string) $request->input('diagnosis', '');
        $result = (string) $request->input('result', '');

        try {
            $model = new MaintenanceTicket(Database::connection($this->databaseConfig));
            $model->updateDiagnosisAndMileage(
                $id,
                max(0, (int) $mileage),
                $initialCondition,
                $diagnosis,
                $result
            );

            flash('success', 'Đã cập nhật thông tin chẩn đoán và số km tiếp nhận.');
        } catch (Throwable $e) {
            flash('error', 'Lỗi cập nhật chẩn đoán: ' . $e->getMessage());
        }

        return Response::redirect(url('admin/tickets/' . $id));
    }

    /**
     * Cập nhật trạng thái sửa chữa & số km khi hoàn thành
     *
     * @param array<string, string> $parameters
     */
    public function updateStatus(Request $request, array $parameters): Response
    {
        $id = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return Response::notFound();
        }

        $newStatus = (string) $request->input('status', '');
        $description = (string) $request->input('description', '');
        $rawCancellationReason = $request->input('cancellation_reason', '');
        $cancellationReason = is_string($rawCancellationReason) ? $rawCancellationReason : '';
        $completedMileage = filter_var($request->input('completed_mileage'), FILTER_VALIDATE_INT);
        $adminId = (int) ($_SESSION['user_id'] ?? 0);

        try {
            $model = new MaintenanceTicket(Database::connection($this->databaseConfig));
            $model->updateStatus(
                $id,
                $adminId,
                $newStatus,
                $description,
                $completedMileage !== false && $completedMileage > 0 ? (int) $completedMileage : null,
                $cancellationReason
            );

            flash('success', 'Đã cập nhật trạng thái tiến độ sửa chữa.');
        } catch (Throwable $e) {
            flash('error', 'Lỗi cập nhật trạng thái: ' . $e->getMessage());
        }

        return Response::redirect(url('admin/tickets/' . $id));
    }

    /**
     * Thêm hạng mục sửa chữa
     *
     * @param array<string, string> $parameters
     */
    public function addItem(Request $request, array $parameters): Response
    {
        $id = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return Response::notFound();
        }

        $serviceIdInput = $request->input('service_id');
        $serviceId = $serviceIdInput === null || $serviceIdInput === ''
            ? null
            : filter_var($serviceIdInput, FILTER_VALIDATE_INT);
        $itemName = trim((string) $request->input('item_name', ''));
        $description = trim((string) $request->input('description', ''));
        $quantity = filter_var($request->input('quantity', 1), FILTER_VALIDATE_INT);
        $unitPrice = parseVndAmount($request->input('unit_price', 0));
        $note = trim((string) $request->input('note', ''));

        if (
            $itemName === ''
            || ($serviceIdInput !== null && $serviceIdInput !== '' && ($serviceId === false || $serviceId < 1))
            || $quantity === false
            || $quantity < 1
            || $unitPrice === null
            || $unitPrice < 0
            || $unitPrice > 9999999999
        ) {
            flash('error', 'Tên, số lượng hoặc đơn giá hạng mục không hợp lệ.');

            return Response::redirect(url('admin/tickets/' . $id));
        }

        try {
            $model = new MaintenanceTicket(Database::connection($this->databaseConfig));
            $model->addItem(
                $id,
                $serviceId === null ? null : (int) $serviceId,
                $itemName,
                $description !== '' ? $description : null,
                (int) $quantity,
                $unitPrice,
                $note !== '' ? $note : null
            );

            flash('success', 'Đã thêm hạng mục sửa chữa thành công.');
        } catch (Throwable $e) {
            flash('error', 'Lỗi thêm hạng mục: ' . $e->getMessage());
        }

        return Response::redirect(url('admin/tickets/' . $id));
    }

    /**
     * Add multiple catalog services to a repair ticket.
     *
     * @param array<string, string> $parameters
     */
    public function addServices(Request $request, array $parameters): Response
    {
        $ticketId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($ticketId === false || $ticketId < 1) {
            return Response::notFound();
        }

        $serviceIds = $request->input('service_ids');
        $quantities = $request->input('service_quantities', []);
        if (!is_array($serviceIds) || $serviceIds === [] || count($serviceIds) > 100 || !is_array($quantities)) {
            flash('error', 'Hãy chọn từ 1 đến 100 dịch vụ hợp lệ.');

            return Response::redirect(url('admin/tickets/' . $ticketId));
        }

        $serviceQuantities = [];
        foreach ($serviceIds as $rawServiceId) {
            $serviceId = filter_var($rawServiceId, FILTER_VALIDATE_INT);
            if ($serviceId === false || $serviceId < 1) {
                flash('error', 'Một hoặc nhiều dịch vụ được chọn không hợp lệ.');

                return Response::redirect(url('admin/tickets/' . $ticketId));
            }
            if (array_key_exists($serviceId, $serviceQuantities)) {
                flash('error', 'Không thể chọn trùng một dịch vụ trong cùng một lần thêm.');

                return Response::redirect(url('admin/tickets/' . $ticketId));
            }

            $quantity = filter_var($quantities[$serviceId] ?? null, FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity < 1) {
                flash('error', 'Số lượng dịch vụ phải là số nguyên lớn hơn 0.');

                return Response::redirect(url('admin/tickets/' . $ticketId));
            }
            $serviceQuantities[(int) $serviceId] = (int) $quantity;
        }

        try {
            $model = new MaintenanceTicket(Database::connection($this->databaseConfig));
            $addedCount = $model->addServicesToTicket((int) $ticketId, $serviceQuantities);
            flash('success', 'Đã thêm ' . $addedCount . ' dịch vụ vào phiếu sửa chữa.');
        } catch (Throwable $e) {
            flash('error', 'Lỗi thêm dịch vụ: ' . $e->getMessage());
        }

        return Response::redirect(url('admin/tickets/' . $ticketId));
    }

    /**
     * Cập nhật hạng mục sửa chữa
     *
     * @param array<string, string> $parameters
     */
    public function updateItem(Request $request, array $parameters): Response
    {
        $ticketId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        $itemId = filter_var($parameters['itemId'] ?? null, FILTER_VALIDATE_INT);
        if ($ticketId === false || $ticketId < 1 || $itemId === false || $itemId < 1) {
            return Response::notFound();
        }

        $itemName = trim((string) $request->input('item_name', ''));
        $description = trim((string) $request->input('description', ''));
        $quantity = filter_var($request->input('quantity', 1), FILTER_VALIDATE_INT);
        $unitPrice = parseVndAmount($request->input('unit_price', 0));
        $status = (string) $request->input('status', 'pending');
        $note = trim((string) $request->input('note', ''));

        if (
            $itemName === ''
            || $quantity === false
            || $quantity < 1
            || $unitPrice === null
            || $unitPrice < 0
            || $unitPrice > 9999999999
            || !array_key_exists($status, MaintenanceTicket::ITEM_STATUS_LABELS)
        ) {
            flash('error', 'Tên, số lượng, đơn giá hoặc trạng thái hạng mục không hợp lệ.');

            return Response::redirect(url('admin/tickets/' . $ticketId));
        }

        try {
            $model = new MaintenanceTicket(Database::connection($this->databaseConfig));
            $model->updateItem(
                (int) $itemId,
                (int) $ticketId,
                $itemName,
                $description !== '' ? $description : null,
                (int) $quantity,
                $unitPrice,
                $status,
                $note !== '' ? $note : null
            );

            flash('success', 'Đã cập nhật hạng mục sửa chữa.');
        } catch (Throwable $e) {
            flash('error', 'Lỗi cập nhật hạng mục: ' . $e->getMessage());
        }

        return Response::redirect(url('admin/tickets/' . $ticketId));
    }

    /**
     * Xóa hạng mục sửa chữa
     *
     * @param array<string, string> $parameters
     */
    public function deleteItem(Request $request, array $parameters): Response
    {
        $ticketId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        $itemId = filter_var($parameters['itemId'] ?? null, FILTER_VALIDATE_INT);
        if ($ticketId === false || $ticketId < 1 || $itemId === false || $itemId < 1) {
            return Response::notFound();
        }

        try {
            $model = new MaintenanceTicket(Database::connection($this->databaseConfig));
            $model->deleteItem((int) $itemId, (int) $ticketId);
            flash('success', 'Đã xóa hạng mục khỏi phiếu sửa chữa.');
        } catch (Throwable $e) {
            flash('error', 'Lỗi xóa hạng mục: ' . $e->getMessage());
        }

        return Response::redirect(url('admin/tickets/' . $ticketId));
    }

    /**
     * Tạo mới hoặc đồng bộ hóa đơn từ phiếu sửa chữa
     *
     * @param array<string, string> $parameters
     */
    public function createInvoice(Request $request, array $parameters): Response
    {
        $ticketId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($ticketId === false || $ticketId < 1) {
            return Response::notFound();
        }

        $discount = parseVndAmount($request->input('discount', 0));
        if ($discount === null || $discount < 0) {
            flash('error', 'Số tiền giảm giá không hợp lệ.');

            return Response::redirect(url('admin/tickets/' . $ticketId));
        }

        try {
            $invoiceModel = new Invoice(Database::connection($this->databaseConfig));
            $invoiceModel->createOrSyncFromTicket((int) $ticketId, $discount);
            flash('success', 'Đã lập / cập nhật hóa đơn cho phiếu sửa chữa.');
        } catch (Throwable $e) {
            flash('error', 'Không thể lập hóa đơn: ' . $e->getMessage());
        }

        return Response::redirect(url('admin/tickets/' . $ticketId));
    }

    /**
     * Ghi nhận thanh toán và tự động gửi biểu mẫu đánh giá khi thanh toán đủ
     *
     * @param array<string, string> $parameters
     */
    public function recordPayment(Request $request, array $parameters): Response
    {
        $ticketId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($ticketId === false || $ticketId < 1) {
            return Response::notFound();
        }

        $method = (string) $request->input('payment_method', 'cash');
        $paymentStatus = (string) $request->input('payment_status', 'success');
        $amount = parseVndAmount($request->input('amount', 0));
        $transactionCode = is_string($request->input('transaction_code')) ? $request->input('transaction_code') : null;

        if ($amount === null || $amount <= 0) {
            flash('error', 'Vui lòng nhập số tiền thanh toán lớn hơn 0.');

            return Response::redirect(url('admin/tickets/' . $ticketId));
        }

        try {
            $result = (new Invoice(Database::connection($this->databaseConfig)))->recordPayment(
                (int) $ticketId,
                $method,
                $amount,
                $transactionCode,
                $paymentStatus
            );
            if ($result['payment_status'] === 'pending') {
                flash('success', 'Đã ghi nhận giao dịch chờ xác nhận thanh toán.');
            } elseif ($result['invoice_status'] === 'paid') {
                flash(
                    'success',
                    $result['review_sent']
                        ? 'Đã đánh dấu hóa đơn đã thanh toán trong mô phỏng và tự động gửi biểu mẫu đánh giá.'
                        : 'Đã đánh dấu hóa đơn đã thanh toán trong mô phỏng.'
                );
            } else {
                flash('success', 'Đã ghi nhận thanh toán một phần cho hóa đơn.');
            }
        } catch (Throwable $e) {
            flash('error', 'Lỗi ghi nhận thanh toán: ' . $e->getMessage());
        }

        return Response::redirect(url('admin/tickets/' . $ticketId));
    }

    /**
     * Cập nhật trạng thái giao dịch thanh toán và đồng bộ trạng thái hóa đơn.
     *
     * @param array<string, string> $parameters
     */
    public function updatePaymentStatus(Request $request, array $parameters): Response
    {
        $ticketId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        $paymentId = filter_var($parameters['paymentId'] ?? null, FILTER_VALIDATE_INT);
        if ($ticketId === false || $ticketId < 1 || $paymentId === false || $paymentId < 1) {
            return Response::notFound();
        }

        $newStatus = (string) $request->input('status', '');
        try {
            $result = (new Invoice(Database::connection($this->databaseConfig)))->updatePaymentStatus(
                (int) $paymentId,
                $newStatus,
                (int) $ticketId
            );
            $statusLabel = Invoice::PAYMENT_STATUS_LABELS[$newStatus] ?? $newStatus;
            $invoiceLabel = Invoice::STATUS_LABELS[$result['invoice_status']] ?? $result['invoice_status'];
            flash('success', 'Đã cập nhật giao dịch sang "' . $statusLabel . '" trong mô phỏng · Hóa đơn: ' . $invoiceLabel . '.');
        } catch (Throwable $e) {
            flash('error', 'Không thể cập nhật trạng thái thanh toán: ' . $e->getMessage());
        }

        return Response::redirect(url('admin/tickets/' . $ticketId . '#invoice-payment'));
    }

    /**
     * Hủy hoặc khôi phục hóa đơn chưa phát sinh thanh toán thành công.
     *
     * @param array<string, string> $parameters
     */
    public function updateInvoiceStatus(Request $request, array $parameters): Response
    {
        $ticketId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($ticketId === false || $ticketId < 1) {
            return Response::notFound();
        }

        $newStatus = (string) $request->input('status', '');
        try {
            $pdo = Database::connection($this->databaseConfig);
            $invoiceModel = new Invoice($pdo);
            $invoice = $invoiceModel->findByTicketId((int) $ticketId);
            if ($invoice === null) {
                throw new InvalidArgumentException('Phiếu sửa chữa chưa có hóa đơn.');
            }
            $finalStatus = $invoiceModel->updateInvoiceStatus((int) $invoice['id'], $newStatus);
            flash('success', 'Đã cập nhật trạng thái hóa đơn: ' . (Invoice::STATUS_LABELS[$finalStatus] ?? $finalStatus) . '.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }

        return Response::redirect(url('admin/tickets/' . $ticketId . '#invoice-payment'));
    }

    /**
     * Gửi lại biểu mẫu đánh giá sau thanh toán
     *
     * @param array<string, string> $parameters
     */
    public function sendReviewForm(Request $request, array $parameters): Response
    {
        $ticketId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($ticketId === false || $ticketId < 1) {
            return Response::notFound();
        }

        try {
            (new Invoice(Database::connection($this->databaseConfig)))->sendReviewReminder((int) $ticketId);
            flash('success', 'Đã gửi biểu mẫu đánh giá tới tài khoản khách hàng.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }

        $redirectTo = $request->input('redirect') === 'history'
            ? url('admin/completed-history')
            : url('admin/tickets/' . $ticketId);

        return Response::redirect($redirectTo);
    }
}
