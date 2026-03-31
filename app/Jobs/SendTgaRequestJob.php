<?php

namespace App\Jobs;

use App\Models\DeliveryMan;
use App\Models\TgaRequest;
use App\Http\Controllers\Admin\TgaApi\ErrorCodeCheck;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Models\Order;
use Illuminate\Support\Str;
use Brian2694\Toastr\Facades\Toastr;


class SendTgaRequestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $label, $model_id, $endpoint, $payload, $model, $mode;
    /**
     * Number of maximum tries (attempts). Laravel will retry if job fails.
     */
    // public $tries = 5;

    /**
     * Delay in seconds between retry attempts.
     */
    // public $backoff = 15;

    /**
     * (Optional) Keep retrying until X time. Useful for limiting retry window.
     */
    // public function retryUntil()
    // {
    //     return now()->addMinutes(5); // Retry for up to 5 minutes
    // }

    public function __construct($label, $model_id, $endpoint, $payload, $model = null, $mode = null)
    {
        $this->label = $label;
        $this->model_id = $model_id ?? '';
        $this->endpoint = $endpoint;
        $this->payload = $payload;
        $this->model = $model;
        $this->mode = $mode ?? config('tga.mode');
    }

    public function handle()
    {
        $baseUrl = config("tga.base_urls.{$this->mode}");
        $url = $baseUrl . $this->endpoint;

        try {
            $response = Http::post($url, $this->payload);
            $body = $response->json();

            TgaRequest::create([
                'label' => $this->label,
                'model' => $this->model,
                'model_id' => $this->model_id,
                'mode' => $this->mode,
                'base_url' => $baseUrl,
                'endpoint' => $this->endpoint,
                'payload' => $this->payload,
                'response' => $body,
                'success' => $body['status'] == 'true',
                'error_code' => $body['status'] != 'true' ? ($body['errorCodes'][0] ?? null) : null,
                'error_message' => $body['status'] != 'true' ? ErrorCodeCheck::getErrorMessage($body['errorCodes'][0] ?? null) : null,
            ]);

            Log::channel('tga')->info("{$this->label} Response", $body);
            if($body['status'] == 'true'){
                if(Str::contains($this->label, 'Create')){
                    if ($this->model == 'order'){
                        $order = Order::findOrFail($this->model_id);
                        $order->update(['tga_reference' => $body['data']['referenceCode']]);
                    }
                    if ($this->model == 'driver'){
                        $driver = DB::table('delivery_men')->where('id', $this->model_id)->first();

                        if ($driver) {
                            DB::table('delivery_men')
                                ->where('id', $this->model_id)
                                ->update(['tga_reference' => $body['data']['refrenceCode']]);
                            }else{
                                Log::channel('tga')->error("{$this->label} Error: Driver not found");
                            }
                    }
                }
                Toastr::success("TGA Request {$this->label} Success for {$this->model} {$this->model_id}");
            }
            if($body['status'] != 'true'){

                Toastr::warning(translate('TGA Request '.$this->label.' Failed for '.$this->model.' '.$this->model_id.' with a response from TGA. Check TGA Log.'), 'Warning', ["closeButton" => true, "timeOut" => 0, "extendedTimeOut" => 0]);
            }
        } catch (\Exception $e) {
            Log::channel('tga')->error("{$this->label} Error: " . $e->getMessage());

            TgaRequest::create([
                'label' => $this->label,
                'model' => $this->model,
                'model_id' => $this->model_id,
                'mode' => $this->mode,
                'base_url' => $baseUrl,
                'endpoint' => $this->endpoint,
                'payload' => $this->payload,
                'response' => [],
                'success' => false,
                'error_message' => 'Exception: ' . $e->getMessage(),
            ]);
            Toastr::warning("{$this->label} Failed for {$this->model} {$this->model_id}\nCheck TGA Log.", 'Warning', ["positionClass" => "toast-top-right"]);
            // Rethrow to trigger Laravel's automatic retry
            // throw $e;
        }
    }
}
