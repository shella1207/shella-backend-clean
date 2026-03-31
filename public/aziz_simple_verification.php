<?php
/**
 * Simple Verification Page (No Complex Queries)
 * Access: shellafood.com/aziz_simple_verification.php
 */

// Include Laravel autoloader
require_once '../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once '../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Item;

// Get simple items without complex queries
$carrefourItems = Item::where('store_site_id', 1)
    ->where('status', 1)
    ->whereNotNull('image')
    ->limit(10)
    ->get();

$pandaItems = Item::where('store_site_id', 2)
    ->where('status', 1)
    ->whereNotNull('image')
    ->limit(10)
    ->get();

$totalItems = $carrefourItems->count() + $pandaItems->count();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>صفحة التحقق البسيطة</title>
    <style>
        body {
            font-family: "Cairo", "Arial", sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            direction: rtl;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #3498db;
        }
        
        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .item-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .item-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .item-name {
            font-weight: bold;
            margin-bottom: 10px;
            color: #2c3e50;
        }
        
        .item-price {
            color: #27ae60;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .verification-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .btn-verify {
            background: #27ae60;
            color: white;
        }
        
        .btn-wrong {
            background: #e74c3c;
            color: white;
        }
        
        .btn-notfound {
            background: #f39c12;
            color: white;
        }
        
        .store-title {
            background: #3498db;
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: center;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 صفحة التحقق البسيطة</h1>
            <p>اختبار بسيط للمنتجات</p>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalItems; ?></div>
                <div>إجمالي المنتجات</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $carrefourItems->count(); ?></div>
                <div>منتجات كارفور</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $pandaItems->count(); ?></div>
                <div>منتجات باندا</div>
            </div>
        </div>
        
        <div class="store-title">
            <h2>🛒 منتجات كارفور</h2>
        </div>
        <div class="items-grid">
            <?php foreach($carrefourItems as $item): ?>
                <div class="item-card">
                    <img src="<?php echo $item->image; ?>" alt="<?php echo htmlspecialchars($item->name); ?>" class="item-image">
                    <div class="item-name"><?php echo htmlspecialchars($item->name); ?></div>
                    <div class="item-price"><?php echo $item->price; ?> ريال</div>
                    <div class="verification-buttons">
                        <button class="btn btn-verify" onclick="alert('تم التحقق ✅')">صحيح</button>
                        <button class="btn btn-wrong" onclick="alert('سعر خاطئ ❌')">سعر خاطئ</button>
                        <button class="btn btn-notfound" onclick="alert('غير موجود 🔍')">غير موجود</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="store-title">
            <h2>🐼 منتجات باندا</h2>
        </div>
        <div class="items-grid">
            <?php foreach($pandaItems as $item): ?>
                <div class="item-card">
                    <img src="<?php echo $item->image; ?>" alt="<?php echo htmlspecialchars($item->name); ?>" class="item-image">
                    <div class="item-name"><?php echo htmlspecialchars($item->name); ?></div>
                    <div class="item-price"><?php echo $item->price; ?> ريال</div>
                    <div class="verification-buttons">
                        <button class="btn btn-verify" onclick="alert('تم التحقق ✅')">صحيح</button>
                        <button class="btn btn-wrong" onclick="alert('سعر خاطئ ❌')">سعر خاطئ</button>
                        <button class="btn btn-notfound" onclick="alert('غير موجود 🔍')">غير موجود</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>


