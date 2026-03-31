<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <title>معلومات المتعاقدين</title>
    <style>
        @page {
            margin: 55mm 20mm 20mm 20mm;
            background-image: url('{{ public_path('img/bg-portal.png') }}');
            background-image-resize: 6;
        }

        body {
            font-family: 'freeserif';
            direction: rtl;
        }

        .container {
            text-align: center;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .header-logo {
            width: 120px;
        }

        .header-sbc {
            width: 150px;
            text-align: left;
        }

        h1 {
            font-size: 24px;
            font-weight: bold;
            color: #1e3a8a;
            margin: 20px 0 30px 0;
            text-align: center;
        }

        .table-container {
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #666;
            margin-bottom: 20px;
            font-size: 12px;
        }

        thead th {
            background-color: #d1e2f3;
            border: 1px solid #666;
            padding: 8px;
            color: #1e3a8a;
            font-weight: bold;
            text-align: center;
        }

        tbody td {
            border: 1px solid #666;
            padding: 8px;
            text-align: center;
        }

        .label-cell {
            background-color: #f5f5f5;
            font-weight: bold;
            width: 25%;
        }

        .value-cell {
            width: 37.5%;
        }

        .mono {
            font-family: 'Courier New', monospace;
            font-size: 11px;
        }

        .footer-note {
            font-size: 10px;
            color: #666;
            text-align: center;
            padding: 10px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <div class="header-logo">
                <!-- Portal Logo placeholder - replace with actual logo if available -->
            </div>
            <div class="header-sbc">
                <!-- Saudi Business Center Logo placeholder - replace with actual logo if available -->
            </div>
        </div>

        <h1>معلومات المتعاقدين</h1>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th colspan="3">معلومات العنوان الوطني</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="label-cell">المتعاقدين</td>
                        <td class="value-cell">{{ isset($party1) && isset($party1['name']) ? $party1['name'] : 'بوابة التسهيل التجارية' }}</td>
                        <td class="value-cell">{{ isset($party2) && isset($party2['name']) ? $party2['name'] : 'فايز شتوي فايز الجهمي' }}</td>
                    </tr>
                    <tr>
                        <td class="label-cell">المدينة</td>
                        <td class="value-cell">{{ isset($party1) && isset($party1['city']) ? $party1['city'] : 'الرياض' }}</td>
                        <td class="value-cell">{{ isset($party2) && isset($party2['city']) ? $party2['city'] : 'المدراء' }}</td>
                    </tr>
                    <tr>
                        <td class="label-cell">الحي</td>
                        <td class="value-cell">{{ isset($party1) && isset($party1['district']) ? $party1['district'] : 'حي ام الحمام الغربي' }}</td>
                        <td class="value-cell"></td>
                    </tr>
                    <tr>
                        <td class="label-cell">الشارع</td>
                        <td class="value-cell">{{ isset($party1) && isset($party1['street']) ? $party1['street'] : 'سالم بن ابي بكر شيخان' }}</td>
                        <td class="value-cell">{{ isset($party2) && isset($party2['street']) ? $party2['street'] : 'بيشة 768' }}</td>
                    </tr>
                    <tr>
                        <td class="label-cell">الرمز البريدي</td>
                        <td class="value-cell">{{ isset($party1) && isset($party1['zip']) ? $party1['zip'] : '12329' }}</td>
                        <td class="value-cell">{{ isset($party2) && isset($party2['zip']) ? $party2['zip'] : '67726' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th colspan="3">معلومات الحساب البنكي</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="label-cell">المتعاقدين</td>
                        <td class="value-cell">{{ isset($party1) && isset($party1['name']) ? $party1['name'] : 'بوابة التسهيل التجارية' }}</td>
                        <td class="value-cell">{{ isset($party2) && isset($party2['name']) ? $party2['name'] : 'فايز شتوي فايز الجهمي' }}</td>
                    </tr>
                    <tr>
                        <td class="label-cell">اسم البنك</td>
                        <td class="value-cell">{{ isset($party1) && isset($party1['bank']) ? $party1['bank'] : 'مصرف الراجحي' }}</td>
                        <td class="value-cell">{{ isset($party2) && isset($party2['bank']) ? $party2['bank'] : 'مصرف الراجحي' }}</td>
                    </tr>
                    <tr>
                        <td class="label-cell">رقم الحساب</td>
                        <td class="value-cell mono">{{ isset($party1) && isset($party1['account']) ? $party1['account'] : '475000010006086326304' }}</td>
                        <td class="value-cell mono">{{ isset($party2) && isset($party2['account']) ? $party2['account'] : '130000010006080071721' }}</td>
                    </tr>
                    <tr>
                        <td class="label-cell">الآيبان</td>
                        <td class="value-cell mono">{{ isset($party1) && isset($party1['iban']) ? $party1['iban'] : 'SA2280000475608016326304' }}</td>
                        <td class="value-cell mono">{{ isset($party2) && isset($party2['iban']) ? $party2['iban'] : 'SA1780000130608010071721' }}</td>
                    </tr>
                    <tr>
                        <td class="label-cell footer-note">التأكد من صحة البيانات من قبل المتعاقدين</td>
                        <td class="value-cell" style="height: 60px;"></td>
                        <td class="value-cell" style="height: 60px;"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>
