<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Training\CompleteTrainingContentRequest;
use App\Http\Requests\Training\StoreTrainingAnswersRequest;
use App\Http\Requests\Training\SubmitTrainingAttemptRequest;
use App\Http\Resources\Training\TrainingAttemptResultResource;
use App\Http\Resources\Training\TrainingAttemptSummaryResource;
use App\Http\Resources\Training\TrainingCourseDetailResource;
use App\Http\Resources\Training\TrainingEnrollmentResource;
use App\Models\Training\TrainingAttempt;
use App\Models\Training\TrainingContent;
use App\Models\Training\TrainingCourse;
use App\Models\Training\TrainingEnrollment;
use App\Repositories\Training\TrainingAttemptRepository;
use App\Repositories\Training\TrainingEnrollmentRepository;
use App\Services\Training\TrainingEnrollmentSyncService;
use App\Services\Training\TrainingExamSessionService;
use App\Services\Training\TrainingExamSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TrainingMobileController extends Controller
{
    public function __construct(
        protected TrainingEnrollmentRepository $enrollmentRepository,
        protected TrainingEnrollmentSyncService $enrollmentSync,
        protected TrainingExamSessionService $examSessionService,
        protected TrainingExamSubmissionService $examSubmissionService,
        protected TrainingAttemptRepository $attemptRepository
    ) {
    }

    public function myEnrollments(Request $request): JsonResponse
    {
        $user = $request->user();
        $parentId = (int) parentId();
        $status = $request->query('status');

        $items = $this->enrollmentRepository->forUser($parentId, (int) $user->id, $status ?: null);

        return response()->json([
            'status' => 'success',
            'data' => TrainingEnrollmentResource::collection($items),
        ]);
    }

    public function showCourse(Request $request, int $courseId): JsonResponse
    {
        $user = $request->user();
        $parentId = (int) parentId();
        $course = TrainingCourse::query()
            ->where('parent_id', $parentId)
            ->where('id', $courseId)
            ->first();

        if ($course === null) {
            return response()->json(['status' => 'error', 'message' => __('Not found.')], 404);
        }

        $published = $this->guardLearnerCoursePublished($course);
        if ($published !== null) {
            return $published;
        }

        $enrollment = $this->findEnrollment($parentId, (int) $user->id, $course);
        if ($enrollment === null) {
            return response()->json(['status' => 'error', 'message' => __('Not enrolled.')], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'course' => new TrainingCourseDetailResource($course),
                'enrollment' => new TrainingEnrollmentResource($enrollment->loadMissing(['course', 'course.contents'])),
            ],
        ]);
    }

    public function myAttemptsForCourse(Request $request, int $courseId): JsonResponse
    {
        $user = $request->user();
        $parentId = (int) parentId();
        $course = TrainingCourse::query()
            ->where('parent_id', $parentId)
            ->where('id', $courseId)
            ->first();

        if ($course === null) {
            return response()->json(['status' => 'error', 'message' => __('Not found.')], 404);
        }

        $published = $this->guardLearnerCoursePublished($course);
        if ($published !== null) {
            return $published;
        }

        $enrollment = $this->findEnrollment($parentId, (int) $user->id, $course);
        if ($enrollment === null) {
            return response()->json(['status' => 'error', 'message' => __('Not enrolled.')], 403);
        }

        $attempts = TrainingAttempt::query()
            ->where('training_enrollment_id', $enrollment->id)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => TrainingAttemptSummaryResource::collection($attempts),
        ]);
    }

    public function courseContents(Request $request, int $courseId): JsonResponse
    {
        $user = $request->user();
        $parentId = (int) parentId();
        $course = TrainingCourse::query()
            ->where('parent_id', $parentId)
            ->where('id', $courseId)
            ->with('contents')
            ->first();

        if ($course === null) {
            return response()->json(['status' => 'error', 'message' => __('Not found.')], 404);
        }

        $published = $this->guardLearnerCoursePublished($course);
        if ($published !== null) {
            return $published;
        }

        $enrollment = $this->findEnrollment($parentId, (int) $user->id, $course);
        if ($enrollment === null) {
            return response()->json(['status' => 'error', 'message' => __('Not enrolled.')], 403);
        }

        $disk = config('training.content_storage_disk', config('filesystems.default'));
        $contents = $course->contents->map(function (TrainingContent $c) use ($disk) {
            $url = null;
            if ($c->media_path) {
                $url = Storage::disk($disk)->url($c->media_path);
            }

            return [
                'id' => $c->id,
                'sort_order' => $c->sort_order,
                'type' => $c->type,
                'title' => $c->title,
                'body' => $c->body,
                'estimated_minutes' => $c->estimated_minutes,
                'media_url' => $url,
                'external_url' => $c->external_url,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $contents->values(),
            /** ส่งซ้ำกับ showCourse เพื่อให้แอปอ่าน content_progress ได้ (รายการเนื้อหาไม่มี enrollment ใน data แบบเดียวกับคอร์ส) */
            'enrollment' => new TrainingEnrollmentResource($enrollment->loadMissing(['course', 'course.contents'])),
        ]);
    }

    public function completeContent(CompleteTrainingContentRequest $request, int $courseId): JsonResponse
    {
        $user = $request->user();
        $parentId = (int) parentId();
        $course = TrainingCourse::query()->where('parent_id', $parentId)->where('id', $courseId)->first();
        if ($course === null) {
            return response()->json(['status' => 'error', 'message' => __('Not found.')], 404);
        }

        $published = $this->guardLearnerCoursePublished($course);
        if ($published !== null) {
            return $published;
        }

        $enrollment = $this->findEnrollment($parentId, (int) $user->id, $course);
        if ($enrollment === null) {
            return response()->json(['status' => 'error', 'message' => __('Not enrolled.')], 403);
        }

        $contentId = (int) $request->validated()['content_id'];
        $exists = TrainingContent::query()
            ->where('training_course_id', $course->id)
            ->where('id', $contentId)
            ->exists();
        if (!$exists) {
            return response()->json(['status' => 'error', 'message' => __('Invalid content.')], 422);
        }

        $progress = $enrollment->content_progress ?? [];
        $progress[(string) $contentId] = now()->toIso8601String();
        $enrollment->update(['content_progress' => $progress]);
        $enrollment->refresh();
        $enrollment->loadMissing(['course', 'course.contents']);
        $enrollment->loadCount('attempts');

        return response()->json([
            'status' => 'success',
            'message' => __('Saved.'),
            'data' => [
                'enrollment' => new TrainingEnrollmentResource($enrollment),
            ],
        ]);
    }

    public function startAttempt(Request $request, int $courseId): JsonResponse
    {
        $user = $request->user();
        $parentId = (int) parentId();
        $course = TrainingCourse::query()->where('parent_id', $parentId)->where('id', $courseId)->first();
        if ($course === null) {
            return response()->json(['status' => 'error', 'message' => __('Not found.')], 404);
        }

        $published = $this->guardLearnerCoursePublished($course);
        if ($published !== null) {
            return $published;
        }

        $enrollment = $this->findEnrollment($parentId, (int) $user->id, $course);
        if ($enrollment === null) {
            return response()->json(['status' => 'error', 'message' => __('Not enrolled.')], 403);
        }

        $attempt = $this->examSessionService->startAttempt($course, $enrollment);
        $questions = $this->examSessionService->serializeQuestionsForClient($attempt, true);

        return response()->json([
            'status' => 'success',
            'data' => [
                'attempt_id' => $attempt->id,
                'time_limit_minutes' => $course->time_limit_minutes,
                'questions' => $questions,
            ],
        ]);
    }

    public function storeAnswers(StoreTrainingAnswersRequest $request, int $attemptId): JsonResponse
    {
        $user = $request->user();
        $parentId = (int) parentId();
        $attempt = TrainingAttempt::query()->find($attemptId);
        if ($attempt === null) {
            return response()->json(['status' => 'error', 'message' => __('Not found.')], 404);
        }

        $enrollment = $this->assertEnrollmentAccess($attempt, $user->id, $parentId);
        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        $answers = $request->validated()['answers'];
        $course = $enrollment->course;
        $this->examSessionService->enforceTimeLimit($attempt, $course);

        foreach ($answers as $qid => $payload) {
            $this->attemptRepository->syncAnswer([
                'training_attempt_id' => $attempt->id,
                'training_question_id' => (int) $qid,
                'answer_payload' => is_array($payload) ? $payload : ['value' => $payload],
                'points_awarded' => null,
                'graded_at' => null,
                'graded_by' => null,
            ]);
        }

        return response()->json(['status' => 'success', 'message' => __('Saved.')]);
    }

    public function submitAttempt(SubmitTrainingAttemptRequest $request, int $attemptId): JsonResponse
    {
        $user = $request->user();
        $parentId = (int) parentId();
        $attempt = TrainingAttempt::query()->find($attemptId);
        if ($attempt === null) {
            return response()->json(['status' => 'error', 'message' => __('Not found.')], 404);
        }

        $enrollment = $this->assertEnrollmentAccess($attempt, $user->id, $parentId);
        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        $course = $enrollment->course;
        if ($course === null) {
            return response()->json(['status' => 'error', 'message' => __('Not found.')], 404);
        }

        $validated = $request->validated();
        $attempt = $this->examSubmissionService->submit(
            $attempt,
            $course,
            $enrollment,
            $validated['answers'],
            isset($validated['time_spent_seconds']) ? (int) $validated['time_spent_seconds'] : null
        );

        $payload = new TrainingAttemptResultResource($attempt);
        $course->refresh();
        if (!$course->show_result_immediately && $attempt->state === TrainingAttempt::STATE_GRADED) {
            return response()->json([
                'status' => 'success',
                'message' => __('Submitted.'),
                'data' => ['submitted' => true],
            ]);
        }

        return response()->json([
            'status' => 'success',
            'data' => $payload,
        ]);
    }

    public function attemptResult(Request $request, int $attemptId): JsonResponse
    {
        $user = $request->user();
        $parentId = (int) parentId();
        $attempt = TrainingAttempt::query()->find($attemptId);
        if ($attempt === null) {
            return response()->json(['status' => 'error', 'message' => __('Not found.')], 404);
        }

        $enrollment = $this->assertEnrollmentAccess($attempt, $user->id, $parentId);
        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        $course = $enrollment->course;
        if ($course && !$course->show_result_immediately) {
            // still return minimal
        }

        return response()->json([
            'status' => 'success',
            'data' => new TrainingAttemptResultResource($attempt),
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        $parentId = (int) parentId();
        $items = $this->enrollmentRepository->forUser($parentId, (int) $user->id);

        return response()->json([
            'status' => 'success',
            'data' => TrainingEnrollmentResource::collection($items),
        ]);
    }

    protected function findEnrollment(int $parentId, int $userId, TrainingCourse $course): ?TrainingEnrollment
    {
        $period = $this->enrollmentSync->currentRecurrencePeriod($course);

        return $this->enrollmentRepository->findForUserCoursePeriod($parentId, $userId, $course->id, $period);
    }

    protected function assertEnrollmentAccess(TrainingAttempt $attempt, int $userId, int $parentId): TrainingEnrollment|JsonResponse
    {
        $enrollment = TrainingEnrollment::query()
            ->where('id', $attempt->training_enrollment_id)
            ->where('user_id', $userId)
            ->where('parent_id', $parentId)
            ->with('course')
            ->first();

        if ($enrollment === null) {
            return response()->json(['status' => 'error', 'message' => __('Forbidden.')], 403);
        }

        $enrollment->loadMissing('course');
        if ($enrollment->course !== null && !$enrollment->course->isPublished()) {
            return $this->jsonTrainingNotAvailableForLearner();
        }

        return $enrollment;
    }

    /**
     * คอร์สที่ยังไม่ published ไม่ควรให้ผู้เรียนใช้งานผ่าน API (สอดคล้องกับ startAttempt / assertCanStart)
     */
    protected function guardLearnerCoursePublished(TrainingCourse $course): ?JsonResponse
    {
        if ($course->isPublished()) {
            return null;
        }

        return $this->jsonTrainingNotAvailableForLearner();
    }

    protected function jsonTrainingNotAvailableForLearner(): JsonResponse
    {
        $msg = __('Training is not available.');

        return response()->json([
            'message' => $msg,
            'errors' => [
                'course' => [$msg],
            ],
        ], 422);
    }
}
