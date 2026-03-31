<?php
/**
 * Export Verifications Data
 * Access: shellafood.com/export_verifications.php?format=csv|excel|pdf
 */

// Include Laravel autoloader
require_once '../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once '../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

$format = $_GET['format'] ?? 'csv';

// Get all verification data
$verifications = DB::table('item_verifications')
    ->join('items', 'item_verifications.item_id', '=', 'items.id')
    ->select(
        'item_verifications.id as verification_id',
        'item_verifications.item_id',
        'items.name as item_name',
        'items.price as original_price',
        'item_verifications.verified_price',
        'item_verifications.price_difference',
        'item_verifications.verification_status',
        'item_verifications.verified_by',
        'item_verifications.verified_at',
        'item_verifications.created_at',
        'item_verifications.store_site_id',
        'item_verifications.notes'
    )
    ->orderBy('item_verifications.created_at', 'desc')
    ->get();

if ($format === 'csv') {
    // CSV Export
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="verifications_' . date('Y-m-d_H-i-s') . '.csv"');
    
    // Add BOM for UTF-8
    echo "\xEF\xBB\xBF";
    
    $output = fopen('php://output', 'w');
    
    // CSV Headers
    fputcsv($output, [
        'معرف التحقق',
        'معرف المنتج',
        'اسم المنتج',
        'السعر الأصلي',
        'السعر الصحيح',
        'الفرق في السعر',
        'حالة التحقق',
        'المتحقق',
        'تاريخ التحقق',
        'تاريخ الإنشاء',
        'المتجر',
        'ملاحظات'
    ]);
    
    // CSV Data
    foreach ($verifications as $verification) {
        $storeName = $verification->store_site_id == 1 ? 'كارفور' : ($verification->store_site_id == 2 ? 'باندا' : 'غير محدد');
        
        $statusLabels = [
            'verified' => 'صحيح',
            'wrong_price' => 'سعر خاطئ',
            'not_found' => 'غير موجود',
            'pending' => 'في الانتظار'
        ];
        
        fputcsv($output, [
            $verification->verification_id,
            $verification->item_id,
            $verification->item_name,
            $verification->original_price,
            $verification->verified_price ?? '',
            $verification->price_difference ?? '',
            $statusLabels[$verification->verification_status] ?? $verification->verification_status,
            $verification->verified_by ?? '',
            $verification->verified_at ? date('Y-m-d H:i:s', strtotime($verification->verified_at)) : '',
            date('Y-m-d H:i:s', strtotime($verification->created_at)),
            $storeName,
            $verification->notes ?? ''
        ]);
    }
    
    fclose($output);
    exit;
}

if ($format === 'excel') {
    // Excel Export (using simple HTML table that Excel can open)
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="verifications_' . date('Y-m-d_H-i-s') . '.xls"');
    
    echo "\xEF\xBB\xBF"; // BOM for UTF-8
    
    echo '<table border="1">';
    echo '<tr>';
    echo '<th>معرف التحقق</th>';
    echo '<th>معرف المنتج</th>';
    echo '<th>اسم المنتج</th>';
    echo '<th>السعر الأصلي</th>';
    echo '<th>السعر الصحيح</th>';
    echo '<th>الفرق في السعر</th>';
    echo '<th>حالة التحقق</th>';
    echo '<th>المتحقق</th>';
    echo '<th>تاريخ التحقق</th>';
    echo '<th>تاريخ الإنشاء</th>';
    echo '<th>المتجر</th>';
    echo '<th>ملاحظات</th>';
    echo '</tr>';
    
    foreach ($verifications as $verification) {
        $storeName = $verification->store_site_id == 1 ? 'كارفور' : ($verification->store_site_id == 2 ? 'باندا' : 'غير محدد');
        
        $statusLabels = [
            'verified' => 'صحيح',
            'wrong_price' => 'سعر خاطئ',
            'not_found' => 'غير موجود',
            'pending' => 'في الانتظار'
        ];
        
        echo '<tr>';
        echo '<td>' . $verification->verification_id . '</td>';
        echo '<td>' . $verification->item_id . '</td>';
        echo '<td>' . htmlspecialchars($verification->item_name) . '</td>';
        echo '<td>' . $verification->original_price . '</td>';
        echo '<td>' . ($verification->verified_price ?? '') . '</td>';
        echo '<td>' . ($verification->price_difference ?? '') . '</td>';
        echo '<td>' . ($statusLabels[$verification->verification_status] ?? $verification->verification_status) . '</td>';
        echo '<td>' . ($verification->verified_by ?? '') . '</td>';
        echo '<td>' . ($verification->verified_at ? date('Y-m-d H:i:s', strtotime($verification->verified_at)) : '') . '</td>';
        echo '<td>' . date('Y-m-d H:i:s', strtotime($verification->created_at)) . '</td>';
        echo '<td>' . $storeName . '</td>';
        echo '<td>' . ($verification->notes ?? '') . '</td>';
        echo '</tr>';
    }
    
    echo '</table>';
    exit;
}

