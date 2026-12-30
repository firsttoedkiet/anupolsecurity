<?php

use App\Mail\Common;
use App\Mail\EmailVerification;
use App\Mail\TestMail;
use App\Models\Attendance;
use App\Models\AuthPage;
use App\Models\Client;
use App\Models\Custom;
use App\Models\FAQ;
use App\Models\Guard;
use App\Models\GuardTraining;
use App\Models\HomePage;
use App\Models\Incident;
use App\Models\Invoice;
use App\Models\Leave;
use App\Models\LoggedHistory;
use App\Models\Notification;
use App\Models\Page;
use App\Models\PayRoll;
use App\Models\Scheduling;
use App\Models\SpotCheck;
use App\Models\Subscription;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Carbon\Carbon;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FAQRCode\Google2FA;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Twilio\Rest\Client as RestClient;

if (!function_exists('settingsKeys')) {
    function settingsKeys()
    {
        return $settingsKeys = [
            "app_name" => "",
            "theme_mode" => "light",
            "layout_font" => "Sarabun",
            "accent_color" => "preset-6",
            "color_type" => "preset",
            "custom_color" => "--primary-rgb: 0,0,0",
            "custom_color_code" => "#000000",
            "sidebar_caption" => "true",
            "theme_layout" => "ltr",
            "layout_width" => "false",
            "owner_email_verification" => "off",
            "landing_page" => "on",
            "register_page" => "on",
            "company_logo" => "logo.png",
            "company_favicon" => "favicon.png",
            "landing_logo" => "landing_logo.png",
            "light_logo" => "light_logo.png",
            "meta_seo_title" => "",
            "meta_seo_keyword" => "",
            "meta_seo_description" => "",
            "meta_seo_image" => "",
            "company_date_format" => "M j, Y",
            "company_time_format" => "g:i A",
            "company_name" => "",
            "company_phone" => "",
            "company_address" => "",
            "company_email" => "",
            "company_tax_id" => "",
            "company_email_from_name" => "",
            "google_recaptcha" => "off",
            "recaptcha_key" => "",
            "recaptcha_secret" => "",
            "google_maps_api_key" => "",
            'SERVER_DRIVER' => "",
            'SERVER_HOST' => "",
            'SERVER_PORT' => "",
            'SERVER_USERNAME' => "",
            'SERVER_PASSWORD' => "",
            'SERVER_ENCRYPTION' => "",
            'FROM_EMAIL' => "",
            'FROM_NAME' => "",
            "guard_number_prefix" => "#GRD-000",
            "client_number_prefix" => "#CLI-000",
            "payroll_prefix" => "#PR-000",
            "invoice_prefix" => "#INV-000",
            "quotation_prefix" => "QT-",
            "quotation_contact_person" => "",
            "quotation_footer_note_1" => "กำหนดวางบิลทุกวันที่ 25-31 ของทุกเดือน กำหนดชำระภายในวันที่ 15 ของเดือนถัดไป",
            "quotation_footer_note_2" => "ราคาที่เสนอเป็นราคาที่รวมค่าประกันสังคม/เงินกองทุนทดแทน อุปกรณ์และสิ่งจำเป็นในการปฏิบัติงาน รวมทั้งค่าบริหารจัดการแล้ว",
            "quotation_footer_note_3" => "ค่าบริการดังกล่าวคำนวนจากฐานค่าแรงปัจจุบัน และค่าล่วงเวลา 1.25 เท่าจากประกาศในราชกิจจาฯ ซึ่งมีผลบังคับใช้วันที่ 24 เมษายน 2569",
            "quotation_footer_note_4" => "ทั้งนี้เมื่อมีประกาศปรับค่าจ้างขั้นต่ำโดยกระทรวงแรงงาน ผู้ว่าจ้างต้องปรับค่าจ้างให้สอดคล้องกับนโยบายภาครัฐด้วย",
            'CURRENCY' => "USD",
            'CURRENCY_SYMBOL' => "$",
            'STRIPE_PAYMENT' => "off",
            'STRIPE_KEY' => "",
            'STRIPE_SECRET' => "",
            "paypal_payment" => "off",
            "paypal_mode" => "",
            "paypal_client_id" => "",
            "paypal_secret_key" => "",
            "bank_transfer_payment" => "off",
            "bank_name" => "",
            "bank_holder_name" => "",
            "bank_account_number" => "",
            "bank_ifsc_code" => "",
            "bank_other_details" => "",
            "flutterwave_payment" => "off",
            "flutterwave_public_key" => "",
            "flutterwave_secret_key" => "",
            "timezone" => "",
            "footer_column_1" => "Quick Links",
            "footer_column_1_enabled" => "active",
            "footer_column_2" => "Help",
            "footer_column_2_enabled" => "active",
            "footer_column_3" => "OverView",
            "footer_column_3_enabled" => "active",
            "footer_column_4" => "Core System",
            "footer_column_4_enabled" => "active",
            "pricing_feature" => "on",
            "copyright" => "",
            "paystack_payment" => "off",
            "paystack_public_key" => "",
            "paystack_secret_key" => "",

            'twilio_sid' => '',
            'twilio_token' => '',
            'twilio_from_number' => '',

            'contract' => '',
            'marketing_stale_deal_days' => (int) config('marketing.stale_deal_days', 14),
            'quotation_complete_stamp_enabled' => '1',
            'quotation_complete_stamp_text' => 'เอกสารฉบับสมบูรณ์',
            'quotation_complete_stamp_subtext' => 'APPROVED / FINAL',
            'quotation_complete_stamp_image' => '',

            'rate_fine' => '0',
            'rate_hourly' => '0',
            'rate_ot' => '0',

            'shift_morning_lineup_start' => '06:30',
            'shift_morning_lineup_end' => '06:45',
            'shift_morning_normal_start' => '06:55',
            'shift_morning_normal_end' => '07:00',
            'shift_morning_late_start' => '07:06',
            'shift_morning_late_end' => '07:06',
            'shift_morning_absent_start' => '07:30',
            'shift_morning_absent_end' => '07:30',

            'shift_night_lineup_start' => '18:30',
            'shift_night_lineup_end' => '18:45',
            'shift_night_normal_start' => '18:55',
            'shift_night_normal_end' => '19:00',
            'shift_night_late_start' => '19:06',
            'shift_night_late_end' => '19:06',
            'shift_night_absent_start' => '19:30',
            'shift_night_absent_end' => '19:30',

            /* มือถือสายตรวจ: on = จำกัดไซต์ตามมอบหมาย + geofence; off = ยืดหยุ่น */
            'patrol_strict_main_site' => 'on',

            /* ตั้งค่าเอกสาร — หัวกระดาษ / ฟอนต์พิมพ์ (ใช้ร่วมทุกใบ) */
            'document_letterhead_logo_max_px' => '115',
            'document_letterhead_cert_max_px' => '66',
            'document_letterhead_name_th_font_rem' => '1.45',
            'document_letterhead_name_en_font_rem' => '1.12',
            'document_letterhead_address_font_px' => '13',
            'document_letterhead_logo_col_width_px' => '112',
            'document_letterhead_cert_col_width_px' => '132',
            'document_print_font_px' => '12',
        ];
    }
}

if (!function_exists('documentLetterheadSettings')) {
    /**
     * ค่าหัวกระดาษและฟอนต์เอกสารพิมพ์ — จากเมนูตั้งค่าเอกสาร
     */
    function documentLetterheadSettings(): array
    {
        $s = settings();

        $intPx = static function (string $key, int $default) use ($s): int {
            $v = (int) ($s[$key] ?? $default);

            return max(1, $v);
        };

        $floatRem = static function (string $key, float $default) use ($s): float {
            $v = (float) ($s[$key] ?? $default);

            return max(0.5, round($v, 2));
        };

        $logoPx = $intPx('document_letterhead_logo_max_px', 115);
        $certPx = $intPx('document_letterhead_cert_max_px', 66);

        return [
            'logo_max_height' => $logoPx . 'px',
            'cert_max_height' => $certPx . 'px',
            'name_th_font_rem' => $floatRem('document_letterhead_name_th_font_rem', 1.45),
            'name_en_font_rem' => $floatRem('document_letterhead_name_en_font_rem', 1.12),
            'address_font_px' => $intPx('document_letterhead_address_font_px', 13),
            'logo_col_width_px' => $intPx('document_letterhead_logo_col_width_px', 112),
            'cert_col_width_px' => $intPx('document_letterhead_cert_col_width_px', 132),
            'print_body_font_px' => $intPx('document_print_font_px', 12),
        ];
    }
}

if (!function_exists('documentLetterheadContent')) {
    /**
     * ข้อความหัวกระดาษ — เรียง 5 บรรทัดตามแบบมาตรฐาน (ชื่อไทย / ชื่ออังกฤษ / ที่อยู่ไทย / โทร+อีเมล / ที่อยู่อังกฤษ)
     */
    function documentLetterheadContent(?array $settings = null): array
    {
        $s = $settings ?? settings();
        $phone = trim((string) ($s['company_phone'] ?? ''));
        if ($phone === '') {
            $phone = '043042608';
        }
        $email = trim((string) ($s['company_email'] ?? ''));
        if ($email === '') {
            $email = 'anupol2550@hotmail.com';
        }

        $canonicalAddressTh = 'สำนักงานใหญ่ : 137/2 หมู่ 15 ถนนกลางเมือง ตำบลเมืองเก่า อำเภอเมือง จังหวัดขอนแก่น 40000';

        $raw = trim((string) ($s['company_address'] ?? ''));
        $addressTh = preg_replace('/\s*โทร\..*$/u', '', $raw);
        $addressTh = preg_replace('/\s*Email:.*$/iu', '', $addressTh);
        $addressTh = trim((string) $addressTh);

        if ($addressTh === '' || ! preg_match('/137\/2/u', $addressTh)) {
            $addressTh = $canonicalAddressTh;
        } else {
            if (! preg_match('/สำนักงานใหญ่\s*:/u', $addressTh)) {
                $addressTh = preg_replace('/^สำนักงานใหญ่\s*/u', 'สำนักงานใหญ่ : ', $addressTh, 1);
            }
            if (preg_match('/137\/2\s+หมู่\s*15/u', $addressTh) && ! preg_match('/ถนนกลางเมือง/u', $addressTh)) {
                $addressTh = preg_replace('/(137\/2\s+หมู่\s*15)\s*/u', '$1 ถนนกลางเมือง ', $addressTh, 1);
            }
            $addressTh = preg_replace('/\s+/u', ' ', $addressTh);
        }

        $nbsp = "\xc2\xa0";

        $addressTh = preg_replace('/\s+(40000)\s*$/u', $nbsp . '$1', $addressTh);

        $contactLine = 'โทร.' . $nbsp . $phone . $nbsp . 'Email:' . $nbsp . $email;
        $addressEn = '137/2 Moo 15, Tambon Muang Kao, Amphur Muang, Khon Kaen' . $nbsp . '40000' . $nbsp . 'Tel.' . $nbsp . $phone;

        return [
            'name_th' => 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จำกัด',
            'name_en' => 'SECURITY ANUPOL INTERGROUP CO. LTD.',
            'address_th' => $addressTh,
            'contact_line' => $contactLine,
            'address_en' => $addressEn,
        ];
    }
}

if (!function_exists('documentTemplateCatalog')) {
    function documentTemplateCatalog(): array
    {
        $path = config_path('document_templates.php');
        if (is_readable($path)) {
            $fromFile = require $path;
            if (is_array($fromFile) && $fromFile !== []) {
                return $fromFile;
            }
        }

        $catalog = config('document_templates');

        return is_array($catalog) ? $catalog : [];
    }
}

if (!function_exists('documentTemplate')) {
    function documentTemplate(string $key): ?array
    {
        $catalog = documentTemplateCatalog();

        return $catalog[$key] ?? null;
    }
}

if (!function_exists('documentLayoutSettingName')) {
    function documentLayoutSettingName(string $key): string
    {
        return 'document_layout_' . str_replace('-', '_', $key);
    }
}

if (!function_exists('documentLayout')) {
    /**
     * @return array{enabled: bool, blocks: array<string, array<string, mixed>>}
     */
    function documentLayout(string $key): array
    {
        $template = documentTemplate($key);
        if ($template === null) {
            return ['enabled' => false, 'blocks' => []];
        }

        $defaults = [];
        foreach ($template['blocks'] ?? [] as $blockId => $block) {
            $defaults[$blockId] = [
                'top_mm' => (float) ($block['top_mm'] ?? 0),
                'left_mm' => (float) ($block['left_mm'] ?? 0),
                'width_mm' => (float) ($block['width_mm'] ?? 180),
                'font_px' => (int) ($block['font_px'] ?? 12),
            ];
            if (isset($block['height_mm'])) {
                $defaults[$blockId]['height_mm'] = (float) $block['height_mm'];
            }
        }

        $raw = settings()[documentLayoutSettingName($key)] ?? '';
        $saved = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (! is_array($saved)) {
            return [
                'enabled' => false,
                'blocks' => $defaults,
            ];
        }

        $enabled = ! empty($saved['enabled']);
        $merged = $defaults;
        foreach ($saved['blocks'] ?? [] as $blockId => $pos) {
            if (! isset($merged[$blockId]) || ! is_array($pos)) {
                continue;
            }
            foreach (['top_mm', 'left_mm', 'width_mm', 'height_mm', 'font_px'] as $field) {
                if (array_key_exists($field, $pos) && $pos[$field] !== null && $pos[$field] !== '') {
                    $merged[$blockId][$field] = $field === 'font_px'
                        ? (int) $pos[$field]
                        : (float) $pos[$field];
                }
            }
        }

        return [
            'enabled' => $enabled,
            'blocks' => $merged,
        ];
    }
}

if (!function_exists('documentLayoutActive')) {
    function documentLayoutActive(string $key): bool
    {
        return documentLayout($key)['enabled'] ?? false;
    }
}

if (!function_exists('settings')) {
    function settings()
    {
        $settingData = DB::table('settings');
        if (\Auth::check()) {
            $userId = parentId();
            $settingData = $settingData->where('parent_id', $userId);
        } else {
            $settingData = $settingData->where('parent_id', 1);
        }
        $settingData = $settingData->get();
        $details = settingsKeys();

        foreach ($settingData as $row) {
            $details[$row->name] = $row->value;
        }

        // Backend uses Sarabun globally (override legacy Roboto/Poppins/Inter in DB).
        $details['layout_font'] = 'Sarabun';

        config(
            [
                'captcha.secret' => $details['recaptcha_secret'],
                'captcha.sitekey' => $details['recaptcha_key'],
                'options' => [
                    'timeout' => 30,
                ]
            ]
        );

        return $details;
    }
}

if (!function_exists('settingsById')) {

    function settingsById($userId)
    {
        $data = DB::table('settings');
        $data = $data->where('parent_id', $userId);
        $data = $data->get();
        $settings = settingsKeys();

        foreach ($data as $row) {
            $settings[$row->name] = $row->value;
        }

        $settings['layout_font'] = 'Sarabun';

        config(
            [
                'captcha.secret' => $settings['recaptcha_secret'],
                'captcha.sitekey' => $settings['recaptcha_key'],
                'options' => [
                    'timeout' => 30,
                ],
            ]
        );

        return $settings;
    }
}

if (!function_exists('marketingStaleDealDays')) {
    function marketingStaleDealDays(?int $parentId = null): int
    {
        $default = max(1, (int) config('marketing.stale_deal_days', 14));
        if (!\Illuminate\Support\Facades\Schema::hasTable('settings')) {
            return $default;
        }

        $resolvedParentId = $parentId ?? (\Auth::check() ? (int) parentId() : 1);
        $raw = DB::table('settings')
            ->where('name', 'marketing_stale_deal_days')
            ->where('parent_id', $resolvedParentId)
            ->value('value');

        if ($raw === null || $raw === '') {
            $raw = DB::table('settings')
                ->where('name', 'marketing_stale_deal_days')
                ->where('parent_id', 1)
                ->value('value');
        }

        $days = is_numeric($raw) ? (int) $raw : $default;

        return ($days >= 1 && $days <= 365) ? $days : $default;
    }
}

if (!function_exists('marketingSettingValue')) {
    /** ค่าตั้งค่าการตลาดของบริษัท ถ้าบริษัทยังไม่ได้ตั้งใช้ค่ากลางของ parent 1 */
    function marketingSettingValue(string $name, ?int $parentId = null): ?string
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('settings')) {
            return null;
        }

        $resolvedParentId = $parentId ?? (\Auth::check() ? (int) parentId() : 1);
        foreach (array_unique([$resolvedParentId, 1]) as $id) {
            $value = DB::table('settings')->where('name', $name)->where('parent_id', $id)->value('value');
            if ($value !== null && $value !== '') {
                return (string) $value;
            }
        }

        return null;
    }
}

if (!function_exists('marketingQuotationExecutiveThreshold')) {
    /** วงเงินใบเสนอราคาที่หัวหน้าฝ่ายการตลาดอนุมัติจบได้ 0 = ส่งผู้บริหารทุกใบ */
    function marketingQuotationExecutiveThreshold(?int $parentId = null): float
    {
        $raw = marketingSettingValue('marketing_quotation_executive_threshold', $parentId);

        return max(0.0, is_numeric($raw) ? (float) $raw : (float) config('marketing.quotation_executive_threshold', 0));
    }
}

if (!function_exists('marketingEventReminderDays')) {
    function marketingEventReminderDays(?int $parentId = null): int
    {
        $raw = marketingSettingValue('marketing_event_reminder_days', $parentId);
        $days = is_numeric($raw) ? (int) $raw : (int) config('marketing.event_reminder_days', 30);

        return ($days >= 1 && $days <= 180) ? $days : 30;
    }
}

if (!function_exists('subscriptionPaymentSettings')) {
    function subscriptionPaymentSettings()
    {
        $settingData = DB::table('settings')->where('type', 'payment')->where('parent_id', '=', 1)->get();
        $result = [
            'CURRENCY' => "USD",
            'CURRENCY_SYMBOL' => "$",
            'STRIPE_PAYMENT' => "off",
            'STRIPE_KEY' => "",
            'STRIPE_SECRET' => "",
            "paypal_payment" => "off",
            "paypal_mode" => "",
            "paypal_client_id" => "",
            "paypal_secret_key" => "",
            "bank_transfer_payment" => "off",
            "bank_name" => "",
            "bank_holder_name" => "",
            "bank_account_number" => "",
            "bank_ifsc_code" => "",
            "bank_other_details" => "",
            "flutterwave_payment" => "off",
            "flutterwave_public_key" => "",
            "flutterwave_secret_key" => "",
            "paystack_payment" => "off",
            "paystack_public_key" => "",
            "paystack_secret_key" => "",

        ];

        foreach ($settingData as $setting) {
            $result[$setting->name] = $setting->value;
        }

        return $result;
    }
}

if (!function_exists('invoicePaymentSettings')) {
    function invoicePaymentSettings($id)
    {
        $settingData = DB::table('settings')->where('type', 'payment')->where('parent_id', $id)->get();
        $result = [
            'CURRENCY' => "USD",
            'CURRENCY_SYMBOL' => "$",
            'STRIPE_PAYMENT' => "off",
            'STRIPE_KEY' => "",
            'STRIPE_SECRET' => "",
            "paypal_payment" => "off",
            "paypal_mode" => "",
            "paypal_client_id" => "",
            "paypal_secret_key" => "",
            "bank_transfer_payment" => "off",
            "bank_name" => "",
            "bank_holder_name" => "",
            "bank_account_number" => "",
            "bank_ifsc_code" => "",
            "bank_other_details" => "",
            "flutterwave_payment" => "off",
            "flutterwave_public_key" => "",
            "flutterwave_secret_key" => "",
            "paystack_payment" => "off",
            "paystack_public_key" => "",
            "paystack_secret_key" => "",

        ];

        foreach ($settingData as $row) {
            $result[$row->name] = $row->value;
        }
        return $result;
    }
}

