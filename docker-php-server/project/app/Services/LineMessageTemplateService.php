<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\GuardType;
use App\Models\JobApplication;
use App\Models\Leave;
use App\Models\Scheduling;
use App\Models\UserDayOffEntry;
use App\Services\LeaveApplicantService;
use Carbon\Carbon;

class LineMessageTemplateService
{
    /** สีธีม default ตรงกับ uikit.css (--pc-sidebar-active-color) */
    private const THEME_ACCENT_DEFAULT = '#6610f2';

    /** สีข้อความหัวข้อ ตรงกับ --pc-heading-color */
    private const THEME_HEADING = '#343a40';

    /** สีข้อความรอง ตรงกับ --pc-sidebar-color */
    private const THEME_MUTED = '#616161';

    /**
     * ดึงสี accent จากตั้งค่าธีม (custom_color_code หรือ default)
     */
    private function getThemeAccentColor(): string
    {
        $colorType = getSettingsValByName('color_type');
        $customCode = getSettingsValByName('custom_color_code');
        if ($colorType === 'custom' && $customCode !== '' && $customCode !== null) {
            $hex = preg_replace('/^#/', '', trim($customCode));
            if (preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
                return '#' . $hex;
            }
        }
        return self::THEME_ACCENT_DEFAULT;
    }

