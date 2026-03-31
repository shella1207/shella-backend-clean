<?php

namespace App\Http\Resources\LandingPage;

use App\Abstraction\ResourceBase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PageResource extends ResourceBase
{
    protected function Formate($item): array
    {
        return [
            'id' => $item->id,
            'page' => $item->page,
            'page_en' => $item->page_en,
            'PageItems' => $item->PageItems ? PageItemResource::collection($item->PageItems)->resolve() : null
        ];
    }
}
