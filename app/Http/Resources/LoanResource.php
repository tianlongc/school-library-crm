<?php

namespace App\Http\Resources;

use App\Domain\Loan\Enums\LoanStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member' => [
                'id' => $this->member->id,
                'member_number' => $this->member->member_number,
                'name' => $this->member->user->name,
            ],
            'book' => [
                'id' => $this->book->id,
                'title' => $this->book->title,
                'author' => $this->book->author,
                'isbn' => $this->book->isbn,
                'cover_url' => $this->book->relationLoaded('media')
                    ? ($this->book->getFirstMediaUrl('cover') ?: null)
                    : null,
                'category_name' => $this->book->relationLoaded('category')
                    ? $this->book->category?->name
                    : null,
            ],
            'issued_at' => $this->issued_at?->toIso8601String(),
            'due_at' => $this->due_at?->toIso8601String(),
            'return_requested_at' => $this->return_requested_at?->toIso8601String(),
            'returned_at' => $this->returned_at?->toIso8601String(),
            'status' => LoanStatus::fromLoan($this->resource)->value,
            'is_overdue' => $this->returned_at === null && $this->due_at->isPast(),
            'issued_by' => $this->issuedBy?->name,
            'returned_by' => $this->returnedBy?->name,
            'renewal_count' => $this->whenCounted('renewals'),
        ];
    }
}
