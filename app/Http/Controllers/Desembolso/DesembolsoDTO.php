<?php

namespace App\Http\Controllers\Desembolso;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DesembolsoDTO
{
  static function create(Request $request)
  {
    return Validator::make($request->all(), [
      'cuentas'                => 'required|array|min:1',
      'cuentas.*.id'           => 'required|numeric|distinct',
      'cuentas.*.monto'        => 'required|decimal:0,2|min:0',

      'tipo'                   => 'required|string|in:prestamo,inversion',
      'nombre_persona_entidad' => 'required|string|max:255',
      'telefono'               => 'required|string|max:100',
      'categoria'              => 'required_if:tipo,inversion|string|max:255',
      'monto'                  => 'required|decimal:0,2|min:0',
      'fecha_inicio'           => 'required|date',
      'fecha_fin'              => 'required|date|after_or_equal:fecha_inicio',
      'detalle'                => 'nullable|string',

      'archivos'               => 'nullable|array',
      'archivos.*'             => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png,svg',
    ]);
  }

  static function update(Request $request)
  {
    return Validator::make($request->all(), [
      'cuentas'                => 'required|array|min:1',
      'cuentas.*.id'           => 'required|numeric|distinct',
      'cuentas.*.monto'        => 'required|decimal:0,2|min:0',

      'tipo'                   => 'required|in:prestamo,inversion',
      'nombre_persona_entidad' => 'required|string|max:255',
      'telefono'               => 'required|string|max:100',
      'categoria'              => 'required_if:tipo,inversion|string|max:255',
      'monto'                  => 'required|decimal:0,2|min:0',
      'fecha_inicio'           => 'required|date',
      'fecha_fin'              => 'required|date|after_or_equal:fecha_inicio',
      'detalle'                => 'nullable|string',

      'archivos'               => 'nullable|array',
      'archivos.*'             => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png,svg',
      'archivos_delete'        => 'nullable|array',
      'archivos_delete.*'      => 'numeric',
    ]);
  }

  static function createPago(Request $request)
  {
    return Validator::make($request->all(), [
      'cuenta_id'     => 'required|numeric',
      'desembolso_id' => 'required|numeric',
      'monto'         => 'required|decimal:0,2|min:0',
      'fecha_pago'    => 'required|date',
      'descripcion'   => 'nullable|string',    

      'archivos'      => 'nullable|array',
      'archivos.*'    => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png,svg'
    ]);
  }

  static function updatePago(Request $request)
  {
    return Validator::make($request->all(), [
      'desembolso_id'     => 'required|numeric',
      'cuenta_id'         => 'required|numeric',
      'monto'             => 'required|decimal:0,2|min:0',
      'fecha_pago'        => 'required|date',
      'descripcion'       => 'nullable|string',    

      'archivos'          => 'nullable|array',
      'archivos.*'        => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png,svg',
      'archivos_delete'   => 'nullable|array',
      'archivos_delete.*' => 'numeric'
    ]);
  }
}
