<?php

namespace App\Http\Controllers\Desembolso;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DesembolsoController extends Controller
{   
    /**
     * Admin
     */
    public function create(Request $request)
    {
        $validator = DesembolsoDTO::create($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return DesembolsoService::create($dto);
    }

    /**
     * Admin
     */
    public function update($id, Request $request)
    {
        $validator = DesembolsoDTO::update($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return DesembolsoService::update($id, $dto); 
    }

    /**
     * Admin
     */
    public function delete($id)
    {
        return DesembolsoService::delete($id); 
    }

    /**
     * Admin
     */
    public function changeState($id)
    {
        return DesembolsoService::changeState($id); 
    }

    /**
     * Admin
     */
    public function getAll(Request $request)
    {
        return DesembolsoService::getAll($request); 
    }

    /**
     * Admin
     */
    public function getById($id, Request $request)
    {
        return DesembolsoService::getById($id, $request); 
    }

    /**
     * Admin
     */
    public function createPago(Request $request)
    {
        $validator = DesembolsoDTO::createPago($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return DesembolsoService::createPago($dto);
    }

    /**
     * Admin
     */
    public function updatePago($id, Request $request)
    {
        $validator = DesembolsoDTO::updatePago($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return DesembolsoService::updatePago($id, $dto); 
    }

    /**
     * Admin
     */
    public function deletePago($id)
    {
        return DesembolsoService::deletePago($id); 
    }
}
