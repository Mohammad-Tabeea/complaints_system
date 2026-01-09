<?php
namespace App\DTOs;
use Illuminate\Http\Request;
class ComplaintUpdateDTO
{
    public int $complaintId;
    public ?string $title;
    public ?string $description;
    public ?string $address;
    public ?array $meta; 

    public function __construct(int $complaintId, ?string $title = null, ?string $description = null, ?string $address = null, ?array $meta = null)
    {
        $this->complaintId = $complaintId;
        $this->title = $title;
        $this->description = $description;
        $this->address = $address;
        $this->meta = $meta;
    }

    public static function fromRequest(Request $request, int $complaintId): self
    {
        return new self(
            $complaintId,
            $request->input('title'),
            $request->input('description'),
            $request->input('address'),
            $request->input('meta') ? (array)$request->input('meta') : null
        );
    }
}
