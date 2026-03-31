<?php

namespace App\ResourceLib\abstractions;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use App\Helpers\SitemapGenerator;
use App\ResourceLib\UtilityTypes\Parameters;

abstract class ModelBase extends Model
{
    use HasFactory;
    public $isSiteMap = false;
    public array $listedRelations = [];
    public static array $filePaths = [];

    public function updateSiteMap()
    {
        //if($this->isSiteMap)SitemapGenerator::generate();
    }
    //public array $listedRelations = [];
    /*public function getAll(Parameters|null $params = null,bool $reverse = false){
        $query = $this;
        if($params)$query = $params->ConcParameters($query);
        if($reverse)$query = $this->latest();
        return $query->get();
    }

    public function getCollection($first , $limit = 10 ,Parameters|null $params = null, bool $reverse = false){
        $query = $this;
        if($first)$query = $query->where('id',$reverse?'<':'>' , $first);
        if($params)$query = $params->ConcParameters($query);
        if($reverse)$query = $this->latest();
        return $query->take($limit)->get();
    }

    public function getPage($page=1 , $pageCap = 10 ,Parameters|null $params = null, bool $reverse = false){
        $query = $this;
        if($params)$query = $params->ConcParameters($query);
        if($reverse)$query = $this->latest();
        return $query->paginate($pageCap, ['*'], 'page', $page);
    }

    public function getOne($id,Parameters $params = null){
        $query = $this;
        if($params)$query = $params->ConcParameters($query);
        return $query->find($id);
    }*/
}
