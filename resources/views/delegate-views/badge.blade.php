<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>بطاقة المندوب - كوبون وتحميل التطبيق</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;800&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Cairo', sans-serif;
        }

        /* ====== التنسيق في العرض على الشاشة ====== */
        body {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #f4f4f4;
            padding: 20px;
            direction: rtl;
            min-height: 100vh;
        }

        .badge-container {
            width: {{ $settings['delegate_badge_width'] ?? '8' }}cm;
            height: {{ $settings['delegate_badge_height'] ?? '14' }}cm;
            position: relative;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
            background: #fff; /* للعرض فقط */
            margin-bottom: 20px;
        }
        .badge-container:not(.last) {
            page-break-after: always;
        }

        .badge-bg {
            position: absolute;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 1;
        }
        .badge-overlay {
            position: absolute;
            background: linear-gradient(to bottom, rgba(0, 0, 0, 0.3), rgba(0, 0, 0, 0.6));
            width: 100%;
            height: 100%;
            z-index: 2;
        }

        .badge-content {
            position: relative;
            z-index: 3;
            padding: 1cm 0.7cm;
            text-align: center;
            color: #fff;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* الصفحة الثانية: محتوى يبدأ من الأعلى */
        .app-page .badge-content {
            justify-content: flex-start;
        }

        .badge-header {
            text-align: center;
            margin-bottom: 0.5cm;
        }
        .badge-header img {
            width: 2.5cm;
            height: auto;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.4));
        }

        .badge-avatar {
            width: 4.2cm;
            height: 4.2cm;
            border-radius: 50%;
            margin: 0 auto 0.6cm auto;
            overflow: hidden;
            border: 4px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.4);
            background: #fff;
        }
        .badge-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .badge-name {
            font-size: 1.3em;
            font-weight: 700;
            margin-bottom: 4px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.5);
        }
        .badge-title {
            font-size: 1em;
            font-weight: 400;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-qr {
            margin-top: auto;
            padding-top: 0.8cm;
            text-align: center;
        }
        .badge-qr svg {
            width: 3cm;
            height: 3cm;
            background: #fff;
            padding: 0.2cm;
            border-radius: 8px;
            display: inline-block;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        }
        .qr-label {
            font-size: 0.85em;
            margin-top: 0.2cm;
            color: #fff;
            opacity: 0.9;
        }

        .app-page .app-qr-container {
            margin-top: 0.2cm;
            text-align: center;
        }
        .app-qr-container svg {
            width: 4cm;
            height: 4cm;
            background: #fff;
            padding: 0.3cm;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
            display: inline-block;
        }
        .app-label {
            font-size: 1em;
            margin-bottom: 0.3cm;
            color: #fff;
            opacity: 0.9;
            letter-spacing: 0.8px;
        }
        .play-badge {
            margin-top: 0.4cm;
        }
        .play-badge img {
            width: 5cm;
            height: auto;
            filter: drop-shadow(0 2px 6px rgba(0,0,0,0.4));
        }

        /* ====== تنسيق الطباعة ====== */
        @media print {
            @page {
                size: {{ $settings['delegate_badge_width'] ?? '8' }}cm {{ $settings['delegate_badge_height'] ?? '14' }}cm;
                margin: 0;
            }
            body {
                background: none;
                padding: 0;
                margin: 0;
            }
            /* نُلغِي خلفية الأبيض والشادو ونترك حجم البطاقة ثابت */
            .badge-container {
                width: {{ $settings['delegate_badge_width'] ?? '8' }}cm;
                height: {{ $settings['delegate_badge_height'] ?? '14' }}cm;
                border-radius: 0;
                box-shadow: none;
                background: transparent;
                margin: 0;
                display: block;
                page-break-inside: avoid;
            }
            .badge-container:not(.last) {
                page-break-after: always;
            }
            /* نضمن طباعة الخلفية الأصلية */
            * {
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    {{-- الصفحة الأولى: بطاقة الكوبون --}}
    <div class="badge-container">
        <img src="{{ asset('storage/app/public/' . $settings['delegate_badge_background']) }}" class="badge-bg" alt="الخلفية">
        <div class="badge-overlay"></div>

        <div class="badge-content">
            <div class="badge-header">
                <img src="{{ asset('public/img/Shellalogo.png') }}" alt="شعار شلة">
            </div>

            <div class="badge-avatar">
                <img src="{{ $user->image_full_url }}"
                     onerror="this.onerror=null;this.src='{{ asset('public/assets/admin/img/160x160/img1.jpg') }}';"
                     alt="صورة المندوب">
            </div>

            <div class="badge-name">{{ $user->f_name . ' ' . $user->l_name }}</div>
            <div class="badge-title">{{ $settings['delegate_badge_title'] ?? 'مندوب معتمد' }}</div>

            <div class="badge-qr">
                {!! $qrSvg !!}
                <div class="qr-label">رمز الكوبون</div>
            </div>
        </div>
    </div>

    {{-- الصفحة الثانية: تحميل التطبيق --}}
    <div class="badge-container app-page last">
        <img src="{{ asset('storage/app/public/' . $settings['delegate_badge_background']) }}" class="badge-bg" alt="الخلفية">
        <div class="badge-overlay"></div>

        <div class="badge-content">
            <div class="badge-header">
                <img src="{{ asset('public/img/Shellalogo.png') }}" alt="شعار شلة">
            </div>

            <div class="app-qr-container">
                <div class="app-label">حمّل تطبيق شلة الآن</div>
                {!! $qrApp !!}
                <div class="play-badge">
                    <img src="https://play.google.com/intl/ar/badges/static/images/badges/ar_badge_web_generic.png" alt="Google Play">
                </div>
            </div>
        </div>
    </div>

    <script>
        window.print();
    </script>
</body>
</html>
