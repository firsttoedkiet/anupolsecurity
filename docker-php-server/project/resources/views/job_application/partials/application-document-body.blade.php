@php
$paperFormTitle = $paperFormTitle ?? 'ใบสมัครงาน';
$historyDocumentEndAtEducation = $historyDocumentEndAtEducation ?? false;
@endphp

            <!-- Paper Form Layout -->
            <style>
                .paper-form {
                    font-family: "Sarabun", sans-serif;
                    color: #000;
                    line-height: 1.8;
                    position: relative;
                    font-size: 12px;
                }
                .paper-form table thead th { color: #000; }

                .paper-row {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: baseline;
                    margin-bottom: 5px;
                }

                .paper-label {
                    white-space: nowrap;
                    margin-right: 5px;
                }

                .paper-input {
                    border-bottom: 1px dotted #000;
                    padding: 0 5px;
                    flex-grow: 1;
                    text-align: left;
                    font-weight: bold;
                    min-width: 50px;
                }

                .paper-input.flexible {
                    flex-grow: 1;
                }

                .paper-input.fixed-small {
                    flex-grow: 0;
                    width: 100px;
                }

                .paper-input.fixed-medium {
                    flex-grow: 0;
                    width: 200px;
                }

                .photo-box {
                    position: absolute;
                    top: 0;
                    right: 0;
                    width: 3.5cm;
                    height: 4.5cm;
                    border: 1px solid #000;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    text-align: center;
                    font-size: 0.7rem;
                    background-color: #fff;
                    z-index: 10;
                }

                .photo-box img {
                    width: 90%;
                    height: 90%;
                    object-fit: cover;
                }

                .checkbox-square {
                    display: inline-block;
                    width: 16px;
                    height: 16px;
                    border: 1px solid #000;
                    margin-right: 5px;
                    vertical-align: middle;
                    position: relative;
                }

                .checkbox-square.checked::after {
                    content: "✓";
                    position: absolute;
                    top: -4px;
                    left: 1px;
                    font-size: 12px;
                    font-weight: bold;
                }

                h3.form-title {
                    text-align: center;
                    text-decoration: underline;
                    font-weight: bold;
                    margin-bottom: 20px;
                }

                .paper-form .history-document-signature {
                    margin-top: 1.75rem;
                }
                .paper-form .history-document-signature__cert {
                    text-align: center;
                    margin-bottom: 1.5rem;
                }
                .paper-form .history-document-signature__block {
                    text-align: center;
                    max-width: 280px;
                    margin-left: auto;
                }
                .paper-form .history-document-signature__line {
                    min-height: 40px;
                    border-bottom: none;
                    margin-bottom: 0.4rem;
                    position: relative;
                }
                .paper-form .history-document-signature__name,
                .paper-form .history-document-signature__title {
                    margin: 0.3rem 0;
                    line-height: 1.45;
                }

                @media print {
                    .no-print {
                        display: none !important;
                    }

                    .card {
                        border: none !important;
                        box-shadow: none !important;
                    }

                    .card-body {
                        padding: 0 !important;
                    }
                }
            </style>

            <div class="card bg-white">
                <div class="card-body p-4 paper-form">

                    <h3 class="form-title">{{ $paperFormTitle }}</h3>

                    <!-- Photo Box -->
                    <div class="photo-box">
                        @if ($application->photo)
                            <img src="{{ asset('storage/' . $application->photo) }}" alt="Photo">
                        @else
                            ติดรูป 1 1/2 <br> นิ้ว
                        @endif
                    </div>

                    @if (empty($hideApplicationApplyFields))
                        <!-- Row 1: Position -->
                        <div class="paper-row" style="margin-right: 4cm;"> <!-- Spacer for photo -->
                            <span class="paper-label">สมัครตำแหน่ง</span>
                            <div class="paper-input">
                                {{ $guardTypes[$application->position] ?? ($application->position ?? '-') }}</div>
                        </div>

                        <!-- Row 2: Salary -->
                        <div class="paper-row" style="margin-right: 4cm;">
                            <span class="paper-label">ค่าตอบแทนที่ต้องการ</span>
                            <div class="paper-input fixed-medium">
                                {{ $application->expected_salary ? number_format($application->expected_salary) : '-' }}</div>
                            <span class="paper-label ms-1">บาท/เดือน</span>
                        </div>
                    @endif

                    <!-- Row 3: Name -->
                    <div class="paper-row" style="margin-right: 4cm;">
                        <span class="paper-label">ชื่อ</span>
                        <div class="paper-input">{{ $application->first_name ?? ($application->applicant_name ?? '-') }}
                        </div>
                        <span class="paper-label ms-2">นามสกุล</span>
                        <div class="paper-input">{{ $application->last_name ?? '-' }}</div>
                        @if (empty($hideApplicationApplyFields))
                            <span class="paper-label ms-2">ชื่อเล่น</span>
                            <div class="paper-input">{{ $application->nickname ?? '-' }}</div>
                        @endif
                    </div>

                    <!-- Row 4: Age, Birth, Nationality, Religion -->
                    <div class="paper-row" style="margin-right: 4cm;">
                        <span class="paper-label">อายุ</span>
                        <div class="paper-input fixed-small" style="width: 50px;">{{ $application->age ?? '-' }}</div>
                        <span class="paper-label">ปี</span>

                        <span class="paper-label ms-2">เกิดวันที่</span>
                        <div class="paper-input">
                            {{ $application->date_of_birth ? dateFormatWithEra($application->date_of_birth) : '-' }}</div>

                        <span class="paper-label ms-2">สัญชาติ</span>
                        <div class="paper-input">{{ $application->nationality ?? '-' }}</div>

                        <span class="paper-label ms-2">ศาสนา</span>
                        <div class="paper-input">{{ $application->religion ?? '-' }}</div>
                    </div>

                    <!-- Row 4: ID Card -->
                    <div class="paper-row">
                        <span class="paper-label">บัตรประชาชนเลขที่</span>
                        <div class="paper-input">{{ $application->id_card_number ?? '-' }}</div>
                        <span class="paper-label ms-2">ออกให้ ณ อำเภอ</span>
                        <div class="paper-input">{{ $application->id_card_issued_place ?? '-' }}</div>
                        <!-- Assuming Province is part of place or separate, using generic space if no data -->
                        <span class="paper-label ms-2">จังหวัด</span>
                        <div class="paper-input">{{ $application->registered_province ?? '-' }}</div>
                        <!-- Fallback or specific field if exists -->
                    </div>

                    <!-- Row 5: ID Dates -->
                    <div class="paper-row">
                        <span class="paper-label">วันที่ออกบัตร</span>
                        <div class="paper-input fixed-medium">
                            {{ $application->id_card_issued_date ? dateFormatWithEra($application->id_card_issued_date) : '-' }}
                        </div>
                        <span class="paper-label ms-2">วันหมดอายุ</span>
                        <div class="paper-input fixed-medium">
                            {{ $application->id_card_expiry_date ? dateFormatWithEra($application->id_card_expiry_date) : '-' }}
                        </div>
                    </div>

                    <!-- Row 6: Registered Address -->
                    <div class="paper-row">
                        <span class="paper-label">ที่อยู่ตามทะเบียนบ้าน บ้านเลขที่</span>
                        <div class="paper-input fixed-small">{{ $application->registered_house_number ?? '-' }}</div>
                        <span class="paper-label ms-2">หมู่ที่</span>
                        <div class="paper-input fixed-small" style="width: 60px;">{{ $application->registered_moo ?? '-' }}
                        </div>
                        <span class="paper-label ms-2">ถนน/ซอย</span>
                        <div class="paper-input">{{ $application->registered_road ?? '-' }}</div>
                        <span class="paper-label ms-2">ตำบล/แขวง</span>
                        <div class="paper-input">{{ $application->registered_subdistrict ?? '-' }}</div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">อำเภอ/เขต</span>
                        <div class="paper-input">{{ $application->registered_district ?? '-' }}</div>
                        <span class="paper-label ms-2">จังหวัด</span>
                        <div class="paper-input">{{ $application->registered_province ?? '-' }}</div>
                        <span class="paper-label ms-2">โทร</span>
                        <div class="paper-input">{{ $formatPhone($application->registered_phone) }}</div>
                    </div>

                    <!-- Row 7: Father -->
                    <div class="paper-row mt-2">
                        <span class="paper-label">ชื่อบิดา</span>
                        <div class="paper-input">{{ $application->father_first_name ?? '' }}</div>
                        <span class="paper-label ms-2">นามสกุล</span>
                        <div class="paper-input">{{ $application->father_last_name ?? '' }}</div>
                        <span class="paper-label ms-2">บ้านเลขที่</span>
                        <div class="paper-input">{{ $fatherAddr['house'] }}</div>
                        <span class="paper-label ms-2">หมู่ที่</span>
                        <div class="paper-input fixed-small" style="width: 60px;">{{ $fatherAddr['moo'] }}</div>
                        <span class="paper-label ms-2">ถนน/ซอย</span>
                        <div class="paper-input">{{ $fatherAddr['road'] }}</div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">ตำบล/แขวง</span>
                        <div class="paper-input">{{ $fatherAddr['subdistrict'] }}</div>
                        <span class="paper-label ms-2">อำเภอ/เขต</span>
                        <div class="paper-input">{{ $fatherAddr['district'] }}</div>
                        <span class="paper-label ms-2">จังหวัด</span>
                        <div class="paper-input">{{ $fatherAddr['province'] }}</div>
                        <span class="paper-label ms-2">โทร</span>
                        <div class="paper-input">{{ $formatPhone($application->father_phone) }}</div>
                    </div>

                    <!-- Row 8: Mother -->
                    <div class="paper-row mt-2">
                        <span class="paper-label">ชื่อมารดา</span>
                        <div class="paper-input">{{ $application->mother_first_name ?? '' }}</div>
                        <span class="paper-label ms-2">นามสกุล</span>
                        <div class="paper-input">{{ $application->mother_last_name ?? '' }}</div>
                        <span class="paper-label ms-2">บ้านเลขที่</span>
                        <div class="paper-input">{{ $motherAddr['house'] }}</div>
                        <span class="paper-label ms-2">หมู่ที่</span>
                        <div class="paper-input fixed-small" style="width: 60px;">{{ $motherAddr['moo'] }}</div>
                        <span class="paper-label ms-2">ถนน/ซอย</span>
                        <div class="paper-input">{{ $motherAddr['road'] }}</div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">ตำบล/แขวง</span>
                        <div class="paper-input">{{ $motherAddr['subdistrict'] }}</div>
                        <span class="paper-label ms-2">อำเภอ/เขต</span>
                        <div class="paper-input">{{ $motherAddr['district'] }}</div>
                        <span class="paper-label ms-2">จังหวัด</span>
                        <div class="paper-input">{{ $motherAddr['province'] }}</div>
                        <span class="paper-label ms-2">โทร</span>
                        <div class="paper-input">{{ $formatPhone($application->mother_phone) }}</div>
                    </div>


                    @if (! $historyDocumentEndAtEducation)
                    <!-- Row 9: Spouse -->
                    <div class="paper-row mt-2">
                        <span class="paper-label">ชื่อ - นามสกุล สามี / ภรรยา (นาย / นาง / นางสาว )</span>
                        <div class="paper-input">
                            {{ $application->spouse_first_name ?? '' }} {{ $application->spouse_last_name ?? '' }}
                        </div>
                        <span class="paper-label ms-2">นามสกุล</span>
                        <div class="paper-input">{{ $application->spouse_last_name ?? '' }}</div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">บ้านเลขที่</span>
                        <div class="paper-input">{{ $spouseAddr['house'] }}</div>
                        <span class="paper-label ms-2">หมู่ที่</span>
                        <div class="paper-input fixed-small" style="width: 60px;">{{ $spouseAddr['moo'] }}</div>
                        <span class="paper-label ms-2">ถนน/ซอย</span>
                        <div class="paper-input">{{ $spouseAddr['road'] }}</div>
                        <span class="paper-label ms-2">ตำบล/แขวง</span>
                        <div class="paper-input">{{ $spouseAddr['subdistrict'] }}</div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">อำเภอ/เขต</span>
                        <div class="paper-input">{{ $spouseAddr['district'] }}</div>
                        <span class="paper-label ms-2">จังหวัด</span>
                        <div class="paper-input">{{ $spouseAddr['province'] }}</div>
                        <span class="paper-label ms-2">โทร</span>
                        <div class="paper-input">{{ $formatPhone($application->spouse_phone) }}</div>
                    </div>

                    <!-- Row 10: Emergency Contact -->
                    <div class="paper-row mt-2">
                        <span class="paper-label">บุคคลที่สามารถติดต่อได้ที่ไม่ใช่ญาติ ชื่อ</span>
                        <div class="paper-input">{{ $application->emergency_contact_first_name ?? '-' }}</div>
                        <span class="paper-label ms-2">นามสกุล</span>
                        <div class="paper-input">{{ $application->emergency_contact_last_name ?? '-' }}</div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">บ้านเลขที่</span>
                        <div class="paper-input">{{ $emergencyAddr['house'] }}</div>
                        <span class="paper-label ms-2">หมู่ที่</span>
                        <div class="paper-input fixed-small" style="width: 50px;">{{ $emergencyAddr['moo'] }}</div>
                        <span class="paper-label ms-2">ถนน/ซอย</span>
                        <div class="paper-input">{{ $emergencyAddr['road'] }}</div>
                        <span class="paper-label ms-2">ตำบล/แขวง</span>
                        <div class="paper-input">{{ $emergencyAddr['subdistrict'] }}</div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">อำเภอ/เขต</span>
                        <div class="paper-input">{{ $emergencyAddr['district'] }}</div>
                        <span class="paper-label ms-2">จังหวัด</span>
                        <div class="paper-input">{{ $emergencyAddr['province'] }}</div>
                        <span class="paper-label ms-2">โทร</span>
                        <div class="paper-input">{{ $formatPhone($application->emergency_contact_phone) }}</div>
                    </div>

                    <!-- Row 11: Military Status -->
                    <div class="paper-row mt-3">
                        <span class="paper-label" style="min-width: 150px;">สถานภาพทางทหาร</span>

                        <div class="me-4">
                            <span
                                class="checkbox-square {{ $application->military_status == 'exempted' || $application->military_status == 'completed' ? 'checked' : '' }}"></span>
                            เป็นทหารมาแล้ว
                        </div>

                        <div>
                            <span
                                class="checkbox-square {{ $application->military_status == 'not_completed' ? 'checked' : '' }}"></span>
                            ยังไม่เป็นทหารเพราะ
                            <span
                                style="border-bottom: 1px dotted #000; padding: 0 5px; display:inline-block; min-width: 100px;">
                                {{ $application->military_status == 'not_completed' ? $application->military_reason : '' }}
                            </span>
                        </div>
                    </div>

                    <!-- Row 12: Marital Status -->
                    <div class="paper-row mt-2">
                        <span class="paper-label" style="min-width: 150px;">สถานภาพ</span>

                        <div class="me-4">
                            <span
                                class="checkbox-square {{ $application->marital_status == 'single' ? 'checked' : '' }}"></span>
                            โสด
                        </div>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ $application->marital_status == 'married' ? 'checked' : '' }}"></span>
                            แต่งงาน
                        </div>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ $application->marital_status == 'divorced' ? 'checked' : '' }}"></span>
                            หย่า
                        </div>
                        <div>
                            <span
                                class="checkbox-square {{ $application->marital_status == 'other' ? 'checked' : '' }}"></span>
                            อื่น ๆ ระบุ
                            <span
                                style="border-bottom: 1px dotted #000; padding: 0 5px; display:inline-block; min-width: 100px;">
                                {{ $application->marital_status == 'other' ? $application->marital_status_other : '' }}
                            </span>
                        </div>
                    </div>
                    @endif

                    <!-- Row 13: Education -->
                    <div class="paper-row mt-2">
                        <span class="paper-label">ประวัติระดับการศึกษาสูงสุด</span>
                        <div class="paper-input">
                            {{ $application->education_level ? \App\Models\JobApplication::getEducationLevelOptions()[$application->education_level] : '-' }}
                        </div>
                        <span class="paper-label ms-2">สถานศึกษา</span>
                        <div class="paper-input">{{ $application->education_institution ?? '-' }}</div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">จบการศึกษาเมื่อ พ.ศ.</span>
                        <div class="paper-input fixed-medium">{{ $application->education_graduation_year ?? '-' }}</div>
                        <span class="paper-label ms-2">อำเภอ</span>
                        <div class="paper-input">{{ $application->education_district ?? '-' }}</div>
                        <span class="paper-label ms-2">จังหวัด</span>
                        <div class="paper-input">{{ $application->education_province ?? '-' }}</div>
                    </div>

                    @if ($historyDocumentEndAtEducation)
                        @include('guard.partials.history-document-signature')
                    @endif

                    @if (! $historyDocumentEndAtEducation)
                    <!-- Row 14: Experience -->
                    <div class="mt-3">
                        <div class="form-label fw-bold">ประสบการณ์ทำงาน</div>
                        @php
                            $experiences = $application->work_experiences ?? [];
                            // Ensure at least 3 rows for lines
                            while (count($experiences) < 3) {
                                $experiences[] = ['company_name' => '', 'position' => '', 'duration' => ''];
                            }
                        @endphp

                        @foreach (array_slice($experiences, 0, 3) as $key => $exp)
                            <div class="paper-row">
                                <span class="paper-label">{{ $key + 1 }}. บริษัท</span>
                                <div class="paper-input">{{ $exp['company_name'] ?? '' }}</div>
                                <span class="paper-label ms-2">ตำแหน่ง</span>
                                <div class="paper-input">{{ $exp['position'] ?? '' }}</div>
                                <span class="paper-label ms-2">ระยะเวลา</span>
                                <div class="paper-input fixed-medium text-center">
                                    {{ $exp['duration'] ?? '' }}</div>
                            </div>
                        @endforeach
                    </div>
                    <br><br><br><br><br>
                    <!-- Vehicle Type -->
                    <div class="paper-row mt-3">
                        <span class="paper-label" style="min-width: 150px;">ปัจจุบันใช้รถประเภท</span>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ !$application->vehicle_type || $application->vehicle_type == 'none' ? 'checked' : '' }}"></span>
                            ไม่มี
                        </div>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ $application->vehicle_type == 'motorcycle' ? 'checked' : '' }}"></span>
                            รถจักรยานยนต์
                        </div>
                        <div>
                            <span
                                class="checkbox-square {{ $application->vehicle_type == 'car' || $application->vehicle_type == 'other' ? 'checked' : '' }}"></span>
                            รถยนต์ส่วนบุคคล/อื่น ๆ
                            @if ($application->vehicle_type == 'other' && $application->vehicle_type_other)
                                <span
                                    style="border-bottom: 1px dotted #000; padding: 0 5px;">{{ $application->vehicle_type_other }}</span>
                            @else
                                ..............................
                            @endif
                        </div>
                    </div>

                    <!-- Driving License -->
                    <div class="paper-row">
                        <span class="paper-label" style="min-width: 150px;">มีใบอนุญาตขับขี่รถยนต์</span>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ !$application->driving_license_type || $application->driving_license_type == 'none' ? 'checked' : '' }}"></span>
                            ไม่มี
                        </div>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ $application->driving_license_type == 'motorcycle' ? 'checked' : '' }}"></span>
                            รถจักรยานยนต์
                        </div>
                        <div>
                            <span
                                class="checkbox-square {{ $application->driving_license_type == 'car' || $application->driving_license_type == 'other' ? 'checked' : '' }}"></span>
                            รถยนต์ส่วนบุคคล/อื่น ๆ
                            @if ($application->driving_license_type == 'other' && $application->driving_license_type_other)
                                <span
                                    style="border-bottom: 1px dotted #000; padding: 0 5px;">{{ $application->driving_license_type_other }}</span>
                            @else
                                ..............................
                            @endif
                        </div>
                    </div>

                    <!-- Chronic Disease -->
                    <div class="paper-row">
                        <span class="paper-label" style="min-width: 150px;">โรคประจำตัว</span>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ !$application->chronic_disease || $application->chronic_disease == 'no' ? 'checked' : '' }}"></span>
                            ไม่มี
                        </div>
                        <div>
                            <span
                                class="checkbox-square {{ $application->chronic_disease == 'yes' ? 'checked' : '' }}"></span>
                            มีโรค
                            <span
                                style="border-bottom: 1px dotted #000; padding: 0 5px; min-width: 200px; display: inline-block;">
                                {{ $application->chronic_disease == 'yes' ? $application->chronic_disease_detail : '' }}
                            </span>
                        </div>
                    </div>

                    <!-- Drugs -->
                    <div class="paper-row">
                        <span class="paper-label" style="min-width: 150px;">ยาเสพติด</span>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ !$application->drug_use || $application->drug_use == 'no' ? 'checked' : '' }}"></span>
                            ไม่ติด
                        </div>
                        <div>
                            <span class="checkbox-square {{ $application->drug_use == 'yes' ? 'checked' : '' }}"></span>
                            ติด ประเภท
                            <span
                                style="border-bottom: 1px dotted #000; padding: 0 5px; min-width: 200px; display: inline-block;">
                                {{ $application->drug_use == 'yes' ? $application->drug_use_detail : '' }}
                            </span>
                        </div>
                    </div>

                    <!-- Alcohol -->
                    <div class="paper-row">
                        <span class="paper-label" style="min-width: 150px;">การดื่มสุรา</span>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ !$application->alcohol_consumption || $application->alcohol_consumption == 'no' ? 'checked' : '' }}"></span>
                            ไม่ดื่ม
                        </div>
                        <div>
                            <span
                                class="checkbox-square {{ $application->alcohol_consumption && $application->alcohol_consumption != 'no' ? 'checked' : '' }}"></span>
                            ดื่ม (ทุกวัน / บางครั้ง / มีงานสังสรรค์ )
                            @if ($application->alcohol_consumption && $application->alcohol_consumption != 'no')
                                <span
                                    class="ms-2 fw-bold">[{{ \App\Models\JobApplication::getAlcoholConsumptionOptions()[$application->alcohol_consumption] ?? '' }}]</span>
                            @endif
                        </div>
                    </div>

                    <!-- Smoking -->
                    <div class="paper-row">
                        <span class="paper-label" style="min-width: 150px;">การสูบบุหรี่</span>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ !$application->smoking || $application->smoking == 'no' ? 'checked' : '' }}"></span>
                            ไม่สูบ
                        </div>
                        <div>
                            <span class="checkbox-square {{ $application->smoking == 'yes' ? 'checked' : '' }}"></span>
                            สูบ (1ซอง/วัน / 2ซอง/วัน / บางครั้งไม่มาก)
                            @if ($application->smoking == 'yes')
                                <span class="ms-2 fw-bold"
                                    style="border-bottom: 1px dotted #000;">{{ $application->smoking_detail }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Criminal Record -->
                    <div class="paper-row">
                        <span class="paper-label" style="min-width: 150px;">ต้องโทษคดีอาญา หรือไม่</span>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ !$application->criminal_record || $application->criminal_record == 'no' ? 'checked' : '' }}"></span>
                            ไม่เคย
                        </div>
                        <div>
                            <span
                                class="checkbox-square {{ $application->criminal_record == 'yes' ? 'checked' : '' }}"></span>
                            เคย คดี
                            <span
                                style="border-bottom: 1px dotted #000; padding: 0 5px; min-width: 150px; display: inline-block;">
                                {{ $application->criminal_record == 'yes' ? $application->criminal_details : '' }}
                            </span>
                            ผลคดี
                            <span
                                style="border-bottom: 1px dotted #000; padding: 0 5px; width: 100px; display: inline-block;">
                                {{ $application->criminal_record == 'yes' ? $application->criminal_result ?? '' : '' }}
                            </span>
                        </div>
                    </div>

                    <!-- Social Security -->
                    <div class="paper-row">
                        <span class="paper-label" style="min-width: 150px;">ประกันสังคม</span>
                        <div class="me-2">
                            <span
                                class="checkbox-square {{ $application->social_security == 'yes' ? 'checked' : '' }}"></span>
                            มี ร.พ.
                            <span
                                style="border-bottom: 1px dotted #000; padding: 0 5px; min-width: 150px; display: inline-block;">
                                {{ $application->social_security == 'yes' ? $application->social_security_hospital : '' }}
                            </span>
                            สิ้นสุด
                            <span
                                style="border-bottom: 1px dotted #000; padding: 0 5px; min-width: 100px; display: inline-block;">
                                {{ $application->social_security == 'yes' && $application->social_security_expiry_date ? dateFormatWithEra($application->social_security_expiry_date) : '' }}
                            </span>
                        </div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label" style="min-width: 150px;"></span>
                        <div>
                            <span
                                class="checkbox-square {{ $application->social_security == 'no' ? 'checked' : '' }}"></span>
                            ไม่มี ประสงค์ใช้สิทธิ์ ร.พ.ที่ 1
                            <span
                                style="border-bottom: 1px dotted #000; padding: 0 5px; min-width: 120px; display: inline-block;">
                                {{ $application->social_security == 'no' ? $application->social_security_hospital_1 : '' }}
                            </span>
                            ร.พ.ที่ 2
                            <span
                                style="border-bottom: 1px dotted #000; padding: 0 5px; min-width: 120px; display: inline-block;">
                                {{ $application->social_security == 'no' ? $application->social_security_hospital_2 : '' }}
                            </span>
                        </div>
                    </div>

                    <!-- Application Channel -->
                    <div class="paper-row mt-3">
                        <span class="paper-label fw-bold display-block w-100 mb-1">ทราบการรับสมัครจากช่องทาง</span>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ $application->application_channel == 'online' ? 'checked' : '' }}"></span>
                            ออนไลน์
                        </div>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ $application->application_channel == 'walk_in' ? 'checked' : '' }}"></span>
                            Walk-in
                        </div>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ $application->application_channel == 'referral' ? 'checked' : '' }}"></span>
                            บุคคลแนะนำ
                        </div>
                        <div class="me-4">
                            <span
                                class="checkbox-square {{ $application->application_channel == 'job_post' ? 'checked' : '' }}"></span>
                            ประกาศหางาน
                        </div>
                        <div>
                            <span
                                class="checkbox-square {{ $application->application_channel == 'other' ? 'checked' : '' }}"></span>
                            อื่น ๆ
                            <span
                                style="border-bottom: 1px dotted #000; padding: 0 5px; min-width: 100px; display: inline-block;">
                                {{ $application->application_channel == 'other' ? $application->application_channel_other : '' }}
                            </span>
                        </div>
                    </div>

                    <!-- Start Date & Location -->
                    <div class="paper-row mt-3">
                        <span class="paper-label">วันที่พร้อมเริ่มงาน</span>
                        <div class="paper-input fixed-medium">
                            {{ $application->available_start_date ? dateFormatWithEra($application->available_start_date) : '' }}
                        </div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">สถานที่ที่มีความประสงค์จะปฏิบัติงาน อำเภอ</span>
                        <div class="paper-input">{{ $application->preferred_location_district ?? '-' }}</div>
                        <span class="paper-label ms-2">จังหวัด</span>
                        <div class="paper-input">{{ $application->preferred_location_province ?? '-' }}</div>
                    </div>

                    <!-- Other Documents -->
                    {{-- <div class="mt-3">
                        <div class="form-label fw-bold">เอกสารแนบอื่นๆ</div>
                        @if (!empty($application->other_documents) && is_array($application->other_documents) && count($application->other_documents) > 0)
                            @foreach ($application->other_documents as $index => $doc)
                                <div class="paper-row">
                                    <span class="paper-label">{{ $index + 1 }}.</span>
                                    <div class="paper-input flexible">{{ $doc['name'] ?? '' }}</div>
                                </div>
                            @endforeach
                        @else
                            <div class="paper-row">
                                <div class="paper-input flexible">-</div>
                            </div>
                        @endif
                    </div> --}}

                    <!-- Certification & Signatures -->
                    <div class="mt-4">
                        <p class="mb-2" style="text-indent: 40px; text-align: justify; font-size: 0.85rem;">
                            ข้าพเจ้าขอรับรองว่าข้อความข้างต้นทั้งหมดนี้เป็นความจริงทุกประการ หากปรากฏว่าข้อความตอนหนึ่งตอนใด
                            หรือทั้งหมดนี้ไม่ได้เป็นความจริงแล้ว ข้าพเจ้ายินยอมให้ บริษัท ฯ บอกเลิกจ้างโดยทันที
                            โดยข้าพเจ้ายอมปฏิบัติ ตามกฎระเบียบของบริษัท ฯ และข้าพเจ้าจะไม่เรียกร้องสิทธิใด ๆ ทั้งสิ้น
                            ในการสมัครงานนี้ ข้าพเจ้าได้รับทราบ ระเบียบข้อปฏิบัติต่าง ๆ ของบริษัท ฯ เป็นอย่างดีแล้ว
                            พร้อมทั้งยินดีที่จะปฏิบัติตามทุกประการ จึงได้ลงลายมือชื่อไว้ เป็นหลักฐาน แล้ว
                        </p>
                    </div>

                    <div class="row mt-5">
                        <div class="col-6 text-center">
                            <div class="mb-2 d-flex align-items-end justify-content-center flex-wrap" style="gap: 4px;">
                                <span>ลงชื่อ</span>
                                <span class="position-relative" style="flex: 1 1 120px; min-width: 100px; min-height: 36px; border-bottom: 1px dotted #000;">
                                    @if ($application->sign_recruiter && \Illuminate\Support\Facades\Storage::disk('public')->exists($application->sign_recruiter))
                                        <img src="{{ asset('storage/' . ltrim($application->sign_recruiter, '/')) }}" alt="" class="position-absolute" style="left: 50%; bottom: 0; transform: translateX(-50%); max-height: 48px; max-width: 95%; object-fit: contain;">
                                    @endif
                                </span>
                                <span>ผู้รับสมัคร</span>
                            </div>
                            <div>
                                @if ($application->status == 'accepted' && $application->approvedBy)
                                    ( {{ $application->approvedBy->name ?? '' }} )
                                @else
                                    (.................................................)
                                @endif
                            </div>
                        </div>

                        <div class="col-6 text-center">
                            <div class="mb-2 d-flex align-items-end justify-content-center flex-wrap" style="gap: 4px;">
                                <span>ลงชื่อ</span>
                                <span class="position-relative" style="flex: 1 1 120px; min-width: 100px; min-height: 36px; border-bottom: 1px dotted #000;">
                                    @if ($application->sign_applicant && \Illuminate\Support\Facades\Storage::disk('public')->exists($application->sign_applicant))
                                        <img src="{{ asset('storage/' . ltrim($application->sign_applicant, '/')) }}" alt="" class="position-absolute" style="left: 50%; bottom: 0; transform: translateX(-50%); max-height: 48px; max-width: 95%; object-fit: contain;">
                                    @endif
                                </span>
                                <span>(ผู้สมัคร)</span>
                            </div>
                            <div>
                                ( {{ $application->first_name ?? '' }} {{ $application->last_name ?? '' }} )
                            </div>
                            <div class="mt-2">
                                ( ตัวบรรจง )
                            </div>
                            <div class="mt-2">
                                @php
                                    $day = '..........';
                                    $month = '....................';
                                    $year = '..........';
                                    if ($application->application_date) {
                                        $date = \Carbon\Carbon::parse($application->application_date);
                                        $day = $date->format('d');
                                        $year = $date->format('Y') + 543;
                                        $months = [
                                            '01' => 'มกราคม',
                                            '02' => 'กุมภาพันธ์',
                                            '03' => 'มีนาคม',
                                            '04' => 'เมษายน',
                                            '05' => 'พฤษภาคม',
                                            '06' => 'มิถุนายน',
                                            '07' => 'กรกฎาคม',
                                            '08' => 'สิงหาคม',
                                            '09' => 'กันยายน',
                                            '10' => 'ตุลาคม',
                                            '11' => 'พฤศจิกายน',
                                            '12' => 'ธันวาคม',
                                        ];
                                        $month = $months[$date->format('m')] ?? $date->format('F');
                                    }
                                @endphp
                                วันที่ {{ $day }} เดือน {{ $month }} พ.ศ. {{ $year }}
                            </div>
                        </div>
                    </div>
                    @endif

                </div>
            </div>