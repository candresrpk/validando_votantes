<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Traits\QueryCache;

class PutCodeCandidate2 extends Command
{
    use QueryCache;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:put-code-candidate2';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'codigo candidato v2';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        
        /* $registros = DB::table('history_electoral_2019')
        ->whereNull('candidate_code')
        ->groupBy('candidate_name')
        ->groupBy('candidate_code')
        ->select('candidate_name','candidate_code')
        ->get();

        $palabras = ['ALTERNATIVOS','BOGOTA PARA LA GENTE','LIGA-LIGA DE GOBERNANTES ANTICORRUPCION','OCAÑA SOLIDARIA'];

        foreach($registros as $registro){
            $encontrada = false;
            foreach ($palabras as $palabra) {
                if (str_contains($registro->candidate_name, $palabra)) {
                    $encontrada = true;
                }
            }
            if($encontrada){
                DB::table('history_electoral_2019')
                ->whereNull('candidate_code')
                ->where('candidate_name',$registro->candidate_name)
                ->update([
                    'candidate_code' => $this->getAutoIncrementCandidateCode()
                ]);
            }
        } */
        /* $candidates = DB::table('data_candidates')
        ->join('departments2','departments2.name_mgr','=','data_candidates.departamento')
        ->join('cities2',function($join){
            $join->on("cities2.name_mgr",'=','data_candidates.municipio');
            $join->on("departments2.id",'=','cities2.department_id');
        })
        ->where('data_candidates.sync',0)
        ->orderBy('data_candidates.id','asc')
        ->limit('5000')
        ->select('categoria_id','data_candidates.id','cedula','departments2.id as department_id','cities2.id as city_id',DB::raw("primer_nombre,segundo_nombre,primer_apellido,segundo_apellido"))
        ->select('categoria_id','data_candidates.id','cedula','departments2.id as department_id',DB::raw("primer_nombre,segundo_nombre,primer_apellido,segundo_apellido"))
        ->get(); */
        
        /* foreach($candidates as $candidate){
            $nombreCompleto = '';
            if($candidate->primer_nombre){
                $nombreCompleto .= $candidate->primer_nombre;
            }
            if($candidate->segundo_nombre){
                $nombreCompleto .= ' '.$candidate->segundo_nombre;
            }
            if($candidate->primer_apellido){
                $nombreCompleto .= ' '.$candidate->primer_apellido;
            }
            if($candidate->segundo_apellido){
                $nombreCompleto .= ' '.$candidate->segundo_apellido;
            }
            $nombreCompleto = trim($nombreCompleto);
            if($nombreCompleto){
                DB::table('history_electoral_2019')
                ->where('electoral_category_id',$candidate->categoria_id)
                ->where('department_id',$candidate->department_id)
                //->where('city_id',$candidate->city_id)
                ->where('candidate_name',$nombreCompleto)
                ->where('candidate_code',NULL)
                ->update([
                    'candidate_code' => $candidate->cedula
                ]);
            }

            DB::table('data_candidates')
            ->where('id',$candidate->id)
            ->update([
                'sync' => 1
            ]);
        } */

