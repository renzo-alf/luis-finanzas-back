<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Desembolso;
use App\Models\DesembolsoPago;
use App\Utils\UtilFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class DesembolsoPagoController extends Controller
{
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'desembolso_id' => 'required|numeric',
            'monto'         => 'required|decimal:0,2|min:0',

            'archivos'               => 'nullable|array',
            'archivos.*'             => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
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
        if ($desembolso->estado != 'en_curso') return response(['message' => 'Ya no se puede registrar pagos por que el desembolso esta ' . $desembolso->estado . '.'], 409);

        $pago = $desembolso->desembolsoPagos()->create(['monto' => $request->monto]);

        // Guardar imagenes
        foreach ($request->archivos ?: [] as $archivo) {
            $path = UtilFile::guardar('desembolsos/pagos', $archivo);
            $pago->desembolsoPagoImagenes()->create(['img_path' => $path]);
        }

        return response()->json(['message' => 'Pago del desembolso registrado con éxito.'], 201);
    }

    public function update(Request $request, $id) {
        $validator = Validator::make($request->all(), [
            'monto' => 'required|decimal:0,2|min:0',

            'archivos'               => 'nullable|array',
            'archivos.*'             => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
            'archivos_delete'        => 'nullable|array',
            'archivos_delete.*'      => 'numeric',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $user = JWTAuth::user();

        $pago = DesembolsoPago::where('id', $id)
            ->whereHas('desembolso.cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        if (!$pago) return response()->json(['message' => 'El pago no existe.'], 404);
        if ($pago->desembolso->estado != 'en_curso') return response(['message' => 'No se puede registrar el pago por que el desembolso esta ' . $pago->desembolso->estado . '.'], 409);

        $pago->update(['monto' => $request->monto]);

        // Guardar imagenes
        foreach ($request->archivos ?: [] as $archivo) {
            $path = UtilFile::guardar('desembolsos/pagos', $archivo);
            $pago->desembolsoPagoImagenes()->create(['img_path' => $path]);
        }

        // Eliminar imagenes
        foreach ($request->archivos_delete ?: [] as $delete_img) {
            $desembolso_pago_img = $pago->desembolsoPagoImagenes->firstWhere('id', $delete_img);

            if ($desembolso_pago_img) {
                UtilFile::eliminar($desembolso_pago_img->img_path);
                $desembolso_pago_img->delete();
            }
        }

        return response()->json(['message' => 'Pago del desembolso editado con éxito.'], 200);
    }

    public function delete(Request $request, $id)
    {
        $user = JWTAuth::user();

        $pago = DesembolsoPago::where('id', $id)
            ->whereHas('desembolso.cuentas.users', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->first();

        if (!$pago) return response()->json(['message' => 'El pago no existe.'], 404);
        if ($pago->desembolso->estado != 'en_curso') return response(['message' => 'No se puede registrar el pago por que el desembolso esta ' . $pago->desembolso->estado . '.'], 409);
        
        // Eliminar imagenes
        $pago->desembolsoPagoImagenes()->each(function ($img) {
            UtilFile::eliminar($img->img_path);
            $img->delete();
        });
        
        $pago->delete();

        return response()->json(['message' => 'Pago del desembolso eliminado con éxito.'], 200);
    }
}
