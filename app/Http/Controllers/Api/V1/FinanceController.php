<?php
namespace App\Http\Controllers\Api\V1;

use App\Models\Finance;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;

class FinanceController extends Controller {

    public function index() {
        return response()->json(Finance::all(), 200);
    }

    public function store(Request $request) {

        $validatedData = $request->validate([
            'first_name' => 'required|string',
            'father_name' => 'nullable|string',
            'grand_father_name' => 'nullable|string',
            'last_name' => 'required|string',
            'birth_date' => 'required|date',
            'nationality' => 'required|string',
            'marital_status' => 'required|string',
            'family_members' => 'nullable|integer',  // إضافة الحقل هنا
            'id_type' => 'required|string',
            'id_number' => 'required|string|unique:finances',
            'id_expiry' => 'required|date',
            'phone_number' => 'required|string',
            'whatsapp_number' => 'nullable|string',
            'email' => 'required|email|unique:finances',
            'city' => 'required|string',
            'district' => 'required|string',
            'home_type' => 'required|string',
            'home_ownership' => 'required|string',
            'full_address' => 'required|string',
            'company_name' => 'required|string',
            'year_of_work' => 'required|integer',
            'total_salary' => 'required|string',
            'detailed_job_description' => 'required|string',
            'sources_of_income' => 'nullable|string',
            'installments' => 'nullable|string',
            'home_location' => 'nullable|string',
            'work_location' => 'nullable|string',
        ]);

        $finance = Finance::create($validatedData);
        return response()->json($finance, 201);
    }

    // عرض بيانات مستخدم معين
    public function show($id) {
        $finance = Finance::find($id);
        if (!$finance) {
            return response()->json(['message' => 'غير موجود'], 404);
        }
        return response()->json($finance, 200);
    }

    // تحديث بيانات المستخدم
    public function update(Request $request, $id) {
        $finance = Finance::find($id);
        if (!$finance) {
            return response()->json(['message' => 'غير موجود'], 404);
        }

        $validatedData = $request->validate([
            'first_name' => 'sometimes|required|string',
            'last_name' => 'sometimes|required|string',
            'birth_date' => 'sometimes|required|date',
            'nationality' => 'sometimes|required|string',
            'marital_status' => 'sometimes|required|string',
            'id_type' => 'sometimes|required|string',
            'id_number' => 'sometimes|required|string|unique:finances,id_number,' . $id,
            'id_expiry' => 'sometimes|required|date',
            'phone_number' => 'sometimes|required|string',
            'whatsapp_number' => 'nullable|string',
            'email' => 'sometimes|required|email|unique:finances,email,' . $id,
            'city' => 'sometimes|required|string',
            'district' => 'sometimes|required|string',
            'home_type' => 'sometimes|required|string',
            'home_ownership' => 'sometimes|required|string',
            'full_address' => 'sometimes|required|string',
            'company_name' => 'sometimes|required|string',
            'year_of_work' => 'sometimes|required|integer',
            'total_salary' => 'sometimes|required|string',
            'detailed_job_description' => 'sometimes|required|string',
            'sources_of_income' => 'nullable|string',
            'installments' => 'nullable|string',
            'home_location' => 'nullable|string',
            'work_location' => 'nullable|string',
        ]);

        $finance->update($validatedData);
        return response()->json($finance, 200);
    }

    // حذف مستخدم معين
    public function destroy($id) {
        $finance = Finance::find($id);
        if (!$finance) {
            return response()->json(['message' => 'غير موجود'], 404);
        }

        $finance->delete();
        return response()->json(['message' => 'تم الحذف بنجاح'], 200);
    }
}
