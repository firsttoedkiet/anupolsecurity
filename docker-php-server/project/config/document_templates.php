<?php

/**
 * แคตตาล็อกเอกสาร — ตั้งค่าเอกสาร (จัดตำแหน่งบล็อกข้อความ)
 *
 * layout_enabled = true → เปิดหน้า editor
 * print_applied = true → บันทึกตำแหน่งแล้วมีผลตอนพิมพ์จริง (ต่อ view ทีละเอกสาร)
 */

$genericBlocks = [
    'title' => [
        'label' => 'หัวเรื่องเอกสาร',
        'top_mm' => 0,
        'left_mm' => 0,
        'width_mm' => 190,
        'font_px' => 15,
        'sample' => 'หัวเรื่อง',
    ],
    'body' => [
        'label' => 'เนื้อหาหลัก',
        'top_mm' => 18,
        'left_mm' => 0,
        'width_mm' => 190,
        'font_px' => 12,
        'sample' => 'เนื้อหา / ข้อความในฟอร์ม',
    ],
    'signature_left' => [
        'label' => 'ลายเซ็น (ซ้าย)',
        'top_mm' => 120,
        'left_mm' => 0,
        'width_mm' => 90,
        'font_px' => 12,
        'sample' => 'ลงชื่อ …',
    ],
    'signature_right' => [
        'label' => 'ลายเซ็น (ขวา)',
        'top_mm' => 120,
        'left_mm' => 100,
        'width_mm' => 90,
        'font_px' => 12,
        'sample' => 'ลงชื่อ … / รับทราบ',
    ],
    'footer' => [
        'label' => 'ส่วนท้าย / ตาราง',
        'top_mm' => 150,
        'left_mm' => 0,
        'width_mm' => 190,
        'font_px' => 10,
        'sample' => 'ตารางหรือข้อความท้ายฟอร์ม',
    ],
];

$doc = static function (string $label, string $description, array $blocks, bool $printApplied = false, string $searchKeywords = '') {
    $entry = [
        'label' => $label,
        'description' => $description,
        'layout_enabled' => true,
        'print_applied' => $printApplied,
        'blocks' => $blocks,
    ];
    if ($searchKeywords !== '') {
        $entry['search_keywords'] = $searchKeywords;
    }

    return $entry;
};

$keyFromPrintRouteName = static function (string $routeName): ?string {
    if (! str_contains($routeName, '.print')) {
        return null;
    }
    $segments = explode('.', $routeName);
    $last = array_pop($segments);
    if ($last === 'print') {
        return $segments !== [] ? implode('-', $segments) : null;
    }
    if (str_starts_with($last, 'print-')) {
        $suffix = substr($last, 6);
        if ($suffix === '' || $segments === []) {
            return null;
        }

        return implode('-', $segments).'-'.$suffix;
    }

    return null;
};

