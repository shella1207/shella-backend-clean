<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RegistrationActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RegistrationActivityController extends Controller
{
   
    public function index(Request $request)
    {
        $query = RegistrationActivity::query()
            ->with('user') 
            ->latest();

        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

      

        if ($request->has('type') && $request->type != 'all') {
            $query->where('type', $request->type);
        }

        if ($request->has('filter')) {
            $filter = $request->filter;
            $now = Carbon::now();

            if ($filter == 'this_year') {
                $query->whereYear('created_at', $now->year);
            } elseif ($filter == 'previous_year') {
                $query->whereYear('created_at', $now->subYear()->year);
            } elseif ($filter == 'this_month') {
                $query->whereMonth('created_at', $now->month)
                    ->whereYear('created_at', $now->year);
            } elseif ($filter == 'this_week') {
                $query->whereBetween('created_at', [
                    $now->startOfWeek(),
                    $now->endOfWeek()
                ]);
            } elseif ($filter == 'custom' && $request->has(['from', 'to'])) {
                $query->whereBetween('created_at', [
                    $request->from . ' 00:00:00',
                    $request->to . ' 23:59:59'
                ]);
            }
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where('session_id', 'like', "%{$search}%");
        }

        $activities = $query->paginate(config('default_pagination'));

        return view('registraion_activity.index', compact('activities'));

    }

    
    public function filter(Request $request)
    {
        session()->put('from_date', $request->from);
        session()->put('to_date', $request->to);
        
        return back();
    }

   
    public function show($id)
    {
        $activity = RegistrationActivity::with('user')->findOrFail($id);
        
        return view('registraion_activity.show', compact('activity'));
    }

    /**
     * تصدير البيانات بصيغة Excel أو CSV
     */
    public function export(Request $request, $type)
    {
        $query = RegistrationActivity::query()
            ->with('user')
            ->latest();

        // تطبيق نفس شروط الفلترة المستخدمة في index
        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('type') && $request->type != 'all') {
            $query->where('type', $request->type);
        }

        if ($request->has('filter')) {
            $filter = $request->filter;
            $now = Carbon::now();

            if ($filter == 'this_year') {
                $query->whereYear('created_at', $now->year);
            } elseif ($filter == 'previous_year') {
                $query->whereYear('created_at', $now->subYear()->year);
            } elseif ($filter == 'this_month') {
                $query->whereMonth('created_at', $now->month)
                    ->whereYear('created_at', $now->year);
            } elseif ($filter == 'this_week') {
                $query->whereBetween('created_at', [
                    $now->startOfWeek(),
                    $now->endOfWeek()
                ]);
            } elseif ($filter == 'custom' && $request->has(['from', 'to'])) {
                $query->whereBetween('created_at', [
                    $request->from . ' 00:00:00',
                    $request->to . ' 23:59:59'
                ]);
            }
        }

        $activities = $query->get();

        // تحضير البيانات للتصدير
        $data = [];
        foreach ($activities as $activity) {
            $data[] = [
                'Session ID' => $activity->session_id,
                'User' => $activity->user ? $activity->user->full_name : 'Guest',
                'Status' => ucfirst($activity->status),
                'Type' => ucfirst($activity->type),
                'Exit Type' => $activity->exit_type ?? '-',
                'Started At' => $activity->created_at->format('Y-m-d H:i:s'),
                'Last Activity' => $activity->updated_at->format('Y-m-d H:i:s'),
                'Form Data' => json_encode($activity->form_data)
            ];
        }

        // التصدير حسب النوع المطلوب
        if ($type == 'excel') {
            return (new \App\Exports\RegistrationActivityExport($data))->download('registration_activities.xlsx');
        } elseif ($type == 'csv') {
            return (new \App\Exports\RegistrationActivityExport($data))->download('registration_activities.csv');
        }

        return back();
    }
}