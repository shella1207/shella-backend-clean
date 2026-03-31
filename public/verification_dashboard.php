<?php
/**
 * Verification Results Dashboard
 * Access: shellafood.com/verification_dashboard.php
 */

// Include Laravel autoloader
require_once '../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once '../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

// Get verification statistics
$totalVerifications = DB::table('item_verifications')->count();
$verifiedCount = DB::table('item_verifications')->where('verification_status', 'verified')->count();
$wrongPriceCount = DB::table('item_verifications')->where('verification_status', 'wrong_price')->count();
$notFoundCount = DB::table('item_verifications')->where('verification_status', 'not_found')->count();
$pendingCount = DB::table('item_verifications')->where('verification_status', 'pending')->count();

// Get verifications by store
$carrefourVerifications = DB::table('item_verifications')
    ->where('store_site_id', 1)
    ->count();
$pandaVerifications = DB::table('item_verifications')
    ->where('store_site_id', 2)
    ->count();

// Get recent verifications
$recentVerifications = DB::table('item_verifications')
    ->join('items', 'item_verifications.item_id', '=', 'items.id')
    ->select('item_verifications.*', 'items.name as item_name', 'items.price as item_price', 'items.image as item_image')
    ->orderBy('item_verifications.created_at', 'desc')
    ->limit(20)
    ->get();

// Get price differences for wrong price items
$priceDifferences = DB::table('item_verifications')
    ->where('verification_status', 'wrong_price')
    ->whereNotNull('price_difference')
    ->select('price_difference')
    ->get();

$avgPriceDifference = $priceDifferences->avg('price_difference');
$maxPriceDifference = $priceDifferences->max('price_difference');
$minPriceDifference = $priceDifferences->min('price_difference');

// Get verifications by verifier
$verificationsByVerifier = DB::table('item_verifications')
    ->select('verified_by', DB::raw('count(*) as count'))
    ->whereNotNull('verified_by')
    ->groupBy('verified_by')
    ->orderBy('count', 'desc')
    ->get();