if (!function_exists('getSettingsValByName')) {
    function getSettingsValByName($key)
    {
        $setting = settings();
        if (!isset($setting[$key]) || empty($setting[$key])) {
            $setting[$key] = '';
        }

        return $setting[$key];
    }
}

if (!function_exists('googleMapsApiKey')) {
    /**
     * Google Maps JavaScript API key: tenant DB setting first, then env GOOGLE_MAPS_API_KEY.
     */
    function googleMapsApiKey(): ?string
    {
        $db = trim((string) getSettingsValByName('google_maps_api_key'));
        if ($db !== '') {
            return $db;
        }
        $env = config('services.google_maps.api_key');
        if ($env !== null && $env !== '') {
            return (string) $env;
        }

        return null;
    }
}

if (!function_exists('getSettingsValByIdName')) {
    function getSettingsValByIdName($id, $key)
    {
        $setting = settingsById($id);
        if (!isset($setting[$key]) || empty($setting[$key])) {
            $setting[$key] = '';
        }

        return $setting[$key];
    }
}

if (!function_exists('settingDateFormat')) {
    function settingDateFormat($settings, $date)
    {
        return date($settings['company_date_format'], strtotime($date));
    }
}
if (!function_exists('settingPriceFormat')) {
    function settingPriceFormat($settings, $price, int $decimals = 2)
    {
        return $settings['CURRENCY_SYMBOL'] . moneyFormat($price, $decimals);
    }
}
if (!function_exists('settingTimeFormat')) {
    function settingTimeFormat($settings, $time)
    {
        return date($settings['company_time_format'], strtotime($time));
    }
}
if (!function_exists('dateFormat')) {
    function dateFormat($date)
    {
        if (empty($date)) {
            return '-';
        }

        $settings = settings();

        // Handle Carbon instance
        if ($date instanceof \Carbon\Carbon) {
            return $date->format($settings['company_date_format']);
        }

        // Handle string date
        if (is_string($date)) {
            return date($settings['company_date_format'], strtotime($date));
        }

        return '-';
    }
}
if (!function_exists('dateFormatWithEra')) {
    function dateFormatWithEra($date)
    {
        if (empty($date)) {
            return '-';
        }

        $locale = \App::getLocale();
        // Check if locale is Thai (could be 'thai', 'th', or 'th_TH')
        $isThai = (stripos($locale, 'th') !== false);

        // Get date value
        $dateValue = null;
        if ($date instanceof \Carbon\Carbon) {
            $dateValue = $date->copy();
        } elseif (is_string($date)) {
            $dateValue = \Carbon\Carbon::parse($date);
        } else {
            return '-';
        }

        // Set locale for month names
        if ($isThai) {
            // Try to set Thai locale, fallback to 'th' if 'th_TH' is not available
            try {
                $dateValue->locale('th_TH');
            } catch (\Exception $e) {
                try {
                    $dateValue->locale('th');
                } catch (\Exception $e2) {
                    // If locale setting fails, use manual month names
                }
            }

            // Format: d F Y (e.g., 24 มกราคม 2569)
            $year = (int) $dateValue->format('Y');
            $buddhistYear = $year + 543;

            // Get month name in Thai
            $monthName = $dateValue->format('F');
            // If month name is still in English, use manual mapping
            if (in_array($monthName, ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'])) {
                $thaiMonths = [
                    'January' => 'มกราคม',
                    'February' => 'กุมภาพันธ์',
                    'March' => 'มีนาคม',
                    'April' => 'เมษายน',
                    'May' => 'พฤษภาคม',
                    'June' => 'มิถุนายน',
                    'July' => 'กรกฎาคม',
                    'August' => 'สิงหาคม',
                    'September' => 'กันยายน',
                    'October' => 'ตุลาคม',
                    'November' => 'พฤศจิกายน',
                    'December' => 'ธันวาคม'
                ];
                $monthName = $thaiMonths[$monthName] ?? $monthName;
            }

            $day = $dateValue->format('d');
            $formattedDate = $day . ' ' . $monthName . ' ' . $buddhistYear;
        } else {
            $dateValue->locale('en');
            // Format: d F Y (e.g., 24 January 2026)
            $formattedDate = $dateValue->format('d F Y');
        }

        return $formattedDate;
    }
}
if (!function_exists('dateFormatThaiBuddhist')) {
    /**
     * วันเดือนปี พ.ศ. สำหรับข้อความ (เช่น ส่งออก Excel) — รูปแบบ "07 เมษายน 2569"
     */
    function dateFormatThaiBuddhist($date)
    {
        if (empty($date)) {
            return '-';
        }

        try {
            if ($date instanceof \Carbon\Carbon) {
                $dateValue = $date->copy();
            } elseif (is_string($date)) {
                $dateValue = \Carbon\Carbon::parse($date);
            } else {
                return '-';
            }
        } catch (\Exception $e) {
            return '-';
        }

        $thaiMonths = [
            1 => 'มกราคม',
            2 => 'กุมภาพันธ์',
            3 => 'มีนาคม',
            4 => 'เมษายน',
            5 => 'พฤษภาคม',
            6 => 'มิถุนายน',
            7 => 'กรกฎาคม',
            8 => 'สิงหาคม',
            9 => 'กันยายน',
            10 => 'ตุลาคม',
            11 => 'พฤศจิกายน',
            12 => 'ธันวาคม',
        ];

        $day = $dateValue->format('d');
        $monthName = $thaiMonths[(int) $dateValue->format('n')] ?? $dateValue->format('m');
        $buddhistYear = (int) $dateValue->format('Y') + 543;

        return $day . ' ' . $monthName . ' ' . $buddhistYear;
    }
}
if (!function_exists('withdrawMoneyExportDateRangeLine')) {
    /**
     * ข้อความหัว Excel ช่วงวันที่กรอง: ตั้งแต่ … ถึง … (พ.ศ.)
     *
     * @param string|null $startDateYmd Y-m-d
     * @param string|null $endDateYmd   Y-m-d
     */
    function withdrawMoneyExportDateRangeLine(?string $startDateYmd, ?string $endDateYmd): string
    {
        $hasStart = $startDateYmd !== null && $startDateYmd !== '';
        $hasEnd = $endDateYmd !== null && $endDateYmd !== '';

        if (! $hasStart && ! $hasEnd) {
            return __('ตั้งแต่') . ' ' . __('ทั้งหมด') . ' ' . __('ถึง') . ' ' . __('ทั้งหมด');
        }

        if ($hasStart && $hasEnd) {
            return __('ตั้งแต่') . ' ' . dateFormatThaiBuddhist($startDateYmd) . ' ' . __('ถึง') . ' ' . dateFormatThaiBuddhist($endDateYmd);
        }

        if ($hasStart) {
            return __('ตั้งแต่') . ' ' . dateFormatThaiBuddhist($startDateYmd) . ' ' . __('ถึง') . ' ' . __('ทั้งหมด');
        }

        return __('ตั้งแต่') . ' ' . __('ทั้งหมด') . ' ' . __('ถึง') . ' ' . dateFormatThaiBuddhist($endDateYmd);
    }
}
if (!function_exists('timeFormat')) {
    function timeFormat($time)
    {
        $settings = settings();

        return date($settings['company_time_format'], strtotime($time));
    }
}
if (!function_exists('moneyFormat')) {
    /**
     * รูปแบบตัวเลขเงินกลาง: 100,000.00 รับสตริงที่มีลูกน้ำหรือ ฿ อยู่แล้วได้
     */
    function moneyFormat($value, int $decimals = 2, string $empty = '0.00'): string
    {
        if (is_string($value)) {
            $value = str_replace([',', ' ', '฿', 'บาท'], '', trim($value));
        }

        return is_numeric($value) ? number_format((float) $value, $decimals, '.', ',') : $empty;
    }
}
if (!function_exists('priceFormat')) {
    function priceFormat($price, int $decimals = 2)
    {
        $settings = settings();

        return $settings['CURRENCY_SYMBOL'] . moneyFormat($price, $decimals);
    }
}

if (!function_exists('formatDecimalDisplay')) {
    /**
     * จัดรูปแบบตัวเลขสำหรับแสดงผลในหน้าเว็บเท่านั้น (คั่นหลักพัน + ทศนิยม)
     * ไม่เปลี่ยนค่าที่เก็บในฐานข้อมูลหรือ logic หลังบ้าน
     *
     * @param  float|int|string|null  $value
     */
    function formatDecimalDisplay($value, int $decimals = 2): string
    {
        return moneyFormat($value, $decimals, '-');
    }
}

if (!function_exists('spotCheckPayload')) {
    /**
     * สร้างข้อความ payload สำหรับ QR ตรวจจุด (Check Spot)
     * ใช้กับ QR Code ที่แต่ละไซต์ย่อย
     */
    function spotCheckPayload($locationId, $subIndex)
    {
        return 'SPOT:' . (int) $locationId . ':' . (int) $subIndex;
    }
}

if (!function_exists('parseSpotCheckPayload')) {
    /**
     * แยก payload จากข้อความสแกน QR ตรวจจุด
     * คืนค่า ['location_id' => int, 'sub_index' => int] หรือ null ถ้า format ไม่ถูกต้อง
     */
    function parseSpotCheckPayload($payload)
    {
        if (!is_string($payload) || trim($payload) === '') {
            return null;
        }
        $raw = strtoupper(trim($payload));
        if (!preg_match('/^SPOT:(\d+):(\d+)$/', $raw, $m)) {
            return null;
        }
        return [
            'location_id' => (int) $m[1],
            'sub_index' => (int) $m[2],
        ];
    }
}

if (! function_exists('datatableListPerPage')) {
    function datatableListPerPage(): int
    {
        return (int) config('datatable.list_per_page', 15);
    }
}

if (!function_exists('parentId')) {
    function parentId()
    {
        $user = \Auth::user();
        if ($user->type === 'owner' && !empty($user->tenant_root_user_id)) {
            return (int) $user->tenant_root_user_id;
        }
        if ($user->type == 'owner' || $user->type == 'super admin') {
            return $user->id;
        }

        return $user->parent_id;
    }
}
if (!function_exists('assignSubscription')) {
    function assignSubscription($id)
    {
        $subscription = Subscription::find($id);
        if ($subscription) {
            \Auth::user()->subscription = $subscription->id;
            if ($subscription->interval == 'Monthly') {
                \Auth::user()->subscription_expire_date = Carbon::now()->addMonths(1)->isoFormat('YYYY-MM-DD');
            } elseif ($subscription->interval == 'Quarterly') {
                \Auth::user()->subscription_expire_date = Carbon::now()->addMonths(3)->isoFormat('YYYY-MM-DD');
            } elseif ($subscription->interval == 'Yearly') {
                \Auth::user()->subscription_expire_date = Carbon::now()->addYears(1)->isoFormat('YYYY-MM-DD');
            } else {
                \Auth::user()->subscription_expire_date = null;
            }
            \Auth::user()->save();

            $users = User::where('parent_id', '=', parentId())->whereNotIn('type', ['super admin', 'owner'])->get();

            if ($subscription->user_limit == 0) {
                foreach ($users as $user) {
                    $user->is_active = 1;
                    $user->save();
                }
            } else {
                $userCount = 0;
                foreach ($users as $user) {
                    $userCount++;
                    if ($userCount <= $subscription->user_limit) {
                        $user->is_active = 1;
                        $user->save();
                    } else {
                        $user->is_active = 0;
                        $user->save();
                    }
                }
                SetLimit($subscription, auth()->user()->id);
            }
            return [
                'is_success' => true,
            ];
        } else {
            return [
                'is_success' => false,
                'error' => 'Subscription is deleted.',
            ];
        }
    }
}
if (!function_exists('assignManuallySubscription')) {
    function assignManuallySubscription($id, $userId)
    {
        $owner = User::find($userId);
        $subscription = Subscription::find($id);
        if ($subscription) {
            $owner->subscription = $subscription->id;
            if ($subscription->interval == 'Monthly') {
                $owner->subscription_expire_date = Carbon::now()->addMonths(1)->isoFormat('YYYY-MM-DD');
            } elseif ($subscription->interval == 'Quarterly') {
                $owner->subscription_expire_date = Carbon::now()->addMonths(3)->isoFormat('YYYY-MM-DD');
            } elseif ($subscription->interval == 'Yearly') {
                $owner->subscription_expire_date = Carbon::now()->addYears(1)->isoFormat('YYYY-MM-DD');
            } else {
                $owner->subscription_expire_date = null;
            }
            $owner->save();

            $users = User::where('parent_id', '=', parentId())->whereNotIn('type', ['super admin', 'owner'])->get();

            if ($subscription->user_limit == 0) {
                foreach ($users as $user) {
                    $user->is_active = 1;
                    $user->save();
                }
            } else {
                $userCount = 0;
                foreach ($users as $user) {
                    $userCount++;
                    if ($userCount <= $subscription->user_limit) {
                        $user->is_active = 1;
                        $user->save();
                    } else {
                        $user->is_active = 0;
                        $user->save();
                    }
                }
                SetLimit($subscription, $userId);
            }
            return [
                'is_success' => true,
            ];
        } else {
            return [
                'is_success' => false,
                'error' => 'Subscription is deleted.',
            ];
        }
    }
}


if (!function_exists('SetLimit')) {
    function SetLimit($subscription, $id)
    {
        // set user_limit
        $user_limit = $subscription->user_limit;
        $users = User::where('parent_id', '=', $id)->whereNotIn('type', ['super admin', 'owner', 'security guard', 'client'])->update(['is_active' => 0]);
        $users = User::where('parent_id', '=', $id)->whereNotIn('type', ['super admin', 'owner', 'security guard', 'client'])->take($user_limit)->get()->each(function ($user) {
            $user->update(['is_active' => 1]);
        });

        // set guard_limit
        $guard_limit = $subscription->guard_limit;
        $guard = User::where('parent_id', '=', $id)->whereIn('type', ['security guard'])->update(['is_active' => 0]);
        $guard = User::where('parent_id', '=', $id)->whereIn('type', ['security guard'])->take($guard_limit)->get()->each(function ($guard) {
            $guard->update(['is_active' => 1]);
        });

        // set client_limit
        $client_limit = $subscription->client_limit;
        $client = User::where('parent_id', '=', $id)->whereIn('type', ['client'])->update(['is_active' => 0]);
        $client = User::where('parent_id', '=', $id)->whereIn('type', ['client'])->take($client_limit)->get()->each(function ($client) {
            $client->update(['is_active' => 1]);
        });
    }
}


if (!function_exists('smtpDetail')) {
    function smtpDetail($id)
    {
        $settings = emailSettings($id);

        $smtpDetail = config(
            [
                'mail.mailers.smtp.transport' => $settings['SERVER_DRIVER'],
                'mail.mailers.smtp.host' => $settings['SERVER_HOST'],
                'mail.mailers.smtp.port' => $settings['SERVER_PORT'],
                'mail.mailers.smtp.encryption' => $settings['SERVER_ENCRYPTION'],
                'mail.mailers.smtp.username' => $settings['SERVER_USERNAME'],
                'mail.mailers.smtp.password' => $settings['SERVER_PASSWORD'],
                'mail.from.address' => $settings['FROM_EMAIL'],
                'mail.from.name' => $settings['FROM_NAME'],
            ]
        );

        return $smtpDetail;
    }
}


if (!function_exists('guardPrefix')) {
    function guardPrefix()
    {
        $settings = settings();
        return $settings["guard_number_prefix"];
    }
}

if (!function_exists('formatGuardNumber')) {
    /**
     * จัดรูปแบบรหัสพนักงานตาม guard_number_prefix (เช่น #GRD-000)
     * แทนที่ 000 ด้วย guard_id ที่ pad เป็นจำนวนหลักตามที่กำหนด
     *
     * @param int|string|null $guardId
     * @return string
     */
    function formatGuardNumber($guardId)
    {
        if ($guardId === null || $guardId === '') {
            return '-';
        }
        $prefix = guardPrefix();
        $base = rtrim($prefix, '0');
        $zeroCount = strlen($prefix) - strlen($base);
        $digits = max(1, $zeroCount);

        return $base . str_pad((string) $guardId, $digits, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('userProfilePublicUrl')) {
    /**
     * URL สำหรับรูปโปรไฟล์ผู้ใช้ (disk public หรือ public/upload/profile แบบเดิม)
     * ถ้าไฟล์ที่ระบุไม่มีจริง จะคืน URL ของ avatar เพื่อลด 404 ในเบราว์เซอร์
     */
    function userProfilePublicUrl(?string $profileFilename): string
    {
        $avatarUrl = asset(Storage::url('upload/profile/avatar.jpg'));
        if ($profileFilename === null || $profileFilename === '') {
            return $avatarUrl;
        }
        $relative = 'upload/profile/' . $profileFilename;
        if (Storage::disk('public')->exists($relative)) {
            return asset(Storage::url($relative));
        }
        $legacy = public_path('upload/profile/' . $profileFilename);
        if (is_file($legacy)) {
            return asset('upload/profile/' . $profileFilename);
        }

        return $avatarUrl;
    }
}

if (!function_exists('formatBankAccountNumber')) {
    /**
     * Format bank account number to Thai format XXX-XXXXXXX-X (10 digits)
     *
     * @param string|null $number
     * @return string
     */
    function formatBankAccountNumber($number)
    {
        if ($number === null || $number === '') {
            return '-';
        }
        $digits = preg_replace('/\D/', '', $number);
        if (strlen($digits) === 0) {
            return '-';
        }
        if (strlen($digits) <= 3) {
            return $digits;
        }
        if (strlen($digits) <= 10) {
            return substr($digits, 0, 3) . '-' . substr($digits, 3, 7);
        }
        return substr($digits, 0, 3) . '-' . substr($digits, 3, 7) . '-' . substr($digits, 10);
    }
}

if (!function_exists('normalizeBankAccountNumber')) {
    /**
     * Normalize bank account number - digits only
     *
     * @param string|null $number
     * @return string
     */
    function normalizeBankAccountNumber($number)
    {
        if ($number === null || $number === '') {
            return '';
        }
        return preg_replace('/\D/', '', $number);
    }
}

if (!function_exists('formatTaxId')) {
    /**
     * Format tax ID to Thai format X-XXXX-XXXXX-XX-X (13 digits)
     *
     * @param string|null $number
     * @return string
     */
    function formatTaxId($number)
    {
        if ($number === null || $number === '') {
            return '-';
        }
        $digits = preg_replace('/\D/', '', $number);
        if (strlen($digits) === 0) {
            return '-';
        }
        if (strlen($digits) <= 1) {
            return $digits;
        }
        if (strlen($digits) <= 5) {
            return substr($digits, 0, 1) . '-' . substr($digits, 1);
        }
        if (strlen($digits) <= 10) {
            return substr($digits, 0, 1) . '-' . substr($digits, 1, 4) . '-' . substr($digits, 5);
        }
        if (strlen($digits) <= 12) {
            return substr($digits, 0, 1) . '-' . substr($digits, 1, 4) . '-' . substr($digits, 5, 5) . '-' . substr($digits, 10);
        }
        return substr($digits, 0, 1) . '-' . substr($digits, 1, 4) . '-' . substr($digits, 5, 5) . '-' . substr($digits, 10, 2) . '-' . substr($digits, 12, 1);
    }
}

if (!function_exists('normalizeTaxId')) {
    /**
     * Normalize tax ID - digits only (max 13)
     *
     * @param string|null $number
     * @return string
     */
    function normalizeTaxId($number)
    {
        if ($number === null || $number === '') {
            return '';
        }
        $digits = preg_replace('/\D/', '', $number);
        return substr($digits, 0, 13);
    }
}

if (!function_exists('normalizePhoneNumber')) {
    /**
     * Normalize phone number to Thai local format 0XXXXXXXXX.
     * Accepts: 66894282607, 0894282607, 894282607, +66894282607
     * Output: 0894282607
     *
     * @param string|null $number
     * @return string
     */
    function normalizePhoneNumber($number)
    {
        if ($number === null || trim((string) $number) === '') {
            return '';
        }
        $digits = preg_replace('/\D/', '', $number);
        if ($digits === '') {
            return trim((string) $number);
        }
        if (strlen($digits) === 10 && $digits[0] === '0') {
            return $digits;
        }
        if (strlen($digits) === 9 && in_array($digits[0], ['6', '8', '9'])) {
            return '0' . $digits;
        }
        if (strlen($digits) >= 11 && substr($digits, 0, 2) === '66') {
            return '0' . substr($digits, 2);
        }
        if (strlen($digits) === 9 && $digits[0] === '0') {
            return $digits;
        }
        return $number;
    }
}

if (!function_exists('buildGuardFullName')) {
    /**
     * Build full name from guard name parts
     */
    function buildGuardFullName(?string $prefix, ?string $first, ?string $middle, ?string $last): string
    {
        $parts = array_filter(array_map('trim', [$prefix, $first, $middle, $last]));
        return implode(' ', $parts);
    }
}

if (!function_exists('buildGuardFullAddress')) {
    /**
     * Build full address string from Thai address parts
     */
    function buildGuardFullAddress(?string $no, ?string $moo, ?string $soi, ?string $road, ?string $subdistrict, ?string $district, ?string $province, ?string $zipCode): string
    {
        $parts = array_filter(array_map('trim', [$no, $moo, $soi, $road, $subdistrict, $district, $province, $zipCode]));
        return implode(' ', $parts);
    }
}

if (!function_exists('clientPrefix')) {
    function clientPrefix()
    {
        $settings = settings();
        return $settings["client_number_prefix"];
    }
}

if (!function_exists('payrollPrefix')) {
    function payrollPrefix()
    {
        $settings = settings();
        return $settings["payroll_prefix"];
    }
}

if (!function_exists('userPayrollRateUnit')) {
    /** หน่วยแสดงค่าแรง/โอทีบนสลิพ payroll พนักงาน (user) */
    function userPayrollRateUnit(?string $userType): string
    {
        return $userType === 'security guard' ? 'ชม.' : 'บาท';
    }
}

if (!function_exists('getPayrollPrefix')) {
    function getPayrollPrefix()
    {
        return DB::transaction(function () {
            $max = PayRoll::where('parent_id', parentId())
                ->lockForUpdate()
                ->max('payroll_id');

            return $max === null ? 1 : ((int) $max) + 1;
        }, 3);
    }
}

if (!function_exists('invoicePrefix')) {
    function invoicePrefix()
    {
        $settings = settings();
        return $settings["invoice_prefix"];
    }
}

if (!function_exists('getInvoicePrefix')) {
    function getInvoicePrefix()
    {
        return DB::transaction(function () {
            $max = Invoice::where('parent_id', parentId())
                ->lockForUpdate()
                ->max('invoice_prefix_id');

            return $max === null ? 1 : ((int) $max) + 1;
        }, 3);
    }
}

if (!function_exists('invoiceNewPrefix')) {
    function invoiceNewPrefix()
    {
        $settings = settings();
        return $settings['invoice_new_prefix'] ?? $settings['invoice_prefix'] ?? '#INV-';
    }
}

if (!function_exists('getInvoiceNewPrefix')) {
    function getInvoiceNewPrefix()
    {
        return DB::transaction(function () {
            $max = \App\Models\InvoiceNew::where('parent_id', parentId())
                ->lockForUpdate()
                ->max('invoice_prefix_id');

            return $max === null ? 1 : ((int) $max) + 1;
        }, 3);
    }
}

if (!function_exists('canEditRefNo')) {
    /** แก้ไขเลขที่ใบวางบิล/ใบเสร็จ (ref_no) ในหน้า edit — ปิดได้ด้วย ALLOW_REF_NO_EDIT=false */
    function canEditRefNo(): bool
    {
        return (bool) config('billing.allow_ref_no_edit', true);
    }
}

if (!function_exists('getInvoiceNewRefNo')) {
    /**
     * เลขที่ใบวางบิล: YYMM-NNN (พ.ศ. 2 หลัก + เดือน 2 หลัก + ลำดับในเดือน 3 หลัก) เช่น 6906-001
     *
     * @param  \DateTimeInterface|null  $forDate  ใช้เดือนจากวันที่ใบแจ้งหนี้ (default = วันนี้)
     */
    function getInvoiceNewRefNo(?\DateTimeInterface $forDate = null): string
    {
        $tz = config('app.timezone', 'Asia/Bangkok');
        $date = $forDate instanceof \DateTimeInterface
            ? Carbon::instance($forDate)->timezone($tz)
            : now($tz);

        $buddhistYear = (int) $date->format('Y') + 543;
        $yearShort = $buddhistYear % 100;
        $month = (int) $date->format('m');
        $prefix = sprintf('%02d%02d-', $yearShort, $month);

        return DB::transaction(function () use ($prefix) {
            $invoices = \App\Models\InvoiceNew::where('parent_id', parentId())
                ->where('ref_no', 'like', $prefix.'%')
                ->lockForUpdate()
                ->pluck('ref_no');

            $maxSeq = 0;
            foreach ($invoices as $refNo) {
                if (preg_match('#^'.preg_quote($prefix, '#').'(\d+)$#', $refNo, $m)) {
                    $maxSeq = max($maxSeq, (int) $m[1]);
                }
            }

            return $prefix.str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);
        }, 3);
    }
}

if (!function_exists('getReceiptRefNoFromInvoiceRef')) {
    /**
     * แปลงเลขที่ใบวางบิลเป็นเลขที่ใบเสร็จ เช่น 6906-001 → R6906-001
     */
    function getReceiptRefNoFromInvoiceRef(?string $invoiceRefNo): ?string
    {
        $invoiceRefNo = trim((string) $invoiceRefNo);
        if ($invoiceRefNo === '') {
            return null;
        }

        if (preg_match('/^R\d/i', $invoiceRefNo)) {
            return $invoiceRefNo;
        }

        return 'R' . ltrim($invoiceRefNo, '#');
    }
}

if (!function_exists('getReceiptRefNo')) {
    /**
     * เลขที่ใบเสร็จ: RYYMM-NNN (พ.ศ. 2 หลัก + เดือน 2 หลัก + ลำดับในเดือน 3 หลัก) เช่น R6906-001
     *
     * @param  \DateTimeInterface|null  $forDate  ใช้เดือนจากวันที่ใบเสร็จ (default = วันนี้)
     */
    function getReceiptRefNo(?\DateTimeInterface $forDate = null): string
    {
        $tz = config('app.timezone', 'Asia/Bangkok');
        $date = $forDate instanceof \DateTimeInterface
            ? Carbon::instance($forDate)->timezone($tz)
            : now($tz);

        $buddhistYear = (int) $date->format('Y') + 543;
        $yearShort = $buddhistYear % 100;
        $month = (int) $date->format('m');
        $prefix = 'R' . sprintf('%02d%02d-', $yearShort, $month);

        return DB::transaction(function () use ($prefix) {
            $receipts = \App\Models\Receipt::where('parent_id', parentId())
                ->where('ref_no', 'like', $prefix.'%')
                ->lockForUpdate()
                ->pluck('ref_no');

            $maxSeq = 0;
            foreach ($receipts as $refNo) {
                if (preg_match('#^'.preg_quote($prefix, '#').'(\d+)$#', $refNo, $m)) {
                    $maxSeq = max($maxSeq, (int) $m[1]);
                }
            }

            return $prefix.str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);
        }, 3);
    }
}

if (!function_exists('getCreditNoteTaxInvoiceRefNo')) {
    function getCreditNoteTaxInvoiceRefNo(): string
    {
        $buddhistYear = (int) date('Y') + 543;
        $yearShort = $buddhistYear % 100;
        $prefix = 'CN' . sprintf('%02d-', $yearShort);

        return DB::transaction(function () use ($prefix) {
            $docs = \App\Models\CreditNoteTaxInvoice::where('parent_id', parentId())
                ->where('ref_no', 'like', $prefix . '%')
                ->lockForUpdate()
                ->pluck('ref_no');

            $maxSeq = 0;
            foreach ($docs as $refNo) {
                if (preg_match('#^'.preg_quote($prefix, '#').'(\d+)$#', $refNo, $m)) {
                    $maxSeq = max($maxSeq, (int) $m[1]);
                }
            }

            return $prefix . ($maxSeq + 1);
        }, 3);
    }
}

if (!function_exists('quotationPrefix')) {
    function quotationPrefix()
    {
        $settings = settings();
        return $settings['quotation_prefix'] ?? 'QT-';
    }
}

if (!function_exists('highestQuotationNumber')) {
    /**
     * เลขสูงสุดของใบเสนอราคาในปีนั้น (เช่น prefix "2569/") นับใบที่ถูกลบด้วย เพราะยังถือเลขอยู่ในดัชนีห้ามซ้ำ
     */
    function highestQuotationNumber(int $parentId, string $prefix, bool $lock = false): int
    {
        $query = DB::table('quotations')
            ->where('parent_id', $parentId)
            ->where('quotation_prefix_id', 'like', $prefix . '%');
        if ($lock) {
            $query->lockForUpdate();
        }

        return (int) $query->pluck('quotation_prefix_id')
            ->map(fn ($value) => preg_match('#^' . preg_quote($prefix, '#') . '(\d+)#', (string) $value, $m) ? (int) $m[1] : 0)
            ->max();
    }
}

if (!function_exists('getQuotationPrefix')) {
    /**
     * ออกเลขใบเสนอราคาถัดไปและใช้เลขนั้นทันที เรียกตอนบันทึกเท่านั้น หน้าจอให้ใช้ previewQuotationPrefix()
     */
    function getQuotationPrefix()
    {
        $buddhistYear = (int) date('Y') + 543;
        $parentId = (int) parentId();
        $prefix = $buddhistYear . '/';

        if (\Illuminate\Support\Facades\Schema::hasTable('document_sequences')) {
            $seq = app(\App\Services\Marketing\DocumentSequenceService::class)
                ->nextNumber($parentId, 'quotation', 'QT', (string) $buddhistYear, 5, highestQuotationNumber($parentId, $prefix));
            if (preg_match('/-(\d+)$/', $seq, $m)) {
                return $prefix . str_pad($m[1], 5, '0', STR_PAD_LEFT);
            }
        }

        return DB::transaction(function () use ($parentId, $prefix) {
            return $prefix . str_pad((string) (highestQuotationNumber($parentId, $prefix, true) + 1), 5, '0', STR_PAD_LEFT);
        }, 3);
    }
}

if (!function_exists('previewQuotationPrefix')) {
    /**
     * เลขที่คาดว่าจะได้เมื่อบันทึก ใช้แสดงบนฟอร์มโดยไม่ใช้เลขนั้น
     */
    function previewQuotationPrefix(): string
    {
        $buddhistYear = (string) ((int) date('Y') + 543);
        $parentId = (int) parentId();
        $highest = highestQuotationNumber($parentId, $buddhistYear . '/');
        $next = \Illuminate\Support\Facades\Schema::hasTable('document_sequences')
            ? app(\App\Services\Marketing\DocumentSequenceService::class)->peekNumber($parentId, 'quotation', $buddhistYear, $highest)
            : $highest + 1;

        return $buddhistYear . '/' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('quotationWorkingDayOptions')) {
    function quotationWorkingDayOptions()
    {
        // TOR SYS-17: อ่านจาก catalog กลางของ tenant (ว่าง/พัง = ค่า default เดิม)
        return \App\Support\WorkScheduleCatalog::selectOptions(\App\Support\WorkScheduleCatalog::days());
    }
}

if (!function_exists('quotationWorkingHoursOptions')) {
    function quotationWorkingHoursOptions()
    {
        // TOR SYS-17: อ่านจาก catalog กลางของ tenant (ว่าง/พัง = ค่า default เดิม)
        return \App\Support\WorkScheduleCatalog::selectOptions(\App\Support\WorkScheduleCatalog::hours());
    }
}

if (!function_exists('quotationFooterNotesDefault')) {
    function quotationFooterNotesDefault(): array
    {
        return [
            1 => 'กำหนดวางบิลทุกวันที่ 25-31 ของทุกเดือน กำหนดชำระภายในวันที่ 15 ของเดือนถัดไป',
            2 => 'ราคาที่เสนอเป็นราคาที่รวมค่าประกันสังคม/เงินกองทุนทดแทน/อุปกรณ์และสิ่งจำเป็นในการปฏิบัติงาน รวมทั้งค่าบริหารจัดการแล้ว',
            3 => 'ค่าบริการดังกล่าวคำนวนจากฐานค่าแรงปัจจุบัน และค่าล่วงเวลา 1.25 เท่าจากประกาศในราชกิจจาฯ ซึ่งมีผลบังคับใช้วันที่ 24 เมษายน 2569',
            4 => 'ทั้งนี้เมื่อมีประกาศปรับค่าจ้างขั้นต่ำโดยกระทรวงแรงงาน ผู้ว่าจ้างต้องปรับค่าจ้างให้สอดคล้องกับนโยบายภาครัฐด้วย',
        ];
    }
}

if (!function_exists('quotationFooterNotes')) {
    /**
     * @param \App\Models\Quotation|null $quotation
     * @param array|null $settings
     * @return array<int, string>
     */
    function quotationFooterNotes($quotation = null, $settings = null): array
    {
        $settings = $settings ?? settings();
        $defaults = quotationFooterNotesDefault();
        $notes = [];

        for ($i = 1; $i <= 4; $i++) {
            $settingKey = 'quotation_footer_note_' . $i;
            $fromSettings = trim((string) ($settings[$settingKey] ?? ''));
            $notes[$i] = $fromSettings !== '' ? $fromSettings : $defaults[$i];

            if ($quotation !== null) {
                // null = ยังไม่เคยแก้ ใช้ค่าเริ่มต้นบริษัท ส่วนข้อความว่าง = ตั้งใจล้างข้อนี้ไม่ให้แสดง
                $fromQuotation = $quotation->{'footer_note_' . $i};
                if ($fromQuotation !== null) {
                    $notes[$i] = trim((string) $fromQuotation);
                }
            }
        }

        return $notes;
    }
}

if (!function_exists('quotationEquipmentListDefault')) {
    function quotationEquipmentListDefault()
    {
        return [
            ['no' => 1, 'item' => 'เครื่อง bitvisitor', 'qty' => 'ตาม TOR กำหนด', 'remarks' => ''],
            ['no' => 2, 'item' => 'วิทยุสื่อสาร Bennison', 'qty' => 'ตามจำนวน รปภ.', 'remarks' => ''],
            ['no' => 3, 'item' => 'แท่นชาร์จวิทยุสื่อสาร Bennison', 'qty' => 'ตามจำนวน รปภ.', 'remarks' => ''],
            ['no' => 4, 'item' => 'แบตสำรองวิทยุ Bennison', 'qty' => 'ตามจำนวน รปภ.', 'remarks' => ''],
            ['no' => 5, 'item' => 'ระบบตรวจจุดออนไลน์ k-scan', 'qty' => 'ตาม TOR กำหนด', 'remarks' => ''],
            ['no' => 6, 'item' => 'ไฟฉายแรงสูง 3.5 ล้านแรงเทียน', 'qty' => 'ตาม TOR กำหนด', 'remarks' => ''],
            ['no' => 7, 'item' => 'เสื้อกันฝน', 'qty' => 'ตามจำนวน รปภ.', 'remarks' => ''],
            ['no' => 8, 'item' => 'รองเท้าบูท', 'qty' => 'ตามจำนวน รปภ.', 'remarks' => ''],
            ['no' => 9, 'item' => 'บัตร visitor บุคคลภายนอก', 'qty' => 'ตาม TOR กำหนด', 'remarks' => ''],
            ['no' => 10, 'item' => 'แม่ข่ายระบบวิทยุสื่อสารพร้อมอุปกรณ์', 'qty' => 'ตาม TOR กำหนด', 'remarks' => ''],
            ['no' => 11, 'item' => 'กรวยจราจร', 'qty' => 'ตาม TOR กำหนด', 'remarks' => ''],
            ['no' => 12, 'item' => 'แผงกั้นจราจร', 'qty' => 'ตาม TOR กำหนด', 'remarks' => ''],
            ['no' => 13, 'item' => 'สนับสนุนฝึกดับเพลิง (อพยพหนีไฟพร้อมใบรับรอง)', 'qty' => 'ตาม TOR กำหนด', 'remarks' => ''],
            ['no' => 14, 'item' => 'สมุดบันทึกประจำวัน, สมุดบันทึกยานพาหนะ อุปกรณ์เครื่องเขียน', 'qty' => 'เพียงพอตลอดสัญญา', 'remarks' => ''],
        ];
    }
}

if (!function_exists('quotationEquipmentList')) {
    /**
     * @param \App\Models\Quotation|null $quotation
     * @return array
     */
    function quotationEquipmentList($quotation = null)
    {
        if ($quotation && !empty($quotation->equipment_list) && is_array($quotation->equipment_list)) {
            $list = [];
            foreach ($quotation->equipment_list as $i => $row) {
                $list[] = [
                    'no' => $i + 1,
                    'item' => $row['item'] ?? '',
                    'qty' => $row['qty'] ?? '',
                    'remarks' => $row['remarks'] ?? '',
                ];
            }
            return $list;
        }
        return quotationEquipmentListDefault();
    }
}

if (!function_exists('timeCalculation')) {
    function timeCalculation($startDate, $startTime, $endDate, $endTime)
    {
        $startdate = $startDate . ' ' . $startTime;
        $enddate = $endDate . ' ' . $endTime;

        $startDateTime = new DateTime($startdate);
        $endDateTime = new DateTime($enddate);

        $interval = $startDateTime->diff($endDateTime);
        $totalHours = $interval->h + $interval->i / 60;

        return number_format($totalHours, 2);
    }
}

if (!function_exists('setup')) {
    function setup()
    {
        $setupPath = storage_path() . "/installed";
        return $setupPath;
    }
}

if (!function_exists('userLoggedHistory')) {
    function userLoggedHistory()
    {
        $serverip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        // Initialize basic data
        $data = [
            'status' => 'success',
            'country' => '',
            'countryCode' => '',
            'region' => '',
            'regionName' => '',
            'city' => '',
            'zip' => '',
            'lat' => '',
            'lon' => '',
            'timezone' => '',
            'isp' => '',
            'org' => '',
            'as' => '',
            'query' => $serverip,
        ];

        // Try to get IP details, but don't stop if it fails
        // เฉพาะ IP สาธารณะ: local/CI ไม่ต้องรอ HTTP หมดอายุ + ไม่เรียก API ให้เปลือง
        if (filter_var($serverip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            try {
                $ipData = @unserialize(file_get_contents('http://ip-api.com/php/' . $serverip));
                if ($ipData && is_array($ipData) && isset($ipData['status']) && $ipData['status'] == 'success') {
                    $data = array_merge($data, $ipData);
                }
            } catch (\Exception $e) {
                // Ignore API failures
            }
        }

        $browser = new \WhichBrowser\Parser((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ($browser->device->type == 'bot') {
            return redirect()->intended(RouteServiceProvider::HOME);
        }

        $referrerData = isset($_SERVER['HTTP_REFERER']) ? parse_url($_SERVER['HTTP_REFERER']) : null;
        $data['browser'] = $browser->browser->name ?? null;
        $data['os'] = $browser->os->name ?? null;
        $data['language'] = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? mb_substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2) : null;
        $data['device'] = User::getDevice($_SERVER['HTTP_USER_AGENT'] ?? '');
        $data['referrer_host'] = !empty($referrerData['host']);
        $data['referrer_path'] = !empty($referrerData['path']);

        $result = json_encode($data);

        $details = new LoggedHistory();
        $details->type = Auth::user()->type;
        $details->user_id = Auth::user()->id;
        $details->date = date('Y-m-d H:i:s');
        $details->details = $result; // Note: Database column is lowercase 'details' in migration? In model fillable it's 'details'. In code it was 'Details'. Check model. Model says 'details'.
        $details->ip = $serverip;
        $details->parent_id = parentId();
        $details->save();
    }
}

if (!function_exists('defaultClientCreate')) {
    function defaultClientCreate($id)
    {
        $clientRoleData = [
            'name' => 'client',
            'parent_id' => $id,
        ];
        $systemClientRole = Role::create($clientRoleData);
        $systemClientPermissions = [
            ['name' => 'manage contact'],
            ['name' => 'create contact'],
            ['name' => 'edit contact'],
            ['name' => 'delete contact'],
            ['name' => 'manage note'],
            ['name' => 'create note'],
            ['name' => 'edit note'],
            ['name' => 'delete note'],
        ];
        foreach ($systemClientPermissions as $permissionData) {
            Permission::firstOrCreate(['name' => $permissionData['name']]);
        }
        $systemClientRole->givePermissionTo($systemClientPermissions);
        return $systemClientRole;
    }
}
if (!function_exists('defaultGuardCreate')) {
    function defaultGuardCreate($id)
    {
        $guardRoleData = [
            'name' => 'security guard',
            'parent_id' => $id,
        ];
        $systemGuardRole = Role::create($guardRoleData);

        $systemGuardPermissions = [
            ['name' => 'manage contact'],
            ['name' => 'create contact'],
            ['name' => 'edit contact'],
            ['name' => 'delete contact'],
            ['name' => 'manage note'],
            ['name' => 'create note'],
            ['name' => 'edit note'],
            ['name' => 'delete note'],
            ['name' => 'create daily incident report'],
            ['name' => 'edit daily incident report'],
            ['name' => 'delete daily incident report'],
        ];
        foreach ($systemGuardPermissions as $permissionData) {
            Permission::firstOrCreate(['name' => $permissionData['name']]);
        }
        $systemGuardRole->givePermissionTo($systemGuardPermissions);
        return $systemGuardRole;
    }
}
if (!function_exists('defaultTemplateList')) {
    function defaultTemplateList()
    {
        return [
            'user_create' =>
                [
                    'module' => 'user_create',
                    'name' => 'ผู้ใช้ใหม่',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_user_name}', '{app_link}', '{username}', '{password}'],
                    'subject' => 'ยินดีต้อนรับสู่ {company_name}!',
                    'templete' => '
                    <p><strong>เรียน {new_user_name}</strong>,</p><p>&nbsp;</p><blockquote><p>ยินดีต้อนรับสู่ {company_name}! เรารู้สึกตื่นเต้นที่ได้มีคุณเข้าร่วมกับเรา และหวังว่าจะมอบประสบการณ์ที่ดีที่สุดให้กับคุณ</p><p>เราหวังว่าคุณจะเพลิดเพลินกับการใช้งานกับเรา หากคุณมีข้อเสนอแนะใดๆ กรุณาแจ้งให้เราทราบ</p><p>&nbsp;</p><p>รายละเอียดบัญชีของคุณมีดังนี้:</p><p><strong>ลิงก์แอปพลิเคชัน:</strong> <a href="{app_link}">{app_link}</a></p><p><strong>ชื่อผู้ใช้:</strong> {username}</p><p><strong>รหัสผ่าน:</strong> {password}</p><p>&nbsp;</p><p>ขอบคุณที่เลือก {company_name}!</p></blockquote><p>ขอแสดงความนับถือ,</p><p>{company_name}</p><p>{company_email}</p>
                ',
                    'sms_message' => 'สวัสดี {new_user_name}, ยินดีต้อนรับสู่ {company_name}!\nแอป: {app_link}\nชื่อผู้ใช้: {username}\nรหัสผ่าน: {password}',
                ],
            'guard_create' =>
                [
                    'module' => 'guard_create',
                    'name' => 'ยามรักษาความปลอดภัยใหม่',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_guard_name}', '{guard_number}',],
                    'subject' => 'ยินดีต้อนรับสู่ {company_name}, {new_guard_name}!',
                    'templete' => '
                    <p><strong>เรียน {new_guard_name}</strong>,</p><p>&nbsp;</p><blockquote><p>ยินดีต้อนรับสู่ <strong>{company_name}</strong>! เรารู้สึกดีใจที่ได้มีคุณเข้าร่วมเป็นส่วนหนึ่งของทีมรักษาความปลอดภัยของเรา บทบาทของคุณมีความสำคัญในการรักษาความปลอดภัยของลูกค้า และเราเชื่อมั่นว่าคุณจะเป็นทรัพยากรที่มีค่าสำหรับเรา</p><p><strong>รายละเอียดยามรักษาความปลอดภัยของคุณ:</strong></p><ul><li><strong>หมายเลขยาม:</strong> {guard_number}</li><li><strong>บริษัทที่ได้รับมอบหมาย:</strong> {company_name}</li></ul><p>เราหวังว่าคุณจะเพลิดเพลินกับการทำงานกับเรา คุณจะได้รับข้อมูลเพิ่มเติมในเร็วๆ นี้เกี่ยวกับการฝึกอบรมและการมอบหมายงานครั้งแรก หากคุณต้องการความช่วยเหลือหรือมีคำถามใดๆ กรุณาติดต่อเราได้ทันที</p><p>เราตื่นเต้นที่ได้มีคุณเป็นส่วนหนึ่งของทีม, {new_guard_name}!</p></blockquote><p>ขอแสดงความนับถือ,</p><p><strong>{company_name}</strong></p>
                ',
                    'sms_message' => 'สวัสดี {new_guard_name}, ยินดีต้อนรับสู่ {company_name}! หมายเลขยาม: {guard_number}. รายละเอียดการฝึกอบรมและการมอบหมายงานจะตามมา',
                ],
            'client_create' =>
                [
                    'module' => 'client_create',
                    'name' => 'ลูกค้าใหม่',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_client_name}', '{client_number}',],
                    'subject' => 'ยินดีต้อนรับสู่ {company_name}, {new_client_name}!',
                    'templete' => '
                    <p><strong>เรียน {new_client_name}</strong>,</p><p>&nbsp;</p><blockquote><p>ยินดีต้อนรับสู่ <strong>{company_name}</strong>! เราดีใจที่ได้มีคุณเป็นลูกค้า และหวังว่าจะให้บริการคุณด้วยความเอาใจใส่และทุ่มเทในระดับสูงสุด</p><p><strong>รายละเอียดลูกค้าของคุณ:</strong></p><ul><li><strong>หมายเลขลูกค้า:</strong> {client_number}</li><li><strong>บริษัทที่ได้รับมอบหมาย:</strong> {company_name}</li></ul><p>เรามุ่งมั่นที่จะให้บริการคุณอย่างยอดเยี่ยม และเราจะอยู่เคียงข้างคุณในทุกขั้นตอน หากคุณต้องการความช่วยเหลือหรือมีคำถามใดๆ กรุณาติดต่อเราได้ทันที</p><p>อีกครั้งหนึ่ง ยินดีต้อนรับสู่ {company_name}! เราหวังว่าจะได้ร่วมงานกับคุณอย่างประสบความสำเร็จ</p></blockquote><p>ขอแสดงความนับถือ,</p><p><strong>{company_name}</strong></p>
                ',
                    'sms_message' => 'สวัสดี {new_client_name}, ยินดีต้อนรับสู่ {company_name}! หมายเลขลูกค้า: {client_number}. เราพร้อมให้ความช่วยเหลือคุณตลอดเวลา'
                ],
            'incident_create' =>
                [
                    'module' => 'incident_create',
                    'name' => 'เหตุการณ์ใหม่',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{client_name}', '{guard_name}', '{guard_number}', '{guard_email}', '{guard_phone_number}', '{reporter_institution_name}', '{reporter_phone_number}', '{incident_address}', '{incident_location}', '{incident_date_time}', '{incident_number}', '{incident_date_time}',],
                    'subject' => 'แจ้งเตือนรายงานเหตุการณ์จาก {company_name} - หมายเลขเหตุการณ์: {incident_number}',
                    'templete' => '
                    <p><strong>เรียน {client_name}</strong>,</p><p>&nbsp;</p><blockquote><p>เราขอแจ้งให้คุณทราบเกี่ยวกับเหตุการณ์ที่เกิดขึ้นที่สถานที่ของคุณ รายละเอียดของเหตุการณ์มีดังนี้:</p><p><strong>รายละเอียดเหตุการณ์:</strong></p><ul><li><strong>หมายเลขเหตุการณ์:</strong> {incident_number}</li><li><strong>วันที่และเวลาเหตุการณ์:</strong> {incident_date_time}</li><li><strong>สถานที่เกิดเหตุ:</strong> {incident_location}</li><li><strong>ที่อยู่เหตุการณ์:</strong> {incident_address}</li></ul><p><strong>รายละเอียดยาม:</strong></p><ul><li><strong>หมายเลขยาม:</strong> {guard_number}</li><li><strong>ชื่อยาม:</strong> {guard_name}</li><li><strong>อีเมลยาม:</strong> {guard_email}</li><li><strong>เบอร์โทรยาม:</strong> {guard_phone_number}</li></ul><p><strong>รายละเอียดผู้รายงาน:</strong></p><ul><li><strong>ชื่อสถาบัน:</strong> {reporter_institution_name}</li><li><strong>เบอร์โทรผู้รายงาน:</strong> {reporter_phone_number}</li></ul><p>หากคุณต้องการข้อมูลเพิ่มเติมหรือความช่วยเหลือเกี่ยวกับเหตุการณ์นี้ กรุณาติดต่อเราได้ทันที</p><p>เราให้ความสำคัญกับความปลอดภัยของสถานที่ของคุณอย่างจริงจัง และกำลังดำเนินการที่จำเป็นทั้งหมดเพื่อแก้ไขปัญหา ขอบคุณสำหรับความเข้าใจและความร่วมมือของคุณ</p></blockquote><p>ขอแสดงความนับถือ,</p><p><strong>{company_name}</strong></p><p>{company_email}</p>
                ',
                    'sms_message' => "เหตุการณ์ {incident_number} ที่ {incident_location} เมื่อ {incident_date_time}. ยาม: {guard_name} ({guard_number}). ติดต่อเราสำหรับรายละเอียด"

                ],
            'schedule_guard' =>
                [
                    'module' => 'schedule_guard',
                    'name' => 'กำหนดการยาม',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{client_name}', '{guard_name}', '{guard_email}', '{guard_phone_number}', '{start_date}', '{end_date}', '{location}', '{duty_time}',],
                    'subject' => 'ยามถูกกำหนดให้สถานที่ของคุณ: {company_name} ',
                    'templete' => '
                    <p><strong>เรียน {client_name}</strong>,</p><p><br>&nbsp;</p><blockquote><p>เราขอแจ้งให้คุณทราบว่ายามได้ถูกกำหนดให้สถานที่ของคุณแล้ว รายละเอียดของยามที่กำหนดมีดังนี้:</p><p>&nbsp;</p><p><strong>รายละเอียดยาม:</strong></p><ul><li><strong>ชื่อยาม:</strong> {guard_name}</li><li><strong>อีเมลยาม:</strong> {guard_email}</li><li><strong>เบอร์โทรยาม:</strong> {guard_phone_number}</li></ul><p>&nbsp;</p><p><strong>รายละเอียดกำหนดการ:</strong></p><ul><li><strong>วันที่เริ่ม:</strong> {start_date}</li><li><strong>วันที่สิ้นสุด:</strong> {end_date}</li><li><strong>สถานที่:</strong> {location}</li><li><strong>เวลาปฏิบัติงาน:</strong> {duty_time}</li></ul><p>&nbsp;</p><p>หากคุณมีคำถามหรือต้องการปรับเปลี่ยนกำหนดการ กรุณาติดต่อเราได้ เราพร้อมให้ความช่วยเหลือเพื่อให้ทุกอย่างดำเนินไปอย่างราบรื่น</p><p>&nbsp;</p><p>ขอบคุณที่เลือก <strong>{company_name}</strong>. เราเชื่อมั่นว่ายามของคุณจะให้บริการที่ดีเยี่ยมในระหว่างการมอบหมายงานนี้<br>&nbsp;</p></blockquote><p>ขอแสดงความนับถือ,</p><p><strong>{company_name}</strong></p><p>{company_email}</p>
                ',
                    'sms_message' => "ยาม {guard_name} ถูกมอบหมาย {start_date}-{end_date} ที่ {location}, {duty_time}. ติดต่อ {company_name} สำหรับการเปลี่ยนแปลง"
                ],
            'assign_guard' =>
                [
                    'module' => 'assign_guard',
                    'name' => 'มอบหมายยาม',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{guard_name}', '{client_name}', '{client_email}', '{client_phone_number}', '{start_date}', '{end_date}', '{location}', '{duty_time}',],
                    'subject' => 'การมอบหมายยามจาก {company_name}',
                    'templete' => '
                    <p><strong>เรียน {guard_name}</strong>,</p><p>&nbsp;</p><blockquote><p>เราขอแจ้งให้คุณทราบว่าคุณได้รับมอบหมายให้ปฏิบัติหน้าที่รักษาความปลอดภัยใหม่ รายละเอียดการมอบหมายมีดังนี้:</p><p>&nbsp;</p><p><strong>รายละเอียดการมอบหมาย:</strong></p><ul><li><strong>ชื่อลูกค้า:</strong> {client_name}</li><li><strong>อีเมลลูกค้า:</strong> {client_email}</li><li><strong>เบอร์โทรลูกค้า:</strong> {client_phone_number}</li><li><strong>สถานที่:</strong> {location}</li><li><strong>วันที่เริ่ม:</strong> {start_date}</li><li><strong>วันที่สิ้นสุด:</strong> {end_date}</li><li><strong>เวลาปฏิบัติงาน:</strong> {duty_time}</li></ul><p>&nbsp;</p><p>หากคุณมีคำถามเกี่ยวกับการมอบหมายหรือต้องการความช่วยเหลือเพิ่มเติม กรุณาติดต่อเราที่ {company_email} หรือ {company_phone_number}</p><p>&nbsp;</p><p>ขอบคุณสำหรับการบริการและความทุ่มเทของคุณ เราเชื่อมั่นว่าคุณจะทำงานได้อย่างยอดเยี่ยม<br>&nbsp;</p></blockquote><p>ขอแสดงความนับถือ,</p><p><strong>{company_name}</strong></p><p>{company_email}</p>
                ',
                    'sms_message' => "{guard_name}, งานใหม่: {client_name}, {location}, {start_date}-{end_date}, {duty_time}. ติดต่อ {company_name} หากต้องการ"
                ],
            'attendance_create' =>
                [
                    'module' => 'attendance_create',
                    'name' => 'สร้างการเข้างาน',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{client_name}', '{guard_name}', '{date}', '{start_time}', '{end_time}', '{location}'],
                    'subject' => 'ยืนยันการเข้างานจาก {company_name}',
                    'templete' => '
                    <p><strong>ยืนยันการเข้างาน</strong></p><p>เราขอแจ้งให้คุณทราบว่าการเข้างานได้ถูกบันทึกสำหรับกะงานต่อไปนี้:</p><p>&nbsp;</p><p><strong>ชื่อลูกค้า:</strong> {client_name}</p><p><strong>ชื่อยาม:</strong> {guard_name}</p><p><strong>สถานที่:</strong> {location}</p><p><strong>วันที่เข้างาน:</strong> {date}</p><p><strong>เวลาเริ่ม:</strong> {start_time}</p><p><strong>เวลาสิ้นสุด:</strong> {end_time}</p><p>&nbsp;</p><p>หากคุณมีคำถามหรือต้องการรายละเอียดเพิ่มเติม กรุณาติดต่อเราที่ {company_email} หรือ {company_phone_number}</p><p>ขอบคุณสำหรับความร่วมมือของคุณ</p><p>&nbsp;</p><p>ขอแสดงความนับถือ,</p><p><strong>{company_name}</strong></p><p>{company_email}</p>
                ',
                    'sms_message' => "การเข้างาน: {guard_name} สำหรับ {client_name} ที่ {location} เมื่อ {date}, {start_time}-{end_time}. ติดต่อ {company_name} หากต้องการ"
                ],
            'leave_create' =>
                [
                    'module' => 'leave_create',
                    'name' => 'สร้างการลางาน',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{guard_name}', '{start_date}', '{end_date}', '{reason}'],
                    'subject' => 'ยืนยันคำขอลางานจาก {company_name}',
                    'templete' => '
                    <p><strong>ยืนยันคำขอลางาน</strong></p><p>เราขอยืนยันว่าคำขอลางานของคุณได้รับการประมวลผลเรียบร้อยแล้ว รายละเอียดการลาของคุณมีดังนี้:</p><p>&nbsp;</p><p><strong>ชื่อยาม:</strong> {guard_name}</p><p><strong>วันที่เริ่มลา:</strong> {start_date}</p><p><strong>วันที่สิ้นสุดการลา:</strong> {end_date}&nbsp;</p><p><strong>เหตุผลในการลา:</strong> {reason}</p><p>&nbsp;</p><p>หากคุณมีคำถามหรือข้อกังวลเกี่ยวกับคำขอลางานของคุณ กรุณาติดต่อเราที่ {company_email} หรือ {company_phone_number}</p><p>&nbsp;</p><p>ขอบคุณสำหรับการบริการและความทุ่มเทของคุณ เราขอให้คุณพักผ่อนอย่างมีความสุข</p><p>&nbsp;</p><p>ขอแสดงความนับถือ,</p><p><strong>{company_name}</strong></p><p>{company_email}</p>
                ',
                    'sms_message' => "อนุมัติการลา: {guard_name}, {start_date} ถึง {end_date}, เหตุผล: {reason}. ติดต่อ {company_name} หากต้องการ"
                ],
            'training_create' =>
                [
                    'module' => 'training_create',
                    'name' => 'สร้างการฝึกอบรม',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{guard_name}', '{start_date}', '{end_date}', '{status}'],
                    'subject' => 'ยืนยันการฝึกอบรมจาก {company_name}',
                    'templete' => '
                    <p><strong>ยืนยันการฝึกอบรม</strong></p><p>เรียน {guard_name},</p><p>เรามีความยินดีที่จะแจ้งให้คุณทราบว่าการฝึกอบรมของคุณได้ถูกกำหนดเวลาเรียบร้อยแล้ว รายละเอียดการฝึกอบรมที่กำลังจะมาถึงมีดังนี้:</p><p>&nbsp;</p><p><strong>วันที่เริ่มการฝึกอบรม:</strong> {start_date}</p><p><strong>วันที่สิ้นสุดการฝึกอบรม:</strong> {end_date}</p><p><strong>สถานะ:</strong> {status}</p><p>&nbsp;</p><p>สถานที่ฝึกอบรม: {company_address}</p><p>หากคุณมีคำถามหรือต้องการข้อมูลเพิ่มเติม กรุณาติดต่อเราที่ {company_email} หรือ {company_phone_number}</p><p>&nbsp;</p><p>เราหวังว่าจะได้เห็นคุณเข้าร่วมการฝึกอบรม และเชื่อมั่นว่ามันจะเป็นประสบการณ์การเรียนรู้ที่มีค่าสำหรับคุณ</p><p>&nbsp;</p><p>ขอแสดงความนับถือ,</p><p><strong>{company_name}</strong></p><p>{company_email}</p>
                ',
                    'sms_message' => "การฝึกอบรม: {start_date}-{end_date}, สถานะ: {status}, สถานที่: {company_address}. ติดต่อ {company_name} สำหรับรายละเอียด"
                ],
            'payslip_create' =>
                [
                    'module' => 'payslip_create',
                    'name' => 'สร้างใบเงินเดือน',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{guard_name}', '{start_date}', '{end_date}', '{total_hours}', '{hourly_rate}', '{net_salary}'],
                    'subject' => 'ใบเงินเดือนสำหรับ {guard_name} จาก {company_name}',
                    'templete' => '
                     <p><strong>แจ้งเตือนใบเงินเดือน</strong></p>
                    <p>เรียน {guard_name},</p>
                    <p>ใบเงินเดือนของคุณได้ถูกสร้างขึ้นสำหรับช่วงเวลา {start_date} ถึง {end_date} รายละเอียดมีดังนี้:</p>
                    <p><strong>ชั่วโมงทำงานทั้งหมด:</strong> {total_hours}</p>
                    <p><strong>อัตราต่อชั่วโมง:</strong> {company_currency}{hourly_rate}</p>
                    <p><strong>เงินเดือนสุทธิ:</strong> {company_currency}{net_salary}</p>
                    <p>&nbsp;</p>
                    <p>หากคุณมีคำถามใดๆ กรุณาติดต่อเราที่ {company_email} หรือ {company_phone_number}</p>
                    <p>&nbsp;</p>
                    <p>ขอแสดงความนับถือ,</p>
                    <p><strong>{company_name}</strong></p>
                    <p>{company_address}</p>
                ',
                    'sms_message' => "ใบเงินเดือน {start_date}-{end_date}: {total_hours} @ {company_currency}{hourly_rate}/ชม. = {company_currency}{net_salary}. ติดต่อ {company_name}"
                ],
            'invoice_create' =>
                [
                    'module' => 'invoice_create',
                    'name' => 'สร้างใบแจ้งหนี้',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{client_name}', '{invoice_number}', '{invoice_date}', '{due_date}', '{total_amount}'],
                    'subject' => 'ใบแจ้งหนี้ {invoice_number} จาก {company_name}',
                    'templete' => '
                    <p><strong>แจ้งเตือนใบแจ้งหนี้</strong></p>
                    <p>เรียน {client_name},</p>
                    <p>ใบแจ้งหนี้ของคุณ <strong>{invoice_number}</strong> ได้ถูกสร้างขึ้นเมื่อ {invoice_date} รายละเอียดมีดังนี้:</p>
                    <p><strong>วันที่ใบแจ้งหนี้:</strong> {invoice_date}</p>
                    <p><strong>วันครบกำหนดชำระ:</strong> {due_date}</p>
                    <p><strong>จำนวนเงินรวม:</strong> {company_currency}{total_amount}</p>
                    <p>&nbsp;</p>
                    <p>หากคุณมีคำถามใดๆ กรุณาติดต่อเราที่ {company_email} หรือ {company_phone_number}</p>
                    <p>&nbsp;</p>
                    <p>ขอแสดงความนับถือ,</p>
                    <p><strong>{company_name}</strong></p>
                    <p>{company_address}</p>
                ',
                    'sms_message' => "ใบแจ้งหนี้ {invoice_number} ({invoice_date}) จำนวน {company_currency}{total_amount}. ครบกำหนด {due_date}. ติดต่อ {company_name}"
                ],
            'payment_create' => [
                'module' => 'payment_create',
                'name' => 'การชำระเงินใหม่',
                'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{customer_name}', '{invoice_id}', '{total_amount}', '{due_amount}', '{paid_amount}'],
                'subject' => 'ยืนยันการชำระเงินจาก {company_name}',
                'templete' => '
                    <p><strong>เรียน {customer_name}</strong>,</p><p>เรามีความยินดีที่จะแจ้งให้คุณทราบว่าการชำระเงินใหม่ได้ถูกประมวลผลสำหรับใบแจ้งหนี้ล่าสุดของคุณกับ {company_name} รายละเอียดการชำระเงินของคุณมีดังนี้:</p><ul><li><strong>หมายเลขใบแจ้งหนี้:</strong> {invoice_id}</li><li><strong>จำนวนเงินรวม:</strong> {company_currency} {total_amount}</li><li><strong>จำนวนเงินที่ค้างชำระ:</strong> {company_currency} {due_amount}</li><li><strong>จำนวนเงินที่ชำระแล้ว:</strong> {company_currency} {paid_amount}</li></ul><p>หากคุณมีคำถามเกี่ยวกับการชำระเงินนี้หรือต้องการความช่วยเหลือเพิ่มเติม กรุณาติดต่อเรา:</p><ul><li><strong>อีเมล:</strong> {company_email}</li><li><strong>โทรศัพท์:</strong> {company_phone_number}</li><li><strong>ที่อยู่:</strong> {company_address}</li></ul><p>ขอบคุณที่เลือก {company_name}. เราขอขอบคุณสำหรับการชำระเงินที่รวดเร็วของคุณ!</p>
                ',
                'sms_message' => '
                    สวัสดี {customer_name}, การชำระเงินจำนวน {company_currency} {paid_amount} สำหรับใบแจ้งหนี้ {invoice_id} ได้รับแล้ว ขอบคุณที่เลือก {company_name}
                ',
            ],

        ];
    }
}

