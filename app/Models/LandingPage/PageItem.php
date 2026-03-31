<?php

namespace App\Models\LandingPage;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PageItem extends Model
{
    use HasFactory;
    protected $table = 'page_items';
    protected $connection = 'landing_page';
    protected $fillable = ['page_id', 'key', 'key_en', 'type', 'value', 'value_en'];

    public function Page()
    {
        return $this->hasOne(Page::class);
    }
}
