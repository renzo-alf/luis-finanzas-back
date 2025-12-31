<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Ahorro;
use App\Utils\DecimalUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class AhorroController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'categoria'          => 'required|string',
            'moneda'             => 'required|in:soles,dolares',
            'meta_monto'         => 'required|decimal:0,2|min:0.01',
            'fecha_fin'          => 'required|date|after:now',
            'descripcion'        => 'required|string',

            'monto_inicial'      => 'nullable|numeric|min:0.01',
            'cuentas'            => 'required_if:monto_inicial,>,0|array|min:1',
            'cuentas.*cuenta_id' => 'required_if:monto_inicial,>,0|numeric|distinct',
            'cuentas.*monto'     => 'required_if:monto_inicial,>,0|decimal:0,2|min:0.01'
        ], [
            'fecha_fin.after' => 'La fecha final del ahorro debe ser una posterior a la fecha actual.',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $cuentasUsar = [];
        if ($request->monto_inicial) {
            if ($request->monto_inicial > $request->meta_monto) return response()->json(['message' => 'El monto inicial no puede ser mayor al monto de la meta.'], 409);

            if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($request->cuentas, 'monto')), $request->monto_inicial)) {
                return response()->json(['message' => 'El monto inicial no coincide con el monto total de las cuentas.'], 409);
            }

            foreach ($request->cuentas as $cuentaRequest) {
                $cuenta = $user->cuentas()->where('cuentas.id', $cuentaRequest['cuenta_id'])->first();

                if (!$cuenta) return response()->json(['message' => 'La cuenta con el id ' . $cuentaRequest['cuenta_id'] . ' no existe.'], 404);
                if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta con el id' . $cuentaRequest['cuenta_id'] . ' esta desactivada.'], 409);
                if ($cuenta->monto < $cuentaRequest['monto']) return response()->json(['message' => 'La cuenta con el id ' . $cuentaRequest['cuenta_id'] . ' no tiene saldo suficiente.'], 409);
                if ($cuenta->moneda != $request->moneda) return response()->json(['message' => 'La cuenta debe ser de la misma moneda.'], 409);

                $cuentasUsar[] = ['cuenta' => $cuenta, 'abonar' => $cuentaRequest['monto']];
            }
        }

        $ahorro = $user->ahorros()->create([
            'categoria' => $request->categoria,
            'moneda' => $request->moneda,
            'meta_monto' => $request->meta_monto,
            'fecha_fin' => $request->fecha_fin,
            'descripcion' => $request->descripcion
        ]);

        foreach ($cuentasUsar as $cuentaUsar) {
            $cuentaUsar['cuenta']->decrement('monto',  $cuentaUsar['abonar']);
            $ahorro->abonos()->create([
                'cuenta_id' => $cuentaUsar['cuenta']->id,
                'monto' => $cuentaUsar['abonar'],

                'fecha_abono' => now(),
                'descripcion' => "Prestamo inicial"
            ]);
        }

        return response()->json(['message' => 'Ahorro creada con éxito.'], 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'categoria'          => 'required|string',
            'meta_monto'         => 'required|decimal:0,2|min:0.01',
            'fecha_fin'          => 'required|date|after:now',
            'descripcion'        => 'required|string'
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $ahorro = $user->ahorros->where('id', $id)->first();
        if (!$ahorro) return response()->json(['message' => 'El ahorro no existe.'], 404);

        $ahorro->update([
            'categoria' => $request->categoria,
            'meta_monto' => $request->meta_monto,
            'fecha_fin' => $request->fecha_fin,
            'descripcion' => $request->descripcion ?? null,
        ]);

        return response()->json(['message' => 'Ahorro actualizada con éxito.'], 200);
    }

    public function changeState($id)
    {
        $user = JWTAuth::user();

        $ahorro = $user->ahorros->where('id', $id)->first();
        if (!$ahorro) return response()->json(['message' => 'El ahorro no existe.'], 404);
        if ($ahorro->estado != 'en_curso') return response(['message' => 'El estado del ahorro ya no se puede editar por que esta ' . $ahorro->estado . '.'], 409);
        if ($ahorro->meta_monto > $ahorro->abonos->sum('monto')) return response(['message' => 'Aun no se ha llegado a la meta del monto del ahorro'], 409);

        $ahorro->update(['estado' => 'completo']);

        return response()->json(['message' => "El ahorro se completo correctamente."], 200);
    }

    public function retirarACuenta (Request $request) {
        $validator = Validator::make($request->all(), [
            'monto' => 'required|decimal:0,2|min:0.01',
            'cuenta_id' => 'required|numeric',
            'descripcion' => 'required|string',
        ]);
        
        $user = JWTAuth::user();

        
    }

    public function getAll()
    {
        $user = JWTAuth::user();

        $ahorros = $user->ahorros->map(function ($q) {
                return [
                    'id' => $q->id,
                    'categoria' => $q->categoria,
                    'moneda' => $q->moneda,
                    'meta_monto' => $q->meta_monto,
                    'fecha_fin' => $q->fecha_fin,
                    'estado' => $q->estado,
                    'descripcion' => $q->descripcion,
                    "abonos" => $q->abonos->map(function ($abono) {
                        return [
                            'id' => $abono->id,
                            'monto' => $abono->monto,
                            'fecha_abono' => $abono->fecha_abono,
                            'descripcion' => $abono->descripcion,
                            'cuenta' => [
                                'id' => $abono->cuenta->id,
                                'tipo_cuenta' => $abono->cuenta->tipo_cuenta,
                                'entidad_financiera' => $abono->cuenta->entidad_financiera,
                                'etiqueta' => $abono->cuenta->etiqueta,
                                'moneda' => $abono->cuenta->moneda,
                            ],
                            'archivos' => $abono->imagenes->map(function ($img) {
                                return [
                                    "id" => $img->id,
                                    "img_path" => $img->img_path
                                ];
                            })
                        ];
                    })
                ];
            });

        return response()->json([
            'message' => 'Lista de ahorros obtenida con éxito.',
            'lista' => $ahorros
        ], 200);
    }

    public function getById($id)
    {
        $user = JWTAuth::user();

        $ahorro = $user->ahorros->where('id', $id)->first();
        if ($ahorro) return response()->json(['message' => 'El ahorro no existe.'], 404);

        $mapped = [
            'id' => $ahorro->id,
            'categoria' => $ahorro->categoria,
            'moneda' => $ahorro->moneda,
            'meta_monto' => $ahorro->meta_monto,
            'fecha_fin' => $ahorro->fecha_fin,
            'estado' => $ahorro->estado,
            'descripcion' => $ahorro->descripcion,
            "abonos" => $ahorro->abonos->map(function ($abono) {
                return [
                    'id' => $abono->id,
                    'monto' => $abono->monto,
                    'fecha_abono' => $abono->fecha_abono,
                    'descripcion' => $abono->descripcion,
                    'cuenta' => [
                        'id' => $abono->cuenta->id,
                        'tipo_cuenta' => $abono->cuenta->tipo_cuenta,
                        'entidad_financiera' => $abono->cuenta->entidad_financiera,
                        'etiqueta' => $abono->cuenta->etiqueta,
                        'moneda' => $abono->cuenta->moneda,
                    ],
                    'archivos' => $abono->imagenes->map(function ($img) {
                        return [
                            "id" => $img->id,
                            "img_path" => $img->img_path
                        ];
                    })
                ];
            })
        ];
        
        return response()->json($mapped, 200);
    }
}
