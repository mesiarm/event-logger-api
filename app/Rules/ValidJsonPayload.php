<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidJsonPayload implements ValidationRule
{
    public function __construct(
        private readonly int $maxBytes = 32 * 1024,
        private readonly int $maxDepth = 5,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            $fail('The :attribute must be a JSON object.');

            return;
        }

        $encoded = json_encode($value);

        if ($encoded === false) {
            $fail('The :attribute must be valid JSON.');

            return;
        }

        if (strlen($encoded) > $this->maxBytes) {
            $fail("The :attribute must not exceed {$this->maxBytes} bytes when encoded.");

            return;
        }

        if ($this->depthOf($value) > $this->maxDepth) {
            $fail("The :attribute must not be nested more than {$this->maxDepth} levels deep.");
        }
    }

    private function depthOf(mixed $value, int $depth = 1): int
    {
        if (! is_array($value) || $value === []) {
            return $depth;
        }

        $max = $depth;

        foreach ($value as $item) {
            if (is_array($item)) {
                $max = max($max, $this->depthOf($item, $depth + 1));
            }
        }

        return $max;
    }
}
