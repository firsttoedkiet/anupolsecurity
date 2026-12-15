<?php

use App\Models\AssessmentForm;
use App\Models\AssessmentFormRatingLevel;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const DEFAULT_LEVELS = [
        ['name' => 'ดีเยี่ยม', 'name_en' => 'Excellent', 'score' => 90],
        ['name' => 'ดีมาก', 'name_en' => 'Very Good', 'score' => 85],
        ['name' => 'ดี', 'name_en' => 'Good', 'score' => 75],
        ['name' => 'พอใช้', 'name_en' => 'Satisfactory', 'score' => 65],
        ['name' => 'ปรับปรุง', 'name_en' => 'Needs Improvement', 'score' => 55],
    ];

    public function up()
    {
        $forms = AssessmentForm::whereDoesntHave('ratingLevels')->get();
        foreach ($forms as $form) {
            foreach (self::DEFAULT_LEVELS as $idx => $level) {
                AssessmentFormRatingLevel::create([
                    'assessment_form_id' => $form->id,
                    'sort_order' => $idx,
                    'name' => $level['name'],
                    'name_en' => $level['name_en'],
                    'score' => $level['score'],
                ]);
            }
        }
    }

    public function down()
    {
        //
    }
};
