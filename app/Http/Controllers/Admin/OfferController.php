<?php
namespace App\Http\Controllers\Admin;

use App\Models\Offer;
use App\Models\Item;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class OfferController extends Controller
{
    public function index()
    {
        $offers = Offer::withCount('items')->get();
        return view('admin-views.offer.index', compact('offers'));
    }

    public function view($id){
        $offer = Offer::findOrFail($id);
        return view('admin-views.offer.view', compact('offer'));
    }

    public function create()
    {
        return view('admin-views.offer.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'reference' => 'required|string|max:255|unique:offers,reference',
            'name' => 'required|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'discount_max' => 'required|numeric|regex:/^\d{1,2}(\.\d{2})?$/',
            'banner' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $data = $request->only(['name', 'start_date', 'end_date', 'reference', 'discount_max']);

        if ($request->hasFile('banner')) {
            // Store in storage/app/public/offers-banners
            $img = $request->file('banner')->store('offers-banners', 'public');
            $data['banner'] = basename($img);
        }

        $offer = Offer::create($data);

        return redirect()->route('admin.offer.index')->with('success', 'Offer created successfully');
    }

    public function edit($id)
    {
        $offer = Offer::findOrFail($id);
        return view('admin-views.offer.edit', compact('offer'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'reference' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'discount_max' => 'required|numeric|regex:/^\d{1,2}(\.\d{2})?$/',
        ]);
        $offer = Offer::findOrFail($id);
        $offer->update($request->only(['name', 'start_date', 'end_date', 'reference', 'discount_max']));
        return redirect()->route('admin.offer.index')->with('success', 'Offer updated successfully');
    }

    public function destroy($id)
    {
        $offer = Offer::findOrFail($id);
        $offer->delete();
        return redirect()->route('admin.offer.index')->with('success', 'Offer deleted successfully');
    }
}
