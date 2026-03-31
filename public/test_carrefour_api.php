<?php
/**
 * Test Carrefour API and Fetch Sample Products
 * Tests API connectivity and fetches a few products to verify data freshness
 */

// Include Laravel autoloader
require_once '../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once '../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use GuzzleHttp\Client;

$results = [];
$errors = [];

// Test 1: Test API connectivity
$results['api_test'] = null;
try {
    $client = new Client([
        'base_uri' => 'https://www.carrefourksa.com/api/v8/',
        'verify' => false,
        'timeout' => 10
    ]);
    
    $response = $client->get('categories', [
        'headers' => [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'Accept' => 'application/json',
            'storeid' => 'mafsau',
            'appid' => 'Reactweb',
            'lang' => 'ar'
        ]
    ]);
    
    $results['api_test'] = [
        'status' => 'success',
        'code' => $response->getStatusCode(),
        'message' => 'API متصل ويعمل بشكل جيد'
    ];
} catch (\Exception $e) {
    $results['api_test'] = [
        'status' => 'error',
        'message' => $e->getMessage()
    ];
    $errors[] = "فشل الاتصال بـ API: " . $e->getMessage();
}

// Test 2: Fetch a sample category (Fresh Food - category 9)
$results['sample_category'] = null;
if ($results['api_test']['status'] == 'success') {
    try {
        $response = $client->get('categories/9', [
            'query' => [
                'filter' => '',
                'sortBy' => 'relevance',
                'currentPage' => 1,
                'pageSize' => 10,
                'areaCode' => 'Granada%20-%20Riyadh',
                'lang' => 'ar',
                'displayCurr' => 'SAR',
                'latitude' => '24.7136',
                'longitude' => '46.6753'
            ],
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Accept' => 'application/json',
                'storeid' => 'mafsau',
                'appid' => 'Reactweb',
                'lang' => 'ar'
            ]
        ]);
        
        $data = json_decode($response->getBody()->getContents(), true);
        $products = $data['products'] ?? [];
        
        $results['sample_category'] = [
            'status' => 'success',
            'total_products' => count($products),
            'products' => array_slice($products, 0, 5) // First 5 products
        ];
    } catch (\Exception $e) {
        $results['sample_category'] = [
            'status' => 'error',
            'message' => $e->getMessage()
        ];
        $errors[] = "فشل جلب المنتجات: " . $e->getMessage();
    }
}

