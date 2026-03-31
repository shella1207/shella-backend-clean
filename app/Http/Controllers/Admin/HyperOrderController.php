<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\HyperOrder;

use Illuminate\Http\Request;

class HyperOrderController extends Controller
{
    public function index()
    {
        // Fetch all records from the hyper_orders table
        $hyperOrders = HyperOrder::all();

        // dd($hyperOrders[0]->original_cart[0]['name'], $hyperOrders[0]->original_cart[0]['price']);
        // Pass the transformed data to the view
        return view('admin-views.hyperorder.index', compact('hyperOrders'));
    }

    public function view($id)
    {
        // Retrieve the specified hyper order or fail with a 404 error.
        $hyperOrder = HyperOrder::findOrFail($id);

        // Return the view 'hyper-orders.show' with the order data.
        return view('admin-views.hyperorder.view', compact('hyperOrder'));
    }
}
