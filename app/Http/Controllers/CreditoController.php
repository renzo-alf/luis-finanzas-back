<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class CreditoController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'entidad'      => 'required|string|max:100',
            'moneda'       => 'required|string|in:soles,dolares',
            'monto'        => 'required|decimal:0,2|min:0',
            'categoria'    => 'required|string|max:255',
            'fecha_cierre' => 'required|date',
            'fecha_pago'   => 'required|date',
            'tea'          => 'required|numeric|min:1',
            'tcea'         => 'required|numeric|min:1'
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $credito = $user->creditos()->create([
            'entidad'      => $request->entidad,
            'moneda'       => $request->moneda,
            'monto'        => $request->monto,
            'categoria'    => $request->categoria,
            'fecha_cierre' => $request->fecha_cierre,
            'fecha_pago'   => $request->fecha_pago,
            'tea'          => $request->tea,
            'tcea'         => $request->tcea
        ]);

        return response()->json(['message' => 'Credito registrado con éxito.'], 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'entidad'      => 'required|string|max:100',
            'monto'        => 'required|decimal:0,2|min:0',
            'categoria'    => 'required|string|max:255',
            'fecha_cierre' => 'required|date',
            'fecha_pago'   => 'required|date',
            'tea'          => 'required|numeric|min:1',
            'tcea'         => 'required|numeric|min:1'
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $credito = $user->creditos()->where('id', $id)->first();

        if (!$credito) return response()->json(['message' => 'El credito no existe.'], 404);
        if ($credito->estado != 'en_curso') return response(['message' => 'No se puede actualizar el credito por que esta ' . $credito->estado . '.'], 409);

        $credito->update([
            'entidad'      => $request->entidad,
            'monto'        => $request->monto,
            'categoria'    => $request->categoria,
            'fecha_cierre' => $request->fecha_cierre,
            'fecha_pago'   => $request->fecha_pago,
            'tea'          => $request->tea,
            'tcea'         => $request->tcea
        ]);

        return response()->json(['message' => 'Credito registrado con éxito.'], 201);
    }
    
    public function getAll()
    {
        $user = JWTAuth::user();

        $creditos = $user->creditos()->orderBy('created_at', 'desc')->get()->map(function ($q) {
            return [
                'id' => $q->id,
                'entidad' => $q->entidad,
                'moneda' => $q->moneda,
                'monto' => $q->monto,
                'categoria' => $q->categoria,
                'fecha_cierre' => $q->fecha_cierre,
                'fecha_pago' => $q->fecha_pago,
                'tea' => $q->tea,
                'tcea' => $q->tcea,
                'estado' => $q->estado,
                'pagos' => $q->pagos()->orderBy('created_at', 'desc')->get()->map(function ($pago) {
                    return [
                        'fecha_pago' => $pago->fecha_pago,
                        'monto' => $pago->monto,
                        'descripcion' => $pago->descripcion,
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
            ];
        });

        return response()->json([
            'message' => 'Lista de creditos obtenida con éxito.',
            'lista' => $creditos
        ], 200);
    }

    public function getById($id)
    {
        $user = JWTAuth::user();

        $credito = $user->creditos()->where('id', $id)->first();

        if (!$credito) {
            return response()->json(['message' => 'El credito no existe.'], 404);
        }

        $mapped = [
            'id' => $credito->id,
            'entidad' => $credito->entidad,
            'moneda' => $credito->moneda,
            'monto' => $credito->monto,
            'categoria' => $credito->categoria,
            'fecha_cierre' => $credito->fecha_cierre,
            'fecha_pago' => $credito->fecha_pago,
            'tea' => $credito->tea,
            'tcea' => $credito->tcea,
            'estado' => $credito->estado,
            'pagos' => $credito->pagos()->orderBy('created_at', 'desc')->get()->map(function ($pago) {
                return [
                    'id' => $pago->id,
                    'fecha_pago' => $pago->fecha_pago,
                    'monto' => $pago->monto,
                    'descripcion' => $pago->descripcion,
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
        ];

        return response()->json($mapped, 200);
    }
}
