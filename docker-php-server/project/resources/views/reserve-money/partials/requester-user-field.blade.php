@php
    use Collective\Html\FormFacade as Form;
    $selectedId = old('requester_user_id', $selectedRequesterUserId ?? null);
    $requesterSelectId = $requesterSelectId ?? 'reserve_requester_user_id';
@endphp
<div class="col-md-6">
    {{ Form::label($requesterSelectId, __('ชื่อผู้ขอเบิก'), ['class' => 'form-label']) }}
    {!! Form::select(
        'requester_user_id',
        $reserveRequesters ?? [],
        $selectedId,
        [
            'id' => $requesterSelectId,
            'class' => 'form-control reserve-requester-select wm-reserve-field',
            'data-placeholder' => __('เลือกพนักงาน'),
            'required' => 'required',
        ]
    ) !!}
</div>
@include('reserve-money.partials.requester-user-field-scripts')
