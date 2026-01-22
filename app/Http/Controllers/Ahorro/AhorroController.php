<?php

namespace App\Http\Controllers\Ahorro;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AhorroController extends Controller
{   
    /**
     * Admin
     */
    public function create(Request $request)
    {
        $validator = AhorroDTO::create($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return AhorroService::create($dto);
    }

    /**
     * Admin
     */
    public function update($id, Request $request)
    {
        $validator = AhorroDTO::update($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return AhorroService::update($id, $dto); 
    }

    /**
     * Admin
     */
    public function delete($id)
    {
        return AhorroService::delete($id); 
    }

    /**
     * Admin
     */
    public function changeState($id)
    {
        return AhorroService::changeState($id); 
    }

    /**
     * Admin
     */
    public function getAll()
    {
        return AhorroService::getAll(); 
    }

    /**
     * Admin
     */
    public function getById($id)
    {
        return AhorroService::getById($id); 
    }

    /**
     * Admin
     */
    public function createMovimiento(Request $request)
    {
        $validator = AhorroDTO::createMovimiento($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return AhorroService::createMovimiento($dto);
    }

    /**
     * Admin
     */
    public function updateMovimiento($id, Request $request)
    {
        $validator = AhorroDTO::updateMovimiento($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return AhorroService::updateMovimiento($id, $dto); 
    }

    /**
     * Admin
     */
    public function deleteMovimiento($id)
    {
        return AhorroService::deleteMovimiento($id); 
    }
}
