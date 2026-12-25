<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMenusRequest extends FormRequest
{
    /**
     * A page on this website ("/donate") or a full web address. Anything
     * else, such as "javascript:", is refused.
     */
    private const string LinkPattern = '~^(/(?![/\\\\])|https?://[^\s/])\S*$~i';

    /**
     * Get the validation rules that apply to the request. A link with a key
     * is a built-in one, whose address stays in the code; a link without one
     * was added by an administrator and needs an address.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'main' => ['required', 'list', 'max:9', $this->differentTitles(...)],
            ...$this->linkRules('main.*'),
            'main.*.children' => ['nullable', 'list', 'max:15', $this->differentTitles(...)],
            ...$this->linkRules('main.*.children.*'),
            'quick' => ['required', 'list', 'max:15', $this->differentTitles(...)],
            ...$this->linkRules('quick.*'),
            'policies' => ['required', 'list', 'max:15', $this->differentTitles(...)],
            ...$this->linkRules('policies.*'),
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach (['main.*', 'main.*.children.*', 'quick.*', 'policies.*'] as $path) {
            $messages["{$path}.title.required"] = 'Give the link a name.';
            $messages["{$path}.href.required_without"] = 'Say where the link goes.';
            $messages["{$path}.href.regex"] = 'Start with / for a page on this website, or https:// for another one.';
        }

        return $messages;
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function linkRules(string $path): array
    {
        return [
            "{$path}.key" => ['nullable', 'string', 'max:60'],
            "{$path}.title" => ['required', 'string', 'max:60'],
            "{$path}.description" => ['nullable', 'string', 'max:120'],
            "{$path}.href" => ["required_without:{$path}.key", 'nullable', 'string', 'max:500', 'regex:'.self::LinkPattern],
            "{$path}.hidden" => ['required', 'boolean'],
        ];
    }

    /**
     * Two links side by side with one name could not be told apart.
     */
    private function differentTitles(string $attribute, mixed $value, Closure $fail): void
    {
        $titles = array_map(fn (mixed $title): string => is_string($title) ? mb_strtolower($title) : '', array_column(is_array($value) ? $value : [], 'title'));

        if (count($titles) !== count(array_unique($titles))) {
            $fail('Two links in this menu have the same name.');
        }
    }
}
