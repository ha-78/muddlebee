<?php

namespace App\Http\Requests;

use App\Models\Notice;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class StoreNoticeRequest extends FormRequest
{
    /** "Antal dagar" on the notices page: the same notice on up to this many days in a row. */
    public const MAX_DAYS = 14;

    public function authorize(): bool
    {
        return $this->user()->can('create', Notice::class);
    }

    protected function prepareForValidation(): void
    {
        $time = trim((string) $this->input('time'));

        $this->merge([
            'body' => trim((string) $this->input('body')),
            'time' => $time === '' ? null : $time,
            'private' => $this->boolean('private'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'body' => ['required', 'string', 'max:255'],
            'time' => ['nullable', 'date_format:H:i'],
            'private' => ['boolean'],
            'days' => ['nullable', 'integer', 'between:1,'.self::MAX_DAYS],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'date' => __('notices.date'),
            'body' => __('notices.body'),
            'time' => __('notices.time'),
            'days' => __('notices.days'),
        ];
    }

    public function day(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $this->validated('date'), config('app.timezone'))->startOfDay();
    }

    /**
     * How many days in a row the notice goes on (1 when the form has no "Antal dagar").
     */
    public function days(): int
    {
        return (int) ($this->validated('days') ?? 1);
    }

    public function isPublic(): bool
    {
        return ! $this->validated('private');
    }
}
