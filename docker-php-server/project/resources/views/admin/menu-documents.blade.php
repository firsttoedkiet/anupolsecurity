@if (Gate::check('manage document settings'))
    <li class="pc-item {{ in_array($routeName ?? '', ['document-settings.index', 'document-settings.layout.edit'], true) ? 'active' : '' }}">
        <a href="{{ route('document-settings.index') }}" class="pc-link">
            <span class="pc-micon"><i class="ti ti-settings"></i></span>
            <span class="pc-mtext">{{ __('document_settings.menu_title') }}</span>
        </a>
    </li>
@endif
@if (Gate::check('manage employee working summary'))
    <li
        class="pc-item {{ in_array($routeName ?? '', ['summary-of-working.report', 'summary-of-working.report-export-excel'], true) ? 'active' : '' }}">
        <a href="{{ route('summary-of-working.report') }}" class="pc-link">
            <span class="pc-micon"><i class="ti ti-table-export"></i></span>
            <span class="pc-mtext">{{ __('employee_working_summary.menu_title') }}</span>
        </a>
    </li>
@endif

@php
    $docHrRoutes = [
        'job-application.index', 'job-application.show', 'job-application.create', 'job-application.edit',
        'register-of-employee.index', 'register-of-employee.create', 'register-of-employee.edit', 'register-of-employee.show', 'register-of-employee.print', 'register-of-employee.print.export-excel', 'register-of-employee.export-excel', 'register-of-employee.prefill',
        'personnel-verification.index', 'personnel-verification.create', 'personnel-verification.edit', 'personnel-verification.show', 'personnel-verification.print',
        'contract-user.index', 'contract-user.create', 'contract-user.edit', 'contract-user.show',
        'employment-confirmation.index', 'employment-confirmation.create', 'employment-confirmation.edit', 'employment-confirmation.show', 'employment-confirmation.print',
        'job-description.index', 'job-description.create', 'job-description.edit', 'job-description.show', 'job-description.print',
        'employee-performance-form.index', 'employee-performance-form.create', 'employee-performance-form.edit', 'employee-performance-form.show', 'employee-performance-form.print',
        'personnel-development-plan.index', 'personnel-development-plan.create', 'personnel-development-plan.edit', 'personnel-development-plan.show', 'personnel-development-plan.print',
        'external-training-request.index', 'external-training-request.create', 'external-training-request.edit', 'external-training-request.show', 'external-training-request.print',
        'disciplinary-action.index', 'disciplinary-action.create', 'disciplinary-action.edit', 'disciplinary-action.show', 'disciplinary-action.print',
        'referral-form.index', 'referral-form.create', 'referral-form.edit', 'referral-form.show', 'referral-form.print-letter', 'referral-form.print-permission-request', 'referral-form.print-roster',
        'resignation-form.index', 'resignation-form.create', 'resignation-form.edit', 'resignation-form.edit-wage-slip', 'resignation-form.show', 'resignation-form.print', 'resignation-form.print-wage-slip',
    ];
    $docHrMenuOpen = in_array($routeName ?? '', $docHrRoutes, true);
