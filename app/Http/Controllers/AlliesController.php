<?php

namespace App\Http\Controllers;

use App\Models\Ally;
use App\Models\City;
use App\Models\ConfigHistoryElectoral;
use App\Models\Department;
use App\Models\ElectoralCategorie;
use App\Services\HistoryElectoralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AlliesController extends Controller
{
    public function myAllies(Request $request){
        $configHistoryElectoral = ConfigHistoryElectoral::orderBy('year','desc')->get();
        $electoralCategories = ElectoralCategorie::orderBy('order')->get();
        $allies = Ally::select('id','year','candidate_code')
        ->where('user_id',Auth::user()->id)
        ->get();
        $departments = Department::select('id','name')->get();
        $totalVotesAllies = 0;
        foreach($allies as $ally){
            $historyElectoralService = new HistoryElectoralService(
                $configHistoryElectoral->firstWhere('year',$ally->year)
            );
            $candidateData = $historyElectoralService
            ->getBuilder()
            ->where('candidate_code',$ally->candidate_code)
            ->select('candidate_name',DB::raw("SUM(total_votes) as total_votes"))
            ->groupBy('candidate_name')
            ->first();
            $ally->candidate_code = $historyElectoralService->encryptCandidateDocument($ally->candidate_code);
            if($candidateData){
                $ally->candidate_name = $candidateData->candidate_name;
                $ally->total_votes = $candidateData->total_votes;

                $totalVotesAllies += $candidateData->total_votes;
            }
        }
        return Inertia::render('Allies/MyAllies',[
            'years' => $configHistoryElectoral->pluck('year'),
            'categories' => $electoralCategories,
            'allies' => $allies,
            'totalVotesAllies' => $totalVotesAllies,
            'departments' => $departments
        ]);
    }

    public function filterCandidates(Request $request){
        $configHistoryElectoral = ConfigHistoryElectoral::orderBy('year','desc')->get();
        $configHistoryE = $configHistoryElectoral[0];
        if($request->year){
            foreach($configHistoryElectoral as $configItem){
                if($configItem->year == $request->year){
                    $configHistoryE = $configItem;
                }
            }
        }
        $historyElectoralService = new HistoryElectoralService($configHistoryE);
        if($request->categorie){
            $historyElectoralService->filterCategory($request->categorie);
        }
        if($request->search){
            $historyElectoralService->filterCandidate($request->search);
        }
        if($request->department){
            $historyElectoralService->filterDepartment($request->department);
        }
        if($request->city){
            $historyElectoralService->filterCity($request->city);
        }
        $candidatesBuilder = $historyElectoralService->getBuilder()
        ->leftJoin('allies',function($join) use($historyElectoralService){
            $join->on('allies.candidate_code','=',"{$historyElectoralService->table}.candidate_code");
            $join->on('allies.user_id','=',DB::raw(Auth::user()->id));
        })
        ->select('candidate_name',"{$historyElectoralService->table}.candidate_code",
        "allies.id as ally_id",DB::raw("'{$historyElectoralService->year}' as year"))
        ->limit(150)
        ->orderBy('candidate_name')
        ->groupBy('candidate_name',"{$historyElectoralService->table}.candidate_code","allies.id");
        $candidates = $candidatesBuilder->get();
        return $candidates;
    }

    public function filterCities(Request $request){
        $citties = [];
        if($request->department){
            $citties = City::where('department_id',$request->department)
            ->select('id','name')
            ->orderBy('name')
            ->get();
        }
        return $citties;
    }

    public function addAlly(Request $request){

        $request->validate([
            'candidate_code' => 'required',
            'year' => 'required|string',
        ],[
            'candidate_code.required' => 'El código del candidato es requerido.',
            'year.required' => 'El año es requerido.',
        ]);

        $ally = new Ally();
        $ally->user_id = Auth::user()->id;
        $ally->candidate_code = $request->candidate_code;
        $ally->year = $request->year;
        $ally->save();
        return response()->json([
            'message' => 'Agregado correctamente',
            'ally_id' => $ally->id
        ],200);
    }

    public function destroy(Ally $ally){
        $ally->delete();
    }
}
