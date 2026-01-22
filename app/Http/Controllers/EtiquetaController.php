<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class EtiquetaController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tipo'   => 'required|in:ingreso,gasto,ahorro,inversion,credito,nombreInversion,nombrePrestamo,compromiso',
            'nombre' => 'required|string|max:255',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $isExistEtiquetaWithNameAndType = $user->etiquetas()
            ->where('tipo', $request->tipo)
            ->where('nombre', $request->nombre)
            ->first();

        if ($isExistEtiquetaWithNameAndType) return response()->json(['message' => 'Ya existe una etiqueta con el mismo nombre.'], 409);

        $user->etiquetas()->create([
            'tipo' => $request->tipo,
            'nombre' => $request->nombre,
        ]);

        return response()->json(['message' => 'Etiqueta creada con éxito.'], 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|string|max:255',
            'color'  => 'required|string|max:10',
            'icon'   => 'required|string|max:255',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }
    
        $user = JWTAuth::user();

        $etiqueta = $user->etiquetas()->where('id', $id)->first();

        if (!$etiqueta) return response()->json(['message' => 'La etiqueta no existe.'], 404);
        
        $isExistEtiquetaWithNameAndType = $user->etiquetas()
            ->where('tipo', $etiqueta->tipo)
            ->where('nombre', $request->nombre)
            ->where('id', '!=', $id)
            ->first();

        if ($isExistEtiquetaWithNameAndType) return response()->json(['message' => 'Ya existe una etiqueta con el mismo nombre.'], 409);

        $etiqueta->update([
            'nombre' => $request->nombre,
            'color'  => $request->color,
            'icon'   => $request->icon,
        ]);

        return response()->json(['message' => 'Etiqueta actualizado con éxito.'], 200);
    }

    public function delete($id)
    {
        $user = JWTAuth::user();

        $etiqueta = $user->etiquetas()->where('id', $id)->first();

        if (!$etiqueta) return response()->json(['message' => 'La etiqueta no existe.'], 404);

        $etiqueta->delete();

        return response()->json(['message' => 'Etiqueta eliminado con éxito.'], 200);
    }

    public function getAll(Request $request)
    {
        $user = JWTAuth::user();

        $etiquetas = $user->etiquetas()
            ->when($request->filled('tipo'), function ($q) use ($request) {
                $q->where('tipo', $request->tipo);
            })->get()
            ->map(function ($etiqueta) {
                return [
                    "id" => $etiqueta->id,
                    "nombre" => $etiqueta->nombre,
                    "color" => $etiqueta->color,
                    "icon" => $etiqueta->icon,
                ];
            });

        return response()->json([
            'message' => 'Lista de etiquetas obtenida con éxito.',
            'lista' => $etiquetas
        ]);
    }
}
