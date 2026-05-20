<?php

declare(strict_types=1);

namespace Domain\Ordering\DataTransferObjects;

use Domain\Ordering\Enums\OrderStatus;

final readonly class OrderData
{
    public function __construct(
        public int $id,
        public string $customerName,
        public ?string $customerPhone,
        public OrderStatus $status,
        public ?int $driverId,
        public float $pickupLat,
        public float $pickupLng,
        public float $dropoffLat,
        public float $dropoffLng,
        public ?\DateTimeImmutable $assignedAt,
        public \DateTimeImmutable $createdAt,
    ) {}
}
