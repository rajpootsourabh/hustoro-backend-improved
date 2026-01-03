<?php

namespace App\Http\Requests\Api\V1\JobPost;

use Illuminate\Foundation\Http\FormRequest;

class PublishJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'publish_now' => ['sometimes', 'boolean'],
            'scheduled_publish_time' => ['nullable', 'date', 'after:now'],
            'notify_subscribers' => ['sometimes', 'boolean'],
            'notification_message' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'scheduled_publish_time.after' => 'Scheduled publish time must be in the future',
        ];
    }
}