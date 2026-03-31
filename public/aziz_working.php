<?php
/**
 * Working Verification Page (No Brand Relationships)
 * Access: shellafood.com/aziz_working.php
 */

// Include Laravel autoloader
require_once '../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once '../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Item;

// Get Carrefour items (exclude sensitive categories)
$carrefourItems = Item::where('store_site_id', 1)
    ->where('status', 1)
    ->whereNotNull('image')
    ->where('image', '!=', '')
    ->where('image', 'like', 'http%')
    ->where('category_id', '!=', 540) // Exclude feminine hygiene products
    ->where('name', 'not like', '%حساس%') // Exclude items with "حساس" in name
    ->where('name', 'not like', '%فوط%') // Exclude items with "فوط" in name
    ->where('name', 'not like', '%صحية%') // Exclude items with "صحية" in name
    ->inRandomOrder()
    ->limit(20)
    ->get();

// Get Panda items (exclude sensitive categories)
$pandaItems = Item::where('store_site_id', 2)
    ->where('status', 1)
    ->whereNotNull('image')
    ->where('image', '!=', '')
    ->where('image', 'like', 'http%')
    ->where('category_id', '!=', 540) // Exclude feminine hygiene products
    ->where('name', 'not like', '%حساس%') // Exclude items with "حساس" in name
    ->where('name', 'not like', '%فوط%') // Exclude items with "فوط" in name
    ->where('name', 'not like', '%صحية%') // Exclude items with "صحية" in name
    ->inRandomOrder()
    ->limit(20)
    ->get();

// Get discounted items (exclude sensitive categories)
$carrefourDiscountedItems = Item::where('store_site_id', 1)
    ->where('status', 1)
    ->where('discount', '>', 0)
    ->whereNotNull('image')
    ->where('image', '!=', '')
    ->where('image', 'like', 'http%')
    ->where('category_id', '!=', 540) // Exclude feminine hygiene products
    ->where('name', 'not like', '%حساس%') // Exclude items with "حساس" in name
    ->where('name', 'not like', '%فوط%') // Exclude items with "فوط" in name
    ->where('name', 'not like', '%صحية%') // Exclude items with "صحية" in name
    ->orderBy('discount', 'desc')
    ->limit(10)
    ->get();

$pandaDiscountedItems = Item::where('store_site_id', 2)
    ->where('status', 1)
    ->where('discount', '>', 0)
    ->whereNotNull('image')
    ->where('image', '!=', '')
    ->where('image', 'like', 'http%')
    ->where('category_id', '!=', 540) // Exclude feminine hygiene products
    ->where('name', 'not like', '%حساس%') // Exclude items with "حساس" in name
    ->where('name', 'not like', '%فوط%') // Exclude items with "فوط" in name
    ->where('name', 'not like', '%صحية%') // Exclude items with "صحية" in name
    ->orderBy('discount', 'desc')
    ->limit(10)
    ->get();

