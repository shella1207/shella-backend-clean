<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BusinessSetting;
use App\CentralLogics\Helpers;

class LanguageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Check if system_language already exists
        $language = BusinessSetting::where('key', 'system_language')->first();
        
        if (!$language) {
            // Create default language configuration with both English and Arabic
            $languages = [
                [
                    'id' => 1,
                    'direction' => 'ltr',
                    'code' => 'en',
                    'status' => 1,
                    'default' => true
                ],
                [
                    'id' => 2,
                    'direction' => 'rtl',
                    'code' => 'ar',
                    'status' => 1,
                    'default' => false
                ]
            ];
            
            Helpers::insert_business_settings_key('system_language', json_encode($languages));
        } else {
            // Update existing configuration to include Arabic if not present
            $existing_languages = json_decode($language->value, true);
            $has_arabic = false;
            
            foreach ($existing_languages as $lang) {
                if ($lang['code'] === 'ar') {
                    $has_arabic = true;
                    break;
                }
            }
            
            if (!$has_arabic) {
                $arabic_lang = [
                    'id' => count($existing_languages) + 1,
                    'direction' => 'rtl',
                    'code' => 'ar',
                    'status' => 1,
                    'default' => false
                ];
                
                $existing_languages[] = $arabic_lang;
                $language->value = json_encode($existing_languages);
                $language->save();
            }
        }
        
        // Also set up the language array for the language setting
        $language_codes = ['en', 'ar'];
        Helpers::businessUpdateOrInsert(['key' => 'language'], [
            'value' => json_encode($language_codes),
        ]);
    }
}
