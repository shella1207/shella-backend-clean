<?php

namespace App\ResourceLib\abstractions;

use App\Http\Controllers\Controller;
use App\Lib\Http\Exceptions\CustomException;
use App\Lib\Http\HttpStructure\Exceptions\CustomValidationException;
use App\Lib\Lib;
use App\ResourceLib\UtilityTypes\Parameters;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;

use App\ResourceLib\Traits\REST_Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RecourceControllerBase extends Controller
{
    use REST_Response;
    //abstract public function index(Request $request);
    protected RepositoryBase $repository;
    protected JsonResource $resource;
    protected ValidatorBase $validator;
    protected Parameters $params;


    public function index(Request $request)
    {
        $data = $this->resource->collection($this->repository->index($request));
        return $this->Ok($data);
    }

    public function show($id)
    {
        if (!is_numeric($id)) $this->NotFound();
        try {
            $data = $this->resource->make($this->repository->show($id));
            return $this->Ok($data);
        } catch (NotFoundHttpException $e) {
            return $this->NotFound($e->getMessage());
        } catch (ValidationException $e) {
            return $this->BadRequest($e->getMessage());
        } catch (ModelNotFoundException $e) {
            return $this->NotFound();
        } catch (QueryException $e) {
            return $this->BadRequest($e->getMessage());
        } catch (Exception $e) {
            return $this->BadRequest($e->getMessage());
        }
    }

    public function store(Request $request)
    {
        try {
            $result = $this->repository->store($this->validator->validate($request));
            if ($result) {
                $this->repository->model->updateSiteMap();
                if (is_bool($result)) {
                    return $this->Ok();
                } else {
                    $data = $this->resource->make($result);
                    return $this->Ok($data);
                }
            }
        } catch (NotFoundHttpException $e) {
            return $this->NotFound($e->getMessage());
        } catch (ValidationException $e) {
            return $this->BadRequest($e->getMessage());
        } catch (ModelNotFoundException $e) {
            return $this->NotFound();
        } catch (QueryException $e) {
            return $this->BadRequest($e->getMessage());
        } catch (Exception $e) {
            return $this->BadRequest($e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $deleted = $this->repository->destroy($id);
            if ($deleted->status) {
                //$this->repository->model->updateSiteMap();
                return $this->Ok();
            } else return $this->BadRequest($deleted->messege);
        } catch (NotFoundHttpException $e) {
            return $this->NotFound($e->getMessage());
        } catch (ValidationException $e) {
            return $this->BadRequest($e->getMessage());
        } catch (ModelNotFoundException $e) {
            return $this->NotFound();
        } catch (QueryException $e) {
            return $this->BadRequest($e->getMessage());
        } catch (Exception $e) {
            return $this->BadRequest($e->getMessage());
        }
    }
}
