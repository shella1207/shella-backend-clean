<?php

namespace App\Abstraction;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use \Illuminate\Support\Collection;

abstract class ResourceBase extends JsonResource
{

    protected function Formate($item): array
    {
        return $item->toArray();
    }

    public function toArray($request)
    {
        if ($this->resource instanceof LengthAwarePaginatoR) {
            $collection = $this->resource->getCollection();

            return [
                'data' => $collection->map(function ($item) {
                    return $this->Formate($item);
                }),
                'pagination' => [
                    'total' => $this->resource->total(),
                    'count' => $this->resource->count(),
                    'per_page' => $this->resource->perPage(),
                    'current_page' => $this->resource->currentPage(),
                    'total_pages' => $this->resource->lastPage(),
                ]
            ];
        } else if ($this->resource instanceof Collection) {
            $collection = $this->resource;
            return $collection->map(function ($item) {
                return $this->Formate($item);
            });
        } else {
            return $this->Formate($this->resource);
        }
    }
}
