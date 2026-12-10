<?php

namespace App\Http\Requests;

use App\Models\QuestionTemplate;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LearningReportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'from' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01'],
            'until' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:from', $this->notTooLong(...)],
            'template_id' => ['nullable', 'integer', Rule::exists(QuestionTemplate::class, 'id')],
        ];
    }

    public function attributes(): array
    {
        return [
            'from' => 'tanggal awal',
            'until' => 'tanggal akhir',
            'template_id' => 'template soal',
        ];
    }

    public function from(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->validated('from'));
    }

    public function until(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->validated('until'))->endOfDay();
    }

    public function templateId(): ?int
    {
        return $this->validated('template_id') === null ? null : $this->integer('template_id');
    }

    private function notTooLong(string $attribute, string $until, Closure $fail): void
    {
        $longestDays = config('quiz.report.longest_days');
        $from = date_create((string) $this->input('from'));

        if ($from && $from->diff(date_create($until))->days > $longestDays)
        {
            $fail("Periode laporan maksimal {$longestDays} hari.");
        }
    }
}
