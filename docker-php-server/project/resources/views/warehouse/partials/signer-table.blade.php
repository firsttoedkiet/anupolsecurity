{{-- ช่องลงนามแบบอ่านอย่างเดียวในหน้ารายละเอียด ข้อมูลมาจาก RequisitionSigners, PurchaseRequestSigners, PurchaseOrderSigners หรือ UniformReturnSigners --}}
<div class="table-responsive">
    @include('partials.standard-signature-block', ['slots' => $signers, 'tableId' => $tableId])
</div>
