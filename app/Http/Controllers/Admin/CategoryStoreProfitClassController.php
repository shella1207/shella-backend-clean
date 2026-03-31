<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Store;
use App\Models\ProfitClass;
use App\Models\CategoryStoreProfitClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;


class CategoryStoreProfitClassController extends Controller
{
    public function index()
    {
        $mappings = CategoryStoreProfitClass::with(['category', 'profitClass'])->get();
        return view('admin-views.category-store-profit-class.index', compact('mappings'));
    }

    public function create()
    {
        // aziz: Cache dropdown data for 1 hour - prevents ::all() on every page load 🔥
        $categories = Cache::remember('admin_categories_dropdown', 3600, function() {
            return Category::select('id', 'name', 'parent_id')->get();
        });
        $profitClasses = Cache::remember('admin_profit_classes_dropdown', 3600, function() {
            return ProfitClass::select('id', 'name', 'p_margin')->get();
        });
        $stores = Cache::remember('admin_stores_dropdown', 3600, function() {
            return Store::select('id', 'name', 'zone_id', 'module_id')->get();
        });
        return view('admin-views.category-store-profit-class.create', compact('categories', 'profitClasses', 'stores'));
    }

    public function store(Request $request)
    {
        $allStores = $request->boolean('all_stores');

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'profit_class_id' => 'required|exists:profit_classes,id',
            'all_stores' => 'nullable|boolean',
            'store_ids' => [$allStores ? 'nullable' : 'required', 'array'],
            'store_ids.*' => 'exists:stores,id',
        ]);

        $categoryId = $validated['category_id'];
        $profitClassId = $validated['profit_class_id'];
        $storeIds = $allStores ? [] : $validated['store_ids'];

        // Fetch all relations for this category (across all profit classes)
        $existingRelations = CategoryStoreProfitClass::where('category_id', $categoryId)->get();
        foreach ($existingRelations as $relation) {
            if ($relation->all_stores) {
                // A relation already maps all stores for this category => conflict
                return back()->withErrors(['relation' => 'A mapping for all stores already exists for this category.']);
            }

            if ($allStores) {
                // You're trying to map all stores, but specific stores are already mapped => conflict
                return back()->withErrors(['relation' => 'Cannot assign all stores because specific store mappings already exist for this category.']);
            }

            // Check if submitted store_ids intersect with any existing store_ids
            $existingStoreIds = $relation->store_ids ?? [];
            $conflictingStoreIds = array_intersect($storeIds, $existingStoreIds);

            if (!empty($conflictingStoreIds)) {
                return back()->withErrors(['relation' => 'One or more of the selected stores are already mapped to this category.']);
            }
        }

        $validated['store_ids'] = $storeIds;
        $validated['all_stores'] = $allStores;

        $categoryStoreProfitClass = CategoryStoreProfitClass::create($validated);
        $categoryStoreProfitClass->updateProductPricesCSPC();

        return redirect()->route('admin.category-store-profit-class.index')->with('success', 'Mapping created successfully.');
    }


    public function edit(CategoryStoreProfitClass $categoryStoreProfitClass)
    {
        // aziz: Reuse cached dropdown data from create() 🔥
        $categories = Cache::remember('admin_categories_dropdown', 3600, function() {
            return Category::select('id', 'name', 'parent_id')->get();
        });
        $profitClasses = Cache::remember('admin_profit_classes_dropdown', 3600, function() {
            return ProfitClass::select('id', 'name', 'p_margin')->get();
        });
        $stores = Cache::remember('admin_stores_dropdown', 3600, function() {
            return Store::select('id', 'name', 'zone_id', 'module_id')->get();
        });
        $oldStores = $categoryStoreProfitClass->all_stores ? DB::table('category_store')
            ->where('category_id', $categoryStoreProfitClass->category_id)
            ->pluck('store_id') :
        $categoryStoreProfitClass->store_ids;
        return view('admin-views.category-store-profit-class.edit', [
            'mapping' => $categoryStoreProfitClass,
            'categories' => $categories,
            'profitClasses' => $profitClasses,
            'stores' => $stores,
            'old_stores' => $oldStores
        ]);
    }

    public function update(Request $request, CategoryStoreProfitClass $categoryStoreProfitClass)
    {
        $allStores = $request->boolean('all_stores');

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'profit_class_id' => 'required|exists:profit_classes,id',
            'all_stores' => 'nullable|boolean',
            'store_ids' => [$allStores ? 'nullable' : 'required', 'array'],
            'store_ids.*' => 'exists:stores,id',
            'old_stores' => 'required', 'array'
        ]);

        $categoryId = $validated['category_id'];
        $profitClassId = $validated['profit_class_id'];
        $storeIds = $allStores ? [] : $validated['store_ids'];

        // Fetch all relations for this category (across all profit classes)
        // Exclude the current one
        $existingRelations = CategoryStoreProfitClass::where('category_id', $categoryId)->
        where('id', '!=',$categoryStoreProfitClass->id)
        ->get();

        foreach ($existingRelations as $relation) {
            if ($relation->all_stores) {
                // A relation already maps all stores for this category => conflict
                return back()->withErrors(['relation' => 'A mapping for all stores already exists for this category.']);
            }

            if ($allStores) {
                // You're trying to map all stores, but specific stores are already mapped => conflict
                return back()->withErrors(['relation' => 'Cannot assign all stores because specific store mappings already exist for this category.']);
            }

            // Check if submitted store_ids intersect with any existing store_ids
            $existingStoreIds = $relation->store_ids ?? [];
            $conflictingStoreIds = array_intersect($storeIds, $existingStoreIds);

            if (!empty($conflictingStoreIds)) {
                return back()->withErrors(['relation' => 'One or more of the selected stores are already mapped to this category.']);
            }
        }

        $validated['store_ids'] = $storeIds;
        $validated['all_stores'] = $allStores;
        $oldStores = $validated['old_stores'];
        $categoryStoreProfitClass->update($validated);
        $categoryStoreProfitClass->updateProductPricesCSPC();
        if(!$allStores){
            $diff_stores = array_diff($oldStores, $request->store_ids);
            foreach($diff_stores as $store_id){
                $store = Store::find($store_id);
                $store->updateAllProductPrices();
            }
        }
        return redirect()->route('admin.category-store-profit-class.index')->with('success', 'Mapping updated successfully.');
    }
    public function destroy($id)
    {
        $relation = CategoryStoreProfitClass::findOrFail($id);
        $stores = collect();

        if ($relation->all_stores) {
            $stores = Store::whereHas('categories', function ($query) use ($relation) {
                $query->where('categories.id', $relation->category_id);
            })->get();
        } else {
            $stores = Store::whereIn('id', $relation->store_ids)->get();
        }
        $relation->delete();

        foreach ($stores as $store) {
            try {
                $store->updateAllProductPrices();
            } catch (\Exception $e) {
                Log::error("Failed to update prices for store ID {$store->id}: {$e->getMessage()}");
            }
        }
        return redirect()->route('admin.category-store-profit-class.index')
            ->with('success', 'Mapping deleted successfully.');
    }

    public function getProfitClasses($categoryId)
    {
        $category = Category::find($categoryId);

        if ($category) {
            $profitClasses = $category->profitClasses;  // Fetch the related profit classes
            return response()->json($profitClasses);
        }

        return response()->json([], 404);  // If category not found, return an empty response
    }


    public function getStores($categoryId)
    {
        // Get stores that belong to the selected category
        $stores = Store::whereHas('categories', function($query) use ($categoryId) {
            $query->where('category_id', $categoryId);
        })->get();

        return response()->json($stores);
    }
}