$catalog = [
    'resignation-form' => $doc(
        'ใบลาออก',
        'จัดตำแหน่งหัวเรื่อง เนื้อหา ลายเซ็น และตารางท้ายฟอร์ม',
        [
            'title' => [
                'label' => 'หัวเรื่อง (ใบลาออก)',
                'top_mm' => 0,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 15,
                'sample' => 'ใบลาออก',
            ],
            'date_line' => [
                'label' => 'บรรทัดวันที่ (มุมขวา)',
                'top_mm' => 10,
                'left_mm' => 95,
                'width_mm' => 95,
                'font_px' => 12,
                'sample' => 'วันที่ … เดือน … พ.ศ. …',
            ],
            'header_lines' => [
                'label' => 'เรื่อง / เรียน',
                'top_mm' => 22,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 12,
                'sample' => 'เรื่อง ขอลาออก / เรียน กรรมการผู้จัดการ',
            ],
            'employee_info' => [
                'label' => 'ข้อมูลผู้ขอลาออก',
                'top_mm' => 38,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 12,
                'sample' => 'ชื่อ รหัส ตำแหน่ง หน่วยงาน วันที่ลาออก',
            ],
            'terms' => [
                'label' => 'ข้อตกลง / รายการ 1–3',
                'top_mm' => 78,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 12,
                'sample' => 'ข้อตกลงตามระเบียบบริษัท…',
            ],
            'applicant_sig' => [
                'label' => 'ลายเซ็นผู้ขอลาออก',
                'top_mm' => 118,
                'left_mm' => 95,
                'width_mm' => 95,
                'font_px' => 12,
                'sample' => 'ลงชื่อ … ผู้ขอลาออก',
            ],
            'footer_grid' => [
                'label' => 'ตารางท้ายฟอร์ม (ฝ่ายต่างๆ)',
                'top_mm' => 145,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 10,
                'sample' => 'ฝ่ายปฏิบัติการ / ฝ่ายทรัพยากรมนุษย์ / การเงิน / กรรมการ',
            ],
        ],
        true
    ),

    'disciplinary-action' => $doc(
        'หนังสือเตือน / หนังสือกล่าวโทษ',
        'จัดตำแหน่งหัวเรื่อง ลายเซ็นผู้กล่าวโทษ ส่วนที่ 3–4',
        [
            'title' => [
                'label' => 'หนังสือเตือน / หนังสือกล่าวโทษ',
                'top_mm' => 0,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 14,
                'sample' => 'หนังสือเตือน , หนังสือกล่าวโทษ',
            ],
            'section1_sign' => [
                'label' => 'ลายเซ็นผู้กล่าวโทษ (ส่วนที่ 1)',
                'top_mm' => 55,
                'left_mm' => 95,
                'width_mm' => 95,
                'font_px' => 12,
                'sample' => 'ลงชื่อ … ผู้กล่าวโทษ',
            ],
            'section3_sign' => [
                'label' => 'ลายเซ็นส่วนที่ 3',
                'top_mm' => 155,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 12,
                'sample' => 'ผู้พิจารณา / หน.ศูนย์ประสานงาน',
            ],
            'section4_sign' => [
                'label' => 'ลายเซ็นส่วนที่ 4 (ผู้รับโทษ / กรรมการ)',
                'top_mm' => 220,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 12,
                'sample' => 'ผู้รับโทษ / รับทราบ กรรมการผู้จัดการ',
            ],
        ],
        false
    ),

    'document-registration' => $doc('ทะเบียนรายชื่อเอกสาร', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'risk-assessment-register' => $doc('ทะเบียนรายการความเสี่ยง', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'employee-performance-form' => $doc('ใบประเมินผลการทดลองงานของพนักงาน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'personnel-development-plan' => $doc('แผนการพัฒนาบุคลากร', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'customer-satisfaction-form' => $doc('แบบประเมินความพึงพอใจของลูกค้า', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'site-survey-info' => $doc('ข้อมูลเบื้องต้นในการสำรวจสถานที่', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'personnel-verification' => $doc('คำร้องขอตรวจสอบประวัติอาชญากรรม', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'feedback-record' => $doc('บันทึกข้อเสนอแนะ / ข้อร้องเรียน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'management-plan' => $doc('แผนการบริหาร', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'register-of-purpose' => $doc('ทะเบียนวัตถุประสงค์', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'list-of-event-participants' => $doc('รายชื่อผู้เข้าร่วมกิจกรรม', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'list-of-internal-auditors' => $doc('รายชื่อผู้ตรวจติดตามภายใน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'internal-audit-schedule' => $doc('กำหนดการตรวจติดตามภายใน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'internal-audit-plan' => $doc('แผนการตรวจติดตามภายใน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'customer-information' => $doc('ข้อมูลลูกค้าเบื้องต้น', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'corrective-action-request' => $doc('ใบคำขอปฏิบัติการแก้ไข (CAR)', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'register-of-application-forms' => $doc('ทะเบียน CAR / ใบคำขอแก้ไข', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'unit-asset-register' => $doc('ทะเบียนทรัพย์สินหน่วยงาน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'register-of-employee' => $doc('ทะเบียนรายชื่อพนักงานประจำ', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'register-of-knowledge' => $doc('ทะเบียนรายการความรู้', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'abnormal-incident' => $doc('แบบบันทึกรายงานเหตุการณ์ผิดปกติ', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'personnel-request' => $doc('ใบแจ้งขออัตรากำลังคน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'calibration-history' => $doc('บันทึกประวัติการสอบเทียบ', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'job-description' => $doc('ใบกำหนดหน้าที่งาน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'referral-form' => $doc('ใบส่งตัวพนักงาน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา (จดหมาย / คำขอ / บัญชีรายชื่อ)', $genericBlocks),
    'external-training-request' => $doc('ขออนุมัติอบรมภายนอก', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'central-vehicle-request' => $doc('ใบขอใช้รถส่วนกลาง', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'vendor-selection' => $doc('Vendor Selection (AVL)', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'vendor-evaluation-record' => $doc('บันทึกการประเมินผู้ขาย', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'quotation' => $doc(
        'ใบเสนอราคา',
        'จัดตำแหน่งหัวเรื่อง ข้อมูลลูกค้า ตารางราคา และส่วนท้าย/ลายเซ็น',
        [
            'title' => [
                'label' => 'หัวเรื่อง (ใบเสนอราคา)',
                'top_mm' => 0,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 15,
                'sample' => 'ใบเสนอราคา',
            ],
            'customer_info' => [
                'label' => 'เลขที่ / วันที่ / ข้อมูลลูกค้า',
                'top_mm' => 10,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 12,
                'sample' => 'เลขที่ใบเสนอราคา วันที่ ชื่อลูกค้า ที่อยู่',
            ],
            'pricing_table' => [
                'label' => 'ตารางอัตราค่าบริการ',
                'top_mm' => 42,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 11,
                'sample' => 'ตารางกะ / จำนวน รปภ. / ราคา',
            ],
            'closing' => [
                'label' => 'ติดต่อ / ลายเซ็น / หมายเหตุท้าย',
                'top_mm' => 118,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 10,
                'sample' => 'ข้อความปิดท้ายและลายเซ็น 3 ช่อง',
            ],
        ],
        true
    ),
    'stock-requisition' => $doc(
        'ใบเบิกสินค้า / วัสดุ',
        'จัดตำแหน่งหัวเรื่อง ข้อมูลผู้เบิก ตารางรายการ และลายเซ็น',
        [
            'title' => [
                'label' => 'หัวเรื่อง (ใบเบิก)',
                'top_mm' => 0,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 15,
                'sample' => 'แบบฟอร์มใบเบิกเครื่องแบบและอุปกรณ์',
            ],
            'body' => [
                'label' => 'ข้อมูลผู้เบิก / วัตถุประสงค์',
                'top_mm' => 14,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 11,
                'sample' => 'ชื่อ ตำแหน่ง สังกัด วันที่ เลขที่ คลัง',
            ],
            'footer' => [
                'label' => 'ตารางรายการ + ลายเซ็น',
                'top_mm' => 48,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 10,
                'sample' => 'รายการวัสดุและตารางลายเซ็น 5 ช่อง',
            ],
        ],
        true
    ),
    'employment-contract' => $doc('สัญญาจ้าง', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'employment-confirmation' => $doc('หนังสือยืนยันการจ้าง', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'leave' => $doc('ใบลา', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'guard-inspection-report' => $doc(
        'ใบรายงานการตรวจ',
        'จัดตำแหน่งหัวเรื่อง ข้อมูลหัวฟอร์ม และตารางรายงาน',
        [
            'title' => [
                'label' => 'หัวเรื่องและข้อมูล (เจ้าหน้าที่ / หน่วยงาน / วันที่)',
                'top_mm' => 0,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 11,
                'sample' => 'ใบรายงานการตรวจ',
            ],
            'body' => [
                'label' => 'ตารางรายงานการตรวจ',
                'top_mm' => 22,
                'left_mm' => 0,
                'width_mm' => 190,
                'font_px' => 9,
                'sample' => 'ตารางหน่วยงาน รปภ. รายการตรวจ',
            ],
        ],
        true
    ),
    'daily-incident-report' => $doc('รายงานเหตุการณ์ประจำวัน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'satisfaction-assessment' => $doc('แบบประเมินความพึงพอใจ (เอกสาร)', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'performance-assessment' => $doc('แบบประเมินผลการปฏิบัติงาน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'objective-report' => $doc('รายงานวัตถุประสงค์', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'document-request' => $doc('คำขอเอกสาร', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'asset-handover' => $doc('ใบส่งมอบทรัพย์สิน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'patrol-operation-plan' => $doc('แผนปฏิบัติการลาดตระเวน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'patrol-operation-record' => $doc('บันทึกการปฏิบัติการลาดตระเวน', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
    'employer-meeting-report' => $doc('รายงานการประชุมนายจ้าง', 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks),
];

$printMetaPath = __DIR__.'/document_template_print_labels.php';
$printMeta = is_readable($printMetaPath) ? require $printMetaPath : [];
if (! is_array($printMeta)) {
    $printMeta = [];
}
$labelOverrides = is_array($printMeta['overrides'] ?? null) ? $printMeta['overrides'] : [];
$keywordOverrides = is_array($printMeta['keywords'] ?? null) ? $printMeta['keywords'] : [];
$extraLabels = is_array($printMeta['labels'] ?? null) ? $printMeta['labels'] : [];

$viewsRoot = dirname(__DIR__).'/resources/views';
foreach (glob($viewsRoot.'/*/print*.blade.php') ?: [] as $printViewPath) {
    $module = basename(dirname($printViewPath));
    $file = basename($printViewPath, '.blade.php');
    if ($file === 'print') {
        $key = $module;
    } elseif (str_starts_with($file, 'print-')) {
        $key = $module.'-'.substr($file, 6);
    } else {
        continue;
    }
    if (isset($catalog[$key])) {
        continue;
    }
    $label = trim((string) ($extraLabels[$key] ?? ''));
    if ($label === '') {
        $label = str_replace('-', ' ', $key);
    }
    $catalog[$key] = $doc($label, 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks);
}

$routesPath = dirname(__DIR__).'/routes/web.php';
if (is_readable($routesPath)) {
    $routesContents = file_get_contents($routesPath);
    if (is_string($routesContents) && preg_match_all("/->name\\('([^']+)'\\)/", $routesContents, $routeMatches)) {
        foreach ($routeMatches[1] as $routeName) {
            $key = $keyFromPrintRouteName((string) $routeName);
            if ($key === null || isset($catalog[$key])) {
                continue;
            }
            $label = trim((string) ($extraLabels[$key] ?? ''));
            if ($label === '') {
                $label = str_replace('-', ' ', $key);
            }
            $catalog[$key] = $doc($label, 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks);
        }
    }
}

foreach ($extraLabels as $extraKey => $extraLabel) {
    $extraKey = (string) $extraKey;
    if ($extraKey === '' || isset($catalog[$extraKey])) {
        continue;
    }
    $label = trim((string) $extraLabel);
    if ($label === '') {
        continue;
    }
    $catalog[$extraKey] = $doc($label, 'จัดตำแหน่งหัวเรื่องและเนื้อหา', $genericBlocks);
}

foreach ($labelOverrides as $overrideKey => $overrideLabel) {
    $overrideKey = (string) $overrideKey;
    $overrideLabel = trim((string) $overrideLabel);
    if ($overrideKey === '' || $overrideLabel === '' || ! isset($catalog[$overrideKey])) {
        continue;
    }
    $catalog[$overrideKey]['label'] = $overrideLabel;
}

foreach ($keywordOverrides as $keywordKey => $keywordText) {
    $keywordKey = (string) $keywordKey;
    $keywordText = trim((string) $keywordText);
    if ($keywordKey === '' || $keywordText === '' || ! isset($catalog[$keywordKey])) {
        continue;
    }
    $catalog[$keywordKey]['search_keywords'] = $keywordText;
}

uasort(
    $catalog,
    static fn (array $a, array $b): int => strcmp((string) ($a['label'] ?? ''), (string) ($b['label'] ?? ''))
);

return $catalog;
