<?php

namespace App\Http\Controllers\Compromiso;

use App\Models\ArchivosGenerales;
use App\Models\Transaccion;
use App\Utils\DecimalUtil;
use App\Utils\UtilFile;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

class CompromisoService
{
  static function create($dto)
  {
    if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($dto["cuentas"], 'monto')), $dto["monto"])) {
      return response()->json(['message' => 'El monto del compromiso no coincide con el monto total de las cuentas.'], 409);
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

    // Crear el compromiso
    $compromiso = $user->compromisos()->create([
      'nombre_persona_entidad' => $dto["nombre_persona_entidad"],
      'telefono'               => $dto["telefono"],
      'monto'                  => $dto["monto"],
      'fecha_inicio'           => $dto["fecha_inicio"],
      'fecha_fin'              => $dto["fecha_fin"],
      'detalle'                => $dto["detalle"] ?? null,
    ]);

    foreach ($cuentasUsar as $cuentaUsar) {
      $cuentaUsar['cuenta']->increment('monto',  $cuentaUsar['monto']);
      $cuentaUsar['cuenta']->transacciones()->create([
        "tipo" => "inicio",
        "flujo" => "entrada",
        "estado" => "completo",
        "monto" => $cuentaUsar['monto'],
        "origen_id" => $compromiso->id,
        "origen_tipo" => 'compromiso',
      ]);
    }

    foreach ($dto["archivos"] ?? [] as $archivo) {
      $path = UtilFile::guardar('compromisos', $archivo);
      ArchivosGenerales::create([
        'tabla_nombre' => 'compromisos',
        'tabla_element_id' => $compromiso->id,
        'archivo_path' => $path
      ]);
    }

    return response()->json([
      'message' => 'Compromiso registrado con éxito.',
    ], 201);
  }

  static function update($id, $dto)
  {
    $user = JWTAuth::user();

    if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($dto["cuentas"], 'monto')), $dto["monto"])) {
      return response()->json(['message' => 'El monto ' . ($dto["tipo"] == 'prestamo' ? 'del prestamo' : 'de la inversión') . ' no coincide con el monto total de las cuentas.'], 409);
    }

    $compromiso = $user->compromisos()->where('id', $id)->first();
    if (!$compromiso) return response()->json(['message' => 'El compromiso no existe.'], 404);
    if ($compromiso->estado != 'en_curso') return response(['message' => 'El compromiso ya no se puede editar por que esta ' . $compromiso->estado . '.'], 409);

    try {
      DB::transaction(function () use ($dto, $user, $compromiso) {
        Transaccion::where('origen_id', $compromiso->id)
          ->where('origen_tipo', 'compromiso')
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

        // Actualizar compromiso
        $compromiso->update([
          'nombre_persona_entidad' => $dto["nombre_persona_entidad"],
          'telefono'               => $dto["telefono"],
          'monto'                  => $dto["monto"],
          'fecha_inicio'           => $dto["fecha_inicio"],
          'fecha_fin'              => $dto["fecha_fin"],
          'detalle'                => $dto["detalle"] ?? null,
        ]);

        foreach ($cuentasUsar as $cuentaUsar) {
          $cuentaUsar['cuenta']->increment('monto',  $cuentaUsar['monto']);
          $cuentaUsar['cuenta']->transacciones()->create([
            "tipo" => "inicio",
            "flujo" => "entrada",
            "estado" => "completo",
            "monto" => $cuentaUsar['monto'],
            "origen_id" => $compromiso->id,
            "origen_tipo" => 'compromiso',
          ]);
        }

        foreach ($dto["archivos"] ?? [] as $archivo) {
          $path = UtilFile::guardar('compromisos', $archivo);
          ArchivosGenerales::create([
            'tabla_nombre' => 'compromisos',
            'tabla_element_id' => $compromiso->id,
            'archivo_path' => $path
          ]);
        }

        // Eliminar imagenes
        foreach ($dto["archivos_delete"] ?? [] as $delete_img) {
          $archivo = ArchivosGenerales::where('id', $delete_img)
            ->where('tabla_nombre', 'compromisos')
            ->where('tabla_element_id', $compromiso->id)->first();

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
      'message' => 'Compromiso actualizado con éxito.'
    ], 200);
  }

  static function delete($id)
  {
    $user = JWTAuth::user();

    $compromiso = $user->compromisos()->where('id', $id)->first();
    if (!$compromiso) return response()->json(['message' => 'El compromiso no existe.'], 404);
    if ($compromiso->estado != 'en_curso') return response(['message' => 'El compromiso no se puede eliminar por que esta ' . $compromiso->estado . '.'], 409);

    $pathsImgsDelete = [];

    try {
      DB::transaction(function () use ($compromiso, &$pathsImgsDelete) {
        Transaccion::where('origen_id', $compromiso->id)
          ->where('origen_tipo', 'compromiso')
          ->where('tipo', 'inicio')
          ->get()
          ->each(function ($transaccion) {
            $transaccion->cuenta->decrement('monto', $transaccion->monto);
            $transaccion->delete();
          });

        // Rutas de imagenes
        $pathsImgsDelete = ArchivosGenerales::where('tabla_nombre', 'compromisos')
          ->where('tabla_element_id', $compromiso->id)
          ->pluck('archivo_path')
          ->toArray();

        // Eliminamos las imagenes de la bd
        ArchivosGenerales::where('tabla_nombre', 'compromisos')
          ->where('tabla_element_id', $compromiso->id)
          ->delete();

        // Obtenemos los pagos
        Transaccion::where('origen_id', $compromiso->id)
          ->where('origen_tipo', 'compromiso')
          ->where('tipo', 'deposito')
          ->where('flujo', 'salida')
          ->get()
          ->each(function ($pago) use (&$pathsImgsDelete) {
            $pago->cuenta->increment('monto', $pago->monto);
            $pathsImgsDelete = array_merge($pathsImgsDelete, $pago->archivos()->pluck('archivo_path')->toArray());
            $pago->delete();
          });

        // Eliminar compromiso
        $compromiso->delete();
      });

      // Eliminar todas las rutas de imagenes
      UtilFile::eliminarMultiples($pathsImgsDelete);
    } catch (\Exception $e) {
      return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
    }

    return response()->json([
      'message' => 'Compromiso eliminado con éxito.'
    ], 200);
  }

  static function changeState($id)
  {
    $user = JWTAuth::user();

    $compromiso = $user->compromisos()->where('id', $id)->first();
    if (!$compromiso) return response()->json(['message' => 'El compromiso no existe.'], 404);
    if ($compromiso->estado != 'en_curso') return response(['message' => 'El compromiso ya no se puede editar por que esta ' . $compromiso->estado . '.'], 409);

    $transacciones = Transaccion::where('origen_id', $compromiso->id)
      ->where('origen_tipo', "compromiso")
      ->where('tipo', 'deposito')
      ->get();

    $estado = $compromiso->monto > $transacciones->sum('monto') ? "perdido" : "completo";
    $compromiso->update(['estado' => $estado]);

    return response()->json([
      'message' => "El compromiso se cambio de estado correctamente."
    ], 200);
  }

  static function getAll()
  {
    $user = JWTAuth::user();

    $compromisos = $user->compromisos()->orderBy('fecha_inicio', 'desc')->get()->map(function ($q) {
      $transacciones_de_compromiso = Transaccion::where('origen_id', $q->id)
        ->where('origen_tipo', 'compromiso')
        ->where('tipo', 'inicio')
        ->get();

      $archivos = ArchivosGenerales::where('tabla_nombre', 'compromisos')
        ->where('tabla_element_id', $q->id)->get();

      $cumplidos = Transaccion::where('origen_id', $q->id)
        ->where('origen_tipo', 'compromiso')
        ->where('tipo', 'deposito')
        ->where('flujo', 'salida')
        ->orderBy('fecha_artificial', 'desc')
        ->get();

      return [
        "id" => $q->id,
        "nombre_persona_entidad" => $q->nombre_persona_entidad,
        "telefono" => $q->telefono,
        "monto" => $q->monto,
        "fecha_inicio" => $q->fecha_inicio,
        "fecha_fin" => $q->fecha_fin,
        "estado" => $q->estado,
        "detalle" => $q->detalle,
        "cuentas" => $transacciones_de_compromiso->map(function ($transaccion) {
          return [
            'id' => $transaccion->cuenta->id,
            'tipo_cuenta' => $transaccion->cuenta->tipo_cuenta,
            'entidad_financiera' => $transaccion->cuenta->entidad_financiera,
            'etiqueta' => $transaccion->cuenta->etiqueta,
            'moneda' => $transaccion->cuenta->moneda,
            'detalle' => [
              "id" => $transaccion->id,
              "monto" => $transaccion->monto
            ]
          ];
        }),
        "cumplidos" => $cumplidos->map(function ($cumplido) {
          return [
            "id" => $cumplido->id,
            "cuenta_id" => $cumplido->cuenta_id,
            "monto" => $cumplido->monto,
            "fecha_cumplido" => $cumplido->fecha_artificial,
            "descripcion" => $cumplido->descripcion,
            "archivos" => $cumplido->archivos->map(function ($file) {
              return [
                "id" => $file->id,
                "img_path" => $file->archivo_path
              ];
            })
          ];
        }),
        "archivos" => $archivos->map(function ($archivo) {
          return [
            "id" => $archivo->id,
            "img_path" => $archivo->archivo_path
          ];
        })
      ];
    });

    return response()->json([
      'message' => 'Lista de compromisos obtenida con éxito.',
      'lista' => $compromisos
    ], 200);
  }

  static function getById($id)
  {
    $user = JWTAuth::user();

    $compromiso = $user->compromisos()->where('id', $id)->first();
    if (!$compromiso) return response()->json(['message' => 'El compromiso no existe.'], 404);

    $transacciones_de_compromiso = Transaccion::where('origen_id', $compromiso->id)
      ->where('origen_tipo', 'compromiso')
      ->where('tipo', 'inicio')
      ->get();

    $archivos = ArchivosGenerales::where('tabla_nombre', 'compromisos')
      ->where('tabla_element_id', $compromiso->id)->get();

    $cumplidos = Transaccion::where('origen_id', $compromiso->id)
      ->where('origen_tipo', 'compromiso')
      ->where('tipo', 'deposito')
      ->where('flujo', 'salida')
      ->orderBy('fecha_artificial', 'desc')
      ->get();

    $mapped = [
      "id" => $compromiso->id,
      "nombre_persona_entidad" => $compromiso->nombre_persona_entidad,
      "telefono" => $compromiso->telefono,
      "monto" => $compromiso->monto,
      "fecha_inicio" => $compromiso->fecha_inicio,
      "fecha_fin" => $compromiso->fecha_fin,
      "estado" => $compromiso->estado,
      "detalle" => $compromiso->detalle,
      "cuentas" => $transacciones_de_compromiso->map(function ($transaccion) {
        return [
          'id' => $transaccion->cuenta->id,
          'tipo_cuenta' => $transaccion->cuenta->tipo_cuenta,
          'entidad_financiera' => $transaccion->cuenta->entidad_financiera,
          'etiqueta' => $transaccion->cuenta->etiqueta,
          'moneda' => $transaccion->cuenta->moneda,
          'detalle' => [
            "id" => $transaccion->id,
            "monto" => $transaccion->monto
          ]
        ];
      }),
      "cumplidos" => $cumplidos->map(function ($cumplido) {
        return [
          "id" => $cumplido->id,
          "cuenta_id" => $cumplido->cuenta_id,
          "monto" => $cumplido->monto,
          "fecha_cumplido" => $cumplido->fecha_artificial,
          "descripcion" => $cumplido->descripcion,
          "archivos" => $cumplido->archivos->map(function ($file) {
            return [
              "id" => $file->id,
              "img_path" => $file->archivo_path
            ];
          })
        ];
      }),
      "archivos" => $archivos->map(function ($archivo) {
        return [
          "id" => $archivo->id,
          "img_path" => $archivo->archivo_path
        ];
      })
    ];

    return response()->json($mapped, 200);
  }

  static function createCumplido($dto)
  {
    $user = JWTAuth::user();

    $compromiso = $user->compromisos()->where('id', $dto["compromiso_id"])->first();
    if (!$compromiso) return response()->json(['message' => 'El compromiso no existe.'], 404);
    if ($compromiso->estado != 'en_curso') return response(['message' => 'No se puede registrar el cumplido por que el compromiso esta ' . $compromiso->estado . '.'], 409);

    $cuenta = $user->cuentas->where('id', $dto["cuenta_id"])->first();

    if (!$cuenta) return response()->json(['message' => 'La cuenta no existe.'], 404);
    if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta esta desactivada.'], 409);

    $transaccion = Transaccion::where('origen_id', $compromiso->id)
      ->where('origen_tipo', 'compromiso')
      ->where('tipo', 'inicio')
      ->first();
    if (!$transaccion || $transaccion->cuenta->moneda != $cuenta->moneda) return response()->json(['message' => 'La cuenta debe ser de la moneda ' . $transaccion->cuentas->moneda . ' .'], 409);

    // Decrementamos el monto del cumplido a la cuenta
    $cuenta->decrement('monto', $dto['monto']);

    // Registramos el cumplido
    $transaccion = $cuenta->transacciones()->create([
      "tipo" => "deposito",
      "flujo" => "salida",
      "estado" => "completo",
      "monto" => $dto['monto'],
      "origen_id" => $compromiso->id,
      "origen_tipo" => 'compromiso',
      'fecha_artificial' => $dto["fecha_cumplido"],
      'descripcion' => $dto["descripcion"] ?? null
    ]);

    // Guardar imagenes
    foreach ($dto["archivos"] ?: [] as $archivo) {
      $path = UtilFile::guardar('compromisos/cumplidos', $archivo);
      $transaccion->archivos()->create(['archivo_path' => $path]);
    }

    return response()->json([
      'message' => 'Cumplido registrado con éxito.'
    ], 201);
  }

  static function updateCumplido($id, $dto)
  {
    $user = JWTAuth::user();

    $transaccion = Transaccion::where('id', $id)
      ->where('tipo', 'deposito')
      ->where('flujo', 'salida')
      ->where('origen_tipo', 'compromiso')
      ->whereHas('cuenta.users', function ($q) use ($user) {
        $q->where('users.id', $user->id);
      })
      ->first();

    if (!$transaccion) return response()->json(['message' => 'El cumplido no existe.'], 404);

    $compromiso = $user->compromisos()->where('id', $transaccion->origen_id)->first();
    if (!$compromiso) return response()->json(['message' => 'El cumplido no existe.'], 404);
    if ($compromiso->estado != 'en_curso') return response(['message' => 'No se puede actualizar el pago por que el compromiso esta ' . $compromiso->estado . '.'], 409);

    try {
      DB::transaction(function () use ($dto, $user, $transaccion, $compromiso) {
        // Incrementamos el monto del cumplido a la cuenta relacionada
        $transaccion->cuenta->increment('monto', $transaccion->monto);

        // Buscamos la nueva cuenta
        $cuentaNueva = $user->cuentas->where('id', $dto["cuenta_id"])->first();
        if (!$cuentaNueva) throw new \Exception('La cuenta no existe.', 404);
        if ($cuentaNueva->activo == 0) throw new \Exception('La cuenta esta desactivada.', 409);
        if ($transaccion->cuenta->moneda != $cuentaNueva->moneda) throw new \Exception('La cuenta debe ser de la moneda ' . $transaccion->cuenta->moneda . ' .', 409);
        if ($cuentaNueva->monto < $dto["monto"]) throw new \Exception('El monto de la cuenta no es suficiente.', 409);

        // Actualizamos el cumplido
        $transaccion->update([
          'cuenta_id' => $dto["cuenta_id"],
          'monto' => $dto["monto"],
          'fecha_artificial' => $dto["fecha_cumplido"],
          'descripcion' => $dto["descripcion"] ?? null
        ]);

        // Decrementamos el nuevo monto a la nueva cuenta
        $cuentaNueva->decrement('monto', $dto["monto"]);

        // Guardar imagenes
        foreach ($dto["archivos"] ?? [] as $archivo) {
          $path = UtilFile::guardar('compromisos/cumplidos', $archivo);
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
      'message' => 'Cumplido editado con éxito.'
    ], 200);
  }

  static function deleteCumplido($id)
  {
    $user = JWTAuth::user();

    $transaccion = Transaccion::where('id', $id)
      ->where('tipo', 'deposito')
      ->where('flujo', 'salida')
      ->where('origen_tipo', 'compromiso')
      ->whereHas('cuenta.users', function ($q) use ($user) {
        $q->where('users.id', $user->id);
      })
      ->first();

    if (!$transaccion) return response()->json(['message' => 'El cumplido no existe.'], 404);

    $compromiso = $user->compromisos()->where('id', $transaccion->origen_id)->first();
    if (!$compromiso) return response()->json(['message' => 'El cumplido no existe.'], 404);
    if ($compromiso->estado != 'en_curso') return response(['message' => 'No se puede actualizar el pago por que el compromiso esta ' . $compromiso->estado . '.'], 409);

    // Eliminamos las imagenes del cumplido
    $transaccion->archivos->each(function ($img) {
      UtilFile::eliminar($img->archivo_path);
      $img->delete();
    });

    // Incrementamos el monto a la cuenta relacionada
    $transaccion->cuenta->increment('monto', $transaccion->monto);

    // Eliminamos el cumplido
    $transaccion->delete();

    return response()->json([
      'message' => 'Cumplido eliminado con éxito.'
    ], 200);
  }
}
