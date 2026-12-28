@php
    $systemModules = \App\Models\User::$systemModules;
    $selectedPermissions = $assignPermission ?? [];

    $moduleLabels = [
        // 1. Warehouse, Procurement & Site Assets
        'stock' => __('ข้อมูลอุปกรณ์และสต็อก (รวมทะเบียนคุม / รายงานอายุสต็อก / ชุดมือสอง / พิมพ์-สแกน QR)'),
        'stock count' => __('ตรวจนับสินค้า (Blind Stock Count)'),
        'stock category' => __('หมวดหมู่สต็อก'),
        'warehouse' => __('คลังสินค้า'),
        'stock movement' => __('การเคลื่อนไหวสต็อก'),
        'stock requisition' => __('ใบเบิกเครื่องแบบและอุปกรณ์'),
        'purchase request' => __('ใบขอสั่งซื้อ (PR)'),
        'purchase order' => __('ใบสั่งซื้อ (PO / PO ฉุกเฉิน)'),
        'goods receipt' => __('ใบรับของ (GR)'),
        'vendor selection' => __('ข้อมูลผู้ขายและการคัดเลือกผู้ขาย (Vendors)'),
        'vendor evaluation record' => __('บันทึกการประเมินผู้ขาย'),
        'unit asset register' => __('ทะเบียนทรัพย์สินหน่วยงานและการย้าย/ถอน'),
        'asset inspection' => __('การตรวจสอบสินทรัพย์'),
        'asset handover' => __('หนังสือส่งมอบทรัพย์สิน'),
        'asset incident report' => __('รายงานแจ้งเหตุทรัพย์สิน'),
        'safect stock report' => __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์'),

        // 2. HR, Guards & Attendance
        'user' => __('ผู้ใช้งานระบบ'),
        'guard' => __('พนักงานรักษาความปลอดภัย (รปภ.)'),
        'job application' => __('ใบสมัครงาน'),
        'job description' => __('ลักษณะงาน (Job Description)'),
        'permanent employee register' => __('ทะเบียนพนักงานประจำ'),
        'resignation form' => __('ใบลาออก'),
        'referral form' => __('แบบฟอร์มแนะนำบุคคล'),
        'employment confirmation' => __('หนังสือรับรองการจ้างงาน'),
        'personnel request' => __('ใบขอกำลังพล'),
        'personnel verification' => __('การตรวจสอบประวัติบุคลากร'),
        'disciplinary action' => __('การดำเนินการทางวินัย'),
        'attendance' => __('การลงเวลาทำงาน'),
        'user time attendance' => __('เวลาเข้า-ออกงานพนักงาน'),
        'leave' => __('การลา'),
        'day off' => __('วันหยุดประจำสัปดาห์'),

        // 3. Operations, Scheduling, Patrol & Incidents
        'scheduling' => __('ตารางเวรและจัดกำลังพล'),
        'duty type' => __('ประเภทหน้าที่'),
        'duty time' => __('ช่วงเวลากะทำงาน'),
        'parameter zone' => __('โซนและจุดตรวจ'),
        'check-in' => __('การเช็กอินปฏิบัติงาน'),
        'spot check' => __('การสุ่มตรวจหน้างาน (Spot Check)'),
        'patrol work' => __('งานสายตรวจ'),
        'patrol operation plan' => __('แผนปฏิบัติการสายตรวจ'),
        'patrol operation record' => __('บันทึกผลปฏิบัติการสายตรวจ'),
        'incident' => __('เหตุการณ์ทั่วไป'),
        'daily incident report' => __('รายงานเหตุการณ์ประจำวัน'),
        'abnormal incident report' => __('รายงานเหตุการณ์ผิดปกติ'),
        'guard inspection report' => __('รายงานการตรวจเยี่ยม รปภ.'),
        'central vehicle request' => __('คำขอใช้รถส่วนกลาง'),

        // 4. Marketing, CRM, Contracts & Site Survey
        'marketing dashboard' => __('แดชบอร์ดการตลาด พื้นที่งานระหว่างแผนก ไปป์ไลน์ และรายงาน'),
        'marketing document' => __('แม่แบบเอกสาร การปรับรุ่น และยกเลิกเอกสารการตลาด'),
        'contract addendum' => __('บันทึกแนบท้ายสัญญา และการต่ออายุสัญญา'),
        'client' => __('ข้อมูลลูกค้า / หน่วยงาน'),
        'basic customer information' => __('ข้อมูลพื้นฐานลูกค้า'),
        'client user assignment' => __('การมอบหมายผู้ใช้ให้ลูกค้า'),
        'contact' => __('ผู้ติดต่อ'),
        'website quote request' => __('คำขอใบเสนอราคาจากเว็บไซต์'),
        'site survey info' => __('ข้อมูลสำรวจหน้างาน'),
        'quotation' => __('ใบเสนอราคา (Quotation)'),
        'contract' => __('สัญญาจ้างพนักงาน'),
        'security employment contract' => __('สัญญาจ้างบริการรักษาความปลอดภัย'),
        'contract user' => __('ผู้ใช้งานสัญญา'),

        // 5. Finance, Accounting, Payroll & Tax
        'invoice-new' => __('ใบแจ้งหนี้ / ใบวางบิล'),
        'receipt' => __('ใบเสร็จรับเงิน'),
        'credit note tax invoice' => __('ใบลดหนี้ / ใบกำกับภาษี'),
        'expense' => __('ค่าใช้จ่าย'),
        'withdraw money' => __('ใบเบิกเงิน'),
        'reserve money' => __('เงินสำรองจ่าย'),
        'accept the debt' => __('หนังสือรับสภาพหนี้'),
        'purchase tax report' => __('รายงานภาษีซื้อ'),
        'profit loss' => __('รายงานกำไร-ขาดทุน'),
        'payroll' => __('เงินเดือน (Payroll)'),
        'user payroll' => __('ข้อมูลเงินเดือนพนักงาน'),
        'payroll documents' => __('เอกสารเงินเดือน'),
        'employee working summary' => __('สรุปเวลาทำงานพนักงาน'),
        'pnd3' => __('ภาษี ภ.ง.ด.3'),
        'social security' => __('ประกันสังคม'),

        // 6. Training, Development & Evaluation
        'guard training' => __('การฝึกอบรมเจ้าหน้าที่'),
        'training' => __('การอบรม (ระบบ LMS)'),
        'external training request' => __('คำขออบรมภายนอก'),
        'knowledge register' => __('ทะเบียนองค์ความรู้'),
        'list of event participants' => __('รายชื่อผู้เข้าร่วมกิจกรรม/อบรม'),
        'assessment form' => __('แบบประเมินผล'),
        'satisfaction assessment form' => __('แบบประเมินความพึงพอใจ'),
        'satisfaction assessment' => __('ผลการประเมินความพึงพอใจ'),
        'customer satisfaction form' => __('แบบสำรวจความพึงพอใจลูกค้า'),
        'performance assessment' => __('การประเมินผลการปฏิบัติงาน'),
        'employee performance form' => __('แบบประเมินผลพนักงาน'),
        'personnel development plan' => __('แผนพัฒนาบุคลากร'),

        // 7. ISO Quality, Audit & Risk Management
        'document registration' => __('ทะเบียนควบคุมเอกสาร'),
        'document request' => __('ใบคำขอเอกสาร'),
        'register of purpose' => __('ทะเบียนวัตถุประสงค์'),
        'objective report' => __('รายงานวัตถุประสงค์'),
        'management plan document' => __('เอกสารแผนการจัดการ'),
        'list of internal auditors' => __('รายชื่อผู้ตรวจติดตามภายใน'),
        'internal audit plan' => __('แผนตรวจติดตามภายใน'),
        'internal audit schedule' => __('กำหนดการตรวจติดตามภายใน'),
        'audit checklist' => __('รายการตรวจสอบ (Audit Checklist)'),
        'audit checklist question' => __('หัวข้อคำถาม Audit Checklist'),
        'corrective action request log' => __('ทะเบียนใบขอให้แก้ไข (CAR Log)'),
        'corrective action request document' => __('เอกสารใบขอให้แก้ไข (CAR)'),
        'measure risk level' => __('การประเมินระดับความเสี่ยง'),
        'risk assessment register' => __('ทะเบียนประเมินความเสี่ยง'),
        'calibration history' => __('ประวัติการสอบเทียบเครื่องมือ'),
        'feedback record' => __('บันทึกข้อเสนอแนะ'),
        'employer meeting report' => __('รายงานการประชุมผู้ว่าจ้าง'),
        'complainant' => __('ข้อร้องเรียน'),
        'third party record' => __('บันทึกบุคคลภายนอก'),

        // 8. System Settings, Notifications & Logs
        'settings' => __('ตั้งค่าระบบและเอกสาร'),
        'notification' => __('การแจ้งเตือน'),
        'note' => __('บันทึกช่วยจำ'),
        'logged history' => __('ประวัติการเข้าใช้งาน'),
    ];

    $departmentGroups = [
        'warehouse' => [
            'title' => __('ระบบคลังสินค้า จัดซื้อ และทรัพย์สินหน้างาน'),
            'icon' => 'ti ti-building-warehouse',
            'accent' => '#2563eb',
            'modules' => [
                'stock', 'stock count', 'stock category', 'warehouse', 'stock movement',
                'stock requisition', 'purchase request', 'purchase order', 'goods receipt',
                'vendor selection', 'vendor evaluation record', 'unit asset register',
                'asset inspection', 'asset handover', 'asset incident report', 'safect stock report',
            ],
        ],
        'hr_staff' => [
            'title' => __('บุคลากร พนักงาน รปภ. และการลงเวลา'),
            'icon' => 'ti ti-users',
            'accent' => '#0d9488',
            'modules' => [
                'user', 'guard', 'job application', 'job description', 'permanent employee register',
                'resignation form', 'referral form', 'employment confirmation', 'personnel request',
                'personnel verification', 'disciplinary action', 'attendance', 'user time attendance',
                'leave', 'day off',
            ],
        ],
        'operations' => [
            'title' => __('ปฏิบัติการหน้างาน ตารางเวร สายตรวจ และเหตุการณ์'),
            'icon' => 'ti ti-shield-check',
            'accent' => '#d97706',
            'modules' => [
                'scheduling', 'duty type', 'duty time', 'parameter zone', 'check-in', 'spot check',
                'patrol work', 'patrol operation plan', 'patrol operation record', 'incident',
                'daily incident report', 'abnormal incident report', 'guard inspection report',
                'central vehicle request',
            ],
        ],
        'marketing_crm' => [
            'title' => __('ลูกค้า การตลาด สัญญา และการสำรวจหน้างาน'),
            'icon' => 'ti ti-briefcase',
            'accent' => '#7c3aed',
            'modules' => [
                'marketing dashboard', 'marketing document', 'contract addendum',
                'client', 'basic customer information', 'client user assignment', 'contact',
                'website quote request', 'site survey info', 'quotation', 'contract',
                'security employment contract', 'contract user',
            ],
        ],
        'finance_payroll' => [
            'title' => __('การเงิน บัญชี เงินเดือน และภาษี'),
            'icon' => 'ti ti-report-money',
            'accent' => '#16a34a',
            'modules' => [
                'invoice-new', 'receipt', 'credit note tax invoice', 'expense', 'withdraw money',
                'reserve money', 'accept the debt', 'purchase tax report', 'profit loss',
                'payroll', 'user payroll', 'payroll documents', 'employee working summary',
                'pnd3', 'social security',
            ],
        ],
        'training_eval' => [
            'title' => __('ฝึกอบรม พัฒนาบุคลากร และประเมินผล'),
            'icon' => 'ti ti-school',
            'accent' => '#0284c7',
            'modules' => [
                'guard training', 'training', 'external training request', 'knowledge register',
                'list of event participants', 'assessment form', 'satisfaction assessment form',
                'satisfaction assessment', 'customer satisfaction form', 'performance assessment',
                'employee performance form', 'personnel development plan',
            ],
        ],
        'iso_audit' => [
            'title' => __('ระบบคุณภาพ ISO ตรวจติดตาม และจัดการความเสี่ยง'),
            'icon' => 'ti ti-clipboard-check',
            'accent' => '#475569',
            'modules' => [
                'document registration', 'document request', 'register of purpose', 'objective report',
                'management plan document', 'list of internal auditors', 'internal audit plan',
                'internal audit schedule', 'audit checklist', 'audit checklist question',
                'corrective action request log', 'corrective action request document',
                'measure risk level', 'risk assessment register', 'calibration history',
                'feedback record', 'employer meeting report', 'complainant', 'third party record',
            ],
        ],
        'system_admin' => [
            'title' => __('ตั้งค่าระบบ การแจ้งเตือน และประวัติการใช้งาน'),
            'icon' => 'ti ti-settings',
            'accent' => '#64748b',
            'modules' => [
                'settings', 'notification', 'note', 'logged history',
            ],
        ],
    ];

    $assignedModules = [];
    foreach ($departmentGroups as $gKey => $group) {
        $departmentGroups[$gKey]['modules'] = array_values(array_intersect($group['modules'], $systemModules));
        foreach ($departmentGroups[$gKey]['modules'] as $m) {
            $assignedModules[$m] = true;
        }
    }
    $fallbackModules = array_values(array_filter($systemModules, fn ($m) => ! isset($assignedModules[$m])));
    if (! empty($fallbackModules)) {
        $departmentGroups['other'] = [
            'title' => __('โมดูลอื่นๆ ในระบบ'),
            'icon' => 'ti ti-apps',
            'accent' => '#64748b',
            'modules' => $fallbackModules,
        ];
    }

    $matchPermission = function (string $module, $permission): bool {
        $permName = strtolower($permission->name);
        $modName = strtolower($module);
        $matches = str_contains($permName, $modName);
        if ($modName === 'stock' && (str_contains($permName, 'count stock') || str_contains($permName, 'stock count'))) {
            $matches = false;
        }
        if ($modName === 'stock' && str_contains($permName, 'uniform buyback')) {
            $matches = true;
        }
        if ($modName === 'goods receipt' && str_contains($permName, '3way match')) {
            $matches = true;
        }
        if ($modName === 'stock count') {
            $matches = str_contains($permName, 'count stock') || str_contains($permName, 'stock count');
        }
        if ($modName === 'user' && (str_contains($permName, 'client user assignment') || str_contains($permName, 'user time attendance') || str_contains($permName, 'user payroll'))) {
            $matches = false;
        }
        if ($modName === 'client' && str_contains($permName, 'client user assignment')) {
            $matches = false;
        }
        if ($modName === 'contract' && str_contains($permName, 'security employment contract')) {
            $matches = false;
        }
        if ($modName === 'contract' && str_contains($permName, 'employment confirmation')) {
            $matches = false;
        }
        if ($modName === 'security employment contract' && str_contains($permName, 'employment confirmation')) {
            $matches = false;
        }
        if ($modName === 'employment confirmation' && ! str_contains($permName, 'employment confirmation')) {
            $matches = false;
        }
        if ($modName === 'employment confirmation' && str_contains($permName, 'asset handover')) {
            $matches = false;
        }
        if ($modName === 'asset inspection' && str_contains($permName, 'asset handover')) {
            $matches = false;
        }
        if ($modName === 'asset incident report' && str_contains($permName, 'asset handover')) {
            $matches = false;
        }
        if ($modName === 'unit asset register' && str_contains($permName, 'asset handover')) {
            $matches = false;
        }
        if ($modName === 'asset handover' && ! str_contains($permName, 'asset handover')) {
            $matches = false;
        }
        if ($modName === 'spot check' && str_contains($permName, 'audit checklist')) {
            $matches = false;
        }
        if ($modName === 'check-in' && str_contains($permName, 'audit checklist')) {
            $matches = false;
        }
        if ($modName === 'internal audit plan' && str_contains($permName, 'audit checklist')) {
            $matches = false;
        }
        if ($modName === 'internal audit schedule' && str_contains($permName, 'audit checklist')) {
            $matches = false;
        }
        if ($modName === 'list of internal auditors' && str_contains($permName, 'audit checklist')) {
            $matches = false;
        }
        if ($modName === 'audit checklist' && str_contains($permName, 'audit checklist question')) {
            $matches = false;
        }
        if ($modName === 'audit checklist' && ! str_contains($permName, 'audit checklist')) {
            $matches = false;
        }
        if ($modName === 'audit checklist question' && ! str_contains($permName, 'audit checklist question')) {
            $matches = false;
        }
        if ($modName === 'audit checklist' && str_contains($permName, 'objective report')) {
            $matches = false;
        }
        if ($modName === 'audit checklist question' && str_contains($permName, 'objective report')) {
            $matches = false;
        }
        if ($modName === 'objective report' && ! str_contains($permName, 'objective report')) {
            $matches = false;
        }
        if ($modName === 'spot check' && str_contains($permName, 'objective report')) {
            $matches = false;
        }
        if ($modName === 'check-in' && str_contains($permName, 'objective report')) {
            $matches = false;
        }
        if ($modName === 'internal audit plan' && str_contains($permName, 'objective report')) {
            $matches = false;
        }
        if ($modName === 'internal audit schedule' && str_contains($permName, 'objective report')) {
            $matches = false;
        }
        if ($modName === 'list of internal auditors' && str_contains($permName, 'objective report')) {
            $matches = false;
        }
        if ($modName === 'register of purpose' && str_contains($permName, 'objective report')) {
            $matches = false;
        }
        if ($modName === 'objective report' && str_contains($permName, 'document request')) {
            $matches = false;
        }
        if ($modName === 'document request' && ! str_contains($permName, 'document request')) {
            $matches = false;
        }
        if ($modName === 'document request' && str_contains($permName, 'objective report')) {
            $matches = false;
        }
        if ($modName === 'audit checklist' && str_contains($permName, 'document request')) {
            $matches = false;
        }
        if ($modName === 'audit checklist question' && str_contains($permName, 'document request')) {
            $matches = false;
        }
        if ($modName === 'spot check' && str_contains($permName, 'document request')) {
            $matches = false;
        }
        if ($modName === 'check-in' && str_contains($permName, 'document request')) {
            $matches = false;
        }
        if ($modName === 'internal audit plan' && str_contains($permName, 'document request')) {
            $matches = false;
        }
        if ($modName === 'internal audit schedule' && str_contains($permName, 'document request')) {
            $matches = false;
        }
        if ($modName === 'list of internal auditors' && str_contains($permName, 'document request')) {
            $matches = false;
        }
        if ($modName === 'register of purpose' && str_contains($permName, 'document request')) {
            $matches = false;
        }
        if ($modName === 'objective report' && str_contains($permName, 'purchase tax report')) {
            $matches = false;
        }
        if ($modName === 'document request' && str_contains($permName, 'purchase tax report')) {
            $matches = false;
        }
        if ($modName === 'purchase tax report' && ! str_contains($permName, 'purchase tax report')) {
            $matches = false;
        }
        if ($modName === 'purchase tax report' && str_contains($permName, 'objective report')) {
            $matches = false;
        }
        if ($modName === 'purchase tax report' && str_contains($permName, 'document request')) {
            $matches = false;
        }
        if ($modName === 'audit checklist' && str_contains($permName, 'purchase tax report')) {
            $matches = false;
        }
        if ($modName === 'audit checklist question' && str_contains($permName, 'purchase tax report')) {
            $matches = false;
        }
        if ($modName === 'spot check' && str_contains($permName, 'purchase tax report')) {
            $matches = false;
        }
        if ($modName === 'check-in' && str_contains($permName, 'purchase tax report')) {
            $matches = false;
        }
        if ($modName === 'internal audit plan' && str_contains($permName, 'purchase tax report')) {
            $matches = false;
        }
        if ($modName === 'internal audit schedule' && str_contains($permName, 'purchase tax report')) {
            $matches = false;
        }
        if ($modName === 'list of internal auditors' && str_contains($permName, 'purchase tax report')) {
            $matches = false;
        }
        if ($modName === 'register of purpose' && str_contains($permName, 'purchase tax report')) {
            $matches = false;
        }
        if ($modName === 'contract' && (str_contains($permName, 'contract user') || str_contains($permName, 'contract addendum') || str_contains($permName, 'renew security contract'))) {
            $matches = false;
        }
        if ($modName === 'marketing dashboard') {
            $matches = in_array($permName, [
                'manage marketing dashboard',
                'manage marketing workspace',
                'manage lead pipeline',
                'manage new site handoff',
                'manage role handover',
                'view billing status',
                'export marketing report',
            ], true);
        }
        if ($modName === 'marketing document') {
            $matches = in_array($permName, [
                'manage document template',
                'revise marketing document',
                'void marketing document',
            ], true);
        }
        if ($modName === 'contract addendum') {
            $matches = in_array($permName, [
                'manage contract addendum',
                'renew security contract',
                'manage minimum wage rate',
            ], true);
        }
        if ($modName === 'patrol work' && in_array($permName, ['manage op site survey', 'manage patrol site survey'], true)) {
            $matches = true;
        }
        if ($modName === 'patrol work' && (str_contains($permName, 'patrol operation plan') || str_contains($permName, 'patrol operation record'))) {
            $matches = false;
        }
        if ($modName === 'patrol operation plan' && ! str_contains($permName, 'patrol operation plan')) {
            $matches = false;
        }
        if ($modName === 'patrol operation record' && ! str_contains($permName, 'patrol operation record')) {
            $matches = false;
        }
        if ($modName === 'stock' && (str_contains($permName, 'stock category') || str_contains($permName, 'stock movement') || str_contains($permName, 'stock requisition'))) {
            $matches = false;
        }
        if ($modName === 'stock' && str_contains($permName, 'safect stock report')) {
            $matches = false;
        }
        if ($modName === 'safect stock report' && ! str_contains($permName, 'safect stock report')) {
            $matches = false;
        }
        if ($modName === 'incident' && str_contains($permName, 'daily incident report')) {
            $matches = false;
        }
        if ($modName === 'incident' && str_contains($permName, 'abnormal incident report')) {
            $matches = false;
        }
        if ($modName === 'incident' && str_contains($permName, 'asset incident report')) {
            $matches = false;
        }
        if ($modName === 'payroll' && (str_contains($permName, 'payroll documents') || str_contains($permName, 'user payroll'))) {
            $matches = false;
        }
        if ($modName === 'check-in' && str_contains($permName, 'attendance')) {
            $matches = false;
        }
        if ($modName === 'attendance' && str_contains($permName, 'user time attendance')) {
            $matches = false;
        }
        if ($modName === 'invoice' && str_contains($permName, 'invoice-new')) {
            $matches = false;
        }
        if ($modName === 'receipt' && str_contains($permName, 'goods receipt')) {
            $matches = false;
        }
        if ($modName === 'note' && str_contains($permName, 'credit note tax invoice')) {
            $matches = false;
        }
        if ($modName === 'satisfaction assessment' && str_contains($permName, 'satisfaction assessment form')) {
            $matches = false;
        }
        if ($modName === 'assessment form' && str_contains($permName, 'satisfaction assessment form')) {
            $matches = false;
        }
        if ($modName === 'satisfaction assessment' && str_contains($permName, 'customer satisfaction form')) {
            $matches = false;
        }
        if ($modName === 'satisfaction assessment form' && str_contains($permName, 'customer satisfaction form')) {
            $matches = false;
        }
        if ($modName === 'customer satisfaction form' && ! str_contains($permName, 'customer satisfaction form')) {
            $matches = false;
        }
        if ($modName === 'site survey info' && ! str_contains($permName, 'site survey info')) {
            $matches = false;
        }
        if (($modName === 'satisfaction assessment' || $modName === 'satisfaction assessment form') && str_contains($permName, 'site survey info')) {
            $matches = false;
        }
        if ($modName === 'guard' && str_contains($permName, 'guard training')) {
            $matches = false;
        }
        if ($modName === 'guard' && str_contains($permName, 'guard inspection report')) {
            $matches = false;
        }
        if ($modName === 'guard training' && ! str_contains($permName, 'guard training')) {
            $matches = false;
        }
        if ($modName === 'training' && str_contains($permName, 'guard training')) {
            $matches = false;
        }
        if ($modName === 'training' && str_contains($permName, 'external training request')) {
            $matches = false;
        }
        if ($modName === 'external training request' && str_contains($permName, 'central vehicle request')) {
            $matches = false;
        }
        if ($modName === 'central vehicle request' && str_contains($permName, 'external training request')) {
            $matches = false;
        }
        if ($modName === 'list of event participants' && ! str_contains($permName, 'list of event participants')) {
            $matches = false;
        }
        if ($modName === 'list of internal auditors' && ! str_contains($permName, 'list of internal auditors')) {
            $matches = false;
        }
        if ($modName === 'internal audit schedule' && ! str_contains($permName, 'internal audit schedule')) {
            $matches = false;
        }
        if ($modName === 'internal audit schedule' && str_contains($permName, 'internal audit plan')) {
            $matches = false;
        }
        if ($modName === 'internal audit plan' && ! str_contains($permName, 'internal audit plan')) {
            $matches = false;
        }
        if ($modName === 'internal audit plan' && str_contains($permName, 'internal audit schedule')) {
            $matches = false;
        }
        if ($modName === 'internal audit schedule' && str_contains($permName, 'list of internal auditors')) {
            $matches = false;
        }
        if ($modName === 'list of internal auditors' && str_contains($permName, 'internal audit schedule')) {
            $matches = false;
        }
        if ($modName === 'corrective action request log' && ! str_contains($permName, 'corrective action request log')) {
            $matches = false;
        }
        if ($modName === 'corrective action request document' && ! str_contains($permName, 'corrective action request document')) {
            $matches = false;
        }
        if ($modName === 'corrective action request document' && str_contains($permName, 'corrective action request log')) {
            $matches = false;
        }
        if ($modName === 'corrective action request log' && str_contains($permName, 'corrective action request document')) {
            $matches = false;
        }
        if ($modName === 'feedback record' && ! str_contains($permName, 'feedback record')) {
            $matches = false;
        }
        if ($modName === 'management plan document' && ! str_contains($permName, 'management plan document')) {
            $matches = false;
        }
        if ($modName === 'basic customer information' && ! str_contains($permName, 'basic customer information')) {
            $matches = false;
        }
        if ($modName === 'permanent employee register' && str_contains($permName, 'knowledge register')) {
            $matches = false;
        }
        if ($modName === 'permanent employee register' && str_contains($permName, 'unit asset register')) {
            $matches = false;
        }
        if ($modName === 'knowledge register' && str_contains($permName, 'permanent employee register')) {
            $matches = false;
        }
        if ($modName === 'knowledge register' && str_contains($permName, 'unit asset register')) {
            $matches = false;
        }
        if ($modName === 'unit asset register' && (str_contains($permName, 'permanent employee register') || str_contains($permName, 'knowledge register'))) {
            $matches = false;
        }
        if ($modName === 'leave' && str_contains($permName, 'day off')) {
            $matches = false;
        }
        if ($modName === 'day off' && ! str_contains($permName, 'day off')) {
            $matches = false;
        }
        if ($modName === 'vendor selection' && str_contains($permName, 'vendor evaluation record')) {
            $matches = false;
        }
        if ($modName === 'vendor evaluation record' && ! str_contains($permName, 'vendor evaluation record')) {
            $matches = false;
        }
        if ($modName === 'measure risk level' && str_contains($permName, 'risk assessment register')) {
            $matches = false;
        }
        if ($modName === 'risk assessment register' && str_contains($permName, 'measure risk level')) {
            $matches = false;
        }
        if ($modName === 'performance assessment' && (str_contains($permName, 'employee performance form') || str_contains($permName, 'personnel development plan'))) {
            $matches = false;
        }
        if ($modName === 'employee performance form' && str_contains($permName, 'performance assessment')) {
            $matches = false;
        }
        if ($modName === 'personnel request' && str_contains($permName, 'personnel development plan')) {
            $matches = false;
        }
        if ($modName === 'personnel development plan' && str_contains($permName, 'performance assessment')) {
            $matches = false;
        }
        if ($modName === 'personnel development plan' && str_contains($permName, 'personnel request')) {
            $matches = false;
        }
        if ($modName === 'personnel request' && str_contains($permName, 'personnel verification')) {
            $matches = false;
        }
        if ($modName === 'personnel verification' && str_contains($permName, 'personnel request')) {
            $matches = false;
        }
        if ($modName === 'personnel verification' && ! str_contains($permName, 'personnel verification')) {
            $matches = false;
        }
        if ($modName === 'personnel development plan' && str_contains($permName, 'personnel verification')) {
            $matches = false;
        }
        if ($modName === 'personnel verification' && str_contains($permName, 'personnel development plan')) {
            $matches = false;
        }
        if ($modName === 'disciplinary action' && ! str_contains($permName, 'disciplinary action')) {
            $matches = false;
        }
        if ($modName === 'employee working summary' && ! str_contains($permName, 'employee working summary')) {
            $matches = false;
        }
        if ($modName === 'register of purpose' && (str_contains($permName, 'permanent employee register') || str_contains($permName, 'knowledge register') || str_contains($permName, 'unit asset register') || str_contains($permName, 'document registration') || str_contains($permName, 'risk assessment register') || str_contains($permName, 'employee performance form') || str_contains($permName, 'personnel development plan') || str_contains($permName, 'customer satisfaction form') || str_contains($permName, 'site survey info') || str_contains($permName, 'personnel verification') || str_contains($permName, 'disciplinary action') || str_contains($permName, 'corrective action request document') || str_contains($permName, 'feedback record') || str_contains($permName, 'management plan document') || str_contains($permName, 'internal audit plan'))) {
            $matches = false;
        }
        if (($modName === 'permanent employee register' || $modName === 'knowledge register' || $modName === 'unit asset register' || $modName === 'document registration' || $modName === 'risk assessment register' || $modName === 'employee performance form' || $modName === 'personnel development plan' || $modName === 'customer satisfaction form' || $modName === 'site survey info' || $modName === 'personnel verification' || $modName === 'disciplinary action' || $modName === 'corrective action request document' || $modName === 'feedback record' || $modName === 'management plan document' || $modName === 'internal audit plan') && str_contains($permName, 'register of purpose')) {
            $matches = false;
        }

        return $matches;
    };
    $shortLabels = [
        'warehouse' => __('คลังสินค้า'),
        'hr_staff' => __('บุคลากร'),
        'operations' => __('ปฏิบัติการ'),
        'marketing_crm' => __('การตลาด'),
        'finance_payroll' => __('การเงิน'),
        'training_eval' => __('อบรม'),
        'iso_audit' => __('ISO'),
        'system_admin' => __('ตั้งค่า'),
        'other' => __('อื่นๆ'),
    ];
    $labelSelectedSummary = __('เลือกแล้ว :checked / :total สิทธิ์');
