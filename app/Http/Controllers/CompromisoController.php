<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Compromiso;
use App\Utils\DecimalUtil;
use App\Utils\UtilFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class CompromisoController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cuentas'                => 'required|array|min:1',
            'cuentas.*.id'           => 'required|numeric|distinct',
            'cuentas.*.monto'        => 'required|decimal:0,2|min:0',

            'nombre_persona_entidad' => 'required|string|max:255',
            'telefono'               => 'required|string|max:100',
            'monto'                  => 'required|decimal:0,2|min:0',
            'fecha_inicio'           => 'required|date',
            'fecha_fin'              => 'required|date|after_or_equal:fecha_inicio',
            'detalle'                => 'nullable|string',

            'archivos'               => 'nullable|array',
            'archivos.*'             => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($request->cuentas, 'monto')), $request->monto)) {
            return response()->json(['message' => 'El monto del comprimiso no coincide con el monto total de las cuentas.'], 409);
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

            $cuentasUsar[] = ['cuenta' => $cuenta, 'aumentar' => $cuentaRequest['monto']];
        }

        $compromiso = Compromiso::create([
            'nombre_persona_entidad' => $request->nombre_persona_entidad,
            'telefono'               => $request->telefono,
            'monto'                  => $request->monto,
            'fecha_inicio'           => $request->fecha_inicio,
            'fecha_fin'              => $request->fecha_fin,
            'detalle'                => $request->detalle ?? null,
        ]);

        foreach ($cuentasUsar as $cuentaUsar) {
            $cuentaUsar['cuenta']->increment('monto',  $cuentaUsar['aumentar']);
            $compromiso->cuentas()->attach($cuentaUsar['cuenta']->id, ['monto' => $cuentaUsar['aumentar']]);
        }

        foreach ($request->archivos ?? [] as $archivo) {
            $path = UtilFile::guardar('compromisos', $archivo);
            $compromiso->imagenes()->create(['img_path' => $path]);
        }

        return response()->json(['message' => 'Compromiso creado con éxito.'], 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cuentas'                => 'required|array|min:1',
            'cuentas.*.id'           => 'required|numeric|distinct',
            'cuentas.*.monto'        => 'required|decimal:0,2|min:0',

            'nombre_persona_entidad' => 'required|string|max:255',
            'telefono'               => 'required|string|max:100',
            'monto'                  => 'required|decimal:0,2|min:0',
            'fecha_inicio'           => 'required|date',
            'fecha_fin'              => 'required|date|after_or_equal:fecha_inicio',
            'detalle'                => 'nullable|string',

            'archivos'               => 'nullable|array',
            'archivos.*'             => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
            'archivos_delete'        => 'nullable|array',
            'archivos_delete.*'      => 'numeric',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        if (array_sum(array_column($request->cuentas, 'monto')) != $request->monto) {
            return response()->json(['message' => 'El monto ' . ($request->tipo == 'prestamo' ? 'del prestamo' : 'de la inversión') . ' no coincide con el monto total de las cuentas.'], 409);
        }

        $user = JWTAuth::user();

        $compromiso = Compromiso::where('id', $id)
            ->whereHas('cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        if (!$compromiso) return response()->json(['message' => 'El compromiso no existe.'], 404);
        if ($compromiso->estado != 'en_curso') return response(['message' => 'El compromiso ya no se puede editar por que esta ' . $compromiso->estado . '.'], 409);

        try {
            DB::transaction(function () use ($request, $user, $compromiso) {
                $compromiso->compromisoCuentas()->get()->each(function ($cuentaCompromiso) {
                    $cuentaCompromiso->cuenta->decrement('monto', $cuentaCompromiso->monto);
                    $cuentaCompromiso->delete();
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

                    $cuentasUsar[] = ['cuenta' => $cuenta, 'aumento' => $cuentaRequest['monto']];
                }

                // Actualizar compromiso
                $compromiso->update([
                    'nombre_persona_entidad' => $request->nombre_persona_entidad,
                    'telefono'               => $request->telefono,
                    'monto'                  => $request->monto,
                    'fecha_inicio'           => $request->fecha_inicio,
                    'fecha_fin'              => $request->fecha_fin,
                    'detalle'                => $request->detalle ?? null,
                ]);

                // Agregamos las cuentas que se usaran
                foreach ($cuentasUsar as $cuentaUsar) {
                    $cuentaUsar['cuenta']->increment('monto', $cuentaUsar['aumento']);
                    $compromiso->cuentas()->attach($cuentaUsar['cuenta']->id, ['monto' => $cuentaUsar['aumento']]);
                }

                // Guardar imagenes
                foreach ($request->archivos ?: [] as $archivo) {
                    $path = UtilFile::guardar('compromisos', $archivo);
                    $compromiso->imagenes()->create(['img_path' => $path]);
                }

                // Eliminar imagenes
                foreach ($request->archivos_delete ?: [] as $delete_img) {
                    $compromiso_img = $compromiso->imagenes->firstWhere('id', $delete_img);

                    if ($compromiso_img) {
                        UtilFile::eliminar($compromiso_img->img_path);
                        $compromiso_img->delete();
                    }
                }
            });
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
        }

        return response()->json(['message' => 'Compromiso actualizado con éxito.'], 200);
    }

    public function changeState($id)
    {
        $user = JWTAuth::user();

        $compromiso = Compromiso::where('id', $id)
            ->whereHas('cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        if (!$compromiso) return response()->json(['message' => 'El compromiso no existe.'], 404);
        if ($compromiso->estado != 'en_curso') return response(['message' => 'El estado del compromiso ya no se puede editar por que esta ' . $compromiso->estado . '.'], 409);

        $estado = $compromiso->monto > $compromiso->cumplidos->sum('monto') ? "perdido" : "completo";
        $compromiso->update(['estado' => $estado]); 

        return response()->json(['message' => "El compromiso se cambio de estado correctamente."], 200);
    }

    public function getAll(Request $request)
    {
        $user = JWTAuth::user();

        $compromisos = Compromiso::whereHas('cuentas.users', function ($q) use ($user) {
            $q->where('users.id', $user->id)
                ->where('usuario_cuentas.owner', true);
        })->orderBy('created_at', 'desc')->get()->map(function ($q) {
                return [
                    "id" => $q->id,
                    "nombre_persona_entidad" => $q->nombre_persona_entidad,
                    "telefono" => $q->telefono, 
                    "monto" => $q->monto,
                    "fecha_inicio" => $q->fecha_inicio,
                    "fecha_fin" => $q->fecha_fin,
                    "estado" => $q->estado,
                    "detalle" => $q->detalle,
                    "cuentas" => $q->compromisoCuentas->map(function ($compromisoCuenta) {
                        return [
                            'id' => $compromisoCuenta->cuenta->id,
                            'tipo_cuenta' => $compromisoCuenta->cuenta->tipo_cuenta,
                            'entidad_financiera' => $compromisoCuenta->cuenta->entidad_financiera,
                            'etiqueta' => $compromisoCuenta->cuenta->etiqueta,
                            'moneda' => $compromisoCuenta->cuenta->moneda,
                            'detalle' => [
                                "id" => $compromisoCuenta->id,
                                "monto" => $compromisoCuenta->monto
                            ]
                        ];
                    }),
                    "cumplidos" => $q->cumplidos->map(function ($cumplido) {
                        return [
                            "id" => $cumplido->id,
                            "cuenta_id" => $cumplido->cuenta_id,
                            "monto" => $cumplido->monto,
                            "fecha_cumplido" => $cumplido->fecha_cumplido,
                            "descripcion" => $cumplido->descripcion,
                            "archivos" => $cumplido->imagenes->map(function ($img) {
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
            'message' => 'Lista de compromisos obtenida con éxito.',
            'lista' => $compromisos
        ], 200);
    }

    public function getById(Request $request, $id)
    {
        $user = JWTAuth::user();

        $compromiso = Compromiso::where('id', $id)
            ->whereHas('cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id)
                    ->where('usuario_cuentas.owner', true);
            })->first();
        if (!$compromiso) {
            return response()->json(['message' => 'El compromiso no existe.'], 404);
        }

        $mapped = [
            "id" => $compromiso->id,
            "nombre_persona_entidad" => $compromiso->nombre_persona_entidad,
            "telefono" => $compromiso->telefono,
            "monto" => $compromiso->monto,
            "fecha_inicio" => $compromiso->fecha_inicio,
            "fecha_fin" => $compromiso->fecha_fin,
            "estado" => $compromiso->estado,
            "detalle" => $compromiso->detalle,
            "cuentas" => $compromiso->compromisoCuentas->map(function ($compromisoCuenta) {
                return [
                    'id' => $compromisoCuenta->cuenta->id,
                    'tipo_cuenta' => $compromisoCuenta->cuenta->tipo_cuenta,
                    'entidad_financiera' => $compromisoCuenta->cuenta->entidad_financiera,
                    'etiqueta' => $compromisoCuenta->cuenta->etiqueta,
                    'moneda' => $compromisoCuenta->cuenta->moneda,
                    'detalle' => [
                        "id" => $compromisoCuenta->id,
                        "monto" => $compromisoCuenta->monto,
                    ]
                ];
            }),
            "cumplidos" => $compromiso->cumplidos()->orderBy('created_at', 'desc')->get()->map(function ($cumplido) {
                return [
                    "id" => $cumplido->id,
                    "cuenta_id" => $cumplido->cuenta_id,
                    "monto" => $cumplido->monto,
                    "fecha_cumplido" => $cumplido->fecha_cumplido,
                    "descripcion" => $cumplido->descripcion,
                    "archivos" => $cumplido->imagenes->map(function ($img) {
                        return [
                            "id" => $img->id,
                            "img_path" => $img->img_path
                        ];
                    })
                ];
            }),
            "archivos" => $compromiso->imagenes->map(function ($img) {
                return [
                    "id" => $img->id,
                    "img_path" => $img->img_path
                ];
            })
        ];

        return response()->json($mapped, 200);
    }
}