    /**
     * Generate Flex Message (card) for new job application with button to view details
     * ธีมสีตรงกับหน้าอื่น (uikit / Theme Settings)
     *
     * @param JobApplication $application
     * @return array Flex message object for Line Messaging API
     */
    public function getNewJobApplicationMessage(JobApplication $application): array
    {
        $date = Carbon::parse($application->application_date)->format('d/m/Y');
        $positionLabel = $this->getPositionLabel($application);
        $path = route('job-application.show', ['job_application' => $application->id], false);
        $baseUrl = rtrim('http://43.229.150.213:8001', '/');
        $detailUrl = $baseUrl . '/' . ltrim($path, '/');

        $altText = '📝 มีผู้สมัครงานใหม่! ' . $application->application_number . ' - ' . $application->applicant_name;

        $accentColor = $this->getThemeAccentColor();

        return [
            'type' => 'flex',
            'altText' => $altText,
            'contents' => [
                'type' => 'bubble',
                'size' => 'mega',
                'header' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => '📝 มีผู้สมัครงานใหม่',
                            'weight' => 'bold',
                            'size' => 'lg',
                            'color' => '#ffffff',
                        ],
                    ],
                    'backgroundColor' => $accentColor,
                    'paddingAll' => '15px',
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'เลขที่ใบสมัคร', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $application->application_number, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                            ],
                            'margin' => '4px',
                        ],
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'ชื่อผู้สมัคร', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $application->applicant_name ?? '-', 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                            ],
                            'margin' => '4px',
                        ],
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'ตำแหน่ง', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $positionLabel, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                            ],
                            'margin' => '4px',
                        ],
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'วันที่สมัคร', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $date, 'size' => 'sm', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                            ],
                            'margin' => '4px',
                        ],
                    ],
                    'paddingAll' => '15px',
                    'backgroundColor' => '#ffffff',
                ],
                'footer' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'button',
                            'action' => [
                                'type' => 'uri',
                                'label' => 'ดูรายละเอียด',
                                'uri' => $detailUrl,
                            ],
                            'style' => 'primary',
                            'color' => $accentColor,
                        ],
                    ],
                    'paddingAll' => '12px',
                ],
            ],
        ];
    }

    /**
     * Get position display label (GuardType name or raw value)
     */
    private function getPositionLabel(JobApplication $application): string
    {
        if ($application->position === null || $application->position === '') {
            return '-';
        }
        $guardType = GuardType::where('parent_id', $application->parent_id)
            ->where('id', $application->position)
            ->first();
        return $guardType ? $guardType->name : (string) $application->position;
    }

    /**
     * Flex message for attendance check-in reminder จาก attendance (security guard)
     *
     * @param Attendance $attendance
     * @return array Flex message for Line Messaging API
     */
    public function getAttendanceReminderMessage(Attendance $attendance): array
    {
        $date = Carbon::parse($attendance->date)->format('d/m/Y');
        $startTime = $attendance->start_time ? Carbon::parse($attendance->start_time)->format('H:i') : '-';
        $locationName = $this->getLocationNameFromRelation($attendance->locationes);

        $accentColor = $this->getThemeAccentColor();
        $altText = '⏰ แจ้งเตือนการลงเวลา - ' . $date . ' ' . $startTime . ' ที่ ' . $locationName;

        return $this->buildReminderFlex($date, $startTime, '-', $locationName, $accentColor, $altText);
    }

    /**
     * Flex message สำหรับแจ้งเตือนการลงเวลาจาก scheduling (security guard)
     *
     * @param Scheduling $scheduling
     * @param string $fromTime เวลาเริ่ม (H:i)
     * @param string $toTime เวลาสิ้นสุด (H:i)
     * @return array Flex message for Line Messaging API
     */
    public function getSchedulingReminderMessage(Scheduling $scheduling, string $fromTime, string $toTime): array
    {
        $date = Carbon::now('Asia/Bangkok')->format('d/m/Y');
        $locationName = $this->getLocationNameFromRelation($scheduling->locationes);
        $accentColor = $this->getThemeAccentColor();
        $altText = '⏰ แจ้งเตือนการลงเวลา - ' . $date . ' ' . $fromTime . ' ที่ ' . $locationName;

        return $this->buildReminderFlex($date, $fromTime, $toTime, $locationName, $accentColor, $altText);
    }

    private function getLocationNameFromRelation($locationes): string
    {
        if (!$locationes) {
            return '-';
        }
        if (!empty($locationes->location)) {
            return $locationes->location;
        }
        return !empty($locationes->site_name) ? $locationes->site_name : '-';
    }

    /**
     * @return array{unit_name: string, site_name: string}
     */
    private function resolveLeaveWorksite(Leave $leave): array
    {
        if ($leave->guard_id && $leave->parent_id) {
            return app(LeaveApplicantService::class)->resolveApplicantWorksite(
                (int) $leave->parent_id,
                (int) $leave->guard_id,
                $leave,
            );
        }

        $dept = trim((string) ($leave->department ?? ''));

        return [
            'unit_name' => $dept !== '' ? $dept : '-',
            'site_name' => '-',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function flexLabelValueBox(string $label, string $value): array
    {
        return [
            'type' => 'box',
            'layout' => 'vertical',
            'contents' => [
                ['type' => 'text', 'text' => $label, 'size' => 'xs', 'color' => self::THEME_MUTED],
                ['type' => 'text', 'text' => $value, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px', 'wrap' => true],
            ],
            'margin' => '4px',
        ];
    }

    /**
     * Flex message สำหรับแจ้งเตือนคำขอลาใหม่ (ส่งถึง manager / owner)
     */
    public function getLeaveRequestMessage(Leave $leave, string $guardName): array
    {
        $leaveTypeMap = ['personal' => 'ลากิจ', 'emergency_personal' => 'ลากิจฉุกเฉิน', 'sick' => 'ลาป่วย', 'vacation' => 'ลาพักร้อน'];
        $typeLabel = $leaveTypeMap[$leave->leave_type] ?? $leave->leave_type;
        $worksite = $this->resolveLeaveWorksite($leave);
        $unitLabel = $worksite['unit_name'];
        $siteLabel = $worksite['site_name'];

        $isHourly = ($leave->leave_unit ?? 'day') === 'hour';
        if ($isHourly && $leave->hourly_leave_date) {
            $dateStr = Carbon::parse($leave->hourly_leave_date)->format('d/m/Y');
            $fromTime = $leave->hourly_from_time ? substr((string) $leave->hourly_from_time, 0, 5) : '';
            $toTime = $leave->hourly_to_time ? substr((string) $leave->hourly_to_time, 0, 5) : '';
            $hours = $leave->hourly_hours ? number_format((float) $leave->hourly_hours, 1) : '';
            $durationText = $dateStr . ($fromTime && $toTime ? ' ' . $fromTime . '-' . $toTime : '') . ($hours !== '' ? ' (' . $hours . ' ชม.)' : '');
        } else {
            $startDate = Carbon::parse($leave->start_date)->format('d/m/Y');
            $endDate = Carbon::parse($leave->end_date)->format('d/m/Y');
            $days = Carbon::parse($leave->start_date)->diffInDays(Carbon::parse($leave->end_date)) + 1;
            $durationText = $startDate . ' - ' . $endDate . ' (' . $days . ' วัน)';
        }

        $accentColor = '#FF6D00';
        $altText = '📋 คำขอลาใหม่ - ' . $guardName;
        if ($unitLabel !== '-') {
            $altText .= ' [' . $unitLabel . ']';
        }
        if ($siteLabel !== '-') {
            $altText .= ' ไซต์:' . $siteLabel;
        }
        $altText .= ' (' . $typeLabel . ') ' . $durationText;

        return [
            'type' => 'flex',
            'altText' => $altText,
            'contents' => [
                'type' => 'bubble',
                'size' => 'mega',
                'header' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => '📋 คำขอลาใหม่',
                            'weight' => 'bold',
                            'size' => 'lg',
                            'color' => '#ffffff',
                        ],
                    ],
                    'backgroundColor' => $accentColor,
                    'paddingAll' => '15px',
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'พนักงาน', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $guardName, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                            ],
                            'margin' => '4px',
                        ],
                        $this->flexLabelValueBox('หน่วยงาน', $unitLabel),
                        $this->flexLabelValueBox('ไซต์', $siteLabel),
                        $this->flexLabelValueBox('ประเภทการลา', $typeLabel),
                        $this->flexLabelValueBox($isHourly ? 'ช่วงวันและเวลาลา' : 'ช่วงวันที่ลา', $durationText),
                        $this->flexLabelValueBox('เหตุผล', $leave->reason ?? '-'),
                    ],
                    'paddingAll' => '15px',
                    'backgroundColor' => '#ffffff',
                ],
            ],
        ];
    }

    /**
     * Flex — แจ้งหรือแก้ไขวันหยุดจากแอป (OA หลัก — users ใน config/main_oa_line_notice_user_types)
     */
    public function getDayOffNotifyMessage(UserDayOffEntry $entry, string $assigneeName, bool $isUpdate): array
    {
        $accentColor = '#2ca58d';
        $headerTitle = $isUpdate ? '✏️ แก้ไขวันหยุด' : '📅 แจ้งวันหยุด';
        $isSingle = $entry->entry_type === UserDayOffEntry::ENTRY_SINGLE;

        if ($isSingle && $entry->off_date) {
            $periodLabel = 'วันเดียว';
            $rangeText = Carbon::parse($entry->off_date)->format('d/m/Y');
            $days = 1;
        } elseif (! $isSingle && $entry->range_start && $entry->range_end) {
            $periodLabel = 'ช่วงวัน';
            $start = Carbon::parse($entry->range_start);
            $end = Carbon::parse($entry->range_end);
            $rangeText = $start->format('d/m/Y') . ' - ' . $end->format('d/m/Y');
            $days = $start->diffInDays($end) + 1;
        } else {
            $periodLabel = '-';
            $rangeText = '-';
            $days = 0;
        }

        $durationLine = $days > 0 ? $rangeText . ' (' . $days . ' วัน)' : $rangeText;
        $altText = ($isUpdate ? 'แก้ไขวันหยุด' : 'แจ้งวันหยุด') . ' - ' . $assigneeName . ' ' . $durationLine;

        return [
            'type' => 'flex',
            'altText' => $altText,
            'contents' => [
                'type' => 'bubble',
                'size' => 'mega',
                'header' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => $headerTitle,
                            'weight' => 'bold',
                            'size' => 'lg',
                            'color' => '#ffffff',
                        ],
                    ],
                    'backgroundColor' => $accentColor,
                    'paddingAll' => '15px',
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'พนักงาน', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $assigneeName !== '' ? $assigneeName : '-', 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                            ],
                            'margin' => '4px',
                        ],
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'รูปแบบ', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $periodLabel, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                            ],
                            'margin' => '4px',
                        ],
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'วันที่หยุด', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $durationLine, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px', 'wrap' => true],
                            ],
                            'margin' => '4px',
                        ],
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'หมายเหตุ', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $entry->note !== null && trim((string) $entry->note) !== '' ? trim((string) $entry->note) : '-', 'size' => 'sm', 'color' => self::THEME_HEADING, 'margin' => '2px', 'wrap' => true],
                            ],
                            'margin' => '4px',
                        ],
                    ],
                    'paddingAll' => '15px',
                    'backgroundColor' => '#ffffff',
                ],
            ],
        ];
    }

    /**
     * Flex message แจ้งผลการอนุมัติ/ไม่อนุมัติ (ส่งถึง Guard)
     */
    public function getLeaveStatusUpdateMessage(Leave $leave, string $guardName): array
    {
        $leaveTypeMap = ['personal' => 'ลากิจ', 'emergency_personal' => 'ลากิจฉุกเฉิน', 'sick' => 'ลาป่วย', 'vacation' => 'ลาพักร้อน'];
        $typeLabel = $leaveTypeMap[$leave->leave_type] ?? ($leave->leave_type ?: '-');
        $worksite = $this->resolveLeaveWorksite($leave);
        $unitLabel = $worksite['unit_name'];
        $siteLabel = $worksite['site_name'];
        $isHourly = ($leave->leave_unit ?? 'day') === 'hour';
        if ($isHourly && $leave->hourly_leave_date) {
            $dateStr = Carbon::parse($leave->hourly_leave_date)->format('d/m/Y');
            $fromTime = $leave->hourly_from_time ? substr((string) $leave->hourly_from_time, 0, 5) : '';
            $toTime = $leave->hourly_to_time ? substr((string) $leave->hourly_to_time, 0, 5) : '';
            $durationText = $dateStr . ($fromTime && $toTime ? ' ' . $fromTime . '-' . $toTime : '');
        } else {
            $startDate = Carbon::parse($leave->start_date)->format('d/m/Y');
            $endDate = Carbon::parse($leave->end_date)->format('d/m/Y');
            $durationText = $startDate . ' - ' . $endDate;
        }

        $statusMap = [
            'Approve'  => ['label' => 'อนุมัติแล้ว',  'color' => '#2e7d32', 'emoji' => '✅'],
            'Approved' => ['label' => 'อนุมัติแล้ว',  'color' => '#2e7d32', 'emoji' => '✅'],
            'Reject'   => ['label' => 'ไม่อนุมัติ',   'color' => '#c62828', 'emoji' => '❌'],
            'Rejected' => ['label' => 'ไม่อนุมัติ',   'color' => '#c62828', 'emoji' => '❌'],
            'Pending'  => ['label' => 'รออนุมัติ',    'color' => '#e65100', 'emoji' => '⏳'],
        ];

        $statusInfo = $statusMap[$leave->status] ?? ['label' => $leave->status, 'color' => '#616161', 'emoji' => '📋'];
        $headerColor = $statusInfo['color'];
        $altText = $statusInfo['emoji'] . ' สถานะใบลาของคุณ: ' . $statusInfo['label'] . ' (' . $typeLabel . ') ' . $durationText;

        return [
            'type' => 'flex',
            'altText' => $altText,
            'contents' => [
                'type' => 'bubble',
                'size' => 'mega',
                'header' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => $statusInfo['emoji'] . ' สถานะใบลาอัปเดต',
                            'weight' => 'bold',
                            'size' => 'lg',
                            'color' => '#ffffff',
                        ],
                    ],
                    'backgroundColor' => $headerColor,
                    'paddingAll' => '15px',
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'สถานะ', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $statusInfo['label'], 'size' => 'md', 'weight' => 'bold', 'color' => $headerColor, 'margin' => '2px'],
                            ],
                            'margin' => '4px',
                        ],
                        $this->flexLabelValueBox('หน่วยงาน', $unitLabel),
                        $this->flexLabelValueBox('ไซต์', $siteLabel),
                        $this->flexLabelValueBox('ประเภทการลา', $typeLabel),
                        $this->flexLabelValueBox($isHourly ? 'ช่วงวันและเวลาลา' : 'ช่วงวันที่ลา', $durationText),
                    ],
                    'paddingAll' => '15px',
                    'backgroundColor' => '#ffffff',
                ],
            ],
        ];
    }

    /**
     * Flex message สำหรับแจ้งรายงานเหตุการณ์ใหม่ (ส่งถึง manager / owner)
     */
    public function getIncidentReportMessage(\App\Models\Incident $incident, string $guardName): array
    {
        $severityMap = ['general' => 'ทั่วไป', 'urgent' => 'ด่วน', 'emergency' => 'ฉุกเฉิน'];
        $severityColorMap = ['general' => '#607d8b', 'urgent' => '#e65100', 'emergency' => '#c62828'];
        $sv = $incident->severity ?? 'general';
        $severityLabel = $severityMap[$sv] ?? $sv;
        $headerColor = $severityColorMap[$sv] ?? '#c62828';

        $dateTime = $incident->date_time ? Carbon::parse($incident->date_time)->format('d/m/Y H:i') : '-';

        $locationText = '-';
        $locData = json_decode($incident->incident_location, true);
        if (is_array($locData) && !empty($locData['address'])) {
            $locationText = $locData['address'];
        } elseif (!is_array($locData) && !empty($incident->incident_location)) {
            $locationText = $incident->incident_location;
        }

        $clientName = $incident->clients ? $incident->clients->name : '-';

        $altText = '🚨 รายงานเหตุการณ์ - ' . $incident->name . ' [' . $severityLabel . '] โดย ' . $guardName;

        return [
            'type' => 'flex',
            'altText' => $altText,
            'contents' => [
                'type' => 'bubble',
                'size' => 'mega',
                'header' => [
                    'type' => 'box',
                    'layout' => 'horizontal',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => '🚨 รายงานเหตุการณ์',
                            'weight' => 'bold',
                            'size' => 'lg',
                            'color' => '#ffffff',
                            'flex' => 1,
                        ],
                        [
                            'type' => 'text',
                            'text' => $severityLabel,
                            'weight' => 'bold',
                            'size' => 'sm',
                            'color' => '#ffffff',
                            'align' => 'end',
                            'gravity' => 'center',
                        ],
                    ],
                    'backgroundColor' => $headerColor,
                    'paddingAll' => '15px',
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'เหตุการณ์', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $incident->name ?? '-', 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px', 'wrap' => true],
                            ],
                            'margin' => '4px',
                        ],
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'ผู้รายงาน', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $guardName, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                            ],
                            'margin' => '4px',
                        ],
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'ลูกค้า', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $clientName, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                            ],
                            'margin' => '4px',
                        ],
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'สถานที่', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $locationText, 'size' => 'sm', 'color' => self::THEME_HEADING, 'margin' => '2px', 'wrap' => true],
                            ],
                            'margin' => '4px',
                        ],
                        [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                ['type' => 'text', 'text' => 'วันเวลา', 'size' => 'xs', 'color' => self::THEME_MUTED],
                                ['type' => 'text', 'text' => $dateTime, 'size' => 'sm', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                            ],
                            'margin' => '4px',
                        ],
                    ],
                    'paddingAll' => '15px',
                    'backgroundColor' => '#ffffff',
                ],
            ],
        ];
    }

    /**
     * Flex message แจ้งเตือน manager/owner กรณีร่วมแถว - ถึงเวลาแล้วยังไม่เช็คอิน
     *
     * @param string $shiftLabel เช่น 'ผลัดเช้า' / 'ผลัดกลางคืน'
     * @param \Illuminate\Support\Collection $guards [{ guard_name, client_name?, location_name?, from_time? }, ...]
     * @param string $date วันที่ เช่น '25/02/2026'
     * @return array Flex message for Line Messaging API
     */
    public function getLineupNotifyMessage(string $shiftLabel, $guards, string $date = ''): array
    {
        $headerText = '📍 เช็คยอดร่วมแถว - ยังไม่เช็คอิน';
        $headerColor = '#1565c0';
        $count = $guards->count();

        $detailLines = [];
        $take = 15;
        foreach ($guards->take($take) as $g) {
            $name = $g->guard_name ?? '-';
            $loc = $g->location_name ?? '-';
            $detailLines[] = "• {$name} | {$loc}\n  ยังไม่เช็คอินที่สถานที่";
        }
        $details = implode("\n\n", $detailLines);
        if ($guards->count() > $take) {
            $details .= "\n\n... และอีก " . ($guards->count() - $take) . " คน";
        }

        $altText = $headerText . ' [' . $shiftLabel . '] ' . $count . ' คน';

        $bodyContents = [
            [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'วันที่', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => $date ?: Carbon::now('Asia/Bangkok')->format('d/m/Y'), 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                ],
                'margin' => '4px',
            ],
            [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'กะ', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => $shiftLabel, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                ],
                'margin' => '4px',
            ],
            [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'จำนวน', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => (string) $count . ' คน', 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                ],
                'margin' => '4px',
            ],
            [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'รายละเอียด', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => $details ?: '-', 'size' => 'xs', 'color' => self::THEME_HEADING, 'margin' => '2px', 'wrap' => true],
                ],
                'margin' => '4px',
            ],
        ];

        return [
            'type' => 'flex',
            'altText' => $altText,
            'contents' => [
                'type' => 'bubble',
                'size' => 'mega',
                'header' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => $headerText,
                            'weight' => 'bold',
                            'size' => 'lg',
                            'color' => '#ffffff',
                        ],
                    ],
                    'backgroundColor' => $headerColor,
                    'paddingAll' => '15px',
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => $bodyContents,
                    'paddingAll' => '15px',
                    'backgroundColor' => '#ffffff',
                ],
            ],
        ];
    }

    /**
     * Flex message แจ้งเตือน manager/owner กรณีเช็คยอดมาสาย หรือ เช็คยอดขาดงาน
     *
     * @param string $type 'late' | 'absent'
     * @param string $shiftLabel เช่น 'ผลัดเช้า' / 'ผลัดกลางคืน'
     * @param \Illuminate\Support\Collection $guards [{ guard_name, client_name?, location_name?, from_time?, start_time? }, ...]
     * @param string $date วันที่ เช่น '25/02/2026'
     * @return array Flex message for Line Messaging API
     */
    public function getLateAbsentNotifyMessage(string $type, string $shiftLabel, $guards, string $date = ''): array
    {
        $isLate = ($type === 'late');
        $headerText = $isLate ? '⏰ เช็คยอดมาสาย' : '❌ เช็คยอดขาดงาน';
        $headerColor = $isLate ? '#e65100' : '#c62828';
        $count = $guards->count();

        $detailLines = [];
        $take = 15;
        foreach ($guards->take($take) as $g) {
            $name = $g->guard_name ?? '-';
            $client = $g->client_name ?? '-';
            $loc = $g->location_name ?? '-';
            $from = $g->from_time ?? '-';
            if ($isLate) {
                $detailLines[] = "• {$name} | {$client} | {$loc}\n  เข้างาน {$from} แต่ยังไม่เช็คอิน";
            } else {
                $detailLines[] = "• {$name} | {$client} | {$loc} | เข้างาน {$from} ยังไม่เช็คอิน";
            }
        }
        $details = implode("\n\n", $detailLines);
        if ($guards->count() > $take) {
            $details .= "\n\n... และอีก " . ($guards->count() - $take) . " คน";
        }

        $altText = $headerText . ' [' . $shiftLabel . '] ' . $count . ' คน';

        $bodyContents = [
            [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'วันที่', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => $date ?: Carbon::now('Asia/Bangkok')->format('d/m/Y'), 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                ],
                'margin' => '4px',
            ],
            [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'กะ', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => $shiftLabel, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                ],
                'margin' => '4px',
            ],
            [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'จำนวน', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => (string) $count . ' คน', 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                ],
                'margin' => '4px',
            ],
            [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'รายละเอียด', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => $details ?: '-', 'size' => 'xs', 'color' => self::THEME_HEADING, 'margin' => '2px', 'wrap' => true],
                ],
                'margin' => '4px',
            ],
        ];

        return [
            'type' => 'flex',
            'altText' => $altText,
            'contents' => [
                'type' => 'bubble',
                'size' => 'mega',
                'header' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => $headerText,
                            'weight' => 'bold',
                            'size' => 'lg',
                            'color' => '#ffffff',
                        ],
                    ],
                    'backgroundColor' => $headerColor,
                    'paddingAll' => '15px',
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => $bodyContents,
                    'paddingAll' => '15px',
                    'backgroundColor' => '#ffffff',
                ],
            ],
        ];
    }

    /**
     * Flex message สำหรับมอบหมายงานแทน (ส่งถึงรปภ.คนใหม่ที่ถูกมอบหมาย)
     *
     * @param string|null $date วันที่มอบหมาย เช่น '25/02/2026' หรือ null = ใช้วันนี้
     */
    public function getReplacementAssignmentMessage(Scheduling $scheduling, string $fromTime, string $toTime, ?string $date = null): array
    {
        $date = $date ?? Carbon::now(config('app.timezone'))->format('d/m/Y');
        $locationName = $this->getLocationNameFromRelation($scheduling->locationes);
        $accentColor = $this->getThemeAccentColor();
        $altText = 'มอบหมายงานแทน - ' . $date . ' ' . $fromTime . ' ที่ ' . $locationName;

        return $this->buildReminderFlex($date, $fromTime, $toTime, $locationName, $accentColor, $altText, '🔔 มอบหมายงานแทน');
    }

    private function buildReminderFlex(
        string $date,
        string $startTime,
        string $endTime,
        string $locationName,
        string $accentColor,
        string $altText,
        string $headerText = '⏰ แจ้งเตือนการลงเวลา'
    ): array {
        $bodyContents = [
            [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'วันที่', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => $date, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                ],
                'margin' => '4px',
            ],
            [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'เวลาเริ่ม', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => $startTime, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                ],
                'margin' => '4px',
            ],
            [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'สถานที่', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => $locationName, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px', 'wrap' => true],
                ],
                'margin' => '4px',
            ],
        ];
        if ($endTime !== '-') {
            $bodyContents[] = [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'เวลาสิ้นสุด', 'size' => 'xs', 'color' => self::THEME_MUTED],
                    ['type' => 'text', 'text' => $endTime, 'size' => 'sm', 'weight' => 'bold', 'color' => self::THEME_HEADING, 'margin' => '2px'],
                ],
                'margin' => '4px',
            ];
        }

        return [
            'type' => 'flex',
            'altText' => $altText,
            'contents' => [
                'type' => 'bubble',
                'size' => 'mega',
                'header' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => $headerText,
                            'weight' => 'bold',
                            'size' => 'lg',
                            'color' => '#ffffff',
                        ],
                    ],
                    'backgroundColor' => $accentColor,
                    'paddingAll' => '15px',
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'contents' => $bodyContents,
                    'paddingAll' => '15px',
                    'backgroundColor' => '#ffffff',
                ],
            ],
        ];
    }
}