@endphp
<div class="wh-perm-toolbar">
    <div class="wh-perm-toolbar-row">
        <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="ti ti-search"></i></span>
            <input type="text" id="perm-search-input" class="form-control" placeholder="{{ __('ค้นหาสิทธิ์หรือชื่อโมดูล...') }}" autocomplete="off">
        </div>
        <div class="wh-perm-toolbar-actions">
            <span class="wh-perm-count" id="perm-search-count"></span>
            <button type="button" id="btn-perm-expand-all" class="btn btn-sm btn-outline-secondary text-nowrap">{{ __('ขยายทั้งหมด') }}</button>
            <button type="button" id="btn-perm-collapse-all" class="btn btn-sm btn-outline-secondary text-nowrap">{{ __('พับทั้งหมด') }}</button>
        </div>
    </div>
    <div class="wh-perm-jump-pills">
        @foreach ($departmentGroups as $gKey => $grp)
            <button type="button" class="wh-perm-jump-pill" data-jump-group="{{ $gKey }}" style="--pill-accent: {{ $grp['accent'] }};">
                <i class="{{ $grp['icon'] }}" style="color: {{ $grp['accent'] }};"></i>
                {{ $shortLabels[$gKey] ?? $grp['title'] }}
            </button>
        @endforeach
    </div>