if (!function_exists('defaultTemplate')) {
    function defaultTemplate($id)
    {
        $templateData = defaultTemplateList();
        // Store all created templates if needed
        $createdTemplates = [];

        foreach ($templateData as $key => $value) {
            $template = new Notification();
            $template->module = $value['module'];
            $template->name = $value['name'];
            $template->subject = $value['subject'];
            $template->message = $value['templete'];
            $template->short_code = json_encode($value['short_code']);
            $template->enabled_email = 0;
            $template->parent_id = $id; // Associate with the provided ID
            if (!empty($value['sms_message'])) {
                $template->sms_message = $value['sms_message'];
            }
            $template->save();

            $createdTemplates[] = $template; // Collect all created templates
        }

        // Return all created templates if needed
        return $createdTemplates;
    }
}

if (!function_exists('defaultSMSTemplate')) {
    function defaultSMSTemplate()
    {
        $templateData = defaultTemplateList();

        // Store all created templates if needed
        $createdTemplates = [];

        foreach ($templateData as $key => $value) {
            $Users = User::where('type', 'owner')->get();
            foreach ($Users as $User) {
                $template = Notification::where('module', $value['module'])->where('parent_id', $User->id)->first();
                if (empty($template)) {
                    $template = new Notification();
                    $template->module = $value['module'];
                    $template->name = $value['name'];
                    $template->subject = $value['subject'];
                    $template->message = $value['templete'];
                    $template->short_code = json_encode($value['short_code']);
                    $template->enabled_email = 0;
                    $template->parent_id = $User->id;
                    if (!empty($value['sms_message'])) {
                        $template->sms_message = $value['sms_message'];
                    }
                    $template->save();
                }
            }
            Notification::where('module', $value['module'])->whereNull('sms_message')->update(['sms_message' => $value['sms_message'], 'enabled_sms' => 0]);
            $createdTemplates[] = $value;
        }

        // Return all created templates if needed
        return $createdTemplates;
    }
}

