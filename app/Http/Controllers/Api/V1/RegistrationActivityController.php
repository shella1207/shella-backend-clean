<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\RegistrationActivity;

class RegistrationActivityController extends Controller
{
    use ApiResponse;

    /**
     * Store or update registration activity
     * 
     * POST /api/v1/registration-activity
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeOrUpdate(Request $request)
    {
        try {
            $data = $request->validate([
                'type'       => 'required|string',
                'status'     => 'required|in:started,in_progress,abandoned,success',
                'form_data'  => 'nullable|array',
                'exit_type' => 'nullable|string',
                'session_id' => 'nullable|string',
                'user_id'    => 'nullable|integer|exists:users,id',
            ]);

            // Validate type-specific requirements
            if ($data['type'] === 'qidha') {
                if (empty($data['user_id'])) {
                    return $this->errorResponse('user_id is required for type qidha', 422);
                }

                $activity = RegistrationActivity::updateOrCreate(
                    ['user_id' => $data['user_id'], 'type' => 'qidha'],
                    [
                        'status'       => $data['status'],
                        'form_data'    => $data['form_data'] ?? null,
                        'exit_type'    => $data['exit_type'] ?? null,
                    ]
                );
            } else {
                if (empty($data['session_id'])) {
                    return $this->errorResponse('session_id is required for type other than qidha', 422);
                }

                $activity = RegistrationActivity::updateOrCreate(
                    ['session_id' => $data['session_id'], 'type' => $data['type']],
                    [
                        'status'       => $data['status'],
                        'form_data'    => $data['form_data'] ?? null,
                        'exit_type'    => $data['exit_type'] ?? null,
                    ]
                );
            }

            return $this->successResponse(['activity' => $activity], 'State saved successfully');

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationErrorResponse($e->validator);
        } catch (\Exception $e) {
            Log::error('Registration activity save failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->errorResponse('Failed to save registration activity', 500);
        }
    }
}
