<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;

use App\Models\Worker;
use App\Models\Zone;
use App\CentralLogics\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WorkerController extends Controller
{
    // عرض جميع العمال
    public function index()
    {
        $workers = Worker::all();
        return response()->json($workers);
    }

    // تخزين عامل جديد
    public function store(Request $request)
    {
        // التحقق من صحة البيانات
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'email' => 'required|email|unique:workers',
            'driver_type' => 'required|string',
            'area' => 'required|string',
            'vehicle_type' => 'required|string',
            'id_type' => 'required|string',
            'id_number' => 'required|string',
            'id_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // صورة الهوية
             'zone_id' => 'sometimes|numeric|min:1',
            'module_id' => 'sometimes|numeric|min:1'
        ], [
            'email.unique' => translate('messages.email_unique'),
            'email.required' => translate('messages.email_required'),
            'email.email' => translate('messages.email_required'),
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 422);
        }

        // حفظ صورة الهوية إذا تم تحميلها
        $idImagePath = null;
        if ($request->hasFile('id_image')) {
            $idImagePath = $request->file('id_image')->store('id_images', 'public');
        }

        // إنشاء العامل
        $worker = Worker::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'driver_type' => $request->driver_type,
            'area' => $request->area,
            'vehicle_type' => $request->vehicle_type,
            'id_type' => $request->id_type,
            'id_number' => $request->id_number,
            'id_image' => $idImagePath,
            'module_id' => $request->module_id,
            'zone_id' => $request->zone_id,

        ]);

        return response()->json($worker, 201);
    }

    // عرض عامل محدد
    public function show($id)
    {
        $worker = Worker::findOrFail($id);
        return response()->json($worker);
    }

    // تحديث بيانات عامل
    public function update(Request $request, $id)
    {
        $worker = Worker::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'first_name' => 'sometimes|string',
            'last_name' => 'sometimes|string',
            'email' => 'sometimes|email|unique:workers,email,' . $worker->id,
            'driver_type' => 'sometimes|string',
            'area' => 'sometimes|string',
            'vehicle_type' => 'sometimes|string',
            'id_type' => 'sometimes|string',
            'id_number' => 'sometimes|string',
            'id_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'email.unique' => translate('messages.email_unique'),
            'email.email' => translate('messages.email_required'),
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 422);
        }

        // تحديث صورة الهوية إذا تم تحميلها
        if ($request->hasFile('id_image')) {
            $idImagePath = $request->file('id_image')->store('id_images', 'public');
            $worker->id_image = $idImagePath;
        }

        $worker->update($request->except('id_image'));
        return response()->json($worker);
    }

    // حذف عامل
    public function destroy($id)
    {
        $worker = Worker::findOrFail($id);
        $worker->delete();
        return response()->json(null, 204);
    }

    public function pending_requests(Request $request)
    {
        $zone_id = $request->query('zone_id', 'all');
        $search_by = $request->query('search_by');
        $key = explode(' ', $search_by);
        $type = $request->query('type', 'all');
        $module_id = $request->query('module_id', 'all');

        $workers = Worker::where('status', null)
            ->when(is_numeric($zone_id), function($query) use ($zone_id) {
                return $query->where('zone_id', $zone_id);
            })
            ->when(is_numeric($module_id), function($query) use ($module_id) {
                return $query->where('module_id', $module_id);
            })
            ->paginate(10); // استخدام الباجينيتور بدلاً من get()

        $zone = is_numeric($zone_id) ? Zone::findOrFail($zone_id) : null;
        return view('admin-views.worker.pending_requests', compact('workers', 'zone', 'type', 'search_by'));
    }

    public function deny_requests(Request $request)
    {
        $zone_id = $request->query('zone_id', 'all');
        $search_by = $request->query('search_by');
        $key = explode(' ', $search_by);
        $type = $request->query('type', 'all');
        $module_id = $request->query('module_id', 'all');

        $workers = Worker::where('status', 0)
            ->when(is_numeric($zone_id), function($query) use ($zone_id) {
                return $query->where('zone_id', $zone_id);
            })
            ->when(is_numeric($module_id), function($query) use ($module_id) {
                return $query->where('module_id', $module_id);
            })
            ->paginate(10); // استخدام الباجينيتور بدلاً من get()

        $zone = is_numeric($zone_id) ? Zone::findOrFail($zone_id) : null;
        return view('admin-views.worker.deny_requests', compact('workers', 'zone', 'type', 'search_by'));
    }
    public function update_application($id, $status)
    {
        // البحث عن المستثمر باستخدام الـ ID
        $investor = Worker::find($id);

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
    public function destroyblade($id)
    {
        $investor = Worker::find($id);

        $investor->delete();
        return redirect()->route('admin.workers.list')->with('success', 'تم حذف المستثمر بنجاح');
    }
    public function showplade($id)
    {
        $worker = Worker::findOrFail($id);
        return view('admin-views.worker.details', compact('worker'));
    }
    public function create()
    {
        $modules = \App\Models\Module::all();
        $zones = \App\Models\Zone::all();
        return view('admin-views.worker.index', compact('modules', 'zones'));
    }
    public function list(Request $request)
    {
        $search = $request->query('search');
        $workers = Worker::when($search, function ($query) use ($search) {
            $query->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
        })->paginate(10);

        return view('admin-views.worker.list', compact('workers'));
    }

    public function storeblade(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:workers,email',
            'driver_type' => 'required|string|max:255',
            'area' => 'required|string|max:255',
            'vehicle_type' => 'required|string|max:255',
            'id_type' => 'required|string|max:255',
            'id_number' => 'required|string|max:255',
            'id_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status' => 'required|in:0,1',
            'module_id' => 'required|exists:modules,id',
            'zone_id' => 'required|exists:zones,id',
        ]);

        $data = $request->except('id_image');

        if ($request->hasFile('id_image')) {
            $data['id_image'] = $request->file('id_image')->store('workers/id_images', 'public');
        }

        Worker::create($data);

        return redirect()->route('admin.workers.list')->with('success', translate('messages.worker_added_successfully'));
    }
}
