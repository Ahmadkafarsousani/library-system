<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'idempotency_key' => $this->idempotency_key,
            'delivery_address' => $this->delivery_address,
            'contact_phone' => $this->contact_phone,
            'payment_method' => $this->payment_method,
            'payment_reference' => $this->payment_reference,
            'payment_status' => $this->payment_status?->value,
            'order_status' => $this->order_status?->value,
            'total_price' => (float) $this->total_price,
            'inventory_deducted' => (bool) $this->inventory_deducted,
            'shipped_at' => $this->shipped_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'phone' => $this->user->phone,
            ]),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
