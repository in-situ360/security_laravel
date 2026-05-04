<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MensajesPGChat extends Model
{
    use HasFactory;

    protected $table="mensajes_pg_chat";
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

       // Log::info("AUDIO");
        // Verificar si el archivo existe en la columna 'archive_audio'
        if (!empty($this->attributes['archive_audio'])) {
            // Decodificar el JSON almacenado en la columna 'archive_audio'
            $data = json_decode($this->attributes['archive_audio'], true);

           // Log::info("AUDIO2");

            // Obtener la ruta del archivo desde 'download_link'
            $filePath = isset($data[0]['download_link']) ? $data[0]['download_link'] : $this->attributes['archive_audio'];

            // Verificar que el archivo esté en la ruta correcta
            $storagePath = str_replace('storage/', '', $filePath); // Quitar 'storage/' si está presente
            $fullPath = storage_path('app/public/' . $storagePath); // Obtener la ruta completa del archivo

           
            // Verificar que el archivo exista
            if (file_exists($fullPath)) {
                $fileContent = file_get_contents($fullPath);

             //   Log::info("AUDIO3");
                // Comprobar que el archivo es un MP3
                $mimeType = mime_content_type($fullPath);
                if ($mimeType === 'audio/x-hx-aac-adts') {
                    // Codificar en base64
                    $base64 = base64_encode($fileContent);
                    return $base64;
                } else {
                    return null; // No es un archivo MP3
                }
            } else {
                return null; // Archivo no encontrado
            }
        } else {
            return null; // No hay archivo asociado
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
