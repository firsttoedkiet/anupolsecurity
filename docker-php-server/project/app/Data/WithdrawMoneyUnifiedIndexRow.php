<?php

namespace App\Data;

use Carbon\CarbonInterface;

readonly class WithdrawMoneyUnifiedIndexRow
{
    public function __construct(
        public string $source,
        public int $id,
        public CarbonInterface|string|null $date,
        public ?string $employeeName,
        public ?string $clientName,
        public string $typeKey,
        public float $amount,
        public string $status,
        public ?string $tier = null,
        public ?string $withdrawalType = null,
    ) {
    }

    public function isReserve(): bool
    {
        return $this->source === 'reserve';
    }

    public function isWithdraw(): bool
    {
        return $this->source === 'withdraw';
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['Pending', 'pending'], true);
    }
}
