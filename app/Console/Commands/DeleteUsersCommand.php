<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class DeleteUsersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete-users';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Comando para eliminar usuarios en la base de datos';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     */

public function handle()
{
    $users = [
        'adprod.production@gmail.com' => 'users/05202025202251682cc87b6d71a.jpeg',
        'thomas.senez@decathlon.com' => 'users/default.png',
        'pardo.judith2@gmail.com' => 'users/default.png',
        'hrotkob@gmail.com' => 'users/default.png',
        'xavier.mostacero@gmail.com' => 'users/default.png',
        'info@jorgedigitalfoto.com' => 'users/default.png',
        'granangularpro@gmail.com' => 'users/1004202522231868e1823660f05.jpeg',
        'info@susana-sanchez.com' => 'users/061720250925316851186b8d770.jpeg',
        'oliva@olivamakeup.com' => 'users/default.png',
        'brunoschiavi@gmail.com' => 'users/061820251520186852bd1274701.jpeg',
        'onze.sergi@gmail.com' => 'users/1009202513565768e7a309a215a.jpeg',
        'alex.ribas@rimsmobility.com' => 'users/default.png',
        'setolite@gmail.com' => 'users/06262025161757685d569526f05.jpeg',
        'dom@takeuno.com' => 'users/06262025180554685d6fe2cc3ef.jpeg',
        'ivan@tusetstudio.com' => 'users/08132025145837689c8bfde2d98.jpeg',
        'jlcarreteroarbona@gmail.com' => 'users/default.png',
        'delhoyo.ana@gmail.com' => 'users/default.png',
        'gerivmp@gmail.com' => 'users/0617202513283868515166dc71b.jpeg',
        'merlinblazquez@gmail.com' => 'users/default.png',
        'david@digitalshot.es' => 'users/default.png',
        'Irenediaz.photography@gmail.com' => 'users/default.png',
        'amelang.f@gmail.com' => 'users/06262025175827685d6e2342b33.jpeg',
        'cris@musicbus.es' => 'users/052720251356266835a86a7784f.jpeg',
        'info@jvalverdelocutor.com' => 'users/070120251305416863c10520cf3.jpeg',
        'edu@sarcastingbcn.com' => 'users/070420251203006867a6d4bce34.jpeg',
        'info@andreavilallonga.com' => 'users/052720251352406835a788cdb1f.jpeg',
        'ruaudmarion@gmail.com' => 'users/default.png',
        'laia.carreras2512@gmail.com' => 'users/1008202521175468e6b8e29a3db.jpeg',
        'linasrumbutis@gmail.com' => 'users/default.png',
        'nicolascvanzetto@gmail.com' => 'users/default.png',
        'hola@paolachirico.com' => 'users/default.png',
        'rodriguezpradosedgar@gmail.com' => 'users/default.png',
        'ruedafelipe11@gmail.com' => 'users/default.png',
        'benjaminmontesactor@gmail.com' => 'users/default.png',
        'idatte.ae@gmail.com' => 'users/default.png',
        'michel.riviere0410@gmail.com' => 'users/default.png',
        'projetspersos3@gmail.com' => 'users/default.png',
        'idriss.ndiaye@yahoo.fr' => 'users/default.png',
        'daisydorlencourt@gmail.com' => 'users/06242025195150685ae5b61c49b.jpeg',
        'marie.demonmigneau@gmail.com' => 'users/default.png',
        'valentin.motttet@hotmail.com' => 'users/default.png',
        'info@xerintel.es' => 'users/default.png',
        'apple@test.com' => 'users/default.png',
        'admin@admin.com' => 'users/default.png',
    ];

    

    $contador = 0;
    $contadorDefault = 0;

   foreach ($users as $key => $img) {
    if($img == 'users/default.png'){
        $contadorDefault++;
        continue;
    }
    $this->info("Usuario con email {$key} modificado por esta imagen {$img}.");
    $user = User::where('email', $key)->first();
    if ($user) {
        $this->info("Entro en usuario para email {$key}.");
        $user->avatar = $img;
        $this->info("Asignando avatar {$img} al usuario con email {$key}.");
        $user->save();
        $this->info("Usuario con email {$key} modificado por esta imagen {$img} y guardado.");
    }

    $contador++;
   }

   $this->info("Se modificaron {$contador} usuarios.");
   $this->info("Se omitieron {$contadorDefault} usuarios con imagen por defecto.");
}



}