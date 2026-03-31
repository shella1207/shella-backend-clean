<?php

namespace App\Http\Controllers\Admin\TgaApi;

use App\Models\TgaRequest;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class TgaRequestLogController extends Controller
{
    public function index(Request $request)
    {
        $query = TgaRequest::query();

        // Filters
        if ($request->filled('label')) {
            $query->where('label', 'like', '%' . $request->label . '%');
        }
        if ($request->filled('model')) {
            $query->where('model', 'like', '%' . $request->model . '%');
        }
        if ($request->filled('model_id')) {
            $query->where('model_id', 'like', '%' . $request->model_id . '%');
        }
        if ($request->filled('mode')) {
            $query->where('mode', $request->mode);
        }
        if ($request->filled('success')) {
            $query->where('success', $request->success);
        }
        if ($request->filled('error_code')) {
            $query->where('error_code', 'like', '%' . $request->error_code . '%');
        }
        if ($request->filled('error_message')) {
            $query->where('error_message', 'like', '%' . $request->error_message . '%');
        }
        if ($request->filled('created_from')) {
            $query->whereDate('created_at', '>=', $request->created_from);
        }

        if ($request->filled('created_range')) {
            $dates = explode(' - ', $request->created_range);

            if (count($dates) === 2) {
                $startDate = $dates[0] . ' 00:00:00';
                $endDate = $dates[1] . ' 23:59:59';

                $query->whereBetween('created_at', [$startDate, $endDate]);
            }
        }



        // Newest first
        $logs = $query->orderBy('created_at', 'desc')->paginate(15); // pagination 15 per page

        return view('admin-views.tga.log.index', compact('logs'));
    }
}
