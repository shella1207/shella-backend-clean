<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>فتح تطبيق شلة</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            text-align: center;
            background: #f4f4f4;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .msg {
            font-size: 1.2em;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="msg">يتم فتح تطبيق شلة... إذا لم يفتح تلقائيًا، سيُحوَّل إلى المتجر.</div>

    <script>
        // رابط الـ Custom Scheme لتطبيقك
        const appScheme = "shala://open";

        // روابط المتجر
        const androidStore = "https://play.google.com/store/apps/details?id=com.food.shala";
        const iosStore     = "https://apps.apple.com/us/app/%D8%B4%D9%84%D9%87/id6739772273";

        const ua = navigator.userAgent || navigator.vendor || window.opera;
        const isAndroid = /android/i.test(ua);
        const isIOS     = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;

        // حاول فتح التطبيق
        window.location = appScheme;

        // بعد 1.5 ثانية، إذا لم يفتح التطبيق، حوّله للمتجر المناسب
        setTimeout(() => {
            if (isAndroid) {
                window.location.href = androidStore;
            } else if (isIOS) {
                window.location.href = iosStore;
            } else {
                // أجهزة أخرى نعيد توجيهها إلى متجر Android كخيار افتراضي
                window.location.href = androidStore;
            }
        }, 1500);
    </script>
</body>
</html>
