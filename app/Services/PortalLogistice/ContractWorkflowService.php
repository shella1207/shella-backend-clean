<?php

namespace App\Services\PortalLogistice;

use App\Models\PortalLogistice;
use Carbon\Carbon;

class ContractWorkflowService
{
    /**
     * Build workflow steps for a contract
     * aziz: Generates workflow steps based on contract status and type 🔥
     * 
     * @param PortalLogistice $contract
     * @return array
     */
    public function buildWorkflow($contract): array
    {
        $steps = [];
        $currentStep = 1;
        
        // Step 1: Contract Created (always completed)
        $steps[] = [
            'step' => $currentStep++,
            'name' => 'Contract Created',
            'name_ar' => 'تم إنشاء العقد',
            'status' => 'completed',
            'completed_at' => $contract->created_at->format('Y-m-d H:i:s'),
        ];
        
        // Step 2: Admin Approval
        $status = $contract->status === null ? 'pending' : ($contract->status == 1 ? 'approved' : 'denied');
        
        if ($status === 'approved') {
            $steps[] = [
                'step' => $currentStep++,
                'name' => 'Admin Approval',
                'name_ar' => 'موافقة الإدارة',
                'status' => 'completed',
                'completed_at' => $contract->approved_at ? $contract->approved_at->format('Y-m-d H:i:s') : $contract->created_at->format('Y-m-d H:i:s'),
            ];
        } elseif ($status === 'denied') {
            $steps[] = [
                'step' => $currentStep++,
                'name' => 'Admin Approval',
                'name_ar' => 'موافقة الإدارة',
                'status' => 'failed',
                'completed_at' => $contract->denied_at ? $contract->denied_at->format('Y-m-d H:i:s') : null,
                'denial_reason' => $contract->denial_reason,
            ];
        } else {
            $steps[] = [
                'step' => $currentStep++,
                'name' => 'Admin Approval',
                'name_ar' => 'موافقة الإدارة',
                'status' => 'pending',
                'estimated_time' => '24-48 hours',
                'estimated_time_ar' => '24-48 ساعة',
            ];
        }
        
        // Step 3: Receipt Upload (only for approved selling contracts)
        if ($status === 'approved' && $contract->contract_type === 'selling') {
            if ($contract->receipt_uploaded_at) {
                $steps[] = [
                    'step' => $currentStep++,
                    'name' => 'Receipt Uploaded',
                    'name_ar' => 'تم رفع الإيصال',
                    'status' => 'completed',
                    'completed_at' => $contract->receipt_uploaded_at->format('Y-m-d H:i:s'),
                ];
            } else {
                $steps[] = [
                    'step' => $currentStep++,
                    'name' => 'Upload Receipt',
                    'name_ar' => 'رفع الإيصال',
                    'status' => 'pending',
                    'deadline' => $contract->receipt_upload_deadline ? $contract->receipt_upload_deadline->format('Y-m-d H:i:s') : null,
                    'hours_remaining' => $contract->receipt_upload_deadline ? max(0, now()->diffInHours($contract->receipt_upload_deadline, false)) : null,
                ];
            }
        }
        
        // Step 4: Create Rental Contract (only for approved selling contracts without rental)
        if ($status === 'approved' && 
            $contract->contract_type === 'selling' && 
            $contract->receipt_uploaded_at && 
            !$contract->linked_rental_contract_id) {
            $steps[] = [
                'step' => $currentStep++,
                'name' => 'Create Rental Contract',
                'name_ar' => 'إنشاء عقد إيجار',
                'status' => 'pending',
                'description' => 'Create a rental contract to start receiving monthly payments',
                'description_ar' => 'أنشئ عقد إيجار لبدء استلام الدفعات الشهرية',
            ];
        }
        
        // Determine current step and next action
        $currentStepNumber = $currentStep - 1;
        $nextAction = $this->getNextAction($contract, $steps);
        
        return [
            'current_step' => $currentStepNumber,
            'total_steps' => count($steps),
            'steps' => $steps,
            'next_action' => $nextAction,
        ];
    }
    
    /**
     * Get status explanation for a contract
     * aziz: Returns bilingual status explanation 💀
     * 
     * @param PortalLogistice $contract
     * @param string $locale
     * @return array|null
     */
    public function getStatusExplanation($contract, $locale = 'en'): ?array
    {
        $status = $contract->status === null ? 'pending' : ($contract->status == 1 ? 'approved' : 'denied');
        $config = config("contract_status_explanations.{$status}");
        
        if (!$config || !isset($config[$locale])) {
            return null;
        }
        
        return $config[$locale];
    }
    
    /**
     * Get next action needed for a contract
     * aziz: Determines what user needs to do next 🔥
     * 
     * @param PortalLogistice $contract
     * @param array $steps
     * @return array
     */
    private function getNextAction($contract, $steps): array
    {
        $status = $contract->status === null ? 'pending' : ($contract->status == 1 ? 'approved' : 'denied');
        
        // Find the first pending step
        foreach ($steps as $step) {
            if ($step['status'] === 'pending') {
                return [
                    'type' => $this->getActionType($step, $contract),
                    'message' => $step['name'],
                    'message_ar' => $step['name_ar'] ?? $step['name'],
                    'description' => $step['description'] ?? null,
                    'description_ar' => $step['description_ar'] ?? null,
                    'deadline' => $step['deadline'] ?? null,
                    'estimated_time' => $step['estimated_time'] ?? null,
                    'estimated_time_ar' => $step['estimated_time_ar'] ?? null,
                ];
            }
        }
        
        // If all steps completed
        if ($status === 'approved' && $contract->contract_type === 'selling' && $contract->receipt_uploaded_at && $contract->linked_rental_contract_id) {
            return [
                'type' => 'completed',
                'message' => 'All steps completed',
                'message_ar' => 'تم إكمال جميع الخطوات',
            ];
        }
        
        // Default: waiting
        return [
            'type' => 'wait',
            'message' => 'Waiting for admin approval',
            'message_ar' => 'في انتظار موافقة الإدارة',
            'estimated_time' => '24-48 hours',
            'estimated_time_ar' => '24-48 ساعة',
        ];
    }
    
    /**
     * Get action type from step
     */
    private function getActionType($step, $contract): string
    {
        $stepName = strtolower($step['name']);
        
        if (strpos($stepName, 'receipt') !== false) {
            return 'upload_receipt';
        } elseif (strpos($stepName, 'rental') !== false) {
            return 'create_rental';
        } elseif (strpos($stepName, 'approval') !== false) {
            return 'wait';
        }
        
        return 'action_required';
    }
}