// Get daily verification counts for the last 7 days
$dailyStats = DB::table('item_verifications')
    ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
    ->where('created_at', '>=', now()->subDays(7))
    ->groupBy(DB::raw('DATE(created_at)'))
    ->orderBy('date', 'desc')
    ->get();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم نتائج التحقق</title>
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
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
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
            font-weight: 700;
        }
        
        .header p {
            color: #7f8c8d;
            font-size: 1.2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.verified {
            border-left: 5px solid #27ae60;
        }
        
        .stat-card.wrong-price {
            border-left: 5px solid #e74c3c;
        }
        
        .stat-card.not-found {
            border-left: 5px solid #f39c12;
        }
        
        .stat-card.pending {
            border-left: 5px solid #3498db;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 1.1rem;
            margin-bottom: 5px;
        }
        
        .stat-percentage {
            font-size: 0.9rem;
            color: #95a5a6;
        }
        
        .charts-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .chart-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .chart-title {
            font-size: 1.3rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .chart-container {
            height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .chart-placeholder {
            text-align: center;
            color: #7f8c8d;
        }
        
        .chart-placeholder i {
            font-size: 3rem;
            margin-bottom: 10px;
            opacity: 0.5;
        }
        
        .recent-verifications {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 1.5rem;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #3498db;
        }
        
        .verification-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
            transition: background 0.3s ease;
        }
        
        .verification-item:hover {
            background: #f8f9fa;
        }
        
        .verification-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            margin-left: 15px;
        }
        
        .no-image {
            width: 60px;
            height: 60px;
            background: #f8f9fa;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #bdc3c7;
            margin-left: 15px;
        }
        
        .item-details {
            flex-grow: 1;
        }
        
        .item-name {
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .item-meta {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .verification-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            margin-left: 15px;
        }
        
        .status-verified {
            background: #d5f4e6;
            color: #27ae60;
        }
        
        .status-wrong-price {
            background: #fadbd8;
            color: #e74c3c;
        }
        
        .status-not-found {
            background: #fef9e7;
            color: #f39c12;
        }
        
        .status-pending {
            background: #d6eaf8;
            color: #3498db;
        }
        
        .price-difference {
            color: #e74c3c;
            font-weight: bold;
            margin-left: 10px;
        }
        
        .verifier-info {
            color: #7f8c8d;
            font-size: 0.8rem;
            margin-top: 5px;
        }
        
        .summary-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .summary-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }
        
        .summary-number {
            font-size: 1.8rem;
            font-weight: bold;
            color: #3498db;
            margin-bottom: 5px;
        }
        
        .summary-label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .export-buttons {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .btn {
            background: #3498db;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            margin: 0 10px;
            text-decoration: none;
            display: inline-block;
            transition: background 0.3s ease;
        }
        
        .btn:hover {
            background: #2980b9;
        }
        
        .btn-success {
            background: #27ae60;
        }
        
        .btn-success:hover {
            background: #229954;
        }
        
        .btn-warning {
            background: #f39c12;
        }
        
        .btn-warning:hover {
            background: #e67e22;
        }
        
        @media (max-width: 768px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
            
            .verification-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .item-image, .no-image {
                margin-left: 0;
                margin-bottom: 10px;
            }
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 لوحة تحكم نتائج التحقق</h1>
            <p>عرض شامل لنتائج التحقق من المنتجات</p>
            <p><small>آخر تحديث: <?php echo date('Y-m-d H:i:s'); ?></small></p>
        </div>
        
        <!-- Export Buttons -->
        <div class="export-buttons">
            <a href="export_verifications.php?format=csv" class="btn btn-success">
                <i class="fas fa-download"></i> تصدير CSV
            </a>
            <a href="export_verifications.php?format=excel" class="btn btn-warning">
                <i class="fas fa-file-excel"></i> تصدير Excel
            </a>
            <a href="export_verifications.php?format=pdf" class="btn">
                <i class="fas fa-file-pdf"></i> تصدير PDF
            </a>
            <br><br>
            <a href="check_item_updates.php" class="btn" style="background: #e74c3c;">
                <i class="fas fa-exclamation-triangle"></i> فحص تحديثات المنتجات
            </a>
            <a href="test_carrefour_api.php" class="btn" style="background: #9b59b6;">
                <i class="fas fa-flask"></i> اختبار Carrefour API
            </a>
        </div>
        
        <!-- Summary Stats -->
        <div class="summary-stats">
            <div class="summary-card">
                <div class="summary-number"><?php echo $totalVerifications; ?></div>
                <div class="summary-label">إجمالي التحققات</div>
            </div>
            <div class="summary-card">
                <div class="summary-number"><?php echo $carrefourVerifications; ?></div>
                <div class="summary-label">تحققات كارفور</div>
            </div>
            <div class="summary-card">
                <div class="summary-number"><?php echo $pandaVerifications; ?></div>
                <div class="summary-label">تحققات باندا</div>
            </div>
            <div class="summary-card">
                <div class="summary-number"><?php echo $verificationsByVerifier->count(); ?></div>
                <div class="summary-label">المتحققين</div>
            </div>
        </div>
        
        <!-- Main Stats -->
        <div class="stats-grid">
            <div class="stat-card verified">
                <div class="stat-number" style="color: #27ae60;"><?php echo $verifiedCount; ?></div>
                <div class="stat-label">منتجات صحيحة</div>
                <div class="stat-percentage"><?php echo $totalVerifications > 0 ? round(($verifiedCount / $totalVerifications) * 100, 1) : 0; ?>%</div>
            </div>
            
            <div class="stat-card wrong-price">
                <div class="stat-number" style="color: #e74c3c;"><?php echo $wrongPriceCount; ?></div>
                <div class="stat-label">أسعار خاطئة</div>
                <div class="stat-percentage"><?php echo $totalVerifications > 0 ? round(($wrongPriceCount / $totalVerifications) * 100, 1) : 0; ?>%</div>
            </div>
            
            <div class="stat-card not-found">
                <div class="stat-number" style="color: #f39c12;"><?php echo $notFoundCount; ?></div>
                <div class="stat-label">منتجات غير موجودة</div>
                <div class="stat-percentage"><?php echo $totalVerifications > 0 ? round(($notFoundCount / $totalVerifications) * 100, 1) : 0; ?>%</div>
            </div>
            
            <div class="stat-card pending">
                <div class="stat-number" style="color: #3498db;"><?php echo $pendingCount; ?></div>
                <div class="stat-label">في الانتظار</div>
                <div class="stat-percentage"><?php echo $totalVerifications > 0 ? round(($pendingCount / $totalVerifications) * 100, 1) : 0; ?>%</div>
            </div>
        </div>
        
        <!-- Charts Section -->
        <div class="charts-section">
            <div class="chart-card">
                <div class="chart-title">توزيع التحققات حسب الحالة</div>
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
            
            <div class="chart-card">
                <div class="chart-title">التحققات حسب المتجر</div>
                <div class="chart-container">
                    <canvas id="storeChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Price Analysis -->
        <?php if($wrongPriceCount > 0): ?>
        <div class="chart-card" style="margin-bottom: 30px;">
            <div class="chart-title">تحليل فروق الأسعار</div>
            <div class="summary-stats">
                <div class="summary-card">
                    <div class="summary-number"><?php echo number_format($avgPriceDifference, 2); ?> ريال</div>
                    <div class="summary-label">متوسط الفرق في السعر</div>
                </div>
                <div class="summary-card">
                    <div class="summary-number"><?php echo number_format($maxPriceDifference, 2); ?> ريال</div>
                    <div class="summary-label">أكبر فرق في السعر</div>
                </div>
                <div class="summary-card">
                    <div class="summary-number"><?php echo number_format($minPriceDifference, 2); ?> ريال</div>
                    <div class="summary-label">أصغر فرق في السعر</div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Recent Verifications -->
        <div class="recent-verifications">
            <h2 class="section-title">آخر التحققات</h2>
            <?php if($recentVerifications->count() > 0): ?>
                <?php foreach($recentVerifications as $verification): ?>
                    <div class="verification-item">
                        <?php if($verification->item_image): ?>
                            <img src="<?php echo $verification->item_image; ?>" alt="<?php echo htmlspecialchars($verification->item_name); ?>" class="item-image">
                        <?php else: ?>
                            <div class="no-image">
                                <i class="fas fa-image"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="item-details">
                            <div class="item-name"><?php echo htmlspecialchars($verification->item_name); ?></div>
                            <div class="item-meta">
                                السعر: <?php echo $verification->item_price; ?> ريال
                                <?php if($verification->verified_price): ?>
                                    | السعر الصحيح: <?php echo $verification->verified_price; ?> ريال
                                    <?php if($verification->price_difference): ?>
                                        <span class="price-difference">(فرق: <?php echo $verification->price_difference; ?> ريال)</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div class="verifier-info">
                                تحقق بواسطة: <?php echo $verification->verified_by ?? 'غير محدد'; ?> | 
                                <?php echo \Carbon\Carbon::parse($verification->created_at)->diffForHumans(); ?>
                            </div>
                        </div>
                        
                        <div class="verification-status status-<?php echo $verification->verification_status; ?>">
                            <?php
                            $statusLabels = [
                                'verified' => 'صحيح',
                                'wrong_price' => 'سعر خاطئ',
                                'not_found' => 'غير موجود',
                                'pending' => 'في الانتظار'
                            ];
                            echo $statusLabels[$verification->verification_status] ?? $verification->verification_status;
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #7f8c8d;">
                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                    <p>لا توجد تحققات بعد</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['صحيح', 'سعر خاطئ', 'غير موجود', 'في الانتظار'],
                datasets: [{
                    data: [<?php echo $verifiedCount; ?>, <?php echo $wrongPriceCount; ?>, <?php echo $notFoundCount; ?>, <?php echo $pendingCount; ?>],
                    backgroundColor: ['#27ae60', '#e74c3c', '#f39c12', '#3498db'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Store Chart
        const storeCtx = document.getElementById('storeChart').getContext('2d');
        new Chart(storeCtx, {
            type: 'bar',
            data: {
                labels: ['كارفور', 'باندا'],
                datasets: [{
                    label: 'عدد التحققات',
                    data: [<?php echo $carrefourVerifications; ?>, <?php echo $pandaVerifications; ?>],
                    backgroundColor: ['#e74c3c', '#27ae60'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>


