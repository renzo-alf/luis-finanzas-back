<?php

namespace App\Http\Controllers\Cuenta;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CuentaDTO
{
  static function create(Request $request)
  {
    return Validator::make($request->all(), [
      'tipo_cuenta'                    => 'required|string|in:digital,efectivo',
      'entidad_financiera'             => 'required_if:tipo_cuenta,digital|string|min:1|max:200',
      'archivo_general_id'             => 'nullable|string|min:1|max:200',
      'etiqueta'                       => 'required_if:tipo_cuenta,digital|string|min:1|max:200',
      'moneda'                         => 'required|string|in:soles,dolares',
      'monto'                          => 'required|decimal:0,2|min:0',
    ], [
      'entidad_financiera.required_if' => 'La entidad financiera es obligatoria para cuentas digitales.', // mensajes personalizados
      'etiqueta.required_if'           => 'La etiqueta es obligatoria para cuentas digitales.',
    ]);
  }

  static function update(Request $request)
  {
    return Validator::make($request->all(), [
      'entidad_financiera'             => 'required_if:tipo_cuenta,digital|string|min:1|max:200|nullable',
      'archivo_general_id'             => 'nullable|string|min:1|max:200',
      'etiqueta'                       => 'required_if:tipo_cuenta,digital|string|min:1|max:200|nullable',
      'monto'                          => 'required|decimal:0,2|min:0',
    ], [
      'entidad_financiera.required_if' => 'La entidad financiera es obligatoria para cuentas digitales.', // mensajes personalizados
      'etiqueta.required_if'           => 'La etiqueta es obligatoria para cuentas digitales.',
    ]);
  }

  static function changeState(Request $request)
  {
    return Validator::make($request->all(), [
      'state' => 'required|boolean'
    ]);
  }

  static function addImgEntidad(Request $request)
  {
    return Validator::make($request->all(), [
      'archivo' => 'required|file|mimes:jpg,jpeg,png,svg,gif,webp',
    ]);
  }
}