</div>

<div id="perm-groups-container">
    @foreach ($departmentGroups as $groupKey => $group)
        @php
            $groupModulesData = [];
            $groupTotal = 0;
            $groupChecked = 0;
            foreach ($group['modules'] as $module) {
                $matched = [];
                foreach ($permissionList as $permission) {
                    if ($matchPermission($module, $permission)) {
                        $matched[] = $permission;
                        $groupTotal++;
                        if (in_array($permission->id, $selectedPermissions)) {
                            $groupChecked++;
                        }
                    }
                }
                if (! empty($matched)) {
                    $groupModulesData[$module] = $matched;
                }
            }
        @endphp
        @if ($groupTotal > 0)
            <div class="wh-perm-group" data-perm-group="{{ $groupKey }}" data-group-title="{{ strtolower($group['title']) }}" style="--perm-accent: {{ $group['accent'] }};">
                <div class="wh-perm-header">
                    <button type="button" class="wh-perm-header-toggle" data-group-collapse="{{ $groupKey }}" aria-expanded="true">
                        <i class="ti ti-chevron-down wh-perm-chevron"></i>
                        <h6 class="wh-perm-title">
                            <i class="{{ $group['icon'] }}" style="color: {{ $group['accent'] }};"></i>
                            {{ $group['title'] }}
                        </h6>
                        <span class="wh-perm-count" data-group-count="{{ $groupKey }}">{{ $groupChecked }} / {{ $groupTotal }}</span>
                    </button>
                    <div class="form-check mb-0 flex-shrink-0">
                        <input type="checkbox" class="form-check-input perm-group-toggle" id="perm-toggle-{{ $groupKey }}" data-group-toggle="{{ $groupKey }}">
                        <label class="form-check-label small fw-semibold" for="perm-toggle-{{ $groupKey }}">
                            {{ __('เลือกทั้งหมดในหมวดนี้') }}
                        </label>
                    </div>
                </div>
                <div class="wh-perm-body">
                    @foreach ($groupModulesData as $module => $matchedPermissions)
                        @php $subLabel = $moduleLabels[$module] ?? ucfirst(__($module)); @endphp
                        <div class="wh-perm-row" data-perm-row data-module-text="{{ strtolower($module . ' ' . $subLabel) }}">
                            <div class="wh-perm-subhead">{{ $subLabel }}</div>
                            <div class="wh-perm-grid">
                                @foreach ($matchedPermissions as $permission)
                                    @php $permLabel = ucfirst(__($permission->name)); @endphp
                                    <div class="form-check wh-perm-item" data-perm-item data-perm-text="{{ strtolower($permission->name . ' ' . $permLabel) }}">
                                        {{ Form::checkbox('user_permission[]', $permission->id, in_array($permission->id, $selectedPermissions), ['class' => 'form-check-input perm-item-checkbox', 'id' => $module . '_permission' . $permission->id]) }}
                                        {{ Form::label($module . '_permission' . $permission->id, $permLabel, ['class' => 'form-check-label']) }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</div>
@push('script-page')
<script>
    (function () {
        var container = document.getElementById('perm-groups-container');
        if (!container) return;

        var searchInput = document.getElementById('perm-search-input');
        var searchCount = document.getElementById('perm-search-count');
        var stickySummary = document.getElementById('perm-sticky-summary');
        var summaryTemplate = @json($labelSelectedSummary);

        function syncGroupState(groupEl) {
            var key = groupEl.getAttribute('data-perm-group');
            var toggle = groupEl.querySelector('.perm-group-toggle');
            var badge = groupEl.querySelector('[data-group-count="' + key + '"]');
            var boxes = groupEl.querySelectorAll('.perm-item-checkbox');
            var total = boxes.length;
            var checked = 0;
            boxes.forEach(function (cb) { if (cb.checked) checked++; });
            if (badge) {
                badge.textContent = checked + ' / ' + total;
            }
            if (toggle) {
                toggle.checked = total > 0 && checked === total;
                toggle.indeterminate = checked > 0 && checked < total;
            }
        }

        function setGroupCollapsed(groupEl, collapsed) {
            groupEl.classList.toggle('is-collapsed', collapsed);
            var btn = groupEl.querySelector('.wh-perm-header-toggle');
            if (btn) {
                btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            }
        }

        function updateTotalBadge() {
            var allBoxes = container.querySelectorAll('.perm-item-checkbox');
            var visibleBoxes = 0;
            var checkedBoxes = 0;
            allBoxes.forEach(function (cb) {
                if (cb.checked) checkedBoxes++;
                var item = cb.closest('[data-perm-item]');
                if (item && !item.classList.contains('d-none')) {
                    visibleBoxes++;
                }
            });
            if (searchCount) {
                searchCount.textContent = visibleBoxes + ' / ' + allBoxes.length;
            }
            if (stickySummary) {
                stickySummary.textContent = summaryTemplate
                    .replace(':checked', checkedBoxes)
                    .replace(':total', allBoxes.length);
            }
        }

        container.querySelectorAll('.wh-perm-group').forEach(function (groupEl) {
            syncGroupState(groupEl);
            var toggle = groupEl.querySelector('.perm-group-toggle');
            if (toggle) {
                toggle.addEventListener('change', function () {
                    groupEl.querySelectorAll('.perm-item-checkbox').forEach(function (cb) {
                        cb.checked = toggle.checked;
                    });
                    syncGroupState(groupEl);
                    updateTotalBadge();
                });
            }
            var collapseBtn = groupEl.querySelector('.wh-perm-header-toggle');
            if (collapseBtn) {
                collapseBtn.addEventListener('click', function () {
                    setGroupCollapsed(groupEl, !groupEl.classList.contains('is-collapsed'));
                });
            }
            groupEl.addEventListener('change', function (e) {
                if (e.target && e.target.classList.contains('perm-item-checkbox')) {
                    syncGroupState(groupEl);
                    updateTotalBadge();
                }
            });
        });

        var expandAllBtn = document.getElementById('btn-perm-expand-all');
        var collapseAllBtn = document.getElementById('btn-perm-collapse-all');
        if (expandAllBtn) {
            expandAllBtn.addEventListener('click', function () {
                container.querySelectorAll('.wh-perm-group').forEach(function (g) { setGroupCollapsed(g, false); });
            });
        }
        if (collapseAllBtn) {
            collapseAllBtn.addEventListener('click', function () {
                container.querySelectorAll('.wh-perm-group').forEach(function (g) { setGroupCollapsed(g, true); });
            });
        }

        document.querySelectorAll('[data-jump-group]').forEach(function (pill) {
            pill.addEventListener('click', function () {
                var key = this.getAttribute('data-jump-group');
                var target = container.querySelector('[data-perm-group="' + key + '"]');
                if (!target) return;
                target.classList.remove('d-none');
                setGroupCollapsed(target, false);
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                var q = (this.value || '').trim().toLowerCase();
                container.querySelectorAll('.wh-perm-group').forEach(function (groupEl) {
                    var groupMatch = q !== '' && (groupEl.getAttribute('data-group-title') || '').indexOf(q) !== -1;
                    var anyRowVisible = false;
                    groupEl.querySelectorAll('[data-perm-row]').forEach(function (rowEl) {
                        var rowMatch = groupMatch || (q !== '' && (rowEl.getAttribute('data-module-text') || '').indexOf(q) !== -1);
                        var anyItemVisible = false;
                        rowEl.querySelectorAll('[data-perm-item]').forEach(function (itemEl) {
                            var show = q === '' || rowMatch || (itemEl.getAttribute('data-perm-text') || '').indexOf(q) !== -1;
                            itemEl.classList.toggle('d-none', !show);
                            if (show) anyItemVisible = true;
                        });
                        rowEl.classList.toggle('d-none', !anyItemVisible);
                        if (anyItemVisible) anyRowVisible = true;
                    });
                    groupEl.classList.toggle('d-none', !anyRowVisible);
                    if (q !== '' && anyRowVisible) {
                        setGroupCollapsed(groupEl, false);
                    }
                });
                updateTotalBadge();
            });
        }

        updateTotalBadge();
    })();
</script>
@endpush
