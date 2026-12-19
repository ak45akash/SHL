<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

class Customization
{
    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    public static function sanitize(Product $product, array $input): array
    {
        $schema = $product->customization_schema;
        if (! is_array($schema) || $schema === []) {
            return [];
        }

        $clean = [];
        foreach ($schema as $field) {
            if (! is_array($field)) {
                continue;
            }
            $name = $field['name'] ?? null;
            if (! is_string($name) || $name === '') {
                continue;
            }
            $label = is_string($field['label'] ?? null) ? $field['label'] : $name;
            $value = trim((string) ($input[$name] ?? ''));
            if ($value === '') {
                if (! empty($field['required'])) {
                    throw ValidationException::withMessages(["options.{$name}" => $label.' is required.']);
                }

                continue;
            }
            $max = max(1, (int) ($field['max'] ?? 80));
            if (mb_strlen($value) > $max) {
                throw ValidationException::withMessages(["options.{$name}" => $label.' is too long.']);
            }
            if (($field['type'] ?? 'text') === 'select') {
                $choices = array_map('strval', $field['options'] ?? []);
                if (! in_array($value, $choices, true)) {
                    throw ValidationException::withMessages(["options.{$name}" => 'Choose a listed '.$label.'.']);
                }
            }
            $clean[$name] = $value;
        }

        return $clean;
    }
}
