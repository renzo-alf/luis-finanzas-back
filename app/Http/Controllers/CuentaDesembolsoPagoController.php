<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CuentaDesembolso;
use App\Models\CuentaDesembolsoPago;
use App\Models\Desembolso;
use App\Models\Pago;
use App\Utils\UtilFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class CuentaDesembolsoPagoController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cuenta_id'     => 'required|numeric',
            'desembolso_id' => 'required|numeric',
            'monto'         => 'required|decimal:0,2|min:0',
            'fecha_pago'    => 'required|date',
            'descripcion'   => 'nullable|string',    

            'archivos'      => 'nullable|array',
            'archivos.*'    => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $desembolso = Desembolso::where('id', $request->desembolso_id)
            ->whereHas('cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        if (!$desembolso) return response()->json(['message' => 'El desembolso no existe.'], 404);
        if ($desembolso->estado != 'en_curso') return response(['message' => 'No se puede registrar el pago por que el desembolso esta ' . $desembolso->estado . '.'], 409);

        $cuenta = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();

        if (!$cuenta) return response()->json(['message' => 'La cuenta no existe.'], 404);
        if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta esta desactivada.'], 409);
        if ($desembolso->cuentas[0]->moneda != $cuenta->moneda) return response()->json(['message' => 'La cuenta debe ser de la moneda ' . $desembolso->cuentas[0]->moneda . ' .'], 409);

        // Registramos el pago
        $pago = $desembolso->pagos()->create([
            'cuenta_id' => $cuenta->id,
            'monto' => $request->monto,
            'fecha_pago' => $request->fecha_pago,
            'descripcion' => $request->descripcion ?? null
        ]);

        // Incrementamos el monto del pago a la cuenta
        $cuenta->increment('monto', $request->monto);

        // Guardar imagenes
        foreach ($request->archivos ?: [] as $archivo) {
            $path = UtilFile::guardar('desembolsos/pagos', $archivo);
            $pago->imagenes()->create(['img_path' => $path]);
        }

        return response()->json(['message' => 'Pago registrado con éxito.'], 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cuenta_id'         => 'required|numeric',
            'monto'             => 'required|decimal:0,2|min:0',
            'fecha_pago'        => 'required|date',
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

        $pago = Pago::where('id', $id)
            ->whereHas('desembolso.cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();
    
        if (!$pago) return response()->json(['message' => 'El pago no existe.'], 404);
        if ($pago->desembolso->estado != 'en_curso') return response(['message' => 'No se puede actualizar el pago por que el desembolso esta ' . $pago->desembolso->estado . '.'], 409);
        
        try {
            DB::transaction(function () use ($request, $user, $pago) {
                // Descontamos el monto del pago a la cuenta relacionada
                $pago->cuenta->decrement('monto', $pago->monto);

                // Buscamos la nueva cuenta
                $cuentaNueva = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();
                if (!$cuentaNueva) throw new \Exception('La cuenta no existe.', 404);
                if ($cuentaNueva->activo == 0) throw new \Exception('La cuenta esta desactivada.', 409);
                if ($pago->desembolso->cuentas[0]->moneda != $cuentaNueva->moneda) throw new \Exception('La cuenta debe ser de la moneda ' . $pago->desembolso->cuentas[0]->moneda . ' .', 409);

                // Actualizamos el pago
                $pago->update([
                    'cuenta_id' => $request->cuenta_id,
                    'monto' => $request->monto,
                    'fecha_pago' => $request->fecha_pago,
                    'descripcion' => $request->descripcion ?? null
                ]);

                // Agregamos el nuevo monto a la nueva cuenta
                $cuentaNueva->increment('monto', $request->monto);

                // Guardar imagenes
                foreach ($request->archivos ?: [] as $archivo) {
                    $path = UtilFile::guardar('desembolsos/pagos', $archivo);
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

        $pago = Pago::where('id', $id)
            ->whereHas('desembolso.cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();
    
        if (!$pago) return response()->json(['message' => 'El pago no existe.'], 404);
        if ($pago->desembolso->estado != 'en_curso') return response(['message' => 'No se puede actualizar el pago por que el desembolso esta ' . $pago->desembolso->estado . '.'], 409);
        
        // Eliminamos las imagenes del pago
        $pago->imagenes->each(function ($img) {
            UtilFile::eliminar($img->img_path);
            $img->delete();
        });

        // Descontamos el monto a la cuenta relacionada
        $pago->cuenta->decrement('monto', $pago->monto);

        // Eliminamos el pago
        $pago->delete();

        return response()->json(['message' => 'Pago eliminado con éxito.'], 200);
    }
}
