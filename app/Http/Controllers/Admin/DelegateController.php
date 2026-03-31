<?php

namespace App\Http\Controllers\Admin;

use App\Models\Delegate;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\CentralLogics\Helpers;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;


class DelegateController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // تحديد الفترة من/إلى من السيشن إن لم تكن موجودة
        if (!session()->has('from_date')) {
            session()->put('from_date', Carbon::now()->startOfMonth()->toDateString());
            session()->put('to_date', Carbon::now()->endOfMonth()->toDateString());
        }

        $from = session('from_date');
        $to = session('to_date');
        $filter = $request->query('filter', 'all_time');

        $delegates = Delegate::with(['user'])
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
             ->when($request->filled('delegate_id') && is_numeric($request->delegate_id), function ($query) use ($request) {
                     $query->where('id', $request->delegate_id);
             })
            ->when($request->has('search'), function ($query) use ($request) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->WhereHas('user', function ($subQ) use ($search) {
                        $subQ->where('f_name', 'like', "%{$search}%")
                            ->orWhere('l_name', 'like', "%{$search}%")
                             ->orWhere('mobile', 'like', "%{$search}%");
                    });
                    

                });
            })
            ->latest()
            ->paginate(config('default_pagination'));

        return view('admin-views.delegate.index',compact('delegates'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $users = User::with('delegate')->doesntHave('delegate')->get();
        return view('admin-views.delegate.create',compact('users'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
         $validator = Validator::make($request->all(), [
            'user_id'=>'exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }

        
        $new = Delegate::create([
            'user_id' => $request->user_id,
            'status' => 'active',
        ]);

        if($new)
            return response()->json([], 200);
        else
        return response()->json(['errors'=>[
            'message'=>trans('messages.failed_to_create_delegate')
        ]], 200);



    }

    /**
     * Display the specified resource.
     */
    public function show(Delegate $delegate)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Delegate $delegate)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Delegate $delegate)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Delegate $delegate)
    {
        //
    }

    public function get_delegates(Request $request)
    {
        $key = explode(' ', $request['q']);
        
        $delegates = Delegate::with('user')
            ->whereHas('user', function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('f_name', 'like', "%{$value}%")
                    ->orWhere('l_name', 'like', "%{$value}%")
                    ->orWhere('phone', 'like', "%{$value}%");
                }
            })
            ->limit(8)
            ->get();

        // تنسيق البيانات للإرجاع
        $data = $delegates->map(function ($delegate) {
            $user = $delegate->user;
            return [
                'id' => $delegate->id,
                'text' => "{$user->f_name} {$user->l_name} ({$user->phone})"
            ];
        });

        // إضافة خيار "الكل" إذا طُلب
        if ($request->boolean('all')) {
            $data->push(['id' => false, 'text' => translate('messages.all')]);
        }

        return response()->json($data);
    }

    public function reject($id)
    {
        
        $Delegate = Delegate::findOrFail($id);
        $Delegate->status = 'rejected';
        $Delegate->save();

        return redirect()->back()->with('success', 'تم رفض الطلب بنجاح.');
    }

    public function active($id)
    {
        $Delegate = Delegate::findOrFail($id);
        $Delegate->status = 'active';
        $Delegate->save();

        return redirect()->back()->with('success', 'تم قبول الطلب بنجاح.');
    }

    public function deactivate($id)
    {
        $Delegate = Delegate::findOrFail($id);
        $Delegate->status = 'deactivate';
        $Delegate->save();

        return redirect()->back()->with('success', 'تم الغاء تفعيل المندوب بنجاح.');
    }

    public function update_settings(Request $request)
    {
        if (env('APP_MODE') == 'demo') {
            Toastr::info(translate('messages.update_option_is_disable_for_demo'));
            return back();
        }

        $request->validate([
            'delegate_badge_background' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'delegate_badge_title' => 'nullable|string|max:255',
            'delegate_badge_width' => 'required|numeric|min:0',
            'delegate_badge_height' => 'required|numeric|min:0',
        ]);

        if ($request->hasFile('delegate_badge_background')) {
            $image = $request->file('delegate_badge_background');
            if ($image->isValid()) {
                $imagePath = $image->store('delegate_badges', 'public');
                Helpers::businessUpdateOrInsert(['key' => 'delegate_badge_background'], ['value' => $imagePath]);
            }
        }

        Helpers::businessUpdateOrInsert(['key' => 'delegate_badge_title'], [
            'value' => $request['delegate_badge_title'] ?? ''
        ]);
        Helpers::businessUpdateOrInsert(['key' => 'delegate_badge_width'], [
            'value' => $request['delegate_badge_width'] ?? 0
        ]);
        Helpers::businessUpdateOrInsert(['key' => 'delegate_badge_height'], [
            'value' => $request['delegate_badge_height'] ?? 0
        ]);

        Toastr::success(translate('messages.delegate_settings_updated_successfully'));
        return back();
    }


}