        $history = ['history_electoral_2019'];
        $candidatesFixed = ['VOTOS EN BLANCO','VOTOS NULOS','VOTOS NO MARCADOS','PACTO HISTORICO'];
        foreach($history as $his){

            /* foreach($candidatesFixed as $candidateFix){

                $codeFix = str_replace(" ","",$candidateFix);

                DB::table($his)
                ->where('candidate_code','')
                ->where('candidate_name',$candidateFix)
                ->update([
                    'candidate_code' => $codeFix,
                ]);
            } */

            /* $candidatos_exc_builder = DB::table($his)
            ->select('candidate_name')
            ->whereNull('candidate_code')
            ->groupBy('candidate_name')
            ->havingRaw("COUNT(DISTINCT electoral_category_id) > 1");

            $candidatos_exc = QueryCache::remember($candidatos_exc_builder)->pluck('candidate_name'); */

            $candidatos_exc = ['23334uy44u3iy43iu'];

            //gobernador
            $candidatesGob = DB::table($his)
            ->whereNotIn('candidate_name',$candidatos_exc)
            ->whereNull('candidate_code')
            ->where('electoral_category_id',1)
            ->select('candidate_name','department_id')
            ->groupBy('candidate_name','department_id')
            ->limit(5000)
            ->get();
            foreach($candidatesGob as $candidatesGobItem){
                $code = DB::table($his)
                ->where('electoral_category_id',1)
                ->whereNotNull('candidate_code')
                ->where('department_id',$candidatesGobItem->department_id)
                ->where('candidate_name',$candidatesGobItem->candidate_name)
                ->select('candidate_code')
                ->first();

                $code = $code ? $code->candidate_code : $this->getAutoIncrementCandidateCode();
                
                DB::table($his)
                ->where('electoral_category_id',1)
                ->whereNull('candidate_code')
                ->where('department_id',$candidatesGobItem->department_id)
                ->where('candidate_name',$candidatesGobItem->candidate_name)
                ->update([
                    'candidate_code' => $code,
                ]);
            }

            //alcalde
            $candidatesAlc = DB::table($his)
            ->whereNotIn('candidate_name',$candidatos_exc)
            ->whereNull('candidate_code')
            ->where('electoral_category_id',4)
            ->select('candidate_name','city_id')
            ->groupBy('candidate_name','city_id')
            ->limit(5000)
            ->get();

            foreach($candidatesAlc as $candidatesAlcItem){
                $code = DB::table($his)
                ->where('electoral_category_id',4)
                ->whereNotNull('candidate_code')
                ->where('city_id',$candidatesAlcItem->city_id)
                ->where('candidate_name',$candidatesAlcItem->candidate_name)
                ->select('candidate_code')
                ->first();
                $code = $code ? $code->candidate_code : $this->getAutoIncrementCandidateCode();
                
                DB::table($his)
                ->where('electoral_category_id',4)
                ->whereNull('candidate_code')
                ->where('city_id',$candidatesAlcItem->city_id)
                ->where('candidate_name',$candidatesAlcItem->candidate_name)
                ->update([
                    'candidate_code' => $code,
                ]);
            }

            //JAL
            $candidatesJAL = DB::table($his)
            ->whereNotIn('candidate_name',$candidatos_exc)
            ->whereNull('candidate_code')
            ->where('electoral_category_id',5)
            ->select('candidate_name','city_id')
            ->groupBy('candidate_name','city_id')
            ->havingRaw("COUNT(DISTINCT city_id) = 1")
            ->limit(5000)
            ->get();

            foreach($candidatesJAL as $candidatesJALItem){
                $code = DB::table($his)
                ->where('electoral_category_id',5)
                ->whereNotNull('candidate_code')
                ->where('city_id',$candidatesJALItem->city_id)
                ->where('candidate_name',$candidatesJALItem->candidate_name)
                ->select('candidate_code')
                ->first();
                $code = $code ? $code->candidate_code : $this->getAutoIncrementCandidateCode();
                
                DB::table($his)
                ->where('electoral_category_id',5)
                ->whereNull('candidate_code')
                ->where('city_id',$candidatesJALItem->city_id)
                ->where('candidate_name',$candidatesJALItem->candidate_name)
                ->update([
                    'candidate_code' => $code,
                ]);
            }

            //ASAMBLEA
            $candidatesASA = DB::table($his)
            ->whereNotIn('candidate_name',$candidatos_exc)
            ->whereNull('candidate_code')
            ->where('electoral_category_id',3)
            ->select('candidate_name','department_id')
            ->groupBy('candidate_name','department_id')
            ->havingRaw("COUNT(DISTINCT department_id) = 1")
            ->limit(5000)
            ->get();

            foreach($candidatesASA as $candidatesASAItem){
                $code = DB::table($his)
                ->where('electoral_category_id',3)
                ->whereNotNull('candidate_code')
                ->where('department_id',$candidatesASAItem->department_id)
                ->where('candidate_name',$candidatesASAItem->candidate_name)
                ->select('candidate_code')
                ->first();
                
                $code = $code ? $code->candidate_code : $this->getAutoIncrementCandidateCode();
                
                DB::table($his)
                ->where('electoral_category_id',3)
                ->whereNull('candidate_code')
                ->where('department_id',$candidatesASAItem->department_id)
                ->where('candidate_name',$candidatesASAItem->candidate_name)
                ->update([
                    'candidate_code' => $code,
                ]);
            }

            //CONCEJO
            $candidatesCONC = DB::table($his)
            ->whereNotIn('candidate_name',$candidatos_exc)
            ->whereNull('candidate_code')
            ->where('electoral_category_id',2)
            ->select('candidate_name','city_id')
            ->groupBy('candidate_name','city_id')
            ->havingRaw("COUNT(DISTINCT city_id) = 1")
            ->limit(5000)
            ->get();

            foreach($candidatesCONC as $candidatesCONC){
                $code = DB::table($his)
                ->where('electoral_category_id',2)
                ->whereNotNull('candidate_code')
                ->where('city_id',$candidatesCONC->city_id)
                ->where('candidate_name',$candidatesCONC->candidate_name)
                ->select('candidate_code')
                ->first();

                $code = $code ? $code->candidate_code : $this->getAutoIncrementCandidateCode();
                
                DB::table($his)
                ->where('electoral_category_id',2)
                ->whereNull('candidate_code')
                ->where('city_id',$candidatesCONC->city_id)
                ->where('candidate_name',$candidatesCONC->candidate_name)
                ->update([
                    'candidate_code' => $code,
                ]);
            }
        }
    }

    public function getAutoIncrementCandidateCode(){
        $candidate_code = DB::table('env')
        ->where('name',"CANDIDATE_CODE")
        ->value('value');
        $candidate_code ++;
        DB::table('env')
        ->where('name',"CANDIDATE_CODE")
        ->update([
            'value' => $candidate_code
        ]);
        return $candidate_code;
    }
}
