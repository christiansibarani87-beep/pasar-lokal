<?php

namespace App\Http\Controllers;

use App\Exceptions\ExternalServiceException;
use App\Http\Responses\ApiResponse;
use App\Services\WilayahService;

class WilayahController extends Controller
{
    public function index(string $level, ?string $parent = null)
    {
        try {
            return ApiResponse::success(['items' => app(WilayahService::class)->children($level, $parent)]);
        } catch (ExternalServiceException $e) {
            return ApiResponse::error($e->getMessage(), $e->httpStatus);
        }
    }
}
