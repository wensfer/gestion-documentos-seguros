<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\ArchivoDocumento;
use App\Models\Documento;
use App\Models\HistorialDocumento;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Digitalización de documentos (HU-017; PRD RF-17, RN-14; SOL-16).
 *
 * - Suben archivos el ADM (cualquier documento) y el SEG responsable; el SUPER
 *   solo consulta y descarga.
 * - PDF, JPG o PNG de hasta 10 MB (validado en ArchivoDocumentoRequest).
 * - El archivo se guarda en el disco privado; nunca es accesible por URL pública.
 * - Se calcula su SHA-256: el mismo contenido no se sube dos veces al mismo
 *   documento y sirve para verificar la integridad del respaldo.
 * - Se registra el evento DIGITALIZACION en el historial (RF-10).
 * - Los archivos no se eliminan ni se reemplazan (RN-14).
 */
class DigitalizacionDocumentoService
{
    public const DISCO = 'documentos';

    public function subir(Documento $documento, UploadedFile $archivo, User $usuario, ?string $descripcion = null): ArchivoDocumento
    {
        if (! ($usuario->rol === User::ROL_ADM
            || ($usuario->rol === User::ROL_SEG && $documento->responsable_id === $usuario->id))) {
            throw ReglaNegocioException::sinPermiso('Solo el Administrador o el responsable del documento pueden digitalizarlo.');
        }

        $hash = hash_file('sha256', $archivo->getRealPath());

        if (ArchivoDocumento::query()->where('documento_id', $documento->id)->where('hash_sha256', $hash)->exists()) {
            throw new ReglaNegocioException(
                ReglaNegocioException::ARCHIVO_DUPLICADO,
                'Este archivo ya fue digitalizado para el documento.',
            );
        }

        $extension = strtolower($archivo->getClientOriginalExtension() ?: $archivo->extension());
        $ruta = $archivo->storeAs((string) $documento->id, Str::uuid().'.'.$extension, self::DISCO);

        try {
            return DB::transaction(function () use ($documento, $archivo, $usuario, $descripcion, $hash, $ruta) {
                $registro = ArchivoDocumento::query()->create([
                    'documento_id' => $documento->id,
                    'nombre_original' => mb_substr($archivo->getClientOriginalName(), 0, 255),
                    'ruta' => $ruta,
                    'tipo_mime' => $archivo->getMimeType(),
                    'tamano_bytes' => $archivo->getSize(),
                    'hash_sha256' => $hash,
                    'descripcion' => $descripcion,
                    'usuario_id' => $usuario->id,
                ]);

                HistorialDocumento::query()->create([
                    'documento_id' => $documento->id,
                    'evento' => HistorialDocumento::EVENTO_DIGITALIZACION,
                    'detalle' => [
                        'archivo_id' => $registro->id,
                        'nombre' => $registro->nombre_original,
                        'tipo_mime' => $registro->tipo_mime,
                        'tamano_bytes' => $registro->tamano_bytes,
                    ],
                    'usuario_id' => $usuario->id,
                ]);

                return $registro;
            });
        } catch (Throwable $e) {
            // Si no se pudo registrar, no dejar el archivo huérfano en el disco.
            Storage::disk(self::DISCO)->delete($ruta);
            throw $e;
        }
    }

    /** Comprueba que el archivo guardado coincide con su hash (integridad del respaldo). */
    public function integro(ArchivoDocumento $archivo): bool
    {
        $disco = Storage::disk(self::DISCO);

        return $disco->exists($archivo->ruta)
            && hash_equals($archivo->hash_sha256, hash_file('sha256', $disco->path($archivo->ruta)));
    }
}
