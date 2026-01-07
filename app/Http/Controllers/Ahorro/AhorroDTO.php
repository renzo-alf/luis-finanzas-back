<?php

namespace App\Http\Controllers\Ahorro;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AhorroDTO
{
  static function create(Request $request)
  {
    return Validator::make($request->all(), [
      'categoria'          => 'required|string',
      'moneda'             => 'required|in:soles,dolares',
      'meta_monto'         => 'required|decimal:0,2|min:0.01',
      'fecha_fin'          => 'required|date|after:now',
      'descripcion'        => 'nullable|string',

      'monto_inicial'      => 'nullable|numeric|min:0',
      'cuentas'            => 'required_if:monto_inicial,>,0.1|array|min:1',
      'cuentas.*cuenta_id' => 'required|numeric|distinct',
      'cuentas.*monto'     => 'required|decimal:0,2|min:0.01'
    ], [
      'fecha_fin.after' => 'La fecha final del ahorro debe ser una posterior a la fecha actual.',
    ]);
  }

  static function update(Request $request)
  {
    return Validator::make($request->all(), [
      'categoria'          => 'required|string',
      'meta_monto'         => 'required|decimal:0,2|min:0.01',
      'fecha_fin'          => 'required|date|after:now',
      'descripcion'        => 'nullable|string'
    ]);
  }

  static function createMovimiento(Request $request)
  {
    return Validator::make($request->all(), [
      'flujo'         => 'required|in:entrada,salida',
      'cuenta_id'     => 'required|numeric',
      'ahorro_id'     => 'required|numeric',
      'monto'         => 'required|decimal:0,2|min:0',
      'fecha_movimiento'    => 'nullable|date',
      'descripcion'   => 'nullable|string',

      'archivos'      => 'nullable|array',
      'archivos.*'    => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png,svg'
    ]);
  }

  static function updateMovimiento(Request $request)
  {
    return Validator::make($request->all(), [
      'cuenta_id'         => 'required|numeric',
      'monto'             => 'required|decimal:0,2|min:0',
      'fecha_movimiento'        => 'nullable|date',
      'descripcion'       => 'nullable|string',    

      'archivos'          => 'nullable|array',
      'archivos.*'        => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png,svg',
      'archivos_delete'   => 'nullable|array',
      'archivos_delete.*' => 'numeric'
    ]);
  }
}
