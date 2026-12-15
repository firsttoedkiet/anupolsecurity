@php
    $systemModules = \App\Models\User::$systemModules;
    $selectedPermissions = $assignPermission ?? [];
@endphp
<div class="card-body">
    <div class="row">
        <div class="col-xl-12 col-md-12">
            @foreach ($systemModules as $module)
                @php
                    $trainingSectionTitle = match ($module) {
                        'guard training' => __('Guard training (officer)'),
                        'training' => __('Training LMS'),
                        default => null,
                    };
                @endphp
                @if ($trainingSectionTitle)
                    <div class="col-12">
                        <p class="small fw-semibold text-muted mb-2">{{ $trainingSectionTitle }}</p>
                    </div>
                @endif
                <div class="row">
                    @foreach ($permissionList as $permission)
                        @php
                            $permName = strtolower($permission->name);
                            $modName = strtolower($module);
                            $matches = str_contains($permName, $modName);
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
                            if ($modName === 'contract' && str_contains($permName, 'contract user')) {
                                $matches = false;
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
                            if ($modName === 'guard training' && !str_contains($permName, 'guard training')) {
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
                            if ($modName === 'day off' && !str_contains($permName, 'day off')) {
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
                        @endphp
                        @if ($matches)
                            <div class="form-check custom-chek form-check-inline col-md-2">
                                {{ Form::checkbox('user_permission[]', $permission->id, in_array($permission->id, $selectedPermissions), ['class' => 'form-check-input', 'id' => $module . '_permission' . $permission->id]) }}
                                {{ Form::label($module . '_permission' . $permission->id, ucfirst(__($permission->name)), ['class' => 'form-check-label']) }}
                            </div>
                        @endif
                    @endforeach
                </div>
                <hr>
            @endforeach
        </div>
    </div>
</div>
