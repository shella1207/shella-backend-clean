<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddMyfatoorahSettings extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add MyFatoorah to addon_settings table
        DB::table('addon_settings')->updateOrInsert(
            ['key_name' => 'myfatoorah', 'settings_type' => 'payment_config'],
            [
                'id' => DB::table('addon_settings')->max('id') + 1,
                'key_name' => 'myfatoorah',
                'settings_type' => 'payment_config',
                'live_values' => json_encode([
                    'status' => 0,
                    'mode' => 'live',
                    'api_token' => '',
                    'webhook_secret' => '',
                    'default_currency' => 'KWD'
                ]),
                'test_values' => json_encode([
                    'status' => 1,
                    'mode' => 'sandbox',
                    'api_token' => '9g01uVATE4WKaNN27yY-Tn9KnsxuzFWBBm2dcBUsMHT-LHdRfMq56ZyUkiPv_t8UzRTRtizyh3iroflrX9lGc9M6nbZEwWNLwqR9PAOeNVUazi-EEEI_nuUVtdA8lDbkmb8I7-cegYT_G2EWLjd0Pbu7waogJvkv4uy5e9nGPCtL7-K6CSi6XPP1GCbjvpDcqeq-WOo8_KkC6HFo-Af6VqUAMLIGL5caDSpClmxsD4oazM1ZtT5herDrhSB1V9FA2PqDSeBdvCKFBK7Oniorsr3uNNWavl-m9Dp1zwrX90ZaKVv8a4EeURgq2ypfGoQeQHAIaN7h3WCAGwpBTG_BrBWHwkVOZl4jpdLQDD8JcBcuzFa35BHzQ118pR5NXXo_ITGt6dMx6cHrc-PEPzZlHy4vYSq3_9lcagJxqbBjbq97QBe1Tb-mOHfxoXztkXufliO76V6d71iHQNKSQpmBX2KqBdkNt2j09TB5TDlAKXtNB70PC3xhXyA0-X2f0DLgVenpCQWfG7KRL013KswhFHa_oIJrZv_CSjM7sMZZeuiGwztbzr2Z29HIXFfz4q0ULszOLv_aJJQk-beRjpCW97z024Y3AlGEmVe1gX71SztfGtjXunLdS_-eLo9CPG98PyAcndYQhGOD-tlrN4PfxfAPbtkGgT_tosqWwcn80ACK4t-q04yj4qcstv5i5aP2iHm7roMWnBNJJzk9kFPSO6Q5wGrmj4VNmrth2qbFuc47KY4Y',
                    'webhook_secret' => 'your_webhook_secret_here',
                    'default_currency' => 'KWD'
                ]),
                'mode' => 'test',
                'is_active' => 1,
                'additional_data' => json_encode([
                    'gateway_title' => 'MyFatoorah',
                    'gateway_image' => null,
                    'storage' => 'public'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ]
        );

        // Add MyFatoorah to business settings for digital payment
        DB::table('business_settings')->updateOrInsert(
            ['key' => 'myfatoorah'],
            [
                'id' => DB::table('business_settings')->max('id') + 1,
                'key' => 'myfatoorah',
                'value' => json_encode([
                    'status' => 1,
                    'mode' => 'sandbox',
                    'api_token' => '9g01uVATE4WKaNN27yY-Tn9KnsxuzFWBBm2dcBUsMHT-LHdRfMq56ZyUkiPv_t8UzRTRtizyh3iroflrX9lGc9M6nbZEwWNLwqR9PAOeNVUazi-EEEI_nuUVtdA8lDbkmb8I7-cegYT_G2EWLjd0Pbu7waogJvkv4uy5e9nGPCtL7-K6CSi6XPP1GCbjvpDcqeq-WOo8_KkC6HFo-Af6VqUAMLIGL5caDSpClmxsD4oazM1ZtT5herDrhSB1V9FA2PqDSeBdvCKFBK7Oniorsr3uNNWavl-m9Dp1zwrX90ZaKVv8a4EeURgq2ypfGoQeQHAIaN7h3WCAGwpBTG_BrBWHwkVOZl4jpdLQDD8JcBcuzFa35BHzQ118pR5NXXo_ITGt6dMx6cHrc-PEPzZlHy4vYSq3_9lcagJxqbBjbq97QBe1Tb-mOHfxoXztkXufliO76V6d71iHQNKSQpmBX2KqBdkNt2j09TB5TDlAKXtNB70PC3xhXyA0-X2f0DLgVenpCQWfG7KRL013KswhFHa_oIJrZv_CSjM7sMZZeuiGwztbzr2Z29HIXFfz4q0ULszOLv_aJJQk-beRjpCW97z024Y3AlGEmVe1gX71SztfGtjXunLdS_-eLo9CPG98PyAcndYQhGOD-tlrN4PfxfAPbtkGgT_tosqWwcn80ACK4t-q04yj4qcstv5i5aP2iHm7roMWnBNJJzk9kFPSO6Q5wGrmj4VNmrth2qbFuc47KY4Y',
                    'webhook_secret' => 'your_webhook_secret_here',
                    'default_currency' => 'KWD'
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ]
        );
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('addon_settings')
            ->where('key_name', 'myfatoorah')
            ->where('settings_type', 'payment_config')
            ->delete();

        DB::table('business_settings')
            ->where('key', 'myfatoorah')
            ->delete();
    }
}