if (!function_exists('MessageReplace')) {
    function MessageReplace($notification, $id = 0)
    {
        $return['subject'] = $notification->subject;
        $return['message'] = $notification->message;
        $return['sms_message'] = $notification->sms_message;

        if (!empty($notification->password)) {
            $notification['password'] = $notification->password;
        }
        $settings = settings();
        if (!empty($notification)) {
            $search = [];
            $replace = [];
            if ($notification->module == 'user_create') {
                $user = User::find($id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_user_name}', '{app_link}', '{username}', '{password}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, env('APP_URL'), $user->email, $notification['password']];
            }
            if ($notification->module == 'guard_create') {
                $guard = Guard::find($id);
                $user = User::find($guard->user_id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_guard_name}', '{guard_number}',];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, guardPrefix() . $guard->guard_id];
            }
            if ($notification->module == 'client_create') {
                $client = Client::find($id);
                $user = User::find($client->user_id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_client_name}', '{client_number}',];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, clientPrefix() . $client->client_id];
            }
            if ($notification->module == 'incident_create') {
                $incident = Incident::find($id);
                $user = User::find($incident->client_id);
                $guard = Guard::where('user_id', $incident->guard_id)->first();
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{client_name}', '{guard_name}', '{guard_number}', '{guard_email}', '{guard_phone_number}', '{reporter_institution_name}', '{reporter_phone_number}', '{incident_address}', '{incident_location}', '{incident_date_time}', '{incident_number}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, $guard->users->name, guardPrefix() . $guard->guard_id, $guard->users->email, $guard->users->phone_number, $incident->reporter_institution_name, $incident->reporter_phone_number, $incident->reporter_address, $incident->incident_location, dateFormat($incident->date_time) . ' ' . timeFormat($incident->date_time), $incident->incident_no];
            }
            if ($notification->module == 'schedule_guard') {
                $schedule = Scheduling::find($id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{client_name}', '{guard_name}', '{guard_email}', '{guard_phone_number}', '{start_date}', '{end_date}', '{location}', '{duty_time}',];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $schedule->clients->name, $schedule->guards->name, $schedule->guards->email, $schedule->guards->phone_number, dateFormat($schedule->start_date), dateFormat($schedule->end_date), $schedule->locationes->location, $schedule->dutys->title];
            }
            if ($notification->module == 'assign_guard') {
                $schedule = Scheduling::find($id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{guard_name}', '{client_name}', '{client_email}', '{client_phone_number}', '{start_date}', '{end_date}', '{location}', '{duty_time}',];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $schedule->guards->name, $schedule->clients->name, $schedule->clients->email, $schedule->clients->phone_number, dateFormat($schedule->start_date), dateFormat($schedule->end_date), $schedule->locationes->location, $schedule->dutys->title];
            }
            if ($notification->module == 'attendance_create') {
                $attendance = Attendance::find($id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{client_name}', '{guard_name}', '{date}', '{start_time}', '{end_time}', '{location}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $attendance->clients->name, $attendance->guards->name, dateFormat($attendance->date), timeFormat($attendance->start_time), timeFormat($attendance->end_time), $attendance->locationes->location];
            }
            if ($notification->module == 'leave_create') {
                $leave = Leave::find($id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{guard_name}', '{start_date}', '{end_date}', '{reason}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $leave->guards->name, dateFormat($leave->start_date), dateFormat($leave->end_date), $leave->reason];
            }
            if ($notification->module == 'training_create') {
                $training = GuardTraining::find($id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{guard_name}', '{start_date}', '{end_date}', '{status}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $training->users->name, dateFormat($training->start_date), dateFormat($training->end_date), $training->status];
            }
            if ($notification->module == 'payslip_create') {
                $item = PayRoll::find($id);
                $SalaryData = $item->SalaryData();

                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{guard_name}', '{start_date}', '{end_date}', '{total_hours}', '{hourly_rate}', '{net_salary}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], optional($item->UserData)->name, dateFormat($item->start_date), dateFormat($item->end_date), $SalaryData['time'], $SalaryData['PayPerHour'], priceFormat($item->salary)];
            }
            if ($notification->module == 'invoice_create') {
                $Invoice = Invoice::find($id);
                $InvoiceData = $Invoice->InvoicePaymentData();

                $search = ["{company_name}", "{company_email}", "{company_phone_number}", "{company_address}", "{company_currency}", "{client_name}", "{invoice_number}", "{invoice_date}", "{due_date}", "{total_amount}"];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], optional($Invoice->clients)->name ?? '', invoicePrefix() . $Invoice->invoice_prefix_id, $Invoice->invoice_date, $InvoiceData['due_amount'], $InvoiceData['total_amount']];
            }
            if ($notification->module == 'payment_create') {
                $Invoice = Invoice::find($id);
                $InvoiceData = $Invoice->InvoicePaymentData();
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{customer_name}', '{invoice_id}', '{total_amount}', '{due_amount}', '{paid_amount}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], optional($Invoice->clients)->name ?? '', invoicePrefix() . $Invoice->invoice_prefix_id, $InvoiceData['total_amount'], $InvoiceData['due_amount'], $InvoiceData['paid_amount']];
            }


            $return['subject'] = str_replace($search, $replace, $notification->subject);
            $return['message'] = str_replace($search, $replace, $notification->message);
            $return['sms_message'] = str_replace($search, $replace, $notification->sms_message);
        }
        return $return;
    }
}

