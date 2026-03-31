<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Delegate;
use Illuminate\Support\Facades\Validator;
use App\CentralLogics\Helpers;

class DelegateController extends Controller
{
    public function store(Request $request)
    {
        // التحقق من صحة البيانات
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'f_name' => 'required|string',
            'l_name' => 'required|string',
            'mobile' => 'required|string|max:20',
            'id_photo' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => Helpers::error_processor($validator)
            ], 422);
        }

        // التحقق مما إذا كان المستخدم لديه سجل Delegate بالفعل
        $delegate_exist = Delegate::where('user_id', $request->user_id)->exists();

        if ($delegate_exist) {
            return response()->json([
                'errors' => 'تم تقديم طلبك مسبقاً'
            ], 409);
        }

        $path = $request->file('id_photo')->store('delegate_id_photo', 'public');

        // إنشاء السجل
        $delegate = Delegate::create([
            'user_id' => $request->user_id,
            'f_name' => $request->f_name,
            'l_name' => $request->l_name,
            'mobile' => $request->mobile,
            'id_photo' => $path,
        ]);

        return response()->json([
            'message' => 'تم تقديم طلبك  بنجاح',
            
        ], 201);
    }

    public function get_delegate_status()
    {
        $user = auth()->user();

        if (!$user->delegate) {
            return response()->json([
                'message' => 'لا يوجد سجل مندوب مرتبط بهذا المستخدم'
            ], 404);
        }

        return response()->json([
            'delegate_status' => $user->delegate->status,
        ], 200);
    }

}
