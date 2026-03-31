<?php

namespace Modules\QidhaWallet\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\QidhaWallet\Entities\NafathRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\CentralLogics\Helpers;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;

class NafathController extends Controller
{
     public function index(Request $request)
    {
        if (!session()->has('from_date')) {
            session()->put('from_date', Carbon::now()->startOfMonth()->toDateString());
            session()->put('to_date', Carbon::now()->endOfMonth()->toDateString());
        }

        $from = session('from_date');
        $to = session('to_date');
        $filter = $request->query('filter', 'all_time');

        $NafathRequest = NafathRequest::with(['user'])
            ->when($request->filled(['from', 'to']), function ($query) use ($request) {
                $query->whereBetween('created_at', [$request->from . ' 00:00:00', $request->to . ' 23:59:59']);
            })
            ->when($filter === 'custom' && $from && $to, function ($query) use ($from, $to) {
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
            ->when($request->filled('status') && $request->status !== 'all', function ($query) use ($request) {
                $query->where('status', $request->status);
            })
             ->when(isset($request->customer_id) && is_numeric($request->customer_id), function($query)use($request){
                $query->wherehas('wallet.user',    function ($q) use ($key) {
                    $q->whereHas('user_id',$request->customer_id);
                });
            })
            ->when($request->has('search'), function ($query) use ($request) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('national_id', 'like', "%{$search}%") 
                    ->orWhereHas('user', function ($subQ) use ($search) {
                        $subQ->where('f_name', 'like', "%{$search}%")
                            ->orWhere('l_name', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%");
                    });
                });
            })
            ->latest()
            ->paginate(config('default_pagination'));

        return view('admin-views.nafath.index',compact('NafathRequest'));
    }
}
