<?php

namespace App\Support;

use Closure;

/**
 * หนึ่งฐานะที่ผู้ใช้ทำงานได้: บทบาทถาวรของตัวเอง หรือบทบาทที่รับมอบมาหนึ่งบทบาท
 * กฎที่ใช้ทั้งชื่อบทบาทและสิทธิ์พร้อมกันต้องตรวจทีละฐานะ ไม่อย่างนั้นข้อห้ามของบทบาทหนึ่งจะไปผสมกับสิทธิ์ของอีกบทบาท
 */
final class RoleCapacity
{
    /**
     * @param list<string> $names
     * @param Closure(string): bool $check
     */
    public function __construct(private array $names, private readonly Closure $check)
    {
    }

    public function can(string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if (($this->check)($permission)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $names */
    public function isAny(array $names): bool
    {
        return array_intersect(array_map([AccountType::class, 'normalize'], $this->names), $names) !== [];
    }

    /** ประเภทบัญชีของตัวเอง หรือชื่อบทบาทที่รับมอบ */
    public function type(): string
    {
        return (string) end($this->names);
    }

    public function matches(string $pattern, bool $normalized = false): bool
    {
        foreach ($this->names as $name) {
            if (preg_match($pattern, $normalized ? AccountType::normalize($name) : $name) === 1) {
                return true;
            }
        }

        return false;
    }
}