if (!function_exists('send_twilio_msg')) {
    function send_twilio_msg($to, $msg)
    {
        if (!empty($msg)) {
            $settings = settings();

            $sid = $settings['twilio_sid'];
            $token = $settings['twilio_token'];
            $from_number = $settings['twilio_from_number'];

            try {
                $client = new RestClient($sid, $token);
                $client->messages->create($to, [
                    'from' => $from_number,
                    'body' => $msg,
                ]);
            } catch (\Exception $e) {
                \Log::error('Twilio SMS send failed: ' . $e->getMessage());
            }
        }
    }
}

if (!function_exists('sendEmail')) {
    function sendEmail($to, $datas)
    {
        $datas['settings'] = settings();
        try {
            emailSettings(parentId());
            Mail::to($to)->send(new TestMail($datas));
            return [
                'status' => 'success',
                'message' => __('Email successfully sent'),
            ];
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return [
                'status' => 'error',
                'message' => __('We noticed that the email settings have not been configured for this system. As a result, email-related functionalities may not work as expected. please add valide email smtp details first.')
            ];
        }
    }
}


if (!function_exists('commonEmailSend')) {
    function commonEmailSend($to, $datas)
    {
        $datas['settings'] = settings();
        try {
            if (Auth::check()) {
                if ($datas['module'] == 'owner_create') {
                    emailSettings(1);
                } else {
                    emailSettings(parentId());
                }
            } else {
                emailSettings($datas['parent_id']);
            }
            Mail::to($to)->send(new Common($datas));
            return [
                'status' => 'success',
                'message' => __('Email successfully sent'),
            ];
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return [
                'status' => 'error',
                'message' => __('We noticed that the email settings have not been configured for this system. As a result, email-related functionalities may not work as expected. please add valide email smtp details first.')
            ];
        }
    }
}


if (!function_exists('emailSettings')) {
    function emailSettings($id)
    {
        $settingData = DB::table('settings')
            ->where('type', 'smtp')
            ->where('parent_id', $id)
            ->get();

        $result = [
            'FROM_EMAIL' => "",
            'FROM_NAME' => "",
            'SERVER_DRIVER' => "",
            'SERVER_HOST' => "",
            'SERVER_PORT' => "",
            'SERVER_USERNAME' => "",
            'SERVER_PASSWORD' => "",
            'SERVER_ENCRYPTION' => "",
        ];

        foreach ($settingData as $setting) {
            $result[$setting->name] = $setting->value;
        }

        // Apply settings dynamically
        config([
            'mail.default' => $result['SERVER_DRIVER'] ?? '',
            'mail.mailers.smtp.host' => $result['SERVER_HOST'] ?? '',
            'mail.mailers.smtp.port' => $result['SERVER_PORT'] ?? '',
            'mail.mailers.smtp.encryption' => $result['SERVER_ENCRYPTION'] ?? '',
            'mail.mailers.smtp.username' => $result['SERVER_USERNAME'] ?? '',
            'mail.mailers.smtp.password' => $result['SERVER_PASSWORD'] ?? '',
            'mail.from.name' => $result['FROM_NAME'] ?? '',
            'mail.from.address' => $result['FROM_EMAIL'] ?? '',
        ]);
        return $result;
    }
}


if (!function_exists('sendEmailVerification')) {
    function sendEmailVerification($to, $data)
    {
        $data['settings'] = emailSettings(1);
        try {
            Mail::to($to)->send(new EmailVerification($data));

            return [
                'status' => 'success',
                'message' => __('Email successfully sent'),
            ];
        } catch (\Exception $e) {
            Log::error('Email Sending Failed: ' . $e->getMessage());

            return [
                'status' => 'error',
                'message' => __('We noticed that the email settings have not been configured for this system. As a result, email-related functionalities may not work as expected. please contact the administrator to resolve this issue.')
            ];
            return redirect()->back()->with('error', __(''));
        }
    }
}


if (!function_exists('RoleName')) {
    function RoleName($permission_id = '0')
    {
        $retuen = '';
        $role_id_array = DB::table('role_has_permissions')->where('permission_id', $permission_id)->pluck('role_id');
        if (!empty($role_id_array)) {
            $role_id_array = DB::table('roles')->whereIn('id', $role_id_array)->pluck('name')->toArray();
            $retuen = implode(', ', $role_id_array);
        }

        return $retuen;
    }
}

