<?php

namespace App\Http\Controllers\Statistics;

use App\Http\Controllers\Controller;
use App\Models\ConfigHistoryElectoral;
use App\Models\ElectoralCategorie;
use App\Services\HistoryElectoralService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ElectoralComparisonController extends Controller
{
    public function index(Request $request,string $option = '0'){
        $configHistoryElectoral = ConfigHistoryElectoral::orderBy('year','desc')->get();
        $configHistoryE = $configHistoryElectoral[0];
        if($request->year){
            foreach($configHistoryElectoral as $configItem){
                if($configItem->year == $request->year){
                    $configHistoryE = $configItem;
                }
            }        
        }
        $electoralCategories = ElectoralCategorie::orderBy('order')->get();
        $historyElectoralService = new HistoryElectoralService($configHistoryE);
        if($request->electoralCategorie){
            $historyElectoralService->filterCategory($request->electoralCategorie);
        }
        $cities = [];
        $candidates = [];
        $politicalPartiesF = [];
        $placesComparisons = [];
        $candidatesComparisonsPlaces = null;
        $communes = [];
        $zones = [];
        $zonesResults = [];
        $places = [];
        $politicalParties = [];
        $departments = $historyElectoralService->getHistoryDepartments(loadPoliticalParty: false,loadStadistics: false);
        if($request->department){
            $historyElectoralService->filterDepartment($request->department);
            $cities = $historyElectoralService->getHistoryCities(loadPoliticalParty: false);
            if($request->city){
                $historyElectoralService->filterCity($request->city);
                $zones = $historyElectoralService->getHistoryZones();
                $communes = $historyElectoralService->getHistoryCommunes(loadPoliticalParty: false);
                if($request->zone){
                    $historyElectoralService->filterZoneComune($request->zone);
                }
            }
        }
        if($request->politicalParties){
            $historyElectoralService->filterPoliticalParties($request->politicalParties);
            $politicalPartiesF = $historyElectoralService->getHistoryPoliticalParties();
        }
        if($request->candidates){
            $historyElectoralService->filterCandidates($request->candidates);
        }
        if($request->candidates || $request->politicalParties){
            $candidates = $historyElectoralService->getHistoryCandidates(
                getPlaces: true
            );
            foreach($candidates as $candidate){
                $candidate->candidate_code = $historyElectoralService->encryptCandidateDocument($candidate->candidate_code);
            }
        }
        if($option == '1'){
            if(count($candidates) > 0){
                $candidatesComparisonsPlaces = $historyElectoralService->getCandidatesComparisonsPlaces();
                $placesComparisons = $historyElectoralService->getPlacesComparisons();
            }
        }
        if($option == '2'){
            if(count($candidates) > 0){
                $places = $historyElectoralService->getHistoryPlaces();
            }
        }

        if($option == '3'){
            if(count($candidates) > 0){
                $zonesResults = $historyElectoralService->getHistoryZones(getPlaces: true);
            }
        }

        if($option == '4'){
            if(count($candidates) > 0){
                $politicalParties = $historyElectoralService->getHistoryPoliticalParties();
            }
        }

        return Inertia::render('statistics/electoral_comparison/Index',[
            'years' => $configHistoryElectoral->pluck('year'),
            'categories' => $electoralCategories,
            'departments' => $departments,
            'cities' => $cities,
            'places' => $places,
            'candidates' => $candidates,
            'politicalPartiesF' => $politicalPartiesF,
            'placesComparisons' => $placesComparisons,
            'communes' => $communes,
            'zones' => $zones,
            'zonesResults' => $zonesResults,
            'politicalParties' => $politicalParties,
            'candidatesComparisonsPlaces' => $candidatesComparisonsPlaces,
            'parameters' => [
                'year' => $configHistoryE->year,
                'electoralCategorie' => $request->electoralCategorie,
                'department' => $request->department,
                'city' => count($departments) > 0 ? $request->city : null,
                'zone' => count($communes) > 0 ? $request->zone : null,
                'candidates' => $request->candidates,
                'politicalParties' => $request->politicalParties,
                'option' => $request->option,
            ]
        ]);
    }
}
