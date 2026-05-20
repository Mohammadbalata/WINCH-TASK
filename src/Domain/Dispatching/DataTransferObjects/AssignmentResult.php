<?php

declare(strict_types=1);

namespace Domain\Dispatching\DataTransferObjects;

final readonly class AssignmentResult
{
    public function __construct(
        public int $orderId,
        public int $driverId,
        public string $driverName,
        public float $distanceMeters,
        public \DateTimeImmutable $assignedAt,
    ) {}

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'driver_id' => $this->driverId,
            'driver_name' => $this->driverName,
            'distance_meters' => round($this->distanceMeters, 1),
            'assigned_at' => $this->assignedAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
