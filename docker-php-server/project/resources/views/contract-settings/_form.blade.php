@php
    $item = $item ?? null;
    $defaults = $defaults ?? [];
    $clauses = ($item && $item->relationLoaded('clauseItems')) ? $item->clauseItems : collect(($defaults['clause_items'] ?? []))->map(function($c) {
        $o = new \stdClass();
        $o->title = $c['title'] ?? '';
        $o->content = $c['content'] ?? '';
        return $o;
    });
@endphp
<div class="form-group col-md-12 mb-3">
    {{ Form::label('name', __('Template Name'), ['class' => 'form-label']) }}
    {{ Form::text('name', optional($item)->name ?? old('name'), ['class' => 'form-control', 'placeholder' => __('e.g. Standard contract template')]) }}
</div>

<h6 class="mb-3">{{ __('Clause 2. Working Days and Hours') }}</h6>
<div class="form-group col-md-12 mb-2">
    {{ Form::label('contract_clause_2_1', '2.1', ['class' => 'form-label']) }}
    {{ Form::text('contract_clause_2_1', optional($item)->contract_clause_2_1 ?? old('contract_clause_2_1') ?? ($defaults['clause_2_1'] ?? ''), ['class' => 'form-control', 'placeholder' => __('8 hours normal working time')]) }}
</div>
<div class="form-group col-md-12 mb-2">
    {{ Form::label('contract_clause_2_2', '2.2', ['class' => 'form-label']) }}
    {{ Form::text('contract_clause_2_2', optional($item)->contract_clause_2_2 ?? old('contract_clause_2_2') ?? ($defaults['clause_2_2'] ?? ''), ['class' => 'form-control', 'placeholder' => __('1 hour break')]) }}
</div>
<div class="form-group col-md-12 mb-2">
    {{ Form::label('contract_clause_2_3', '2.3', ['class' => 'form-label']) }}
    {{ Form::text('contract_clause_2_3', optional($item)->contract_clause_2_3 ?? old('contract_clause_2_3') ?? ($defaults['clause_2_3'] ?? ''), ['class' => 'form-control', 'placeholder' => __('3 hours overtime work')]) }}
</div>
<div class="form-group col-md-12 mb-2">
    {{ Form::label('contract_clause_2_4', '2.4', ['class' => 'form-label']) }}
    {{ Form::text('contract_clause_2_4', optional($item)->contract_clause_2_4 ?? old('contract_clause_2_4') ?? ($defaults['clause_2_4'] ?? ''), ['class' => 'form-control', 'placeholder' => __('6 working days per week')]) }}
</div>
<div class="form-group col-md-12 mb-3">
    {{ Form::label('contract_clause_2_5', '2.5', ['class' => 'form-label']) }}
    {{ Form::textarea('contract_clause_2_5', optional($item)->contract_clause_2_5 ?? old('contract_clause_2_5') ?? ($defaults['clause_2_5'] ?? ''), ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Days off')]) }}
</div>

<h6 class="mb-2 mt-4">{{ __('Clause 3. Transfer Request by Permanent Unit') }}</h6>
<div class="form-group col-md-12 mb-4">
    {{ Form::textarea('contract_clause3_transfer', optional($item)->contract_clause3_transfer ?? old('contract_clause3_transfer') ?? ($defaults['clause_3'] ?? ''), ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('Due to employee work deficiency...')]) }}
</div>

<h6 class="mb-3 mt-4">{{ __('Contract Clauses (add/remove)') }}</h6>
<div class="clause_wrapper">
    <div class="clause_list_wrapper">
        @forelse ($clauses as $clause)
            <div class="row clause_list align-items-start mb-3">
                <div class="form-group col-md-3">
                    {{ Form::label('clause_title', __('Title'), ['class' => 'form-label']) }}
                    {{ Form::text('clause_title[]', $clause->title, ['class' => 'form-control', 'placeholder' => __('e.g. Clause 4')]) }}
                </div>
                <div class="form-group col-md-8">
                    {{ Form::label('clause_content', __('Content'), ['class' => 'form-label']) }}
                    {{ Form::textarea('clause_content[]', $clause->content, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Enter content')]) }}
                </div>
                <div class="form-group col-md-1 align-self-end pb-2">
                    <a href="javascript:void(0)" class="btn btn-outline-danger btn-sm clause_list_remove">
                        <i class="ti ti-trash"></i>
                    </a>
                </div>
            </div>
        @empty
            <div class="row clause_list align-items-start mb-3">
                <div class="form-group col-md-3">
                    {{ Form::label('clause_title', __('Title'), ['class' => 'form-label']) }}
                    {{ Form::text('clause_title[]', '', ['class' => 'form-control', 'placeholder' => __('e.g. Clause 4')]) }}
                </div>
                <div class="form-group col-md-8">
                    {{ Form::label('clause_content', __('Content'), ['class' => 'form-label']) }}
                    {{ Form::textarea('clause_content[]', '', ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Enter content')]) }}
                </div>
                <div class="form-group col-md-1 align-self-end pb-2">
                    <a href="javascript:void(0)" class="btn btn-outline-danger btn-sm clause_list_remove">
                        <i class="ti ti-trash"></i>
                    </a>
                </div>
            </div>
        @endforelse
    </div>
    <div class="row mt-2">
        <div class="col-sm-12">
            <a href="javascript:void(0)" class="btn btn-secondary btn-sm clause_clone">
                <i class="ti ti-plus me-1"></i> {{ __('Add Clause') }}
            </a>
        </div>
    </div>
</div>

<h6 class="mb-2 mt-4">{{ __('Closing Statement') }}</h6>
<div class="form-group col-md-12 mb-3">
    {{ Form::textarea('contract_clause_closing', optional($item)->contract_clause_closing ?? old('contract_clause_closing') ?? ($defaults['closing'] ?? ''), ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('Any other conditions not specified...')]) }}
</div>

<h6 class="mb-3 mt-4">{{ __('Additional Contract Content (if any)') }}</h6>
<div class="form-group col-md-12 mb-3">
    {{ Form::textarea('contract', optional($item)->contract ?? old('contract'), ['class' => 'form-control mb-2', 'placeholder' => __('Enter contract'), 'id' => 'contract_sec']) }}
</div>
