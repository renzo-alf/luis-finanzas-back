<?php

namespace App\Http\Controllers\Compromiso;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CompromisoDTO
{
  static function create(Request $request)
  {
    return Validator::make($request->all(), [
      'cuentas'                => 'required|array|min:1',
      'cuentas.*.id'           => 'required|numeric|distinct',
      'cuentas.*.monto'        => 'required|decimal:0,2|min:0',

      'nombre_persona_entidad' => 'required|string|max:255',
      'telefono'               => 'required|string|max:100',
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

      'nombre_persona_entidad' => 'required|string|max:255',
      'telefono'               => 'required|string|max:100',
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

  static function createCumplido(Request $request)
  {
    return Validator::make($request->all(), [
      'cuenta_id'      => 'required|numeric',
      'compromiso_id'  => 'required|numeric',
      'monto'          => 'required|decimal:0,2|min:0',
      'fecha_cumplido' => 'required|date',
      'descripcion'    => 'nullable|string',    

      'archivos'       => 'nullable|array',
      'archivos.*'     => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png,svg',
    ]);
  }

  static function updateCumplido(Request $request)
  {
    return Validator::make($request->all(), [
      'cuenta_id'         => 'required|numeric',
      'monto'             => 'required|decimal:0,2|min:0',
      'fecha_cumplido'    => 'required|date',
      'descripcion'       => 'nullable|string',

      'archivos'          => 'nullable|array',
      'archivos.*'        => 'file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,jpg,jpeg,png,svg',
      'archivos_delete'   => 'nullable|array',
      'archivos_delete.*' => 'numeric',
    ]);
  }
}
