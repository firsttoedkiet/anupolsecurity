<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\complainant;
use App\Models\Contact;
use App\Models\Custom;
use App\Models\Expense;
use App\Models\FAQ;
use App\Models\HomePage;
use App\Models\Incident;
use App\Models\Leave;
use App\Models\NoticeBoard;
use App\Models\PackageTransaction;
use App\Models\Page;
use App\Models\Scheduling;
use App\Models\Subscription;
use App\Models\Support;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        if (\Auth::check()) {
            if (\Auth::user()->type == 'super admin') {
                $result['totalOrganization'] = User::where('type', 'owner')->count();
                $result['totalSubscription'] = Subscription::count();
                $result['totalTransaction'] = PackageTransaction::count();
                $result['totalIncome'] = PackageTransaction::sum('amount');
                $result['totalNote'] = NoticeBoard::where('parent_id', parentId())->count();
                $result['totalContact'] = Contact::where('parent_id', parentId())->count();

                $result['organizationByMonth'] = $this->organizationByMonth();
                $result['paymentByMonth'] = $this->paymentByMonth();

                return view('dashboard.super_admin', compact('result'));
            } else {
                $result['totalNote'] = NoticeBoard::where('parent_id', parentId())->count();
                $result['totalContact'] = Contact::where('parent_id', parentId())->count();
                $result['totalGuards'] = User::where('parent_id', parentId())->where('type', 'security guard')->count();
                $result['totalClients'] = User::where('parent_id', parentId())->where('type', 'client')->count();
                $showDashboardExpense = in_array(auth()->user()->type, ['owner', 'ceo'], true);
                $result['showDashboardExpense'] = $showDashboardExpense;
                if ($showDashboardExpense) {
                    $result['totalExpense'] = Expense::where('parent_id', parentId())->sum('amount');
                    $result['expenseByMonth'] = $this->expenseByMonth();
                } else {
                    $result['totalExpense'] = 0;
                    $result['expenseByMonth'] = ['label' => [], 'expense' => []];
                }
                $result['todayLeaves'] = Leave::where('parent_id', parentId())
                    ->where('parent_id', parentId())
                    ->where('start_date', '<=', Carbon::now()->toDateString())
                    ->where('end_date', '>=', Carbon::now()->toDateString())->count();
                $result['settings'] = settings();

                $schedulings_query = DB::table('schedulings')->select('schedulings.*', 'user_clients.name as client_name', 'user_guards.name as guard_name', 'client_locations.location as location', 'duty_times.title as duty_name')
                    ->leftJoin('users as user_clients', 'user_clients.id', '=', 'schedulings.client')
                    ->leftJoin('users as user_guards', 'user_guards.id', '=', 'schedulings.guard_id')
                    ->leftJoin('duty_times', 'duty_times.id', '=', 'schedulings.duty_time')
                    ->leftJoin('client_locations', 'schedulings.location', '=', 'client_locations.id')
                    ->where('schedulings.parent_id', parentId());
                if (auth()->user()->type == 'client') {
                    $schedulings_query->Where('schedulings.client', auth()->user()->id);
                }
                if (auth()->user()->type == 'security guard') {
                    $schedulings_query->Where('schedulings.guard_id', auth()->user()->id);
                }
                $schedulings = $schedulings_query->orderBy('schedulings.id', 'desc')->get();

                $eventData = [];
                foreach ($schedulings as $item) {
                    $guardName = $item->guard_name ?? '';
                    $clientName = $item->client_name ?? '';
                    $assignment = array_filter([$guardName, $clientName]);
                    $titleSuffix = !empty($assignment) ? ' (' . implode(' - ', $assignment) . ')' : '';
                    $event = [
                        'title' => ($item->duty_name ?? '') . $titleSuffix,
                        'start' => $item->start_date,
                        'end' => $item->end_date,
                        'location' => $item->location ?? '',
                        'guardName' => $guardName,
                        'clientName' => $clientName,
                    ];
                    $eventData[] = $event;
                }

                $Clokin = Attendance::where('guard_id', auth()->user()->id)->OrderBy('date', 'desc')->first();
                $canClokin = !empty($Clokin) && empty($Clokin->end_time) ? $Clokin->id : 0;

                if (in_array(auth()->user()->type, ['client', 'security guard'])) {
                    $Incident_query = Incident::where('parent_id', parentId());
                    if (in_array(auth()->user()->type, ['client'])) {
                        $Incident_query->where('client_id', auth()->user()->id);
                    }
                    if (in_array(auth()->user()->type, ['security guard'])) {
                        $Incident_query->where('guard_id', auth()->user()->id);
                    }
                    $result['Incident'] = $Incident_query->count();
                    $result['totalLeave'] = Leave::where('guard_id', auth()->user()->id)->where('status', 'Approve')->count();
                    $result['Complaints'] = complainant::where('reported_by_id', auth()->user()->id)->count();
                    $result['totalMycomplaint'] = complainant::where('against_id', auth()->user()->id)->count();
                    $schedulings_query = Scheduling::where('parent_id', parentId())
                        ->where('start_date', '<=', Carbon::now()->toDateString())
                        ->where('end_date', '>=', Carbon::now()->toDateString());
                    if (auth()->user()->type == 'client') {
                        $schedulings_query->Where('client', auth()->user()->id);
                    }
                    if (auth()->user()->type == 'security guard') {
                        $schedulings_query->Where('guard_id', auth()->user()->id);
                    }
                    $result['TodaySchedule'] = $schedulings_query->count();
                    return view('dashboard.notowner', compact('result', 'eventData', 'canClokin'));
                }
                return view('dashboard.index', compact('result', 'eventData', 'canClokin'));
            }
        } else {
            if (!file_exists(setup())) {
                header('location:install');
                die;
            } else {

                $landingPage = getSettingsValByName('landing_page');
                if ($landingPage == 'on') {
                    $subscriptions = Subscription::get();
                    $menus = Page::where('enabled', 1)->get();
                    $FAQs = FAQ::where('enabled', 1)->get();
                    return view('layouts.landing', compact('subscriptions', 'menus', 'FAQs'));
                } else {
                    return redirect()->route('login');
                }
            }
        }
    }

    public function organizationByMonth()
    {
        $start = strtotime(date('Y-01'));
        $end = strtotime(date('Y-12'));

        $currentdate = $start;

        $organization = [];
        while ($currentdate <= $end) {
            $organization['label'][] = date('M-Y', $currentdate);

            $month = date('m', $currentdate);
            $year = date('Y', $currentdate);
            $User = User::where('type', 'owner')->whereMonth('created_at', $month)->whereYear('created_at', $year)->count();
            if (env('APP_MODE') == 'demo') {
                $User = rand(10, 100);
            }
            $organization['data'][] = $User;
            $currentdate = strtotime('+1 month', $currentdate);
        }


        return $organization;
    }

    public function paymentByMonth()
    {
        $start = strtotime(date('Y-01'));
        $end = strtotime(date('Y-12'));

        $currentdate = $start;

        $payment = [];
        while ($currentdate <= $end) {
            $payment['label'][] = date('M-Y', $currentdate);

            $month = date('m', $currentdate);
            $year = date('Y', $currentdate);
            $PackageTransaction = PackageTransaction::whereMonth('created_at', $month)->whereYear('created_at', $year)->sum('amount');
            if (env('APP_MODE') == 'demo') {
                $PackageTransaction = rand(10, 100);
            }
            $payment['data'][] = $PackageTransaction;
            $currentdate = strtotime('+1 month', $currentdate);
        }

        return $payment;
    }

    public function expenseByMonth()
    {
        $start = strtotime(date('Y-01'));
        $end = strtotime(date('Y-12'));

        $currentdate = $start;

        $payment = [];
        while ($currentdate <= $end) {
            $payment['label'][] = date('M-Y', $currentdate);

            $month = date('m', $currentdate);
            $year = date('Y', $currentdate);
            $expense = Expense::where('parent_id', parentId())->whereMonth('date', $month)->whereYear('date', $year)->sum('amount');
            if (env('APP_MODE') == 'demo') {
                $expense = rand(10, 100);
            }
            $payment['expense'][] = $expense;
            $currentdate = strtotime('+1 month', $currentdate);
        }

        return $payment;
    }
}
