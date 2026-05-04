<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
class MensajesChat extends Model
{
    protected $table="mensajes_chat";
    protected $guarded=['id'];
    protected $appends=['urlimagen','urlarchive','pdfbase64','pdfdata','urlarchiveaudio','audiobase64'];


    public function getUrlImagenAttribute($value)
    {
       
        if(!empty($this->attributes['imagen'])) {
            return url('storage/' . $this->attributes['imagen']);
        }

        return null;
       
    }


    public function getUrlArchiveAttribute($value)
    {
       
        if(!empty($this->attributes['archive'])) {


            $data = json_decode($this->attributes['archive'], true);

            
            if (isset($data[0]['download_link'])) {
                $downloadLink = $data[0]['download_link'];
                
               // Log::info($downloadLink);
                return url('storage/' . $downloadLink);
            } else {
                
                //Log::info('no se pudo obtener valor de JSON');
                return url('storage/' . $this->attributes['archive']);
            }


           
        }
        else{
            return null;

        }
        
    }


    public function getUrlArchiveAudioAttribute($value)
    {
       
        if(!empty($this->attributes['archive_audio'])) {


            $data = json_decode($this->attributes['archive_audio'], true);

            
            if (isset($data[0]['download_link'])) {
                $downloadLink = $data[0]['download_link'];
                
               // Log::info($downloadLink);
                return url('storage/' . $downloadLink);
            } else {
                
                //Log::info('no se pudo obtener valor de JSON');
                return url('storage/' . $this->attributes['archive_audio']);
            }


           
        }
        else{
            return null;

        }
        
    }



    public function getAudioBase64Attribute()
    {
        if (empty($this->attributes['archive_audio'])) {
            \Log::warning("No archive_audio found for message ID: " . $this->id);
            return null;
        }
    
        try {
            // Intentar parsear como JSON
            $data = json_decode($this->attributes['archive_audio'], true);
            
            // Si no es JSON vÃ¡lido, usar directamente como ruta
            if (json_last_error() !== JSON_ERROR_NONE) {
                \Log::warning("archive_audio is not valid JSON for message ID: " . $this->id . ". Using as direct path.");
                $filePath = $this->attributes['archive_audio'];
            } else {
                // Obtener la ruta del archivo desde 'download_link'
                $filePath = $data[0]['download_link'] ?? $this->attributes['archive_audio'];
            }
    
            \Log::info("Processing audio for message ID: " . $this->id . ", filePath: " . $filePath);
    
            // Limpiar la ruta: remover 'storage/' si estÃ¡ presente
            $storagePath = str_replace('storage/', '', $filePath);
            $fullPath = storage_path('app/public/' . $storagePath);
    
            \Log::info("Full path: " . $fullPath . ", Exists: " . (file_exists($fullPath) ? 'yes' : 'no'));
    
            // Verificar que el archivo exista
            if (!file_exists($fullPath)) {
                \Log::warning("Audio file not found at path: " . $fullPath);
                return null;
            }
    
            // Leer el archivo
            $fileContent = file_get_contents($fullPath);
            if ($fileContent === false) {
                \Log::error("Failed to read audio file at path: " . $fullPath);
                return null;
            }
    
            // Verificar MIME type - aceptar mÃºltiples formatos de audio
            $mimeType = mime_content_type($fullPath);
            \Log::info("Audio MIME type: " . $mimeType);
    
            $allowedMimeTypes = [
                'audio/mpeg',                  // MP3
                'audio/mp3',                   // MP3 alternativo
                'audio/x-mp3',                 // MP3 alternativo
                'audio/x-hx-aac-adts',        // AAC ADTS
                'audio/aac',                   // AAC
                'audio/mp4',                   // M4A/AAC
                'audio/webm',                  // WebM
                'audio/wav',                   // WAV
                'audio/x-wav',                 // WAV alternativo
                'video/webm',
                'video/mp4'
            ];
    
            if (!in_array($mimeType, $allowedMimeTypes)) {
                \Log::warning("Audio file has unsupported MIME type: " . $mimeType . " for file: " . $fullPath);
                return null;
            }
    
            // Codificar en base64
            $base64 = base64_encode($fileContent);
            \Log::info("Audio successfully converted to base64 for message ID: " . $this->id . ", size: " . strlen($base64));
            
            return $base64;
    
        } catch (\Exception $e) {
            \Log::error("Error getting audio base64 for message ID: " . $this->id . ". Error: " . $e->getMessage());
            return null;
        }
    }





    public function getPdfBase64Attribute()
    {
        
            // Verificar si el archivo existe en la columna 'archive'
            if (!empty($this->attributes['archive'])) {
                // Decodificar el JSON almacenado en la columna 'archive'
                $data = json_decode($this->attributes['archive'], true);
        
                // Obtener la ruta del archivo desde 'download_link'
                $filePath = isset($data[0]['download_link']) ? $data[0]['download_link'] : $this->attributes['archive'];
        
                // Verificar que el archivo esté en la ruta correcta
                $storagePath = str_replace('storage/', '', $filePath); // Quitar 'storage/' si está presente
                $fullPath = storage_path('app/public/' . $storagePath); // Obtener la ruta completa del archivo
        
                // Verificar que el archivo exista
                if (file_exists($fullPath)) {
                    $fileContent = file_get_contents($fullPath);
        
                    // Comprobar que el archivo es un PDF
                    $mimeType = mime_content_type($fullPath);
                    if ($mimeType === 'application/pdf') {
                        // Codificar en base64
                        $base64 = base64_encode($fileContent);
                        return $base64;
                    } else {
                        return null; // No es un PDF
                    }
                } else {
                    return null; // Archivo no encontrado
                }
            } else {
                return null; // No hay archivo asociado
            }
    }

    public function getPdfDataAttribute(){

        // Verificar si el archivo existe en la columna 'archive'
        if (!empty($this->attributes['archive'])) {
            // Decodificar el JSON almacenado en la columna 'archive'
            $data = json_decode($this->attributes['archive'], true);


            // Verificar si existe el nombre y tamaño del archivo en los datos decodificados
            if (isset($data[0]['original_name']) && isset($data[0]['file_size'])) {
                return [
                    'name' => $data[0]['original_name'],
                    'size' => $data[0]['file_size']
                ];
            } else {
                return null; // No se encontraron los datos requeridos
            }
        
        }
        else {
            return null; // No hay archivo asociado
        }

    }



}
