<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('job_applications', function (Blueprint $table) {
            // 1. ข้อมูลตำแหน่งงาน
            $table->decimal('expected_salary', 10, 2)->nullable()->after('position');
            $table->date('available_start_date')->nullable()->after('expected_salary');
            $table->string('preferred_location_district')->nullable()->after('available_start_date');
            $table->string('preferred_location_province')->nullable()->after('preferred_location_district');

            // 2. ข้อมูลส่วนตัวผู้สมัคร
            $table->string('first_name')->nullable()->after('applicant_name');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('nickname')->nullable()->after('last_name');
            $table->integer('age')->nullable()->after('nickname');
            $table->string('nationality')->nullable()->after('age');
            $table->string('religion')->nullable()->after('nationality');
            $table->string('id_card_number')->nullable()->after('religion');
            $table->string('id_card_issued_place')->nullable()->after('id_card_number');
            $table->date('id_card_issued_date')->nullable()->after('id_card_issued_place');
            $table->date('id_card_expiry_date')->nullable()->after('id_card_issued_date');
            $table->string('photo')->nullable()->after('id_card_expiry_date');

            // 3. ที่อยู่ตามทะเบียนบ้าน
            $table->string('registered_house_number')->nullable()->after('zip_code');
            $table->string('registered_moo')->nullable()->after('registered_house_number');
            $table->string('registered_road')->nullable()->after('registered_moo');
            $table->string('registered_subdistrict')->nullable()->after('registered_road');
            $table->string('registered_district')->nullable()->after('registered_subdistrict');
            $table->string('registered_province')->nullable()->after('registered_district');
            $table->string('registered_phone')->nullable()->after('registered_province');

            // 4. ข้อมูลครอบครัว - บิดา
            $table->string('father_first_name')->nullable()->after('registered_phone');
            $table->string('father_last_name')->nullable()->after('father_first_name');
            $table->text('father_address')->nullable()->after('father_last_name');
            $table->string('father_phone')->nullable()->after('father_address');

            // 4. ข้อมูลครอบครัว - มารดา
            $table->string('mother_first_name')->nullable()->after('father_phone');
            $table->string('mother_last_name')->nullable()->after('mother_first_name');
            $table->text('mother_address')->nullable()->after('mother_last_name');
            $table->string('mother_phone')->nullable()->after('mother_address');

            // 4. ข้อมูลครอบครัว - คู่สมรส
            $table->string('spouse_title')->nullable()->after('mother_phone');
            $table->string('spouse_first_name')->nullable()->after('spouse_title');
            $table->string('spouse_last_name')->nullable()->after('spouse_first_name');
            $table->text('spouse_address')->nullable()->after('spouse_last_name');
            $table->string('spouse_phone')->nullable()->after('spouse_address');

            // 5. บุคคลติดต่อกรณีฉุกเฉิน
            $table->string('emergency_contact_first_name')->nullable()->after('spouse_phone');
            $table->string('emergency_contact_last_name')->nullable()->after('emergency_contact_first_name');
            $table->text('emergency_contact_address')->nullable()->after('emergency_contact_last_name');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_address');

            // 6. สถานภาพส่วนบุคคล
            $table->string('marital_status')->nullable()->after('emergency_contact_phone');
            $table->string('military_status')->nullable()->after('marital_status');
            $table->text('military_reason')->nullable()->after('military_status');

            // 7. ประวัติการศึกษา
            $table->string('education_institution')->nullable()->after('education_level');
            $table->string('education_graduation_year')->nullable()->after('education_institution');
            $table->string('education_district')->nullable()->after('education_graduation_year');
            $table->string('education_province')->nullable()->after('education_district');

            // 8. ประสบการณ์ทำงาน (JSON)
            $table->json('work_experiences')->nullable()->after('work_experience');

            // 9. การเดินทางและใบอนุญาต
            $table->string('vehicle_type')->nullable()->after('education_province');
            $table->string('driving_license_type')->nullable()->after('vehicle_type');

            // 10. สุขภาพและพฤติกรรม
            $table->text('chronic_disease')->nullable()->after('driving_license_type');
            $table->text('drug_use')->nullable()->after('chronic_disease');
            $table->string('alcohol_consumption')->nullable()->after('drug_use');
            $table->string('smoking')->nullable()->after('alcohol_consumption');

            // 11. ประวัติอาชญากรรม
            $table->string('criminal_record')->nullable()->after('smoking');
            $table->text('criminal_details')->nullable()->after('criminal_record');

            // 12. ประกันสังคม
            $table->string('social_security')->nullable()->after('criminal_details');
            $table->string('social_security_hospital')->nullable()->after('social_security');
            $table->date('social_security_expiry_date')->nullable()->after('social_security_hospital');
            $table->string('social_security_preference')->nullable()->after('social_security_expiry_date');

            // 13. ช่องทางการรับสมัคร
            $table->string('application_channel')->nullable()->after('social_security_preference');
            $table->string('application_channel_other')->nullable()->after('application_channel');

            // 14. การรับรองข้อมูล
            $table->string('applicant_signature')->nullable()->after('application_channel_other');
            $table->string('applicant_name_print')->nullable()->after('applicant_signature');
            $table->string('recruiter_signature')->nullable()->after('applicant_name_print');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('job_applications', function (Blueprint $table) {
            // 1. ข้อมูลตำแหน่งงาน
            $table->dropColumn([
                'expected_salary',
                'available_start_date',
                'preferred_location_district',
                'preferred_location_province',
            ]);

            // 2. ข้อมูลส่วนตัว
            $table->dropColumn([
                'first_name',
                'last_name',
                'nickname',
                'age',
                'nationality',
                'religion',
                'id_card_number',
                'id_card_issued_place',
                'id_card_issued_date',
                'id_card_expiry_date',
                'photo',
            ]);

            // 3. ที่อยู่ตามทะเบียนบ้าน
            $table->dropColumn([
                'registered_house_number',
                'registered_moo',
                'registered_road',
                'registered_subdistrict',
                'registered_district',
                'registered_province',
                'registered_phone',
            ]);

            // 4. ข้อมูลครอบครัว
            $table->dropColumn([
                'father_first_name',
                'father_last_name',
                'father_address',
                'father_phone',
                'mother_first_name',
                'mother_last_name',
                'mother_address',
                'mother_phone',
                'spouse_title',
                'spouse_first_name',
                'spouse_last_name',
                'spouse_address',
                'spouse_phone',
            ]);

            // 5. บุคคลติดต่อกรณีฉุกเฉิน
            $table->dropColumn([
                'emergency_contact_first_name',
                'emergency_contact_last_name',
                'emergency_contact_address',
                'emergency_contact_phone',
            ]);

            // 6. สถานภาพส่วนบุคคล
            $table->dropColumn([
                'marital_status',
                'military_status',
                'military_reason',
            ]);

            // 7. ประวัติการศึกษา
            $table->dropColumn([
                'education_institution',
                'education_graduation_year',
                'education_district',
                'education_province',
            ]);

            // 8. ประสบการณ์ทำงาน
            $table->dropColumn('work_experiences');

            // 9. การเดินทาง
            $table->dropColumn([
                'vehicle_type',
                'driving_license_type',
            ]);

            // 10. สุขภาพ
            $table->dropColumn([
                'chronic_disease',
                'drug_use',
                'alcohol_consumption',
                'smoking',
            ]);

            // 11. ประวัติอาชญากรรม
            $table->dropColumn([
                'criminal_record',
                'criminal_details',
            ]);

            // 12. ประกันสังคม
            $table->dropColumn([
                'social_security',
                'social_security_hospital',
                'social_security_expiry_date',
                'social_security_preference',
            ]);

            // 13. ช่องทางการรับสมัคร
            $table->dropColumn([
                'application_channel',
                'application_channel_other',
            ]);

            // 14. การรับรองข้อมูล
            $table->dropColumn([
                'applicant_signature',
                'applicant_name_print',
                'recruiter_signature',
            ]);
        });
    }
};
