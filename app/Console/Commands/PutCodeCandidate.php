<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PutCodeCandidate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:put-code-candidate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'poner codigo a candidato';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $department_id = 28;
        $values = [];

        $tabla = 'data_migration';
        $data_full = DB::table($tabla)->orderBy('id')->chunk(10000, function ($data) use (&$values,$department_id,$tabla) {
            foreach($data as $index => $item){

                $electoralCategoryId = NULL;
                $nombreCorporacion = mb_strtolower($item->nombre_corporacion);
                if($nombreCorporacion == 'alcalde'){
                    $electoralCategoryId = 4;
                }elseif($nombreCorporacion == 'concejo'){
                    $electoralCategoryId = 2;
                }elseif($nombreCorporacion == 'gobernador'){
                    $electoralCategoryId = 1;
                }elseif($nombreCorporacion == 'asamblea'){
                    $electoralCategoryId = 3;
                }elseif($nombreCorporacion == 'jal'){
                    $electoralCategoryId = 5;
                }

                $cityName = $item->nombre_municipio;

                $city = DB::table('cities2')->where([['department_id',$department_id],['name_mgr',$cityName]])->select('id')->first();

                if($city){

                    $place = DB::table('places_electoral')->where([['department_id',$department_id],['city_id',$city->id],['zone_code',$item->codigo_zona],['place_code',$item->codigo_puesto]])->select('id')->first();

                    if(!$place){ 
                        $placeId = DB::table('places_electoral')->insertGetId([
                            'department_id' => $department_id,
                            'city_id' => $city->id,
                            'zone_code' => $item->codigo_zona,
                            'place_code' => $item->codigo_puesto,
                            'place_name' => $item->nombre_puesto,
                        ]);
                    }else{
                        $placeId = $place->id;
                    }
                    
                    array_push($values,[
                        'zone_code' => $item->codigo_zona,
                        'voting_table_number' => $item->mesa,
                        'commune_code' => $item->codigo_comuna,
                        'commune_name' => mb_strtolower($item->nombre_comuna) == 'null' ? null : $item->nombre_comuna,
                        'electoral_party_code' => $item->codigo_partido,
                        'electoral_party_name' => $item->nombre_partido,
                        'candidate_name' => $item->nombre_candidato,
                        'total_votes' => $item->total_votos,
                        'electoral_category_id' => $electoralCategoryId,
                        'department_id' => $department_id,
                        'city_id' => $city->id,
                        'voting_table_code' => $placeId.$item->mesa,
                        'place_id' => $placeId,
                    ]);
                }else{
                    DB::table($tabla)->where('id',$item->id)->update(['sync' => 0]);
                }

                if($index == (count($data) - 1) || count($values) >= 5000){
                    DB::table('history_electoral_2019')->insert($values);
                    $values = [];
                }
            }
        });
    }
}
