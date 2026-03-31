<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PortalLogistice;
use App\Models\Zone;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Redirect;
use App\Models\PortalLogisticeNafathRequest;
use App\Models\PortalLogisticeContractSettings;
use Carbon\Carbon;

class PortalLogisticeController extends Controller
{
    public function update_application($id, $status)
    {
        // البحث عن المستثمر باستخدام الـ ID
        $investor = PortalLogistice::find($id);

        // إذا لم يتم العثور على المستثمر
        if (!$investor) {
            return redirect()->back()->with('error', translate('messages.investor_not_found'));
        }

        // تحديث حالة المستثمر
        $investor->status = $status;
        $investor->save();

        // رسالة نجاح بناءً على الحالة
        $message = $status == 1 ? translate('messages.application_approved') : translate('messages.application_denied');

        // إعادة التوجيه مع رسالة نجاح
        return redirect()->back()->with('success', $message);
    }
    public function index()
    {
        return response()->json(PortalLogistice::all(), 200);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'email' => 'required|email|unique:portal_logistices,email',
                'phone' => 'required|string|max:20',
                'city' => 'required|string|max:255',
                'nationality' => 'required|string|max:255',
                'about_me' => 'required|string',
                'amount' => 'required|numeric|min:1',
                'zone_id' => 'sometimes|numeric|min:1',
                'module_id' => 'sometimes|numeric|min:1'
            ]);

            $investor = PortalLogistice::create($validated);
            return response()->json($investor, 201);
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }
    }

    public function show($id)
    {
        $investor = PortalLogistice::find($id);
        if (!$investor) {
            return response()->json(['message' => 'PortalLogistice not found'], 404);
        }
        return response()->json($investor, 200);
    }

    public function update(Request $request, $id)
    {
        $investor = PortalLogistice::find($id);
        if (!$investor) {
            return response()->json(['message' => 'PortalLogistice not found'], 404);
        }

        $validated = $request->validate([
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:portal_logistices,email,' . $id,
            'phone' => 'sometimes|string|max:20',
            'city' => 'sometimes|string|max:255',
            'nationality' => 'sometimes|string|max:255',
            'about_me' => 'sometimes|string',
            'amount' => 'sometimes|numeric|min:1',
            'zone_id' => 'sometimes|numeric|min:1',
            'module_id' => 'sometimes|numeric|min:1'
        ]);

        $investor->update($validated);
        return response()->json($investor, 200);
    }

    public function destroy($id)
    {
        $investor = PortalLogistice::find($id);
        if (!$investor) {
            return response()->json(['message' => 'PortalLogistice not found'], 404);
        }
        $investor->delete();
        return response()->json(['message' => 'PortalLogistice deleted successfully'], 200);
    }

    public function destroyblade($id)
    {
        $investor = PortalLogistice::find($id);

        $investor->delete();
        return redirect()->route('admin.portallogistice.list')->with('success', 'تم حذف المستثمر بوابة التسهيل بنجاح');
    }
    public function pending_requests(Request $request)
    {
        $zone_id = $request->query('zone_id', 'all');
        $search_by = $request->query('search_by');
        $key = explode(' ', $search_by);
        $type = $request->query('type', 'all');
        $module_id = $request->query('module_id', 'all');

        $investors = PortalLogistice::where('status', null)
            ->when(is_numeric($zone_id), function($query) use ($zone_id) {
                return $query->where('zone_id', $zone_id);
            })
            ->when(is_numeric($module_id), function($query) use ($module_id) {
                return $query->where('module_id', $module_id);
            })
            ->paginate(10); // استخدام الباجينيتور بدلاً من get()

        $zone = is_numeric($zone_id) ? Zone::findOrFail($zone_id) : null;
        return view('admin-views.portal-logistice.pending_requests', compact('investors', 'zone', 'type', 'search_by'));
    }


    public function deny_requests(Request $request)
    {
        $zone_id = $request->query('zone_id', 'all');
        $search_by = $request->query('search_by');
        $key = explode(' ', $search_by);
        $type = $request->query('type', 'all');
        $module_id = $request->query('module_id', 'all');

        $investors = PortalLogistice::where('status', 0)
            ->when(is_numeric($zone_id), function($query) use ($zone_id) {
                return $query->where('zone_id', $zone_id);
            })
            ->when(is_numeric($module_id), function($query) use ($module_id) {
                return $query->where('module_id', $module_id);
            })
            ->paginate(10); // استخدام الباجينيتور بدلاً من get()

        $zone = is_numeric($zone_id) ? Zone::findOrFail($zone_id) : null;
        return view('admin-views.portal-logistice.deny_requests', compact('investors', 'zone', 'type', 'search_by'));
    }




    public function list(Request $request)
    {
        $key = explode(' ', $request['search']);

        $zone_id = $request->query('zone_id', 'all');
        $type = $request->query('type', 'all');
        $module_id = $request->query('module_id', 'all');

        $investors = PortalLogistice::when(is_numeric($zone_id), function($query) use ($zone_id) {
                return $query->where('zone_id', $zone_id);
            })
            ->when(is_numeric($module_id), function($query) use ($module_id) {
                return $query->where('module_id', $module_id);
            })
            ->when(isset($key), function($query) use ($key) {
                return $query->where(function($query) use ($key) {
                    foreach ($key as $value) {
                        $query->orWhere('first_name', 'like', "%{$value}%")
                              ->orWhere('family_name', 'like', "%{$value}%")
                              ->orWhere('email', 'like', "%{$value}%")
                              ->orWhere('phone', 'like', "%{$value}%");
                    }
                });
            })
            ->latest()
            ->paginate(config('default_pagination'));

        $zone = is_numeric($zone_id) ? Zone::findOrFail($zone_id) : null;
        return view('admin-views.portal-logistice.list', compact('investors', 'zone', 'type'));
    }


    public function showplade($id)
    {
        $investor = PortalLogistice::findOrFail($id);
        return view('admin-views.portal-logistice.details', compact('investor'));
    }
    public function create()
    {
        $modules = \App\Models\Module::all();
        $zones = \App\Models\Zone::all();
        return view('admin-views.portal-logistice.index', compact('modules', 'zones'));
    }

    public function storeblade(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:portal_logistices,email',
            'phone' => 'required|string|max:20',
            'city' => 'required|string|max:255',
            'nationality' => 'required|string|max:255',
            'about_me' => 'nullable|string',
            'amount' => 'required|numeric|min:1|max:9999999999', // Adjust max as needed
            'status' => 'required|in:0,1',
            'module_id' => 'required|exists:modules,id',
            'zone_id' => 'required|exists:zones,id',
        ]);

        PortalLogistice::create($request->all());

        return redirect()->route('admin.portallogistice.list')->with('success', translate('messages.investor_added_successfully'));
    }

    public function nafath(Request $request)
    {
        if (!session()->has('from_date')) {
            session()->put('from_date', Carbon::now()->startOfMonth()->toDateString());
            session()->put('to_date', Carbon::now()->endOfMonth()->toDateString());
        }

        $from = session('from_date');
        $to = session('to_date');
        $filter = $request->query('filter', 'all_time');

        $PortalLogisticeNafathRequest = PortalLogisticeNafathRequest::
            when($request->filled(['from', 'to']), function ($query) use ($request) {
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
             ->when(isset($request->customer_id) && is_numeric($request->customer_id), function($query) use ($request){
                $query->whereHas('wallet.user', function ($q) use ($request) {
                    $q->where('id', $request->customer_id);
                });
            })
            ->when($request->has('search'), function ($query) use ($request) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('national_id', 'like', "%{$search}%") 
                    ->orWhere('first_name_ar', 'like', "%{$search}%")
                    ->orWhere('first_name_en', 'like', "%{$search}%")
                    ->orWhere('last_name_ar', 'like', "%{$search}%")
                    ->orWhere('last_name_en', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(config('default_pagination'));
        return view('admin-views.portal-logistice.nafath',compact('PortalLogisticeNafathRequest'));
    }

    /**
     * Show contract settings edit page
     */
    public function contractSettings()
    {
        $settings = PortalLogisticeContractSettings::getSettings();
        return view('admin-views.portal-logistice.contract-settings', compact('settings'));
    }

    /**
     * Update contract settings
     */
    public function updateContractSettings(Request $request)
    {
        $request->validate([
            'motor_year' => 'required|string|max:10',
            'motor_model' => 'required|string|max:255',
            'rental_ownership_percentage' => 'required|string|max:10',
            'selling_price' => 'required|numeric|min:0',
            'rental_price' => 'required|numeric|min:0',
        ]);

        $settings = PortalLogisticeContractSettings::getSettings();
        $settings->update([
            'motor_year' => $request->motor_year,
            'motor_model' => $request->motor_model,
            'rental_ownership_percentage' => $request->rental_ownership_percentage,
            'selling_price' => $request->selling_price,
            'rental_price' => $request->rental_price,
        ]);

        return redirect()->route('admin.portallogistice.contract-settings')
            ->with('success', translate('messages.contract_settings_updated_successfully'));
    }
}