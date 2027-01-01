<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

use App\Forms\Models\Form;
use Illuminate\Support\ViewErrorBag;

final class FormSlotRenderer
{
    /**
     * @param  array<string, mixed>  $slotMeta
     * @param  array<string, mixed>  $context
     */
    public function render(string $html, string $slotId, array $slotMeta, array $context = []): string
    {
        if (($slotMeta['type'] ?? null) !== 'form') {
            return $html;
        }

        /** @var array<string, mixed> $settings */
        $settings = is_array($slotMeta['settings'] ?? null) ? $slotMeta['settings'] : [];
        $rawSlug = is_scalar($settings['slug'] ?? null) ? (string) $settings['slug'] : '';
        $slug = (string) (preg_replace('/[^a-z0-9\-_]/', '', strtolower($rawSlug)) ?? '');

        if ($slug === '') {
            return '';
        }

        $form = Form::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if ($form === null) {
            return '';
        }

        $extraClass = is_string($slotMeta['class'] ?? null) ? trim($slotMeta['class']) : '';
        $formClass = trim('nb-form '.$extraClass);
        $action = e(url('/forms/'.$form->slug));
        $csrf = e(csrf_token());

        $parts = [];

        $success = session('success');
        if (is_string($success) && $success !== '') {
            $parts[] = '<div class="nb-form-success" role="status">'.e($success).'</div>';
        }

        $errors = session('errors');
        if ($errors instanceof ViewErrorBag && $errors->any()) {
            $items = '';
            foreach ($errors->all() as $error) {
                $items .= '<li>'.e($error).'</li>';
            }
            $parts[] = '<ul class="nb-form-errors" role="alert">'.$items.'</ul>';
        }

        $parts[] = '<form method="POST" action="'.$action.'" class="'.e($formClass).'" data-form-slug="'.e($form->slug).'">';
        $parts[] = '<input type="hidden" name="_token" value="'.$csrf.'">';
        $parts[] = '<div class="sr-only" aria-hidden="true"><label for="nv-hp-'.e($slotId).'">Website</label><input id="nv-hp-'.e($slotId).'" type="text" name="_website" tabindex="-1" autocomplete="off"></div>';

        foreach ($form->fields_json as $idx => $field) {
            $name = trim($field['name']);
            if ($name === '') {
                continue;
            }
            $label = trim((string) ($field['label'] ?? $name));
            $type = (string) ($field['type'] ?? 'text');
            $required = (bool) ($field['required'] ?? false);
            $fieldId = 'nv-f-'.e($slotId).'-'.$idx;
            $reqAttr = $required ? ' required' : '';

            $parts[] = '<div class="nb-form-field">';
            $parts[] = '<label for="'.$fieldId.'">'.e($label).'</label>';

            if ($type === 'textarea') {
                $parts[] = '<textarea id="'.$fieldId.'" name="'.e($name).'"'.$reqAttr.'></textarea>';
            } else {
                $safeType = in_array($type, ['text', 'email', 'number', 'url'], true) ? $type : 'text';
                $parts[] = '<input id="'.$fieldId.'" type="'.$safeType.'" name="'.e($name).'"'.$reqAttr.'>';
            }

            $parts[] = '</div>';
        }

        $parts[] = '<button type="submit" class="nb-form-submit">ارسال</button>';
        $parts[] = '</form>';

        return implode("\n", $parts);
    }
}
