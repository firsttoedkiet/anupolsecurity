<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class JobApplication extends Model
{
    use HasFactory, AuditableChanges, Voidable;

    public function nextScreeningStage(): ?string
    {
        if ($this->status !== 'pending') {
            return null;
        }
        $position = strtolower(trim((string) $this->position));
        if (!ctype_digit($position) && !in_array($position, ['guard','security guard','security_guard','รปภ.','รปภ'], true)) {
            return null;
        }
        $steps = ['หัวหน้าชุด', 'HR', 'Owner'];
        return $steps[count(json_decode($this->screening_log ?? '[]', true))] ?? null;
    }

    public function mayReview(User $user): bool
    {
        if ($this->status !== 'pending' || !$user->is_active || !$user->can('manage job application')) {
            return false;
        }
        $type = User::normalizedUserTypeForJobApplicationApproval($user->type);
        return match ($this->nextScreeningStage()) {
            'หัวหน้าชุด' => in_array($type, ['teamleader','team_leader','หัวหน้าชุด'], true),
            'HR' => in_array($type, ['hr','hr(golf)','hr(tip)','it(hr)'], true) || $user->actsAsType(['hr', 'it(hr)']),
            'Owner' => $type === 'owner',
            default => $user->canApproveJobApplication(),
        };
    }


    protected $fillable = [
        'application_number',
        'applicant_name',
        'first_name',
        'last_name',
        'nickname',
        'age',
        'email',
        'phone_number',
        'position',
        'expected_salary',
        'available_start_date',
        'preferred_location_district',
        'preferred_location_province',
        'address',
        'city',
        'state',
        'country',
        'zip_code',
        'date_of_birth',
        'gender',
        'nationality',
        'religion',
        'id_card_number',
        'id_card_issued_place',
        'id_card_issued_date',
        'id_card_expiry_date',
        'photo',
        'registered_house_number',
        'registered_moo',
        'registered_road',
        'registered_subdistrict',
        'registered_district',
        'registered_province',
        'registered_country',
        'registered_zip_code',
        'registered_phone',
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
        'emergency_contact_first_name',
        'emergency_contact_last_name',
        'emergency_contact_address',
        'emergency_contact_phone',
        'marital_status',
        'marital_status_other',
        'military_status',
        'military_reason',
        'education_level',
        'education_institution',
        'education_graduation_year',
        'education_district',
        'education_province',
        'work_experiences',
        'vehicle_type',
        'vehicle_type_other',
        'driving_license_type',
        'driving_license_type_other',
        'chronic_disease',
        'chronic_disease_detail',
        'drug_use',
        'drug_use_detail',
        'alcohol_consumption',
        'alcohol_consumption_detail',
        'smoking',
        'smoking_detail',
        'criminal_record',
        'criminal_details',
        'social_security',
        'social_security_hospital',
        'social_security_expiry_date',
        'social_security_preference',
        'social_security_hospital_1',
        'social_security_hospital_2',
        'application_channel',
        'application_channel_other',
        'status',
        'application_date',
        'parent_id',
        'approved_by',
        'rejected_by',
        'approved_at',
        'rejected_at',
        'other_documents',
        'sign_recruiter',
        'sign_applicant',
    ];

    use \App\Models\Concerns\LenientEncryptedAttributes;

    protected array $lenientEncrypted = ['id_card_number'];

    protected $casts = [
        'id_card_number' => 'encrypted',
        'application_date' => 'date',
        'date_of_birth' => 'date',
        'available_start_date' => 'date',
        'id_card_issued_date' => 'date',
        'id_card_expiry_date' => 'date',
        'social_security_expiry_date' => 'date',
        'work_experiences' => 'array',
        'expected_salary' => 'decimal:2',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'other_documents' => 'array',
    ];

    public static function getStatusOptions()
    {
        return [
            'pending' => __('Pending'),
            'reviewing' => __('Reviewing'),
            'interview' => __('Interview'),
            'accepted' => __('Accepted'),
            'rejected' => __('Rejected'),
        ];
    }

    public static function getGenderOptions()
    {
        return [
            'male' => __('Male'),
            'female' => __('Female'),
            'other' => __('Other'),
        ];
    }

    public static function getEducationLevelOptions()
    {
        return [
            'high_school' => __('High School'),
            'diploma' => __('Diploma'),
            'bachelor' => __('Bachelor'),
            'master' => __('Master'),
            'doctorate' => __('Doctorate'),
        ];
    }

    public static function getMaritalStatusOptions()
    {
        return [
            'single' => __('Single'),
            'married' => __('Married'),
            'divorced' => __('Divorced'),
            'other' => __('Other'),
        ];
    }

    public static function getMilitaryStatusOptions()
    {
        return [
            'completed' => __('Completed'),
            'not_completed' => __('Not Completed'),
        ];
    }

    public static function getVehicleTypeOptions()
    {
        return [
            'none' => __('None'),
            'motorcycle' => __('Motorcycle'),
            'car' => __('Car'),
            'other' => __('Other'),
        ];
    }

    public static function getDrivingLicenseTypeOptions()
    {
        return [
            'none' => __('None'),
            'motorcycle' => __('Motorcycle'),
            'car' => __('Car'),
            'other' => __('Other'),
        ];
    }

    public static function getAlcoholConsumptionOptions()
    {
        return [
            'none' => __('None'),
            'daily' => __('Daily'),
            'sometimes' => __('Sometimes'),
            'social' => __('Social'),
        ];
    }

    public static function getSmokingOptions()
    {
        return [
            'no' => __('No'),
            'yes' => __('Yes'),
        ];
    }

    public static function getChronicDiseaseOptions()
    {
        return [
            'no' => __('No'),
            'yes' => __('Yes'),
        ];
    }

    public static function getDrugUseOptions()
    {
        return [
            'no' => __('No'),
            'yes' => __('Yes'),
        ];
    }

    public static function getCriminalRecordOptions()
    {
        return [
            'no' => __('No'),
            'yes' => __('Yes'),
        ];
    }

    public static function getSocialSecurityOptions()
    {
        return [
            'yes' => __('Yes'),
            'no' => __('No'),
        ];
    }

    public static function getSocialSecurityPreferenceOptions()
    {
        return [
            'hospital_1' => __('Hospital 1'),
            'hospital_2' => __('Hospital 2'),
        ];
    }

    public static function getApplicationChannelOptions()
    {
        return [
            'online' => __('Online'),
            'walk_in' => __('Walk In'),
            'referral' => __('Referral'),
            'job_posting' => __('Job Posting'),
            'other' => __('Other'),
        ];
    }

    public static function getSpouseTitleOptions()
    {
        return [
            'mr' => __('Mr.'),
            'mrs' => __('Mrs.'),
            'miss' => __('Miss'),
        ];
    }

    // Backward compatibility - keep static properties for old code
    public static $status;
    public static $gender;
    public static $educationLevel;
    public static $maritalStatus;
    public static $militaryStatus;
    public static $vehicleType;
    public static $drivingLicenseType;
    public static $alcoholConsumption;
    public static $smoking;
    public static $chronicDisease;
    public static $drugUse;
    public static $criminalRecord;
    public static $socialSecurity;
    public static $socialSecurityPreference;
    public static $applicationChannel;
    public static $spouseTitle;

    // Initialize static properties for backward compatibility
    public static function boot()
    {
        parent::boot();

        self::$status = self::getStatusOptions();
        self::$gender = self::getGenderOptions();
        self::$educationLevel = self::getEducationLevelOptions();
        self::$maritalStatus = self::getMaritalStatusOptions();
        self::$militaryStatus = self::getMilitaryStatusOptions();
        self::$vehicleType = self::getVehicleTypeOptions();
        self::$drivingLicenseType = self::getDrivingLicenseTypeOptions();
        self::$alcoholConsumption = self::getAlcoholConsumptionOptions();
        self::$smoking = self::getSmokingOptions();
        self::$chronicDisease = self::getChronicDiseaseOptions();
        self::$drugUse = self::getDrugUseOptions();
        self::$criminalRecord = self::getCriminalRecordOptions();
        self::$socialSecurity = self::getSocialSecurityOptions();
        self::$socialSecurityPreference = self::getSocialSecurityPreferenceOptions();
        self::$applicationChannel = self::getApplicationChannelOptions();
        self::$spouseTitle = self::getSpouseTitleOptions();
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejectedBy()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
}
