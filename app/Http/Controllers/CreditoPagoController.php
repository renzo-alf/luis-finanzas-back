<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CreditoPago;
use App\Utils\UtilFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class CreditoPagoController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cuenta_id'   => 'required|numeric',
            'credito_id'  => 'required|numeric',

            'fecha_pago'  => 'required|date',
            'monto'       => 'required|decimal:0,2|min:0',
            'descripcion' => 'nullable|string',

            'archivos'    => 'nullable|array',
            'archivos.*'  => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $credito = $user->creditos()->where('id', $request->credito_id)->first();

        if (!$credito) return response()->json(['message' => 'El credito no existe.'], 404);
        if ($credito->estado != 'en_curso') return response(['message' => 'No se puede actualizar el credito por que esta ' . $credito->estado . '.'], 409);

        $cuenta = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();

        if (!$cuenta) return response()->json(['message' => 'La cuenta no existe.'], 404);
        if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta esta desactivada.'], 409);
        if ($credito->moneda != $cuenta->moneda) return response()->json(['message' => 'La cuenta debe ser de la moneda ' . $credito->moneda . ' .'], 409);
        if ($request->monto > $cuenta->monto) return response()->json(['message' => 'La cuenta no tiene suficiente saldo.'], 409);
        
        try {
            DB::transaction(function () use ($request, $credito, $cuenta) {
                // Registramos el pago
                $pago = $credito->pagos()->create([
                    'cuenta_id' => $cuenta->id,
                    'fecha_pago' => $request->fecha_pago,
                    'monto' => $request->monto,
                    'descripcion' => $request->descripcion ?? ""
                ]);

                // Decrementamos el monto del pago a la cuenta
                $cuenta->decrement('monto', $request->monto);

                // Guardar imagenes
                foreach ($request->archivos ?: [] as $archivo) {
                    $path = UtilFile::guardar('creditos/pagos', $archivo);
                    $pago->imagenes()->create(['img_path' => $path]);
                }
            });
        } catch (\Illuminate\Database\QueryException $e) {
            $code = is_numeric($e->getCode()) ? (int) $e->getCode() : 400;
            return response()->json(['message' => $e->getMessage()], $code);
        }

        return response()->json(['message' => 'Pago registrado con éxito.'], 201);
    }   

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cuenta_id'         => 'required|numeric',

            'fecha_pago'        => 'required|date',
            'monto'             => 'required|decimal:0,2|min:0',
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

        $pago = CreditoPago::where('id', $id)
            ->whereHas('credito.user', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })->first();

        if (!$pago) return response()->json(['message' => 'El pago no existe.'], 404);
        if ($pago->credito->estado != 'en_curso') return response(['message' => 'No se puede actualizar el pago por que el credito esta ' . $pago->credito->estado . '.'], 409);

        try {
            DB::transaction(function () use ($request, $user, $pago) {
                // Agregamos el monto del pago a la cuenta relacionada
                $pago->cuenta->increment('monto', $pago->monto);

                // Buscamos la nueva cuenta
                $cuentaNueva = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();
                if (!$cuentaNueva) throw new \Exception('La cuenta no existe.', 404);
                if ($cuentaNueva->activo == 0) throw new \Exception('La cuenta esta desactivada.', 409);
                if ($pago->credito->moneda != $cuentaNueva->moneda) throw new \Exception('La cuenta debe ser de la moneda ' . $pago->credito->moneda . ' .', 409);
                if ($request->monto > $cuentaNueva->monto) throw new \Exception('La cuenta no tiene suficiente saldo.', 409);

                // Actualizamos el pago
                $pago->update([
                    'cuenta_id' => $cuentaNueva->id,
                    'fecha_pago' => $request->fecha_pago,
                    'monto' => $request->monto,
                    'descripcion' => $request->descripcion,
                ]);

                // Descontamos el nuevo monto a la nueva cuenta
                $cuentaNueva->decrement('monto', $request->monto);

                // Guardar imagenes
                foreach ($request->archivos ?: [] as $archivo) {
                    $path = UtilFile::guardar('creditos/pagos', $archivo);
                    $pago->imagenes()->create(['img_path' => $path]);
                }

                // Eliminar imagenes
                foreach ($request->archivos_delete ?: [] as $delete_img) {
                    $pago_img = $pago->imagenes->firstWhere('id', $delete_img);

                    if ($pago_img) {
                        $isDelete = UtilFile::eliminar($pago_img->img_path);
                        if ($isDelete) $pago_img->delete();
                    }
                }
            });
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
        }

        return response()->json(['message' => 'Pago editado con éxito.'], 200);
    }

    public function delete($id)
    {
        $user = JWTAuth::user();

        $pago = CreditoPago::where('id', $id)
            ->whereHas('credito.user', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })->first();

        if (!$pago) return response()->json(['message' => 'El pago no existe.'], 404);
        if ($pago->credito->estado != 'en_curso') return response(['message' => 'No se puede actualizar el pago por que el credito esta ' . $pago->credito->estado . '.'], 409);

        // Eliminamos las imagenes del pago
        $pago->imagenes->each(function ($img) {
            UtilFile::eliminar($img->img_path);
            $img->delete();
        });

        // Descontamos el monto a la cuenta relacionada
        $pago->cuenta->increment('monto', $pago->monto);

        // Eliminamos el pago
        $pago->delete();

        return response()->json(['message' => 'Pago eliminado con éxito.'], 200);
    }
}
