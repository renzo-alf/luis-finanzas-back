<?php

namespace App\Http\Controllers\Gasto;

use App\Models\ArchivosGenerales;
use App\Models\Transaccion;
use App\Utils\DecimalUtil;
use App\Utils\UtilFile;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

class GastoService
{
  static function create($dto)
  {
    if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($dto["cuentas"], 'monto')), $dto["monto"])) {
      return response()->json(['message' => 'El monto del gasto no coincide con el monto total de las cuentas.'], 409);
    }

    $user = JWTAuth::user();

    $cuentasUsar = [];
    $primeraMoneda = '';
    foreach ($dto["cuentas"] as $cuentaRequest) {
      $cuenta = $user->cuentas()->where('cuentas.id', $cuentaRequest['id'])->first();

      if (!$cuenta) return response()->json(['message' => 'La cuenta con el id ' . $cuentaRequest['id'] . ' no existe.'], 404);
      if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta con el id' . $cuentaRequest['id'] . ' esta desactivada.'], 409);
      if ($cuenta->monto < $cuentaRequest['monto']) return response()->json(['message' => 'La cuenta con el id ' . $cuentaRequest['id'] . ' no tiene saldo suficiente.'], 409);

      if ($primeraMoneda == '') {
        $primeraMoneda = $cuenta->moneda;
      } else if ($primeraMoneda != $cuenta->moneda) {
        return response()->json(['message' => 'Todas las cuentas deben ser de la misma moneda.'], 409);
      }

      $cuentasUsar[] = ['cuenta' => $cuenta, 'monto' => $cuentaRequest['monto']];
    }

    // Crear el gasto
    $gasto = $user->gastos()->create([
      'fecha_gasto'    => $dto["fecha_gasto"],
      'monto'          => $dto["monto"],
      'categoria'      => $dto["categoria"],
      'costo_fijo'     => isset($dto["costo_fijo"]) && $dto["costo_fijo"] == "1" ? true : false,
      'descripcion'    => $dto["descripcion"] ?? null
    ]);

    foreach ($cuentasUsar as $cuentaUsar) {
      $cuentaUsar['cuenta']->decrement('monto',  $cuentaUsar['monto']);
      $cuentaUsar['cuenta']->transacciones()->create([
        "tipo" => "inicio",
        "flujo" => "salida",
        "estado" => "completo",
        "monto" => $cuentaUsar['monto'],
        "origen_id" => $gasto->id,
        "origen_tipo" => "gasto",
      ]);
    }

    foreach ($dto["archivos"] ?? [] as $archivo) {
      $path = UtilFile::guardar('gastos', $archivo);
      ArchivosGenerales::create([
        'tabla_nombre' => 'gastos',
        'tabla_element_id' => $gasto->id,
        'archivo_path' => $path
      ]);
    }

    return response()->json([
      'message' => 'Gasto registrado con éxito.',
    ], 201);
  }

  static function update($id, $dto)
  {
    $user = JWTAuth::user();

    if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($dto["cuentas"], 'monto')), $dto["monto"])) {
      return response()->json(['message' => 'El monto del gasto no coincide con el monto total de las cuentas.'], 409);
    }

    $gasto = $user->gastos()->where('id', $id)->first();
    if (!$gasto) return response()->json(['message' => 'El gasto no existe.'], 404);

    try {
      DB::transaction(function () use ($dto, $user, $gasto) {
        Transaccion::where('origen_id', $gasto->id)
          ->where('origen_tipo', 'gasto')
          ->where('tipo', 'inicio')
          ->get()->each(function ($transaccion) {
            $transaccion->cuenta->increment('monto', $transaccion->monto);
            $transaccion->delete();
          });

        $cuentasUsar = [];
        $primeraMoneda = '';
        foreach ($dto["cuentas"] as $cuentaRequest) {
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

        // Actualizar gasto
        $gasto->update([
          'fecha_gasto'    => $dto["fecha_gasto"],
          'monto'          => $dto["monto"],
          'categoria'      => $dto["categoria"],
          'costo_fijo'     => !$dto["costo_fijo"] ? false : true,
          'descripcion'    => $dto["descripcion"] ?? null
        ]);

        foreach ($cuentasUsar as $cuentaUsar) {
          $cuentaUsar['cuenta']->decrement('monto',  $cuentaUsar['monto']);
          $cuentaUsar['cuenta']->transacciones()->create([
            "tipo" => "inicio",
            "flujo" => "salida",
            "estado" => "completo",
            "monto" => $cuentaUsar['monto'],
            "origen_id" => $gasto->id,
            "origen_tipo" => "gasto",
          ]);
        }

        foreach ($dto["archivos"] ?? [] as $archivo) {
          $path = UtilFile::guardar('gastos', $archivo);
          ArchivosGenerales::create([
            'tabla_nombre' => 'gastos',
            'tabla_element_id' => $gasto->id,
            'archivo_path' => $path
          ]);
        }

        // Eliminar imagenes
        foreach ($dto["archivos_delete"] ?? [] as $delete_img) {
          $archivo = ArchivosGenerales::where('id', $delete_img)
            ->where('tabla_nombre', 'gastos')
            ->where('tabla_element_id', $gasto->id)->first();

          if ($archivo) {
            UtilFile::eliminar($archivo->archivo_path);
            $archivo->delete();
          }
        }
      });
    } catch (\Exception $e) {
      return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
    }

    return response()->json([
      'message' => 'Gasto actualizado con éxito.'
    ], 200);
  }

  static function delete($id)
  {
    $user = JWTAuth::user();

    $gasto = $user->gastos()->where('id', $id)->first();
    if (!$gasto) return response()->json(['message' => 'El gasto no existe.'], 404);

    try {
      DB::transaction(function () use ($gasto) {
        Transaccion::where('origen_id', $gasto->id)
          ->where('origen_tipo', 'gasto')
          ->where('tipo', 'inicio')
          ->get()->each(function ($transaccion) {
            $transaccion->cuenta->increment('monto', $transaccion->monto);
            $transaccion->delete();
          });

        // Eliminar imagenes
        ArchivosGenerales::where('tabla_nombre', 'gastos')
          ->where('tabla_element_id', $gasto->id)->get()->each(function ($archivo) {
            UtilFile::eliminar($archivo->archivo_path);
            $archivo->delete();
          });

        // Eliminar gasto
        $gasto->delete();
      });
    } catch (\Exception $e) {
      return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
    }

    return response()->json([
      'message' => 'Gasto eliminado con éxito.'
    ], 200);
  }

  static function getAll()
  {
    $user = JWTAuth::user();

    $ingresos = $user->gastos()->orderBy('fecha_gasto', 'desc')->get()->map(function ($q) {
      $transacciones_de_gasto = Transaccion::where('origen_id', $q->id)
        ->where('origen_tipo', 'gasto')
        ->where('tipo', 'inicio')
        ->get();

      $archivos = ArchivosGenerales::where('tabla_nombre', 'gastos')
        ->where('tabla_element_id', $q->id)->get();

      return [
        'id' => $q->id,
        'fecha_gasto' => $q->fecha_gasto,
        'monto' => $q->monto,
        'categoria' => $q->categoria,
        'costo_fijo' => $q->costo_fijo == 1 ? true : false,
        'descripcion' => $q->descripcion,
        "cuentas" => $transacciones_de_gasto->map(function ($transaccion) {
          return [
            'id' => $transaccion->cuenta->id,
            'tipo_cuenta' => $transaccion->cuenta->tipo_cuenta,
            'entidad_financiera' => $transaccion->cuenta->entidad_financiera,
            'etiqueta' => $transaccion->cuenta->etiqueta,
            'moneda' => $transaccion->cuenta->moneda,
            'transaccion' => [
              "id" => $transaccion->id,
              "monto" => $transaccion->monto
            ]
          ];
        }),
        "archivos" => $archivos->map(function ($archivo) {
          return [
            "id" => $archivo->id,
            "archivo_path" => $archivo->archivo_path
          ];
        })
      ];
    });

    return response()->json([
      'message' => 'Lista de gastos obtenida con éxito.',
      'lista' => $ingresos
    ], 200);
  }
}
