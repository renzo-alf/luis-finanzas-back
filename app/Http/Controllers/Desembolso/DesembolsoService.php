<?php

namespace App\Http\Controllers\Desembolso;

use App\Models\ArchivosGenerales;
use App\Models\Transaccion;
use App\Utils\DecimalUtil;
use App\Utils\UtilFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

class DesembolsoService
{
  static function create($dto)
  {
    if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($dto["cuentas"], 'monto')), $dto["monto"])) {
      return response()->json(['message' => 'El monto ' . ($dto["tipo"] == 'prestamo' ? 'del prestamo' : 'de la inversión') . ' no coincide con el monto total de las cuentas.'], 409);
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

    // Crear el desembolso
    $desembolso = $user->desembolsos()->create([
      'tipo'                   => $dto["tipo"],
      'nombre_persona_entidad' => $dto["nombre_persona_entidad"],
      'telefono'               => $dto["telefono"],
      'categoria'              => $dto["categoria"] ?? null,
      'monto'                  => $dto["monto"],
      'fecha_inicio'           => $dto["fecha_inicio"],
      'fecha_fin'              => $dto["fecha_fin"],
      'detalle'                => $dto["detalle"] ?? null,
    ]);

    foreach ($cuentasUsar as $cuentaUsar) {
      $cuentaUsar['cuenta']->decrement('monto',  $cuentaUsar['monto']);
      $cuentaUsar['cuenta']->transacciones()->create([
        "tipo" => "inicio",
        "flujo" => "salida",
        "estado" => "completo",
        "monto" => $cuentaUsar['monto'],
        "origen_id" => $desembolso->id,
        "origen_tipo" => $dto["tipo"] == 'prestamo' ? 'prestamo' : 'inversion',
      ]);
    }

    foreach ($dto["archivos"] ?? [] as $archivo) {
      $path = UtilFile::guardar('desembolsos', $archivo);
      ArchivosGenerales::create([
        'tabla_nombre' => 'desembolsos',
        'tabla_element_id' => $desembolso->id,
        'archivo_path' => $path
      ]);
    }

    return response()->json([
      'message' => 'Desembolso registrado con éxito.',
    ], 201);
  }

  static function update($id, $dto)
  {
    $user = JWTAuth::user();

    if (!DecimalUtil::iguales(DecimalUtil::sumarLista(array_column($dto["cuentas"], 'monto')), $dto["monto"])) {
      return response()->json(['message' => 'El monto ' . ($dto["tipo"] == 'prestamo' ? 'del prestamo' : 'de la inversión') . ' no coincide con el monto total de las cuentas.'], 409);
    }

    $desembolso = $user->desembolsos()->where('id', $id)->first();
    if (!$desembolso) return response()->json(['message' => 'El desembolso no existe.'], 404);
    if ($desembolso->estado != 'en_curso') return response(['message' => 'El desembolso ya no se puede editar por que esta ' . $desembolso->estado . '.'], 409);

    try {
      DB::transaction(function () use ($dto, $user, $desembolso) {
        Transaccion::where('origen_id', $desembolso->id)
          ->where('origen_tipo', $dto["tipo"] == 'prestamo' ? 'prestamo' : 'inversion')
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

        // Actualizar desembolso
        $desembolso->update([
          'tipo'                   => $dto["tipo"],
          'nombre_persona_entidad' => $dto["nombre_persona_entidad"],
          'telefono'               => $dto["telefono"],
          'categoria'              => $dto["categoria"] ?? null,
          'monto'                  => $dto["monto"],
          'fecha_inicio'           => $dto["fecha_inicio"],
          'fecha_fin'              => $dto["fecha_fin"],
          'detalle'                => $dto["detalle"] ?? null,
        ]);

        foreach ($cuentasUsar as $cuentaUsar) {
          $cuentaUsar['cuenta']->decrement('monto',  $cuentaUsar['monto']);
          $cuentaUsar['cuenta']->transacciones()->create([
            "tipo" => "inicio",
            "flujo" => "salida",
            "estado" => "completo",
            "monto" => $cuentaUsar['monto'],
            "origen_id" => $desembolso->id,
            "origen_tipo" => $dto["tipo"] == 'prestamo' ? 'prestamo' : 'inversion',
          ]);
        }

        foreach ($dto["archivos"] ?? [] as $archivo) {
          $path = UtilFile::guardar('desembolsos', $archivo);
          ArchivosGenerales::create([
            'tabla_nombre' => 'desembolsos',
            'tabla_element_id' => $desembolso->id,
            'archivo_path' => $path
          ]);
        }

        // Eliminar imagenes
        foreach ($dto["archivos_delete"] ?? [] as $delete_img) {
          $archivo = ArchivosGenerales::where('id', $delete_img)
            ->where('tabla_nombre', 'desembolsos')
            ->where('tabla_element_id', $desembolso->id)->first();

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
      'message' => 'Desembolso actualizado con éxito.'
    ], 200);
  }

  static function delete($id)
  {
    $user = JWTAuth::user();

    $desembolso = $user->desembolsos()->where('id', $id)->first();
    if (!$desembolso) return response()->json(['message' => 'El desembolso no existe.'], 404);
    if ($desembolso->estado != 'en_curso') return response(['message' => 'El desembolso no se puede eliminar por que esta ' . $desembolso->estado . '.'], 409);

    $pathsImgsDelete = [];

    try {
      DB::transaction(function () use ($desembolso, &$pathsImgsDelete) {
        Transaccion::where('origen_id', $desembolso->id)
          ->where('origen_tipo', $desembolso->tipo == 'prestamo' ? 'prestamo' : 'inversion')
          ->where('tipo', 'inicio')
          ->get()
          ->each(function ($transaccion) {
            $transaccion->cuenta->increment('monto', $transaccion->monto);
            $transaccion->delete();
          });

        // Rutas de imagenes
        $pathsImgsDelete = ArchivosGenerales::where('tabla_nombre', 'desembolsos')
          ->where('tabla_element_id', $desembolso->id)
          ->pluck('archivo_path')
          ->toArray();

        // Eliminamos las imagenes de la bd
        ArchivosGenerales::where('tabla_nombre', 'desembolsos')
          ->where('tabla_element_id', $desembolso->id)
          ->delete();
        
        // Obtenemos los pagos
        Transaccion::where('origen_id', $desembolso->id)
          ->where('origen_tipo', $desembolso->tipo == 'prestamo' ? 'prestamo' : 'inversion')
          ->where('tipo', 'deposito')
          ->where('flujo', 'entrada')
          ->get()
          ->each(function($pago) use (&$pathsImgsDelete) {
            $pago->cuenta->decrement('monto', $pago->monto);
            $pathsImgsDelete = array_merge($pathsImgsDelete, $pago->archivos()->pluck('archivo_path')->toArray());
            $pago->delete();
          });

        // Eliminar gasto
        $desembolso->delete();
      });

      // Eliminar todas las rutas de imagenes
      UtilFile::eliminarMultiples($pathsImgsDelete);
    } catch (\Exception $e) {
      return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 400);
    }

    return response()->json([
      'message' => ($desembolso->tipo == "prestamo" ? "Prestamo" : "Inversión") . ' eliminado con éxito.'
    ], 200);
  }

  static function changeState($id)
  {
    $user = JWTAuth::user();

    $desembolso = $user->desembolsos()->where('id', $id)->first();
    if (!$desembolso) return response()->json(['message' => 'El desembolso no existe.'], 404);
    if ($desembolso->estado != 'en_curso') return response(['message' => 'El desembolso ya no se puede editar por que esta ' . $desembolso->estado . '.'], 409);

    $transacciones = Transaccion::where('origen_id', $desembolso->id)
      ->where('origen_tipo', $desembolso->tipo == "prestamo" ? "prestamo" : "inversion")
      ->where('tipo', 'deposito')
      ->get();

    $estado = $desembolso->monto > $transacciones->sum('monto') ? "perdido" : "completo";
    $desembolso->update(['estado' => $estado]);

    return response()->json([
      'message' => "El desembolso se cambio de estado correctamente."
    ], 200);
  }

  static function getAll(Request $request)
  {
    $user = JWTAuth::user();

    $ingresos = $user->desembolsos()->when($request->filled('tipo'), function ($query) use ($request) {
      $query->where('tipo', $request->tipo); // prestamo o inversion
    })
      ->orderBy('fecha_inicio', 'desc')->get()->map(function ($q) use ($request) {
        $transacciones_de_desembolsos = Transaccion::where('origen_id', $q->id)
          ->where('origen_tipo', $request->tipo == 'prestamo' ? 'prestamo' : 'inversion')
          ->where('tipo', 'inicio')
          ->get();

        $archivos = ArchivosGenerales::where('tabla_nombre', 'desembolsos')
          ->where('tabla_element_id', $q->id)->get();

        $pagos = Transaccion::where('origen_id', $q->id)
          ->where('origen_tipo', $request->tipo == 'prestamo' ? 'prestamo' : 'inversion')
          ->where('tipo', 'deposito')
          ->where('flujo', 'entrada')
          ->orderBy('fecha_artificial', 'desc')
          ->get();

        return [
          'id' => $q->id,
          "tipo" => $q->tipo,
          "nombre_persona_entidad" => $q->nombre_persona_entidad,
          "telefono" => $q->telefono,
          "categoria" => $q->categoria,
          "monto" => $q->monto,
          "fecha_inicio" => $q->fecha_inicio,
          "fecha_fin" => $q->fecha_fin,
          "estado" => $q->estado,
          "detalle" => $q->detalle,
          "cuentas" => $transacciones_de_desembolsos->map(function ($transaccion) {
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
          "pagos" => $pagos->map(function ($pago) {
            return [
              "id" => $pago->id,
              "cuenta_id" => $pago->cuenta_id,
              "monto" => $pago->monto,
              "fecha_pago" => $pago->fecha_artificial,
              "descripcion" => $pago->descripcion,
              "archivos" => $pago->archivos->map(function ($file) {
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
      'message' => 'Lista de desembolsos obtenida con éxito.',
      'lista' => $ingresos
    ], 200);
  }

  static function getById($id)
  {
    $user = JWTAuth::user();

    $desembolso = $user->desembolsos()->where('id', $id)->first();
    if (!$desembolso) return response()->json(['message' => 'El desembolso no existe.'], 404);

    $transacciones_de_desembolsos = Transaccion::where('origen_id', $desembolso->id)
      ->where('origen_tipo', $desembolso->tipo == 'prestamo' ? 'prestamo' : 'inversion')
      ->where('tipo', 'inicio')
      ->get();

    $archivos = ArchivosGenerales::where('tabla_nombre', 'desembolsos')
      ->where('tabla_element_id', $desembolso->id)->get();

    $pagos = Transaccion::where('origen_id', $desembolso->id)
      ->where('origen_tipo', $desembolso->tipo == 'prestamo' ? 'prestamo' : 'inversion')
      ->where('tipo', 'deposito')
      ->where('flujo', 'entrada')
      ->orderBy('fecha_artificial', 'desc')
      ->get();

    $mapped = [
      'id' => $desembolso->id,
      "tipo" => $desembolso->tipo,
      "nombre_persona_entidad" => $desembolso->nombre_persona_entidad,
      "telefono" => $desembolso->telefono,
      "categoria" => $desembolso->categoria,
      "monto" => $desembolso->monto,
      "fecha_inicio" => $desembolso->fecha_inicio,
      "fecha_fin" => $desembolso->fecha_fin,
      "estado" => $desembolso->estado,
      "detalle" => $desembolso->detalle,
      "cuentas" => $transacciones_de_desembolsos->map(function ($transaccion) {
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
      "pagos" => $pagos->map(function ($pago) {
        return [
          "id" => $pago->id,
          "cuenta_id" => $pago->cuenta_id,
          "monto" => $pago->monto,
          "fecha_pago" => $pago->fecha_artificial,
          "descripcion" => $pago->descripcion,
          "archivos" => $pago->archivos->map(function ($file) {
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

  static function createPago($dto)
  {
    $user = JWTAuth::user();

    $desembolso = $user->desembolsos()->where('id', $dto["desembolso_id"])->first();
    if (!$desembolso) return response()->json(['message' => 'El desembolso no existe.'], 404);
    if ($desembolso->estado != 'en_curso') return response(['message' => 'No se puede registrar el pago por que el desembolso esta ' . $desembolso->estado . '.'], 409);

    $cuenta = $user->cuentas->where('id', $dto["cuenta_id"])->first();

    if (!$cuenta) return response()->json(['message' => 'La cuenta no existe.'], 404);
    if ($cuenta->activo == 0) return response()->json(['message' => 'La cuenta esta desactivada.'], 409);

    $transaccion = Transaccion::where('origen_id', $desembolso->id)
      ->where('origen_tipo', $desembolso->tipo == 'prestamo' ? 'prestamo' : 'inversion')
      ->where('tipo', 'inicio')
      ->first();
    if (!$transaccion || $transaccion->cuenta->moneda != $cuenta->moneda) return response()->json(['message' => 'La cuenta debe ser de la moneda ' . $transaccion->cuenta->moneda . ' .'], 409);

    // Incrementamos el monto del pago a la cuenta
    $cuenta->increment('monto', $dto['monto']);

    // Registramos el pago
    $transaccion = $cuenta->transacciones()->create([
      "tipo" => "deposito",
      "flujo" => "entrada",
      "estado" => "completo",
      "monto" => $dto['monto'],
      "origen_id" => $desembolso->id,
      "origen_tipo" => $desembolso->tipo == 'prestamo' ? 'prestamo' : 'inversion',
      'fecha_artificial' => $dto["fecha_pago"],
      'descripcion' => $dto["descripcion"] ?? null
    ]);

    // Guardar imagenes
    foreach ($dto["archivos"] ?: [] as $archivo) {
      $path = UtilFile::guardar('desembolsos/pagos', $archivo);
      $transaccion->archivos()->create(['archivo_path' => $path]);
    }

    return response()->json([
      'message' => 'Pago registrado con éxito.'
    ], 201);
  }

  static function updatePago($id, $dto)
  {
    $user = JWTAuth::user();

    $desembolso = $user->desembolsos()->where('id', $dto["desembolso_id"])->first();
    if (!$desembolso) return response()->json(['message' => 'El pago no existes.'], 404);
    if ($desembolso->estado != 'en_curso') return response(['message' => 'No se puede actualizar el pago por que el desembolso esta ' . $desembolso->estado . '.'], 409);

    $transaccion = Transaccion::where('id', $id)
      ->where('tipo', 'deposito')
      ->where('origen_id', $desembolso->id)
      ->where('origen_tipo', $desembolso->tipo == 'prestamo' ? 'prestamo' : 'inversion')
      ->where('flujo', 'entrada')
      ->first();

    if (!$transaccion) return response()->json(['message' => 'El pago no existe.'], 404);

    try {
      DB::transaction(function () use ($dto, $user, $transaccion, $desembolso) {
        // Descontamos el monto del pago a la cuenta relacionada
        $transaccion->cuenta->decrement('monto', $transaccion->monto);

        // Buscamos la nueva cuenta
        $cuentaNueva = $user->cuentas->where('id', $dto["cuenta_id"])->first();
        if (!$cuentaNueva) throw new \Exception('La cuenta no existe.', 404);
        if ($cuentaNueva->activo == 0) throw new \Exception('La cuenta esta desactivada.', 409);
        if ($transaccion->cuenta->moneda != $cuentaNueva->moneda) throw new \Exception('La cuenta debe ser de la moneda ' . $transaccion->cuenta->moneda . ' .', 409);

        // Actualizamos el pago
        $transaccion->update([
          'cuenta_id' => $dto["cuenta_id"],
          'monto' => $dto["monto"],
          'fecha_artificial' => $dto["fecha_pago"],
          'descripcion' => $dto["descripcion"] ?? null
        ]);

        // Agregamos el nuevo monto a la nueva cuenta
        $cuentaNueva->increment('monto', $dto["monto"]);

        // Guardar imagenes
        foreach ($dto["archivos"] ?? [] as $archivo) {
          $path = UtilFile::guardar('desembolsos/pagos', $archivo);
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
      'message' => 'Pago editado con éxito.'
    ], 200);
  }

  static function deletePago($id)
  {
    $user = JWTAuth::user();

    $transaccion = Transaccion::where('id', $id)
      ->where('tipo', 'deposito')
      ->where('flujo', 'entrada')
      ->whereHas('cuenta.users', function ($q) use ($user) {
        $q->where('users.id', $user->id);
      })
      ->first();

    if (!$transaccion) return response()->json(['message' => 'El pago no existe.'], 404);

    $desembolso = $user->desembolsos()->where('id', $transaccion->origen_id)->first();
    if (!$desembolso) return response()->json(['message' => 'El pago no existe.'], 404);
    if ($desembolso->estado != 'en_curso') return response(['message' => 'No se puede actualizar el pago por que el desembolso esta ' . $desembolso->estado . '.'], 409);

    // Eliminamos las imagenes del pago
    $transaccion->archivos->each(function ($img) {
      UtilFile::eliminar($img->archivo_path);
      $img->delete();
    });

    // Descontamos el monto a la cuenta relacionada
    $transaccion->cuenta->decrement('monto', $transaccion->monto);

    // Eliminamos el pago
    $transaccion->delete();

    return response()->json([
      'message' => 'Pago eliminado con éxito.'
    ], 200);
  }
}