if (!function_exists('HomePageSection')) {
    function HomePageSection()
    {
        $retuen = [
            [
                'title' => 'Header Menu',
                'section' => 'Section 0',
                'content' => '',
                'content_value' => '{"name":"Header Menu","menu_pages":["1","2"]}',
            ],
            [
                'title' => 'Banner',
                'section' => 'Section 1',
                'content_value' => '{"name":"Banner","section_enabled":"active","title":"GuardScheduler - Security Guard Management System","sub_title":"A Security Guard Management System is a comprehensive platform designed to streamline and optimize the operations of security guard services.This system facilitates efficient scheduling, attendance tracking, incident reporting, and performance monitoring, ensuring that security operations run smoothly and effectively.","btn_name":"Get Started","btn_link":"#","section_footer_text":"Manage your business efficiently with our all-in-one solution designed for performance, security, and scalability.","section_footer_image_path":"upload\/homepage\/banner_2.png","section_main_image_path":"upload\/homepage\/banner_1.png","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}'
            ],
            [
                'title' => 'OverView',
                'section' => 'Section 2',
                'content_value' => '{"name":"OverView","section_enabled":"active","Box1_title":"Customers","Box1_number":"500+","Box2_title":"Subscription Plan","Box2_number":"4+","Box3_title":"Language","Box3_number":"11+","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"upload\/homepage\/OverView_1.svg","box_image_2_path":"upload\/homepage\/OverView_2.svg","box_image_3_path":"upload\/homepage\/OverView_3.svg","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_i  mage_path":""}'
            ],
            [
                'title' => 'AboutUs',
                'section' => 'Section 3',
                'content_value' => '{"name":"AboutUs","section_enabled":"active","Box1_title":"Empower Your Business to Thrive with Us","Box1_info":"Unlock growth, streamline operations, and achieve success with our innovative solutions.","Box1_list":["Simplify and automate your business processes for maximum efficiency.","Receive tailored strategies to meet business needs and unlock potential.","Grow confidently with flexible solutions that adapt to your business needs.","Make smarter decisions with real-time analytics and performance tracking.","Rely on 24\/7 expert assistance to keep your business running smoothly."],"Box2_title":"Eliminate Paperwork, Elevate Productivity","Box2_info":"Simplify your operations with seamless digital solutions and focus on what truly matters.","Box2_list":["Replace manual paperwork with automated workflows.","Secure cloud storage lets you manage documents on the go.","Streamlined processes save time and reduce errors.","Keep your information safe with encrypted storage.","Reduce printing, storage, and administrative expenses.","Go green by minimizing paper use and waste."],"section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"upload\/homepage\/img-customize-1.svg","Box2_image_path":"upload\/homepage\/img-customize-2.svg","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}'
            ],
            [
                'title' => 'Offer',
                'section' => 'Section 4',
                'content_value' => '{"name":"Offer","section_enabled":"active","Sec4_title":"What Our Software Offers","Sec4_info":"Our software provides powerful, scalable solutions designed to streamline your business operations.","Sec4_box1_title":"User-Friendly Interface","Sec4_box1_enabled":"active","Sec4_box1_info":"Simplify operations with an intuitive and easy-to-use platform.","Sec4_box2_title":"End-to-End Automation","Sec4_box2_enabled":"active","Sec4_box2_info":"Automate repetitive tasks to save time and increase efficiency.","Sec4_box3_title":"Customizable Solutions","Sec4_box3_enabled":"active","Sec4_box3_info":"Tailor features to fit your unique business needs and workflows.","Sec4_box4_title":"Scalable Features","Sec4_box4_enabled":"active","Sec4_box4_info":"Grow your business with flexible solutions that scale with you.","Sec4_box5_title":"Enhanced Security","Sec4_box5_enabled":"active","Sec4_box5_info":"Protect your data with advanced encryption and security protocols.","Sec4_box6_title":"Real-Time Analytics","Sec4_box6_enabled":"active","Sec4_box6_info":"Gain actionable insights with live data tracking and reporting.","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"upload\/homepage\/offers_1.svg","Sec4_box2_image_path":"upload\/homepage\/offers_2.svg","Sec4_box3_image_path":"upload\/homepage\/offers_3.svg","Sec4_box4_image_path":"upload\/homepage\/offers_4.svg","Sec4_box5_image_path":"upload\/homepage\/offers_5.svg","Sec4_box6_image_path":"upload\/homepage\/offers_6.svg","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}'
            ],
            [
                'title' => 'Pricing',
                'section' => 'Section 5',
                'content_value' => '{"name":"Pricing","section_enabled":"active","Sec5_title":"Flexible Pricing","Sec5_info":"Get started for free, upgrade later in our application.","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}'
            ],
            [
                'title' => 'Core Features',
                'section' => 'Section 6',
                'content_value' => '{"name":"CoreFeatures","section_enabled":"active","Sec6_title":"CoreFeatures","Sec6_info":"CoreModulesForYourBusiness","Sec6_Box_title":["Dashboard","Guards","Guards Detail","Client","Duty Scheduling"],"Sec6_Box_subtitle":["This system facilitates efficient scheduling, attendance tracking, incident reporting, and performance monitoring, ensuring that security operations run smoothly and effectively.","This system facilitates efficient scheduling, attendance tracking, incident reporting, and performance monitoring, ensuring that security operations run smoothly and effectively.","This system facilitates efficient scheduling, attendance tracking, incident reporting, and performance monitoring, ensuring that security operations run smoothly and effectively.","This system facilitates efficient scheduling, attendance tracking, incident reporting, and performance monitoring, ensuring that security operations run smoothly and effectively.","This system facilitates efficient scheduling, attendance tracking, incident reporting, and performance monitoring, ensuring that security operations run smoothly and effectively."],"Sec6_box_image":[{},{},{},{},{}],"section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec6_box0_image_path":"upload\/homepage\/1.png","Sec6_box1_image_path":"upload\/homepage\/2.png","Sec6_box2_image_path":"upload\/homepage\/3.png","Sec6_box3_image_path":"upload\/homepage\/4.png","Sec6_box4_image_path":"upload\/homepage\/5.png","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}'
            ],
            [
                'title' => 'Testimonials',
                'section' => 'Section 7',
                'content_value' => '{"name":"Testimonials","section_enabled":"active","Sec7_title":"What Our Customers Say About Us","Sec7_info":"We\u2019re proud of the impact our software has had on businesses just like yours. Hear directly from our customers about how our solutions have made a difference in their day-to-day operations","Sec7_box1_name":"Lenore Becker","Sec7_box1_tag":null,"Sec7_box1_Enabled":"active","Sec7_box1_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum vehicula, eros quam gravida nisl, id fringilla neque ante vel mi. Quisque ut nisi. Nulla porta dolor. Aenean tellus metus, bibendum sed, posuere ac, mattis non, nunc.","Sec7_box2_name":"Damian Morales","Sec7_box2_tag":"New","Sec7_box2_Enabled":"active","Sec7_box2_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum.","Sec7_box3_name":"Oleg Lucas","Sec7_box3_tag":null,"Sec7_box3_Enabled":"active","Sec7_box3_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum vehicula, eros quam gravida nisl, id fringilla neque ante vel mi. Quisque ut nisi. Nulla porta dolor. Aenean tellus metus, bibendum sed, posuere ac, mattis non, nunc.","Sec7_box4_name":"Jerome Mccoy","Sec7_box4_tag":null,"Sec7_box4_Enabled":"active","Sec7_box4_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum vehicula, eros quam gravida nisl, id fringilla neque ante vel mi. Quisque ut nisi. Nulla porta dolor. Aenean tellus metus, bibendum sed, posuere ac, mattis non, nunc.","Sec7_box5_name":"Rafael Carver","Sec7_box5_tag":null,"Sec7_box5_Enabled":"active","Sec7_box5_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend.","Sec7_box6_name":"Edan Rodriguez","Sec7_box6_tag":null,"Sec7_box6_Enabled":"active","Sec7_box6_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum vehicula, eros quam gravida nisl, id fringilla neque ante vel mi. Quisque ut nisi. Nulla porta dolor. Aenean tellus metus, bibendum sed, posuere ac, mattis non, nunc.","Sec7_box7_name":"Kalia Middleton","Sec7_box7_tag":null,"Sec7_box7_Enabled":"active","Sec7_box7_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum.","Sec7_box8_name":"Zenaida Chandler","Sec7_box8_tag":null,"Sec7_box8_Enabled":"active","Sec7_box8_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum vehicula, eros quam gravida nisl, id fringilla neque ante vel mi. Quisque ut nisi. Nulla porta dolor. Aenean tellus metus, bibendum sed, posuere ac, mattis non, nunc.","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"upload\/homepage\/review_1.png","Sec7_box2_image_path":"upload\/homepage\/review_2.png","Sec7_box3_image_path":"upload\/homepage\/review_3.png","Sec7_box4_image_path":"upload\/homepage\/review_4.png","Sec7_box5_image_path":"upload\/homepage\/review_5.png","Sec7_box6_image_path":"upload\/homepage\/review_6.png","Sec7_box7_image_path":"upload\/homepage\/review_7.png","Sec7_box8_image_path":"upload\/homepage\/review_8.png"}'
            ],
            [
                'title' => 'Choose US',
                'section' => 'Section 8',
                'content_value' => '{"name":"Choose US","section_enabled":"active","Sec8_title":"Reason to Choose US","Sec8_box1_info":"Proven Expertise","Sec8_box2_info":"Customizable Solutions","Sec8_box3_info":"Seamless Integration","Sec8_box4_info":"Exceptional Support","Sec8_box5_info":"Scalable and Future-Proof","Sec8_box6_info":"Security You Can Trust","Sec8_box7_info":"User-Friendly Interface","Sec8_box8_info":"Innovation at Its Core","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}'
            ],
            [
                'title' => 'FAQ',
                'section' => 'Section 9',
                'content_value' => '{"name":"FAQ","section_enabled":"active","Sec9_title":"Frequently Asked Questions (FAQ)","Sec9_info":"Please refer the Frequently ask question for your quick help","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}'
            ],
            [
                'title' => 'AboutUS - Footer',
                'section' => 'Section 10',
                'content_value' => '{"name":"AboutUS - Footer","section_enabled":"active","Sec10_title":"About GuardScheduler","Sec10_info":"A Security Guard Management System is a comprehensive platform designed to streamline and optimize the operations of security guard services.This system facilitates efficient scheduling, attendance tracking, incident reporting, and performance monitoring, ensuring that security operations run smoothly and effectively.","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}'
            ]
        ];

        foreach ($retuen as $key => $value) {
            $HomePage = new HomePage();
            $HomePage->title = $value['title'];
            $HomePage->content = '';
            $HomePage->section = $value['section'];
            if (!empty($value['content_value'])) {
                $HomePage->content_value = $value['content_value'];
            }
            $HomePage->enabled = 1;
            $HomePage->parent_id = 1;
            $HomePage->save();
        }
        return '';
    }
}

if (!function_exists('CustomPage')) {
    function CustomPage()
    {
        $retuen = [
            [
                'title' => 'นโยบายความเป็นส่วนตัว',
                'slug' => 'privacy_policy',
                'content' => "<h3><strong>1. Information We Collect</strong></h3><p>We may collect the following types of information from you:</p><h4><strong>a. Personal Information</strong></h4><ul><li>Name, email address, phone number, and other contact details.</li><li>Payment information (if applicable).</li></ul><h4><strong>b. Non-Personal Information</strong></h4><ul><li>Browser type, operating system, and device information.</li><li>Usage data, including pages visited, time spent, and other analytical data.</li></ul><h4><strong>c. Information You Provide</strong></h4><ul><li>Information you voluntarily provide when contacting us, signing up, or completing forms.</li></ul><h4><strong>d. Cookies and Tracking Technologies</strong></h4><ul><li>We use cookies, web beacons, and other tracking tools to enhance your experience and analyze usage patterns.</li></ul><h3><strong>2. How We Use Your Information</strong></h3><p>We use the information collected for the following purposes:</p><ul><li>To provide, maintain, and improve our Services.</li><li>To process transactions and send you confirmations.</li><li>To communicate with you, including responding to inquiries or providing updates.</li><li>To personalize your experience and deliver tailored content.</li><li>To comply with legal obligations and protect against fraud or misuse.</li></ul><h3><strong>3. How We Share Your Information</strong></h3><p>We do not sell your personal information. However, we may share your information with:</p><ul><li><strong>Service Providers:</strong> Third-party vendors who assist in providing our Services.</li><li><strong>Legal Authorities:</strong> When required to comply with legal obligations or protect our rights.</li><li><strong>Business Transfers:</strong> In the event of a merger, acquisition, or sale of assets, your information may be transferred.</li></ul><h3><strong>4. Data Security</strong></h3><p>We implement appropriate technical and organizational measures to protect your data against unauthorized access, disclosure, alteration, or destruction. However, no method of transmission or storage is 100% secure, and we cannot guarantee absolute security.</p><h3><strong>5. Your Rights</strong></h3><p>You have the right to:</p><ul><li>Access, correct, or delete your personal data.</li><li>Opt-out of certain data processing activities, including marketing communications.</li><li>Withdraw consent where processing is based on consent.</li></ul><p>To exercise your rights, please contact us at [contact email].</p><h3><strong>6. Third-Party Links</strong></h3><p>Our Services may contain links to third-party websites. We are not responsible for the privacy practices or content of these websites. Please review their privacy policies before engaging with them.</p><h3><strong>7. Children's Privacy</strong></h3><p>Our Services are not intended for children under the age of [13/16], and we do not knowingly collect personal information from them. If we become aware that a child has provided us with personal data, we will take steps to delete it.</p><h3><strong>8. Changes to This Privacy Policy</strong></h3><p>We may update this Privacy Policy from time to time. Any changes will be posted on this page with a revised 'Last Updated' date. Your continued use of the Services after such changes constitutes your acceptance of the new terms.</p><h3>&nbsp;</h3>"
            ],
            [
                'title' => 'ข้อกำหนดและเงื่อนไข',
                'slug' => 'terms_conditions',
                'content' => "<h3><strong>1. Acceptance of Terms</strong></h3><p>By using our Services, you confirm that you are at least [18 years old or the legal age in your jurisdiction] and capable of entering into a binding agreement. If you are using our Services on behalf of an organization, you represent that you have the authority to bind that organization to these Terms.</p><h3><strong>2. Use of Services</strong></h3><p>You agree to use our Services only for lawful purposes and in accordance with these Terms. You must not:</p><ul><li>Violate any applicable laws or regulations.</li><li>Use our Services in a manner that could harm, disable, overburden, or impair them.</li><li>Attempt to gain unauthorized access to our systems or networks.</li><li>Transmit any harmful code, viruses, or malicious software.</li></ul><h3><strong>3. User Accounts</strong></h3><p>If you create an account with us, you are responsible for maintaining the confidentiality of your account credentials and for all activities that occur under your account. You agree to notify us immediately of any unauthorized use of your account or breach of security.</p><h3><strong>4. Intellectual Property</strong></h3><p>All content, trademarks, logos, and intellectual property associated with our Services are owned by [Your Company Name] or our licensors. You are granted a limited, non-exclusive, non-transferable license to access and use the Services for personal or authorized business purposes. Any unauthorized use, reproduction, or distribution is prohibited.</p><h3><strong>5. Payment and Billing</strong> (if applicable)</h3><p>If our Services involve payments:</p><ul><li>All fees are due at the time of purchase unless otherwise agreed.</li><li>We reserve the right to change pricing or introduce new fees with prior notice.</li><li>Refunds, if applicable, will be handled according to our [Refund Policy].</li></ul><h3><strong>6. Termination of Services</strong></h3><p>We reserve the right to suspend or terminate your access to our Services at our discretion, without prior notice, if:</p><ul><li>You breach these Terms.</li><li>We are required to do so by law.</li><li>Our Services are discontinued or altered.</li></ul><h3><strong>7. Limitation of Liability</strong></h3><p>To the fullest extent permitted by law:</p><ul><li>[Your Company Name] and its affiliates shall not be liable for any direct, indirect, incidental, or consequential damages resulting from your use of our Services.</li><li>Our liability is limited to the amount you paid, if any, for accessing our Services.</li></ul><h3><strong>8. Indemnification</strong></h3><p>You agree to indemnify and hold [Your Company Name], its affiliates, employees, and partners harmless from any claims, liabilities, damages, losses, or expenses arising from your use of the Services or violation of these Terms.</p><h3><strong>9. Modifications to Terms</strong></h3><p>We may update these Terms from time to time. Any changes will be effective immediately upon posting, and your continued use of the Services constitutes your acceptance of the revised Terms.</p>"
            ],
        ];
        foreach ($retuen as $key => $value) {
            $Page = new Page();
            $Page->title = $value['title'];
            $Page->slug = $value['slug'];
            $Page->content = $value['content'];
            $Page->enabled = 1;
            $Page->parent_id = 1;
            $Page->save();
        }


        $FAQ_retuen = [
            [
                'question' => 'ซอฟต์แวร์ของคุณมีฟีเจอร์อะไรบ้าง?',
                'description' => 'ซอฟต์แวร์ของเรามีฟีเจอร์หลากหลาย รวมถึงเครื่องมืออัตโนมัติ การวิเคราะห์แบบเรียลไทม์ การเข้าถึงแบบคลาวด์ การจัดเก็บข้อมูลที่ปลอดภัย การรวมระบบที่ราบรื่น และโซลูชันที่ปรับแต่งได้ตามความต้องการทางธุรกิจของคุณ',
            ],
            [
                'question' => 'ซอฟต์แวร์ของคุณใช้งานง่ายหรือไม่?',
                'description' => 'ใช่! แพลตฟอร์มของเราถูกออกแบบให้ใช้งานง่ายและเป็นมิตรกับผู้ใช้ เพื่อให้ทีมของคุณสามารถเริ่มใช้งานได้อย่างรวดเร็วโดยไม่ต้องเรียนรู้มาก',
            ],
            [
                'question' => 'ฉันสามารถรวมซอฟต์แวร์ของคุณกับระบบที่มีอยู่ได้หรือไม่?',
                'description' => 'แน่นอน! ซอฟต์แวร์ของเราถูกสร้างมาเพื่อรวมเข้ากับเครื่องมือและระบบปัจจุบันของคุณได้อย่างง่ายดาย ทำให้การเปลี่ยนผ่านราบรื่นและมีประสิทธิภาพ',
            ],
            [
                'question' => 'มีบริการสนับสนุนลูกค้าหรือไม่?',
                'description' => 'ใช่! เรามีบริการสนับสนุนลูกค้าตลอด 24/7 ทีมงานของเราพร้อมให้ความช่วยเหลือคุณในคำถามหรือปัญหาที่คุณอาจมี',
            ],
            [
                'question' => 'ข้อมูลของฉันปลอดภัยกับซอฟต์แวร์ของคุณหรือไม่?',
                'description' => 'ใช่ เราใช้การเข้ารหัสขั้นสูงและโปรโตคอลการป้องกันข้อมูลเพื่อให้แน่ใจว่าข้อมูลของคุณปลอดภัยและเป็นส่วนตัวตลอดเวลา',
            ],
            [
                'question' => 'ฉันสามารถปรับแต่งซอฟต์แวร์ให้เหมาะกับความต้องการทางธุรกิจของฉันได้หรือไม่?',
                'description' => 'ใช่! ซอฟต์แวร์ของเราสามารถปรับแต่งได้สูงเพื่อให้เหมาะกับเวิร์กโฟลว์และความต้องการเฉพาะของคุณ',
            ],
            [
                'question' => 'ธุรกิจประเภทใดบ้างที่สามารถได้รับประโยชน์จากซอฟต์แวร์ของคุณ?',
                'description' => 'โซลูชันของเราเหมาะสำหรับอุตสาหกรรมที่หลากหลาย รวมถึงค้าปลีก สาธารณสุข การเงิน การตลาด และอื่นๆ เราได้ปรับแต่งข้อเสนอของเราให้ตรงกับความต้องการเฉพาะของแต่ละธุรกิจ',
            ],

            [
                'question' => 'มีทดลองใช้ฟรีหรือไม่?',
                'description' => 'ใช่! เรามีการทดลองใช้ฟรีเพื่อให้คุณสามารถสำรวจฟีเจอร์และความสามารถของซอฟต์แวร์ของเราก่อนตัดสินใจ',
            ],

            [
                'question' => 'ฉันต้องมีความเชี่ยวชาญทางเทคนิคเพื่อใช้ซอฟต์แวร์หรือไม่?',
                'description' => 'ไม่เลย ซอฟต์แวร์ของเราถูกออกแบบมาสำหรับผู้ใช้ทุกระดับทักษะ นอกจากนี้ทีมสนับสนุนของเราพร้อมให้คำแนะนำคุณในคำถามเกี่ยวกับการตั้งค่าหรือการใช้งาน',
            ],

            [
                'question' => 'ซอฟต์แวร์ได้รับการอัปเดตบ่อยแค่ไหน?',
                'description' => 'เราอัปเดตเป็นประจำเพื่อปรับปรุงฟีเจอร์ ความปลอดภัย และประสิทธิภาพโดยรวม เพื่อให้แน่ใจว่าคุณสามารถเข้าถึงเทคโนโลยีล่าสุดได้เสมอ',
            ],
        ];
        foreach ($FAQ_retuen as $key => $FAQ_value) {
            $FAQs = new FAQ();
            $FAQs->question = $FAQ_value['question'];
            $FAQs->description = $FAQ_value['description'];
            $FAQs->enabled = 1;
            $FAQs->parent_id = 1;
            $FAQs->save();
        }
        return '';
    }
}
if (!function_exists('DefaultCustomPage')) {
    function DefaultCustomPage()
    {
        $return = Page::where('enabled', 1)->whereIn('id', [1, 2])->get();
        return $return;
    }
}

