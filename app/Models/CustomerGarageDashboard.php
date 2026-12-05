<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use RuntimeException;

final class CustomerGarageDashboard
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array{
     *     user: array<string, mixed>,
     *     vehicles: list<array<string, mixed>>,
     *     selectedVehicleId: int|null,
     *     messages: list<array<string, mixed>>,
     *     ticketsByVehicle: array<int, list<array<string, mixed>>>,
     *     activeTicketByVehicle: array<int, array<string, mixed>>,
     *     unreadMessagesByVehicle: array<int, int>,
     *     unreadUpdatesByVehicle: array<int, int>
     * }
     */
    public function forCustomer(int $customerId, ?int $requestedVehicleId, bool $markSelectedRead = true): array
    {
        $user = (new User($this->pdo))->findById($customerId);
        if ($user === null || $user['role'] !== 'customer') {
            throw new RuntimeException('Không tìm thấy tài khoản khách hàng.');
        }

        $vehicleModel = new Vehicle($this->pdo);
        $vehicles = $vehicleModel->forCustomer($customerId);
        $vehicleIds = array_map(static fn (array $vehicle): int => (int) $vehicle['id'], $vehicles);
        $selectedVehicleId = $requestedVehicleId !== null && in_array($requestedVehicleId, $vehicleIds, true)
            ? $requestedVehicleId
            : null;

        $ticketsByVehicle = [];
        $activeTicketByVehicle = [];
        foreach ((new MaintenanceTicket($this->pdo))->listForCustomer($customerId) as $ticket) {
            $vehicleId = (int) $ticket['vehicle_id'];
            $ticketsByVehicle[$vehicleId][] = $ticket;
            if (!isset($activeTicketByVehicle[$vehicleId])) {
                $activeTicketByVehicle[$vehicleId] = $ticket;
            }
        }

        $messagesModel = new VehicleMessage($this->pdo);
        $ticketModel = new MaintenanceTicket($this->pdo);
        $unreadMessagesByVehicle = $messagesModel->unreadCountsForCustomer($customerId);
        $unreadUpdatesByVehicle = $ticketModel->unreadProgressCountsByVehicleForCustomer($customerId);

        if ($selectedVehicleId !== null && $markSelectedRead) {
            $messagesModel->markReadForCustomerVehicle($selectedVehicleId, $customerId);
            $ticketModel->markProgressNotificationsReadForCustomerVehicle(
                $selectedVehicleId,
                $customerId
            );
            unset($unreadMessagesByVehicle[$selectedVehicleId], $unreadUpdatesByVehicle[$selectedVehicleId]);
        }

        return [
            'user' => $user,
            'vehicles' => $vehicles,
            'selectedVehicleId' => $selectedVehicleId,
            'messages' => $selectedVehicleId === null
                ? []
                : $messagesModel->forCustomerVehicle($selectedVehicleId, $customerId),
            'ticketsByVehicle' => $ticketsByVehicle,
            'activeTicketByVehicle' => $activeTicketByVehicle,
            'unreadMessagesByVehicle' => $unreadMessagesByVehicle,
            'unreadUpdatesByVehicle' => $unreadUpdatesByVehicle,
        ];
    }
}
