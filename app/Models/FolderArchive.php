<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class FolderArchive extends Model
{
    use HasFactory;
    protected $table="folder_archives";
    protected $guarded=['id'];
    protected $primaryKey="id";

    protected $fillable=["name","archive","project_id","folder_id","available","link_value","link_name"];

    protected $appends=["thevalue","thetype"];

    public function getTheValueAttribute($value)
    {

        // Si es link, devuelve el link tal cual (o como necesites)
            $linkValue = $this->attributes['link_value'] ?? null;
            if (!empty($linkValue)) {
                return $linkValue;
            }
       
        if(!empty($this->attributes['archive'])) {


            $data = json_decode($this->attributes['archive'], true);

            
            if (isset($data[0]['download_link'])) {
                $downloadLink = $data[0]['download_link'].'#t=0.001';
                
                Log::info($downloadLink);
                return url('storage/' . $downloadLink);
            } else {
                
                Log::info('no se pudo obtener valor de JSON');
                return url('storage/' . $this->attributes['value']);
            }


           
        }
        else{
            return 'EMPTY_ROUTE_ARCHIVE';
        }
        
    }


    public function getTheTypeAttribute($value)
    {
       $result='PDF';

       // Si tiene link_value -> es un link
    $linkValue = $this->attributes['link_value'] ?? null;
    if (!empty($linkValue)) {
        return 'link';
    }
        if(!empty($this->attributes['archive']) ) {

            $data = json_decode($this->attributes['archive'], true);
            $downloadLink = $data[0]['download_link'];
            
            $extension = pathinfo($downloadLink, PATHINFO_EXTENSION);
            // Creamos un array con las extensiones de video y de imagen
            $extensionesVideo = ['mp4', 'mov', 'avi', 'mkv']; // Puedes agregar más extensiones si lo necesitas
            $extensionesImagen = ['jpg', 'jpeg', 'png', 'gif', 'bmp']; // Puedes agregar más extensiones si lo necesitas


            
            // Verificamos si la extensión pertenece a un video
            if (in_array(strtolower($extension), $extensionesVideo)) {
                $result='video';
            } 
            // Verificamos si la extensión pertenece a una imagen
            elseif (in_array(strtolower($extension), $extensionesImagen)) {
                $result='imagen';
            } 
            // Si no coincide con ninguna de las extensiones anteriores, podría ser otro tipo de archivo
            else {
                $result='PDF';
            }

            return $result;


           
        }
        else{
            $result='link';
            return $result;
        }
        
    }



    

}
