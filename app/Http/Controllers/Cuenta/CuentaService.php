<?php

namespace App\Http\Controllers\Cuenta;

use App\Models\ArchivosGenerales;
use App\Models\Cuenta;
use App\Utils\UtilFile;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class CuentaService
{
  static function create($dto)
  {
    $user = JWTAuth::user();

    // 🔎 Validar del usuario que no exista dos cuentas que tenga la misma etiqueta con el misma entidad financiera
    if ($dto["tipo_cuenta"] === 'digital') {
      $existeDigital = $user->cuentas()
        ->where('tipo_cuenta', 'digital')
        ->where('entidad_financiera', $dto["entidad_financiera"])
        ->where('etiqueta', $dto["etiqueta"])
        ->exists();

      if ($existeDigital) {
        return response()->json([
          'message' => "No se puede tener dos cuentas en la entidad financiera \"{$dto["entidad_financiera"]}\" con la etiqueta \"{$dto["etiqueta"]}\"."
        ], 422);
      }

      if (isset($dto["archivo_general_id"])) {
        $existArchivo = ArchivosGenerales::where('id', $dto["archivo_general_id"])
          ->where('tabla_nombre', 'entidades')
          ->where('tabla_element_id', $user->id);

        if (!$existArchivo) return response()->json(['message' => 'La imagen de la entidad ingresada no existe.'], 404);
      }
    }

    // 🔎 Validar máximo 2 cuentas de efectivo: una en soles y otra en dólares
    if ($dto["tipo_cuenta"] === 'efectivo') {
      $existeEfectivoMismaMoneda = $user->cuentas()
        ->where('tipo_cuenta', 'efectivo')
        ->where('moneda', $dto["moneda"])
        ->exists();

      if ($existeEfectivoMismaMoneda) {
        return response()->json([
          'message' => "Ya tienes una cuenta de efectivo en {$dto["moneda"]}. Solo se permite una en soles y una en dólares."
        ], 422);
      }
    }

    $cuenta = Cuenta::create([
      'tipo_cuenta'        => $dto["tipo_cuenta"],
      'entidad_financiera' => $dto["tipo_cuenta"] == "digital" ? $dto["entidad_financiera"] : "-",
      'archivo_general_id' => $dto["archivo_general_id"] ?? null,
      'etiqueta'           => $dto["tipo_cuenta"] == "digital" ? $dto["etiqueta"] : "-",
      'moneda'             => $dto["moneda"],
      'monto'              => $dto["monto"],
    ]);

    $user->cuentas()->attach($cuenta->id, ['owner' => true]);

    return response()->json([
      'message' => 'Cuenta creada con éxito.'
    ], 201);
  }

  static function update($id, $dto)
  {
    $user = JWTAuth::user();

    // Validar si el usuario tiene relación con la cuenta
    $cuenta = $user->cuentas()->where('cuentas.id', $id)->first();
    if (!$cuenta) return response()->json(['message' => 'La cuenta no existe.'], 403);
    if ($cuenta->pivot->owner == 0) return response()->json(['message' => 'Solo el dueño de la cuenta pueden actualizar.'], 403);

    if (isset($dto["archivo_general_id"])) {
      $existArchivo = ArchivosGenerales::where('id', $dto["archivo_general_id"])
        ->where('tabla_nombre', 'entidades')
        ->where('tabla_element_id', $user->id);

      if (!$existArchivo) return response()->json(['message' => 'La imagen de la entidad ingresada no existe.'], 404);
    }

    $cuenta->update([
      'entidad_financiera' => $cuenta->tipo_cuenta == "digital" ? $dto["entidad_financiera"] : "-",
      'archivo_general_id' => $dto["archivo_general_id"] ?? null,
      'etiqueta'           => $cuenta->tipo_cuenta == "digital" ? $dto["etiqueta"] : "-",
      'monto'              => $dto["monto"],
    ]);

    return response()->json([
      'message' => 'Cuenta actualizado con éxito.'
    ], 200);
  }

  static function delete($id) {}

  static function changeState($id, $dto)
  {
    $user = JWTAuth::user();

    // Validar si el usuario tiene relación con la cuenta
    $cuenta = $user->cuentas()->where('cuentas.id', $id)->first();

    if (!$cuenta) {
      return response()->json(['message' => 'La cuenta no existe.'], 403);
    }

    if ($cuenta->pivot->owner == 0) {
      return response()->json(['message' => 'Solo el dueño de la cuenta pueden actualizar.'], 403);
    }

    $cuenta->update(['activo' => $dto["state"]]);

    return response()->json(['message' => 'Estado cambiado con éxito.'], 200);
  }

  static function getAll(Request $request)
  {
    $user = JWTAuth::user();

    // Traer todas las cuentas relacionadas al usuario
    $cuentas = $user->cuentas()
      ->when($request->has('activo'), function ($query) use ($request) {
        // 'activo' está en la tabla cuentas
        $query->where('activo', filter_var($request->activo, FILTER_VALIDATE_BOOLEAN));
      })
      ->when($request->has('owner'), function ($query) use ($request) {
        // 'owner' está en la tabla pivot
        $query->wherePivot('owner', filter_var($request->owner, FILTER_VALIDATE_BOOLEAN));
      })
      ->orderBy('created_at', 'desc')->get()->map(function ($cuenta) use ($user) {
        $archivo = ArchivosGenerales::where('id', $cuenta->archivo_general_id)
          ->where('tabla_nombre', 'entidades')
          ->where('tabla_element_id', $user->id)
          ->first();

        return [
          'id' => $cuenta->id,
          'tipo_cuenta' => $cuenta->tipo_cuenta,
          'entidad_financiera' => $cuenta->entidad_financiera,
          'img_entidad' => $archivo ? [
            'id' => $archivo->id,
            'archivo_path' => $archivo->archivo_path
          ] : null,
          'etiqueta' => $cuenta->etiqueta,
          'moneda' => $cuenta->moneda,
          'monto' => $cuenta->monto,
          'activo' => $cuenta->activo == 1 ? true : false,
          'owner' => $cuenta->pivot->owner == 1 ? true : false,
        ];
      });

    return response()->json([
      'message' => 'Lista de cuentas obtenida con éxito.',
      'lista' => $cuentas
    ], 200);
  }

  static function addImgEntidad($dto)
  {
    $user = JWTAuth::user();

    // guardar imagen
    $path = UtilFile::guardar('entidades', $dto["archivo"]);
    ArchivosGenerales::create([
      'tabla_nombre' => 'entidades',
      'tabla_element_id' => $user->id,
      'archivo_path' => $path
    ]);

    return response()->json([
      'message' => 'Imagen de entidad agregada con exito.',
    ], 201);
  }

  static function deleteImgEntidad($id)
  {
    $user = JWTAuth::user();

    $archivo = ArchivosGenerales::where('id', $id)
      ->where('tabla_nombre', 'entidades')
      ->where('tabla_element_id', $user->id)->first();
    if (!$archivo) return response()->json(['message' => 'La imagen de la entidad no existe.'], 404);

    UtilFile::eliminar($archivo->archivo_path);
    $archivo->delete();

    return response()->json([
      'message' => 'Imagen de entidad eliminada con exito.',
    ], 200);
  }

  static function getAllImgEntidades()
  {
    $user = JWTAuth::user();

    $archivos = ArchivosGenerales::where('tabla_nombre', 'entidades')
      ->where('tabla_element_id', $user->id)->get()->map(function ($archivo) {
        return [
          'id' => $archivo->id,
          'archivo_path' => $archivo->archivo_path
        ];
      });

    return response()->json([
      'message' => 'Lista de imagenes de entidades obtenida con éxito.',
      'lista' => $archivos
    ], 200);
  }
}
