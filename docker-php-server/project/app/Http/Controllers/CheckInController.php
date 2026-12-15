<?php

namespace App\Http\Controllers;

use App\Services\CheckInService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckInController extends Controller
{
    public function __construct(
        protected CheckInService $service
    ) {
    }

    public function index()
    {
        if (!\Auth::user()->can('check-in at location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $userId = auth()->user()->type === 'security guard' ? auth()->id() : null;
        if (in_array(auth()->user()->type, ['owner', 'manager'])) {
            $userId = auth()->id();
        }
        $locations = $this->service->getLocationsForCheckIn($pid, $userId);

        $todayRecords = collect();
        if (auth()->user()->type === 'security guard') {
            $todayRecords = $this->service->getTodayRecordsByUser(auth()->id());
        } elseif (in_array(auth()->user()->type, ['owner', 'manager'])) {
            $today = Carbon::now()->toDateString();
            $todayRecords = $this->service->getRecords($pid, $today, $today);
        }

        return view('check-in.index', compact('locations', 'todayRecords'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('check-in at location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $request->validate([
            'location_id' => 'required|integer|exists:check_in_locations,id',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'notes' => 'nullable|string|max:500',
        ]);

        $pid = parentId();
        $userId = auth()->id();

        try {
            $record = $this->service->performCheckIn(
                (int) $request->location_id,
                $userId,
                $pid,
                (float) $request->latitude,
                (float) $request->longitude,
                $request->notes
            );

            return redirect()->route('check-in.index')->with('success', __('Check-in successful.'));
        } catch (ValidationException $e) {
            $message = $e->validator->errors()->first() ?: __('Check-in failed.');
            return redirect()->back()->with('error', $message)->withInput();
        }
    }

    public function records(Request $request)
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $dateFrom = $request->input('date_from', Carbon::now()->toDateString());
        $dateTo = $request->input('date_to', Carbon::now()->toDateString());

        if ($dateFrom > $dateTo) {
            $dateTo = $dateFrom;
        }

        $records = $this->service->getRecords($pid, $dateFrom, $dateTo);

        return view('check-in.records', compact('records', 'dateFrom', 'dateTo'));
    }

    public function destroyRecord(Request $request, int $id)
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $deleted = $this->service->deleteRecord($id, $pid);

        if (!$deleted) {
            return redirect()->back()->with('error', __('Record not found.'));
        }

        $params = $request->only(['date_from', 'date_to']);
        return redirect()->route('check-in.records', $params)->with('success', __('Record deleted successfully.'));
    }

    public function tracking(Request $request)
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $date = $request->input('date', Carbon::now()->toDateString());
        $trackingRows = $this->service->getCheckInTrackingDetailRows($pid, $date);
        $lateRows = $trackingRows->where('status', 'late')->values();
        $locationTotals = $this->service->getLocationTotals($pid, $date, $lateRows);
        $lineupPhotosByLocation = $this->service->getLineupPhotosByLocationForDate($pid, $date);

        return view('check-in.tracking', compact('trackingRows', 'date', 'locationTotals', 'lineupPhotosByLocation'));
    }
}
