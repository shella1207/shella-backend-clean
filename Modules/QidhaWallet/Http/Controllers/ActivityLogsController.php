<?php

namespace Modules\QidhaWallet\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Spatie\Activitylog\Models\Activity;
use Modules\QidhaWallet\Entities\Wallet;
use Carbon\Carbon;



class ActivityLogsController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'all_time');

        // aziz: request params take precedence over session data 🔥
        // user input > session state for consistency 💀
        if ($request->has('from') || $request->has('to')) {
            // when request has dates, use them and update session
            $from = $request->input('from');
            $to = $request->input('to');
            
            if ($from) {
                session()->put('from_date', $from);
            }
            if ($to) {
                session()->put('to_date', $to);
            }
        } else {
            // fallback to session or default to current month
            if (!session()->has('from_date')) {
                session()->put('from_date', Carbon::now()->startOfMonth()->toDateString());
                session()->put('to_date', Carbon::now()->endOfMonth()->toDateString());
            }
            $from = session('from_date');
            $to = session('to_date');
        }

        $activities = Activity::with(['causer', 'subject.user'])
            ->when($request->filled(['from', 'to']), function ($query) use ($request) {
                $query->whereBetween('created_at', [$request->from . ' 00:00:00', $request->to . ' 23:59:59']);
            })
            ->when($filter === 'custom' && $from && $to && !$request->filled(['from', 'to']), function ($query) use ($from, $to) {
                $query->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59']);
            })
            ->when($filter === 'this_year', function ($query) {
                $query->whereYear('created_at', now()->year);
            })
            ->when($filter === 'this_month', function ($query) {
                $query->whereYear('created_at', now()->year)
                    ->whereMonth('created_at', now()->month);
            })
            ->when($filter === 'previous_year', function ($query) {
                $query->whereYear('created_at', now()->subYear()->year);
            })
            ->when($filter === 'this_week', function ($query) {
                $query->whereBetween('created_at', [
                    now()->startOfWeek()->format('Y-m-d 00:00:00'),
                    now()->endOfWeek()->format('Y-m-d 23:59:59')
                ]);
            })
            ->when($request->filled('event') && $request->event !== 'all', function ($query) use ($request) {
                $query->where('event', $request->event);
            })
            ->when($request->filled('customer_id') && is_numeric($request->customer_id), function ($query) use ($request) {
                $query->whereHas('subject.user', function ($q) use ($request) {
                    $q->where('id', $request->customer_id);
                });
            })
            ->when($request->has('search'), function ($query) use ($request) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('description', 'like', "%{$search}%")
                    ->orWhere('event', 'like', "%{$search}%")
                    ->orWhereHas('causer', function ($subQ) use ($search) {
                        $subQ->where('f_name', 'like', "%{$search}%")
                            ->orWhere('l_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('subject.user', function ($subQ) use ($search) {
                        $subQ->where('f_name', 'like', "%{$search}%")
                            ->orWhere('l_name', 'like', "%{$search}%");
                    });
                });
            })
            ->latest()
            ->paginate(config('default_pagination'));

        return view('qidhawallet::activity_logs.index', compact('activities'));
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('qidhawallet::create');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('qidhawallet::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('qidhawallet::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        //
    }
}
