<details class="wh-perm-hint-drawer mb-3">
    <summary>
        <span>
            <i class="ti ti-info-circle me-1"></i>
            <strong>{{ __('หมายเหตุ:') }}</strong>
            {{ __('การแก้ไขสิทธิ์ของบทบาทนี้มีผลต่อแอป Mobile') }}
            <span class="text-muted small ms-1">({{ __('คลิกเพื่อดูรายการสิทธิ์ Mobile') }})</span>
        </span>
        <i class="ti ti-chevron-down wh-drawer-chevron"></i>
    </summary>
    <div class="mt-2 pt-2 border-top border-info-subtle small">
        <div class="mb-2">{{ __('Updating role permissions here affects the Mobile app menu and feature access for users with this role (users may need to log out/in or refresh user data in the app).') }}</div>
        <div class="fw-semibold">{{ __('Mobile menu permissions (need at least 1 permission in each group):') }}</div>
        <ul class="mb-0 mt-1 ps-3">
            <li>
                <strong>{{ __('Job Application') }}</strong>:
                <code>manage job application</code> <span class="text-muted">({{ __('manage job application') }})</span>,
                <code>show job application</code> <span class="text-muted">({{ __('show job application') }})</span>,
                <code>create job application</code> <span class="text-muted">({{ __('create job application') }})</span>,
                <code>edit job application</code> <span class="text-muted">({{ __('edit job application') }})</span>,
                <code>delete job application</code> <span class="text-muted">({{ __('delete job application') }})</span>
            </li>
            <li>
                <strong>{{ __('Leave (Mobile menu)') }}</strong>:
                <code>manage leave</code> <span class="text-muted">({{ __('manage leave') }})</span>,
                <code>leave approve</code> <span class="text-muted">({{ __('leave approve') }})</span>,
                <code>create leave</code> <span class="text-muted">({{ __('create leave') }})</span>,
                <code>edit leave</code> <span class="text-muted">({{ __('edit leave') }})</span>,
                <code>delete leave</code> <span class="text-muted">({{ __('delete leave') }})</span>
            </li>
            <li>
                <strong>{{ __('Incident (Mobile menu)') }}</strong>:
                <code>manage incident</code> <span class="text-muted">({{ __('manage incident') }})</span>,
                <code>show incident</code> <span class="text-muted">({{ __('show incident') }})</span>
            </li>
            <li>
                <strong>{{ __('Announcements (Mobile menu)') }}</strong>:
                <code>manage note</code> <span class="text-muted">({{ __('manage note') }})</span>,
                <code>show note</code> <span class="text-muted">({{ __('show note') }})</span>,
                <code>create note</code> <span class="text-muted">({{ __('create note') }})</span>,
                <code>edit note</code> <span class="text-muted">({{ __('edit note') }})</span>,
                <code>delete note</code> <span class="text-muted">({{ __('delete note') }})</span>
            </li>
            <li>
                <strong>{{ __('Complainant (Mobile menu)') }}</strong>:
                <code>manage complainant</code> <span class="text-muted">({{ __('manage complainant') }})</span>,
                <code>show complainant</code> <span class="text-muted">({{ __('show complainant') }})</span>,
                <code>create complainant</code> <span class="text-muted">({{ __('create complainant') }})</span>,
                <code>edit complainant</code> <span class="text-muted">({{ __('edit complainant') }})</span>,
                <code>delete complainant</code> <span class="text-muted">({{ __('delete complainant') }})</span>
            </li>
            <li>
                <strong>{{ __('Attendance (Mobile menu)') }}</strong>:
                <code>manage attendance</code> <span class="text-muted">({{ __('manage attendance') }})</span>,
                <code>show attendance</code> <span class="text-muted">({{ __('show attendance') }})</span>
            </li>
            <li>
                <strong>{{ __('Attendance Tracking (Mobile menu)') }}</strong>:
                <code>show attendance missing checkin</code> <span class="text-muted">({{ __('show attendance missing checkin') }})</span>,
                <code>show attendance late absent report</code> <span class="text-muted">({{ __('show attendance late absent report') }})</span>
            </li>
            <li>
                <strong>{{ __('Spot Check (Mobile menu)') }}</strong>:
                <code>manage spot check</code> <span class="text-muted">({{ __('manage spot check') }})</span>,
                <code>show spot check</code> <span class="text-muted">({{ __('show spot check') }})</span>
            </li>
            <li>
                <strong>{{ __('Patrol work (web)') }}</strong>:
                <code>manage patrol work</code> <span class="text-muted">({{ __('manage patrol work') }})</span>,
                <code>show patrol work</code> <span class="text-muted">({{ __('show patrol work') }})</span>,
                <code>create patrol work</code> <span class="text-muted">({{ __('create patrol work') }})</span>,
                <code>edit patrol work</code> <span class="text-muted">({{ __('edit patrol work') }})</span>
            </li>
            <li>
                <strong>{{ __('Site Survey (Mobile menu)') }}</strong>:
                <code>manage patrol site survey</code> <span class="text-muted">({{ __('manage patrol site survey') }})</span>,
                <code>manage patrol work</code> <span class="text-muted">({{ __('manage patrol work') }})</span>,
                <code>manage site survey info</code> <span class="text-muted">({{ __('manage site survey info') }})</span>
            </li>
            <li>
                <strong>{{ __('Stock Requisition (Mobile menu)') }}</strong>:
                <code>manage stock requisition</code> <span class="text-muted">({{ __('manage stock requisition') }})</span>,
                <code>create stock requisition</code> <span class="text-muted">({{ __('create stock requisition') }})</span>,
                <code>edit stock requisition</code> <span class="text-muted">({{ __('edit stock requisition') }})</span>,
                <code>delete stock requisition</code> <span class="text-muted">({{ __('delete stock requisition') }})</span>,
                <code>approve stock requisition</code> <span class="text-muted">({{ __('approve stock requisition') }})</span>,
                <code>disburse stock requisition</code> <span class="text-muted">({{ __('disburse stock requisition') }})</span>
            </li>
            <li>
                <strong>{{ __('Payroll Slip (Mobile menu)') }}</strong>:
                <code>show payroll</code> <span class="text-muted">({{ __('show payroll') }})</span>,
                <code>manage payroll</code> <span class="text-muted">({{ __('manage payroll') }})</span>
            </li>
            <li>
                <strong>{{ __('Withdraw Money (Mobile menu)') }}</strong>:
                <code>approve withdraw money</code> <span class="text-muted">({{ __('approve withdraw money') }})</span>,
                <code>manage withdraw money</code> <span class="text-muted">({{ __('manage withdraw money') }})</span>,
                <code>create withdraw money</code> <span class="text-muted">({{ __('create withdraw money') }})</span>
            </li>
            <li>
                <strong>{{ __('Check-in at Location (Mobile menu)') }}</strong>:
                <code>check-in at location</code> <span class="text-muted">({{ __('check-in at location') }})</span>,
                <code>manage check-in location</code> <span class="text-muted">({{ __('manage check-in location') }})</span>
                {{ __('(and must have assigned locations)') }}
            </li>
        </ul>
    </div>
</details>
