<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Models\Ingreso;
use Illuminate\Http\Request;

class CuentaController extends Controller
{   
    /**
     * Admin
     */
    public function create(Request $request)
    {
        $validator = CuentaDTO::create($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return CuentaService::create($dto);
    }

    /**
     * Admin
     */
    public function update($id, Request $request)
    {
        $validator = CuentaDTO::update($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return CuentaService::update($id, $dto); 
    }

    /**
     * Admin
     */
    public function delete($id) {}

    /**
     * Admin
     */
    public function changeState($id, Request $request)
    {
        $validator = CuentaDTO::changeState($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return CuentaService::changeState($id, $dto); 
    }

    /**
     * Admin
     */
    public function getAll(Request $request)
    {
        return CuentaService::getAll($request); 
    }

    /**
     * Admin
     */
    public function addImgEntidad(Request $request)
    {
        $validator = CuentaDTO::addImgEntidad($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return CuentaService::addImgEntidad($dto); 
    }

    /**
     * Admin
     */
    public function deleteImgEntidad($id) 
    {
        return CuentaService::deleteImgEntidad($id);
    }

    /**
     * Admin
     */
    public function getAllImgEntidades() 
    {
        return CuentaService::getAllImgEntidades();
    }
}