if ($format === 'pdf') {
    // Simple PDF-like output (you can enhance this with a proper PDF library)
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="verifications_' . date('Y-m-d_H-i-s') . '.html"');
    
    echo '<!DOCTYPE html>';
    echo '<html lang="ar" dir="rtl">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<title>تقرير التحققات</title>';
    echo '<style>';
    echo 'body { font-family: Arial, sans-serif; direction: rtl; }';
    echo 'table { width: 100%; border-collapse: collapse; margin: 20px 0; }';
    echo 'th, td { border: 1px solid #ddd; padding: 8px; text-align: right; }';
    echo 'th { background-color: #f2f2f2; font-weight: bold; }';
    echo 'tr:nth-child(even) { background-color: #f9f9f9; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    echo '<h1>تقرير التحققات - ' . date('Y-m-d H:i:s') . '</h1>';
    echo '<table>';
    echo '<tr>';
    echo '<th>معرف التحقق</th>';
    echo '<th>معرف المنتج</th>';
    echo '<th>اسم المنتج</th>';
    echo '<th>السعر الأصلي</th>';
    echo '<th>السعر الصحيح</th>';
    echo '<th>الفرق في السعر</th>';
    echo '<th>حالة التحقق</th>';
    echo '<th>المتحقق</th>';
    echo '<th>تاريخ التحقق</th>';
    echo '<th>تاريخ الإنشاء</th>';
    echo '<th>المتجر</th>';
    echo '<th>ملاحظات</th>';
    echo '</tr>';
    
    foreach ($verifications as $verification) {
        $storeName = $verification->store_site_id == 1 ? 'كارفور' : ($verification->store_site_id == 2 ? 'باندا' : 'غير محدد');
        
        $statusLabels = [
            'verified' => 'صحيح',
            'wrong_price' => 'سعر خاطئ',
            'not_found' => 'غير موجود',
            'pending' => 'في الانتظار'
        ];
        
        echo '<tr>';
        echo '<td>' . $verification->verification_id . '</td>';
        echo '<td>' . $verification->item_id . '</td>';
        echo '<td>' . htmlspecialchars($verification->item_name) . '</td>';
        echo '<td>' . $verification->original_price . '</td>';
        echo '<td>' . ($verification->verified_price ?? '') . '</td>';
        echo '<td>' . ($verification->price_difference ?? '') . '</td>';
        echo '<td>' . ($statusLabels[$verification->verification_status] ?? $verification->verification_status) . '</td>';
        echo '<td>' . ($verification->verified_by ?? '') . '</td>';
        echo '<td>' . ($verification->verified_at ? date('Y-m-d H:i:s', strtotime($verification->verified_at)) : '') . '</td>';
        echo '<td>' . date('Y-m-d H:i:s', strtotime($verification->created_at)) . '</td>';
        echo '<td>' . $storeName . '</td>';
        echo '<td>' . ($verification->notes ?? '') . '</td>';
        echo '</tr>';
    }
    
    echo '</table>';
    echo '</body>';
    echo '</html>';
    exit;
}

// Default: redirect to dashboard
header('Location: verification_dashboard.php');
exit;


