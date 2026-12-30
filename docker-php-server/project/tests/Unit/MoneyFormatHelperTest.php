<?php

namespace Tests\Unit;

use Tests\TestCase;

class MoneyFormatHelperTest extends TestCase
{
    public function test_money_format(): void
    {
        $this->assertSame('100,000.00', moneyFormat(100000));
        $this->assertSame('1,000,000.50', moneyFormat(1000000.5));
        $this->assertSame('-2,500.00', moneyFormat(-2500));
        $this->assertSame('100.13', moneyFormat('100.125'));
        $this->assertSame('1,000', moneyFormat(1000, 0));
    }

    public function test_money_format_accepts_formatted_text(): void
    {
        $this->assertSame('100,000.00', moneyFormat('100,000.00'));
        $this->assertSame('100,000.00', moneyFormat('฿100,000.00'));
        $this->assertSame('1,500.00', moneyFormat(' 1,500 บาท '));
    }

    public function test_money_format_empty_values(): void
    {
        $this->assertSame('0.00', moneyFormat(null));
        $this->assertSame('0.00', moneyFormat(''));
        $this->assertSame('-', moneyFormat(null, 2, '-'));
        $this->assertSame('-', moneyFormat('abc', 2, '-'));
        $this->assertSame('-', formatDecimalDisplay(null));
        $this->assertSame('1,234.50', formatDecimalDisplay('1,234.5'));
    }

    public function test_price_format_adds_the_symbol_once(): void
    {
        $symbol = settings()['CURRENCY_SYMBOL'];

        $this->assertSame($symbol . '1,000,000.00', priceFormat(1000000));
        $this->assertSame($symbol . '1,000,000.00', priceFormat('1,000,000.00'));
        $this->assertSame('฿1,000,000.00', settingPriceFormat(['CURRENCY_SYMBOL' => '฿'], '1,000,000.00'));
    }

    public function test_baht_text_matches_the_rounded_amount(): void
    {
        $this->assertStringEndsWith('บาทหกสิบเอ็ดสตางค์', bahtText(4012501.605, true));
        $this->assertSame('สองบาทถ้วน', bahtText(1.995, true));
        $this->assertSame('หนึ่งร้อยบาทถ้วน', bahtText(100, true));
        $this->assertSame('หนึ่งบาทห้าสิบสตางค์', bahtText('1.50', true));
    }
}
