<?php

namespace App\Jobs;

use App\Models\Order;
use App\CentralLogics\Helpers;
use App\WebSockets\Handler\OrderSocketHandler;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * SendOrderNotificationJob
 * 
 * Aziz (24yo dev): Async job to send order notifications without blocking checkout 🚀
 * This job handles WebSocket updates and vendor push notifications after order is committed.
 * 
 * CRITICAL: Eager loads relationships because SerializesModels only passes the ID!
 */
class SendOrderNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The order instance.
     *
     * @var \App\Models\Order
     */
    public $order;

    /**
     * Create a new job instance.
     *
     * @param \App\Models\Order $order
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    /**
     * Execute the job.
     * 
     * Aziz: This runs AFTER the transaction commits, so the order definitely exists in DB 💯
     */
    public function handle(): void
    {
        // Aziz: CRITICAL - Reload order with relationships because SerializesModels only passes ID! 🔥
        // Without this, Helpers::send_order_notification will fail when accessing $order->store->vendor
        $order = Order::with(['store.vendor', 'zone', 'module', 'delivery_man'])->find($this->order->id);
        
        if (!$order) {
            Log::error('SendOrderNotificationJob: Order not found', [
                'order_id' => $this->order->id ?? 'unknown'
            ]);
            return;
        }

        // Aziz: send WebSocket notification for real-time updates 🔴
        $wsStart = microtime(true);
        try {
            OrderSocketHandler::sendOrderUpdate($order);
        } catch (\Throwable $e) {
            Log::error('WebSocket Error: ' . $e->getMessage(), [
                'order_id' => $order->id ?? null,
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }
        $wsDuration = round((microtime(true) - $wsStart) * 1000, 2);
        Log::info('SendOrderNotificationJob WEBSOCKET_DONE', [
            'order_id' => $order->id ?? null,
            'duration_ms' => $wsDuration,
        ]);

        // Aziz: CRITICAL FIX - vendors weren't getting notifications because we forgot to call this! 📢
        // This sends push notifications to vendors, inserts into user_notifications table, etc.
        $vendorNotifyStart = microtime(true);
        try {
            Helpers::send_order_notification($order);
        } catch (\Throwable $e) {
            Log::error('Vendor Notification Error: ' . $e->getMessage(), [
                'order_id' => $order->id ?? 'unknown',
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }

        $vendorNotifyDuration = round((microtime(true) - $vendorNotifyStart) * 1000, 2);
        Log::info('SendOrderNotificationJob VENDOR_NOTIFY_DONE', [
            'order_id' => $order->id ?? null,
            'duration_ms' => $vendorNotifyDuration,
        ]);
    }
}