if (!function_exists('DefaultBankTransferPayment')) {
    function DefaultBankTransferPayment()
    {
        $bankArray = [
            'bank_transfer_payment' => 'on',
            'bank_name' => 'Bank of America',
            'bank_holder_name' => 'SmartWeb Infotech',
            'bank_account_number' => '4242 4242 4242 4242',
            'bank_ifsc_code' => 'BOA45678',
            'bank_other_details' => '',
        ];

        foreach ($bankArray as $key => $val) {
            \DB::insert(
                'insert into settings (`value`, `name`, `type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                [
                    $val,
                    $key,
                    'payment',
                    1,
                ]
            );
        }

        return '';
    }
}

if (!function_exists('QrCode2FA')) {
    function QrCode2FA()
    {
        $user = Auth::user();

        $google2fa = new Google2FA();

        // ใช้กุญแจเดิมจนกว่าจะเปิด 2FA สำเร็จ ถ้าสุ่มใหม่ทุกครั้งที่หน้านี้ถูกโหลด
        // (เช่น แท็บที่สอง หรือรูปที่หาไม่เจอแล้วถูกส่งต่อมาหน้านี้) QR ที่เห็นอยู่จะใช้ไม่ได้
        $pending = session('2fa_pending_user') === $user->id ? session('2fa_secret') : null;
        $secret = $pending ?: $google2fa->generateSecretKey();

        // generate the QR code, indicating the address
        // of the web application and the user name
        // or email in this case
        $company = env('APP_NAME');
        if ($user->type != 'super admin') {
            $company = isset(settings()['company_name']) && !empty(settings()['company_name']) ? settings()['company_name'] : $company;
        }

        $qr_code = $google2fa->getQRCodeInline(
            $company,
            $user->email,
            $secret
        );

        // store the current secret in the session
        // will be used when we enable 2FA (see below)
        session(["2fa_secret" => $secret, "2fa_pending_user" => $user->id]);

        return $qr_code;
    }
}

if (!function_exists('authPage')) {
    function authPage($id)
    {

        $templateData = [
            'title' => [
                "การเข้าถึงที่ปลอดภัย ประสบการณ์ที่ราบรื่น",
                "ประตูสู่ความปลอดภัยดิจิทัลที่คุณไว้วางใจ",
                "เข้าสู่ระบบได้อย่างรวดเร็ว ปลอดภัย และง่ายดาย"
            ],
            'description' => [
                "เข้าถึงบัญชีของคุณได้อย่างปลอดภัยและง่ายดาย ไม่ว่าคุณจะเข้าสู่ระบบ สมัครสมาชิก หรือรีเซ็ตรหัสผ่าน เรามั่นใจว่าจะมอบประสบการณ์ที่ราบรื่นและปลอดภัย ข้อมูลของคุณ ความปลอดภัยของคุณ คือความสำคัญของเรา",
                "การยืนยันตัวตนที่รวดเร็ว ปลอดภัย และไร้ความยุ่งยาก เข้าสู่ระบบด้วยความมั่นใจและสัมผัสประสบการณ์การเข้าถึงบัญชีที่ราบรื่น เพราะความปลอดภัยของคุณมีความสำคัญ",
                "วิธีที่ราบรื่นและปลอดภัยในการเข้าถึงบัญชีของคุณ ไม่ว่าคุณจะเข้าสู่ระบบ สมัครสมาชิก หรือกู้คืนรหัสผ่าน เรามั่นใจว่าข้อมูลของคุณจะได้รับการปกป้องในทุกขั้นตอน"
            ],
        ];

        $authPage = new AuthPage();
        $authPage->title = json_encode($templateData['title']);
        $authPage->description = json_encode($templateData['description']);
        $authPage->section = 1;
        $authPage->image = 'upload/images/auth_page.svg';
        $authPage->parent_id = $id;
        $authPage->save();

        $createdTemplates[] = $authPage;

        return $createdTemplates;
    }
}

if (!function_exists('updateAuthPageToThai')) {
    function updateAuthPageToThai()
    {
        $templateData = [
            'title' => [
                "การเข้าถึงที่ปลอดภัย ประสบการณ์ที่ราบรื่น",
                "ประตูสู่ความปลอดภัยดิจิทัลที่คุณไว้วางใจ",
                "เข้าสู่ระบบได้อย่างรวดเร็ว ปลอดภัย และง่ายดาย"
            ],
            'description' => [
                "เข้าถึงบัญชีของคุณได้อย่างปลอดภัยและง่ายดาย ไม่ว่าคุณจะเข้าสู่ระบบ สมัครสมาชิก หรือรีเซ็ตรหัสผ่าน เรามั่นใจว่าจะมอบประสบการณ์ที่ราบรื่นและปลอดภัย ข้อมูลของคุณ ความปลอดภัยของคุณ คือความสำคัญของเรา",
                "การยืนยันตัวตนที่รวดเร็ว ปลอดภัย และไร้ความยุ่งยาก เข้าสู่ระบบด้วยความมั่นใจและสัมผัสประสบการณ์การเข้าถึงบัญชีที่ราบรื่น เพราะความปลอดภัยของคุณมีความสำคัญ",
                "วิธีที่ราบรื่นและปลอดภัยในการเข้าถึงบัญชีของคุณ ไม่ว่าคุณจะเข้าสู่ระบบ สมัครสมาชิก หรือกู้คืนรหัสผ่าน เรามั่นใจว่าข้อมูลของคุณจะได้รับการปกป้องในทุกขั้นตอน"
            ],
        ];

        // อัพเดทข้อมูล auth page ทั้งหมดที่มีอยู่
        $authPages = AuthPage::all();
        foreach ($authPages as $authPage) {
            $authPage->title = json_encode($templateData['title']);
            $authPage->description = json_encode($templateData['description']);
            $authPage->save();
        }

        return true;
    }
}

if (!function_exists('ComplainantPriority')) {
    function ComplainantPriority()
    {
        return ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'];
    }
}

if (!function_exists('ComplainantStatus')) {
    function ComplainantStatus()
    {
        return ['pending' => 'Pending', 'inprogress' => 'InProgress', 'resolved' => 'Resolved', 'closed' => 'Closed'];
    }
}

if (!function_exists('leaveStatus')) {
    function leaveStatus()
    {
        return ['Pending' => 'Pending', 'Approve' => 'Approve', 'Reject' => 'Reject'];
    }
}

if (!function_exists('MinuteToTime')) {
    function MinuteToTime($minutes = 0)
    {
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        $timeReadable = $hours . __(' hr ') . $mins . __(' min');
        return $timeReadable;
    }
}


