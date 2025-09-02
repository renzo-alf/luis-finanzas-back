<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Cuenta;
use App\Models\Ingreso;
use App\Models\UsuarioCuenta;
use Illuminate\Support\Facades\Validator;
// use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

class IngresoController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cuenta_id'     => 'required|numeric',
            'fecha_ingreso' => 'required|date',
            'monto'         => 'required|decimal:0,2|min:0',
            'categoria'     => 'required|string|max:100',
            'descripcion'   => 'nullable|string',
            'archivos'      => 'nullable|array',
            'archivos.*'    => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        // Validar si el usuario tiene relación con la cuenta
        $cuenta = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();

        if (!$cuenta) {
            return response()->json(['message' => 'La cuenta no existe.'], 403);
        }

        // Guardar archivos
        $imgsPath = [];
        if ($request->hasFile('archivos')) {
            foreach ($request->file('archivos') as $archivo) {
                $imgsPath[] = $this->guardarImagen($archivo);
            }
        }

        $cuenta->update(['monto' => $cuenta->monto + $request->monto]);

        // Crear el ingreso
        $ingreso = Ingreso::create([
            'user_cuenta_id' => $cuenta->pivot->id,
            'fecha_ingreso'  => $request->fecha_ingreso,
            'monto'          => $request->monto,
            'categoria'      => $request->categoria,
            'descripcion'    => $request->descripcion ?? null
        ]);

        foreach ($imgsPath as $ruta) {
            $ingreso->ingresosImagenes()->create(['img_path' => $ruta]);
        }

        return response()->json(['message' => 'Ingreso creado con éxito.'], 201);
    }

    public function update(Request $request, $id)
    { {
            $validator = Validator::make($request->all(), [
                'cuenta_id'         => 'required|numeric',
                'fecha_ingreso'     => 'required|date',
                'monto'             => 'required|decimal:0,2|min:0',
                'categoria'         => 'required|string|max:100',
                'descripcion'       => 'nullable|string',
                'archivos'          => 'nullable|array',
                'archivos.*'        => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
                'archivos_delete'   => 'nullable|array',
                'archivos_delete.*' => 'numeric',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
            }

            $ingreso = Ingreso::with(['ingresosImagenes', 'usuarioCuenta', 'usuarioCuenta.cuenta'])->find($id);

            if (!$ingreso) {
                return response()->json(['message' => 'El ingreso no existe.'], 404);
            }

            $user = JWTAuth::user();

            // Validar si el usuario tiene relación con la cuenta
            $nuevaCuenta = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();

            if (!$nuevaCuenta) {
                return response()->json(['message' => 'La cuenta no existe.'], 403);
            }

            DB::transaction(function () use ($request, $ingreso, $nuevaCuenta) {
                // Si cambió de cuenta
                if ($ingreso->usuarioCuenta->cuenta_id != $request->cuenta_id) {
                    $ingreso->usuarioCuenta->cuenta->decrement('monto', $ingreso->monto);
                    $nuevaCuenta->increment('monto', $request->monto);
                } else {
                    // Solo se actualizó el monto
                    $diferencia = $request->monto - $ingreso->monto;
                    $nuevaCuenta->increment('monto', $diferencia);
                }

                // Actualizar ingreso
                $ingreso->update([
                    'user_cuenta_id' => $nuevaCuenta->pivot->id,
                    'fecha_ingreso'  => $request->fecha_ingreso,
                    'monto'          => $request->monto,
                    'categoria'      => $request->categoria,
                    'descripcion'    => $request->descripcion ?? null
                ]);

                // Eliminar archivos si corresponde
                // if ($request->filled('archivos_delete')) {
                //     IngresosImagenes::whereIn('id', $request->archivos_delete)
                //         ->where('ingreso_id', $ingreso->id)
                //         ->delete();
                // }

                // Guardar nuevos archivos
                // if ($request->hasFile('archivos')) {
                //     foreach ($request->file('archivos') as $archivo) {
                //         $path = $archivo->store('ingresos', 'public');
                //         IngresosImagenes::create([
                //             'ingreso_id' => $ingreso->id,
                //             'path'       => $path
                //         ]);
                //     }
                // }
            });

            return response()->json(['message' => 'Ingreso actualizado con éxito.'], 200);
        }
    }

    public function getAll()
    {
        $user = JWTAuth::user();

        $ingresos = Ingreso::with(['usuarioCuenta', 'usuarioCuenta.cuenta', 'ingresosImagenes'])
            ->whereHas('usuarioCuenta', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->orderBy('created_at', 'desc')->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'fecha_ingreso' => $item->fecha_ingreso,
                    'monto' => $item->monto,
                    'categoria' => $item->categoria,
                    'descripcion' => $item->descripcion,
                    'cuenta' => [
                        'id' => $item->usuarioCuenta->cuenta->id,
                        'tipo_cuenta' => $item->usuarioCuenta->cuenta->tipo_cuenta,
                        'entidad_financiera' => $item->usuarioCuenta->cuenta->entidad_financiera,
                        'etiqueta' => $item->usuarioCuenta->cuenta->etiqueta,
                        'moneda' => $item->usuarioCuenta->cuenta->moneda,
                    ],
                    'archivos' => $item->ingresosImagenes->map(function ($img) {
                        return [
                            'id' => $img->id,
                            'img_path' => $img->img_path
                        ];
                    })
                ];
            });

        return response()->json([
            'message' => 'Lista de ingresos obtenida con éxito.',
            'lista' => $ingresos
        ], 200);
    }

    /*
     * Función para guardar imagen en storage/public/ingresos
     */
    private function guardarImagen($file)
    {
        // genera un nombre único con timestamp
        $filename = time() . '_' . $file->getClientOriginalName();

        // guarda en storage/app/public/ingresos
        $path = $file->storeAs('ingresos', $filename, 'public');

        // retorna la ruta accesible
        return 'storage/' . $path;
    }
}
