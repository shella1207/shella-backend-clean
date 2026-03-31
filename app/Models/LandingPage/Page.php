<?php

namespace App\Models\LandingPage;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;
    protected $table = 'pages';
    protected $connection = 'landing_page';
    protected $with = 'PageItems';

    public function PageItems()
    {
        return $this->hasMany(PageItem::class);
    }
}
