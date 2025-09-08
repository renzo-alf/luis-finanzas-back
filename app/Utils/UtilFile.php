<?php
namespace App\Utils;

use Illuminate\Support\Facades\Storage;

class UtilFile
{
  /*
   * Función para guardar imagen en storage/public
   */
  public static function guardar($carpeta, $file)
  {
    // genera un nombre único con timestamp
    $filename = time() . '_' . $file->getClientOriginalName();

    // guarda en storage/app/public/ingresos
    $path = $file->storeAs($carpeta, $filename, 'public');

    // retorna la ruta accesible
    return 'storage/' . $path;
  }

  /*
   * Función para eliminar archivo en storage/public/ingresos
   */
  public static function eliminar($path)
  {
    // $path debe ser algo como "storage/ingresos/archivo.png"
    // o como lo guardaste en la BD.

    // Quitamos el "storage/" porque Storage trabaja desde "app/public"
    $relativePath = str_replace('storage/', '', $path);

    if (Storage::disk('public')->exists($relativePath)) {
      Storage::disk('public')->delete($relativePath);
      return true;
    }

    return false;
  }
}
