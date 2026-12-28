<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserTimeAttendanceMobileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserTimeAttendanceMobileController extends Controller
{
    public function __construct(
        protected UserTimeAttendanceMobileService $service
    ) {
    }

    public function today(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$this->service->isEligibleUser($user)) {
            return response()->json(['status' => 'error', 'message' => __('Access denied.')], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->service->buildTodayPayload($user),
        ]);
    }

    public function startFromAssignment(Request $request): JsonResponse
    {
        $request->validate(['assignment_id' => 'required|integer']);

        try {
            $result = $this->service->startFromAssignment($request->user(), (int) $request->assignment_id);

            return response()->json([
                'status' => 'success',
                'message' => __('User time attendance successfully created.'),
                'data' => $result,
            ]);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: __('Something went wrong.');

            return response()->json(['status' => 'error', 'message' => $message], 422);
        }
    }

    public function checkIn(Request $request): JsonResponse
    {
        $request->validate([
            'user_time_attendance_id' => 'nullable|integer|required_without:assignment_id',
            'assignment_id' => 'nullable|integer|required_without:user_time_attendance_id',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'photo' => 'nullable|image|max:' . fileMaxKb('upload'),
        ]);

        try {
            $result = $this->service->checkIn(
                $request->user(),
                $request->filled('user_time_attendance_id') ? (int) $request->user_time_attendance_id : null,
                $request->filled('assignment_id') ? (int) $request->assignment_id : null,
                (float) $request->latitude,
                (float) $request->longitude,
                $request->file('photo')
            );

            return response()->json([
                'status' => 'success',
                'message' => __('Clock In Successfully'),
                'data' => $result,
            ]);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: __('Something went wrong.');

            return response()->json(['status' => 'error', 'message' => $message], 422);
        }
    }

    public function checkOut(Request $request): JsonResponse
    {
        $request->validate([
            'user_time_attendance_id' => 'required|integer',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'photo' => 'nullable|image|max:' . fileMaxKb('upload'),
        ]);

        try {
            $this->service->checkOut(
                $request->user(),
                (int) $request->user_time_attendance_id,
                (float) $request->latitude,
                (float) $request->longitude,
                $request->file('photo')
            );

            return response()->json([
                'status' => 'success',
                'message' => __('Clock Out Successfully'),
            ]);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: __('Something went wrong.');

            return response()->json(['status' => 'error', 'message' => $message], 422);
        }
    }
}
