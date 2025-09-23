<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Compromiso;
use App\Models\Cumplido;
use App\Utils\UtilFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class CumplidoController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cuenta_id'      => 'required|numeric',
            'compromiso_id'  => 'required|numeric',
            'monto'          => 'required|decimal:0,2|min:0',
            'fecha_cumplido' => 'required|date',
            'descripcion'    => 'nullable|string',    

            'archivos'       => 'nullable|array',
            'archivos.*'     => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $compromiso = Compromiso::where('id', $request->compromiso_id)
            ->whereHas('cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        if (!$compromiso) return response()->json(['message' => 'El compromiso no existe.'], 404);
        if ($compromiso->estado != 'en_curso') return response(['message' => 'No se puede registrar el cumplido por que el compromiso esta ' . $compromiso->estado . '.'], 409);

        $cuenta = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();

        if (!$cuenta) return response()->json(['message' => 'La cuenta no existe.'], 404);
        if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta esta desactivada.'], 409);
        if ($compromiso->cuentas[0]->moneda != $cuenta->moneda) return response()->json(['message' => 'La cuenta debe ser de la moneda ' . $compromiso->cuentas[0]->moneda . ' .'], 409);
        if ($request->monto > $cuenta->monto) return response()->json(['message' => 'La cuenta no tiene saldo suficiente .'], 409);

        // Registramos el pago
        $cumplido = $compromiso->cumplidos()->create([
            'cuenta_id' => $cuenta->id,
            'monto' => $request->monto,
            'fecha_cumplido' => $request->fecha_cumplido,
            'descripcion' => $request->descripcion ?? null
        ]);

        // Incrementamos el monto del pago a la cuenta
        $cuenta->decrement('monto', $request->monto);

        // Guardar imagenes
        foreach ($request->archivos ?: [] as $archivo) {
            $path = UtilFile::guardar('compromisos/cumplidos', $archivo);
            $cumplido->imagenes()->create(['img_path' => $path]);
        }

        return response()->json(['message' => 'Cumplido registrado con éxito.'], 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'cuenta_id'         => 'required|numeric',
            'monto'             => 'required|decimal:0,2|min:0',
            'fecha_cumplido'    => 'required|date',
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

        $cumplido = Cumplido::where('id', $id)
            ->whereHas('compromiso.cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();
    
        if (!$cumplido) return response()->json(['message' => 'El cumplido no existe.'], 404);
        if ($cumplido->compromiso->estado != 'en_curso') return response(['message' => 'No se puede editar el cumplido por que el compromiso esta ' . $cumplido->compromiso->estado . '.'], 409);
        
        try {
            DB::transaction(function () use ($request, $user, $cumplido) {
                // Incrementamos el monto del cumplido a la cuenta relacionada
                $cumplido->cuenta->increment('monto', $cumplido->monto);

                // Buscamos la nueva cuenta
                $cuentaNueva = $user->cuentas()->where('cuentas.id', $request->cuenta_id)->first();
                if (!$cuentaNueva) throw new \Exception('La cuenta no existe.', 404);
                if ($cuentaNueva->activo == 0) throw new \Exception('La cuenta esta desactivada.', 409);
                if ($cumplido->compromiso->cuentas[0]->moneda != $cuentaNueva->moneda) throw new \Exception('La cuenta debe ser de la moneda ' . $cumplido->compromiso->cuentas[0]->moneda . ' .', 409);

                // Actualizamos el pago
                $cumplido->update([
                    'cuenta_id' => $request->cuenta_id,
                    'monto' => $request->monto,
                    'fecha_cumplido' => $request->fecha_cumplido,
                    'descripcion' => $request->descripcion ?? null
                ]);

                // Descontamos el nuevo monto a la nueva cuenta
                $cuentaNueva->decrement('monto', $request->monto);

                // Guardar imagenes
                foreach ($request->archivos ?: [] as $archivo) {
                    $path = UtilFile::guardar('compromisos/cumplidos', $archivo);
                    $cumplido->imagenes()->create(['img_path' => $path]);
                }

                // Eliminar imagenes
                foreach ($request->archivos_delete ?: [] as $delete_img) {
                    $cumplido_img = $cumplido->imagenes->firstWhere('id', $delete_img);

                    if ($cumplido_img) {
                        $isDelete = UtilFile::eliminar($cumplido_img->img_path);
                        if ($isDelete) $cumplido_img->delete();
                    }
                }
            });
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
        }

        return response()->json(['message' => 'Cumplido editado con éxito.'], 200);
    }

    public function delete($id)
    {
        $user = JWTAuth::user();

        $cumplido = Cumplido::where('id', $id)
            ->whereHas('compromiso.cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();
    
        if (!$cumplido) return response()->json(['message' => 'El cumplido no existe.'], 404);
        if ($cumplido->compromiso->estado != 'en_curso') return response(['message' => 'No se puede actualizar el cumplido por que el compromiso esta ' . $cumplido->compromiso->estado . '.'], 409);
        
        // Eliminamos las imagenes del pago
        $cumplido->imagenes->each(function ($img) {
            UtilFile::eliminar($img->img_path);
            $img->delete();
        });

        // Incrementamos el monto a la cuenta relacionada
        $cumplido->cuenta->increment('monto', $cumplido->monto);

        // Eliminamos el pago
        $cumplido->delete();

        return response()->json(['message' => 'Cumplido eliminado con éxito.'], 200);
    }
}
