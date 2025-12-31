<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PPPago;
use App\Models\PrestamoPersonal;
use App\Utils\UtilFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class PPPagoController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cuenta_id'            => 'required|numeric',
            'prestamo_personal_id' => 'required|numeric',

            'pago_negociado'       => 'required|boolean',
            'fecha_pago'           => 'required|date',
            'monto'                => 'required|decimal:0,2|min:0',
            'numero_cuenta'        => 'required|string',
            'comision_extras'      => 'nullable|decimal:0,2|min:0',

            'archivos'             => 'nullable|array',
            'archivos.*'           => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $prestamoPersonal = PrestamoPersonal::where('id', $request->prestamo_personal_id)
            ->whereHas('cuenta.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })->first();

        if (!$prestamoPersonal) return response()->json(['message' => 'El prestamo personal no existe.'], 404);
        if ($prestamoPersonal->estado != 'en_curso') return response(['message' => 'No se puede registrar el pago por que el prestamo personal esta ' . $prestamoPersonal->estado . '.'], 409);

        $cuenta = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();

        if (!$cuenta) return response()->json(['message' => 'La cuenta no existe.'], 404);
        if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta esta desactivada.'], 409);
        if ($prestamoPersonal->cuenta->moneda != $cuenta->moneda) return response()->json(['message' => 'La cuenta debe ser de la moneda ' . $prestamoPersonal->cuenta->moneda . ' .'], 409);
        if (($request->monto + ($request->pago_negociado ? 0 : ($request->comision_extras ?? 0))) > $cuenta->monto) return response()->json(['message' => 'La cuenta no tiene suficiente saldo.'], 409);
        
        try {
            DB::transaction(function () use ($request, $user, $prestamoPersonal, $cuenta) {
                // Registramos el pago
                $pago = $prestamoPersonal->PPPagos()->create([
                    'cuenta_id' => $cuenta->id,
                    'pago_negociado' => $request->pago_negociado,
                    'fecha_pago' => $request->fecha_pago,
                    'monto' => $request->monto,
                    'numero_cuenta' => $request->numero_cuenta,
                    'comision_extras' => $request->comision_extras ?? 0
                ]);

                // Incrementamos el monto del pago a la cuenta
                $cuenta->decrement('monto', $request->monto + ($request->pago_negociado ? 0 : ($request->comision_extras ?? 0)));

                // Actualizamos el estado del prestamo personal si es un pago negociado
                if ($request->pago_negociado) $prestamoPersonal->update(['estado' => 'completo']);

                // Guardar imagenes
                foreach ($request->archivos ?: [] as $archivo) {
                    $path = UtilFile::guardar('prestamosPersonales/pagos', $archivo);
                    $pago->imagenes()->create(['img_path' => $path]);
                }
            });
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], $e->getCode() ?: 400); // 👈 usa el código que venía en la excepción o 400 por defecto
        }

        return response()->json(['message' => 'Pago registrado con éxito.'], 201);
    }   

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cuenta_id'            => 'required|numeric',

            'fecha_pago'           => 'required|date',
            'monto'                => 'required|decimal:0,2|min:0',
            'numero_cuenta'        => 'required|string',
            'comision_extras'      => 'nullable|decimal:0,2|min:0',

            'archivos'             => 'nullable|array',
            'archivos.*'           => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
            'archivos_delete'      => 'nullable|array',
            'archivos_delete.*'    => 'numeric',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $pago = PPPago::where('id', $id)
            ->whereHas('cuenta.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })->first();

        if (!$pago) return response()->json(['message' => 'El pago no existe.'], 404);
        if ($pago->prestamoPersonal->estado != 'en_curso') return response(['message' => 'No se puede actualizar el pago por que el prestamo personal esta ' . $pago->prestamoPersonal->estado . '.'], 409);

        try {
            DB::transaction(function () use ($request, $user, $pago) {
                // Agregamos el monto del pago a la cuenta relacionada
                $pago->cuenta->increment('monto', $pago->monto);

                // Buscamos la nueva cuenta
                $cuentaNueva = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();
                if (!$cuentaNueva) throw new \Exception('La cuenta no existe.', 404);
                if ($cuentaNueva->activo == 0) throw new \Exception('La cuenta esta desactivada.', 409);
                if ($pago->prestamoPersonal->cuenta->moneda != $cuentaNueva->moneda) throw new \Exception('La cuenta debe ser de la moneda ' . $pago->prestamoPersonal->cuenta->moneda . ' .', 409);
                if (($request->monto + ($request->comision_extras ?? 0)) > $cuentaNueva->monto) throw new \Exception('La cuenta no tiene suficiente saldo.', 409);

                // Actualizamos el pago
                $pago->update([
                    'cuenta_id' => $cuentaNueva->id,
                    'pago_negociado' => $request->pago_negociado,
                    'fecha_pago' => $request->fecha_pago,
                    'monto' => $request->monto,
                    'numero_cuenta' => $request->numero_cuenta,
                    'comision_extras' => $request->comision_extras ?? 0
                ]);

                // Descontamos el nuevo monto a la nueva cuenta
                $cuentaNueva->decrement('monto', $request->monto + ($request->comision_extras ?? 0));

                // Guardar imagenes
                foreach ($request->archivos ?: [] as $archivo) {
                    $path = UtilFile::guardar('prestamosPersonales/pagos', $archivo);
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

        $pago = PPPago::where('id', $id)
            ->whereHas('cuenta.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })->first();

        if (!$pago) return response()->json(['message' => 'El pago no existe.'], 404);
        if ($pago->prestamoPersonal->estado != 'en_curso') return response(['message' => 'No se puede actualizar el pago por que el prestamo personal esta ' . $pago->prestamoPersonal->estado . '.'], 409);

        // Eliminamos las imagenes del pago
        $pago->imagenes->each(function ($img) {
            UtilFile::eliminar($img->img_path);
            $img->delete();
        });

        // Descontamos el monto a la cuenta relacionada
        $pago->cuenta->increment('monto', $pago->monto + ($pago->comision_extras ?? 0));

        // Eliminamos el pago
        $pago->delete();

        return response()->json(['message' => 'Pago eliminado con éxito.'], 200);
    }
}
