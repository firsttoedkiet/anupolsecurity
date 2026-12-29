<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Notification;
use App\Models\User;
use App\Services\LineManagementMulticastRecipientService;
use App\Services\LineMessagingService;
use App\Services\LineMessageTemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class IncidentController extends Controller
{
    public function __construct(
        protected LineMessagingService $lineMessagingService,
        protected LineMessageTemplateService $lineMessageTemplateService,
        protected LineManagementMulticastRecipientService $lineManagementMulticastRecipientService,
    ) {}

    public function index()
    {
        if (\Auth::user()->can('manage incident')) {

            $incidents_query = DB::table('incidents')->select('incidents.*', 'user_clients.name as client_name', 'user_guards.name as guard_name')
                ->leftJoin('users as user_clients', 'user_clients.id', '=', 'incidents.client_id')
                ->leftJoin('users as user_guards', 'user_guards.id', '=', 'incidents.guard_id')
                ->where('incidents.parent_id', parentId());
            if (auth()->user()->type == 'client') {
                $incidents_query->Where('incidents.client_id', auth()->user()->id);
            }
            if (auth()->user()->type == 'security guard') {
                $incidents_query->Where('incidents.guard_id', auth()->user()->id);
            }
            $incidents = $incidents_query->orderBy('incidents.id', 'desc')->paginate(datatableListPerPage())->withQueryString();
            return view('incidents.index', compact('incidents'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function create()
    {
        $clients = User::where('parent_id', parentId())->where('type', 'client')->get()->pluck('name', 'id');
        $clients->prepend(__('Select Client'), '');
        $guards = User::where('parent_id', parentId())->where('type', 'security guard')->get()->pluck('name', 'id');
        $guards->prepend(__('Select Guard'), '');
        $gender = Incident::$gender;
        return view('incidents.create', compact('clients', 'guards', 'gender'));
    }


    public function store(Request $request)
    {
        if (\Auth::user()->can('create incident')) {

            $validator = \Validator::make(
                $request->all(),
                [
                    'name' => 'required',
                    'client_id' => 'required',
                    'reporter_institution_name' => 'required',
                    'reporter_address' => 'required',
                    'reporter_phone_number' => 'required',
                    'incident_location' => 'required',
                    'date_time' => 'required',
                    'guard_id' => 'required',
                    'age' => 'required',
                    'phone_number' => 'required',
                    'incident_no' => 'required',
                    'occupation' => 'required',
                    'incident_occurred_reason' => 'required',
                    'incident_occurred_place' => 'required',
                    'injury_or_damage_note' => 'required',
                    'conversion_with_person' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }
            $incident = new Incident();
            $incident->name = $request->name;
            $incident->parent_id = parentId();
            $incident->client_id = $request->client_id;
            $incident->reporter_institution_name = $request->reporter_institution_name;
            $incident->reporter_address = $request->reporter_address;
            $incident->reporter_phone_number = $request->reporter_phone_number;
            $incident->incident_location = $request->incident_location;
            $incident->date_time = $request->date_time;
            $incident->guard_id = $request->guard_id;
            $incident->gender = $request->gender;
            $incident->age = $request->age;
            $incident->phone_number = $request->phone_number;
            $incident->incident_no = $request->incident_no;
            $incident->occupation = $request->occupation;
            $incident->incident_occurred_reason = $request->incident_occurred_reason;
            $incident->incident_occurred_place = $request->incident_occurred_place;
            $incident->injury_or_damage_note = $request->injury_or_damage_note;
            $incident->conversion_with_person = $request->conversion_with_person;
            $incident->severity = $request->input('severity', 'general');
            if ($request->hasFile('incident_photo')) {
                $images = [];
                foreach ($request->file('incident_photo') as $image) {
                    $extension = $image->getClientOriginalExtension();
                    $name = \Str::uuid() . '.' . $extension;
                    $photo = $image->storeAs('upload/incident', $name, 'public');
                    $images[] = $name;
                }
                $incident->incident_photos = json_encode($images);
            }
            $incident->save();

            // ส่ง LINE OA หลัก — ผู้รับตาม config('line.main_oa_line_notice_user_types')
            try {
                $pId = parentId();

                $lineUserIds = $this->lineManagementMulticastRecipientService->mainOaMulticastLineUserIds(
                    $pId,
                    LineManagementMulticastRecipientService::MAIN_OA_CONTEXT_INCIDENT
                );

                if (! empty($lineUserIds)) {
                    $incident->load('clients');
                    $guardUser = User::find($incident->guard_id);
                    $guardName = $guardUser ? $guardUser->name : '-';
                    $message = $this->lineMessageTemplateService->getIncidentReportMessage($incident, $guardName);
                    $this->lineMessagingService->multicast($lineUserIds, $message, null, 'incident');
                }
            } catch (\Exception $e) {
                Log::error('Line Incident Notification Error: ' . $e->getMessage());
            }

            $module = 'incident_create';
            $notification = Notification::where('parent_id', parentId())->where('module', $module)->first();
            $setting = settings();
            $errorMessage = '';
            if (!empty($notification)) {
                $notificationResponse = MessageReplace($notification, $incident->id);
                $datas = [
                    'subject' => $notificationResponse['subject'],
                    'message' => $notificationResponse['message'],
                    'module'  => $module,
                    'logo'    => $setting['company_logo'],
                ];

                if ($notification->enabled_email == 1) {
                    $to = $incident->clients->email;
                    $response = commonEmailSend($to, $datas);
                    if ($response['status'] == 'error') {
                        $errorMessage = $response['message'];
                    }
                }
                if ($notification->enabled_sms == 1 && !empty($incident->clients->phone_number)) {
                    $twilio_sid = getSettingsValByName('twilio_sid');
                    if (!empty($twilio_sid)) {
                        send_twilio_msg($incident->clients->phone_number, $notificationResponse['sms_message']);
                    }
                }
            }
            return redirect()->route('incident.index')->with('success', __('Incident successfully created.') . '</br>' . $errorMessage);
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function show($ids)
    {
        if (\Auth::user()->can('show incident')) {
            $id = Crypt::decrypt($ids);
            $incident = Incident::find($id);
            return view('incidents.show', compact('incident'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function edit($ids)
    {
        if (\Auth::user()->can('edit incident')) {
            $id = Crypt::decrypt($ids);
            $clients = User::where('parent_id', parentId())->where('type', 'client')->get()->pluck('name', 'id');
            $clients->prepend(__('Select Client'), '');
            $guards = User::where('parent_id', parentId())->where('type', 'security guard')->get()->pluck('name', 'id');
            $guards->prepend(__('Select Guard'), '');
            $incident = Incident::find($id);
            $gender = Incident::$gender;
            return view('incidents.edit', compact('incident', 'clients', 'guards', 'gender'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit incident')) {

            $validator = \Validator::make(
                $request->all(),
                [
                    'name' => 'required',
                    'client_id' => 'required',
                    'reporter_institution_name' => 'required',
                    'reporter_address' => 'required',
                    'reporter_phone_number' => 'required',
                    'incident_location' => 'required',
                    'date_time' => 'required',
                    'guard_id' => 'required',
                    'age' => 'required',
                    'phone_number' => 'required',
                    'incident_no' => 'required',
                    'occupation' => 'required',
                    'incident_occurred_reason' => 'required',
                    'incident_occurred_place' => 'required',
                    'injury_or_damage_note' => 'required',
                    'conversion_with_person' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }
            $id = decrypt($id);

            $incident = Incident::find($id);
            $incident->name = $request->name;
            $incident->parent_id = parentId();
            $incident->client_id = $request->client_id;
            $incident->reporter_institution_name = $request->reporter_institution_name;
            $incident->reporter_address = $request->reporter_address;
            $incident->reporter_phone_number = $request->reporter_phone_number;
            $incident->incident_location = $request->incident_location;
            $incident->date_time = $request->date_time;
            $incident->guard_id = $request->guard_id;
            $incident->age = $request->age;
            $incident->phone_number = $request->phone_number;
            $incident->incident_no = $request->incident_no;
            $incident->occupation = $request->occupation;
            $incident->gender = $request->gender;
            $incident->incident_occurred_reason = $request->incident_occurred_reason;
            $incident->incident_occurred_place = $request->incident_occurred_place;
            $incident->injury_or_damage_note = $request->injury_or_damage_note;
            $incident->conversion_with_person = $request->conversion_with_person;
            $incident->severity = $request->input('severity', 'general');
            if ($request->hasFile('incident_photo')) {
                $images = [];
                foreach ($request->file('incident_photo') as $image) {
                    $extension = $image->getClientOriginalExtension();
                    $name = \Str::uuid() . '.' . $extension;
                    $photo = $image->storeAs('upload/incident', $name, 'public');
                    $images[] = $name;
                }
                $incident->incident_photos = json_encode($images);
            }
            $incident->save();
            return redirect()->route('incident.index')->with('success', __('Incident successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function destroy($id)
    {
        if (\Auth::user()->can('delete incident')) {
            $id = decrypt($id);

            $incident = Incident::find($id);
            if (!empty($incident)) {
                $incident->delete();
                return redirect()->route('incident.index')->with('success', __('Incident successfully deleted.'));
            } else {
                return redirect()->back()->with('error', __('Incident not found.'));
            }
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }
}
