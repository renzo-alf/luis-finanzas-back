<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Ingreso;
use App\Utils\DecimalUtil;
use App\Utils\UtilFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

class IngresoController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cuentas'         => 'required|array|min:1',
            'cuentas.*.id'    => 'required|numeric|distinct',
            'cuentas.*.monto' => 'required|decimal:0,2|min:0',

            'fecha_ingreso'   => 'required|date',
            'monto'           => 'required|decimal:0,2|min:0',
            'categoria'       => 'required|string|max:100',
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

            if ($primeraMoneda == '') {
                $primeraMoneda = $cuenta->moneda;
            } else if ($primeraMoneda != $cuenta->moneda) {
                return response()->json(['message' => 'Todas las cuentas deben ser de la misma moneda.'], 409);
            }

            $cuentasUsar[] = ['cuenta' => $cuenta, 'monto' => $cuentaRequest['monto']];
        }

        // Crear el ingreso
        $ingreso = Ingreso::create([
            'fecha_ingreso'  => $request->fecha_ingreso,
            'monto'          => $request->monto,
            'categoria'      => $request->categoria,
            'descripcion'    => $request->descripcion ?? null
        ]);

        foreach ($cuentasUsar as $cuentaUsar) {
            $cuentaUsar['cuenta']->increment('monto',  $cuentaUsar['monto']);
            $ingreso->cuentas()->attach($cuentaUsar['cuenta']->id, ['monto' => $cuentaUsar['monto']]);
        }

        foreach ($request->archivos ?? [] as $archivo) {
            $path = UtilFile::guardar('ingresos', $archivo);
            $ingreso->ingresoImagenes()->create(['img_path' => $path]);
        }

        return response()->json(['message' => 'Ingreso registrado con éxito.'], 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cuentas'           => 'required|array|min:1',
            'cuentas.*.id'      => 'required|numeric|distinct',
            'cuentas.*.monto'   => 'required|decimal:0,2|min:0',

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

        $user = JWTAuth::user();

        if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($request->cuentas, 'monto')), $request->monto)) {
            return response()->json(['message' => 'El monto del ingreso no coincide con el monto total de las cuentas.'], 409);
        }

        $ingreso = Ingreso::where('id', $id)
            ->whereHas('cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        if (!$ingreso) return response()->json(['message' => 'El ingreso no existe.'], 404);

        try {
            DB::transaction(function () use ($request, $user, $ingreso) {
                $ingreso->ingresoCuentas()->get()->each(function ($cuentaIngreso) {
                    $cuentaIngreso->cuenta->decrement('monto', $cuentaIngreso->monto);
                    $cuentaIngreso->delete();
                });

                $cuentasUsar = [];
                $primeraMoneda = '';
                foreach ($request->cuentas as $cuentaRequest) {
                    $cuenta = $user->cuentas()->where('cuentas.id', $cuentaRequest['id'])->first();

                    if (!$cuenta) throw new \Exception('La cuenta con el id ' . $cuentaRequest['id'] . ' no existe.', 404);
                    if ($cuenta->activo == 0) throw new \Exception('La cuenta con el id' . $cuentaRequest['id'] . ' esta desactivada.', 409);

                    if ($primeraMoneda == '') {
                        $primeraMoneda = $cuenta->moneda;
                    } else if ($primeraMoneda != $cuenta->moneda) {
                        throw new \Exception('Todas las cuentas deben ser de la misma moneda.', 409);
                    }

                    $cuentasUsar[] = ['cuenta' => $cuenta, 'monto' => $cuentaRequest['monto']];
                }

                // Actualizar ingreso
                $ingreso->update([
                    'fecha_ingreso'  => $request->fecha_ingreso,
                    'monto'          => $request->monto,
                    'categoria'      => $request->categoria,
                    'descripcion'    => $request->descripcion ?? null
                ]);

                foreach ($cuentasUsar as $cuentaUsar) {
                    $cuentaUsar['cuenta']->increment('monto',  $cuentaUsar['monto']);
                    $ingreso->cuentas()->attach($cuentaUsar['cuenta']->id, ['monto' => $cuentaUsar['monto']]);
                }

                // Guardar imagenes
                foreach ($request->archivos ?: [] as $archivo) {
                    $path = UtilFile::guardar('ingresos', $archivo);
                    $ingreso->ingresoImagenes()->create(['img_path' => $path]);
                }

                // Eliminar imagenes
                foreach ($request->archivos_delete ?: [] as $delete_img) {
                    $ingreso_img = $ingreso->ingresoImagenes->firstWhere('id', $delete_img);

                    if ($ingreso_img) {
                        UtilFile::eliminar($ingreso_img->img_path);
                        $ingreso_img->delete();
                    }
                }
            });
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
        }

        return response()->json(['message' => 'Ingreso actualizado con éxito.'], 200);
    }

    public function getAll(Request $request)
    {
        $user = JWTAuth::user();

        $ingresos = Ingreso::whereHas('cuentas.users', function ($q) use ($user) {
            $q->where('users.id', $user->id)
                ->where('usuario_cuentas.owner', true);
        })->orderBy('created_at', 'desc')->get()->map(function ($q) {
            return [
                'id' => $q->id,
                'fecha_ingreso' => $q->fecha_ingreso,
                'monto' => $q->monto,
                'categoria' => $q->categoria,
                'descripcion' => $q->descripcion,
                "cuentas" => $q->ingresoCuentas->map(function ($ingresoCuenta) {
                    return [
                        'id' => $ingresoCuenta->cuenta->id,
                        'tipo_cuenta' => $ingresoCuenta->cuenta->tipo_cuenta,
                        'entidad_financiera' => $ingresoCuenta->cuenta->entidad_financiera,
                        'etiqueta' => $ingresoCuenta->cuenta->etiqueta,
                        'moneda' => $ingresoCuenta->cuenta->moneda,
                        'detalle' => [
                            "id" => $ingresoCuenta->id,
                            "monto" => $ingresoCuenta->monto
                        ]
                    ];
                }),
                "archivos" => $q->ingresoImagenes->map(function ($img) {
                    return [
                        "id" => $img->id,
                        "img_path" => $img->img_path
                    ];
                })
            ];
        });

        return response()->json([
            'message' => 'Lista de ingresos obtenida con éxito.',
            'lista' => $ingresos
        ], 200);
    }
}
