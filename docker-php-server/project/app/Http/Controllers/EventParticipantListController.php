<?php

namespace App\Http\Controllers;

use App\Repositories\EventParticipantListRepository;
use App\Services\EventParticipantListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventParticipantListController extends Controller
{
    public function __construct(
        protected EventParticipantListService $eventParticipantListService,
        protected EventParticipantListRepository $eventParticipantListRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage list of event participants')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->eventParticipantListRepository->paginateForParent(parentId());

        return view('list-of-event-participants.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create list of event participants')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('list-of-event-participants.create', [
            'participants' => $this->eventParticipantListService->participantsForCreateForm(old('participants')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create list of event participants')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->eventParticipantListService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('list-of-event-participants.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('list-of-event-participants.index')->with('success', __('event participant list saved'));
    }

    public function show(int $event_participant_list): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage list of event participants')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->eventParticipantListRepository->findForParentOrFail($event_participant_list, parentId());

        return view('list-of-event-participants.show', [
            'eventParticipantList' => $record,
        ]);
    }

    public function edit(int $event_participant_list): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit list of event participants')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->eventParticipantListRepository->findForParentOrFail($event_participant_list, parentId());

        return view('list-of-event-participants.edit', [
            'eventParticipantList' => $record,
            'participants' => $this->eventParticipantListService->participantsForEditForm($record->participants, old('participants')),
        ]);
    }

    public function update(Request $request, int $event_participant_list): RedirectResponse
    {
        if (! \Auth::user()->can('edit list of event participants')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->eventParticipantListRepository->findForParentOrFail($event_participant_list, parentId());

        try {
            $this->eventParticipantListService->updateForParent($record, $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('list-of-event-participants.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('list-of-event-participants.index')->with('success', __('event participant list updated'));
    }

    public function destroy(int $event_participant_list): RedirectResponse
    {
        if (! \Auth::user()->can('delete list of event participants')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->eventParticipantListRepository->findForParentOrFail($event_participant_list, parentId());
        $this->eventParticipantListRepository->delete($record);

        return redirect()->route('list-of-event-participants.index')->with('success', __('event participant list deleted'));
    }

    public function print(int $event_participant_list): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage list of event participants')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->eventParticipantListRepository->findForParentOrFail($event_participant_list, parentId());
        $payload = $this->eventParticipantListService->printPayloadFromModel($record);

        return view('list-of-event-participants.print', array_merge($payload, [
            'eventParticipantList' => $record,
        ]));
    }
}
