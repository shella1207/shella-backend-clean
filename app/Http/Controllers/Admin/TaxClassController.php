<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TaxClass;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;


class TaxClassController extends Controller
{
    public function get_tax_classes(Request $request)
    {
        // $key = explode(' ', $request['q']);
        $key = explode(' ', $request->input('q', ''));


        $t_class = TaxClass::when($request->filled('store_id'), function ($query) use ($request) {
                $query->where(function($q) use ($request) {
                    $q->where('store_id', $request->store_id)
                      ->orWhereNull('store_id');
                });
            })
            ->when($request->filled('module_id'), function ($query) use ($request) {
                $query->where('module_id', $request->module_id);
            })
            ->when(!empty($key), function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->where('name', 'like', "%{$value}%");
                }
            })
            ->orderByRaw('
                CASE
                    WHEN store_id = ? THEN 0
                    WHEN store_id IS NOT NULL THEN 1
                    ELSE 2
                END',
                [$request->store_id]
            )
            ->get()
            ->map(function ($taxClass) {
                return [
                    'id' => $taxClass->id,
                    'reference' => $taxClass->name,
                    'tax' => $taxClass->tax, 
                    'tax_cal' => $taxClass->tax_cal
                ];
            });

        return response()->json($t_class);
    }
    public function index()
    {
        $taxClasses = TaxClass::all();
        return view('admin-views.tax-class.index', compact('taxClasses'));
    }

    public function create()
    {

        $stores = Store::all();
        return view('admin-views.tax-class.create', compact('stores'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tax' => 'required|numeric',
            'tax_cal'=> 'string|required',
            'store_id' => 'required|exists:stores,id',
            'name' => 'required',
        ]);

        if($request->tax_cal == 'default'){
            // Check if the combination of store_id and defult tax_cal already exists
            $exists = TaxClass::where('store_id', $request->store_id)
            ->where('tax_cal', $request->tax_cal)
            ->exists();
            }
            // Check if the combination of store_id and tax value already exists
            $exists = TaxClass::where('store_id', $request->store_id)
            ->where('tax', $request->tax)
            ->exists();


        if ($exists) {
            return redirect()->back()
                ->withErrors(['category_id' => 'A similar combination already exists.'])
                ->withInput();
        }

        TaxClass::create($request->only(['name', 'tax', 'tax_cal', 'store_id', 'category_id']));

        return redirect()->route('admin.tax-class.index')
            ->with('success', 'Tax class created successfully.');
    }


    public function edit($id)
    {

        $taxClass = TaxClass::findOrFail($id);
        $stores = Store::all();
        return view('admin-views.tax-class.edit', compact('taxClass', 'stores'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'tax' => 'required|numeric',
            'tax_cal' => 'required',
            'store_id' => 'required|exists:stores,id',
            'name' => 'required',
            'category_id' => 'required|exists:categories,id',
        ]);

        if($request->tax_cal == 'default'){
        // Check if the combination of store_id and defult tax_cal already exists
        $exists = TaxClass::where('store_id', $request->store_id)
        ->where('tax_cal', $request->tax_cal)
        ->exists();
        }
        // Check if the combination of store_id and tax value already exists
        $exists = TaxClass::where('store_id', $request->store_id)
        ->where('tax', $request->tax)
        ->exists();

        if ($exists) {
            return redirect()->back()
                ->withErrors(['category_id' => 'A similar combination already exists.'])
                ->withInput();
        }


        $taxClass = TaxClass::findOrFail($id);
        $taxClass->update($request->only(['name','tax', 'tax_cal', 'store_id']));
        return redirect()->route('admin.tax-class.index')->with('success', 'Tax class updated successfully.');
    }

    public function delete($id)
    {
        TaxClass::findOrFail($id)->delete();
        return redirect()->route('admin.tax-class.index')->with('success', 'Tax class deleted successfully.');
    }
}
