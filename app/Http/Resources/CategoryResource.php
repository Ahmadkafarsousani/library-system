<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $languageHeader = (string) $request->header('Accept-Language', 'en');
        $languageCode = strtolower(substr($languageHeader, 0, 2));

        $localizedName = $languageCode === 'ar'
            ? ($this->category_name_arabic ?: $this->category_name_english)
            : ($this->category_name_english ?: $this->category_name_arabic);

        return [
            'id' => $this->id,
            'name' => $localizedName,
            'category_name_arabic' => $this->category_name_arabic,
            'category_name_english' => $this->category_name_english,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
