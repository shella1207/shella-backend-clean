<?php
/**
 * Debug version to check image issues
 * Access: shellafood.com/aziz_debug.php
 */

// Include Laravel autoloader
require_once '../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once '../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Item;

// Get a few Carrefour items to debug
$carrefourItems = Item::where('store_site_id', 1)
    ->where('status', 1)
    ->whereNotNull('image')
    ->where('image', '!=', '')
    ->where('image', 'like', 'http%')
    ->inRandomOrder()
    ->limit(5)
    ->get();

// Get a few Panda items to debug
$pandaItems = Item::where('store_site_id', 2)
    ->where('status', 1)
    ->whereNotNull('image')
    ->where('image', '!=', '')
    ->where('image', 'like', 'http%')
    ->inRandomOrder()
    ->limit(5)
    ->get();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Images - كارفور وباندا</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; direction: rtl; }
        .item { border: 1px solid #ddd; margin: 10px; padding: 15px; border-radius: 8px; }
        .item h3 { color: #333; margin-bottom: 10px; }
        .item img { max-width: 200px; height: 200px; object-fit: cover; border: 1px solid #ccc; }
        .debug-info { background: #f8f9fa; padding: 10px; margin: 10px 0; border-radius: 4px; }
        .error { color: red; }
        .success { color: green; }
    </style>
</head>
<body>
    <h1>🔍 Debug Images - كارفور وباندا</h1>
    
    <h2>Carrefour Items (<?php echo $carrefourItems->count(); ?> items)</h2>
    <?php foreach($carrefourItems as $item): ?>
        <div class="item">
            <h3><?php echo htmlspecialchars($item->name); ?></h3>
            <div class="debug-info">
                <strong>ID:</strong> <?php echo $item->id; ?><br>
                <strong>Image URL:</strong> <?php echo $item->image; ?><br>
                <strong>Image Length:</strong> <?php echo strlen($item->image); ?><br>
                <strong>Starts with http:</strong> <?php echo str_starts_with($item->image, 'http') ? 'Yes' : 'No'; ?><br>
            </div>
            <img src="<?php echo $item->image; ?>" 
                 alt="<?php echo htmlspecialchars($item->name); ?>" 
                 onload="console.log('Image loaded: <?php echo $item->id; ?>')"
                 onerror="console.log('Image failed: <?php echo $item->id; ?>'); this.style.border='3px solid red';">
        </div>
    <?php endforeach; ?>
    
    <h2>Panda Items (<?php echo $pandaItems->count(); ?> items)</h2>
    <?php foreach($pandaItems as $item): ?>
        <div class="item">
            <h3><?php echo htmlspecialchars($item->name); ?></h3>
            <div class="debug-info">
                <strong>ID:</strong> <?php echo $item->id; ?><br>
                <strong>Image URL:</strong> <?php echo $item->image; ?><br>
                <strong>Image Length:</strong> <?php echo strlen($item->image); ?><br>
                <strong>Starts with http:</strong> <?php echo str_starts_with($item->image, 'http') ? 'Yes' : 'No'; ?><br>
            </div>
            <img src="<?php echo $item->image; ?>" 
                 alt="<?php echo htmlspecialchars($item->name); ?>" 
                 onload="console.log('Image loaded: <?php echo $item->id; ?>')"
                 onerror="console.log('Image failed: <?php echo $item->id; ?>'); this.style.border='3px solid red';">
        </div>
    <?php endforeach; ?>
    
    <script>
        console.log('Debug page loaded');
        // Check if images are loading
        document.addEventListener('DOMContentLoaded', function() {
            const images = document.querySelectorAll('img');
            images.forEach((img, index) => {
                img.addEventListener('load', function() {
                    console.log('Image ' + index + ' loaded successfully');
                });
                img.addEventListener('error', function() {
                    console.log('Image ' + index + ' failed to load');
                });
            });
        });
    </script>
</body>
</html>


