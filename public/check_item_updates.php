<?php
/**
 * Check Item Update Status
 * Analyzes when items were last updated and identifies stale data
 */

// Include Laravel autoloader
require_once '../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once '../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

// Get items update status for Carrefour and Panda
$carrefourStats = DB::table('items')
    ->where('store_site_id', 1)
    ->selectRaw('
        COUNT(*) as total_items,
        MAX(updated_at) as last_update,
        MIN(updated_at) as oldest_update,
        AVG(DATEDIFF(NOW(), updated_at)) as avg_days_old,
        SUM(CASE WHEN DATEDIFF(NOW(), updated_at) > 30 THEN 1 ELSE 0 END) as items_over_30_days,
        SUM(CASE WHEN DATEDIFF(NOW(), updated_at) > 7 THEN 1 ELSE 0 END) as items_over_7_days
    ')
    ->first();

$pandaStats = DB::table('items')
    ->where('store_site_id', 2)
    ->selectRaw('
        COUNT(*) as total_items,
        MAX(updated_at) as last_update,
        MIN(updated_at) as oldest_update,
        AVG(DATEDIFF(NOW(), updated_at)) as avg_days_old,
        SUM(CASE WHEN DATEDIFF(NOW(), updated_at) > 30 THEN 1 ELSE 0 END) as items_over_30_days,
        SUM(CASE WHEN DATEDIFF(NOW(), updated_at) > 7 THEN 1 ELSE 0 END) as items_over_7_days
    ')
    ->first();

// Get verification results correlation
$carrefourVerificationIssues = DB::table('item_verifications')
    ->join('items', 'item_verifications.item_id', '=', 'items.id')
    ->where('items.store_site_id', 1)
    ->whereIn('item_verifications.verification_status', ['wrong_price', 'not_found'])
    ->selectRaw('
        item_verifications.verification_status,
        COUNT(*) as count,
        AVG(DATEDIFF(NOW(), items.updated_at)) as avg_days_since_update,
        MAX(items.updated_at) as last_item_update
    ')
    ->groupBy('item_verifications.verification_status')
    ->get();

$pandaVerificationIssues = DB::table('item_verifications')
    ->join('items', 'item_verifications.item_id', '=', 'items.id')
    ->where('items.store_site_id', 2)
    ->whereIn('item_verifications.verification_status', ['wrong_price', 'not_found'])
    ->selectRaw('
        item_verifications.verification_status,
        COUNT(*) as count,
        AVG(DATEDIFF(NOW(), items.updated_at)) as avg_days_since_update,
        MAX(items.updated_at) as last_item_update
    ')
    ->groupBy('item_verifications.verification_status')
    ->get();

// Get last fetch times from site_stores
$lastFetchTimes = DB::table('site_stores')
    ->whereIn('id', [1, 2])
    ->select('id', 'name', 'last_fetched_cat', 'last_fetched_item')
    ->get();

// Check if Carrefour API is working
$carrefourApiTest = null;
try {
    $client = new \GuzzleHttp\Client();
    $response = $client->get('https://www.carrefoursa.com/api/v8/categories', [
        'headers' => [
            'appid' => 'Reactweb',
            'Accept' => 'application/json',
        ],
        'timeout' => 10
    ]);
    $carrefourApiTest = [
        'status' => $response->getStatusCode(),
        'working' => $response->getStatusCode() == 200,
        'response_time' => 'OK'
    ];
} catch (\Exception $e) {
    $carrefourApiTest = [
        'status' => 'Error',
        'working' => false,
        'error' => $e->getMessage()
    ];
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير تحديثات المنتجات</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: "Cairo", "Arial", sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            direction: rtl;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .alert {
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            font-weight: bold;
            text-align: center;
            font-size: 1.2rem;
        }
        
        .alert-danger {
            background: #fadbd8;
            color: #e74c3c;
            border-left: 5px solid #e74c3c;
        }
        
        .alert-warning {
            background: #fef9e7;
            color: #f39c12;
            border-left: 5px solid #f39c12;
        }
        
        .alert-success {
            background: #d5f4e6;
            color: #27ae60;
            border-left: 5px solid #27ae60;
        }
        
        .section {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .section-title {
            font-size: 1.5rem;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #3498db;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .stat-value.danger {
            color: #e74c3c;
        }
        
        .stat-value.warning {
            color: #f39c12;
        }
        
        .stat-value.success {
            color: #27ae60;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        table th,
        table td {
            padding: 12px;
            text-align: right;
            border-bottom: 1px solid #ecf0f1;
        }
        
        table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #2c3e50;
        }
        
        table tr:hover {
            background: #f8f9fa;
        }
        
        .recommendation {
            background: #d6eaf8;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            border-right: 5px solid #3498db;
        }
        
        .recommendation h3 {
            color: #2c3e50;
            margin-bottom: 15px;
        }
        
        .recommendation ul {
            margin-right: 20px;
            color: #34495e;
        }
        
        .recommendation li {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        
        .api-status {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        .api-status.working {
            background: #d5f4e6;
            color: #27ae60;
        }
        
        .api-status.error {
            background: #fadbd8;
            color: #e74c3c;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 تقرير تحديثات المنتجات</h1>
            <p>تحليل شامل لحالة تحديث المنتجات وعلاقتها بمشاكل التحقق</p>
            <p><small>تم الإنشاء: <?php echo date('Y-m-d H:i:s'); ?></small></p>
        </div>
        
        <!-- Critical Alert -->
        <?php
        $carrefourStale = $carrefourStats->items_over_30_days ?? 0;
        $pandaStale = $pandaStats->items_over_30_days ?? 0;
        $totalStale = $carrefourStale + $pandaStale;
        
        if ($totalStale > 100):
        ?>
        <div class="alert alert-danger">
            ⚠️ تحذير: يوجد <?php echo $totalStale; ?> منتج لم يتم تحديثه منذ أكثر من 30 يوم!
        </div>
        <?php elseif ($totalStale > 50): ?>
        <div class="alert alert-warning">
            ⚠️ تنبيه: يوجد <?php echo $totalStale; ?> منتج لم يتم تحديثه منذ أكثر من 30 يوم
        </div>
        <?php else: ?>
        <div class="alert alert-success">
            ✅ الوضع جيد: معظم المنتجات محدثة
        </div>
        <?php endif; ?>
        
        <!-- Carrefour Status -->
        <div class="section">
            <h2 class="section-title">📦 كارفور</h2>
            
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-label">إجمالي المنتجات</div>
                    <div class="stat-value"><?php echo number_format($carrefourStats->total_items ?? 0); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">آخر تحديث</div>
                    <div class="stat-value <?php echo (strtotime($carrefourStats->last_update ?? 'now') < strtotime('-7 days')) ? 'danger' : 'success'; ?>">
                        <?php echo $carrefourStats->last_update ? \Carbon\Carbon::parse($carrefourStats->last_update)->diffForHumans() : 'غير محدد'; ?>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">متوسط عمر البيانات</div>
                    <div class="stat-value warning"><?php echo round($carrefourStats->avg_days_old ?? 0, 1); ?> يوم</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">منتجات قديمة (+30 يوم)</div>
                    <div class="stat-value danger"><?php echo number_format($carrefourStats->items_over_30_days ?? 0); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">منتجات قديمة (+7 أيام)</div>
                    <div class="stat-value warning"><?php echo number_format($carrefourStats->items_over_7_days ?? 0); ?></div>
                </div>
            </div>
            
            <?php if ($carrefourVerificationIssues->count() > 0): ?>
            <h3 style="margin-top: 30px; margin-bottom: 15px; color: #e74c3c;">مشاكل التحقق وعلاقتها بعمر البيانات:</h3>
            <table>
                <thead>
                    <tr>
                        <th>نوع المشكلة</th>
                        <th>عدد الحالات</th>
                        <th>متوسط عمر المنتج (أيام)</th>
                        <th>آخر تحديث للمنتجات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($carrefourVerificationIssues as $issue): ?>
                    <tr>
                        <td>
                            <?php
                            echo $issue->verification_status == 'wrong_price' ? '❌ سعر خاطئ' : '🔍 غير موجود';
                            ?>
                        </td>
                        <td><strong><?php echo $issue->count; ?></strong></td>
                        <td style="color: <?php echo $issue->avg_days_since_update > 30 ? '#e74c3c' : '#f39c12'; ?>;">
                            <strong><?php echo round($issue->avg_days_since_update, 1); ?> يوم</strong>
                        </td>
                        <td><?php echo \Carbon\Carbon::parse($issue->last_item_update)->format('Y-m-d'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        
        <!-- Panda Status -->
        <div class="section">
            <h2 class="section-title">🐼 باندا</h2>
            
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-label">إجمالي المنتجات</div>
                    <div class="stat-value"><?php echo number_format($pandaStats->total_items ?? 0); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">آخر تحديث</div>
                    <div class="stat-value <?php echo (strtotime($pandaStats->last_update ?? 'now') < strtotime('-7 days')) ? 'danger' : 'success'; ?>">
                        <?php echo $pandaStats->last_update ? \Carbon\Carbon::parse($pandaStats->last_update)->diffForHumans() : 'غير محدد'; ?>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">متوسط عمر البيانات</div>
                    <div class="stat-value warning"><?php echo round($pandaStats->avg_days_old ?? 0, 1); ?> يوم</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">منتجات قديمة (+30 يوم)</div>
                    <div class="stat-value danger"><?php echo number_format($pandaStats->items_over_30_days ?? 0); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">منتجات قديمة (+7 أيام)</div>
                    <div class="stat-value warning"><?php echo number_format($pandaStats->items_over_7_days ?? 0); ?></div>
                </div>
            </div>
            
            <?php if ($pandaVerificationIssues->count() > 0): ?>
            <h3 style="margin-top: 30px; margin-bottom: 15px; color: #e74c3c;">مشاكل التحقق وعلاقتها بعمر البيانات:</h3>
            <table>
                <thead>
                    <tr>
                        <th>نوع المشكلة</th>
                        <th>عدد الحالات</th>
                        <th>متوسط عمر المنتج (أيام)</th>
                        <th>آخر تحديث للمنتجات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pandaVerificationIssues as $issue): ?>
                    <tr>
                        <td>
                            <?php
                            echo $issue->verification_status == 'wrong_price' ? '❌ سعر خاطئ' : '🔍 غير موجود';
                            ?>
                        </td>
                        <td><strong><?php echo $issue->count; ?></strong></td>
                        <td style="color: <?php echo $issue->avg_days_since_update > 30 ? '#e74c3c' : '#f39c12'; ?>;">
                            <strong><?php echo round($issue->avg_days_since_update, 1); ?> يوم</strong>
                        </td>
                        <td><?php echo \Carbon\Carbon::parse($issue->last_item_update)->format('Y-m-d'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        
        <!-- API Status -->
        <div class="section">
            <h2 class="section-title">🔌 حالة API</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>المتجر</th>
                        <th>حالة API</th>
                        <th>آخر جلب للفئات</th>
                        <th>آخر جلب للمنتجات</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>كارفور</strong></td>
                        <td>
                            <span class="api-status <?php echo $carrefourApiTest['working'] ? 'working' : 'error'; ?>">
                                <?php echo $carrefourApiTest['working'] ? '✅ يعمل' : '❌ لا يعمل'; ?>
                            </span>
                            <?php if (!$carrefourApiTest['working']): ?>
                                <br><small style="color: #e74c3c;"><?php echo $carrefourApiTest['error']; ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php
                            $carrefour = $lastFetchTimes->firstWhere('id', 1);
                            echo $carrefour->last_fetched_cat ?? 'غير محدد';
                        ?></td>
                        <td><?php echo $carrefour->last_fetched_item ?? 'غير محدد'; ?></td>
                    </tr>
                    <tr>
                        <td><strong>باندا</strong></td>
                        <td><span class="api-status working">⏳ لم يتم الفحص</span></td>
                        <td><?php
                            $panda = $lastFetchTimes->firstWhere('id', 2);
                            echo $panda->last_fetched_cat ?? 'غير محدد';
                        ?></td>
                        <td><?php echo $panda->last_fetched_item ?? 'غير محدد'; ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Recommendations -->
        <div class="section">
            <div class="recommendation">
                <h3>🎯 التوصيات والإجراءات المطلوبة:</h3>
                <ul>
                    <?php if ($carrefourStale > 50 || $pandaStale > 50): ?>
                    <li><strong>عاجل:</strong> تحديث المنتجات القديمة - يوجد عدد كبير من المنتجات لم تُحدث منذ فترة طويلة</li>
                    <?php endif; ?>
                    
                    <?php if ($carrefourVerificationIssues->count() > 0): ?>
                    <li><strong>هام:</strong> مشاكل التحقق في كارفور مرتبطة بعمر البيانات - يجب إعادة جلب المنتجات من API</li>
                    <?php endif; ?>
                    
                    <?php if (!$carrefourApiTest['working']): ?>
                    <li><strong>عاجل جداً:</strong> Carrefour API لا يعمل! يجب فحص الاتصال والأذونات</li>
                    <?php endif; ?>
                    
                    <li><strong>توصية:</strong> جدولة تحديث تلقائي للمنتجات كل 24-48 ساعة</li>
                    <li><strong>توصية:</strong> إنشاء نظام مراقبة لتنبيهك عندما تصبح البيانات قديمة</li>
                    <li><strong>توصية:</strong> فحص وتحديث المنتجات التي أبلغ عنها boss بأنها خاطئة أو غير موجودة</li>
                </ul>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="section" style="text-align: center;">
            <h3 style="margin-bottom: 20px;">🔧 إجراءات سريعة</h3>
            <a href="verification_dashboard.php" style="display: inline-block; background: #3498db; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; margin: 5px; font-weight: bold;">
                📊 لوحة التحكم الرئيسية
            </a>
            <a href="aziz_working.php" style="display: inline-block; background: #27ae60; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; margin: 5px; font-weight: bold;">
                ✅ صفحة التحقق
            </a>
        </div>
    </div>
</body>
</html>
