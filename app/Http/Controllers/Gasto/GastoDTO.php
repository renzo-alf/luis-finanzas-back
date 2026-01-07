<?php

namespace App\Http\Controllers\Gasto;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class GastoDTO
{
  static function create(Request $request)
  {
    return Validator::make($request->all(), [
      'cuentas'         => 'required|array|min:1',
      'cuentas.*.id'    => 'required|numeric|distinct',
      'cuentas.*.monto' => 'required|decimal:0,2|min:0',

      'fecha_gasto'   => 'required|date',
      'monto'           => 'required|decimal:0,2|min:0',
      'categoria'       => 'required|string|max:100',
      'costo_fijo'      => 'nullable|boolean',
      'descripcion'     => 'nullable|string',

      'archivos'        => 'nullable|array',
      'archivos.*'      => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
    ]);
  }

  static function update(Request $request)
  {
    return Validator::make($request->all(), [
      'cuentas'           => 'required|array|min:1',
      'cuentas.*.id'      => 'required|numeric|distinct',
      'cuentas.*.monto'   => 'required|decimal:0,2|min:0',

      'fecha_gasto'     => 'required|date',
      'monto'             => 'required|decimal:0,2|min:0',
      'categoria'         => 'required|string|max:100',
      'costo_fijo'        => 'nullable|boolean',
      'descripcion'       => 'nullable|string',

      'archivos'          => 'nullable|array',
      'archivos.*'        => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
      'archivos_delete'   => 'nullable|array',
      'archivos_delete.*' => 'numeric',
    ]);
  }
}
