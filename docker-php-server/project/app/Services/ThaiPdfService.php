<?php

namespace App\Services;

use Dompdf\FontMetrics;
use Dompdf\FrameReflower\Text;
use FontLib\Font;
use Illuminate\Support\Facades\File;

/**
 * สร้าง PDF ภาษาไทยด้วย dompdf ให้ view ใช้ font-family: "TH Sarabun New"
 *
 * dompdf ไม่ตัดคำไทยและไม่ใช้กฎจัดตำแหน่งในฟอนต์ คลาสนี้จึงแทรกจุดตัดคำ และเลือกตัวแบบของสระกับวรรณยุกต์เอง
 * เช่น ไม้เอกใน "ค่า" ต้องอยู่ต่ำ ใน "ที่" ต้องอยู่สูง และใน "ปี่" ต้องเลื่อนซ้ายหลบหาง ป
 */
class ThaiPdfService
{
    public const FONT_FAMILY = 'TH Sarabun New';

    private const FONT_FILES = [
        ['weight' => 'normal', 'style' => 'normal', 'file' => 'THSarabunNew.ttf'],
        ['weight' => 'bold', 'style' => 'normal', 'file' => 'THSarabunNew-Bold.ttf'],
        ['weight' => 'normal', 'style' => 'italic', 'file' => 'THSarabunNew-Italic.ttf'],
        ['weight' => 'bold', 'style' => 'italic', 'file' => 'THSarabunNew-BoldItalic.ttf'],
    ];

    private const ZERO_WIDTH_SPACE = "\u{200B}";

    /** ในฟอนต์นี้รหัสปกติของวรรณยุกต์ (U+0E48-0E4C) เป็นตัวสูง ตัวต่ำชื่อ .alt2 จึงสลับให้รหัสปกติเป็นตัวต่ำ */
    private const MARK_LOW_SUFFIX = '.alt2';

    /** รหัสส่วนตัวของ U+0E48 แต่ละแบบ รหัสถัดไปเป็นของ U+0E49-0E4C ตามลำดับ */
    private const MARK_HIGH = 0xF70A;
    private const MARK_LOW_LEFT = 0xF705;
    private const MARK_HIGH_LEFT = 0xF713;

    /** สระบนแบบเลื่อนซ้าย ใช้หลัง ป ฝ ฟ */
    private const UPPER_LEFT = [
        0x0E34 => 0xF701, 0x0E35 => 0xF702, 0x0E36 => 0xF703, 0x0E37 => 0xF704,
        0x0E31 => 0xF710, 0x0E4D => 0xF711, 0x0E47 => 0xF712,
    ];

    /** สระล่างแบบต่ำ ใช้ใต้ ฎ ฏ */
    private const LOWER_DROPPED = [0x0E38 => 0xF718, 0x0E39 => 0xF719, 0x0E3A => 0xF71A];

    /** ญ ฐ แบบไม่มีเชิง ใช้เมื่อมีสระล่าง */
    private const WITHOUT_FOOT = ['ญ' => 0xF70F, 'ฐ' => 0xF700];

    public function fromView(string $view, array $data = [], string $orientation = 'portrait'): \Barryvdh\DomPDF\PDF
    {
        // dompdf ตัดบรรทัดเฉพาะที่ช่องว่างและขีด จึงต้องให้รู้จัก zero-width space ด้วย
        Text::$_wordbreak_pattern = '/([^\S\xA0\x{202F}\x{2007}\n]+|\R|\-+|\xAD+|\x{200B}+)/u';

        $html = view($view, $data + ['isPdf' => true])->render();
        $fontDir = $this->fontDirectory();
        // ต้องตั้งก่อนสร้างตัว dompdf เพราะ dompdf อ่านรายการฟอนต์ที่ติดตั้งแล้วตอนสร้าง
        config(['dompdf.options.font_dir' => $fontDir, 'dompdf.options.font_cache' => $fontDir]);
        $pdf = app('dompdf.wrapper');
        $this->registerFont($pdf->getDomPDF()->getFontMetrics());

        return $pdf->loadHTML($this->prepareText($html), 'UTF-8')->setPaper('a4', $orientation);
    }

    /** เลขที่เอกสารมีเครื่องหมาย / ซึ่งใช้ในชื่อไฟล์ดาวน์โหลดไม่ได้ */
    public static function fileName(string $name): string
    {
        return preg_replace('/[\/\\\\:*?"<>|%\x00-\x1F]+/u', '-', $name) . '.pdf';
    }

    /** จัดเฉพาะข้อความที่แสดง ไม่แตะแท็กและ CSS */
    public function prepareText(string $html): string
    {
        return preg_replace_callback(
            '/<(style|script|title)\b.*?<\/\1>|<[^>]*>|[\x{0E01}-\x{0E5B}]{2,}/isu',
            fn (array $m) => $m[0][0] === '<' ? $m[0] : $this->placeMarks($this->segment($m[0])),
            $html
        );
    }

