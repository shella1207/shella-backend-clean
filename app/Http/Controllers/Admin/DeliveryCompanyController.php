<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Models\DeliveryCompany;
use App\Models\User;

class DeliveryCompanyController extends Controller
{
    public function index()
    {
        // aziz: Memory optimization - paginate instead of loading all into RAM 🔥
        $companies = DeliveryCompany::paginate(25);
        return view('admin-views.delivery-company.index', compact('companies'));
    }

    public function create()
    {
        // aziz: Thin read - only select columns needed for dropdown 🔥
        $users = User::select('id', 'f_name', 'l_name', 'phone', 'email')->get();
        return view('admin-views.delivery-company.create' , compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'owner_id' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'phone' => 'required|string|max:255',
            'email' => 'required|email|unique:delivery_companies,email',
        ]);
        DeliveryCompany::create($request->all());
        return redirect()->route('admin.delivery-company.index')->with('success', 'Delivery company created successfully.');
    }

    public function show($id)
    {
        $company = DeliveryCompany::findOrFail($id);
        $deliveryMen = $company->deliveryMen()->get();
        return view('admin-views.delivery-company.show', compact('company' , 'deliveryMen'));
    }

    public function edit($id)
    {
        // aziz: Thin read - only select columns needed for dropdown 🔥
        $users = User::select('id', 'f_name', 'l_name', 'phone', 'email')->get();
        $company = DeliveryCompany::findOrFail($id);
        return view('admin-views.delivery-company.edit', compact('company', 'users'));
    }

    public function update(Request $request, $id)
    {
        $company = DeliveryCompany::findOrFail($id);
        $request->validate([
            'name' => 'required|string|max:255',
            'owner' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'phone' => 'required|string|max:255',
            'email' => 'required|email|unique:delivery_companies,email,' . $company->id,
        ]);
        $company->update($request->all());
        return redirect()->route('admin.delivery-company.index')->with('success', 'Delivery company updated successfully.');
    }

    public function destroy($id)
    {
        $company = DeliveryCompany::findOrFail($id);
        $company->delete();
        return redirect()->route('admin.delivery-company.index')->with('success', 'Delivery company deleted successfully.');
    }

    public function getDeliveryCompanies()
    {
        // aziz: Cache API response for 5 minutes 🔥
        $companies = Cache::remember('api_delivery_companies', 300, function() {
            return DeliveryCompany::select('id', 'name', 'phone', 'email')->get();
        });
        return response()->json($companies);
    }
}
