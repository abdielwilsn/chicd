<?php

namespace App\Http\Requests\Admin;

use App\Support\PageText;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePageTextRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request, from the page's
     * fields in config/site_pages.php. Nothing may be left empty, because
     * the page would show a gap.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = ['text' => ['required', 'array']];

        foreach (PageText::fields($this->pageKey()) as $name => $field) {
            if ($field['type'] !== 'items') {
                $rules += $this->rulesFor("text.{$name}", $field);

                continue;
            }

            $count = count($field['default']);
            $rules["text.{$name}"] = ['required', 'list', ($field['fixed'] ?? false) ? "size:{$count}" : 'max:'.($field['max'] ?? 12)];

            foreach ($field['fields'] ?? [] as $key => $itemField) {
                $rules += $this->rulesFor("text.{$name}.*.{$key}", $itemField);
            }
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Please fill this in.',
            'text.*.max' => 'This is too long, or has too many entries.',
        ];
    }

    /**
     * The validated wording, tidied: extra spaces and empty paragraphs are
     * removed.
     *
     * @return array<string, mixed>
     */
    public function pageText(): array
    {
        return $this->validated('text');
    }

    /**
     * Drop blank paragraphs and list entries before validating, so a stray
     * empty line is not an error.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['text' => $this->tidy($this->input('text'))]);
    }

    /**
     * The rules for one field, by its type.
     *
     * @param  array{type: string, max_length?: int}  $field
     * @return array<string, array<mixed>>
     */
    private function rulesFor(string $path, array $field): array
    {
        return match ($field['type']) {
            'text' => [$path => ['required', 'string', 'max:200']],
            'long' => [$path => ['required', 'string', 'max:3000']],
            'paragraphs' => [$path => ['required', 'list', 'max:30'], "{$path}.*" => ['required', 'string', 'max:3000']],
            'lines' => [$path => ['required', 'list', 'max:30'], "{$path}.*" => ['required', 'string', 'distinct', 'max:'.($field['max_length'] ?? 300)]],
            default => throw new \LogicException("Unknown page text type {$field['type']}."),
        };
    }

    private function tidy(mixed $value): mixed
    {
        if (is_string($value)) {
            return trim((string) preg_replace('/\s+/u', ' ', $value));
        }

        if (! is_array($value)) {
            return $value;
        }

        $tidied = array_map($this->tidy(...), $value);

        return array_is_list($value)
            ? array_values(array_filter($tidied, fn (mixed $entry): bool => $entry !== '' && $entry !== null))
            : $tidied;
    }

    private function pageKey(): string
    {
        return (string) $this->route('page');
    }
}