$totalItems = $carrefourItems->count() + $pandaItems->count();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>صفحة التحقق التفاعلية - العلامات التجارية</title>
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
        
        .carrefour-title {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin: -30px -30px 30px -30px;
            text-align: center;
        }
        
        .panda-title {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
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
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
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
        
        .verification-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        
        .btn-verify {
            background: #27ae60;
            color: white;
        }
        
        .btn-verify:hover {
            background: #229954;
        }
        
        .btn-wrong {
            background: #e74c3c;
            color: white;
        }
        
        .btn-wrong:hover {
            background: #c0392b;
        }
        
        .btn-notfound {
            background: #f39c12;
            color: white;
        }
        
        .btn-notfound:hover {
            background: #e67e22;
        }
        
        .price-input {
            display: none;
            margin-top: 10px;
        }
        
        .price-input input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 10px;
        }
        
        .price-input button {
            background: #3498db;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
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
            
            .verification-buttons {
                flex-direction: column;
            }
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 صفحة التحقق التفاعلية</h1>
            <p>تحقق من المنتجات والعلامات التجارية الشهيرة</p>
            <p><small>تم الإنشاء في: <?php echo date('Y-m-d H:i:s'); ?></small></p>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number">2</div>
                <div class="stat-label">المتاجر (كارفور + باندا)</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalItems; ?></div>
                <div class="stat-label">المنتجات</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $carrefourDiscountedItems->count() + $pandaDiscountedItems->count(); ?></div>
                <div class="stat-label">المنتجات المخفضة</div>
            </div>
        </div>
        
        <!-- Carrefour Items -->
        <?php if($carrefourItems->count() > 0): ?>
            <div class="store-section">
                <div class="carrefour-title">
                    <h2>🛒 منتجات كارفور</h2>
                    <p>منتجات من متجر كارفور (<?php echo $carrefourItems->count(); ?> منتج)</p>
                </div>
                
                <h3 class="section-title">📦 منتجات كارفور</h3>
                <div class="items-grid">
                    <?php foreach($carrefourItems as $item): ?>
                        <div class="item-card" data-item-id="<?php echo $item->id; ?>">
                            <?php if($item->image): ?>
                                <img src="<?php echo $item->image; ?>" 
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
                                
                                <div class="verification-buttons">
                                    <button class="btn btn-verify" onclick="verifyItem(<?php echo $item->id; ?>, 'verified')">
                                        ✅ صحيح
                                    </button>
                                    <button class="btn btn-wrong" onclick="showPriceInput(<?php echo $item->id; ?>)">
                                        ❌ سعر خاطئ
                                    </button>
                                    <button class="btn btn-notfound" onclick="verifyItem(<?php echo $item->id; ?>, 'not_found')">
                                        🔍 غير موجود
                                    </button>
                                </div>
                                
                                <div class="price-input" id="price-input-<?php echo $item->id; ?>">
                                    <input type="number" step="0.01" placeholder="السعر الصحيح" id="correct-price-<?php echo $item->id; ?>">
                                    <button onclick="saveCorrectPrice(<?php echo $item->id; ?>)">حفظ السعر</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Panda Items -->
        <?php if($pandaItems->count() > 0): ?>
            <div class="store-section">
                <div class="panda-title">
                    <h2>🐼 منتجات باندا</h2>
                    <p>منتجات من متجر باندا (<?php echo $pandaItems->count(); ?> منتج)</p>
                </div>
                
                <h3 class="section-title">📦 منتجات باندا</h3>
                <div class="items-grid">
                    <?php foreach($pandaItems as $item): ?>
                        <div class="item-card" data-item-id="<?php echo $item->id; ?>">
                            <?php if($item->image): ?>
                                <img src="<?php echo $item->image; ?>" 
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
                                
                                <div class="verification-buttons">
                                    <button class="btn btn-verify" onclick="verifyItem(<?php echo $item->id; ?>, 'verified')">
                                        ✅ صحيح
                                    </button>
                                    <button class="btn btn-wrong" onclick="showPriceInput(<?php echo $item->id; ?>)">
                                        ❌ سعر خاطئ
                                    </button>
                                    <button class="btn btn-notfound" onclick="verifyItem(<?php echo $item->id; ?>, 'not_found')">
                                        🔍 غير موجود
                                    </button>
                                </div>
                                
                                <div class="price-input" id="price-input-<?php echo $item->id; ?>">
                                    <input type="number" step="0.01" placeholder="السعر الصحيح" id="correct-price-<?php echo $item->id; ?>">
                                    <button onclick="saveCorrectPrice(<?php echo $item->id; ?>)">حفظ السعر</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Carrefour Discounted Items -->
        <?php if($carrefourDiscountedItems->count() > 0): ?>
            <div class="store-section">
                <div class="carrefour-title">
                    <h2>🏷️ خصومات كارفور</h2>
                    <p>منتجات مخفضة من كارفور (<?php echo $carrefourDiscountedItems->count(); ?> منتج)</p>
                </div>
                
                <h3 class="section-title">عروض كارفور الخاصة</h3>
                <div class="items-grid">
                    <?php foreach($carrefourDiscountedItems as $item): ?>
                        <div class="item-card" data-item-id="<?php echo $item->id; ?>">
                            <?php if($item->image): ?>
                                <img src="<?php echo $item->image; ?>" 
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
                                
                                <div class="verification-buttons">
                                    <button class="btn btn-verify" onclick="verifyItem(<?php echo $item->id; ?>, 'verified')">
                                        ✅ صحيح
                                    </button>
                                    <button class="btn btn-wrong" onclick="showPriceInput(<?php echo $item->id; ?>)">
                                        ❌ سعر خاطئ
                                    </button>
                                    <button class="btn btn-notfound" onclick="verifyItem(<?php echo $item->id; ?>, 'not_found')">
                                        🔍 غير موجود
                                    </button>
                                </div>
                                
                                <div class="price-input" id="price-input-<?php echo $item->id; ?>">
                                    <input type="number" step="0.01" placeholder="السعر الصحيح" id="correct-price-<?php echo $item->id; ?>">
                                    <button onclick="saveCorrectPrice(<?php echo $item->id; ?>)">حفظ السعر</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Panda Discounted Items -->
        <?php if($pandaDiscountedItems->count() > 0): ?>
            <div class="store-section">
                <div class="panda-title">
                    <h2>🏷️ خصومات باندا</h2>
                    <p>منتجات مخفضة من باندا (<?php echo $pandaDiscountedItems->count(); ?> منتج)</p>
                </div>
                
                <h3 class="section-title">عروض باندا الخاصة</h3>
                <div class="items-grid">
                    <?php foreach($pandaDiscountedItems as $item): ?>
                        <div class="item-card" data-item-id="<?php echo $item->id; ?>">
                            <?php if($item->image): ?>
                                <img src="<?php echo $item->image; ?>" 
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
                                
                                <div class="verification-buttons">
                                    <button class="btn btn-verify" onclick="verifyItem(<?php echo $item->id; ?>, 'verified')">
                                        ✅ صحيح
                                    </button>
                                    <button class="btn btn-wrong" onclick="showPriceInput(<?php echo $item->id; ?>)">
                                        ❌ سعر خاطئ
                                    </button>
                                    <button class="btn btn-notfound" onclick="verifyItem(<?php echo $item->id; ?>, 'not_found')">
                                        🔍 غير موجود
                                    </button>
                                </div>
                                
                                <div class="price-input" id="price-input-<?php echo $item->id; ?>">
                                    <input type="number" step="0.01" placeholder="السعر الصحيح" id="correct-price-<?php echo $item->id; ?>">
                                    <button onclick="saveCorrectPrice(<?php echo $item->id; ?>)">حفظ السعر</button>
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
                <p>يرجى التحقق من وجود منتجات كارفور وباندا في قاعدة البيانات</p>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Cache busting version
        console.log('Verification script loaded - version 2.0');
        
        // Get boss name once at page load
        let bossName = localStorage.getItem('bossName');
        if (!bossName) {
            bossName = prompt('أدخل اسمك (سيتم حفظه للجلسة):');
            if (bossName) {
                localStorage.setItem('bossName', bossName);
            } else {
                bossName = 'غير محدد';
            }
        }
        
        // Show boss name in header
        document.addEventListener('DOMContentLoaded', function() {
            const header = document.querySelector('.header p');
            if (header) {
                header.innerHTML += '<br><strong>المتحقق: ' + bossName + '</strong> <button onclick="changeName()" style="margin-right: 10px; padding: 5px 10px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer;">تغيير الاسم</button>';
            }
        });
        
        function changeName() {
            const newName = prompt('أدخل اسمك الجديد:');
            if (newName && newName.trim()) {
                bossName = newName.trim();
                localStorage.setItem('bossName', bossName);
                location.reload(); // Reload to update the display
            }
        }
        
        function verifyItem(itemId, status) {
            if (!bossName) {
                alert('يرجى إدخال اسمك أولاً');
                return;
            }
            
            const data = {
                item_id: itemId,
                verification_status: status,
                verified_by: bossName
            };
            
            fetch('save_verification.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('تم حفظ التحقق بنجاح!');
                    // Hide the item card or mark it as verified
                    const itemCard = document.querySelector(`[data-item-id="${itemId}"]`);
                    itemCard.style.opacity = '0.5';
                    itemCard.style.pointerEvents = 'none';
                } else {
                    alert('حدث خطأ في حفظ التحقق');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('حدث خطأ في الاتصال');
            });
        }
        
        function showPriceInput(itemId) {
            const priceInput = document.getElementById(`price-input-${itemId}`);
            priceInput.style.display = 'block';
        }
        
        function saveCorrectPrice(itemId) {
            const correctPrice = document.getElementById(`correct-price-${itemId}`).value;
            
            if (!correctPrice) {
                alert('يرجى إدخال السعر الصحيح');
                return;
            }
            
            if (!bossName) {
                alert('يرجى إدخال اسمك أولاً');
                return;
            }
            
            const data = {
                item_id: itemId,
                verification_status: 'wrong_price',
                verified_price: parseFloat(correctPrice),
                verified_by: bossName
            };
            
            fetch('save_verification.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('تم حفظ السعر الصحيح بنجاح!');
                    const itemCard = document.querySelector(`[data-item-id="${itemId}"]`);
                    itemCard.style.opacity = '0.5';
                    itemCard.style.pointerEvents = 'none';
                } else {
                    alert('حدث خطأ في حفظ السعر');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('حدث خطأ في الاتصال');
            });
        }
    </script>
</body>
</html>
