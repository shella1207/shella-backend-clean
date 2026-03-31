<?php

namespace App\ResourceLib\Traits;

use App\ResourceLib\Traits\Errors;

trait REST_Response
{

    use Errors;

    public function Ok($data = null)
    {
        return $data ? response()->json($data) : response();
    }

    public function NotFound($messege = '')
    {
        abort(404, $this->error($messege ?? 'NotFound'));
    }
    public function BadRequest($messege)
    {
        abort(500, $this->error($messege ?? 'Internal'));
    }
}
