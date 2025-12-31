<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Gasto;
use App\Utils\DecimalUtil;
use App\Utils\UtilFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class GastoController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cuentas'         => 'required|array|min:1',
            'cuentas.*.id'    => 'required|numeric|distinct',
            'cuentas.*.monto' => 'required|decimal:0,2|min:0',

            'fecha_gasto'   => 'required|date',
            'monto'           => 'required|decimal:0,2|min:0',
            'categoria'       => 'required|string|max:100',
            'costo_fijo'      => 'nullable|boolean',
            'descripcion'     => 'nullable|string',

            'archivos'        => 'nullable|array',
            'archivos.*'      => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($request->cuentas, 'monto')), $request->monto)) {
            return response()->json(['message' => 'El monto del ingreso no coincide con el monto total de las cuentas.'], 409);
        }

        $user = JWTAuth::user();

        $cuentasUsar = [];
        $primeraMoneda = '';
        foreach ($request->cuentas as $cuentaRequest) {
            $cuenta = $user->cuentas()->where('cuentas.id', $cuentaRequest['id'])->first();

            if (!$cuenta) return response()->json(['message' => 'La cuenta con el id ' . $cuentaRequest['id'] . ' no existe.'], 404);
            if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta con el id' . $cuentaRequest['id'] . ' esta desactivada.'], 409);
            if ($cuenta->monto < $cuentaRequest['monto']) return response()->json(['message' => 'La cuenta con el id ' . $cuentaRequest['id'] . ' no tiene saldo suficiente.'], 409);

            if ($primeraMoneda == '') {
                $primeraMoneda = $cuenta->moneda;
            } else if ($primeraMoneda != $cuenta->moneda) {
                return response()->json(['message' => 'Todas las cuentas deben ser de la misma moneda.'], 409);
            }

            $cuentasUsar[] = ['cuenta' => $cuenta, 'monto' => $cuentaRequest['monto']];
        }

        // Crear el gasto
        $gasto = Gasto::create([
            'user_cuenta_id' => $cuenta->pivot->id,
            'fecha_gasto'  => $request->fecha_gasto,
            'monto'          => $request->monto,
            'categoria'      => $request->categoria,
            'costo_fijo'     => !$request->costo_fijo ? false : true,
            'descripcion'    => $request->descripcion ?? null
        ]);

        foreach ($cuentasUsar as $cuentaUsar) {
            $cuentaUsar['cuenta']->decrement('monto',  $cuentaUsar['monto']);
            $gasto->cuentas()->attach($cuentaUsar['cuenta']->id, ['monto' => $cuentaUsar['monto']]);
        }

        foreach ($request->archivos ?? [] as $archivo) {
            $path = UtilFile::guardar('gastos', $archivo);
            $gasto->gastoImagenes()->create(['img_path' => $path]);
        }

        return response()->json(['message' => 'Gasto registrado con éxito.'], 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cuentas'           => 'required|array|min:1',
            'cuentas.*.id'      => 'required|numeric|distinct',
            'cuentas.*.monto'   => 'required|decimal:0,2|min:0',

            'fecha_gasto'     => 'required|date',
            'monto'             => 'required|decimal:0,2|min:0',
            'categoria'         => 'required|string|max:100',
            'costo_fijo'        => 'nullable|boolean',
            'descripcion'       => 'nullable|string',

            'archivos'          => 'nullable|array',
            'archivos.*'        => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
            'archivos_delete'   => 'nullable|array',
            'archivos_delete.*' => 'numeric',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($request->cuentas, 'monto')), $request->monto)) {
            return response()->json(['message' => 'El monto del ingreso no coincide con el monto total de las cuentas.'], 409);
        }

        $user = JWTAuth::user();

        $gasto = Gasto::where('id', $id)
            ->whereHas('cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        if (!$gasto) return response()->json(['message' => 'El gasto no existe.'], 404);

        try {
            DB::transaction(function () use ($request, $user, $gasto) {
                $gasto->gastoCuentas()->get()->each(function ($cuentaGasto) {
                    $cuentaGasto->cuenta->increment('monto', $cuentaGasto->monto);
                    $cuentaGasto->delete();
                });

                $cuentasUsar = [];
                $primeraMoneda = '';
                foreach ($request->cuentas as $cuentaRequest) {
                    $cuenta = $user->cuentas()->where('cuentas.id', $cuentaRequest['id'])->first();

                    if (!$cuenta) throw new \Exception('La cuenta con el id ' . $cuentaRequest['id'] . ' no existe.', 404);
                    if ($cuenta->activo == 0) throw new \Exception('La cuenta con el id' . $cuentaRequest['id'] . ' esta desactivada.', 409);
                    if ($cuenta->monto < $cuentaRequest['monto']) throw new \Exception('La cuenta con el id ' . $cuentaRequest['id'] . ' no tiene saldo suficiente.', 409);

                    if ($primeraMoneda == '') {
                        $primeraMoneda = $cuenta->moneda;
                    } else if ($primeraMoneda != $cuenta->moneda) {
                        throw new \Exception('Todas las cuentas deben ser de la misma moneda.', 409);
                    }

                    $cuentasUsar[] = ['cuenta' => $cuenta, 'monto' => $cuentaRequest['monto']];
                }

                // Actualizar gasto
                $gasto->update([
                    'fecha_gasto'  => $request->fecha_gasto,
                    'monto'          => $request->monto,
                    'categoria'      => $request->categoria,
                    'costo_fijo'     => !$request->costo_fijo ? false : true,
                    'descripcion'    => $request->descripcion ?? null
                ]);

                foreach ($cuentasUsar as $cuentaUsar) {
                    $cuentaUsar['cuenta']->decrement('monto',  $cuentaUsar['monto']);
                    $gasto->cuentas()->attach($cuentaUsar['cuenta']->id, ['monto' => $cuentaUsar['monto']]);
                }

                // Guardar imagenes
                foreach ($request->archivos ?: [] as $archivo) {
                    $path = UtilFile::guardar('gastos', $archivo);
                    $gasto->gastoImagenes()->create(['img_path' => $path]);
                }

                // Eliminar imagenes
                foreach ($request->archivos_delete ?: [] as $delete_img) {
                    $gasto_img = $gasto->gastoImagenes->firstWhere('id', $delete_img);

                    if ($gasto_img) {
                        UtilFile::eliminar($gasto_img->img_path);
                        $gasto_img->delete();
                    }
                }
            });
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], $e->getCode() ?: 400); // 👈 usa el código que venía en la excepción o 400 por defecto
        }

        return response()->json(['message' => 'Gasto actualizado con éxito.'], 200);
    }

    public function getAll()
    {
        $user = JWTAuth::user();

        $gastos = Gasto::whereHas('cuentas.users', function ($q) use ($user) {
            $q->where('users.id', $user->id)
                ->where('usuario_cuentas.owner', true);
        })->orderBy('created_at', 'desc')->get()->map(function ($q) {
            return [
                'id' => $q->id,
                'fecha_gasto' => $q->fecha_gasto,
                'monto' => $q->monto,
                'categoria' => $q->categoria,
                'costo_fijo' => $q->costo_fijo == 1 ? true : false,
                'descripcion' => $q->descripcion,
                "cuentas" => $q->gastoCuentas->map(function ($gastoCuenta) {
                    return [
                        'id' => $gastoCuenta->cuenta->id,
                        'tipo_cuenta' => $gastoCuenta->cuenta->tipo_cuenta,
                        'entidad_financiera' => $gastoCuenta->cuenta->entidad_financiera,
                        'etiqueta' => $gastoCuenta->cuenta->etiqueta,
                        'moneda' => $gastoCuenta->cuenta->moneda,
                        'detalle' => [
                            "id" => $gastoCuenta->id,
                            "monto" => $gastoCuenta->monto
                        ]
                    ];
                }),
                "archivos" => $q->gastoImagenes->map(function ($img) {
                    return [
                        "id" => $img->id,
                        "img_path" => $img->img_path
                    ];
                })
            ];
        });

        return response()->json([
            'message' => 'Lista de gastos obtenida con éxito.',
            'lista' => $gastos
        ], 200);
    }
}
