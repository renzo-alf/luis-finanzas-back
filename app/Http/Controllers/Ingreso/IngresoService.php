<?php

namespace App\Http\Controllers\Ingreso;

use App\Models\ArchivosGenerales;
use App\Models\Transaccion;
use App\Utils\DecimalUtil;
use App\Utils\UtilFile;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

class IngresoService
{
  static function create($dto)
  {
    if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($dto["cuentas"], 'monto')), $dto["monto"])) {
      return response()->json(['message' => 'El monto del ingreso no coincide con el monto total de las cuentas.'], 409);
    }

    $user = JWTAuth::user();

    $cuentasUsar = [];
    $primeraMoneda = '';
    foreach ($dto["cuentas"] as $cuentaRequest) {
      $cuenta = $user->cuentas()->where('cuentas.id', $cuentaRequest['id'])->first();

      if (!$cuenta) return response()->json(['message' => 'La cuenta con el id ' . $cuentaRequest['id'] . ' no existe.'], 404);
      if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta con el id' . $cuentaRequest['id'] . ' esta desactivada.'], 409);

      if ($primeraMoneda == '') {
        $primeraMoneda = $cuenta->moneda;
      } else if ($primeraMoneda != $cuenta->moneda) {
        return response()->json(['message' => 'Todas las cuentas deben ser de la misma moneda.'], 409);
      }

      $cuentasUsar[] = ['cuenta' => $cuenta, 'monto' => $cuentaRequest['monto']];
    }

    // Crear el ingreso
    $ingreso = $user->ingresos()->create([
      'fecha_ingreso'  => $dto["fecha_ingreso"],
      'monto'          => $dto["monto"],
      'categoria'      => $dto["categoria"],
      'descripcion'    => $dto["descripcion"] ?? null
    ]);

    foreach ($cuentasUsar as $cuentaUsar) {
      $cuentaUsar['cuenta']->increment('monto',  $cuentaUsar['monto']);
      $cuentaUsar['cuenta']->transacciones()->create([
        "tipo" => "inicio",
        "flujo" => "entrada",
        "estado" => "completo",
        "monto" => $cuentaUsar['monto'],
        "origen_id" => $ingreso->id,
        "origen_tipo" => "ingreso",
      ]);
    }

    foreach ($dto["archivos"] ?? [] as $archivo) {
      $path = UtilFile::guardar('ingresos', $archivo);
      ArchivosGenerales::create([
        'tabla_nombre' => 'ingresos',
        'tabla_element_id' => $ingreso->id,
        'archivo_path' => $path
      ]);
    }

    return response()->json([
      'message' => 'Ingreso registrado con éxito.',
    ], 201);
  }

  static function update($id, $dto)
  {
    $user = JWTAuth::user();

    if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($dto["cuentas"], 'monto')), $dto["monto"])) {
      return response()->json(['message' => 'El monto del ingreso no coincide con el monto total de las cuentas.'], 409);
    }

    $ingreso = $user->ingresos()->where('id', $id)->first();
    if (!$ingreso) return response()->json(['message' => 'El ingreso no existe.'], 404);

    try {
      DB::transaction(function () use ($dto, $user, $ingreso) {
      Transaccion::where('origen_id', $ingreso->id)
        ->where('origen_tipo', 'ingreso')
        ->where('tipo', 'inicio')
        ->get()->each(function ($transaccion) {
          $transaccion->cuenta->decrement('monto', $transaccion->monto);
          $transaccion->delete();
        });

        $cuentasUsar = [];
        $primeraMoneda = '';
        foreach ($dto["cuentas"] as $cuentaRequest) {
          $cuenta = $user->cuentas()->where('cuentas.id', $cuentaRequest['id'])->first();

          if (!$cuenta) throw new \Exception('La cuenta con el id ' . $cuentaRequest['id'] . ' no existe.', 404);
          if ($cuenta->activo == 0) throw new \Exception('La cuenta con el id' . $cuentaRequest['id'] . ' esta desactivada.', 409);

          if ($primeraMoneda == '') {
            $primeraMoneda = $cuenta->moneda;
          } else if ($primeraMoneda != $cuenta->moneda) {
            throw new \Exception('Todas las cuentas deben ser de la misma moneda.', 409);
          }

          $cuentasUsar[] = ['cuenta' => $cuenta, 'monto' => $cuentaRequest['monto']];
        }

        // Actualizar ingreso
        $ingreso->update([
          'fecha_ingreso'  => $dto["fecha_ingreso"],
          'monto'          => $dto["monto"],
          'categoria'      => $dto["categoria"],
          'descripcion'    => $dto["descripcion"] ?? null
        ]);

        foreach ($cuentasUsar as $cuentaUsar) {
          $cuentaUsar['cuenta']->increment('monto',  $cuentaUsar['monto']);
          $cuentaUsar['cuenta']->transacciones()->create([
            "tipo" => "inicio",
            "flujo" => "entrada",
            "estado" => "completo",
            "monto" => $cuentaUsar['monto'],
            "origen_id" => $ingreso->id,
            "origen_tipo" => "ingreso",
          ]);
        }

        foreach ($dto["archivos"] ?? [] as $archivo) {
          $path = UtilFile::guardar('ingresos', $archivo);
          ArchivosGenerales::create([
            'tabla_nombre' => 'ingresos',
            'tabla_element_id' => $ingreso->id,
            'archivo_path' => $path
          ]);
        }

        // Eliminar imagenes
        foreach ($dto["archivos_delete"] ?? [] as $delete_img) {
          $archivo = ArchivosGenerales::where('id', $delete_img)
            ->where('tabla_nombre', 'ingresos')
            ->where('tabla_element_id', $ingreso->id)->first();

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
      'message' => 'Ingreso actualizado con éxito.'
    ], 200);
  }

  static function delete($id)
  {
    $user = JWTAuth::user();

    $ingreso = $user->ingresos()->where('id', $id)->first();
    if (!$ingreso) return response()->json(['message' => 'El ingreso no existe.'], 404);

    try {
      DB::transaction(function () use ($ingreso) {
        Transaccion::where('origen_id', $ingreso->id)
          ->where('origen_tipo', 'ingreso')
          ->where('tipo', 'inicio')
          ->get()->each(function ($transaccion) {
            $transaccion->cuenta->decrement('monto', $transaccion->monto);
            $transaccion->delete();
          });

        // Eliminar imagenes
        ArchivosGenerales::where('tabla_nombre', 'ingresos')
          ->where('tabla_element_id', $ingreso->id)->get()->each(function ($archivo) {
            UtilFile::eliminar($archivo->archivo_path);
            $archivo->delete();
          });

        // Eliminar ingreso
        $ingreso->delete();
      });
    } catch (\Exception $e) {
      return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
    }

    return response()->json([
      'message' => 'Ingreso eliminado con éxito.'
    ], 200);
  }

  static function getAll()
  {
    $user = JWTAuth::user();

    $ingresos = $user->ingresos()->orderBy('fecha_ingreso', 'desc')->get()->map(function ($q) {
      $transacciones_de_ingreso = Transaccion::where('origen_id', $q->id)
        ->where('origen_tipo', 'ingreso')
        ->where('tipo', 'inicio')
        ->get();

      $archivos = ArchivosGenerales::where('tabla_nombre', 'ingresos')
        ->where('tabla_element_id', $q->id)->get();

      return [
        'id' => $q->id,
        'fecha_ingreso' => $q->fecha_ingreso,
        'monto' => $q->monto,
        'categoria' => $q->categoria,
        'descripcion' => $q->descripcion,
        "cuentas" => $transacciones_de_ingreso->map(function ($transaccion) {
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
      'message' => 'Lista de ingresos obtenida con éxito.',
      'lista' => $ingresos
    ], 200);
  }
}
