<?php

namespace App\DTOs;

use App\Models\Complaint;
use Illuminate\Http\UploadedFile;

class ComplaintDTO
{
    public int $citizen_id;
    public int $department_id;
    public string $title;
    public string $description;
    public ?string $location;
    /** @var UploadedFile[] */
    public array $attachments;

    public function __construct(
        int $citizen_id,
        int $department_id,
        string $title,
        string $description,
        ?string $location,
        array $attachments = []
    ) {
        $this->citizen_id = $citizen_id;
        $this->department_id = $department_id;
        $this->title = $title;
        $this->description = $description;
        $this->location = $location;
        $this->attachments = $attachments;
    }

}
