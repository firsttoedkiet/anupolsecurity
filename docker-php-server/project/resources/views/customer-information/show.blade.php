@php 
    use App\Services\CustomerInformationService as Cis;
    $mp = $record->manpower_payload ?? [];
    $sp = $record->special_positions_payload ?? [];
    $eq = $record->equipment_payload ?? [];
    $presets = $eq['presets'] ?? [];
    $extras = $eq['extras'] ?? [];
@endphp
@extends('layouts.app')

@section('page-title')
    {{ __('basic customer information title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('customer-information.index') }}">{{ __('basic customer information title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">{{ __('basic customer information title') }}</h5>
                        </div>
                        <div class="col-auto">
                            @if (Gate::check('manage basic customer information'))
                                <a href="{{ route('customer-information.print', $record->id) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="ti ti-printer"></i> {{ __('Print') }}</a>
                            @endif
                            @if (Gate::check('edit basic customer information'))
                                <a href="{{ route('customer-information.edit', $record->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body bg-light">
                    <div class="d-flex justify-content-center">
                        <div class="bg-white p-4 shadow-sm border" style="width: 100%; max-width: 800px;">
                            
                            <style>
                                .bci-doc { font-family: "Sarabun", sans-serif; color:#000; font-size:14px; line-height: 1.5; }
                                .bci-doc .title { text-align:center; font-weight:700; font-size:18px; margin-bottom:15px; }
                                .bci-doc table { width:100%; border-collapse:collapse; margin-bottom:10px;}
                                .bci-doc th,.bci-doc td { border:1px solid #000; padding:4px 6px; vertical-align:middle; text-align:center; }
                                .bci-doc .text-start { text-align:left; }
                                .bci-doc .text-end { text-align:right; }
                                .bci-map { border:1px solid #000; min-height:300px; display:flex; align-items:center; justify-content:center; margin:5px 0 15px 0; }
                                .bci-map img { max-width:100%; max-height:400px; }
                                @media print { 
                                    body { padding: 0; background: #fff; }
                                }
                            </style>

                            <div class="bci-doc">
                                <div class="title">ข้อมูลลูกค้าเบื้องต้น</div>

                                <div style="display: flex; margin-bottom: 5px;">
                                    <div style="white-space: nowrap;">1. ชื่อหน่วยงาน</div>
                                    <div style="flex-grow: 1; border-bottom: 1px dotted #000; margin-left: 5px; padding-left: 5px;">{{ $record->agency_name }}</div>
                                </div>
                                <div style="display: flex; margin-bottom: 5px; align-items: center;">
                                    <div style="white-space: nowrap;">ประเภท</div>
                                    <div style="margin-left: 5px; display: flex; flex-wrap: wrap; gap: 8px;">
                                        <span>{{ $record->site_type_village ? '☑' : '☐' }} หมู่บ้าน</span>
                                        <span>{{ $record->site_type_highrise ? '☑' : '☐' }} อาคารสูง</span>
                                        <span>{{ $record->site_type_factory ? '☑' : '☐' }} โรงงาน</span>
                                        <span>{{ $record->site_type_condo ? '☑' : '☐' }} คอนโด,แมนชั่น</span>
                                        <span style="display: flex; align-items: flex-end;">
                                            {{ $record->site_type_other ? '☑' : '☐' }} อื่นๆ 
                                            <span style="border-bottom: 1px dotted #000; min-width: 150px; display: inline-block; margin-left: 5px; padding-left: 5px; height: 18px;">{{ $record->site_type_other_text }}</span>
                                        </span>
                                    </div>
                                </div>
                                <div style="display: flex; margin-bottom: 5px;">
                                    <div style="white-space: nowrap;">2. ที่อยู่</div>
                                    <div style="flex-grow: 1; border-bottom: 1px dotted #000; margin-left: 5px; padding-left: 5px;">{!! $record->address ? nl2br(e($record->address)) : '' !!}</div>
                                </div>
                                <div style="display: flex; margin-bottom: 5px;">
                                    <div style="white-space: nowrap;">3. ชื่อตัวแทนผู้ว่าจ้าง</div>
                                    <div style="flex-grow: 1; border-bottom: 1px dotted #000; margin-left: 5px; padding-left: 5px;">{{ $record->employer_representative_name }}</div>
                                    <div style="white-space: nowrap; margin-left: 15px;">เบอร์ติดต่อ</div>
                                    <div style="width: 250px; border-bottom: 1px dotted #000; margin-left: 5px; padding-left: 5px;">{{ $record->contact_number }}</div>
                                </div>

                                <div style="margin-top: 10px; margin-bottom: 5px;">ข้อมูลกำลังพลเบื้องต้น</div>
                                <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th rowspan="2" style="width: 20%;">ตำแหน่ง</th>
                                            <th style="width: 15%;">ผลัดกลางวัน</th>
                                            <th style="width: 15%;">ผลัดกลางคืน</th>
                                            <th rowspan="2" style="width: 10%;">จำนวน<br>รวม</th>
                                            <th rowspan="2" style="width: 15%;">ราคา<br>ปัจจุบัน</th>
                                            <th rowspan="2" style="width: 25%;">ปัจจุบันใช้ รปภ. บริษัทอะไร</th>
                                        </tr>
                                        <tr>
                                            <th style="font-weight: normal;">เวลา <span style="border-bottom: 1px dotted #000; display: inline-block; width: 60px;">{{ $mp['supervisor']['day_time'] ?? $mp['guard']['day_time'] ?? '' }}</span></th>
                                            <th style="font-weight: normal;">เวลา <span style="border-bottom: 1px dotted #000; display: inline-block; width: 60px;">{{ $mp['supervisor']['night_time'] ?? $mp['guard']['night_time'] ?? '' }}</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="text-start" style="padding-left: 5px;">{{ (($sup['included'] ?? false) ? '☑' : '☐') }} หัวหน้า</td>
                                            <td>{{ $sup['day_quantity'] ?? '' }}</td>
                                            <td>{{ $sup['night_quantity'] ?? '' }}</td>
                                            <td>{{ $sup['line_total'] ?? '' }}</td>
                                            <td>{{ $sup['current_price'] ?? '' }}</td>
                                            <td rowspan="2" class="text-start" style="vertical-align: top; padding: 5px;">{!! nl2br(e(($mp['current_security_company'] ?? ''))) !!}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-start" style="padding-left: 5px;">{{ (($grd['included'] ?? false) ? '☑' : '☐') }} พนักงาน รปภ.</td>
                                            <td>{{ $grd['day_quantity'] ?? '' }}</td>
                                            <td>{{ $grd['night_quantity'] ?? '' }}</td>
                                            <td>{{ $grd['line_total'] ?? '' }}</td>
                                            <td>{{ $grd['current_price'] ?? '' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-end" style="padding-right: 15px;">รวมทั้งสิ้น</td>
                                            <td>{{ $gt['day_quantity'] ?? '' }}</td>
                                            <td>{{ $gt['night_quantity'] ?? '' }}</td>
                                            <td>{{ $gt['line_total'] ?? '' }}</td>
                                            <td colspan="2" style="border: none;"></td>
                                        </tr>
                                    </tbody>
                                </table>
                                </div>

                                <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th style="width: 15%;">จุดพิเศษ</th>
                                            <th>ผจก.หน่วย</th>
                                            <th>ประชาสัมพันธ์</th>
                                            <th>คอร์แมน</th>
                                            <th>จราจร</th>
                                            <th>ป้อมบัตร</th>
                                            <th class="text-start" style="padding-left: 5px; font-weight: bold;">
                                                อื่นๆ <span style="border-bottom: 1px dotted #000; min-width: 150px; display: inline-block; font-weight: normal; height: 14px;">{{ $sp['other_label'] ?? '' }}</span>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td style="font-weight: bold;">จำนวน</td>
                                            <td>{{ $sp['unit_manager'] ?? '' }}</td>
                                            <td>{{ $sp['pr'] ?? '' }}</td>
                                            <td>{{ $sp['coreman'] ?? '' }}</td>
                                            <td>{{ $sp['traffic'] ?? '' }}</td>
                                            <td>{{ $sp['card_booth'] ?? '' }}</td>
                                            <td>{{ $sp['other_quantity'] ?? '' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                </div>

                                <div style="margin-top: 10px; margin-bottom: 5px;">ข้อมูลอุปกรณ์เบื้องต้น</div>
                                
                                <div style="display: flex; gap: 20px; margin-bottom: 10px;">
                                    @php
                                        $col1 = [
                                            ['slug' => 'walkie_talkie', 'label' => 'วิทยุสื่อสาร', 'unit' => 'เครื่อง'],
                                            ['slug' => 'bicycle', 'label' => 'จักรยาน', 'unit' => 'คัน'],
                                            ['slug' => 'guard_clock', 'label' => 'นาฬิกายาม', 'unit' => 'จุด'],
                                            ['slug' => 'spotlight', 'label' => 'สปอร์ตไลท์', 'unit' => 'ดวง'],
                                            ['slug' => 'undercar_mirror', 'label' => 'กระจกตรวจใต้ท้องรถ', 'unit' => 'อัน'],
                                        ];
                                        $col2 = [
                                            ['slug' => 'traffic_vest', 'label' => 'เสื้อจราจร', 'unit' => 'ตัว'],
                                            ['slug' => 'raincoat', 'label' => 'เสื้อกันฝน', 'unit' => 'ตัว'],
                                            ['slug' => 'boots', 'label' => 'รองเท้าบูท', 'unit' => 'คู่'],
                                            ['slug' => 'light_baton', 'label' => 'กระบองไฟ', 'unit' => 'อัน'],
                                            ['slug' => 'report_book', 'label' => 'สมุดรายงาน', 'unit' => 'เล่ม'],
                                        ];
                                    @endphp
                                    
                                    <div style="flex: 1;">
                                        @foreach ($col1 as $item)
                                            @php $row = $presets[$item['slug']] ?? []; @endphp
                                            <div style="display: flex; align-items: baseline; margin-bottom: 5px;">
                                                <div style="width: 18px;">{{ ($row['included'] ?? false) ? '☑' : '☐' }}</div>
                                                <div style="width: 120px;">{{ $item['label'] }}</div>
                                                <div style="flex-grow: 1; border-bottom: 1px dotted #000; text-align: center; height: 18px;">{{ $row['quantity'] ?? '' }}</div>
                                                <div style="width: 40px; text-align: right;">{{ $item['unit'] }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                    
                                    <div style="flex: 1;">
                                        @foreach ($col2 as $item)
                                            @php $row = $presets[$item['slug']] ?? []; @endphp
                                            <div style="display: flex; align-items: baseline; margin-bottom: 5px;">
                                                <div style="width: 18px;">{{ ($row['included'] ?? false) ? '☑' : '☐' }}</div>
                                                <div style="width: 80px;">{{ $item['label'] }}</div>
                                                <div style="flex-grow: 1; border-bottom: 1px dotted #000; text-align: center; height: 18px;">{{ $row['quantity'] ?? '' }}</div>
                                                <div style="width: 40px; text-align: right;">{{ $item['unit'] }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                    
                                    <div style="flex: 1;">
                                        @for ($i=0; $i<5; $i++)
                                            @php $ex = $extras[$i] ?? []; @endphp
                                            <div style="display: flex; align-items: baseline; margin-bottom: 5px;">
                                                <div style="width: 18px;">{{ ($ex['included'] ?? false) ? '☑' : '☐' }}</div>
                                                <div style="flex-grow: 1; border-bottom: 1px dotted #000; text-align: center; height: 18px;">
                                                    {{ $ex['label'] ?? '' }}{{ isset($ex['quantity']) && $ex['quantity'] !== '' ? ' ('.$ex['quantity'].')' : '' }}
                                                </div>
                                            </div>
                                        @endfor
                                    </div>
                                </div>

                                <div style="margin-top: 5px; margin-bottom: 0px;">แผนที่สถานที่ตั้งหน่วยงาน</div>
                                <div class="bci-map">
                                    @if ($record->agency_map_filename)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(Cis::STORAGE_DIR.'/'.$record->agency_map_filename) }}" alt="">
                                    @endif
                                </div>

                                <div style="display: flex; justify-content: center; gap: 20px; align-items: baseline;">
                                    <div>ผู้สำรวจข้อมูล</div>
                                    <div style="border-bottom: 1px dotted #000; width: 300px; text-align: center; height: 18px;">{{ $record->surveyed_by }}</div>
                                    <div>วันที่</div>
                                    <div style="border-bottom: 1px dotted #000; width: 150px; text-align: center; height: 18px;">{{ btDate($record->surveyed_date, 'd/m/Y') ?? '' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <a href="{{ route('customer-information.index') }}" class="btn btn-outline-secondary">{{ __('Back') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
