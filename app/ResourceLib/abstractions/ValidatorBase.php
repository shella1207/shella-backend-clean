<?php

namespace App\ResourceLib\abstractions;

use App\Models\DeliverOrder\DeliveryOrderType\DeliveryOrderType;
use App\Models\LandingPage\Page;
use App\ResourceLib\Helpers\FileHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ValidatorBase
{
    protected array $rules = [];
    protected array $messeges = [];
    protected $modelType;

    public function validate(Request $request): array
    {
        $data = $request->all();

        return $this->dataValidate($data);
    }
    public function dataValidate(array $data)
    {
        if (array_key_exists('list', $data)) {
            if (is_array($data['list'])) {
                $validatedItems = [];
                foreach ($data['list'] as $item) {
                    $validated = $this->validating($item);
                    array_push($validatedItems, $validated);
                }
                return ['list' => $validatedItems];
            } else {
                return $this->validating($data);
            }
        } else {
            return $this->validating($data);
        }
    }

    private function validating(array $data)
    {
        $validator =  Validator::make(
            $data,
            $this->rules,
            $this->messeges
        );

        if ($validator->fails()) {
            throw new NotFoundHttpException(count($validator->errors()) > 0 ? $validator->errors()->first() : "unknown");
        }
        return $this->refillFiles($validator->validated());
    }

    private function refillFiles(array $validated): array
    {
        foreach ($validated as $field => &$value) {
            if (is_array($value)) {
                $value =  $this->refillFiles($value);
            } else {
                if (array_key_exists($field, $this->modelType::$filePaths)) {
                    $fileService = new FileHelper($value, $this->modelType::$filePaths[$field]);
                    if ($fileService->saveInPublic()) $value = $fileService->newfile->name;
                }
            }
        }
        return $validated;
    }
}
