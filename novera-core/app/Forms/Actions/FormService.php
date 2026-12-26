<?php

declare(strict_types=1);

namespace App\Forms\Actions;

use App\Core\Models\OutboxMessage;
use App\Forms\Models\Form;
use App\Forms\Models\FormSubmission;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class FormService
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function submit(
        Form $form,
        array $input,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): FormSubmission {
        if (! $form->is_active) {
            throw ValidationException::withMessages(['form' => 'این فرم در حال حاضر غیرفعال است.']);
        }

        // Honeypot check: silent rejection if bot filled hidden field
        $honeypot = trim((string) ($input['_website'] ?? ''));
        if ($honeypot !== '') {
            throw ValidationException::withMessages(['form' => 'درخواست نامعتبر است.']);
        }

        $rules = [];
        $allowedKeys = [];

        foreach ($form->fields_json as $field) {
            $name = $field['name'];
            if ($name === '') {
                continue;
            }
            $allowedKeys[] = $name;
            $type = $field['type'] ?? 'text';
            $required = (bool) ($field['required'] ?? false);

            $fieldRules = [$required ? 'required' : 'nullable'];
            $fieldRules[] = match ($type) {
                'email' => 'email',
                'number' => 'numeric',
                'url' => 'url',
                'textarea' => 'string',
                default => 'string',
            };
            $fieldRules[] = $type === 'textarea' ? 'max:5000' : 'max:500';
            $rules[$name] = $fieldRules;
        }

        /** @var array<string, mixed> $validated */
        $validated = Validator::make($input, $rules)->validate();

        $payload = [];
        foreach ($allowedKeys as $key) {
            if (array_key_exists($key, $validated)) {
                $payload[$key] = $validated[$key];
            }
        }

        $submission = FormSubmission::query()->create([
            'form_id' => $form->id,
            'payload_json' => $payload,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 512) : null,
            'is_read' => false,
            'created_at' => now('UTC'),
        ]);

        if (is_string($form->notify_email) && $form->notify_email !== '') {
            OutboxMessage::query()->create([
                'event_type' => 'form.submitted',
                'aggregate_type' => 'form',
                'aggregate_id' => (string) $form->id,
                'payload_json' => json_encode([
                    'form_id' => $form->id,
                    'form_slug' => $form->slug,
                    'submission_id' => $submission->id,
                    'notify_email' => $form->notify_email,
                    'data' => $payload,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'status' => 'pending',
                'attempts' => 0,
                'available_at' => now('UTC'),
            ]);
        }

        return $submission;
    }

    public function exportCsv(Form $form): string
    {
        $headers = ['id', 'created_at', 'ip_address'];
        foreach ($form->fields_json as $field) {
            if ($field['name'] !== '') {
                $headers[] = $field['name'];
            }
        }

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return '';
        }

        fputcsv($stream, array_map($this->sanitizeCsvCell(...), $headers));
        foreach ($form->submissions()->orderBy('id')->cursor() as $submission) {
            $row = [
                (string) $submission->id,
                $submission->created_at !== null ? $submission->created_at->toIso8601String() : '',
                $submission->ip_address ?? '',
            ];
            foreach ($form->fields_json as $field) {
                $name = $field['name'];
                $val = $submission->payload_json[$name] ?? '';
                $raw = is_scalar($val) ? (string) $val : (string) json_encode($val, JSON_UNESCAPED_UNICODE);
                $row[] = $this->sanitizeCsvCell($raw);
            }
            fputcsv($stream, $row);
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
