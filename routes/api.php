Route::prefix('v1')->group(function () {

    Route::get('customer/delegate/get-delegate-status', function () {
        return response()->json([
            'status' => false,
            'delegate' => null
        ]);
    });

});
