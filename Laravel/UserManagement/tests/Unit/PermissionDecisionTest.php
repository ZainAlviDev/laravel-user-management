<?php

namespace Tests\Unit;

use App\Support\PermissionDecision;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PermissionDecisionTest extends TestCase
{
    public static function decisions(): array
    {
        return [
            'no grant defaults to deny' => [null, false, false, 'inherit'],
            'inherits grant' => [null, true, true, 'inherit'],
            'personal deny wins' => [false, true, false, 'deny'],
            'explicit deny remains visible' => [false, false, false, 'deny'],
            'personal allow wins' => [true, false, true, 'allow'],
            'explicit allow remains visible' => [true, true, true, 'allow'],
        ];
    }

    #[DataProvider('decisions')]
    public function test_effective_permission_and_ui_label(?bool $override, bool $grant, bool $expected, string $label): void
    {
        $this->assertSame($expected, PermissionDecision::allows($override, $grant));
        $this->assertSame($label, PermissionDecision::label($override));
    }
}
