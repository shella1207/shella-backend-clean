<?php

namespace App\Services\PortalLogistice;

use App\Models\PortalLogisticeUser;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Mpdf\Mpdf;

class ContractorInfoPdfService
{
    /**
     * Generate contractor info PDF for user
     * 
     * @param PortalLogisticeUser $user
     * @return string|null PDF file path or null on failure
     */
    public function generatePdf(PortalLogisticeUser $user): ?string
    {
        try {
            // Prepare party1 data (Portal - company data)
            $party1 = [
                'name' => 'بوابة التسهيل التجارية',
                'city' => 'الرياض',
                'district' => 'حي ام الحمام الغربي',
                'street' => 'سالم بن ابي بكر شيخان',
                'zip' => '12329',
                'bank' => 'مصرف الراجحي',
                'account' => '475000010006086326304',
                'iban' => 'SA2280000475608016326304',
            ];

            // Prepare party2 data (User - from extracted data)
            $party2 = [
                'name' => $user->full_name,
                'city' => $user->city ?? 'المدراء',
                'district' => $user->district ?? '',
                'street' => $user->street ?? 'بيشة 768',
                'zip' => $user->postal_code ?? '67726',
                'bank' => $user->bank_name ?? 'مصرف الراجحي',
                'account' => $this->extractAccountFromIban($user->iban),
                'iban' => $user->iban ?? 'SA1780000130608010071721',
            ];

            // Generate HTML
            $html = View::make('admin-views.portal-logistice.contractor_info_pdf', [
                'party1' => $party1,
                'party2' => $party2
            ])->render();

            // Generate PDF
            $tempDir = storage_path('app/mpdf-temp');
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0775, true);
            }

            $mpdf = new Mpdf([
                'tempDir' => $tempDir,
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_left' => 20,
                'margin_right' => 20,
                'margin_top' => 55,
                'margin_bottom' => 20,
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
            ]);

            $mpdf->WriteHTML($html);

            // Save PDF to storage
            $fileName = "contractor_info_{$user->id}_" . now()->format('YmdHis') . '.pdf';
            $directory = 'contractor-info-pdfs';
            
            if (!Storage::disk('public')->exists($directory)) {
                Storage::disk('public')->makeDirectory($directory);
            }

            $filePath = Storage::disk('public')->path($directory . '/' . $fileName);
            $mpdf->Output($filePath, 'F');

            // Return relative path for database storage
            $relativePath = $directory . '/' . $fileName;

            // Update user record
            $user->update(['contractor_info_pdf_path' => $relativePath]);

            \Log::info('Contractor info PDF generated successfully', [
                'user_id' => $user->id,
                'file_path' => $relativePath
            ]);

            return $relativePath;

        } catch (\Exception $e) {
            \Log::error('Failed to generate contractor info PDF', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return null;
        }
    }

    /**
     * Extract account number from IBAN (last 16-20 digits)
     */
    private function extractAccountFromIban(?string $iban): string
    {
        if (!$iban) {
            return '130000010006080071721';
        }

        // Remove SA prefix and country code (first 4 chars)
        $account = substr($iban, 4);
        
        // Return last 21 digits (Saudi account format)
        return substr($account, -21);
    }
}
