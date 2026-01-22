<?php

namespace App\Http\Controllers\Compromiso;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CompromisoController extends Controller
{   
    /**
     * Admin
     */
    public function create(Request $request)
    {
        $validator = CompromisoDTO::create($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return CompromisoService::create($dto);
    }

    /**
     * Admin
     */
    public function update($id, Request $request)
    {
        $validator = CompromisoDTO::update($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return CompromisoService::update($id, $dto); 
    }

    /**
     * Admin
     */
    public function delete($id)
    {
        return CompromisoService::delete($id); 
    }

    /**
     * Admin
     */
    public function changeState($id)
    {
        return CompromisoService::changeState($id); 
    }

    /**
     * Admin
     */
    public function getAll(Request $request)
    {
        return CompromisoService::getAll($request); 
    }

    /**
     * Admin
     */
    public function getById($id, Request $request)
    {
        return CompromisoService::getById($id, $request); 
    }

    /**
     * Admin
     */
    public function createCumplido(Request $request)
    {
        $validator = CompromisoDTO::createCumplido($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return CompromisoService::createCumplido($dto);
    }

    /**
     * Admin
     */
    public function updateCumplido($id, Request $request)
    {
        $validator = CompromisoDTO::updateCumplido($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return CompromisoService::updateCumplido($id, $dto); 
    }

    /**
     * Admin
     */
    public function deleteCumplido($id)
    {
        return CompromisoService::deleteCumplido($id); 
    }
}
