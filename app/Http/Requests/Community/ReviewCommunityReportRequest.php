<?php

namespace App\Http\Requests\Community;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewCommunityReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('community.posts.moderate') ?? false;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['hide', 'dismiss'])],
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
