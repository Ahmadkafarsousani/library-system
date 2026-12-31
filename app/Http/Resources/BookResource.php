<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $role = $user?->role;

        $isLibrarian = $role === UserRole::Librarian
            || $role === UserRole::Librarian->value;

        $availableQuantity = (int) $this->available_quantity;
        $reservedQuantity = (int) $this->reserved_quantity;
        $freeQuantity = max(0, $availableQuantity - $reservedQuantity);

        $coverUrl = $this->cover_image
            ? (str_starts_with($this->cover_image, 'http')
                ? $this->cover_image
                : Storage::disk('public')->url($this->cover_image))
            : null;

        $payload = [
            'id' => $this->id,
            'book_title' => $this->book_title,
            'author_name' => $this->author_name,
            'description' => $this->description,
            'cover_image' => $coverUrl,
            'price' => (string) $this->price,
            'free_quantity' => $freeQuantity,
            'is_available' => $freeQuantity > 0,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        if ($isLibrarian) {
            $payload['available_quantity'] = $availableQuantity;
            $payload['reserved_quantity'] = $reservedQuantity;
            $payload['deleted_at'] = $this->deleted_at;
        } elseif ($user) {
            if (! $request->attributes->has('favorite_book_ids')) {
                $favoriteIds = $user->favorites()
                    ->pluck('books.id')
                    ->all();

                $request->attributes->set('favorite_book_ids', array_flip($favoriteIds));
            }

            $favoriteMap = $request->attributes->get('favorite_book_ids', []);
            $payload['is_favorite'] = isset($favoriteMap[$this->id]);
        }

        return $payload;
    }
}
