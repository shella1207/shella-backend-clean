<?php
/**
 * Reset Carrefour Fetch Tracking
 * Forces re-fetch of all Carrefour categories and products
 */

// Include Laravel autoloader
require_once '../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once '../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

$action = $_GET['action'] ?? 'view';
$success = false;
$message = '';

if ($action == 'reset') {
    try {
        // Reset Carrefour site_store tracking
        DB::table('site_stores')
            ->where('id', 1) // Carrefour
            ->update([
                'last_fetched_cat' => null,
                'last_fetched_item' => null
            ]);
        
        $success = true;
        $message = 'تم إعادة تعيين تتبع Carrefour بنجاح! يمكنك الآن تشغيل أمر fetch:carrefour-products';
    } catch (\Exception $e) {
        $message = 'خطأ: ' . $e->getMessage();
    }
}

// Get current status
$siteStore = DB::table('site_stores')->where('id', 1)->first();

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعادة تعيين جلب Carrefour</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .container {
            max-width: 600px;
            width: 100%;
        }
        
        .card {
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            text-align: center;
        }
        
        h1 {
            color: #2c3e50;
            font-size: 2rem;
            margin-bottom: 20px;
        }
        
        .status {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: right;
        }
        
        .status-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .status-item:last-child {
            border-bottom: none;
        }
        
        .label {
            color: #7f8c8d;
            font-weight: bold;
        }
        
        .value {
            color: #2c3e50;
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            font-weight: bold;
        }
        
        .alert-success {
            background: #d5f4e6;
            color: #27ae60;
            border-right: 4px solid #27ae60;
        }
        
        .alert-danger {
            background: #fadbd8;
            color: #e74c3c;
            border-right: 4px solid #e74c3c;
        }
        
        .alert-warning {
            background: #fef9e7;
            color: #f39c12;
            border-right: 4px solid #f39c12;
        }
        
        .btn {
            display: inline-block;
            padding: 15px 30px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            font-size: 1.1rem;
            margin: 10px;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .warning-box {
            background: #fff3cd;
            border: 2px solid #f39c12;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            text-align: right;
        }
        
        .warning-box h3 {
            color: #f39c12;
            margin-bottom: 10px;
        }
        
        .warning-box ul {
            margin-right: 20px;
            color: #856404;
        }
        
        .warning-box li {
            margin: 8px 0;
        }
        
        .command-box {
            background: #2c3e50;
            color: #ecf0f1;
            padding: 15px;
            border-radius: 8px;
            font-family: monospace;
            text-align: left;
            direction: ltr;
            margin: 20px 0;
            font-size: 0.9rem;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>🔄 إعادة تعيين جلب Carrefour</h1>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    ✅ <?php echo $message; ?>
                </div>
            <?php elseif ($message): ?>
                <div class="alert alert-danger">
                    ❌ <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <div class="status">
                <h3 style="margin-bottom: 15px; color: #2c3e50;">الحالة الحالية</h3>
                <div class="status-item">
                    <span class="label">آخر فئة تم جلبها:</span>
                    <span class="value"><?php echo $siteStore->last_fetched_cat ?? 'غير محدد'; ?></span>
                </div>
                <div class="status-item">
                    <span class="label">آخر منتج تم جلبه:</span>
                    <span class="value"><?php echo $siteStore->last_fetched_item ?? 'غير محدد'; ?></span>
                </div>
            </div>
            
            <div class="warning-box">
                <h3>⚠️ تحذير</h3>
                <ul>
                    <li>هذا سيجبر النظام على إعادة جلب <strong>جميع</strong> فئات ومنتجات Carrefour</li>
                    <li>قد تواجه أخطاء 403 Forbidden بسبب حماية Carrefour</li>
                    <li>العملية قد تستغرق وقتاً طويلاً</li>
                    <li>من الأفضل القيام بذلك خارج ساعات الذروة</li>
                </ul>
            </div>
            
            <?php if (!$success): ?>
                <a href="?action=reset" class="btn btn-danger" onclick="return confirm('هل أنت متأكد؟ هذا سيعيد جلب جميع البيانات.')">
                    🔄 إعادة تعيين التتبع
                </a>
            <?php else: ?>
                <div class="command-box">
                    cd /home/user/public_html/shellafood.com<br>
                    php artisan fetch:carrefour-products
                </div>
                <p style="margin: 20px 0; color: #7f8c8d;">
                    قم بتشغيل الأمر أعلاه في الـ terminal لبدء جلب البيانات
                </p>
            <?php endif; ?>
            
            <div style="margin-top: 30px;">
                <a href="check_item_updates.php" class="btn btn-primary">
                    📊 تقرير التحديثات
                </a>
                <a href="test_carrefour_api.php" class="btn btn-secondary">
                    🧪 اختبار API
                </a>
            </div>
        </div>
    </div>
</body>
</html>
