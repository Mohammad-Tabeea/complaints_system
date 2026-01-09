<?php
namespace App\DTOs;

class ComplaintStatusDTO
{
    public function __construct(
        public int $id,
        public string $status,
        public string $updated_at
    ) {}

    public static function fromModel($complaint): self
    {
        return new self(
            id: $complaint->id,
            status: $complaint->status,
            updated_at: $complaint->updated_at->toDateTimeString()
        );
    }
}