if (!function_exists('NewPermission')) {
    function NewPermission()
    {
        // Version : 1.27 New Permission (คำถามการตรวจติดตามคุณภาพภายใน — ISO audit checklist)
        // Version : 1.28 New Permission (รายงานผลวัตถุประสงค์ตามแผนงาน — ISO objective / action plan report)
        // Version : 1.29 New Permission (ใบขอดำเนินการเอกสาร DAR — Document Action Request)
        // Version : 1.30 New Permission (รายงานภาษีซื้อ — Purchase VAT / WHT report)
        $permissions = [
            ['name' => 'manage incident', 'guard_name' => 'web', 'roles' => ['client', 'security guard']],
            ['name' => 'show incident', 'guard_name' => 'web', 'roles' => ['client', 'security guard']],
            ['name' => 'manage scheduling', 'guard_name' => 'web', 'roles' => ['client', 'security guard']],
            ['name' => 'show scheduling', 'guard_name' => 'web', 'roles' => ['client', 'security guard']],
            ['name' => 'manage attendance', 'guard_name' => 'web', 'roles' => ['client', 'security guard']],
            ['name' => 'show attendance', 'guard_name' => 'web', 'roles' => ['client', 'security guard']],
            ['name' => 'show attendance missing checkin', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'client']],
            ['name' => 'show attendance late absent report', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'client']],
            ['name' => 'manage spot check', 'guard_name' => 'web', 'roles' => ['owner', 'client']],
            ['name' => 'show spot check', 'guard_name' => 'web', 'roles' => ['owner', 'client', 'security guard']],

            // Patrol work (งานสายตรวจ / ผู้ตรวจการ)
            ['name' => 'manage patrol work', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show patrol work', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create patrol work', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit patrol work', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            
            ['name' => 'manage check-in location', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'check-in at location', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'security guard']],
            ['name' => 'manage leave', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'hr', 'ceo', 'hr(golf)', 'hr(tip)', 'it(hr)', 'security guard', 'Patrol']],
            ['name' => 'manage guard', 'guard_name' => 'web', 'roles' => ['client']],
            ['name' => 'show guard', 'guard_name' => 'web', 'roles' => ['client']],
            ['name' => 'manage twilio settings', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'manage payment settings', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'manage general settings page', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'manage contract template', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'create contract template', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'edit contract template', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'show contract template', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'delete contract template', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'manage assessment form', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'create assessment form', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'edit assessment form', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'delete assessment form', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'manage satisfaction assessment form', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'create satisfaction assessment form', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'edit satisfaction assessment form', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'delete satisfaction assessment form', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'manage satisfaction assessment', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'create satisfaction assessment', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'edit satisfaction assessment', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'delete satisfaction assessment', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'manage performance assessment', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create performance assessment', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit performance assessment', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete performance assessment', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage contract', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'create contract', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'edit contract', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'show contract', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'delete contract', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'manage employee contract', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'manage security employment contract', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create security employment contract', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit security employment contract', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show security employment contract', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'Marketing', 'Operations', 'CEO']],
            ['name' => 'delete security employment contract', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Marketing Workflow & v24 Cross-Department Permissions
            ['name' => 'manage marketing dashboard', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'CEO', 'super admin']],
            ['name' => 'manage marketing workspace', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'CEO', 'super admin']],
            ['name' => 'manage new site handoff', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'Operations', 'super admin']],
            ['name' => 'manage role handover', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'manage minimum wage rate', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'manage op site survey', 'guard_name' => 'web', 'roles' => ['owner', 'Operations', 'super admin']],
            ['name' => 'manage patrol site survey', 'guard_name' => 'web', 'roles' => ['owner', 'Patrol', 'Operations', 'super admin']],
            ['name' => 'review quotation as marketing manager', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing Manager', 'super admin']],
            ['name' => 'review security employment contract as marketing manager', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing Manager', 'super admin']],
            ['name' => 'approve quotation', 'guard_name' => 'web', 'roles' => ['owner', 'CEO', 'super admin']],
            ['name' => 'approve security employment contract', 'guard_name' => 'web', 'roles' => ['owner', 'CEO', 'super admin']],
            ['name' => 'manage lead pipeline', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'view billing status', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'Finance', 'super admin']],
            ['name' => 'export marketing report', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'CEO', 'super admin']],
            ['name' => 'manage document template', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'revise marketing document', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'void marketing document', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'manage contract addendum', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'renew security contract', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'show site survey info', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'Marketing', 'Operations', 'Patrol']],
            ['name' => 'manage employment confirmation', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create employment confirmation', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit employment confirmation', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete employment confirmation', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage asset handover', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create asset handover', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit asset handover', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete asset handover', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage audit checklist', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create audit checklist', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit audit checklist', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete audit checklist', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage audit checklist question', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create audit checklist question', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit audit checklist question', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete audit checklist question', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage objective report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create objective report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit objective report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete objective report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage document request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create document request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit document request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete document request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage purchase tax report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create purchase tax report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit purchase tax report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete purchase tax report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create employee contract', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'edit employee contract', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'show employee contract', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'delete employee contract', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'manage complainant', 'guard_name' => 'web', 'roles' => ['owner', 'client', 'security guard']],
            ['name' => 'create complainant', 'guard_name' => 'web', 'roles' => ['owner', 'client', 'security guard']],
            ['name' => 'edit complainant', 'guard_name' => 'web', 'roles' => ['owner', 'client', 'security guard']],
            ['name' => 'show complainant', 'guard_name' => 'web', 'roles' => ['owner', 'client', 'security guard']],
            ['name' => 'delete complainant', 'guard_name' => 'web', 'roles' => ['owner', 'client', 'security guard']],
            ['name' => 'create complainant attachment', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'delete complainant attachment', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'leave approve', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'create leave', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'hr', 'ceo', 'hr(golf)', 'hr(tip)', 'it(hr)', 'security guard', 'Patrol']],
            ['name' => 'edit leave', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'hr', 'ceo', 'hr(golf)', 'hr(tip)', 'it(hr)', 'security guard', 'Patrol']],
            ['name' => 'delete leave', 'guard_name' => 'web', 'roles' => ['owner', 'security guard']],
            ['name' => 'manage payroll', 'guard_name' => 'web', 'roles' => ['owner', 'security guard']],
            ['name' => 'genarate payroll', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'edit payroll', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'delete payroll', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'show payroll', 'guard_name' => 'web', 'roles' => ['owner', 'security guard']],
            ['name' => 'manage payroll documents', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage withdraw money', 'guard_name' => 'web', 'roles' => ['owner', 'security guard']],
            ['name' => 'create withdraw money', 'guard_name' => 'web', 'roles' => ['owner', 'security guard']],
            ['name' => 'approve withdraw money', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage reserve money', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create reserve money', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit reserve money', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete reserve money', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'approve reserve money', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show reserve money', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage invoice', 'guard_name' => 'web', 'roles' => ['owner', 'client']],
            ['name' => 'create invoice', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'edit invoice', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'delete invoice', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'show invoice', 'guard_name' => 'web', 'roles' => ['owner', 'client']],

            // Invoice New (invoice-new) Permissions
            ['name' => 'manage invoice-new', 'guard_name' => 'web', 'roles' => ['owner', 'client']],
            ['name' => 'create invoice-new', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'edit invoice-new', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'delete invoice-new', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'show invoice-new', 'guard_name' => 'web', 'roles' => ['owner', 'client']],
            ['name' => 'report invoice-new', 'guard_name' => 'web', 'roles' => ['owner', 'client']],
            ['name' => 'profit loss report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            // Receipt Permissions
            ['name' => 'manage receipt', 'guard_name' => 'web', 'roles' => ['owner', 'client']],
            ['name' => 'create receipt', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'edit receipt', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'delete receipt', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'show receipt', 'guard_name' => 'web', 'roles' => ['owner', 'client']],

            // Credit note / Tax invoice (ใบลดหนี้ / ใบกำกับภาษี)
            ['name' => 'manage credit note tax invoice', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create credit note tax invoice', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit credit note tax invoice', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete credit note tax invoice', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show credit note tax invoice', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Accept The Debt (หนังสือยอมรับสภาพหนี้) Permissions
            ['name' => 'manage accept the debt', 'guard_name' => 'web', 'roles' => ['owner', 'client']],
            ['name' => 'create accept the debt', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'edit accept the debt', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'delete accept the debt', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'show accept the debt', 'guard_name' => 'web', 'roles' => ['owner', 'client']],

            ['name' => 'invoice payment', 'guard_name' => 'web', 'roles' => ['owner', 'client']],
            ['name' => 'delete invoice payment', 'guard_name' => 'web', 'roles' => ['owner']],

            // Quotation Permissions
            ['name' => 'manage quotation', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'create quotation', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'edit quotation', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'show quotation', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'delete quotation', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],

            // Job Application Permissions
            ['name' => 'manage job application', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'hr', 'ceo', 'hr(golf)', 'hr (golf)', 'hr(tip)', 'hr (tip)', 'it(hr)', 'it (hr)']],
            ['name' => 'create job application', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'hr', 'ceo', 'hr(golf)', 'hr (golf)', 'hr(tip)', 'hr (tip)', 'it(hr)', 'it (hr)']],
            ['name' => 'edit job application', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'hr', 'ceo', 'hr(golf)', 'hr (golf)', 'hr(tip)', 'hr (tip)', 'it(hr)', 'it (hr)']],
            ['name' => 'show job application', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'hr', 'ceo', 'hr(golf)', 'hr (golf)', 'hr(tip)', 'hr (tip)', 'it(hr)', 'it (hr)']],
            ['name' => 'delete job application', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'hr', 'ceo', 'hr(golf)', 'hr (golf)', 'hr(tip)', 'hr (tip)', 'it(hr)', 'it (hr)']],

            // Stock Permissions
            ['name' => 'manage stock', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create stock', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit stock', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete stock', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'view stock cost price', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'count stock', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'verify stock count', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'allow negative stock', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Stock Category Permissions
            ['name' => 'manage stock category', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create stock category', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit stock category', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete stock category', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Warehouse Permissions
            ['name' => 'manage warehouse', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create warehouse', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit warehouse', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete warehouse', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Stock Movement Permissions
            ['name' => 'manage stock movement', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create stock movement', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Stock Requisition Permissions
            ['name' => 'manage stock requisition', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create stock requisition', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit stock requisition', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete stock requisition', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'approve stock requisition', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'executive approve stock requisition', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'disburse stock requisition', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Purchase Request Permissions
            ['name' => 'manage purchase request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create purchase request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit purchase request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete purchase request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'approve purchase request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Purchase Order Permissions
            ['name' => 'manage purchase order', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create purchase order', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit purchase order', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete purchase order', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'approve purchase order', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'executive approve purchase order', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'approve emergency purchase order', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'verify 3way match', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'approve uniform buyback', 'guard_name' => 'web', 'roles' => []],

            // Goods Receipt Permissions
            ['name' => 'manage goods receipt', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create goods receipt', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit goods receipt', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete goods receipt', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Asset Inspection Permissions
            ['name' => 'manage asset inspection', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create asset inspection', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit asset inspection', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete asset inspection', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Document registration (ทะเบียนรายชื่อเอกสาร) Permissions
            ['name' => 'manage document registration', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create document registration', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit document registration', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete document registration', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Risk assessment register (ทะเบียนรายการความเสี่ยง)
            ['name' => 'manage risk assessment register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create risk assessment register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit risk assessment register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete risk assessment register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Employee performance form (ใบประเมินผลการทดลองงานของพนักงาน)
            ['name' => 'manage employee performance form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create employee performance form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit employee performance form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete employee performance form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Personnel development plan (แผนการพัฒนาบุคลากร)
            ['name' => 'manage personnel development plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create personnel development plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit personnel development plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete personnel development plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Customer satisfaction form (แบบประเมินความพึงพอใจของลูกค้า) — คนละชุดกับ satisfaction assessment / satisfaction assessment form
            ['name' => 'manage customer satisfaction form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create customer satisfaction form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit customer satisfaction form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete customer satisfaction form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Site survey info (ข้อมูลเบื้องต้นในการสำรวจสถานที่)
            ['name' => 'manage site survey info', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create site survey info', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit site survey info', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete site survey info', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Personnel verification — คำร้องขอตรวจสอบประวัติอาชญากรรม (ข้อมูลข่าวสารส่วนบุคคล)
            ['name' => 'manage personnel verification', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create personnel verification', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit personnel verification', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete personnel verification', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Disciplinary action — หนังสือเตือน / หนังสือกล่าวโทษ
            ['name' => 'manage disciplinary action', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create disciplinary action', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit disciplinary action', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete disciplinary action', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            ['name' => 'manage register of purpose', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create register of purpose', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit register of purpose', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete register of purpose', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Unit asset register (สมุดควบคุมทรัพย์สินหน่วยงาน)
            ['name' => 'manage unit asset register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create unit asset register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit unit asset register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete unit asset register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Permanent employee register (ทะเบียนรายชื่อพนักงานประจำ)
            ['name' => 'manage permanent employee register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create permanent employee register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit permanent employee register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete permanent employee register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Knowledge register (ทะเบียนรายการความรู้) — ชื่อคนละชุดกับ permanent employee register เพื่อไม่ให้ซ้ำกับ permission:sync / จัดกลุ่มใน Role
            ['name' => 'manage knowledge register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create knowledge register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit knowledge register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete knowledge register', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Day off (วันหยุดรายคน — กำหนดวันหยุดต่อพนักงาน/เจ้าหน้าที่)
            ['name' => 'manage day off', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create day off', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit day off', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete day off', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Calibration history (รายการประวัติการสอบเทียบ)
            ['name' => 'manage calibration history', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create calibration history', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit calibration history', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete calibration history', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Job Description Permissions
            ['name' => 'manage job description', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create job description', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit job description', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete job description', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Resignation form Permissions
            ['name' => 'manage resignation form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create resignation form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit resignation form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete resignation form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Referral form (ใบส่งตัวพนักงาน)
            ['name' => 'manage referral form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create referral form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit referral form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete referral form', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // External training request (ขออนุมัติอบรมภายนอก)
            ['name' => 'manage external training request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create external training request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit external training request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete external training request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Central vehicle request (ใบขออนุญาตใช้รถส่วนกลาง)
            ['name' => 'manage central vehicle request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create central vehicle request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit central vehicle request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete central vehicle request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Vendor selection (แบบฟอร์มคัดเลือกผู้ให้บริการจากภายนอกรายใหม่)
            ['name' => 'manage vendor selection', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create vendor selection', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit vendor selection', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete vendor selection', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Vendor evaluation record (บันทึกการประเมินผู้ขาย/ผู้รับจ้าง)
            ['name' => 'manage vendor evaluation record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create vendor evaluation record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit vendor evaluation record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete vendor evaluation record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Employer Meeting Report Permissions
            ['name' => 'manage employer meeting report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create employer meeting report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit employer meeting report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete employer meeting report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Guard Inspection Report (ใบรายงานการตรวจ) Permissions
            ['name' => 'manage guard inspection report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create guard inspection report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit guard inspection report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete guard inspection report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Safect / Uniform and equipment inspection report (รายงานการตรวจสอบเครื่องแบบและอุปกรณ์)
            ['name' => 'manage safect stock report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create safect stock report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit safect stock report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete safect stock report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Patrol operation plan (แผนการปฏิบัติงานสายตรวจ)
            ['name' => 'manage patrol operation plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create patrol operation plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit patrol operation plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete patrol operation plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Patrol operation record (บันทึกจากการเยี่ยมไซต์ check-in/out)
            ['name' => 'manage patrol operation record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create patrol operation record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit patrol operation record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete patrol operation record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Asset Incident Report (รายงานแจ้งเหตุทรัพย์สิน) Permissions
            ['name' => 'manage asset incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create asset incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit asset incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete asset incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Daily Incident Report Permissions
            ['name' => 'manage daily incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create daily incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit daily incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete daily incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Third Party Record Permissions
            ['name' => 'manage third party record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create third party record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit third party record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete third party record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Measure Risk Level Permissions
            ['name' => 'manage measure risk level', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create measure risk level', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit measure risk level', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete measure risk level', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // ภงด.3 Permissions
            ['name' => 'manage pnd3', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // ประกันสังคม Permissions
            ['name' => 'manage social security', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            ['name' => 'manage client user assignment', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create client user assignment', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit client user assignment', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete client user assignment', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show client user assignment', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage user time attendance', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create user time attendance', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit user time attendance', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete user time attendance', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show user time attendance', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // User payroll (บัญชีเงินเดือนผู้ใช้)
            ['name' => 'manage user payroll', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'generate user payroll', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show user payroll', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit user payroll', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete user payroll', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Parameter zone (กำหนดโซน)
            ['name' => 'manage parameter zone', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create parameter zone', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit parameter zone', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete parameter zone', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Training (LMS / ระบบอบรม)
            ['name' => 'create training', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'edit training', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'show training', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
            ['name' => 'delete training', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],

            // Abnormal incident report (แบบบันทึกรายงานเหตุการณ์ผิดปกติ)
            ['name' => 'manage abnormal incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create abnormal incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit abnormal incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show abnormal incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete abnormal incident report', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Personnel request (ใบแจ้งขออัตรากำลังคน)
            ['name' => 'manage personnel request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create personnel request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit personnel request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show personnel request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete personnel request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Website quote requests (ลูกค้าขอใบเสนอราคาจากเว็บ)
            ['name' => 'manage website quote request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create website quote request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit website quote request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show website quote request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete website quote request', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Marketing Workflow (Wave 0)
            ['name' => 'manage marketing dashboard', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'manage marketing workspace', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'CEO', 'super admin']],
            ['name' => 'manage new site handoff', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'Operations', 'super admin']],
            ['name' => 'manage role handover', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'manage minimum wage rate', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'manage op site survey', 'guard_name' => 'web', 'roles' => ['owner', 'Operations', 'super admin']],
            ['name' => 'manage patrol site survey', 'guard_name' => 'web', 'roles' => ['owner', 'Patrol', 'Operations', 'super admin']],
            ['name' => 'review quotation as marketing manager', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing Manager', 'super admin']],
            ['name' => 'review security employment contract as marketing manager', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing Manager', 'super admin']],
            ['name' => 'approve quotation', 'guard_name' => 'web', 'roles' => ['owner', 'CEO', 'super admin']],
            ['name' => 'approve security employment contract', 'guard_name' => 'web', 'roles' => ['owner', 'CEO', 'super admin']],
            ['name' => 'manage contract addendum', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'renew security contract', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'revise marketing document', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'void marketing document', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'manage lead pipeline', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'view billing status', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'export marketing report', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'manage document template', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'show security employment contract', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],
            ['name' => 'show site survey info', 'guard_name' => 'web', 'roles' => ['owner', 'Marketing', 'super admin']],

            // List of event participants (รายชื่อผู้เข้าร่วมกิจกรรม)
            ['name' => 'manage list of event participants', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create list of event participants', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit list of event participants', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete list of event participants', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // List of internal auditors (รายชื่อผู้ตรวจติดตามภายใน)
            ['name' => 'manage list of internal auditors', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create list of internal auditors', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit list of internal auditors', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete list of internal auditors', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Corrective Action Request log (ทะเบียนใบคำขอปฏิบัติการแก้ไข / CAR)
            ['name' => 'manage corrective action request log', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create corrective action request log', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit corrective action request log', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete corrective action request log', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Corrective Action Request CAR document (ใบคำขอปฏิบัติการแก้ไข — แบบฟอร์มเอกสาร ไม่ใช่ทะเบียน)
            ['name' => 'manage corrective action request document', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create corrective action request document', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit corrective action request document', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete corrective action request document', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Feedback record (บันทึกรับข้อมูลย้อนกลับ)
            ['name' => 'manage feedback record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create feedback record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit feedback record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete feedback record', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Management plan document (แผนการบริหารงาน / ACTION PLAN)
            ['name' => 'manage management plan document', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create management plan document', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit management plan document', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete management plan document', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Internal audit plan (แผนการตรวจติดตามภายใน — แบบฟอร์มแผน)
            ['name' => 'manage internal audit plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create internal audit plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit internal audit plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete internal audit plan', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Internal audit schedule (กำหนดการตรวจติดตามภายใน)
            ['name' => 'manage internal audit schedule', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create internal audit schedule', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit internal audit schedule', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete internal audit schedule', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Basic customer information (ข้อมูลลูกค้าเบื้องต้น)
            ['name' => 'manage basic customer information', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create basic customer information', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit basic customer information', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete basic customer information', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Employee working summary (สรุปแรงทำงานพนักงาน — รายงาน)
            ['name' => 'manage employee working summary', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],

            // Document print settings (ตั้งค่าเอกสาร — หัวกระดาษ / ฟอนต์)
            ['name' => 'manage document settings', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
        ];

        if (!empty($permissions)) {
            foreach ($permissions as $permData) {
                Permission::firstOrCreate([
                    'name' => $permData['name'],
                    'guard_name' => $permData['guard_name']
                ]);
            }

            $permissionsByRole = [];

            foreach ($permissions as $permData) {
                foreach ($permData['roles'] as $roleName) {
                    $permissionsByRole[$roleName][] = $permData['name'];
                }
            }

            foreach ($permissionsByRole as $roleName => $permNames) {
                $roles = Role::where('name', $roleName)->get();

                foreach ($roles as $role) {
                    $role->givePermissionTo($permNames);
                }
            }
        }

        // Version : 1.4 Remove Permission
        $removePermissions = [
            ['name' => 'create note', 'guard_name' => 'web', 'roles' => ['manager']],
            ['name' => 'edit note', 'guard_name' => 'web', 'roles' => ['manager']],
            ['name' => 'delete note', 'guard_name' => 'web', 'roles' => ['manager']],
            ['name' => 'show note', 'guard_name' => 'web', 'roles' => ['manager']],
            ['name' => 'manage contract clause settings', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'manage contract settings', 'guard_name' => 'web', 'roles' => ['owner', 'super admin']],
            ['name' => 'manage contract user', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'create contract user', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'edit contract user', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'show contract user', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'delete contract user', 'guard_name' => 'web', 'roles' => ['owner']],
            ['name' => 'manage training', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'super admin']],
        ];

        $deletePermissions = ['manage contract clause settings', 'manage contract settings', 'manage contract user', 'create contract user', 'edit contract user', 'show contract user', 'delete contract user', 'manage training'];

        foreach ($removePermissions as $permData) {
            $permission = Permission::where('name', $permData['name'])
                ->where('guard_name', $permData['guard_name'])
                ->first();

            if ($permission) {
                foreach ($permData['roles'] as $roleName) {
                    $roles = Role::where('name', $roleName)->get();
                    foreach ($roles as $role) {
                        $role->revokePermissionTo($permission);
                    }
                }
            }
        }

        foreach ($deletePermissions as $permName) {
            Permission::where('name', $permName)->where('guard_name', 'web')->delete();
        }

        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        defaultSMSTemplate();
        return true;
    }
}

if (!function_exists('bahtText')) {
    /**
     * แปลงจำนวนเงินเป็นตัวอักษรภาษาไทย (บาท)
     *
     * @param float|int $number
     * @param bool $includeSatang
     * @return string
     */
    function bahtText($number, $includeSatang = false)
    {
        if (!is_numeric($number)) {
            return '';
        }
        // ปัดเป็น 2 ตำแหน่งก่อน ให้ตัวหนังสือตรงกับตัวเลขที่แสดง
        $number = round((float) $number, 2);
        $baht = (int) floor($number);
        $satang = (int) round(($number - $baht) * 100);

        $thaiNum = ['', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
        $thaiUnit = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน'];

        $convertSection = function ($n) use ($thaiNum, $thaiUnit) {
            if ($n == 0) {
                return '';
            }
            $s = '';
            $str = str_pad((string) $n, 6, '0', STR_PAD_LEFT);
            for ($i = 0; $i < 6; $i++) {
                $d = (int) $str[$i];
                if ($d == 0) {
                    continue;
                }
                $u = $thaiUnit[5 - $i];
                if ($d == 1 && $u == 'สิบ') {
                    $s .= 'สิบ';
                } elseif ($d == 2 && $u == 'สิบ') {
                    $s .= 'ยี่สิบ';
                } elseif ($d == 1 && $i == 5 && strlen($str) > 1 && (int) substr($str, 0, 5) > 0) {
                    $s .= 'เอ็ด';
                } else {
                    $s .= $thaiNum[$d] . $u;
                }
            }
            return $s;
        };

        $result = '';
        if ($baht >= 1000000) {
            $m = (int) floor($baht / 1000000);
            $result .= $convertSection($m) . 'ล้าน';
            $baht = $baht % 1000000;
        }
        if ($baht > 0) {
            $result .= $convertSection($baht);
        }
        if ($result === '') {
            $result = 'ศูนย์';
        }
        $result .= 'บาท';
        if ($includeSatang && $satang > 0) {
            $result .= $convertSection($satang) . 'สตางค์';
        } else {
            $result .= 'ถ้วน';
        }
        return $result;
    }
}

if (! function_exists('nextNumericSequenceValue')) {
    /**
     * จองเลข running แบบ atomic (TOR SYS-01/MK-06): SELECT MAX(...) FOR UPDATE
     * ภายใน transaction + retry กัน deadlock — ใช้แทน count()+1 / latest()+1
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     */
    function nextNumericSequenceValue(string $modelClass, string $column, int $parentId): int
    {
        return \DB::transaction(function () use ($modelClass, $column, $parentId) {
            $max = $modelClass::where('parent_id', $parentId)
                ->whereNotNull($column)
                ->lockForUpdate()
                ->max($column);

            return ((int) $max) + 1;
        }, 3);
    }
}

if (!function_exists('btDate')) {
    /**
     * แสดงวันที่แบบ พ.ศ. (TOR SYS-20) — รับ string|DateTime|null แปลงปี +543 แล้ว format
     * ใช้ใน view แทน ->format('d/m/Y') เพื่อให้จอ list/report ตรงกันทั้งระบบ
     */
    function btDate($date = null, string $format = 'd/m/Y'): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        try {
            $carbon = $date instanceof DateTimeInterface ? Carbon::instance($date) : Carbon::parse($date);

            // แทนเฉพาะตัวเลขปี ไม่เลื่อนวันที่ เพราะ 29 ก.พ. + 543 ปีไม่มีอยู่จริงและจะกลายเป็น 1 มี.ค.
            $year = $carbon->year + 543;

            return $carbon->format(strtr($format, ['Y' => (string) $year, 'y' => substr((string) $year, -2)]));
        } catch (\Throwable $e) {
            if ($date instanceof DateTimeInterface) {
                return $date->format($format);
            }

            // object ที่ไม่ใช่ชนิดวันที่ (เช่น Optional wrapper จาก optional()) — คืนค่าว่างเหมือนพฤติกรรมเดิม
            if (is_object($date)) {
                return method_exists($date, '__toString') ? (string) $date : '';
            }

            return (string) $date;
        }
    }
}

if (!function_exists('decryptIdOr404')) {
    /** เลขรายการที่เข้ารหัสใน URL ถ้าอ่านไม่ได้ให้เป็นไม่พบหน้า แทน error 500 */
    function decryptIdOr404($value): int
    {
        try {
            return (int) decrypt($value);
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            abort(404);
        }
    }
}

if (!function_exists('fileMaxKb')) {
    /**
     * TOR SYS-12: เพดานขนาดไฟล์ KB รวมศูนย์ — ยึด min(config, php ini) กันตั้ง config เกิน limit ของ php
     * $kind: upload|document|image
     */
    function fileMaxKb(string $kind = 'document'): int
     {
        $map = [
            'upload' => 'max_upload_kb',
            'document' => 'max_document_kb',
            'image' => 'max_image_kb',
            'large' => 'max_large_kb',
        ];
        $kb = (int) config('uploads.' . ($map[$kind] ?? 'max_document_kb'), 10240);

        $ini = strtolower(trim((string) ini_get('upload_max_filesize')));
        if ($ini !== '') {
            $unit = substr($ini, -1);
            $num = (int) $ini;
            $iniKb = match ($unit) {
                'g', 'G' => $num * 1024 * 1024,
                'm', 'M' => $num * 1024,
                'k', 'K' => $num,
                default => $num, // bytes
            };
            if ($iniKb > 0) {
                $kb = min($kb, $iniKb);
            }
        }

        return max(64, $kb);
    }
}

if (!function_exists('signedDownloadUrl')) {
    /**
     * TOR SYS-12: ลิงก์ดาวน์โหลดไฟล์อ่อนไหวแบบ signed URL อายุสั้น (default ตาม config uploads.signed_url_minutes)
     * ฝั่ง route ต้องมี middleware 'signed' — ดู web.php / marketing_client.php / marketing_templates.php
     */
    function signedDownloadUrl(string $routeName, $parameters = [], ?int $minutes = null): string
    {
        $minutes = $minutes ?? max(1, (int) config('uploads.signed_url_minutes', 15));

        return \Illuminate\Support\Facades\URL::temporarySignedRoute(
            $routeName,
            \Illuminate\Support\Carbon::now()->addMinutes($minutes),
            $parameters
        );
    }
}

if (! function_exists('applyListSearchSort')) {
    /**
     * TOR SYS-06: ค้นหา/เรียงลำดับ server-side สำหรับตารางรายการ (ใช้กับ paginate เดิม)
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     * @param  array<string|int, mixed>  $searchable  คอลัมน์ => true หรือ callable($q,$term) สำหรับ whereHas/พิเศษ
     * @param  array<int|string, string|\Closure>  $sortable  คอลัมน์ที่อนุญาตใน ?sort= หรือ ชื่อ => fn($q, $dir) สำหรับค่าที่คำนวณ ไม่มีคอลัมน์จริง
     * @return mixed
     */
    function applyListSearchSort($query, $request, array $searchable, array $sortable, ?string $defaultSort = null, string $defaultDir = 'desc')
    {
        $term = trim((string) $request->input('search', ''));
        if ($term !== '' && $searchable) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
            $query->where(function ($q) use ($searchable, $like, $term) {
                foreach ($searchable as $col => $handler) {
                    if (is_callable($handler)) {
                        $handler($q, $term);
                    } else {
                        $q->orWhere($col, 'like', $like);
                    }
                }
            });
        }

        $sort = (string) $request->input('sort', '');
        $dir = strtolower((string) $request->input('dir', '')) === 'asc' ? 'asc' : 'desc';

        if (($sortable[$sort] ?? null) instanceof \Closure) {
            $sortable[$sort]($query, $dir);
        } elseif ($sort !== '' && in_array($sort, $sortable, true)) {
            $query->orderBy($sort, $dir);
        } elseif ($defaultSort !== null) {
            $query->orderBy($defaultSort, $defaultDir === 'asc' ? 'asc' : 'desc');
        }

        return $query;
    }
}
