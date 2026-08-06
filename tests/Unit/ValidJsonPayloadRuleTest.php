<?php

namespace Tests\Unit;

use App\Rules\ValidJsonPayload;
use PHPUnit\Framework\TestCase;

class ValidJsonPayloadRuleTest extends TestCase
{
    public function test_it_accepts_a_small_shallow_payload(): void
    {
        $rule = new ValidJsonPayload(maxBytes: 1024, maxDepth: 3);

        $failures = [];
        $rule->validate('payload', ['foo' => 'bar', 'nested' => ['a' => 1]], function (string $message) use (&$failures) {
            $failures[] = $message;
        });

        $this->assertSame([], $failures);
    }

    public function test_it_rejects_a_non_array_value(): void
    {
        $rule = new ValidJsonPayload;

        $failures = [];
        $rule->validate('payload', 'not-an-array', function (string $message) use (&$failures) {
            $failures[] = $message;
        });

        $this->assertNotEmpty($failures);
    }

    public function test_it_rejects_a_payload_that_exceeds_the_byte_limit(): void
    {
        $rule = new ValidJsonPayload(maxBytes: 10, maxDepth: 5);

        $failures = [];
        $rule->validate('payload', ['message' => str_repeat('x', 100)], function (string $message) use (&$failures) {
            $failures[] = $message;
        });

        $this->assertNotEmpty($failures);
    }

    public function test_it_rejects_a_payload_nested_deeper_than_the_limit(): void
    {
        $rule = new ValidJsonPayload(maxBytes: 1024, maxDepth: 2);

        $deep = ['a' => ['b' => ['c' => ['d' => 'too deep']]]];

        $failures = [];
        $rule->validate('payload', $deep, function (string $message) use (&$failures) {
            $failures[] = $message;
        });

        $this->assertNotEmpty($failures);
    }
}
