<?php

namespace App\Services;

use Dompdf\FontMetrics;
use Dompdf\FrameReflower\Text;
use FontLib\Font;
use Illuminate\Support\Facades\File;

/**
 * สร้าง PDF ภาษาไทยด้วย dompdf
 *
 * dompdf ไม่รู้จักการตัดคำไทยและไม่ยกวรรณยุกต์ที่ซ้อนบนสระบน (เช่น "ที่" "นี้") คลาสนี้จึงแทรกจุดตัดคำ
 * และเปลี่ยนวรรณยุกต์เหล่านั้นเป็นตัวแบบยกสูงซึ่งมีอยู่แล้วในฟอนต์ ให้ view ใช้ font-family: "Anupol Thai"
 */
class ThaiPdfService
{
    public const FONT_FAMILY = 'Anupol Thai';

    private const FONT_FILE = 'fonts/angsa.ttf';

    private const ZERO_WIDTH_SPACE = "\u{200B}";

    /** รหัสตัวอักษรไทย => รหัสส่วนตัวที่ใช้เรียกตัวแบบยกสูงใน PDF */
    private const RAISED_MARKS = [
        0x0E48 => 0xF70A,
        0x0E49 => 0xF70B,
        0x0E4A => 0xF70C,
        0x0E4B => 0xF70D,
        0x0E4C => 0xF70E,
    ];

    public function fromView(string $view, array $data = []): \Barryvdh\DomPDF\PDF
    {
        // dompdf ตัดบรรทัดเฉพาะที่ช่องว่างและขีด จึงต้องให้รู้จัก zero-width space ด้วย
        Text::$_wordbreak_pattern = '/([^\S\xA0\x{202F}\x{2007}\n]+|\R|\-+|\xAD+|\x{200B}+)/u';

        $html = view($view, $data + ['isPdf' => true])->render();
        $fontDir = $this->fontDirectory();
        // ต้องตั้งก่อนสร้างตัว dompdf เพราะ dompdf อ่านรายการฟอนต์ที่ติดตั้งแล้วตอนสร้าง
        config(['dompdf.options.font_dir' => $fontDir, 'dompdf.options.font_cache' => $fontDir]);
        $pdf = app('dompdf.wrapper');
        $this->registerFont($pdf->getDomPDF()->getFontMetrics());

        return $pdf->loadHTML($this->prepareText($html), 'UTF-8')->setPaper('a4', 'portrait');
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
            fn (array $m) => $m[0][0] === '<' ? $m[0] : $this->raiseMarks($this->segment($m[0])),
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

    /** วรรณยุกต์และการันต์ที่อยู่บนสระบน หรืออยู่หน้าสระอำ */
    private function raiseMarks(string $text): string
    {
        return preg_replace_callback(
            '/(?<=[\x{0E31}\x{0E34}-\x{0E37}\x{0E47}\x{0E4D}])[\x{0E48}-\x{0E4C}]|[\x{0E48}-\x{0E4B}](?=\x{0E33})/u',
            fn (array $m) => mb_chr(self::RAISED_MARKS[mb_ord($m[0])]),
            $text
        );
    }

    private function registerFont(FontMetrics $metrics): void
    {
        $source = str_replace('\\', '/', public_path(self::FONT_FILE));
        foreach (['normal', 'bold'] as $weight) {
            $metrics->registerFont(['family' => self::FONT_FAMILY, 'weight' => $weight, 'style' => 'normal'], $source);
        }

        foreach ($metrics->getFontFamilies()[mb_strtolower(self::FONT_FAMILY)] ?? [] as $file) {
            $this->mapRaisedMarks($file);
        }
    }

    /** เพิ่มรหัสของตัวแบบยกสูงลงในไฟล์ metrics ที่ dompdf สร้างจากฟอนต์ (ทำครั้งเดียวต่อเครื่อง) */
    private function mapRaisedMarks(string $file): void
    {
        $metrics = File::get("$file.ufm");
        if (str_contains($metrics, 'U ' . self::RAISED_MARKS[0x0E48] . ' ;')) {
            return;
        }

        $font = Font::load("$file.ttf");
        $font->parse();
        $glyphs = array_flip($font->getData('post', 'names'));
        $font->close();

        $lines = '';
        foreach (self::RAISED_MARKS as $mark => $code) {
            $name = sprintf('uni%04X.small', $mark);
            $lines .= sprintf("U %d ; WX 0 ; N %s ; G %d\n", $code, $name, $glyphs[$name]);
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
