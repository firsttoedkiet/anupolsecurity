<?php

namespace App\Services\Training;

use App\Models\Training\TrainingAssignment;
use App\Models\Training\TrainingAssignmentDepartment;
use App\Models\Training\TrainingAssignmentRole;
use App\Models\Training\TrainingAssignmentUser;
use App\Models\Training\TrainingContent;
use App\Models\Training\TrainingCourse;
use App\Models\Training\TrainingQuestion;
use App\Models\Training\TrainingQuestionOption;
use App\Repositories\Training\TrainingCourseRepository;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TrainingCourseAdminService
{
    public function __construct(
        protected TrainingCourseRepository $courseRepository,
        protected TrainingEnrollmentSyncService $enrollmentSync
    ) {
    }

    public function createCourse(int $parentId, int $userId, array $data): TrainingCourse
    {
        return DB::transaction(function () use ($parentId, $userId, $data) {
            $course = $this->courseRepository->create(array_merge($data, [
                'parent_id' => $parentId,
                'created_by' => $userId,
            ]));

            TrainingAssignment::query()->create([
                'training_course_id' => $course->id,
                'assignment_type' => TrainingAssignment::TYPE_ALL,
            ]);

            return $course;
        });
    }

    public function updateCourse(TrainingCourse $course, array $data): TrainingCourse
    {
        $this->courseRepository->update($course, $data);

        return $course->fresh();
    }

    public function duplicateCourse(TrainingCourse $course): TrainingCourse
    {
        return DB::transaction(function () use ($course) {
            $new = $course->replicate();
            $new->code = $course->code . '-COPY-' . Str::upper(Str::random(4));
            $new->name = $course->name . ' (Copy)';
            $new->status = TrainingCourse::STATUS_DRAFT;
            $new->save();

            foreach ($course->contents()->get() as $c) {
                $nc = $c->replicate();
                $nc->training_course_id = $new->id;
                $nc->save();
            }

            foreach ($course->questions()->with('options')->get() as $q) {
                $nq = $q->replicate();
                $nq->training_course_id = $new->id;
                $nq->save();
                foreach ($q->options as $o) {
                    $no = $o->replicate();
                    $no->training_question_id = $nq->id;
                    $no->save();
                }
            }

            $assignment = $course->assignment()->with(['users', 'roles', 'departments'])->first();
            if ($assignment) {
                $na = $assignment->replicate();
                $na->training_course_id = $new->id;
                $na->save();
                foreach ($assignment->users as $u) {
                    TrainingAssignmentUser::query()->create([
                        'training_assignment_id' => $na->id,
                        'user_id' => $u->user_id,
                    ]);
                }
                foreach ($assignment->roles as $r) {
                    TrainingAssignmentRole::query()->create([
                        'training_assignment_id' => $na->id,
                        'role_id' => $r->role_id,
                    ]);
                }
                foreach ($assignment->departments as $d) {
                    TrainingAssignmentDepartment::query()->create([
                        'training_assignment_id' => $na->id,
                        'department_key' => $d->department_key,
                    ]);
                }
            }

            return $new->fresh(['contents', 'questions.options', 'assignment']);
        });
    }

    public function syncAssignment(TrainingCourse $course, string $type, array $userIds, array $roleIds, array $departmentKeys): TrainingAssignment
    {
        return DB::transaction(function () use ($course, $type, $userIds, $roleIds, $departmentKeys) {
            $assignment = TrainingAssignment::query()->updateOrCreate(
                ['training_course_id' => $course->id],
                ['assignment_type' => $type]
            );

            $assignment->users()->delete();
            $assignment->roles()->delete();
            $assignment->departments()->delete();

            if ($type === TrainingAssignment::TYPE_USERS) {
                foreach (array_unique($userIds) as $uid) {
                    TrainingAssignmentUser::query()->create([
                        'training_assignment_id' => $assignment->id,
                        'user_id' => (int) $uid,
                    ]);
                }
            }
            if ($type === TrainingAssignment::TYPE_ROLES) {
                foreach (array_unique($roleIds) as $rid) {
                    TrainingAssignmentRole::query()->create([
                        'training_assignment_id' => $assignment->id,
                        'role_id' => (int) $rid,
                    ]);
                }
            }
            if ($type === TrainingAssignment::TYPE_DEPARTMENTS) {
                foreach (array_unique($departmentKeys) as $dk) {
                    if ($dk === '' || $dk === null) {
                        continue;
                    }
                    TrainingAssignmentDepartment::query()->create([
                        'training_assignment_id' => $assignment->id,
                        'department_key' => (string) $dk,
                    ]);
                }
            }

            // สร้าง/อัปเดต enrollment ทุกครั้งที่บันทึกมอบหมาย (ไม่ต้องรอคอร์ส published)
            // การเริ่มสอบยังถูกบังคับว่าต้อง published ใน TrainingExamSessionService
            $this->enrollmentSync->syncEnrollmentsForCourse($course->fresh());

            return $assignment->fresh(['users', 'roles', 'departments']);
        });
    }

    public function storeContentMediaFile(UploadedFile $file, int $courseId): string
    {
        $disk = config('training.content_storage_disk', config('filesystems.default'));
        $base = trim((string) config('training.content_path', 'training/contents'), '/');
        $dir = $base.'/'.$courseId;
        $ext = $file->getClientOriginalExtension();
        if ($ext === '') {
            $ext = $file->extension() ?: 'bin';
        }
        $name = (string) Str::uuid().'.'.$ext;

        $filesystem = Storage::disk($disk);
        if (!$filesystem instanceof FilesystemAdapter) {
            throw new \RuntimeException('Training content storage disk is not supported.');
        }
        $stored = $filesystem->putFileAs($dir, $file, $name);
        if ($stored === false) {
            throw new \RuntimeException('Could not store training content file.');
        }

        return $stored;
    }

    /**
     * แทนที่ไฟล์สื่อ (ลบไฟล์เก่าหลังอัปโหลดสำเร็จ)
     */
    public function replaceContentMediaFile(TrainingContent $content, UploadedFile $file): string
    {
        $disk = config('training.content_storage_disk', config('filesystems.default'));
        $newPath = $this->storeContentMediaFile($file, (int) $content->training_course_id);
        $oldPath = $content->media_path;
        if ($oldPath !== null && $oldPath !== '' && $oldPath !== $newPath) {
            Storage::disk($disk)->delete($oldPath);
        }

        return $newPath;
    }

    public function moveContentRelative(TrainingCourse $course, TrainingContent $content, string $direction): void
    {
        if (!in_array($direction, ['up', 'down'], true)) {
            return;
        }

        $siblings = TrainingContent::query()
            ->where('training_course_id', $course->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $idx = $siblings->search(fn (TrainingContent $c) => (int) $c->id === (int) $content->id);
        if ($idx === false) {
            return;
        }

        $other = null;
        if ($direction === 'up' && $idx > 0) {
            $other = $siblings[$idx - 1];
        } elseif ($direction === 'down' && $idx < $siblings->count() - 1) {
            $other = $siblings[$idx + 1];
        }

        if ($other === null) {
            return;
        }

        DB::transaction(function () use ($content, $other) {
            $a = (int) $content->sort_order;
            $b = (int) $other->sort_order;
            $content->update(['sort_order' => $b]);
            $other->update(['sort_order' => $a]);
        });
    }

    public function saveContent(TrainingCourse $course, array $payload, ?int $contentId = null): TrainingContent
    {
        if ($contentId) {
            $row = TrainingContent::query()
                ->where('training_course_id', $course->id)
                ->where('id', $contentId)
                ->firstOrFail();
            $row->update($payload);

            return $row->fresh();
        }

        return TrainingContent::query()->create(array_merge($payload, [
            'training_course_id' => $course->id,
        ]));
    }

    public function saveQuestion(TrainingCourse $course, array $questionData, array $options, ?int $questionId = null): TrainingQuestion
    {
        return DB::transaction(function () use ($course, $questionData, $options, $questionId) {
            if ($questionId) {
                $q = TrainingQuestion::query()
                    ->where('training_course_id', $course->id)
                    ->where('id', $questionId)
                    ->firstOrFail();
                $q->update($questionData);
            } else {
                $q = TrainingQuestion::query()->create(array_merge($questionData, [
                    'training_course_id' => $course->id,
                ]));
            }

            TrainingQuestionOption::query()->where('training_question_id', $q->id)->delete();
            foreach ($options as $i => $opt) {
                TrainingQuestionOption::query()->create([
                    'training_question_id' => $q->id,
                    'sort_order' => $i,
                    'label' => $opt['label'] ?? '',
                    'is_correct' => !empty($opt['is_correct']),
                ]);
            }

            return $q->fresh('options');
        });
    }

    public function deleteQuestion(TrainingQuestion $question): void
    {
        $question->delete();
    }

    public function deleteContent(TrainingContent $content): void
    {
        if ($content->media_path) {
            $disk = config('training.content_storage_disk', config('filesystems.default'));
            Storage::disk($disk)->delete($content->media_path);
        }
        $content->delete();
    }
}
