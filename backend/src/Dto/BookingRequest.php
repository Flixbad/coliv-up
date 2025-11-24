<?php

namespace App\Dto;

use Symfony\Component\HttpFoundation\Request;

final class BookingRequest
{
    public function __construct(
        public readonly int $unitId,
        public readonly \DateTimeImmutable $startDate,
        public readonly \DateTimeImmutable $endDate,
        public readonly int $occupants,
        public readonly ?string $notes,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $payload = $request->toArray();

        return new self(
            unitId: (int) $payload['unitId'],
            startDate: new \DateTimeImmutable($payload['startDate']),
            endDate: new \DateTimeImmutable($payload['endDate']),
            occupants: (int) ($payload['occupants'] ?? 1),
            notes: $payload['notes'] ?? null,
        );
    }
}