    private function segment(string $text): string
    {
        if (!class_exists(\IntlBreakIterator::class)) {
            return $this->segmentBySyllable($text);
        }

        $iterator = \IntlBreakIterator::createWordInstance('th');
        $iterator->setText($text);

        return implode(self::ZERO_WIDTH_SPACE, iterator_to_array($iterator->getPartsIterator(), false));
    }

    /** ใช้เมื่อเซิร์ฟเวอร์ไม่มี intl: ตัดหน้าสระนำซึ่งเป็นต้นพยางค์เสมอ ยกเว้นหลัง ะ ที่มักอยู่กลางคำ เช่น ประเภท */
    private function segmentBySyllable(string $text): string
    {
        return preg_replace('/(?<!^)(?<![เแโใไะ])(?=[เแโใไ])/u', self::ZERO_WIDTH_SPACE, $text);
    }

    /** เลือกตัวแบบตามพยัญชนะ สระล่าง สระบน และวรรณยุกต์ที่อยู่ด้วยกัน */
    private function placeMarks(string $text): string
    {
        return preg_replace_callback(
            '/([\x{0E01}-\x{0E2E}])([\x{0E38}-\x{0E3A}]?)([\x{0E31}\x{0E34}-\x{0E37}\x{0E47}\x{0E4D}]?)([\x{0E48}-\x{0E4C}]?)(?=(\x{0E33}?))/u',
            function (array $m) {
                [, $consonant, $lower, $upper, $mark, $saraAm] = $m;
                $tall = in_array($consonant, ['ป', 'ฝ', 'ฟ'], true);

                if ($mark !== '') {
                    $offset = mb_ord($mark) - 0x0E48;
                    if ($upper !== '' || $saraAm !== '') {
                        $mark = mb_chr(($tall ? self::MARK_HIGH_LEFT : self::MARK_HIGH) + $offset);
                    } elseif ($tall) {
                        $mark = mb_chr(self::MARK_LOW_LEFT + $offset);
                    }
                }
                if ($tall && $upper !== '') {
                    $upper = mb_chr(self::UPPER_LEFT[mb_ord($upper)]);
                }
                if ($lower !== '') {
                    if (in_array($consonant, ['ฎ', 'ฏ'], true)) {
                        $lower = mb_chr(self::LOWER_DROPPED[mb_ord($lower)]);
                    }
                    $consonant = isset(self::WITHOUT_FOOT[$consonant]) ? mb_chr(self::WITHOUT_FOOT[$consonant]) : $consonant;
                }

                return $consonant . $lower . $upper . $mark;
            },
            $text
        );
    }

    private function registerFont(FontMetrics $metrics): void
    {
        foreach (self::FONT_FILES as $font) {
            $source = str_replace('\\', '/', public_path('fonts/th-sarabun-new/' . $font['file']));
            $metrics->registerFont(['family' => self::FONT_FAMILY, 'weight' => $font['weight'], 'style' => $font['style']], $source);
        }

        foreach ($metrics->getFontFamilies()[mb_strtolower(self::FONT_FAMILY)] ?? [] as $file) {
            $this->mapMarks($file);
        }
    }

    /** สลับตัวต่ำกับตัวสูงในไฟล์ metrics ที่ dompdf สร้าง ไฟล์ฟอนต์ไม่ถูกแก้ (ทำครั้งเดียวต่อเครื่อง) */
    private function mapMarks(string $file): void
    {
        $metrics = File::get("$file.ufm");
        if (str_contains($metrics, sprintf('U %d ; WX 0 ; N uni0E48 ;', self::MARK_HIGH))) {
            return;
        }

        $font = Font::load("$file.ttf");
        $font->parse();
        $glyphs = array_flip($font->getData('post', 'names'));
        $font->close();

        // ฟอนต์ไม่มี zero-width space ถ้าไม่กำหนดจะพิมพ์เป็นกล่องสี่เหลี่ยมตรงจุดตัดคำ
        $lines = sprintf("U %d ; WX 0 ; N zerowidthspace ; G %d\n", mb_ord(self::ZERO_WIDTH_SPACE), $glyphs['space']);
        foreach (range(0x0E48, 0x0E4C) as $offset => $mark) {
            $high = sprintf('uni%04X', $mark);
            $low = $high . self::MARK_LOW_SUFFIX;
            if (!isset($glyphs[$high], $glyphs[$low])) {
                continue; // ฟอนต์ไม่มีตัวแบบแยก ใช้ตัวปกติต่อไป
            }
            foreach ([$mark => $low, self::MARK_HIGH + $offset => $high] as $code => $name) {
                $metrics = preg_replace("/^U {$code} ;.*\R/m", '', $metrics);
                $lines .= sprintf("U %d ; WX 0 ; N %s ; G %d\n", $code, $name, $glyphs[$name]);
            }
        }

        File::put("$file.ufm", str_replace('EndCharMetrics', $lines . 'EndCharMetrics', $metrics), true);
        File::delete("$file.ufm.json");
    }

    private function fontDirectory(): string
    {
        foreach ([storage_path('fonts'), sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'anupol-pdf-fonts'] as $dir) {
            File::ensureDirectoryExists($dir, 0775);
            if (is_writable($dir)) {
                break;
            }
        }

        return $dir;
    }
}
