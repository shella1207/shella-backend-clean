<?php

/**
 * Migration Script: Move approved contracts from portal_logistice_nafath_requests to portal_logistices
 * 
 * Aziz: This script migrates approved Nafath requests with signed contracts to the portal_logistices table
 * 
 * Usage: php artisan tinker
 * Then run: require 'database/migrations/MIGRATE_NAFATH_TO_PORTAL_LOGISTICS.php';
 */

use App\Models\PortalLogisticeNafathRequest;
use App\Models\PortalLogistice;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Aziz: get all approved Nafath requests with signed contracts 📄
$nafathRequests = PortalLogisticeNafathRequest::where('status', 'approved')
    ->whereNotNull('signed_file_path')
    ->get();

echo "Found {$nafathRequests->count()} approved contracts to migrate\n\n";

$migrated = 0;
$skipped = 0;
$errors = 0;

foreach ($nafathRequests as $nafath) {
    try {
        $nationalId = $nafath->national_id;
        
        // Aziz: extract contract_type from signed_file_path (format: ..._selling.pdf or ..._rental.pdf) 🔍
        $contractType = null;
        if (strpos($nafath->signed_file_path, '_selling') !== false) {
            $contractType = 'selling';
        } elseif (strpos($nafath->signed_file_path, '_rental') !== false) {
            $contractType = 'rental';
        } else {
            // Aziz: if no contract_type in filename, default to 'selling' (most common) 📄
            $contractType = 'selling';
            echo "⚠️  No contract_type in filename for {$nationalId}, defaulting to 'selling'\n";
        }
        
        // Aziz: check if user account exists (contract_type = NULL) 👤
        $userAccount = PortalLogistice::where('national_id', $nationalId)
            ->whereNull('contract_type')
            ->first();
        
        // Aziz: if user doesn't exist, create account with Nafath name data 👤
        if (!$userAccount) {
            $userAccount = PortalLogistice::create([
                'national_id' => $nationalId,
                'first_name' => $nafath->first_name_ar ?? 'Unknown',
                'family_name' => $nafath->last_name_ar ?? 'Unknown',
                'father_name' => $nafath->middle_name_ar ?? null,
                'grandfather_name' => $nafath->third_name_ar ?? null,
                'contract_type' => null, // Aziz: user account 🎯
                'birth_date' => '1990-01-01', // Aziz: default date (can be updated later) 📅
                'region' => 'Unknown', // Aziz: default region (can be updated later) 🌍
                'national_address_email' => 'ali@ali.com', // Aziz: default email for user accounts 📧
                'email' => 'ali@ali.com', // Aziz: default email for user accounts 📧
                'phone' => '+966599966674', // Aziz: default phone for user accounts 📱
                'bank_name' => '', // Aziz: required field, empty string default 🏦
                'iban' => '', // Aziz: required field, empty string default 💳
                'amount' => 0, // Aziz: required field, default to 0 💰
                'password' => Hash::make(Str::random(12)), // Aziz: generate random password
                'is_active' => true,
            ]);
            echo "✅ Created user account for {$nationalId}\n";
        }
        
        // Aziz: check if contract with same signed_file_path already exists (avoid duplicates) 🔍
        $existingContract = PortalLogistice::where('national_id', $nationalId)
            ->where('contract_type', $contractType)
            ->where('signed_contract_path', $nafath->signed_file_path)
            ->first();
        
        if ($existingContract) {
            echo "⚠️  Skipping {$nationalId} ({$contractType}): Contract with same file already exists (ID: {$existingContract->id})\n";
            $skipped++;
            continue;
        }
        
        // Aziz: if contract_type already exists but different file, create new contract anyway (user can have multiple contracts of same type) 📄
        $existingSameType = PortalLogistice::where('national_id', $nationalId)
            ->where('contract_type', $contractType)
            ->exists();
        
        if ($existingSameType) {
            echo "ℹ️  Note: {$nationalId} already has a '{$contractType}' contract, creating additional one\n";
        }
        
        // Aziz: create contract record using user account data 📄
        $contract = PortalLogistice::create([
            'national_id' => $nationalId,
            'first_name' => $userAccount->first_name,
            'family_name' => $userAccount->family_name,
            'father_name' => $userAccount->father_name,
            'grandfather_name' => $userAccount->grandfather_name,
            'contract_type' => $contractType,
            'signed_contract_path' => $nafath->signed_file_path, // Aziz: use the signed file from Nafath 📝
            'status' => null, // Aziz: pending by default
            'is_active' => $userAccount->is_active,
            // Aziz: use user account data or defaults 📋
            'birth_date' => $userAccount->birth_date ?? '1990-01-01',
            'region' => $userAccount->region ?? 'Unknown',
            'national_address_email' => $userAccount->national_address_email ?? '',
            'bank_name' => $userAccount->bank_name ?? '',
            'iban' => $userAccount->iban ?? '',
            'email' => $userAccount->email ?? '',
            'phone' => $userAccount->phone ?? '',
            'amount' => $userAccount->amount ?? 0,
        ]);
        
        echo "✅ Migrated contract for {$nationalId} ({$contractType}) - Contract ID: {$contract->id}\n";
        $migrated++;
        
    } catch (\Exception $e) {
        echo "❌ Error migrating {$nafath->national_id}: {$e->getMessage()}\n";
        $errors++;
    }
}

echo "\n";
echo "═══════════════════════════════════════\n";
echo "Migration Summary:\n";
echo "✅ Migrated: {$migrated}\n";
echo "⚠️  Skipped: {$skipped}\n";
echo "❌ Errors: {$errors}\n";
echo "═══════════════════════════════════════\n";