// Test 3: Compare with database
$dbComparison = [];
if (isset($results['sample_category']['products'])) {
    foreach ($results['sample_category']['products'] as $apiProduct) {
        $sku = $apiProduct['sku'] ?? null;
        if ($sku) {
            $dbItem = \Illuminate\Support\Facades\DB::table('items')
                ->where('carfour_id', $sku)
                ->orWhere('item_code', $sku)
                ->first();
            
            $dbComparison[] = [
                'sku' => $sku,
                'name' => $apiProduct['name'] ?? 'N/A',
                'api_price' => $apiProduct['price'] ?? 0,
                'db_price' => $dbItem->price ?? null,
                'price_match' => $dbItem ? (abs($dbItem->price - ($apiProduct['price'] ?? 0)) < 0.01) : false,
                'in_database' => $dbItem ? true : false,
                'db_updated_at' => $dbItem->updated_at ?? null,
                'days_since_update' => $dbItem ? round((time() - strtotime($dbItem->updated_at)) / 86400, 1) : null
            ];
        }
    }
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اختبار Carrefour API</title>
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
        
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        .status-success {
            background: #d5f4e6;
            color: #27ae60;
        }
        
        .status-error {
            background: #fadbd8;
            color: #e74c3c;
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
        
        .product-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-right: 4px solid #3498db;
        }
        
        .product-name {
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        
        .product-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
        }
        
        .detail-label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .detail-value {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .match-yes {
            color: #27ae60;
            font-weight: bold;
        }
        
        .match-no {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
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
        
        .alert-info {
            background: #d6eaf8;
            color: #3498db;
            border-right: 4px solid #3498db;
        }
        
        pre {
            background: #2c3e50;
            color: #ecf0f1;
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
            font-size: 0.9rem;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 اختبار Carrefour API</h1>
            <p>فحص اتصال API ومقارنة البيانات مع قاعدة البيانات</p>
            <p><small>الوقت: <?php echo date('Y-m-d H:i:s'); ?></small></p>
        </div>
        
        <?php if (count($errors) > 0): ?>
        <div class="alert alert-danger">
            <strong>⚠️ تحذير: تم اكتشاف مشاكل</strong>
            <ul style="margin-top: 10px; margin-right: 20px;">
                <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <!-- API Status -->
        <div class="section">
            <h2 class="section-title">1️⃣ حالة الاتصال بـ API</h2>
            <div style="text-align: center; padding: 20px;">
                <?php if ($results['api_test']['status'] == 'success'): ?>
                    <span class="status-badge status-success">✅ API يعمل بشكل جيد</span>
                    <p style="margin-top: 15px; color: #7f8c8d;">
                        كود الاستجابة: <?php echo $results['api_test']['code']; ?>
                    </p>
                <?php else: ?>
                    <span class="status-badge status-error">❌ فشل الاتصال بـ API</span>
                    <p style="margin-top: 15px; color: #e74c3c;">
                        <?php echo $results['api_test']['message']; ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Sample Products -->
        <?php if (isset($results['sample_category']['products'])): ?>
        <div class="section">
            <h2 class="section-title">2️⃣ منتجات من API (عينة)</h2>
            <p style="color: #7f8c8d; margin-bottom: 20px;">
                تم جلب <?php echo $results['sample_category']['total_products']; ?> منتج من الفئة (Fresh Food - Category 9)
            </p>
            
            <?php foreach (array_slice($results['sample_category']['products'], 0, 3) as $product): ?>
            <div class="product-card">
                <div class="product-name"><?php echo $product['name'] ?? 'N/A'; ?></div>
                <div class="product-details">
                    <div class="detail-item">
                        <span class="detail-label">SKU:</span>
                        <span class="detail-value"><?php echo $product['sku'] ?? 'N/A'; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">السعر:</span>
                        <span class="detail-value"><?php echo $product['price'] ?? 0; ?> ريال</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">الخصم:</span>
                        <span class="detail-value"><?php echo isset($product['discount']) && $product['discount'] > 0 ? $product['discount'] . '%' : 'لا يوجد'; ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Database Comparison -->
        <?php if (count($dbComparison) > 0): ?>
        <div class="section">
            <h2 class="section-title">3️⃣ مقارنة مع قاعدة البيانات</h2>
            
            <?php
            $priceMatches = array_filter($dbComparison, fn($item) => $item['price_match']);
            $priceMismatches = array_filter($dbComparison, fn($item) => $item['in_database'] && !$item['price_match']);
            $notInDb = array_filter($dbComparison, fn($item) => !$item['in_database']);
            ?>
            
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px;">
                <div style="background: #d5f4e6; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: bold; color: #27ae60;"><?php echo count($priceMatches); ?></div>
                    <div style="color: #27ae60;">أسعار متطابقة</div>
                </div>
                <div style="background: #fadbd8; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: bold; color: #e74c3c;"><?php echo count($priceMismatches); ?></div>
                    <div style="color: #e74c3c;">أسعار مختلفة</div>
                </div>
                <div style="background: #fef9e7; padding: 20px; border-radius: 10px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: bold; color: #f39c12;"><?php echo count($notInDb); ?></div>
                    <div style="color: #f39c12;">غير موجود في DB</div>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>اسم المنتج</th>
                        <th>SKU</th>
                        <th>سعر API</th>
                        <th>سعر DB</th>
                        <th>التطابق</th>
                        <th>آخر تحديث</th>
                        <th>عمر البيانات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dbComparison as $item): ?>
                    <tr style="<?php echo !$item['in_database'] ? 'background: #fef9e7;' : (!$item['price_match'] ? 'background: #fadbd8;' : ''); ?>">
                        <td><?php echo substr($item['name'], 0, 50); ?><?php echo strlen($item['name']) > 50 ? '...' : ''; ?></td>
                        <td><code><?php echo $item['sku']; ?></code></td>
                        <td><strong><?php echo $item['api_price']; ?></strong> ريال</td>
                        <td><?php echo $item['db_price'] ? $item['db_price'] . ' ريال' : '-'; ?></td>
                        <td>
                            <?php if (!$item['in_database']): ?>
                                <span class="match-no">غير موجود</span>
                            <?php elseif ($item['price_match']): ?>
                                <span class="match-yes">✅ متطابق</span>
                            <?php else: ?>
                                <span class="match-no">❌ مختلف</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $item['db_updated_at'] ? date('Y-m-d', strtotime($item['db_updated_at'])) : '-'; ?></td>
                        <td>
                            <?php if ($item['days_since_update']): ?>
                                <span style="color: <?php echo $item['days_since_update'] > 30 ? '#e74c3c' : ($item['days_since_update'] > 7 ? '#f39c12' : '#27ae60'); ?>;">
                                    <?php echo $item['days_since_update']; ?> يوم
                                </span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Recommendations -->
        <div class="section">
            <div style="background: #d6eaf8; padding: 20px; border-radius: 10px; border-right: 4px solid #3498db;">
                <h3 style="color: #2c3e50; margin-bottom: 15px;">📋 الخلاصة والتوصيات</h3>
                <ul style="margin-right: 20px; color: #34495e; line-height: 1.8;">
                    <?php if (count($priceMismatches) > 0): ?>
                    <li><strong>مشكلة:</strong> وجدنا <?php echo count($priceMismatches); ?> منتج بأسعار مختلفة بين API وقاعدة البيانات</li>
                    <li><strong>السبب:</strong> البيانات في قاعدة البيانات قديمة ولم يتم تحديثها</li>
                    <li><strong>الحل:</strong> تشغيل أمر <code>php artisan fetch:carrefour-products</code> لتحديث المنتجات</li>
                    <?php endif; ?>
                    
                    <?php if (count($notInDb) > 0): ?>
                    <li><strong>ملاحظة:</strong> يوجد <?php echo count($notInDb); ?> منتج جديد في API غير موجود في قاعدة البيانات</li>
                    <?php endif; ?>
                    
                    <?php if ($results['api_test']['status'] == 'success'): ?>
                    <li><strong>جيد:</strong> Carrefour API يعمل بشكل صحيح ويمكن جلب البيانات منه</li>
                    <?php else: ?>
                    <li><strong>تحذير:</strong> Carrefour API لا يعمل! يجب فحص الاتصال والأذونات</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        
        <!-- Action Button -->
        <div class="section" style="text-align: center;">
            <a href="check_item_updates.php" style="display: inline-block; background: #3498db; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; margin: 5px; font-weight: bold;">
                📊 عرض التقرير الكامل
            </a>
            <a href="verification_dashboard.php" style="display: inline-block; background: #27ae60; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; margin: 5px; font-weight: bold;">
                📈 لوحة التحكم
            </a>
        </div>
    </div>
</body>
</html>
