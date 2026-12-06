<?php

namespace App\Models\Contracts;

use App\Models\File;
use App\Models\User;

/**
 * Modelo al que se le pueden adjuntar archivos (tarea, comentario, carpeta, respuesta).
 * Lo implementan junto con el trait HasFiles.
 */
interface FileOwner
{
    /**
     * Proyecto al que pertenece (se guarda en model_has_file.id_project para el módulo
     * de Documentos). null = carpeta de un área de documentos de la empresa (bloque W).
     */
    public function projectId(): ?int;

    /**
     * Si el usuario puede ver al dueño (y por lo tanto sus archivos).
     */
    public function isVisibleTo(User $user): bool;

    /**
     * Nombre corto para mostrar de dónde viene el archivo (ej. "Tarea: Diseñar login").
     */
    public function fileOwnerLabel(): string;

    /**
     * Adjunta un archivo ya guardado (lo implementa el trait HasFiles).
     */
    public function attachFile(File $file): void;
}
