<?php

declare(strict_types=1);

namespace Novera\BuilderPro\Forms;

final class FormSubmissionService
{
    public const string HONEYPOT_FIELD = '_nv_hp';

    /**
     * Validate dynamic form submissions against field definitions and honeypot checks.
     *
     * @param  list<array{name: string, type: string, required?: bool}>  $fields
     * @param  array<string, mixed>  $input
     * @return array{valid: bool, is_spam: bool, data: array<string, string>, errors: array<string, string>}
     */
    public function validate(array $fields, array $input): array
    {
        $hp = $input[self::HONEYPOT_FIELD] ?? '';
        if (is_scalar($hp) && trim((string) $hp) !== '') {
            return [
                'valid' => false,
                'is_spam' => true,
                'data' => [],
                'errors' => ['_form' => 'Spam detected.'],
            ];
        }

        $data = [];
        $errors = [];

        foreach ($fields as $field) {
            $name = $field['name'];
            $type = strtolower($field['type']);
            $required = (bool) ($field['required'] ?? false);
            $raw = $input[$name] ?? '';
            $value = is_scalar($raw) ? trim((string) $raw) : '';

            if ($required && $value === '') {
                $errors[$name] = "فیلد {$name} الزامی است.";

                continue;
            }

            if ($value !== '' && $type === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                $errors[$name] = 'نشانی ایمیل معتبر نیست.';

                continue;
            }

            if ($value !== '' && $type === 'url' && preg_match('/^https?:\/\//i', $value) !== 1) {
                $errors[$name] = 'نشانی اینترنتی معتبر نیست.';

                continue;
            }

            $data[$name] = $value;
        }

        return [
            'valid' => $errors === [],
            'is_spam' => false,
            'data' => $data,
            'errors' => $errors,
        ];
    }

    /**
     * Export submissions to CSV while neutralizing formula injection payloads.
     *
     * @param  list<string>  $columns
     * @param  list<array<string, string>>  $rows
     */
    public function exportCsv(array $columns, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }

        fputcsv($handle, $columns, ',', '"', '');
        foreach ($rows as $row) {
            $line = array_map(
                fn (string $col): string => $this->escapeCsvCell($row[$col] ?? ''),
                $columns,
            );
            fputcsv($handle, $line, ',', '"', '');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return is_string($csv) ? $csv : '';
    }

    private function escapeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
