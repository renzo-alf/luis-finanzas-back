<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Cuenta;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class CuentaController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tipo_cuenta' => 'required|string|in:digital,efectivo',
            'entidad_financiera' => 'required_if:tipo_cuenta,digital|string|min:1|max:200|nullable',
            'etiqueta'           => 'required_if:tipo_cuenta,digital|string|min:1|max:200|nullable',
            'moneda'             => 'required|string|in:soles,dolares',
            'monto'              => 'required|decimal:0,2|min:0',
        ], [
            'entidad_financiera.required_if' => 'La entidad financiera es obligatoria para cuentas digitales.', // mensajes personalizados
            'etiqueta.required_if'           => 'La etiqueta es obligatoria para cuentas digitales.',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        // 🔎 Validar del usuario que no exista dos cuentas que tenga la misma etiqueta con el misma entidad financiera
        if ($request->tipo_cuenta === 'digital') {
            $existeDigital = $user->cuentas()
                ->where('tipo_cuenta', 'digital')
                ->where('entidad_financiera', $request->entidad_financiera)
                ->where('etiqueta', $request->etiqueta)
                ->exists();

            if ($existeDigital) {
                return response()->json([
                    'message' => "No se puede tener dos cuentas en la entidad financiera \"{$request->entidad_financiera}\" con la etiqueta \"{$request->etiqueta}\"."
                ], 422);
            }
        }

        // 🔎 Validar máximo 2 cuentas de efectivo: una en soles y otra en dólares
        if ($request->tipo_cuenta === 'efectivo') {
            $existeEfectivoMismaMoneda = $user->cuentas()
                ->where('tipo_cuenta', 'efectivo')
                ->where('moneda', $request->moneda)
                ->exists();

            if ($existeEfectivoMismaMoneda) {
                return response()->json([
                    'message' => "Ya tienes una cuenta de efectivo en {$request->moneda}. Solo se permite una en soles y una en dólares."
                ], 422);
            }
        }

        $cuenta = Cuenta::create([
            'tipo_cuenta'        => $request->tipo_cuenta,
            'entidad_financiera' => $request->tipo_cuenta == "digital" ? $request->entidad_financiera : "-",
            'etiqueta'           => $request->tipo_cuenta == "digital" ? $request->etiqueta : "-",
            'moneda'             => $request->moneda,
            'monto'              => $request->monto,
        ]);

        $user->cuentas()->attach($cuenta->id, ['owner' => true]);

        return response()->json(['message' => 'Cuenta creada con éxito.'], 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'tipo_cuenta' => 'required|string|in:digital,efectivo',
            'entidad_financiera' => 'required_if:tipo_cuenta,digital|string|min:1|max:200|nullable',
            'etiqueta'           => 'required_if:tipo_cuenta,digital|string|min:1|max:200|nullable',
            'monto'              => 'required|decimal:0,2|min:0',
        ], [
            'entidad_financiera.required_if' => 'La entidad financiera es obligatoria para cuentas digitales.', // mensajes personalizados
            'etiqueta.required_if'           => 'La etiqueta es obligatoria para cuentas digitales.',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        // Validar si el usuario tiene relación con la cuenta
        $cuenta = $user->cuentas()->where('cuentas.id', $id)->where('tipo_cuenta', $request->tipo_cuenta)->first();

        if (!$cuenta) {
            return response()->json(['message' => 'La cuenta no existe.'], 403);
        }

        if ($cuenta->pivot->owner == 0) {
            return response()->json(['message' => 'Solo el dueño de la cuenta pueden actualizar.'], 403);
        }

        // 🔎 Validar del usuario que no exista dos cuentas que tenga la misma etiqueta con el misma entidad financiera
        if ($request->tipo_cuenta === 'digital') {
            $existeDigital = $user->cuentas()
                ->where('tipo_cuenta', 'digital')
                ->where('entidad_financiera', $request->entidad_financiera)
                ->where('etiqueta', $request->etiqueta)
                ->where('cuentas.id', '!=', $id) // excluye la cuenta con este id
                ->exists();

            if ($existeDigital) {
                return response()->json(
                    ['message' => "No se puede tener dos cuentas en la entidad financiera \"{$request->entidad_financiera}\" con la etiqueta \"{$request->etiqueta}\"."],
                    422
                );
            }
        }

        $cuenta->update([
            'entidad_financiera' => $request->tipo_cuenta == "digital" ? $request->entidad_financiera : "-",
            'etiqueta'           => $request->tipo_cuenta == "digital" ? $request->etiqueta : "-",
            'monto'              => $request->monto,
        ]);

        return response()->json(['message' => 'Cuenta actualizado con éxito.'], 200);
    }

    public function delete(Request $request, $id) {}

    public function getAll(Request $request)
    {
        $user = JWTAuth::user();

        // Traer todas las cuentas relacionadas al usuario
        $cuentas = $user->cuentas()
            ->when($request->has('activo'), function ($query) use ($request) {
                // 'activo' está en la tabla cuentas
                $query->where('activo', filter_var($request->activo, FILTER_VALIDATE_BOOLEAN));
            })
            ->when($request->has('owner'), function ($query) use ($request) {
                // 'owner' está en la tabla pivot
                $query->wherePivot('owner', filter_var($request->owner, FILTER_VALIDATE_BOOLEAN));
            })
            ->orderBy('created_at', 'desc')->get()->map(function ($cuenta) {
                return [
                    'id' => $cuenta->id,
                    'tipo_cuenta' => $cuenta->tipo_cuenta,
                    'entidad_financiera' => $cuenta->entidad_financiera,
                    'etiqueta' => $cuenta->etiqueta,
                    'moneda' => $cuenta->moneda,
                    'monto' => $cuenta->monto,
                    'activo' => $cuenta->activo == 1 ? true : false,
                    'owner' => $cuenta->pivot->owner == 1 ? true : false,
                ];
            });

        return response()->json([
            'message' => 'Lista de cuentas obtenida con éxito.',
            'lista' => $cuentas
        ], 200);
    }

    public function changeState(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'state' => 'required|boolean'
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        // Validar si el usuario tiene relación con la cuenta
        $cuenta = $user->cuentas()->where('cuentas.id', $id)->first();

        if (!$cuenta) {
            return response()->json(['message' => 'La cuenta no existe.'], 403);
        }

        if ($cuenta->pivot->owner == 0) {
            return response()->json(['message' => 'Solo el dueño de la cuenta pueden actualizar.'], 403);
        }

        $cuenta->update(['activo' => $request->state]);

        return response()->json(['message' => 'Estado cambiado con éxito.'], 200);
    }
}
