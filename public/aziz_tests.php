<?php
/**
 * Simple Test Page for Verification Items
 * Access: shellafood.com/aziz_tests.php
 */

// Include Laravel autoloader
require_once '../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once '../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Item;
use App\Models\Store;

// Get items from all stores with images
$stores = Store::with(['items' => function($query) {
    $query->where('status', 1)
          ->whereNotNull('image')
          ->inRandomOrder()
          ->limit(20);
}])->get();

// Get discounted items
$discountedItems = Item::where('status', 1)
    ->where('discount', '>', 0)
    ->whereNotNull('image')
    ->inRandomOrder()
    ->limit(10)
    ->get();

$totalItems = $stores->sum(function($store) { return $store->items->count(); });
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>صفحة اختبار المنتجات - شلة فود</title>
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
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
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
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #3498db;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 1.1rem;
        }
        
        .store-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .store-title {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin: -30px -30px 30px -30px;
            text-align: center;
        }
        
        .store-title h2 {
            font-size: 1.8rem;
            margin-bottom: 5px;
        }
        
        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .item-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 1px solid #ecf0f1;
        }
        
        .item-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        }
        
        .item-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background: #f8f9fa;
        }
        
        .no-image {
            width: 100%;
            height: 250px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 1.1rem;
            flex-direction: column;
        }
        
        .no-image i {
            font-size: 3rem;
            margin-bottom: 10px;
            opacity: 0.5;
        }
        
        .item-content {
            padding: 20px;
        }
        
        .item-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 15px;
            line-height: 1.4;
            min-height: 60px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .item-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .detail-item {
            background: #f8f9fa;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        
        .detail-label {
            color: #7f8c8d;
            font-weight: 500;
        }
        
        .detail-value {
            color: #2c3e50;
            font-weight: 600;
        }
        
        .price {
            color: #27ae60;
            font-weight: bold;
            font-size: 1.3rem;
        }
        
        .discount {
            color: #e74c3c;
            font-weight: bold;
            background: #ffeaa7;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        
        .section-title {
            font-size: 1.5rem;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #3498db;
            display: inline-block;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #7f8c8d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        @media (max-width: 768px) {
            .items-grid {
                grid-template-columns: 1fr;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .container {
                padding: 10px;
            }
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 صفحة اختبار المنتجات</h1>
            <p>عرض المنتجات للتحقق من البيانات والصور</p>
            <p><small>تم الإنشاء في: <?php echo date('Y-m-d H:i:s'); ?></small></p>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stores->count(); ?></div>
                <div class="stat-label">المتاجر</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalItems; ?></div>
                <div class="stat-label">المنتجات</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $discountedItems->count(); ?></div>
                <div class="stat-label">المنتجات المخفضة</div>
            </div>
        </div>
        
        <?php foreach($stores as $store): ?>
            <?php if($store->items->count() > 0): ?>
                <div class="store-section">
                    <div class="store-title">
                        <h2>🏪 <?php echo htmlspecialchars($store->name); ?></h2>
                        <p>معرف المتجر: <?php echo $store->id; ?></p>
                    </div>
                    
                    <h3 class="section-title">📦 المنتجات (<?php echo $store->items->count(); ?> منتج)</h3>
                    <div class="items-grid">
                        <?php foreach($store->items as $item): ?>
                            <div class="item-card">
                                <?php if($item->image): ?>
                                    <img src="<?php echo asset('storage/app/public/product/' . $item->image); ?>" 
                                         alt="<?php echo htmlspecialchars($item->name); ?>" 
                                         class="item-image"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="no-image" style="display: none;">
                                        <i class="fas fa-image"></i>
                                        <span>لا توجد صورة</span>
                                    </div>
                                <?php else: ?>
                                    <div class="no-image">
                                        <i class="fas fa-image"></i>
                                        <span>لا توجد صورة</span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="item-content">
                                    <div class="item-name"><?php echo htmlspecialchars($item->name); ?></div>
                                    
                                    <div class="item-details">
                                        <div class="detail-item">
                                            <div class="detail-label">معرف المنتج</div>
                                            <div class="detail-value"><?php echo $item->id; ?></div>
                                        </div>
                                        <div class="detail-item">
                                            <div class="detail-label">معرف الموقع</div>
                                            <div class="detail-value"><?php echo $item->item_site_id ?? 'غير محدد'; ?></div>
                                        </div>
                                        <div class="detail-item">
                                            <div class="detail-label">السعر</div>
                                            <div class="detail-value price"><?php echo $item->price; ?> ريال</div>
                                        </div>
                                        <div class="detail-item">
                                            <div class="detail-label">الخصم</div>
                                            <div class="detail-value">
                                                <?php if($item->discount > 0): ?>
                                                    <span class="discount"><?php echo $item->discount; ?>%</span>
                                                <?php else: ?>
                                                    <span style="color: #7f8c8d;">لا يوجد</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        
        <?php if($discountedItems->count() > 0): ?>
            <div class="store-section">
                <div class="store-title">
                    <h2>🏷️ المنتجات المخفضة</h2>
                    <p>جميع المنتجات التي تحتوي على خصومات</p>
                </div>
                
                <h3 class="section-title">خصومات خاصة (<?php echo $discountedItems->count(); ?> منتج)</h3>
                <div class="items-grid">
                    <?php foreach($discountedItems as $item): ?>
                        <div class="item-card">
                            <?php if($item->image): ?>
                                <img src="<?php echo asset('storage/app/public/product/' . $item->image); ?>" 
                                     alt="<?php echo htmlspecialchars($item->name); ?>" 
                                     class="item-image"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="no-image" style="display: none;">
                                    <i class="fas fa-image"></i>
                                    <span>لا توجد صورة</span>
                                </div>
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="fas fa-image"></i>
                                    <span>لا توجد صورة</span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="item-content">
                                <div class="item-name"><?php echo htmlspecialchars($item->name); ?></div>
                                
                                <div class="item-details">
                                    <div class="detail-item">
                                        <div class="detail-label">معرف المنتج</div>
                                        <div class="detail-value"><?php echo $item->id; ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">معرف الموقع</div>
                                        <div class="detail-value"><?php echo $item->item_site_id ?? 'غير محدد'; ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">السعر</div>
                                        <div class="detail-value price"><?php echo $item->price; ?> ريال</div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">الخصم</div>
                                        <div class="detail-value">
                                            <span class="discount"><?php echo $item->discount; ?>%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if($totalItems == 0): ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h3>لا توجد منتجات للعرض</h3>
                <p>يرجى التحقق من وجود منتجات في قاعدة البيانات</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>


