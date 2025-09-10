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

        if (array_sum(array_column($request->cuentas, 'monto')) != $request->monto) {
            return response()->json(['message' => 'El monto ' . ($request->tipo == 'prestamo' ? 'del prestamo' : 'de la inversión') . ' no coincide con el monto total de las cuentas.']);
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
                return response()->json(['Todas las cuentas deben ser de la misma moneda.'], 409);
            }

            $cuentasUsar[] = ['cuenta' => $cuenta, 'desembolsar' => $cuentaRequest['monto']];
        }

        $desembolso = Desembolso::create([
            'tipo'                   => $request->tipo,
            'nombre_persona_entidad' => $request->nombre_persona_entidad,
            'telefono'               => $request->telefono,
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
            return response()->json(['message' => 'El monto ' . ($request->tipo == 'prestamo' ? 'del prestamo' : 'de la inversión') . ' no coincide con el monto total de las cuentas.']);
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

                    $cuentasUsar[] = ['cuenta' => $cuenta, 'desembolsar' => $cuentaRequest['monto']];
                }

                $desembolso->update([
                    'tipo'                   => $request->tipo,
                    'nombre_persona_entidad' => $request->nombre_persona_entidad,
                    'telefono'               => $request->telefono,
                    'monto'                  => $request->monto,
                    'fecha_inicio'           => $request->fecha_inicio,
                    'fecha_fin'              => $request->fecha_fin,
                    'detalle'                => $request->detalle ?? null,
                ]);

                foreach ($cuentasUsar as $cuentaUsar) {
                    $cuentaUsar['cuenta']->decrement('monto',  $cuentaUsar['desembolsar']);
                    $desembolso->cuentas()->attach($cuentaUsar['cuenta']->id, ['monto' => $cuentaUsar['desembolsar']]);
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

    public function changeState(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cuentas'         => 'required|array|min:1',
            'cuentas.*.id'    => 'required|numeric|distinct',
            'cuentas.*.monto' => 'required|decimal:0,2|min:0',

            'estado'          => 'required|string|in:completo,perdido',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $desembolso = Desembolso::where('id', $id)
            ->whereHas('cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        if (!$desembolso) return response()->json(['message' => 'El desembolso no existe.'], 404);
        if ($desembolso->estado != 'en_curso') return response(['message' => 'El desembolso ya no se puede editar por que esta ' . $desembolso->estado . '.'], 409);
        
        if (!DecimalUtil::iguales($desembolso->desembolsoPagos()->sum('monto'), DecimalUtil::sumarLista(array_column($request->cuentas, 'monto')))) {
            return response()->json(['message' => 'La suma de los montos de las cuentas no coinciden con la suma de los pagos.'], 409);
        }

        $faltantes = array_diff($desembolso->cuentas->map(fn ($q) => $q->id)->toArray(), array_column($request->cuentas, 'id'));
        if (!empty($faltantes)) {
            return response()->json([
                'message' => 'Faltan las cuentas con IDs: ' . implode(', ', $faltantes)
            ], 409);
        }

        try {
            DB::transaction(function () use ($request, $user, $desembolso) {
                $desembolso->update(['estado' => $request->estado]);

                foreach ($request->cuentas as $cuentaRequest) {
                    $desembolsoCuenta = $desembolso->desembolsoCuentas()->where('cuenta_id', $cuentaRequest['id'])->first();
                    $desembolsoCuenta->update(['monto_final' => $cuentaRequest['monto']]);
                    $desembolsoCuenta->cuenta->increment('monto', $desembolsoCuenta->monto);

                    $usuarioCuenta = $user->usuarioCuentas()->where('cuenta_id', $desembolsoCuenta->cuenta->id)->first();
                    
                    $diferencia = $cuentaRequest['monto'] - $desembolsoCuenta->monto;
                    if ($diferencia < 0) { // si la diferencia es un número negativo se toma como un gasto
                        $desembolsoCuenta->cuenta->decrement('monto', abs($diferencia));
                        $usuarioCuenta->gastos()->create([
                            'fecha_ingreso'  => now(),
                            'monto'          => abs($diferencia),
                            'categoria'      => $desembolso->tipo == "prestamo" ? "Prestamo" : "Inversión",
                            'costo_fijo'     => false,
                            'descripcion'    => 'Gasto que se hizo en ' . ($desembolso->tipo == "prestamo" ? "un prestamo." : "una inversión.")
                        ]);
                    } else if ($diferencia > 0) { // de lo contrario es un ingreso
                        $desembolsoCuenta->cuenta->increment('monto', $diferencia);
                        $usuarioCuenta->ingreso()->create([
                            'fecha_ingreso'  => now(),
                            'monto'          => $diferencia,
                            'categoria'      => $desembolso->tipo == "prestamo" ? "Prestamo" : "Inversión",
                            'descripcion'    => 'Ingreso que se genero en ' . ($desembolso->tipo == "prestamo" ? "un prestamo." : "una inversión.") 
                        ]);
                    }
                }
            });
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
        }

        return response()->json(['message' => "El desembolso se cambio de estado correctamente."], 200);
    }

    public function getAll()
    {
        $user = JWTAuth::user();
    }
}
