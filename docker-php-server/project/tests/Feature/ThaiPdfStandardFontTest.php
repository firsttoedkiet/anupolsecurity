<?php

namespace Tests\Feature;

use App\Services\ThaiPdfService;
use FontLib\Font;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** ฟอนต์ TH Sarabun New ใน PDF: ครบ 4 แบบ วรรณยุกต์อยู่ถูกตำแหน่ง และไม่มีกล่องสี่เหลี่ยม PDF รายใบอยู่ใน ThaiPdfDocumentsTest */
class ThaiPdfStandardFontTest extends TestCase
{
    private const WORDS = 'ที่ นี้ พื้นที่ ผู้มีอำนาจลงนาม ค่าจ้าง เบิกจ่าย จำนวนทั้งสิ้น ใบกำกับภาษี ปีนี้ ฝั่ง ฟ้า กตัญญู กฎุมพี สิทธิ์ 1,234.50';

    private string $views;

    protected function setUp(): void
    {
        parent::setUp();
        $this->views = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'anupol-font-test-' . getmypid();
        File::ensureDirectoryExists($this->views);
        File::put($this->views . '/font-sample.blade.php', '<style>body { font-family: "TH Sarabun New"; }</style><p>' . self::WORDS
            . '</p><p><b>' . self::WORDS . '</b></p><p><i>' . self::WORDS . '</i></p><p><b><i>' . self::WORDS . '</i></b></p>');
        $this->app['view']->addLocation($this->views);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->views);
        parent::tearDown();
    }

    public function test_all_four_styles_are_embedded(): void
    {
        $content = app(ThaiPdfService::class)->fromView('font-sample')->output();

        $this->assertStringStartsWith('%PDF-', $content);
        foreach (['/THSarabunNew', '/THSarabunNew-Bold', '/THSarabunNew-Italic', '/THSarabunNew-BoldItalic'] as $name) {
            $this->assertMatchesRegularExpression('~' . preg_quote($name, '~') . '\s~', $content);
        }
    }

    public function test_orientation(): void
    {
        $content = app(ThaiPdfService::class)->fromView('font-sample', [], 'landscape')->output();
        $this->assertMatchesRegularExpression('/MediaBox \[0\.000 0\.000 841\.\d+ 595\.\d+\]/', $content);
    }

    /** @dataProvider markProvider */
    public function test_marks_use_the_shape_that_fits_the_consonant(string $word, string $expected): void
    {
        $this->assertSame($expected, app(ThaiPdfService::class)->prepareText($word));
    }

    public function markProvider(): array
    {
        return [
            'วรรณยุกต์ไม่มีสระบน อยู่ต่ำ' => ['ค่า', 'ค่า'],
            'วรรณยุกต์บนสระบน อยู่สูง' => ['ที่', "ที\u{F70A}"],
            'วรรณยุกต์หน้าสระอำ อยู่สูง' => ['น้ำ', "น\u{F70B}ำ"],
            'การันต์บนสระบน' => ['สิทธิ์', "สิทธิ\u{F70E}"],
            'การันต์หลังสระล่าง อยู่ต่ำ' => ['พันธุ์', 'พันธุ์'],
            'ป กับวรรณยุกต์ต่ำ เลื่อนซ้าย' => ['ป่า', "ป\u{F705}า"],
            'ป กับสระบน เลื่อนซ้าย' => ['ปี', "ป\u{F702}"],
            'ฝ กับสระบนและวรรณยุกต์' => ['ฝั่ง', "ฝ\u{F710}\u{F713}ง"],
            'ญ ตัดเชิงเมื่อมีสระล่าง' => ['ญู', "\u{F70F}ู"],
            'ฎ สระล่างลงต่ำ' => ['ฎุ', "ฎ\u{F718}"],
        ];
    }

    /** ตัวสูงต้องอยู่เหนือสระบน และ zero-width space ต้องไม่ชี้ไปที่ glyph 0 ซึ่งพิมพ์เป็นกล่อง */
    public function test_generated_metrics_point_to_the_right_glyphs(): void
    {
        $pdf = app(ThaiPdfService::class)->fromView('font-sample');
        $families = $pdf->getDomPDF()->getFontMetrics()->getFontFamilies()['th sarabun new'];
        $this->assertCount(4, $families);

        foreach ($families as $file) {
            $metrics = File::get("$file.ufm");
            $glyph = function (int $code) use ($metrics): int {
                $this->assertSame(1, preg_match_all("/^U {$code} ;.*; G (\\d+)/m", $metrics, $m), "U {$code}");

                return (int) $m[1][0];
            };
            $font = Font::load("$file.ttf");
            $font->parse();
            $bottom = function (int $code) use ($font, $glyph): int {
                $outline = $font->getData('glyf')[$glyph($code)];
                $outline->parseData();

                return $outline->yMin;
            };

            $this->assertGreaterThan(0, $glyph(0x200B));
            $this->assertGreaterThan($bottom(0x0E48) + 150, $bottom(0xF70A));
            $this->assertGreaterThan($bottom(0x0E35), $bottom(0xF70A));
            $font->close();
        }
    }
}
