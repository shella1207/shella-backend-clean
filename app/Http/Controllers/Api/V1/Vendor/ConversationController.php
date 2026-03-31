<?php

namespace App\Http\Controllers\Api\V1\Vendor;

use Carbon\Carbon;
use Pusher\Pusher;
use App\Models\User;
use App\Models\Order;
use App\Models\Vendor;
use App\Models\Message;
use App\Models\UserInfo;
use App\Models\DeliveryMan;
use App\Models\Conversation;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ConversationController extends Controller
{
    private function getPusherInstance()
    {
        return new Pusher(
            env('PUSHER_APP_KEY'),
            env('PUSHER_APP_SECRET'),
            env('PUSHER_APP_ID'),
            [
                'cluster' => env('PUSHER_APP_CLUSTER'),
                'useTLS' => true,
                'encrypted' => true
            ]
        );
    }

    public function messages_store(Request $request)
    {
        try {
            if ($request->has('image')) {
                $image_name = [];
                foreach ($request->file('image') as $key => $img) {
                    $name = Helpers::upload('conversation/', 'png', $img);
                    $image_name[] = ['img' => $name, 'storage' => Helpers::getDisk()];
                }
            } else {
                $image_name = null;
            }

            $limit = $request['limit'] ?? 10;
            $offset = $request['offset'] ?? 1;

            $vendor = Vendor::find($request->vendor->id);
            $sender = UserInfo::where('vendor_id', $vendor->id)->first();
            
            if (!$sender) {
                $sender = new UserInfo();
                $sender->vendor_id = $vendor->id;
                $sender->f_name = $vendor->stores[0]->name;
                $sender->l_name = '';
                $sender->phone = $vendor->phone;
                $sender->email = $vendor->email;
                $sender->image = $vendor->stores[0]->logo;
                $sender->save();
            }

            if ($request->conversation_id) {
                $conversation = Conversation::find($request->conversation_id);

                if ($conversation->sender_id == $sender->id) {
                    $receiver_id = $conversation->receiver_id;
                    $receiver = UserInfo::find($receiver_id);
                    if ($receiver->deliveryman_id) {
                        $delivery_man = DeliveryMan::find($receiver->deliveryman_id);
                        $fcm_token = $delivery_man->fcm_token;
                    } elseif ($receiver->user_id) {
                        $user = User::find($receiver->user_id);
                        $fcm_token = $user->cm_firebase_token;
                    }
                } else {
                    $receiver_id = $conversation->receiver_id;
                    $receiver = UserInfo::find($receiver_id);
                    if ($receiver->deliveryman_id) {
                        $delivery_man = DeliveryMan::find($receiver->deliveryman_id);
                        $fcm_token = $delivery_man->fcm_token;
                    } elseif ($receiver->user_id) {
                        $user = User::find($receiver->user_id);
                        $fcm_token = $user->cm_firebase_token;
                    }
                }
            } else {
                if ($request->receiver_type == 'customer') {
                    $receiver = UserInfo::where('user_id', $request->receiver_id)->first();
                    $user = User::find($request->receiver_id);

                    if (!$receiver) {
                        $receiver = new UserInfo();
                        $receiver->user_id = $user->id;
                        $receiver->f_name = $user->f_name;
                        $receiver->l_name = $user->l_name;
                        $receiver->phone = $user->phone;
                        $receiver->email = $user->email;
                        $receiver->image = $user->image;
                        $receiver->save();
                    }
                    $receiver_id = $receiver->id;
                    $fcm_token = $user->cm_firebase_token;
                } else if ($request->receiver_type == 'delivery_man') {
                    $receiver = UserInfo::where('deliveryman_id', $request->receiver_id)->first();
                    $delivery_man = DeliveryMan::find($request->receiver_id);

                    if (!$receiver) {
                        $receiver = new UserInfo();
                        $receiver->deliveryman_id = $delivery_man->id;
                        $receiver->f_name = $delivery_man->f_name;
                        $receiver->l_name = $delivery_man->l_name;
                        $receiver->phone = $delivery_man->phone;
                        $receiver->email = $delivery_man->email;
                        $receiver->image = $delivery_man->image;
                        $receiver->save();
                    }
                    $receiver_id = $receiver->id;
                    $fcm_token = $delivery_man->fcm_token;
                }
            }

            $conversation = Conversation::with('sender', 'receiver', 'last_message')
                ->WhereConversation($sender->id, $receiver_id)
                ->first();

            if (!$conversation) {
                $conversation = new Conversation;
                $conversation->sender_id = $sender->id;
                $conversation->sender_type = 'vendor';
                $conversation->receiver_id = $receiver->id;
                $conversation->receiver_type = $request->receiver_type;
                $conversation->unread_message_count = 0;
                $conversation->last_message_time = Carbon::now()->toDateTimeString();
                $conversation->save();
                $conversation = Conversation::find($conversation->id);
            }

            $message = new Message();
            $message->conversation_id = $conversation->id;
            $message->sender_id = $sender->id;
            $message->message = $request->message;
            if ($image_name && count($image_name) > 0) {
                $message->file = json_encode($image_name, JSON_UNESCAPED_SLASHES);
            }

            if ($message->save()) {
                $conversation->unread_message_count = $conversation->unread_message_count ? $conversation->unread_message_count + 1 : 1;
                $conversation->last_message_id = $message->id;
                $conversation->last_message_time = Carbon::now()->toDateTimeString();
                $conversation->save();

                $data = [
                    'title' => translate('messages.message_from') . " " . $sender->f_name,
                    'description' => $message->message ?? translate('attachment'),
                    'order_id' => '',
                    'image' => '',
                    'type' => 'message',
                    'conversation_id' => $conversation->id,
                    'sender_type' => 'vendor'
                ];

                // Send push notification
                if (!empty($fcm_token)) {
                    Helpers::send_push_notif_to_device($fcm_token, $data);
                }

                // Trigger Pusher event
                $pusher = $this->getPusherInstance();
                $pusher->trigger(
                    'conversation.' . $conversation->id,
                    'new-message',
                    [
                        'message' => $message,
                        'conversation_id' => $conversation->id,
                        'sender' => $sender,
                        'receiver_id' => $receiver_id
                    ]
                );

                // Also trigger to user's channel if it's a different user
                if ($request->receiver_type == 'customer' || $request->receiver_type == 'delivery_man') {
                    $pusher->trigger(
                        'user.' . $receiver_id,
                        'new-message',
                        [
                            'message' => $message,
                            'conversation_id' => $conversation->id,
                            'sender' => $sender
                        ]
                    );
                    
                }
            }

            $messages = Message::where(['conversation_id' => $conversation->id])
                ->latest()
                ->paginate($limit, ['*'], 'page', $offset);

            $conv = Conversation::with('sender', 'receiver', 'last_message')
                ->find($conversation->id);

            if ($conv->sender_type == 'customer' && $conversation->sender) {
                $user = User::find($conv->sender->user_id);
                $order = Order::where('store_id', $vendor->stores[0]->id)
                    ->where('user_id', $user->id)
                    ->whereIn('order_status', ['pending', 'accepted', 'confirmed', 'processing', 'handover', 'picked_up'])
                    ->count();
            } else if ($conv->receiver_type == 'customer' && $conversation->receiver) {
                $user = User::find($conv->receiver->user_id);
                $order = Order::where('store_id', $vendor->stores[0]->id)
                    ->where('user_id', $user->id)
                    ->whereIn('order_status', ['pending', 'accepted', 'confirmed', 'processing', 'handover', 'picked_up'])
                    ->count();
            } else if ($conv->sender_type == 'delivery_man' && $conversation->sender) {
                $user2 = DeliveryMan::find($conv->sender->deliveryman_id);
                $order = Order::where('store_id', $vendor->stores[0]->id)
                    ->where('delivery_man_id', $user2->id)
                    ->whereIn('order_status', ['pending', 'accepted', 'confirmed', 'processing', 'handover', 'picked_up'])
                    ->count();
            } else if ($conv->receiver_type == 'delivery_man' && $conversation->receiver) {
                $user2 = DeliveryMan::find($conv->receiver->deliveryman_id);
                $order = Order::where('store_id', $vendor->stores[0]->id)
                    ->where('delivery_man_id', $user2->id)
                    ->whereIn('order_status', ['pending', 'accepted', 'confirmed', 'processing', 'handover', 'picked_up'])
                    ->count();
            } else {
                $order = 0;
            }

            return response()->json([
                'total_size' => intval($messages->total()),
                'limit' => intval($limit),
                'offset' => intval($offset),
                'status' => ($order > 0) ? true : false,
                'message' => 'successfully sent!',
                'messages' => $messages->items(),
                'conversation' => $conv,
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function conversations(Request $request)
    {
        try {
            $limit = $request['limit'] ?? 10;
            $offset = $request['offset'] ?? 1;

            $vendor = Vendor::find($request->vendor->id);
            
            // aziz 24yo - IMPORTANT: check if vendor has stores before accessing them
            if (!$vendor || !isset($vendor->stores[0])) {
                return response()->json([
                    'errors' => [
                        ['code' => 'store', 'message' => translate('messages.no_store_for_vendor')]
                    ]
                ], 404);
            }
            
            $sender = UserInfo::where('vendor_id', $vendor->id)->first();

            if (!$sender) {
                $sender = new UserInfo();
                $sender->vendor_id = $vendor->id;
                $sender->f_name = $vendor->stores[0]->name;
                $sender->l_name = '';
                $sender->phone = $vendor->phone;
                $sender->email = $vendor->email;
                $sender->image = $vendor->stores[0]->logo;
                $sender->save();
            }

            $conversations = Conversation::with(['sender', 'receiver', 'last_message'])
                ->where(['sender_id' => $sender->id])
                ->orWhere(['receiver_id' => $sender->id])
                ->orderBy('last_message_time', 'DESC')
                ->paginate($limit, ['*'], 'page', $offset);

            // aziz 24yo - Pusher is optional, if not configured just skip it (graceful degradation ftw)
            try {
                if (env('PUSHER_APP_KEY') && env('PUSHER_APP_SECRET')) {
                    $pusher = $this->getPusherInstance();
                    $pusher->trigger(
                        'vendor.' . $vendor->id,
                        'conversation-list-updated',
                        [
                            'conversations' => $conversations->items()
                        ]
                    );
                }
            } catch (\Exception $pusherError) {
                // aziz 24yo - log pusher errors but don't crash the whole endpoint
                \Log::warning('Pusher notification failed: ' . $pusherError->getMessage());
            }

            return response()->json([
                'total_size' => intval($conversations->total()),
                'limit' => intval($limit),
                'offset' => intval($offset),
                'conversation' => $conversations->items()
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Conversation list error: ' . $e->getMessage());
            return response()->json([
                'errors' => [
                    ['code' => 'server_error', 'message' => translate('messages.something_went_wrong')]
                ]
            ], 500);
        }
    }

    public function search_conversations(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required'
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => Helpers::error_processor($validator)], 403);
            }

            $key = explode(' ', $request['name']);
            $limit = $request['limit'] ?? 10;
            $offset = $request['offset'] ?? 1;

            $vendor = Vendor::find($request->vendor->id);
            $sender = UserInfo::where('vendor_id', $vendor->id)->first();

            if (!$sender) {
                $sender = new UserInfo();
                $sender->vendor_id = $vendor->id;
                $sender->f_name = $vendor->stores[0]->name;
                $sender->l_name = '';
                $sender->phone = $vendor->phone;
                $sender->email = $vendor->email;
                $sender->image = $vendor->stores[0]->logo;
                $sender->save();
            }

            $conversations = Conversation::with('sender', 'receiver', 'last_message')
                ->WhereUser($sender->id)
                ->where(function ($qu) use ($key) {
                    $qu->whereHas('sender', function ($query) use ($key) {
                        foreach ($key as $value) {
                            $query->where('f_name', 'like', "%{$value}%")->orWhere('l_name', 'like', "%{$value}%");
                        }
                    })
                    ->orWhereHas('receiver', function ($query1) use ($key) {
                        foreach ($key as $value) {
                            $query1->where('f_name', 'like', "%{$value}%")->orWhere('l_name', 'like', "%{$value}%");
                        }
                    });
                })
                ->orderBy('last_message_time', 'DESC')
                ->paginate($limit, ['*'], 'page', $offset);

            return response()->json([
                'total_size' => intval($conversations->total()),
                'limit' => intval($limit),
                'offset' => intval($offset),
                'conversation' => $conversations->items()
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function messages(Request $request)
    {
        try {
            $limit = $request['limit'] ?? 10;
            $offset = $request['offset'] ?? 1;

            $vnd = Vendor::find($request->vendor->id);
            
            // aziz 24yo - gotta check vendor exists and has stores before doing anything
            if (!$vnd || !isset($vnd->stores[0])) {
                return response()->json([
                    'errors' => [
                        ['code' => 'store', 'message' => translate('messages.no_store_for_vendor')]
                    ]
                ], 404);
            }
            
            $vendor = UserInfo::where('vendor_id', $vnd->id)->first();
            if (!$vendor) {
                $vendor = new UserInfo();
                $vendor->vendor_id = $vnd->id;
                $vendor->f_name = $vnd->stores[0]->name;
                $vendor->l_name = '';
                $vendor->phone = $vnd->phone;
                $vendor->email = $vnd->email;
                $vendor->image = $vnd->stores[0]->logo;
                $vendor->save();
            }

            if ($request->conversation_id) {
                $conversation = Conversation::with(['sender', 'receiver'])->find($request->conversation_id);
                
                // aziz 24yo - CRITICAL: check if conversation exists before continuing
                if (!$conversation) {
                    return response()->json([
                        'errors' => [
                            ['code' => 'conversation', 'message' => translate('messages.conversation_not_found')]
                        ]
                    ], 404);
                }
            } else if ($request->delivery_man_id) {
                $dm = UserInfo::where('deliveryman_id', $request->delivery_man_id)->first();
                if (!$dm) {
                    $user = DeliveryMan::find($request->delivery_man_id);
                    $dm = new UserInfo();
                    $dm->deliveryman_id = $user->id;
                    $dm->f_name = $user->f_name;
                    $dm->l_name = $user->l_name;
                    $dm->phone = $user->phone;
                    $dm->email = $user->email;
                    $dm->image = $user->image;
                    $dm->save();
                }
                $conversation = Conversation::with(['sender', 'receiver', 'last_message'])
                    ->WhereConversation($vendor->id, $dm->id)
                    ->first();
            } else if ($request->user_id) {
                $user = UserInfo::where('user_id', $request->user_id)->first();
                if (!$user) {
                    $customer = User::find($request->user_id);
                    $user = new UserInfo();
                    $user->user_id = $customer->id;
                    $user->f_name = $customer->f_name;
                    $user->l_name = $customer->l_name;
                    $user->phone = $customer->phone;
                    $user->email = $customer->email;
                    $user->image = $customer->image;
                    $user->save();
                }
                $conversation = Conversation::with(['sender', 'receiver', 'last_message'])
                    ->WhereConversation($vendor->id, $user->id)
                    ->first();
            }

            if ($conversation) {
                if ($conversation->sender_type == 'customer' && $conversation->sender) {
                    $user = User::find($conversation->sender->user_id);
                    $order = Order::where('store_id', $vnd->stores[0]->id)
                        ->where('user_id', $user->id)
                        ->whereIn('order_status', ['pending', 'accepted', 'confirmed', 'processing', 'handover', 'picked_up'])
                        ->count();
                } else if ($conversation->receiver_type == 'customer' && $conversation->receiver) {
                    $user = User::find($conversation->receiver->user_id);
                    $order = Order::where('store_id', $vnd->stores[0]->id)
                        ->where('user_id', $user->id)
                        ->whereIn('order_status', ['pending', 'accepted', 'confirmed', 'processing', 'handover', 'picked_up'])
                        ->count();
                } else if ($conversation->sender_type == 'delivery_man' && $conversation->sender) {
                    $user2 = DeliveryMan::find($conversation->sender->deliveryman_id);
                    $order = Order::where('store_id', $vnd->stores[0]->id)
                        ->where('delivery_man_id', $user2->id)
                        ->whereIn('order_status', ['pending', 'accepted', 'confirmed', 'processing', 'handover', 'picked_up'])
                        ->count();
                } else if ($conversation->receiver_type == 'delivery_man' && $conversation->receiver) {
                    $user2 = DeliveryMan::find($conversation->receiver->deliveryman_id);
                    $order = Order::where('store_id', $vnd->stores[0]->id)
                        ->where('delivery_man_id', $user2->id)
                        ->whereIn('order_status', ['pending', 'accepted', 'confirmed', 'processing', 'handover', 'picked_up'])
                        ->count();
                } else {
                    $order = 0;
                }

                $lastmessage = $conversation->last_message;
                if ($lastmessage && $lastmessage->sender_id != $vendor->id) {
                    $conversation->unread_message_count = 0;
                    $conversation->save();
                }
                Message::where(['conversation_id' => $conversation->id])
                    ->where('sender_id', '!=', $vendor->id)
                    ->update(['is_seen' => 1]);

                $messages = Message::where(['conversation_id' => $conversation->id])
                    ->latest()
                    ->paginate($limit, ['*'], 'page', $offset);

                // Trigger Pusher event for message list update
                $pusher = $this->getPusherInstance();
                $pusher->trigger(
                    'conversation.' . $conversation->id,
                    'messages-updated',
                    [
                        'messages' => $messages->items()
                    ]
                );
            } else {
                $messages = [];
                $order = 0;
            }

            return response()->json([
                'total_size' => $messages ? intval($messages->total()) : 0,
                'limit' => intval($limit),
                'offset' => intval($offset),
                'status' => ($order > 0) ? true : false,
                'messages' => $messages ? $messages->items() : [],
                'conversation' => $conversation
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}