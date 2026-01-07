<?php

namespace App\Http\Controllers\Ingreso;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class IngresoDTO
{
  static function create(Request $request)
  {
    return Validator::make($request->all(), [
      'cuentas'         => 'required|array|min:1',
      'cuentas.*.id'    => 'required|numeric|distinct',
      'cuentas.*.monto' => 'required|decimal:0,2|min:0',

      'fecha_ingreso'   => 'required|date',
      'monto'           => 'required|decimal:0,2|min:0',
      'categoria'       => 'required|string|max:100',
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

      'fecha_ingreso'     => 'required|date',
      'monto'             => 'required|decimal:0,2|min:0',
      'categoria'         => 'required|string|max:100',
      'descripcion'       => 'nullable|string',

      'archivos'          => 'nullable|array',
      'archivos.*'        => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png',
      'archivos_delete'   => 'nullable|array',
      'archivos_delete.*' => 'numeric',
    ]);
  }
}
