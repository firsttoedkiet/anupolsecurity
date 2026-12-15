<?php

namespace App\Http\Controllers;

use App\Http\Requests\Training\StoreTrainingContentRequest;
use App\Http\Requests\Training\StoreTrainingCourseRequest;
use App\Http\Requests\Training\StoreTrainingQuestionRequest;
use App\Http\Requests\Training\UpdateTrainingQuestionRequest;
use App\Http\Requests\Training\UpdateTrainingAssignmentRequest;
use App\Http\Requests\Training\UpdateTrainingContentRequest;
use App\Http\Requests\Training\UpdateTrainingCourseRequest;
use App\Models\Training\TrainingContent;
use App\Models\Training\TrainingCourse;
use App\Models\Training\TrainingQuestion;
use App\Repositories\Training\TrainingCourseRepository;
use App\Services\Training\TrainingAssignmentFormOptionsService;
use App\Services\Training\TrainingCourseAdminService;
use App\Services\Training\TrainingEnrollmentSyncService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TrainingCourseController extends Controller
{
    public function __construct(
        protected TrainingCourseRepository $courseRepository,
        protected TrainingCourseAdminService $courseAdminService,
        protected TrainingEnrollmentSyncService $enrollmentSync,
        protected TrainingAssignmentFormOptionsService $assignmentFormOptions
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (!Gate::any(['show training', 'create training', 'edit training', 'delete training'])) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $courses = TrainingCourse::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('id')
            ->paginate(datatableListPerPage())
            ->withQueryString();

        return view('training.index', compact('courses'));
    }

    public function create(): View|RedirectResponse
    {
        if (!\Auth::user()->can('create training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        return view('training.create');
    }

    public function store(StoreTrainingCourseRequest $request): RedirectResponse
    {
        if (!\Auth::user()->can('create training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $data = $this->mapCoursePayload($request);
        $course = $this->courseAdminService->createCourse((int) parentId(), (int) $request->user()->id, $data);

        $course = $course->fresh(['assignment']);
        if ($course->isPublished()) {
            $this->enrollmentSync->syncEnrollmentsForCourse($course);
        }

        return redirect()->route('training.courses.show', $course->id)->with('success', __('Created.'));
    }

    public function show(int $course): View|RedirectResponse
    {
        if (!\Auth::user()->can('show training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $model->load(['contents', 'questions.options', 'assignment.users', 'assignment.roles', 'assignment.departments']);

        return view('training.show', [
            'course' => $model,
            'assignmentUsers' => $this->assignmentFormOptions->usersForParent($parentId),
            'assignmentRoles' => $this->assignmentFormOptions->rolesForParent($parentId),
            'assignmentDepartmentKeys' => $this->assignmentFormOptions->departmentKeysForParent($parentId),
        ]);
    }

    public function edit(int $course): View|RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        return view('training.edit', ['course' => $model]);
    }

    public function update(UpdateTrainingCourseRequest $request, int $course): RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $data = $this->mapCoursePayload($request);
        $this->courseAdminService->updateCourse($model, $data);

        $model = $model->fresh(['assignment']);
        if ($model->isPublished()) {
            $this->enrollmentSync->syncEnrollmentsForCourse($model);
        }

        return redirect()->route('training.courses.show', $model->id)->with('success', __('Updated.'));
    }

    public function destroy(int $course): RedirectResponse
    {
        if (!\Auth::user()->can('delete training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $this->courseRepository->delete($model);

        return redirect()->route('training.courses.index')->with('success', __('Deleted.'));
    }

    public function duplicate(int $course): RedirectResponse
    {
        if (!\Auth::user()->can('create training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $copy = $this->courseAdminService->duplicateCourse($model);

        return redirect()->route('training.courses.edit', $copy->id)->with('success', __('Duplicated.'));
    }

    public function updateAssignment(UpdateTrainingAssignmentRequest $request, int $course): RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $v = $request->validated();
        $this->courseAdminService->syncAssignment(
            $model,
            $v['assignment_type'],
            $v['user_ids'] ?? [],
            $v['role_ids'] ?? [],
            $v['department_keys'] ?? []
        );

        return redirect()->route('training.courses.show', $model->id)->with('success', __('Assignment saved.'));
    }

    public function storeContent(StoreTrainingContentRequest $request, int $course): RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $v = $request->validated();
        $mediaPath = null;
        if (in_array($v['type'], [TrainingContent::TYPE_PDF, TrainingContent::TYPE_IMAGE], true) && $request->hasFile('media_file')) {
            $mediaPath = $this->courseAdminService->storeContentMediaFile($request->file('media_file'), $model->id);
        }

        $sortOrder = $v['sort_order'] ?? null;
        if ($sortOrder === null) {
            $sortOrder = (int) (TrainingContent::query()
                ->where('training_course_id', $model->id)
                ->max('sort_order') ?? -1) + 1;
        } else {
            $sortOrder = (int) $sortOrder;
        }

        $this->courseAdminService->saveContent($model, [
            'type' => $v['type'],
            'title' => $v['title'] ?? null,
            'body' => $v['body'] ?? null,
            'external_url' => $v['external_url'] ?? null,
            'media_path' => $mediaPath,
            'sort_order' => $sortOrder,
            'estimated_minutes' => isset($v['estimated_minutes']) ? (int) $v['estimated_minutes'] : null,
        ]);

        return redirect()->route('training.courses.show', $model->id)->with('success', __('Content added.'));
    }

    public function editContent(int $course, int $content): View|RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $row = TrainingContent::query()
            ->where('training_course_id', $model->id)
            ->where('id', $content)
            ->firstOrFail();

        return view('training.content-edit', [
            'course' => $model,
            'content' => $row,
        ]);
    }

    public function updateContent(UpdateTrainingContentRequest $request, int $course, int $content): RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $row = TrainingContent::query()
            ->where('training_course_id', $model->id)
            ->where('id', $content)
            ->firstOrFail();

        $v = $request->validated();
        $payload = [
            'title' => $v['title'] ?? null,
            'body' => $v['body'] ?? null,
            'estimated_minutes' => isset($v['estimated_minutes']) ? (int) $v['estimated_minutes'] : null,
        ];

        if ($row->type === TrainingContent::TYPE_VIDEO) {
            $payload['external_url'] = $v['external_url'];
        }

        if ($request->hasFile('media_file') && in_array($row->type, [TrainingContent::TYPE_PDF, TrainingContent::TYPE_IMAGE], true)) {
            $payload['media_path'] = $this->courseAdminService->replaceContentMediaFile($row, $request->file('media_file'));
        }

        $this->courseAdminService->saveContent($model, $payload, $content);

        return redirect()->route('training.courses.show', $model->id)->with('success', __('Content updated.'));
    }

    public function previewContent(int $course, int $content): RedirectResponse|BinaryFileResponse|View
    {
        if (!\Auth::user()->can('show training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $row = TrainingContent::query()
            ->where('training_course_id', $model->id)
            ->where('id', $content)
            ->firstOrFail();

        if ($row->type === TrainingContent::TYPE_VIDEO) {
            $url = $row->external_url;
            if ($url === null || $url === '') {
                abort(404);
            }

            return redirect()->away($url);
        }

        if (in_array($row->type, [TrainingContent::TYPE_PDF, TrainingContent::TYPE_IMAGE], true)) {
            if ($row->media_path === null || $row->media_path === '') {
                abort(404);
            }
            $diskName = config('training.content_storage_disk', config('filesystems.default'));
            $filesystem = Storage::disk($diskName);
            if (!$filesystem instanceof FilesystemAdapter) {
                abort(404);
            }
            $path = $filesystem->path($row->media_path);
            if (!is_file($path)) {
                abort(404);
            }

            return response()->file($path, [
                'Content-Disposition' => 'inline; filename="'.basename($row->media_path).'"',
            ]);
        }

        if ($row->type === TrainingContent::TYPE_TEXT) {
            return view('training.content-preview-text', ['course' => $model, 'content' => $row]);
        }

        abort(404);
    }

    public function moveContent(Request $request, int $course, int $content): RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $request->validate(['direction' => 'required|in:up,down']);

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $row = TrainingContent::query()
            ->where('training_course_id', $model->id)
            ->where('id', $content)
            ->firstOrFail();

        $this->courseAdminService->moveContentRelative($model, $row, $request->input('direction'));

        return redirect()->route('training.courses.show', $model->id)->with('success', __('Content order updated.'));
    }

    public function destroyContent(int $course, int $content): RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $row = TrainingContent::query()
            ->where('training_course_id', $model->id)
            ->where('id', $content)
            ->firstOrFail();
        $this->courseAdminService->deleteContent($row);

        return redirect()->route('training.courses.show', $model->id)->with('success', __('Content deleted.'));
    }

    public function storeQuestion(StoreTrainingQuestionRequest $request, int $course): RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $v = $request->validated();
        $options = $v['options'] ?? [];
        unset($v['options'], $v['tf_correct'], $v['mc_correct_index'], $v['form_question_id']);

        $sortOrder = $v['sort_order'] ?? null;
        if ($sortOrder === null) {
            $sortOrder = (int) (TrainingQuestion::query()
                ->where('training_course_id', $model->id)
                ->max('sort_order') ?? -1) + 1;
        } else {
            $sortOrder = (int) $sortOrder;
        }

        $questionData = [
            'type' => $v['type'],
            'question_text' => $v['question_text'],
            'points' => (int) $v['points'],
            'sort_order' => $sortOrder,
            'text_grading_mode' => $v['text_grading_mode'] ?? null,
            'correct_answer' => $v['correct_answer'] ?? null,
            'case_sensitive' => (bool) ($v['case_sensitive'] ?? false),
        ];

        $this->courseAdminService->saveQuestion($model, $questionData, $options);

        return redirect()->route('training.courses.show', $model->id)->with('success', __('Question added.'));
    }

    public function updateQuestion(UpdateTrainingQuestionRequest $request, int $course, int $question): RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $existing = TrainingQuestion::query()
            ->where('training_course_id', $model->id)
            ->where('id', $question)
            ->firstOrFail();

        $v = $request->validated();
        $options = $v['options'] ?? [];
        unset($v['options'], $v['tf_correct'], $v['mc_correct_index'], $v['form_question_id']);

        $sortOrder = $v['sort_order'] ?? null;
        if ($sortOrder === null) {
            $sortOrder = (int) $existing->sort_order;
        } else {
            $sortOrder = (int) $sortOrder;
        }

        $questionData = [
            'type' => $v['type'],
            'question_text' => $v['question_text'],
            'points' => (int) $v['points'],
            'sort_order' => $sortOrder,
            'text_grading_mode' => $v['text_grading_mode'] ?? null,
            'correct_answer' => $v['correct_answer'] ?? null,
            'case_sensitive' => (bool) ($v['case_sensitive'] ?? false),
        ];

        $this->courseAdminService->saveQuestion($model, $questionData, $options, $question);

        return redirect()->route('training.courses.show', $model->id)->with('success', __('Question updated.'));
    }

    public function destroyQuestion(int $course, int $question): RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = $this->courseRepository->findByIdForParent($course, $parentId);
        if ($model === null) {
            abort(404);
        }

        $q = TrainingQuestion::query()
            ->where('training_course_id', $model->id)
            ->where('id', $question)
            ->firstOrFail();
        $this->courseAdminService->deleteQuestion($q);

        return redirect()->route('training.courses.show', $model->id)->with('success', __('Question deleted.'));
    }

    /**
     * @param StoreTrainingCourseRequest|UpdateTrainingCourseRequest $request
     */
    protected function mapCoursePayload(Request $request): array
    {
        $data = $request->validated();
        $data['randomize_questions'] = $request->boolean('randomize_questions');
        $data['randomize_options'] = $request->boolean('randomize_options');
        $data['show_result_immediately'] = $request->boolean('show_result_immediately');
        $data['require_content_complete_before_exam'] = $request->boolean('require_content_complete_before_exam');

        return $data;
    }
}
