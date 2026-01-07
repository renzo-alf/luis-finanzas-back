<?php

namespace App\Http\Controllers\Ingreso;

use App\Http\Controllers\Controller;
use App\Models\Ingreso;
use Illuminate\Http\Request;

class IngresoController extends Controller
{   
    /**
     * Admin
     */
    public function create(Request $request)
    {
        $validator = IngresoDTO::create($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return IngresoService::create($dto);
    }

    /**
     * Admin
     */
    public function update($id, Request $request)
    {
        $validator = IngresoDTO::update($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return IngresoService::update($id, $dto); 
    }

    /**
     * Admin
     */
    public function getAll(Request $request)
    {
        return IngresoService::getAll(); 
    }
}
