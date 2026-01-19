<?php

namespace App\Http\Controllers\Gasto;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class GastoController extends Controller
{   
    /**
     * Admin
     */
    public function create(Request $request)
    {
        $validator = GastoDTO::create($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return GastoService::create($dto);
    }

    /**
     * Admin
     */
    public function update($id, Request $request)
    {
        $validator = GastoDTO::update($request);
        if ($validator->fails()) return response()->json([
            'message' => $validator->errors()->first(),
            'error' => $validator->errors()
        ], 422);

        $dto = $validator->validated();

        return GastoService::update($id, $dto); 
    }

    /**
     * Admin
     */
    public function delete($id)
    {
        return GastoService::delete($id); 
    }

    /**
     * Admin
     */
    public function getAll()
    {
        return GastoService::getAll(); 
    }   
}
