<tr class="equipment-row">
    <td class="equipment-no">{{ $no ?? 1 }}</td>
    <td>{!! Form::text('equipment_item[]', $item ?? '', ['class' => 'form-control form-control-sm', 'placeholder' => __('Equipment List')]) !!}</td>
    <td>{!! Form::text('equipment_qty[]', $qty ?? '', ['class' => 'form-control form-control-sm', 'placeholder' => __('Quantity')]) !!}</td>
    <td>{!! Form::text('equipment_remarks[]', $remarks ?? '', ['class' => 'form-control form-control-sm', 'placeholder' => __('Remarks')]) !!}</td>
    <td width="50"><a href="#!" class="text-danger equipment_remove"><i data-feather="trash-2"></i></a></td>
</tr>
