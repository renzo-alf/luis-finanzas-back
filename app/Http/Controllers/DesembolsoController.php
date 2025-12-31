<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Desembolso;
use App\Utils\DecimalUtil;
use App\Utils\UtilFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class DesembolsoController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cuentas'                => 'required|array|min:1',
            'cuentas.*.id'           => 'required|numeric|distinct',
            'cuentas.*.monto'        => 'required|decimal:0,2|min:0',

            'tipo'                   => 'required|string|in:prestamo,inversion',
            'nombre_persona_entidad' => 'required|string|max:255',
            'telefono'               => 'required|string|max:100',
            'categoria'              => 'required_if:tipo,inversion|string|max:255',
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
            return response()->json(['message' => 'El monto ' . ($request->tipo == 'prestamo' ? 'del prestamo' : 'de la inversión') . ' no coincide con el monto total de las cuentas.'], 409);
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

            $cuentasUsar[] = ['cuenta' => $cuenta, 'desembolsar' => $cuentaRequest['monto']];
        }

        $desembolso = Desembolso::create([
            'tipo'                   => $request->tipo,
            'nombre_persona_entidad' => $request->nombre_persona_entidad,
            'telefono'               => $request->telefono,
            'categoria'              => $request->categoria ?? null,
            'monto'                  => $request->monto,
            'fecha_inicio'           => $request->fecha_inicio,
            'fecha_fin'              => $request->fecha_fin,
            'detalle'                => $request->detalle ?? null,
        ]);

        foreach ($cuentasUsar as $cuentaUsar) {
            $cuentaUsar['cuenta']->decrement('monto',  $cuentaUsar['desembolsar']);
            $desembolso->cuentas()->attach($cuentaUsar['cuenta']->id, ['monto' => $cuentaUsar['desembolsar']]);
        }

        foreach ($request->archivos ?? [] as $archivo) {
            $path = UtilFile::guardar('desembolsos', $archivo);
            $desembolso->desembolsoImagenes()->create(['img_path' => $path]);
        }

        return response()->json(['message' => 'Desembolso creado con éxito.'], 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cuentas'                => 'required|array|min:1',
            'cuentas.*.id'           => 'required|numeric|distinct',
            'cuentas.*.monto'        => 'required|decimal:0,2|min:0',

            'tipo'                   => 'required|in:prestamo,inversion',
            'nombre_persona_entidad' => 'required|string|max:255',
            'telefono'               => 'required|string|max:100',
            'categoria'              => 'required_if:tipo,inversion|string|max:255',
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

        $desembolso = Desembolso::where('id', $id)
            ->whereHas('cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        if (!$desembolso) return response()->json(['message' => 'El desembolso no existe.'], 404);
        if ($desembolso->estado != 'en_curso') return response(['message' => 'El desembolso ya no se puede editar por que esta ' . $desembolso->estado . '.'], 409);

        try {
            DB::transaction(function () use ($request, $user, $desembolso) {
                $desembolso->desembolsoCuentas()->get()->each(function ($cuentaDesembolso) {
                    $cuentaDesembolso->cuenta->increment('monto', $cuentaDesembolso->monto);
                    $cuentaDesembolso->delete();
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

                // Actualizar desembolso
                $desembolso->update([
                    'tipo'                   => $request->tipo,
                    'nombre_persona_entidad' => $request->nombre_persona_entidad,
                    'telefono'               => $request->telefono,
                    'categoria'              => $request->categoria ?? null,
                    'monto'                  => $request->monto,
                    'fecha_inicio'           => $request->fecha_inicio,
                    'fecha_fin'              => $request->fecha_fin,
                    'detalle'                => $request->detalle ?? null,
                ]);

                // Agregamos las cuentas que se usaran
                foreach ($cuentasUsar as $cuentaUsar) {
                    $cuentaUsar['cuenta']->decrement('monto', $cuentaUsar['monto']);
                    $desembolso->cuentas()->attach($cuentaUsar['cuenta']->id, ['monto' => $cuentaUsar['monto']]);
                }

                // Guardar imagenes
                foreach ($request->archivos ?: [] as $archivo) {
                    $path = UtilFile::guardar('desembolsos', $archivo);
                    $desembolso->desembolsoImagenes()->create(['img_path' => $path]);
                }

                // Eliminar imagenes
                foreach ($request->archivos_delete ?: [] as $delete_img) {
                    $desembolso_img = $desembolso->desembolsoImagenes->firstWhere('id', $delete_img);

                    if ($desembolso_img) {
                        UtilFile::eliminar($desembolso_img->img_path);
                        $desembolso_img->delete();
                    }
                }
            });
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
        }

        return response()->json(['message' => 'Desembolso actualizado con éxito.'], 200);
    }

    public function changeState($id)
    {
        $user = JWTAuth::user();

        $desembolso = Desembolso::where('id', $id)
            ->whereHas('cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        if (!$desembolso) return response()->json(['message' => 'El desembolso no existe.'], 404);
        if ($desembolso->estado != 'en_curso') return response(['message' => 'El estado del desembolso ya no se puede editar por que esta ' . $desembolso->estado . '.'], 409);

        $estado = $desembolso->monto > $desembolso->pagos->sum('monto') ? "perdido" : "completo";
        $desembolso->update(['estado' => $estado]);

        return response()->json(['message' => "El desembolso se cambio de estado correctamente."], 200);
    }

    public function getAll(Request $request)
    {
        $user = JWTAuth::user();

        $desembolsos = Desembolso::whereHas('cuentas.users', function ($q) use ($user) {
            $q->where('users.id', $user->id)
                ->where('usuario_cuentas.owner', true);
        })
            ->when($request->filled('tipo'), function ($query) use ($request) {
                $query->where('tipo', $request->tipo); // prestamo o inversion
            })
            ->orderBy('created_at', 'desc')->get()->map(function ($q) {
                return [
                    "id" => $q->id,
                    "tipo" => $q->tipo,
                    "nombre_persona_entidad" => $q->nombre_persona_entidad,
                    "telefono" => $q->telefono,
                    "categoria" => $q->categoria,
                    "monto" => $q->monto,
                    "fecha_inicio" => $q->fecha_inicio,
                    "fecha_fin" => $q->fecha_fin,
                    "estado" => $q->estado,
                    "detalle" => $q->detalle,
                    "cuentas" => $q->desembolsoCuentas->map(function ($desembolsoCuenta) {
                        return [
                            'id' => $desembolsoCuenta->cuenta->id,
                            'tipo_cuenta' => $desembolsoCuenta->cuenta->tipo_cuenta,
                            'entidad_financiera' => $desembolsoCuenta->cuenta->entidad_financiera,
                            'etiqueta' => $desembolsoCuenta->cuenta->etiqueta,
                            'moneda' => $desembolsoCuenta->cuenta->moneda,
                            'detalle' => [
                                "id" => $desembolsoCuenta->id,
                                "monto" => $desembolsoCuenta->monto
                            ]
                        ];
                    }),
                    "pagos" => $q->pagos->map(function ($pago) {
                        return [
                            "id" => $pago->id,
                            "cuenta_id" => $pago->cuenta_id,
                            "monto" => $pago->monto,
                            "fecha_pago" => $pago->fecha_pago,
                            "descripcion" => $pago->descripcion,
                            "archivos" => $pago->imagenes->map(function ($img) {
                                return [
                                    "id" => $img->id,
                                    "img_path" => $img->img_path
                                ];
                            })
                        ];
                    }),
                    "archivos" => $q->desembolsoImagenes->map(function ($img) {
                        return [
                            "id" => $img->id,
                            "img_path" => $img->img_path
                        ];
                    })
                ];
            });

        return response()->json([
            'message' => 'Lista de desembolsos obtenida con éxito.',
            'lista' => $desembolsos
        ], 200);
    }

    public function getById(Request $request, $id)
    {
        $user = JWTAuth::user();

        $desembolso = Desembolso::where('id', $id)
            ->whereHas('cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id)
                    ->where('usuario_cuentas.owner', true);
            })
            ->when($request->filled('tipo'), function ($query) use ($request) {
                $query->where('tipo', $request->tipo); // prestamo o inversion
            })
            ->first();
        if (!$desembolso) {
            return response()->json(['message' => 'El desembolso no existe.'], 404);
        }

        $mapped = [
            "id" => $desembolso->id,
            "tipo" => $desembolso->tipo,
            "nombre_persona_entidad" => $desembolso->nombre_persona_entidad,
            "telefono" => $desembolso->telefono,
            "categoria" => $desembolso->categoria,
            "monto" => $desembolso->monto,
            "fecha_inicio" => $desembolso->fecha_inicio,
            "fecha_fin" => $desembolso->fecha_fin,
            "estado" => $desembolso->estado,
            "detalle" => $desembolso->detalle,
            "cuentas" => $desembolso->desembolsoCuentas->map(function ($desembolsoCuenta) {
                return [
                    'id' => $desembolsoCuenta->cuenta->id,
                    'tipo_cuenta' => $desembolsoCuenta->cuenta->tipo_cuenta,
                    'entidad_financiera' => $desembolsoCuenta->cuenta->entidad_financiera,
                    'etiqueta' => $desembolsoCuenta->cuenta->etiqueta,
                    'moneda' => $desembolsoCuenta->cuenta->moneda,
                    'detalle' => [
                        "id" => $desembolsoCuenta->id,
                        "monto" => $desembolsoCuenta->monto,
                    ]
                ];
            }),
            "pagos" => $desembolso->pagos()->orderBy('created_at', 'desc')->get()->map(function ($pago) {
                return [
                    "id" => $pago->id,
                    "cuenta_id" => $pago->cuenta_id,
                    "monto" => $pago->monto,
                    "fecha_pago" => $pago->fecha_pago,
                    "descripcion" => $pago->descripcion,
                    "archivos" => $pago->imagenes->map(function ($img) {
                        return [
                            "id" => $img->id,
                            "img_path" => $img->img_path
                        ];
                    })
                ];
            }),
            "archivos" => $desembolso->desembolsoImagenes->map(function ($img) {
                return [
                    "id" => $img->id,
                    "img_path" => $img->img_path
                ];
            })
        ];

        return response()->json($mapped, 200);
    }
}
