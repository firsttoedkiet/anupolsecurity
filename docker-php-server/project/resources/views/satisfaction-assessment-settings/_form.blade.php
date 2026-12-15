@php
    $form = $form ?? null;
    $items = $form && $form->relationLoaded('items') ? $form->items : collect();
    $ratingLevels = $form && $form->relationLoaded('ratingLevels') ? $form->ratingLevels : collect();
    if ($ratingLevels->isEmpty()) {
        $ratingLevels = collect([
            (object)['name' => 'ดีมาก', 'name_en' => 'Very Good', 'score' => 4],
            (object)['name' => 'ดี', 'name_en' => 'Good', 'score' => 3],
            (object)['name' => 'พอใช้', 'name_en' => 'Fair', 'score' => 2],
            (object)['name' => 'ปรับปรุง', 'name_en' => 'Needs Improvement', 'score' => 1],
        ]);
    }
@endphp
<div class="row">
    <div class="form-group col-md-12 mb-3">
        {{ Form::label('name', __('Form Name'), ['class' => 'form-label']) }}
        {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('e.g. Satisfaction Assessment Form'), 'required']) }}
    </div>
    <div class="form-group col-md-12 mb-3">
        {{ Form::label('description', __('Description'), ['class' => 'form-label']) }}
        {{ Form::textarea('description', null, ['class' => 'form-control', 'placeholder' => __('Enter description'), 'rows' => 2]) }}
    </div>
    <div class="form-group col-md-12 mb-4">
        <div class="form-check form-switch">
            {{ Form::checkbox('is_active', 1, optional($form)->is_active ?? true, ['class' => 'form-check-input', 'id' => 'is_active']) }}
            {{ Form::label('is_active', __('Active'), ['class' => 'form-check-label']) }}
        </div>
    </div>
</div>

<h6 class="mb-2 mt-4">{{ __('Rating Levels') }} ({{ __('Satisfaction Assessment') }})</h6>
<p class="text-muted small mb-3">{{ __('Define rating levels: ดีมาก=4, ดี=3, พอใช้=2, ปรับปรุง=1. Max score = items × 4.') }}</p>
<div class="rating_wrapper">
    <div class="rating_list_wrapper">
        @foreach ($ratingLevels as $level)
            <div class="row rating_list align-items-center mb-2">
                <div class="form-group col-md-4">
                    {{ Form::text('rating_name[]', $level->name ?? '', ['class' => 'form-control', 'placeholder' => __('e.g. Very Good')]) }}
                </div>
                <div class="form-group col-md-4">
                    {{ Form::text('rating_name_en[]', $level->name_en ?? '', ['class' => 'form-control', 'placeholder' => __('English name')]) }}
                </div>
                <div class="form-group col-md-3">
                    {{ Form::number('rating_score[]', $level->score ?? 0, ['class' => 'form-control', 'placeholder' => __('Score'), 'min' => 0, 'max' => 10]) }}
                </div>
                <div class="form-group col-md-1">
                    <a href="javascript:void(0)" class="btn btn-outline-danger btn-sm rating_list_remove">
                        <i class="ti ti-trash"></i>
                    </a>
                </div>
            </div>
        @endforeach
        @if ($ratingLevels->isEmpty())
            <div class="row rating_list align-items-center mb-2">
                <div class="form-group col-md-4">
                    {{ Form::text('rating_name[]', 'ดีมาก', ['class' => 'form-control']) }}
                </div>
                <div class="form-group col-md-4">
                    {{ Form::text('rating_name_en[]', 'Very Good', ['class' => 'form-control']) }}
                </div>
                <div class="form-group col-md-3">
                    {{ Form::number('rating_score[]', 4, ['class' => 'form-control', 'min' => 0, 'max' => 10]) }}
                </div>
                <div class="form-group col-md-1">
                    <a href="javascript:void(0)" class="btn btn-outline-danger btn-sm rating_list_remove">
                        <i class="ti ti-trash"></i>
                    </a>
                </div>
            </div>
        @endif
    </div>
    <div class="row mt-2">
        <div class="col-sm-12">
            <a href="javascript:void(0)" class="btn btn-secondary btn-sm rating_clone">
                <i class="ti ti-plus me-1"></i> {{ __('Add Rating Level') }}
            </a>
        </div>
    </div>
</div>

<h6 class="mb-2 mt-4">{{ __('Evaluation Items') }} ({{ __('รายการที่ประเมิน') }})</h6>
<p class="text-muted small mb-3">{{ __('Add evaluation criteria items for satisfaction assessment') }}</p>
<div class="item_wrapper">
    <div class="item_list_wrapper">
        @forelse ($items as $item)
            <div class="row item_list align-items-center mb-2">
                <div class="form-group col-md-5">
                    {{ Form::text('item_title[]', $item->title, ['class' => 'form-control', 'placeholder' => __('Thai')]) }}
                </div>
                <div class="form-group col-md-6">
                    {{ Form::text('item_title_en[]', $item->title_en ?? '', ['class' => 'form-control', 'placeholder' => __('English')]) }}
                </div>
                <div class="form-group col-md-1">
                    <a href="javascript:void(0)" class="btn btn-outline-danger btn-sm item_list_remove">
                        <i class="ti ti-trash"></i>
                    </a>
                </div>
            </div>
        @empty
            <div class="row item_list align-items-center mb-2">
                <div class="form-group col-md-5">
                    {{ Form::text('item_title[]', 'คุณภาพการให้บริการของเจ้าหน้าที่', ['class' => 'form-control']) }}
                </div>
                <div class="form-group col-md-6">
                    {{ Form::text('item_title_en[]', 'Quality of staff service', ['class' => 'form-control']) }}
                </div>
                <div class="form-group col-md-1">
                    <a href="javascript:void(0)" class="btn btn-outline-danger btn-sm item_list_remove">
                        <i class="ti ti-trash"></i>
                    </a>
                </div>
            </div>
        @endforelse
    </div>
    <div class="row mt-2">
        <div class="col-sm-12">
            <a href="javascript:void(0)" class="btn btn-secondary btn-sm item_clone">
                <i class="ti ti-plus me-1"></i> {{ __('Add Evaluation Item') }}
            </a>
        </div>
    </div>
</div>
