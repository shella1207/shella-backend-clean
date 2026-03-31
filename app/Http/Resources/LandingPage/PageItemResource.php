<?php

namespace App\Http\Resources\LandingPage;

use App\Abstraction\ResourceBase;
use App\FilePaths\ImagePath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PageItemResource extends ResourceBase
{
    protected function Formate($item): array
    {
        return [
            'id' => $item->id,
            'page_id' => $item->page_id,
            'key' => $item->key,
            'key_en' => $item->key_en,
            'type' => $item->type,
            'value' => $this->getValue($item->value, $item->type),
            'value_en' => $item->value_en ? $item->value_en : $item->value
        ];
    }

    private function getValue($value, $type)
    {
        switch ($type) {
            case 'slider-media':
                return $this->sliderMedia($value);
            case 'text':
                return $value;
            case 'img':
            case 'video':
                return $value ? asset(ImagePath::landingPage->value . '/' .  $value) : '';
            case 'object':
                return $this->obj($value);
        }
    }

    private function sliderMedia($value)
    {
        $value = json_decode($value);
        if ($value) {

            foreach ($value as &$item) {
                $item->name = asset(ImagePath::landingPage->value . '/' .  $item->name);
            }
        }

        return $value;
    }
    private function obj($value)
    {
        $value = json_decode($value);
        if ($value) {
            switch ($value->type) {
                case 'benefitsCards': {
                        if ($value->cards) {
                            foreach ($value->cards as &$card) {
                                $card->img = $card->img ? asset(ImagePath::landingPage->value . '/' .  $card->img) : '';
                            }
                        }
                        break;
                    }
                case 'appDownload':
                case 'qaydha': {
                        foreach ($value->items as &$item) {
                            if ($item->type == 'img') {
                                $item->value = $item->value ? asset(ImagePath::landingPage->value . '/' .  $item->value) : '';
                            }
                        }
                        break;
                    }
                case 'registrationCards': {
                        foreach ($value->cards as &$card) {
                            if ($card->items) {
                                foreach ($card->items as &$cardItem) {
                                    if ($cardItem->type == 'img') {
                                        $cardItem->value = $cardItem->value ? asset(ImagePath::landingPage->value . '/' .  $cardItem->value) : '';
                                    }
                                }
                            }
                        }
                    }
            }
        }

        return $value;
    }
}
