<?php
/**
 * Save Verification Data
 * Handles saving verification results to the database
 */

// Include Laravel autoloader
require_once '../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once '../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

// Set content type to JSON
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    if (!isset($input['item_id']) || !isset($input['verification_status'])) {
        throw new Exception('Missing required fields');
    }
    
    // Get item details to calculate price difference
    $item = DB::table('items')
        ->where('id', $input['item_id'])
        ->first();
    
    if (!$item) {
        throw new Exception('Item not found');
    }
    
    // Calculate price difference if verified_price is provided
    $priceDifference = null;
    if (isset($input['verified_price'])) {
        $priceDifference = $input['verified_price'] - $item->price;
    }
    
    // Determine store_site_id based on item
    $storeSiteId = $item->store_site_id;
    
    // Insert or update verification record
    $existingVerification = DB::table('item_verifications')
        ->where('item_id', $input['item_id'])
        ->first();
    
    // Use current timestamp for verification (ignore any verified_at from input)
    $verifiedAt = now();
    
    // Remove verified_at from input if it exists to prevent datetime issues
    if (isset($input['verified_at'])) {
        unset($input['verified_at']);
    }
    
    $verificationData = [
        'item_id' => $input['item_id'],
        'store_site_id' => $storeSiteId,
        'verification_status' => $input['verification_status'],
        'verified_price' => $input['verified_price'] ?? null,
        'price_difference' => $priceDifference,
        'notes' => $input['notes'] ?? null,
        'verified_by' => $input['verified_by'] ?? null,
        'verified_at' => $verifiedAt,
        'updated_at' => now()
    ];
    
    if ($existingVerification) {
        // Update existing record
        DB::table('item_verifications')
            ->where('item_id', $input['item_id'])
            ->update($verificationData);
    } else {
        // Insert new record
        $verificationData['created_at'] = now();
        DB::table('item_verifications')->insert($verificationData);
    }
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Verification saved successfully',
        'data' => [
            'item_id' => $input['item_id'],
            'status' => $input['verification_status'],
            'verified_price' => $input['verified_price'] ?? null,
            'price_difference' => $priceDifference
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