@endphp
@if (
    Gate::check('manage job application') ||
    Gate::check('manage permanent employee register') ||
    Gate::check('manage personnel verification') ||
    Gate::check('manage employee contract') ||
    Gate::check('manage employment confirmation') ||
    Gate::check('manage job description') ||
    Gate::check('manage employee performance form') ||
    Gate::check('manage personnel development plan') ||
    Gate::check('manage external training request') ||
    Gate::check('manage disciplinary action') ||
    Gate::check('manage referral form') ||
    Gate::check('manage resignation form')
)
    <li class="pc-item pc-hasmenu {{ $docHrMenuOpen ? 'pc-trigger active' : '' }}">
        <a href="#!" class="pc-link">
            <span class="pc-micon"><i class="ti ti-users"></i></span>
            <span class="pc-mtext">{{ __('เอกสาร HR / บุคลากร') }}</span>
            <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
        </a>
        <ul class="pc-submenu" style="display: {{ $docHrMenuOpen ? 'block' : 'none' }}">
            @if (Gate::check('manage job application'))
                <li class="pc-item {{ in_array($routeName ?? '', ['job-application.index', 'job-application.show', 'job-application.create', 'job-application.edit'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('job-application.index') }}">{{ __('Job Application') }}</a>
                </li>
            @endif
            @if (Gate::check('manage permanent employee register'))
                <li class="pc-item {{ in_array($routeName ?? '', ['register-of-employee.index', 'register-of-employee.create', 'register-of-employee.edit', 'register-of-employee.show', 'register-of-employee.print', 'register-of-employee.print.export-excel', 'register-of-employee.export-excel', 'register-of-employee.prefill'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('register-of-employee.index') }}">{{ __('permanent employee register menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage personnel verification'))
                <li class="pc-item {{ in_array($routeName ?? '', ['personnel-verification.index', 'personnel-verification.create', 'personnel-verification.edit', 'personnel-verification.show', 'personnel-verification.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('personnel-verification.index') }}">{{ __('personnel verification menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage employee contract'))
                <li class="pc-item {{ in_array($routeName ?? '', ['contract-user.index', 'contract-user.create', 'contract-user.edit', 'contract-user.show'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('contract-user.index') }}">{{ __('สัญญาจ้างพนักงาน') }}</a>
                </li>
            @endif
            @if (Gate::check('manage employment confirmation'))
                <li class="pc-item {{ in_array($routeName ?? '', ['employment-confirmation.index', 'employment-confirmation.create', 'employment-confirmation.edit', 'employment-confirmation.show', 'employment-confirmation.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('employment-confirmation.index') }}">{{ __('หนังสือยืนยันการว่าจ้าง') }}</a>
                </li>
            @endif
            @if (Gate::check('manage job description'))
                <li class="pc-item {{ in_array($routeName ?? '', ['job-description.index', 'job-description.create', 'job-description.edit', 'job-description.show', 'job-description.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('job-description.index') }}">{{ __('ใบกำหนดหน้าที่งาน') }}</a>
                </li>
            @endif
            @if (Gate::check('manage employee performance form'))
                <li class="pc-item {{ in_array($routeName ?? '', ['employee-performance-form.index', 'employee-performance-form.create', 'employee-performance-form.edit', 'employee-performance-form.show', 'employee-performance-form.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('employee-performance-form.index') }}">{{ __('employee performance form menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage personnel development plan'))
                <li class="pc-item {{ in_array($routeName ?? '', ['personnel-development-plan.index', 'personnel-development-plan.create', 'personnel-development-plan.edit', 'personnel-development-plan.show', 'personnel-development-plan.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('personnel-development-plan.index') }}">{{ __('personnel development plan menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage external training request'))
                <li class="pc-item {{ in_array($routeName ?? '', ['external-training-request.index', 'external-training-request.create', 'external-training-request.edit', 'external-training-request.show', 'external-training-request.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('external-training-request.index') }}">{{ __('ขออนุมัติอบรมภายนอก') }}</a>
                </li>
            @endif
            @if (Gate::check('manage disciplinary action'))
                <li class="pc-item {{ in_array($routeName ?? '', ['disciplinary-action.index', 'disciplinary-action.create', 'disciplinary-action.edit', 'disciplinary-action.show', 'disciplinary-action.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('disciplinary-action.index') }}">{{ __('disciplinary action menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage referral form'))
                <li class="pc-item {{ in_array($routeName ?? '', ['referral-form.index', 'referral-form.create', 'referral-form.edit', 'referral-form.show', 'referral-form.print-letter', 'referral-form.print-permission-request', 'referral-form.print-roster'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('referral-form.index') }}">{{ __('ใบส่งตัวพนักงาน') }}</a>
                </li>
            @endif
            @if (Gate::check('manage resignation form'))
                <li class="pc-item {{ in_array($routeName ?? '', ['resignation-form.index', 'resignation-form.create', 'resignation-form.edit', 'resignation-form.edit-wage-slip', 'resignation-form.show', 'resignation-form.print', 'resignation-form.print-wage-slip'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('resignation-form.index') }}">{{ __('ใบลาออก') }}</a>
                </li>
            @endif
        </ul>
    </li>
@endif

@php
    $docIsoRoutes = [
        'document-registration.index', 'document-registration.create', 'document-registration.edit', 'document-registration.show', 'document-registration.print',
        'document-request.index', 'document-request.create', 'document-request.edit', 'document-request.show', 'document-request.print',
        'register-of-knowledge.index', 'register-of-knowledge.create', 'register-of-knowledge.edit', 'register-of-knowledge.show', 'register-of-knowledge.print',
        'register-of-purpose.index', 'register-of-purpose.create', 'register-of-purpose.edit', 'register-of-purpose.show', 'register-of-purpose.print',
        'objective-report.index', 'objective-report.create', 'objective-report.edit', 'objective-report.show', 'objective-report.print',
        'management-plan.index', 'management-plan.create', 'management-plan.edit', 'management-plan.show', 'management-plan.print',
        'risk-assessment-register.index', 'risk-assessment-register.create', 'risk-assessment-register.edit', 'risk-assessment-register.show', 'risk-assessment-register.print',
        'measure-risk-leve.index', 'measure-risk-leve.create', 'measure-risk-leve.edit', 'measure-risk-leve.show', 'measure-risk-leve.print', 'measure-risk-leve.print-blank',
        'list-of-internal-auditors.index', 'list-of-internal-auditors.create', 'list-of-internal-auditors.edit', 'list-of-internal-auditors.show', 'list-of-internal-auditors.print',
        'internal-audit-schedule.index', 'internal-audit-schedule.create', 'internal-audit-schedule.edit', 'internal-audit-schedule.show', 'internal-audit-schedule.print',
        'internal-audit-plan.index', 'internal-audit-plan.create', 'internal-audit-plan.edit', 'internal-audit-plan.show', 'internal-audit-plan.print',
        'audit-checklist.index', 'audit-checklist.create', 'audit-checklist.edit', 'audit-checklist.show', 'audit-checklist.print',
        'audit-checklist-question.index', 'audit-checklist-question.create', 'audit-checklist-question.edit',
        'corrective-action-request.index', 'corrective-action-request.create', 'corrective-action-request.edit', 'corrective-action-request.show', 'corrective-action-request.print',
        'register-of-application-forms.index', 'register-of-application-forms.create', 'register-of-application-forms.edit', 'register-of-application-forms.show', 'register-of-application-forms.print',
        'list-of-event-participants.index', 'list-of-event-participants.create', 'list-of-event-participants.edit', 'list-of-event-participants.show', 'list-of-event-participants.print',
    ];
    $docIsoMenuOpen = in_array($routeName ?? '', $docIsoRoutes, true);
@endphp
@if (
    Gate::check('manage document registration') ||
    Gate::check('manage document request') ||
    Gate::check('manage knowledge register') ||
    Gate::check('manage register of purpose') ||
    Gate::check('manage objective report') ||
    Gate::check('manage management plan document') ||
    Gate::check('manage risk assessment register') ||
    Gate::check('manage measure risk level') ||
    Gate::check('create measure risk level') ||
    Gate::check('manage list of internal auditors') ||
    Gate::check('manage internal audit schedule') ||
    Gate::check('manage internal audit plan') ||
    Gate::check('manage audit checklist') ||
    Gate::check('manage audit checklist question') ||
    Gate::check('manage corrective action request document') ||
    Gate::check('manage corrective action request log') ||
    Gate::check('manage list of event participants')
)
    <li class="pc-item pc-hasmenu {{ $docIsoMenuOpen ? 'pc-trigger active' : '' }}">
        <a href="#!" class="pc-link">
            <span class="pc-micon"><i class="ti ti-certificate"></i></span>
            <span class="pc-mtext">{{ __('เอกสาร ISO / คุณภาพ') }}</span>
            <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
        </a>
        <ul class="pc-submenu" style="display: {{ $docIsoMenuOpen ? 'block' : 'none' }}">
            @if (Gate::check('manage document registration'))
                <li class="pc-item {{ in_array($routeName ?? '', ['document-registration.index', 'document-registration.create', 'document-registration.edit', 'document-registration.show', 'document-registration.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('document-registration.index') }}">{{ __('Document registration') }}</a>
                </li>
            @endif
            @if (Gate::check('manage document request'))
                <li class="pc-item {{ in_array($routeName ?? '', ['document-request.index', 'document-request.create', 'document-request.edit', 'document-request.show', 'document-request.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('document-request.index') }}">{{ __('dar_menu_title') }}</a>
                </li>
            @endif
            @if (Gate::check('manage knowledge register'))
                <li class="pc-item {{ in_array($routeName ?? '', ['register-of-knowledge.index', 'register-of-knowledge.create', 'register-of-knowledge.edit', 'register-of-knowledge.show', 'register-of-knowledge.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('register-of-knowledge.index') }}">{{ __('knowledge register menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage register of purpose'))
                <li class="pc-item {{ in_array($routeName ?? '', ['register-of-purpose.index', 'register-of-purpose.create', 'register-of-purpose.edit', 'register-of-purpose.show', 'register-of-purpose.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('register-of-purpose.index') }}">{{ __('register of purpose title') }}</a>
                </li>
            @endif
            @if (Gate::check('manage objective report'))
                <li class="pc-item {{ in_array($routeName ?? '', ['objective-report.index', 'objective-report.create', 'objective-report.edit', 'objective-report.show', 'objective-report.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('objective-report.index') }}">{{ __('obj_report menu_title') }}</a>
                </li>
            @endif
            @if (Gate::check('manage management plan document'))
                <li class="pc-item {{ in_array($routeName ?? '', ['management-plan.index', 'management-plan.create', 'management-plan.edit', 'management-plan.show', 'management-plan.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('management-plan.index') }}">{{ __('management plan document menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage risk assessment register'))
                <li class="pc-item {{ in_array($routeName ?? '', ['risk-assessment-register.index', 'risk-assessment-register.create', 'risk-assessment-register.edit', 'risk-assessment-register.show', 'risk-assessment-register.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('risk-assessment-register.index') }}">{{ __('risk assessment register menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage measure risk level') || Gate::check('create measure risk level'))
                <li class="pc-item {{ in_array($routeName ?? '', ['measure-risk-leve.index', 'measure-risk-leve.create', 'measure-risk-leve.edit', 'measure-risk-leve.show', 'measure-risk-leve.print', 'measure-risk-leve.print-blank'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('measure-risk-leve.index') }}">{{ __('วัดระดับความเสี่ยง') }}</a>
                </li>
            @endif
            @if (Gate::check('manage list of internal auditors'))
                <li class="pc-item {{ in_array($routeName ?? '', ['list-of-internal-auditors.index', 'list-of-internal-auditors.create', 'list-of-internal-auditors.edit', 'list-of-internal-auditors.show', 'list-of-internal-auditors.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('list-of-internal-auditors.index') }}">{{ __('internal auditor list menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage internal audit schedule'))
                <li class="pc-item {{ in_array($routeName ?? '', ['internal-audit-schedule.index', 'internal-audit-schedule.create', 'internal-audit-schedule.edit', 'internal-audit-schedule.show', 'internal-audit-schedule.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('internal-audit-schedule.index') }}">{{ __('internal audit schedule menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage internal audit plan'))
                <li class="pc-item {{ in_array($routeName ?? '', ['internal-audit-plan.index', 'internal-audit-plan.create', 'internal-audit-plan.edit', 'internal-audit-plan.show', 'internal-audit-plan.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('internal-audit-plan.index') }}">{{ __('internal audit plan menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage audit checklist') || Gate::check('manage audit checklist question'))
                <li class="pc-item {{ in_array($routeName ?? '', ['audit-checklist.index', 'audit-checklist.create', 'audit-checklist.edit', 'audit-checklist.show', 'audit-checklist.print', 'audit-checklist-question.index', 'audit-checklist-question.create', 'audit-checklist-question.edit'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ Gate::check('manage audit checklist') ? route('audit-checklist.index') : route('audit-checklist-question.index') }}">{{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</a>
                </li>
            @endif
            @if (Gate::check('manage corrective action request document'))
                <li class="pc-item {{ in_array($routeName ?? '', ['corrective-action-request.index', 'corrective-action-request.create', 'corrective-action-request.edit', 'corrective-action-request.show', 'corrective-action-request.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('corrective-action-request.index') }}">{{ __('car request document menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage corrective action request log'))
                <li class="pc-item {{ in_array($routeName ?? '', ['register-of-application-forms.index', 'register-of-application-forms.create', 'register-of-application-forms.edit', 'register-of-application-forms.show', 'register-of-application-forms.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('register-of-application-forms.index') }}">{{ __('car corrective request log menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage list of event participants'))
                <li class="pc-item {{ in_array($routeName ?? '', ['list-of-event-participants.index', 'list-of-event-participants.create', 'list-of-event-participants.edit', 'list-of-event-participants.show', 'list-of-event-participants.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('list-of-event-participants.index') }}">{{ __('event participant list menu') }}</a>
                </li>
            @endif
        </ul>
    </li>
@endif

@php
    $docClientVendorRoutes = [
        'customer-information.index', 'customer-information.create', 'customer-information.edit', 'customer-information.show', 'customer-information.print',
        'customer-satisfaction-form.index', 'customer-satisfaction-form.create', 'customer-satisfaction-form.edit', 'customer-satisfaction-form.show', 'customer-satisfaction-form.print',
        'satisfaction-assessment.index', 'satisfaction-assessment.create', 'satisfaction-assessment.edit', 'satisfaction-assessment.show',
        'feedback-record.index', 'feedback-record.create', 'feedback-record.edit', 'feedback-record.show', 'feedback-record.print',
        'employer-meeting-report.index', 'employer-meeting-report.create', 'employer-meeting-report.edit', 'employer-meeting-report.show', 'employer-meeting-report.print',
        'vendor-selection.index', 'vendor-selection.create', 'vendor-selection.edit', 'vendor-selection.show', 'vendor-selection.print', 'vendor-selection.report-avl',
        'vendor-evaluation-record.index', 'vendor-evaluation-record.create', 'vendor-evaluation-record.edit', 'vendor-evaluation-record.show', 'vendor-evaluation-record.print',
    ];
    $docClientVendorMenuOpen = in_array($routeName ?? '', $docClientVendorRoutes, true);
@endphp
@if (
    Gate::check('manage basic customer information') ||
    Gate::check('manage customer satisfaction form') ||
    Gate::check('manage satisfaction assessment') ||
    Gate::check('create satisfaction assessment') ||
    Gate::check('edit satisfaction assessment') ||
    Gate::check('delete satisfaction assessment') ||
    Gate::check('manage feedback record') ||
    Gate::check('manage employer meeting report') ||
    Gate::check('manage vendor selection') ||
    Gate::check('manage vendor evaluation record')
)
    <li class="pc-item pc-hasmenu {{ $docClientVendorMenuOpen ? 'pc-trigger active' : '' }}">
        <a href="#!" class="pc-link">
            <span class="pc-micon"><i class="ti ti-address-book"></i></span>
            <span class="pc-mtext">{{ __('เอกสารลูกค้าและผู้ขาย') }}</span>
            <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
        </a>
        <ul class="pc-submenu" style="display: {{ $docClientVendorMenuOpen ? 'block' : 'none' }}">
            @if (Gate::check('manage basic customer information'))
                <li class="pc-item {{ in_array($routeName ?? '', ['customer-information.index', 'customer-information.create', 'customer-information.edit', 'customer-information.show', 'customer-information.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('customer-information.index') }}">{{ __('basic customer information menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage customer satisfaction form'))
                <li class="pc-item {{ in_array($routeName ?? '', ['customer-satisfaction-form.index', 'customer-satisfaction-form.create', 'customer-satisfaction-form.edit', 'customer-satisfaction-form.show', 'customer-satisfaction-form.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('customer-satisfaction-form.index') }}">{{ __('customer satisfaction form menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage satisfaction assessment') || Gate::check('create satisfaction assessment') || Gate::check('edit satisfaction assessment') || Gate::check('delete satisfaction assessment'))
                <li class="pc-item {{ in_array($routeName ?? '', ['satisfaction-assessment.index', 'satisfaction-assessment.create', 'satisfaction-assessment.edit', 'satisfaction-assessment.show'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('satisfaction-assessment.index') }}">{{ __('Satisfaction Assessment') }}</a>
                </li>
            @endif
            @if (Gate::check('manage feedback record'))
                <li class="pc-item {{ in_array($routeName ?? '', ['feedback-record.index', 'feedback-record.create', 'feedback-record.edit', 'feedback-record.show', 'feedback-record.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('feedback-record.index') }}">{{ __('feedback record menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage employer meeting report'))
                <li class="pc-item {{ in_array($routeName ?? '', ['employer-meeting-report.index', 'employer-meeting-report.create', 'employer-meeting-report.edit', 'employer-meeting-report.show', 'employer-meeting-report.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('employer-meeting-report.index') }}">{{ __('รายงานการพบผู้ว่าจ้าง') }}</a>
                </li>
            @endif
            @if (Gate::check('manage vendor selection'))
                <li class="pc-item {{ in_array($routeName ?? '', ['vendor-selection.index', 'vendor-selection.create', 'vendor-selection.edit', 'vendor-selection.show', 'vendor-selection.print', 'vendor-selection.report-avl'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('vendor-selection.index') }}">{{ __('vendor_selection_menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage vendor evaluation record'))
                <li class="pc-item {{ in_array($routeName ?? '', ['vendor-evaluation-record.index', 'vendor-evaluation-record.create', 'vendor-evaluation-record.edit', 'vendor-evaluation-record.show', 'vendor-evaluation-record.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('vendor-evaluation-record.index') }}">{{ __('vendor_eval_menu') }}</a>
                </li>
            @endif
        </ul>
    </li>
@endif

@php
    $docOpAssetRoutes = [
        'patrol-operation-plan.index', 'patrol-operation-plan.create', 'patrol-operation-plan.edit', 'patrol-operation-plan.show', 'patrol-operation-plan.print',
        'patrol-operation-record.index', 'patrol-operation-record.create', 'patrol-operation-record.edit', 'patrol-operation-record.show', 'patrol-operation-record.print',
        'guard-inspection-report.index', 'guard-inspection-report.create', 'guard-inspection-report.edit', 'guard-inspection-report.show', 'guard-inspection-report.print',
        'daily-incident-report.index', 'daily-incident-report.create', 'daily-incident-report.edit', 'daily-incident-report.show', 'daily-incident-report.print',
        'abnormal-incident.index', 'abnormal-incident.create', 'abnormal-incident.edit', 'abnormal-incident.show', 'abnormal-incident.print',
        'third-party-record.index', 'third-party-record.create', 'third-party-record.edit', 'third-party-record.show', 'third-party-record.print', 'third-party-record.print-blank',
        'unit-asset-register.index', 'unit-asset-register.create', 'unit-asset-register.edit', 'unit-asset-register.show', 'unit-asset-register.print',
        'asset-handover.index', 'asset-handover.create', 'asset-handover.edit', 'asset-handover.show', 'asset-handover.print',
        'asset-inspection.index', 'asset-inspection.create', 'asset-inspection.edit', 'asset-inspection.show',
        'asset-incident-report.index', 'asset-incident-report.create', 'asset-incident-report.edit', 'asset-incident-report.show', 'asset-incident-report.print',
        'stock-requisition.index', 'stock-requisition.create', 'stock-requisition.edit', 'stock-requisition.show',
        'safect-stock.index', 'safect-stock.create', 'safect-stock.edit', 'safect-stock.show', 'safect-stock.print',
        'calibration-history.index', 'calibration-history.create', 'calibration-history.edit', 'calibration-history.show', 'calibration-history.print',
        'central-vehicle-request.index', 'central-vehicle-request.create', 'central-vehicle-request.edit', 'central-vehicle-request.show', 'central-vehicle-request.print',
    ];
    $docOpAssetMenuOpen = in_array($routeName ?? '', $docOpAssetRoutes, true);
@endphp
@if (
    Gate::check('manage patrol operation plan') ||
    Gate::check('manage patrol operation record') ||
    Gate::check('manage guard inspection report') ||
    Gate::check('manage daily incident report') ||
    Gate::check('create daily incident report') ||
    Gate::check('manage abnormal incident report') ||
    Gate::check('manage third party record') ||
    Gate::check('create third party record') ||
    Gate::check('manage unit asset register') ||
    Gate::check('manage asset handover') ||
    Gate::check('manage asset inspection') ||
    Gate::check('manage asset incident report') ||
    Gate::check('manage stock requisition') ||
    Gate::check('manage safect stock report') ||
    Gate::check('manage calibration history') ||
    Gate::check('manage central vehicle request')
)
    <li class="pc-item pc-hasmenu {{ $docOpAssetMenuOpen ? 'pc-trigger active' : '' }}">
        <a href="#!" class="pc-link">
            <span class="pc-micon"><i class="ti ti-shield-check"></i></span>
            <span class="pc-mtext">{{ __('เอกสารปฏิบัติการ / ทรัพย์สิน') }}</span>
            <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
        </a>
        <ul class="pc-submenu" style="display: {{ $docOpAssetMenuOpen ? 'block' : 'none' }}">
            @if (Gate::check('manage patrol operation plan'))
                <li class="pc-item {{ in_array($routeName ?? '', ['patrol-operation-plan.index', 'patrol-operation-plan.create', 'patrol-operation-plan.edit', 'patrol-operation-plan.show', 'patrol-operation-plan.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('patrol-operation-plan.index') }}">{{ __('patrol operation plan menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage patrol operation record'))
                <li class="pc-item {{ in_array($routeName ?? '', ['patrol-operation-record.index', 'patrol-operation-record.create', 'patrol-operation-record.edit', 'patrol-operation-record.show', 'patrol-operation-record.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('patrol-operation-record.index') }}">{{ __('patrol operation record menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage guard inspection report'))
                <li class="pc-item {{ in_array($routeName ?? '', ['guard-inspection-report.index', 'guard-inspection-report.create', 'guard-inspection-report.edit', 'guard-inspection-report.show', 'guard-inspection-report.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('guard-inspection-report.index') }}">{{ __('ใบรายงานการตรวจ') }}</a>
                </li>
            @endif
            @if (Gate::check('manage daily incident report') || Gate::check('create daily incident report'))
                <li class="pc-item {{ in_array($routeName ?? '', ['daily-incident-report.index', 'daily-incident-report.create', 'daily-incident-report.edit', 'daily-incident-report.show', 'daily-incident-report.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('daily-incident-report.index') }}">{{ __('รายงานเหตุการณ์') }}</a>
                </li>
            @endif
            @if (Gate::check('manage abnormal incident report'))
                <li class="pc-item {{ in_array($routeName ?? '', ['abnormal-incident.index', 'abnormal-incident.create', 'abnormal-incident.edit', 'abnormal-incident.show', 'abnormal-incident.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('abnormal-incident.index') }}">{{ __('abnormal incident report menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage third party record') || Gate::check('create third party record'))
                <li class="pc-item {{ in_array($routeName ?? '', ['third-party-record.index', 'third-party-record.create', 'third-party-record.edit', 'third-party-record.show', 'third-party-record.print', 'third-party-record.print-blank'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('third-party-record.index') }}">{{ __('บันทึกบุคคลภายนอก') }}</a>
                </li>
            @endif
            @if (Gate::check('manage unit asset register'))
                <li class="pc-item {{ in_array($routeName ?? '', ['unit-asset-register.index', 'unit-asset-register.create', 'unit-asset-register.edit', 'unit-asset-register.show', 'unit-asset-register.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('unit-asset-register.index') }}">{{ __('unit asset register menu') }}</a>
                </li>
            @endif
            @if (Gate::check('manage asset handover'))
                <li class="pc-item {{ in_array($routeName ?? '', ['asset-handover.index', 'asset-handover.create', 'asset-handover.edit', 'asset-handover.show', 'asset-handover.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('asset-handover.index') }}">{{ __('หนังสือส่งมอบทรัพย์สิน') }}</a>
                </li>
            @endif
            @if (Gate::check('manage asset inspection'))
                <li class="pc-item {{ in_array($routeName ?? '', ['asset-inspection.index', 'asset-inspection.create', 'asset-inspection.edit', 'asset-inspection.show'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('asset-inspection.index') }}">{{ __('ใบตรวจอุปกรณ์') }}</a>
                </li>
            @endif
            @if (Gate::check('manage asset incident report'))
                <li class="pc-item {{ in_array($routeName ?? '', ['asset-incident-report.index', 'asset-incident-report.create', 'asset-incident-report.edit', 'asset-incident-report.show', 'asset-incident-report.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('asset-incident-report.index') }}">{{ __('รายงานแจ้งเหตุทรัพย์สิน') }}</a>
                </li>
            @endif
            @if (Gate::check('manage stock requisition'))
                <li class="pc-item {{ in_array($routeName ?? '', ['stock-requisition.index', 'stock-requisition.create', 'stock-requisition.edit', 'stock-requisition.show'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('stock-requisition.index') }}">{{ __('ใบเบิกพัสดุ') }}</a>
                </li>
            @endif
            @if (Gate::check('manage safect stock report'))
                <li class="pc-item {{ in_array($routeName ?? '', ['safect-stock.index', 'safect-stock.create', 'safect-stock.edit', 'safect-stock.show', 'safect-stock.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('safect-stock.index') }}">{{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}</a>
                </li>
            @endif
            @if (Gate::check('manage calibration history'))
                <li class="pc-item {{ in_array($routeName ?? '', ['calibration-history.index', 'calibration-history.create', 'calibration-history.edit', 'calibration-history.show', 'calibration-history.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('calibration-history.index') }}">{{ __('Calibration history record') }}</a>
                </li>
            @endif
            @if (Gate::check('manage central vehicle request'))
                <li class="pc-item {{ in_array($routeName ?? '', ['central-vehicle-request.index', 'central-vehicle-request.create', 'central-vehicle-request.edit', 'central-vehicle-request.show', 'central-vehicle-request.print'], true) ? 'active' : '' }}">
                    <a class="pc-link" href="{{ route('central-vehicle-request.index') }}">{{ __('cvr_document_menu') }}</a>
                </li>
            @endif
        </ul>
    </li>
@endif
