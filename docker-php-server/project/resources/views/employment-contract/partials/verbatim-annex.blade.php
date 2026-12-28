<div class="page-break-before"></div>
@php
    $c = $contract;
    $contract_date_thai = \App\Models\SecurityEmploymentContract::thaiDate($c->contract_date);
    $start_date_thai = \App\Models\SecurityEmploymentContract::thaiDate($c->contract_start_date);
@endphp
<div class="c-title">เอกสารแนบท้ายสัญญา 1</div>
<div style="height: 0.5rem;"></div>
<div class="d-flex mb-4"><div class="flex-grow-1"><div class="mb-1">{{ __("สัญญาเลขที่", [], 'thai') }} {{ $c->contract_no }}</div></div><div style="flex: 0 0 50%; padding-left: 2rem;"><div class="mb-1">{{ __("ทำที่", [], 'thai') }} {{ $c->contractor_company_name }}</div><div>{{ __("วันที่", [], 'thai') }} {{ $contract_date_thai }}</div></div></div>
<div class="c-para">{{ __("เอกสารแนบท้ายสัญญาฉบับนี้ทำขึ้นระหว่าง", [], 'thai') }} {{ $c->contractor_company_name }} {{ __("ตั้งอยู่เลขที่", [], 'thai') }} {{ $c->contractor_address }} {{ __("โดย", [], 'thai') }} {{ $c->contractor_rep_name }} @if($c->contractor_rep_title) {{ $c->contractor_rep_title }} @endif {{ __("ซึ่งต่อไปในสัญญานี้เรียกว่า", [], 'thai') }} “{{ __("ผู้รับจ้าง", [], 'thai') }}” {{ __("ฝ่ายหนึ่งกับ", [], 'thai') }} {{ $c->employer_name_with_site }} {{ __("สำนักงานใหญ่ตั้งอยู่เลขที่", [], 'thai') }} {{ $c->employer_address }} {{ __("โดย", [], 'thai') }} {{ $c->employer_rep_name }} @if($c->employer_rep_title) {{ $c->employer_rep_title }} @endif {{ __("ซึ่งต่อไปในสัญญานี้เรียกว่า", [], 'thai') }} “{{ __("ผู้ว่าจ้าง", [], 'thai') }}” {{ __("ฝ่ายหนึ่ง", [], 'thai') }}</div>
<div class="c-para">{{ __("ตามที่ “ผู้ว่าจ้าง” และ “ผู้รับจ้าง” ตกลงทำสัญญาว่าจ้างรักษาความปลอดภัย เลขที่สัญญา", [], 'thai') }} {{ $c->contract_no }} {{ __("ฉบับลงวันที่", [], 'thai') }} {{ $contract_date_thai }} (“{{ __("สัญญาจ้างรักษาความปลอดภัย", [], 'thai') }}”) {{ __("โดยมีวัตถุประสงค์เพื่อบริการรักษาความปลอดภัย ณ สถานที่ของผู้ว่าจ้าง พื้นที่อาคาร", [], 'thai') }} {{ $c->site_location_detail }}</div>
<div class="c-para">คู่สัญญาทั้งสองฝ่ายตกลงแก้ไขเพิ่มเติมรายละเอียดของสัญญาจ้างรักษาความปลอดภัย ในเอกสารแนบท้ายสัญญาฉบับนี้ โดยยึดถือผูกพันข้อความดังต่อไปนี้</div>
<div style="page-break-inside: avoid; break-inside: avoid; display: block;"><div class="c-list"><div class="c-num">1.</div><div class="c-text">เพิ่มข้อ 5.3 ในสัญญาต้นฉบับ ที่ตกหล่นในสัญญาว่าจ้างงานบริการรักษาความปลอดภัย มีรายละเอียด ตามข้างล่างนี้</div></div></div>
<div class="c-para">5.3 ผู้ว่าจ้างตกลงชำระค่าจ้างให้แก่ผู้รับจ้าง ภายในไม่เกินวันที่ 15 ของเดือนถัดจากการปฏิบัติหน้าที่ของพนักงานรักษาความปลอดภัยที่ได้ผ่านพ้นไปแล้ว โดยผู้รับจ้างจะส่งใบเรียกเก็บค่าจ้างทุกวันที่ 25 ของเดือน และเงินค่าจ้างดังกล่าวผู้ว่าจ้างจะใช้สิทธิยึดหน่วง หรือถ่วงเวลาไว้เกินกว่ากำหนด หรือจะนำไปหักกลบลบหนี้อย่างอื่นไม่ได้เว้นแต่จะได้รับคำยินยอมจากผู้รับจ้างเป็นลายลักษณ์อักษร</div>
<div style="page-break-inside: avoid; break-inside: avoid; display: block;"><div class="c-list"><div class="c-num">2.</div><div class="c-text">เอกสารแนบท้ายสัญญาฉบับนี้ มีผลบังคับใช้นับแต่วันที่ {{ $start_date_thai }} จนถึงวันที่คู่สัญญาทั้งสองฝ่ายยกเลิกข้อกำหนดในสัญญารักษาความปลอดภัย เว้นแต่มีการยุติซึ่งเกิดจากการบอกเลิกสัญญาก่อนกำหนด</div></div></div>
<div style="page-break-inside: avoid; break-inside: avoid; display: block;"><div class="c-list"><div class="c-num">3.</div><div class="c-text">คู่สัญญาทั้งสองฝ่ายตกลงให้ข้อกำหนดอื่นนอกเหนือจากเอกสารแนบท้ายสัญญาฉบับนี้มีผลผูกพันและเป็นไปตามสัญญาจ้างรักษาความปลอดภัยระหว่างคู่สัญญาทั้งสองฝ่ายทุกประการ</div></div></div>
<div style="page-break-inside: avoid; break-inside: avoid; display: block;"><div class="c-list"><div class="c-num">4.</div><div class="c-text">เอกสารแนบท้ายนี้ ถือเป็นส่วนหนึ่งของสัญญาจ้างรักษาความปลอดภัย หากข้อความในสัญญาดังกล่าวกับเอกสารแนบท้ายสัญญาฉบับนี้มีข้อความขัดหรือแย้งกัน ให้ยึดถือตามข้อความในเอกสารแนบท้ายสัญญาฉบับนี้</div></div></div>
<div class="c-para">เอกสารแนบท้ายสัญญาฉบับนี้ทำขึ้นเป็น 2 (สอง) ฉบับ คู่สัญญาทั้งสองฝ่ายได้อ่านและเข้าใจข้อความโดยตลอดดีแล้ว และรับรองว่าถูกต้องตรงตามความประสงค์ของคู่สัญญาทั้งสองฝ่าย จึงลงลายมือชื่อและประทับตราสำคัญ (ถ้ามี) ไว้เป็นหลักฐานต่อหน้าพยานเป็นสำคัญ และต่างฝ่ายต่างยึดไว้ฝ่ายละฉบับ</div>
<div style="height: 0.5rem;"></div>

@include("employment-contract.partials.signatures")
