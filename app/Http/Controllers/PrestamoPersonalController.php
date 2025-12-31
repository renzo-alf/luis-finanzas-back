<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PrestamoPersonal;
use App\Utils\UtilFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class PrestamoPersonalController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cuenta_id'          => 'required|numeric|min:1',

            'entidad'            => 'required|string|max:100',
            'monto'              => 'required|decimal:0,2|min:0',
            'interes_mora_otros' => 'required|decimal:0,2|min:0',
            'fecha_desembolso'   => 'required|date',
            'numero_cuotas'      => 'required|numeric|min:1',
            'tea'                => 'required|numeric|min:1',
            'tcea'               => 'required|numeric|min:1',
            'desgravamen'        => 'nullable|boolean',
            'desgravamen_monto'  => 'required_if:desgravamen,true|decimal:0,2|min:0',
            'mensual_cuota'      => 'required|decimal:0,2|min:0',
            'dia_pago'           => 'required|string|max:100',

            'archivos'        => 'nullable|array',
            'archivos.*'      => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $cuenta = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();
        if (!$cuenta) return response()->json(['message' => 'La cuenta no existe.'], 404);
        if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta esta desactivada.'], 409);

        $prestamo_personal = $cuenta->prestamosPersonales()->create([
            'entidad'            => $request->entidad,
            'monto'              => $request->monto,
            'interes_mora_otros' => $request->interes_mora_otros,
            'fecha_desembolso'   => $request->fecha_desembolso,
            'numero_cuotas'      => $request->numero_cuotas,
            'tea'                => $request->tea,
            'tcea'               => $request->tcea,
            'desgravamen'        => $request->desgravamen ?? false,
            'desgravamen_monto'  => $request->desgravamen_monto || 0.00,
            'mensual_cuota'      => $request->mensual_cuota,
            'dia_pago'           => $request->dia_pago,
        ]);

        // Incrementamos el monto del pago a la cuenta
        $cuenta->increment('monto', $request->monto);

        // Guardar imagenes
        foreach ($request->archivos ?: [] as $archivo) {
            $path = UtilFile::guardar('prestamosPersonales', $archivo);
            $prestamo_personal->imagenes()->create(['img_path' => $path]);
        }

        return response()->json(['message' => 'Prestamo personal registrado con éxito.'], 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cuenta_id'          => 'required|numeric|min:1',

            'entidad'            => 'required|string|max:100',
            'monto'              => 'required|decimal:0,2|min:0',
            'interes_mora_otros' => 'required|decimal:0,2|min:0',
            'fecha_desembolso'   => 'required|date',
            'numero_cuotas'      => 'required|numeric|min:1',
            'tea'                => 'required|numeric|min:1',
            'tcea'               => 'required|numeric|min:1',
            'desgravamen'        => 'nullable|boolean',
            'desgravamen_monto'  => 'required_if:desgravamen,true|decimal:0,2|min:0',
            'mensual_cuota'      => 'required|decimal:0,2|min:0',
            'dia_pago'           => 'required|string|max:100',

            'archivos'           => 'nullable|array',
            'archivos.*'         => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
            'archivos_delete'    => 'nullable|array',
            'archivos_delete.*'  => 'numeric',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $prestamoPersonal = PrestamoPersonal::where('id', $id)
            ->whereHas('cuenta.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })->first();

        if (!$prestamoPersonal) return response()->json(['message' => 'El prestamo personal no existe.'], 404);
        if ($prestamoPersonal->estado != 'en_curso') return response(['message' => 'No se puede actualizar el prestamo personal por que el estado esta ' . $prestamoPersonal->estado . '.'], 409);
        
        $newCuenta = null;
        
        if ($request->cuenta_id != $prestamoPersonal->cuenta_id) {
            $newCuenta = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();
            if (!$newCuenta) return response()->json(['message' => 'La cuenta no existe.'], 404);
            if ($newCuenta->activo == 0) return response()->json(['message' => 'La cuenta esta desactivada.'], 409);
        }

        try {
            DB::transaction(function () use ($request, $user, $prestamoPersonal, $newCuenta) {
                $prestamoPersonal->update([
                    'entidad'            => $request->entidad,
                    'monto'              => $request->monto,
                    'interes_mora_otros' => $request->interes_mora_otros,
                    'fecha_desembolso'   => $request->fecha_desembolso,
                    'numero_cuotas'      => $request->numero_cuotas,
                    'tea'                => $request->tea,
                    'tcea'               => $request->tcea,
                    'desgravamen'        => $request->desgravamen ?? false,
                    'desgravamen_monto'  => $request->desgravamen_monto ?? 0.00,
                    'mensual_cuota'      => $request->mensual_cuota,
                    'dia_pago'           => $request->dia_pago,
                ]);

                $prevCuenta = $user->cuentas()->where('cuentas.id', $prestamoPersonal->cuenta_id)->first();
                if ($prevCuenta) $prevCuenta->decrement('monto', $prestamoPersonal->monto);

                if ($newCuenta) $newCuenta->increment('monto', $request->monto);
                else if ($prevCuenta) $prevCuenta->increment('monto', $request->monto);

                // Guardar imagenes
                foreach ($request->archivos ?: [] as $archivo) {
                    $path = UtilFile::guardar('prestamosPersonales', $archivo);
                    $prestamoPersonal->imagenes()->create(['img_path' => $path]);
                }

                // Eliminar imagenes
                foreach ($request->archivos_delete ?: [] as $delete_img) {
                    $prestamoPersonal_img = $prestamoPersonal->imagenes->firstWhere('id', $delete_img);

                    if ($prestamoPersonal_img) {
                        UtilFile::eliminar($prestamoPersonal_img->img_path);
                        $prestamoPersonal_img->delete();
                    }
                }
            });
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], $e->getCode() ?: 400); // 👈 usa el código que venía en la excepción o 400 por defecto
        }

        return response()->json(['message' => 'Prestamo personal registrado con éxito.'], 201);
    }
    
    public function getAll()
    {
        $user = JWTAuth::user();

        $gastos = PrestamoPersonal::whereHas('cuenta.users', function ($q) use ($user) {
            $q->where('users.id', $user->id)
                ->where('usuario_cuentas.owner', true);
        })->orderBy('created_at', 'desc')->get()->map(function ($q) {
            return [
                'id' => $q->id,
                'entidad' => $q->entidad,
                'monto' => $q->monto,
                'interes_mora_otros' => $q->interes_mora_otros,
                'fecha_desembolso' => $q->fecha_desembolso,
                'numero_cuotas' => $q->numero_cuotas,
                'tea' => $q->tea,
                'tcea' => $q->tcea,
                'desgravamen' => $q->desgravamen == 1 ? true : false,
                'desgravamen_monto' => $q->desgravamen_monto,
                'mensual_cuota' => $q->mensual_cuota,
                'dia_pago' => $q->dia_pago,
                'estado' => $q->estado,
                "cuenta" => [
                    'id' => $q->cuenta->id,
                    'tipo_cuenta' => $q->cuenta->tipo_cuenta,
                    'entidad_financiera' => $q->cuenta->entidad_financiera,
                    'etiqueta' => $q->cuenta->etiqueta,
                    'moneda' => $q->cuenta->moneda
                ],
                'pagos' => $q->PPPagos()->orderBy('created_at', 'desc')->get()->map(function ($pago) {
                    return [
                        'cuenta_id' => $pago->cuenta_id,
                        'pago_negociado' => $pago->pago_negociado == 1 ? true : false,
                        'fecha_pago' => $pago->fecha_pago,
                        'monto' => $pago->monto,
                        'numero_cuenta' => $pago->numero_cuenta,
                        'comision_extras' => $pago->comision_extras,
                        "archivos" => $pago->imagenes->map(function ($img) {
                            return [
                                "id" => $img->id,
                                "img_path" => $img->img_path
                            ];
                        })
                    ];
                }),
                "archivos" => $q->imagenes->map(function ($img) {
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

    public function getById($id)
    {
        $user = JWTAuth::user();

        $prestamoPersonal = PrestamoPersonal::where('id', $id)
            ->whereHas('cuenta.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })->first();

        if (!$prestamoPersonal) {
            return response()->json(['message' => 'El prestamo personal no existe.'], 404);
        }

        $mapped = [
            'id' => $prestamoPersonal->id,
            'entidad' => $prestamoPersonal->entidad,
            'monto' => $prestamoPersonal->monto,
            'interes_mora_otros' => $prestamoPersonal->interes_mora_otros,
            'fecha_desembolso' => $prestamoPersonal->fecha_desembolso,
            'numero_cuotas' => $prestamoPersonal->numero_cuotas,
            'tea' => $prestamoPersonal->tea,
            'tcea' => $prestamoPersonal->tcea,
            'desgravamen' => $prestamoPersonal->desgravamen == 1 ? true : false,
            'desgravamen_monto' => $prestamoPersonal->desgravamen_monto,
            'mensual_cuota' => $prestamoPersonal->mensual_cuota,
            'dia_pago' => $prestamoPersonal->dia_pago,
            'estado' => $prestamoPersonal->estado,
            "cuenta" => [
                'id' => $prestamoPersonal->cuenta->id,
                'tipo_cuenta' => $prestamoPersonal->cuenta->tipo_cuenta,
                'entidad_financiera' => $prestamoPersonal->cuenta->entidad_financiera,
                'etiqueta' => $prestamoPersonal->cuenta->etiqueta,
                'moneda' => $prestamoPersonal->cuenta->moneda
            ],
            'pagos' => $prestamoPersonal->PPPagos()->orderBy('created_at', 'desc')->get()->map(function ($pago) {
                return [
                    'id' => $pago->id,
                    'pago_negociado' => $pago->pago_negociado == 1 ? true : false,
                    'fecha_pago' => $pago->fecha_pago,
                    'monto' => $pago->monto,
                    'numero_cuenta' => $pago->numero_cuenta,
                    'comision_extras' => $pago->comision_extras,
                    "cuenta" => [
                        'id' => $pago->cuenta->id,
                        'tipo_cuenta' => $pago->cuenta->tipo_cuenta,
                        'entidad_financiera' => $pago->cuenta->entidad_financiera,
                        'etiqueta' => $pago->cuenta->etiqueta,
                        'moneda' => $pago->cuenta->moneda
                    ],
                    "archivos" => $pago->imagenes->map(function ($img) {
                        return [
                            "id" => $img->id,
                            "img_path" => $img->img_path
                        ];
                    })
                ];
            }),
            "archivos" => $prestamoPersonal->imagenes->map(function ($img) {
                return [
                    "id" => $img->id,
                    "img_path" => $img->img_path
                ];
            })
        ];

        return response()->json($mapped, 200);
    }
}
