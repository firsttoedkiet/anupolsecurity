<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * หน้าเอกสารทุกใบต้องใช้ฟอนต์และปุ่มพิมพ์ชุดกลาง ไม่กลับไปสลับ HTML ของหน้าหรือกำหนด Sarabun เอง
 */
class DocumentPrintStandardTest extends TestCase
{
    private const VIEWS = [
        'job-description.print',
        'job_application.document',
        'payroll-report.documents',
        'accept-the-debt.print',
        'leave.print',
        'resignation-form.print',
        'resignation-form.print-wage-slip',
        'disciplinary-action.print',
        'employment-confirmation.print',
        'employee-performance-form.print',
        'performance-assessment.print',
        'personnel-request.print',
        'personnel-verification.print',
        'personnel-development-plan.print',
        'external-training-request.print',
        'referral-form.print-letter',
        'referral-form.print-permission-request',
        'referral-form.print-roster',
        'reserve-money.print',
        'reserve-money.print-fuel',
        'guard.history-document',
        'asset-handover.print',
        'asset-inspection.print',
        'asset-incident-report.print',
        'asset-register.print',
        'audit-checklist.print',
        'corrective-action-request.print',
        'internal-audit-plan.print',
        'internal-audit-schedule.print',
        'risk-assessment-register.print',
        'objective-report.print',
        'document-request.print',
        'document-registration.print',
        'abnormal-incident.print',
        'daily-incident-report.print',
        'guard-inspection-report.print',
        'patrol-operation-plan.print',
        'patrol-operation-record.print',
        'site-survey-info.print',
        'customer-information.print',
        'customer-satisfaction-form.print',
        'satisfaction-assessment.print',
        'employer-meeting-report.print',
        'feedback-record.print',
        'management-plan.print',
        'measure-risk-leve.print-blank',
        'measure-risk-leve.print',
        'third-party-record.print-blank',
        'third-party-record.print',
        'register-of-application-forms.print',
        'register-of-employee.print',
        'register-of-knowledge.print',
        'register-of-purpose.print',
        'list-of-event-participants.print',
        'list-of-internal-auditors.print',
        'calibration-history.print',
        'profit-loss.print',
        'request-cat.print',
        'safect-stock.print',
        'payroll.show',
        'payroll.monthly-summary-show',
        'contract-user.show',
    ];

    public function test_document_pages_use_the_shared_print_pieces(): void
    {
        foreach (self::VIEWS as $view) {
            $source = file_get_contents(view()->getFinder()->find($view));

            $this->assertStringContainsString("@include('partials.document-print-script')", $source, $view);
            $this->assertSame(1, preg_match('/id="document-print"/', $source), $view);
            $this->assertDoesNotMatchRegularExpression('/body\.innerHTML|window\.open|@page|font-family:[^;]*[\'"]Sarabun/', $source, $view);
            if (!in_array($view, ['payroll.show', 'payroll.monthly-summary-show', 'contract-user.show'], true)) {
                $this->assertStringContainsString("@include('partials.standard-print-styles'", $source, $view);
                $this->assertStringContainsString('anupol-doc', $source, $view);
            }
        }
    }
}
