<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProfitClass;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\CategoryStoreProfitClass;
use App\Models\Category;
use Brian2694\Toastr\Facades\Toastr;


class ProfitClassController extends Controller
{

    public function get_profit_classes(Request $request, $category_id = null)
    {
        $query = $request->get('q');
        $perPage = 20;

        if ($category_id) {
            // Get profit classes related to the specified category
            $category = Category::find($category_id);

            if (!$category) {
                return response()->json([], 404); // Category not found
            }

            $profitClasses = $category->profit_classes()
                ->when($query, function ($q) use ($query) {
                    $q->where('name', 'like', '%' . $query . '%');
                })
                ->limit($perPage)
                ->get();
        } else {
            // Get all profit classes (filtered optionally)
            $profitClasses = ProfitClass::when($query, function ($q) use ($query) {
                    $q->where('name', 'like', '%' . $query . '%');
                })
                ->limit($perPage)
                ->get();
        }

        // Return as plain JSON (not in Select2 format)
        return response()->json($profitClasses->map(function ($profitClass) {
            return [
                'id' => $profitClass->id,
                'name' => $profitClass->name,
            ];
        }));
    }

    public function index()
    {
        $profitClasses = ProfitClass::all();
        return view('admin-views.profit-class.index', compact('profitClasses'));
    }

    public function create()
    {

        $stores = Store::all();
        return view('admin-views.profit-class.create', compact('stores'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'p_margin' => 'required|numeric',
            'name' => [
                'required',
                Rule::unique('profit_classes'),
            ],
        ]);

        $profitClass = ProfitClass::create($request->only(['name','p_margin',]));
        $profitClass->updateProductPrices();

        if($request->has('category_ids')){
            $profitClass->categories()->sync($request->category_ids);
        }

        return redirect()->route('admin.profit-class.index')
        ->with('success', 'Profit class created successfully.');
    }


    public function edit($id)
    {
        $profitClass = ProfitClass::findOrFail($id);
        $stores = Store::all();
        return view('admin-views.profit-class.edit', compact('profitClass', 'stores'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'p_margin' => 'required|numeric',
            'name' => [
                'required',
                Rule::unique('profit_classes')->ignore($id),
            ],
        ]);

        $diff_categories = array_diff($request->old_category_ids, $request->category_ids);
        foreach($diff_categories as $category_id){
            $relation = CategoryStoreProfitClass::where('profit_class_id', $id)
                ->where('category_id', $category_id)
                ->first();
            if($relation){
                Toastr::error('A Profit Class relation exists for the removed categories, please remove the relation first');
                return back();
            }
        }

        $profitClass = ProfitClass::findOrFail($id);
        $profitClass->update($request->only(['p_margin', 'name']));

        if($request->has('category_ids')){
            $profitClass->categories()->sync($request->category_ids);
        }

        $profitClass->updateProductPrices();

        return redirect()->route('admin.profit-class.index')->with('success', 'Profit class updated successfully.');
    }

    public function delete($id)
    {
        $relation = CategoryStoreProfitClass::where('profit_class_id', $id)->first();
        if($relation){
            Toastr::error('A Profit Class relation exists for the Profit Class, please remove the relation first');
            return back();
        }
        ProfitClass::findOrFail($id)->delete();
        return redirect()->route('admin.profit-class.index')->with('success', 'Profit class deleted successfully.');
    }
}
