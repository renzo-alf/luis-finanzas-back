<?php

namespace App\Http\Controllers\Ahorro;

use App\Models\Transaccion;
use App\Utils\DecimalUtil;
use App\Utils\UtilFile;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

class AhorroService
{
  static function create($dto)
  {
    $user = JWTAuth::user();

    $cuentasUsar = [];
    if ($dto["monto_inicial"] && $dto["monto_inicial"] > 0) {
      if ($dto["monto_inicial"] > $dto["meta_monto"]) return response()->json(['message' => 'El monto inicial no puede ser mayor al monto de la meta.'], 409);

      if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($dto["cuentas"], 'monto')), $dto["monto_inicial"])) {
        return response()->json(['message' => 'El monto inicial no coincide con el monto total de las cuentas.'], 409);
      }

      foreach ($dto["cuentas"] as $cuentaRequest) {
        $cuenta = $user->cuentas()->where('cuentas.id', $cuentaRequest['cuenta_id'])->first();

        if (!$cuenta) return response()->json(['message' => 'La cuenta con el id ' . $cuentaRequest['cuenta_id'] . ' no existe.'], 404);
        if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta con el id' . $cuentaRequest['cuenta_id'] . ' esta desactivada.'], 409);
        if ($cuenta->monto < $cuentaRequest['monto']) return response()->json(['message' => 'La cuenta con el id ' . $cuentaRequest['cuenta_id'] . ' no tiene saldo suficiente.'], 409);
        if ($cuenta->moneda != $dto["moneda"]) return response()->json(['message' => 'Todas las cuentas deben ser de la moneda ' . $dto["moneda"] . '.'], 409);

        $cuentasUsar[] = ['cuenta' => $cuenta, 'abonar' => $cuentaRequest['monto']];
      }
    }

    $ahorro = $user->ahorros()->create([
      'categoria' => $dto["categoria"],
      'moneda' => $dto["moneda"],
      'meta_monto' => $dto["meta_monto"],
      'fecha_fin' => $dto["fecha_fin"],
      'descripcion' => $dto["descripcion"] ?? null
    ]);

    foreach ($cuentasUsar as $cuentaUsar) {
      $cuentaUsar['cuenta']->decrement('monto',  $cuentaUsar['abonar']);
      $cuentaUsar['cuenta']->transacciones()->create([
        "tipo" => "deposito",
        "flujo" => "salida",
        "estado" => "completo",
        "fecha_artificial" => Carbon::now()->subHours(5)->format('Y-m-d H:i:s'),
        "monto" => $cuentaUsar['abonar'],
        "origen_id" => $ahorro->id,
        "origen_tipo" => 'ahorro',
      ]);
    }

    return response()->json([
      'message' => 'Ahorro creada con éxito.',
    ], 201);
  }

  static function update($id, $dto)
  {
    $user = JWTAuth::user();

    $ahorro = $user->ahorros->where('id', $id)->first();
    if (!$ahorro) return response()->json(['message' => 'El ahorro no existe.'], 404);
    if ($ahorro->estado != 'en_curso') return response(['message' => 'El ahorro ya no se puede editar por que esta ' . $ahorro->estado . '.'], 409);

    $ahorro->update([
      'categoria' => $dto["categoria"],
      'meta_monto' => $dto["meta_monto"],
      'fecha_fin' => $dto["fecha_fin"],
      'descripcion' => $dto["descripcion"] ?? null
    ]);

    return response()->json([
      'message' => 'Ahorro actualizada con éxito.'
    ], 200);
  }


  static function delete($id)
  {
    $user = JWTAuth::user();

    $ahorro = $user->ahorros->where('id', $id)->first();
    if (!$ahorro) return response()->json(['message' => 'El ahorro no existe.'], 404);
    if ($ahorro->estado != 'en_curso') return response(['message' => 'El ahorro ya no se puede editar por que esta ' . $ahorro->estado . '.'], 409);

    $pathsImgsDelete = [];

    try {
      DB::transaction(function () use ($ahorro, &$pathsImgsDelete) {
        // Obtenemos los movimientos
        Transaccion::where('origen_id', $ahorro->id)
          ->where('origen_tipo', 'ahorro')
          ->where('tipo', 'deposito')
          ->get()
          ->each(function ($movimiento) use (&$pathsImgsDelete) {
            if ($movimiento->flujo == "entrada") $movimiento->cuenta->decrement('monto', $movimiento->monto);
            else $movimiento->cuenta->increment('monto', $movimiento->monto);

            $pathsImgsDelete = array_merge($pathsImgsDelete, $movimiento->archivos()->pluck('archivo_path')->toArray());
            $movimiento->delete();
          });

        // Eliminar compromiso
        $ahorro->delete();
      });

      // Eliminar todas las rutas de imagenes
      UtilFile::eliminarMultiples($pathsImgsDelete);
    } catch (\Exception $e) {
      return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
    }

    return response()->json([
      'message' => 'Ahorro eliminado con éxito.'
    ], 200);
  }

  static function changeState($id)
  {
    $user = JWTAuth::user();

    $ahorro = $user->ahorros->where('id', $id)->first();
    if (!$ahorro) return response()->json(['message' => 'El ahorro no existe.'], 404);
    if ($ahorro->estado != 'en_curso') return response(['message' => 'El estado del ahorro ya no se puede editar por que esta ' . $ahorro->estado . '.'], 409);
    if ($ahorro->meta_monto > $ahorro->abonos->sum('monto')) return response(['message' => 'Aun no se ha llegado a la meta del monto del ahorro'], 409);

    $ahorro->update(['estado' => 'completo']);

    return response()->json(['message' => "El ahorro se completo correctamente."], 200);
  }

  static function getAll()
  {
    $user = JWTAuth::user();

    $ahorros = $user->ahorros()->orderBy('created_at', 'desc')->get()->map(function ($q) {
      $movimientos = Transaccion::where('origen_id', $q->id)
        ->where('origen_tipo', 'ahorro')
        ->where('tipo', 'deposito')
        ->orderBy('fecha_artificial', 'desc')
        ->get();

      return [
        'id' => $q->id,
        'categoria' => $q->categoria,
        'moneda' => $q->moneda,
        'meta_monto' => $q->meta_monto,
        'fecha_fin' => $q->fecha_fin,
        'estado' => $q->estado,
        'descripcion' => $q->descripcion,
        "movimientos" => $movimientos->map(function ($movimiento) {
          return [
            'id' => $movimiento->id,
            'monto' => $movimiento->monto,
            'flujo' => $movimiento->flujo,
            'fecha_movimiento' => $movimiento->fecha_artificial ?? $movimiento->created_at,
            'descripcion' => $movimiento->descripcion,
            'cuenta' => [
              'id' => $movimiento->cuenta->id,
              'tipo_cuenta' => $movimiento->cuenta->tipo_cuenta,
              'entidad_financiera' => $movimiento->cuenta->entidad_financiera,
              'etiqueta' => $movimiento->cuenta->etiqueta,
              'moneda' => $movimiento->cuenta->moneda,
            ],
            'archivos' => $movimiento->archivos->map(function ($img) {
              return [
                "id" => $img->id,
                "img_path" => $img->archivo_path
              ];
            })
          ];
        })
      ];
    });

    return response()->json([
      'message' => 'Lista de ahorros obtenida con éxito.',
      'lista' => $ahorros
    ], 200);
  }

  static function getById($id)
  {
    $user = JWTAuth::user();

    $ahorro = $user->ahorros()->where('id', $id)->first();
    if (!$ahorro) return response()->json(['message' => 'El ahorro no existe.'], 404);

    $movimientos = Transaccion::where('origen_id', $ahorro->id)
      ->where('origen_tipo', 'ahorro')
      ->where('tipo', 'deposito')
      ->orderBy('fecha_artificial', 'desc')
      ->get();

    $mapped = [
      'id' => $ahorro->id,
      'categoria' => $ahorro->categoria,
      'moneda' => $ahorro->moneda,
      'meta_monto' => $ahorro->meta_monto,
      'fecha_fin' => $ahorro->fecha_fin,
      'estado' => $ahorro->estado,
      'descripcion' => $ahorro->descripcion,
      "movimientos" => $movimientos->map(function ($movimiento) {
        return [
          'id' => $movimiento->id,
          'monto' => $movimiento->monto,
          'fecha_movimiento' => $movimiento->fecha_artificial ?? $movimiento->created_at,
          'descripcion' => $movimiento->descripcion,
          'flujo' => $movimiento->flujo,
          'cuenta' => [
            'id' => $movimiento->cuenta->id,
            'tipo_cuenta' => $movimiento->cuenta->tipo_cuenta,
            'entidad_financiera' => $movimiento->cuenta->entidad_financiera,
            'etiqueta' => $movimiento->cuenta->etiqueta,
            'moneda' => $movimiento->cuenta->moneda,
          ],
          'archivos' => $movimiento->archivos->map(function ($img) {
            return [
              "id" => $img->id,
              "img_path" => $img->archivo_path
            ];
          })
        ];
      })
    ];

    return response()->json($mapped, 200);
  }

  static function createMovimiento($dto)
  {
    $user = JWTAuth::user();

    $ahorro = $user->ahorros->where('id', $dto["ahorro_id"])->first();
    if (!$ahorro) return response()->json(['message' => 'El ahorro no existe.'], 404);
    if ($ahorro->estado != 'en_curso') return response(['message' => 'No se puede registrar el '  . $dto["flujo"] == "entrada" ? 'abono' : 'retiro' . ' por que el ahorro esta ' . $ahorro->estado . '.'], 409);

    $cuenta = $user->cuentas->where('id', $dto["cuenta_id"])->first();

    if (!$cuenta) return response()->json(['message' => 'La cuenta no existe.'], 404);
    if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta esta desactivada.'], 409);
    if ($cuenta->moneda != $ahorro->moneda) return response()->json(['message' => 'La cuenta debe ser de la moneda ' . $ahorro->moneda . ' .'], 409);
    if ($dto["flujo"] == "entrada" && $cuenta->monto < $dto["monto"]) return response()->json(['message' => 'La cuenta no tiene saldo suficiente.'], 409);

    if ($dto["flujo"] == "entrada") $cuenta->decrement('monto', $dto['monto']);
    else $cuenta->increment('monto', $dto['monto']);

    // Registramos el pago
    $transaccion = $cuenta->transacciones()->create([
      "tipo" => "deposito",
      "flujo" => $dto["flujo"] == "entrada" ? "salida" : "entrada",
      "estado" => "completo",
      "monto" => $dto['monto'],
      "origen_id" => $ahorro->id,
      "origen_tipo" => 'ahorro',
      'fecha_artificial' => $dto["fecha_movimiento"] ?? null,
      'descripcion' => $dto["descripcion"] ?? null
    ]);

    // Guardar imagenes
    foreach ($dto["archivos"] ?: [] as $archivo) {
      $path = UtilFile::guardar('ahorros/movimientos', $archivo);
      $transaccion->archivos()->create(['archivo_path' => $path]);
    }

    return response()->json([
      'message' => $dto["flujo"] == "entrada" ? 'Retiro registrado con éxito.' : 'Abono registrado con éxito.'
    ], 201);
  }

  static function updateMovimiento($id, $dto)
  {
    $user = JWTAuth::user();

    $transaccion = Transaccion::where('id', $id)
      ->where('tipo', 'deposito')
      ->where('origen_tipo', 'ahorro')
      ->whereHas('cuenta.users', function ($q) use ($user) {
        $q->where('users.id', $user->id);
      })
      ->first();

    if (!$transaccion) return response()->json(['message' => 'El movimiento no existe.'], 404);

    $ahorro = $user->ahorros()->where('id', $transaccion->origen_id)->first();
    if (!$ahorro) return response()->json(['message' => 'El ' . $transaccion->flujo == "entrada" ? 'retiro' : 'abono' . ' no existe.'], 404);
    if ($ahorro->estado != 'en_curso') return response(['message' => 'No se puede actualizar el ' . $transaccion->flujo == "entrada" ? 'retiro' : 'abono' . ' por que el ahorro esta ' . $ahorro->estado . '.'], 409);

    try {
      DB::transaction(function () use ($dto, $user, $transaccion) {
        // Descontamos el monto del pago a la cuenta relacionada
        if ($transaccion->flujo == "entrada") $transaccion->cuenta->decrement('monto', $transaccion->monto);
        else $transaccion->cuenta->increment('monto', $transaccion->monto);

        // Buscamos la nueva cuenta
        $cuentaNueva = $user->cuentas->where('id', $dto["cuenta_id"])->first();
        if (!$cuentaNueva) throw new \Exception('La cuenta no existe.', 404);
        if ($cuentaNueva->activo == 0) throw new \Exception('La cuenta esta desactivada.', 409);
        if ($transaccion->cuenta->moneda != $cuentaNueva->moneda) throw new \Exception('La cuenta debe ser de la moneda ' . $transaccion->cuenta->moneda . ' .', 409);
        if ($transaccion->flujo == "salida" && $transaccion->cuenta->monto < $dto["monto"]) throw new \Exception('La cuenta no tiene saldo suficiente.', 409);

        // Actualizamos el movimiento
        $transaccion->update([
          'cuenta_id' => $dto["cuenta_id"],
          'monto' => $dto["monto"],
          'fecha_artificial' => $dto["fecha_movimiento"] ?? null,
          'descripcion' => $dto["descripcion"] ?? null
        ]);

        // Agregamos el nuevo monto a la nueva cuenta
        if ($transaccion->flujo == "entrada") $cuentaNueva->increment('monto', $dto["monto"]);
        else $cuentaNueva->decrement('monto', $dto["monto"]);

        // Guardar imagenes
        foreach ($dto["archivos"] ?? [] as $archivo) {
          $path = UtilFile::guardar('ahorros/movimientos', $archivo);
          $transaccion->archivos()->create(['archivo_path' => $path]);
        }

        // Eliminar imagenes
        foreach ($dto["archivos_delete"] ?? [] as $delete_img) {
          $pago_img = $transaccion->archivos()->firstWhere('id', $delete_img);

          if ($pago_img) {
            $isDelete = UtilFile::eliminar($pago_img->archivo_path);
            if ($isDelete) $pago_img->delete();
          }
        }
      });
    } catch (\Exception $e) {
      return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
    }

    return response()->json([
      'message' => $transaccion->flujo == "entrada" ? 'Retiro actualizado con éxito.' : 'Abono actualizado con éxito.'
    ], 200);
  }

  static function deleteMovimiento($id)
  {
    $user = JWTAuth::user();

    $transaccion = Transaccion::where('id', $id)
      ->where('tipo', 'deposito')
      ->where('flujo', 'entrada')
      ->whereHas('cuenta.users', function ($q) use ($user) {
        $q->where('users.id', $user->id);
      })
      ->first();

    if (!$transaccion) return response()->json(['message' => 'El movimiento no existe.'], 404);

    $ahorro = $user->ahorros()->where('id', $transaccion->origen_id)->first();
    if (!$ahorro) return response()->json(['message' => 'El ' . $transaccion->flujo == "entrada" ? 'retiro' : 'abono' . ' no existe.'], 404);
    if ($ahorro->estado != 'en_curso') return response(['message' => 'No se puede actualizar el ' . $transaccion->flujo == "entrada" ? 'retiro' : 'abono' . ' por que el ahorro esta ' . $ahorro->estado . '.'], 409);

    // Eliminamos las imagenes del movimiento
    $transaccion->archivos->each(function ($img) {
      UtilFile::eliminar($img->archivo_path);
      $img->delete();
    });

    // Descontamos o agregamos el monto a la cuenta relacionada
    if ($transaccion->flujo == "entrada") $transaccion->cuenta->decrement('monto', $transaccion->monto);
    else $transaccion->cuenta->increment('monto', $transaccion->monto);

    // Eliminamos el pago
    $transaccion->delete();

    return response()->json([
      'message' => $transaccion->flujo == "entrada" ? 'Retiro eliminado con éxito.' : 'Abono eliminado con éxito.'
    ], 200);
  }
}
