<?php

namespace App\Http\Controllers\Electoral;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\ConfigHistoryElectoral;
use App\Models\Department;
use App\Models\ElectoralCategorie;
use App\Services\HistoryElectoralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use PSpell\Config;
use Sqids\Sqids;


class HistoryElectoralController extends Controller
{
    public $electoralCategories;
    public $configHistoryElectoral;

    public function __construct(?bool $validateSubscription = true)
    {
        $this->electoralCategories = ElectoralCategorie::query();
        if(!$validateSubscription){
            $this->electoralCategories = $this->electoralCategories->withoutGlobalScopes(['subscription']);
        }
        $this->electoralCategories = $this->electoralCategories->select('id','name','icon')->orderBy('order')->get();
        if(!$validateSubscription){
            $this->configHistoryElectoral = ConfigHistoryElectoral::withoutGlobalScopes(['subscription'])->orderBy('year','desc')->get();
        }else{
            $this->configHistoryElectoral = ConfigHistoryElectoral::orderBy('year','desc')->get();
        }
    }

    public function getHistoryElectoral(
        Request $request,
        ?ConfigHistoryElectoral $configHistoryElectoral = null,
        $electoralCategorieId = null,
        $departmentId = null,
        $cityId = null,
        ?string $zone = null
    )
    {
        if(!$configHistoryElectoral){
            if($this->configHistoryElectoral){
                $newConfigHistoryElectoral = $this->configHistoryElectoral[0];
                return redirect()->route('history_electoral',[$newConfigHistoryElectoral->year]);
            }
        }

        if($electoralCategorieId === null){
            return redirect()->route('history_electoral',[
                $configHistoryElectoral->year,
                0
            ]);
        }

        $levelSearch = null;
        $electoralCategorie = null;
        $department = null;
        $city = null;
        $centerMap = null;
        $cities = [];
        $places = [];
        $place = null;
        $placesGeo = [];
        $candidates = [];
        $candidatesF = [];
        $categories = [];
        $departments = [];
        $politicalParties = [];
        $communes = [];
        $zones = [];
        $tables = [];
        $historyElectoralService = new HistoryElectoralService($configHistoryElectoral);
        if($request->candidates){
            $historyElectoralService->filterCandidates($request->candidates);
            $candidatesF = $historyElectoralService->getHistoryCandidates();
            foreach($candidatesF as $candidate){
                $candidate->candidate_code = $historyElectoralService->encryptCandidateDocument($candidate->candidate_code);
            }
        }
        if($electoralCategorieId){
            $electoralCategorie = ElectoralCategorie::findOrFail($electoralCategorieId);
            $historyElectoralService->filterCategory($electoralCategorie->id);
            $departments = $historyElectoralService->getHistoryDepartments();
            if(!$departmentId){
                $levelSearch = count($departments) > 0 ? 'departments' : $levelSearch;
            }
        }
        if($departmentId){
            $department = Department::where('code',$departmentId)->firstOrFail();
            $centerMap = [
                'lng' => $department->longitude,
                'lat' => $department->latitude,
                'zoom' => 6
            ];
            $historyElectoralService->filterDepartment($department->id);
            $cities = $historyElectoralService->getHistoryCities(loadPoliticalParty: true);
            if($electoralCategorieId && count($cities) > 0 && !$city){
                $levelSearch = 'cities-primary';
                if($electoralCategorieId == 1){
                    $levelSearch = 'cities-secondary';
                    $candidates = $historyElectoralService->getHistoryCandidates();
                }
                if($electoralCategorieId == 3){
                    $levelSearch = 'cities-tertiary';
                    $politicalParties = $historyElectoralService->getHistoryPoliticalParties();
                }
            }
        }
        if($cityId){
            $city = City::where([['department_id',$department->id],['code',$cityId]])->firstOrFail();
            $centerMap = [
                'lng' => $city->longitude,
                'lat' => $city->latitude,
                'zoom' => 12
            ];
            $historyElectoralService->filterCity($city->id);
            $zones = $historyElectoralService->getHistoryZones();
            $communes = $historyElectoralService->getHistoryCommunes();
            if($electoralCategorieId){
                if($zone){
                    $historyElectoralService->filterZoneComune($zone);
                }
                if($request->placeCode){
                    $historyElectoralService->filterPlace($request->placeCode);
                    $tables = $historyElectoralService->getHistoryTables();
                }
                if($request->tableNumber){
                    $historyElectoralService->filterTable($request->tableNumber);
                }
                if(in_array($electoralCategorieId,[4,1])){
                    $levelSearch = 'places-primary';
                    $candidates = $historyElectoralService->getHistoryCandidates();
                }
                if(in_array($electoralCategorieId,[2,3])){
                    $levelSearch = 'places-secondary';
                    $politicalParties = $historyElectoralService->getHistoryPoliticalParties();
                }
                if($electoralCategorieId == 5){
                    $levelSearch = 'places-tertiary';
                }
            }
        }
        if($zone){
            $historyElectoralService->filterZoneComune($zone);
            $places = $historyElectoralService->getHistoryPlaces();
            if($electoralCategorieId == 5 && str_contains($zone,"COM")){
                $levelSearch = 'zones-parties';
                $politicalParties = $historyElectoralService->getHistoryPoliticalParties();
            }
        }
        if($request->placeCode){
            $historyElectoralService->filterPlace($request->placeCode);
            if(count($tables) == 0){
                $tables = $historyElectoralService->getHistoryTables();
            }
            $place = $historyElectoralService->getHistoryPlace();
        }
        if($request->tableNumber){
            $historyElectoralService->filterTable($request->tableNumber);
        }
        if(!$electoralCategorieId){
            $categories = $historyElectoralService->getHistoryCategories(
                saveCache: $request->candidates ? false : true
            );
            $levelSearch = count($categories) > 0 ? 'categories' : $levelSearch;
        }elseif($departmentId){
        }
        if(count($candidates) > 0){
            foreach($candidates as $candidate){
                $candidate->candidate_code = $historyElectoralService->encryptCandidateDocument($candidate->candidate_code);
            }
        }
        $navigation = ($request->boolean('navigation', false) && (($department && $electoralCategorieId) || $request->candidates)) ? 1 : 0;
        if($navigation){
            $placesGeo = $historyElectoralService->getHistoryPlaces();
        }

        return Inertia::render('electoral/HistoryElectoral',[
            'electoralCategories' => $this->electoralCategories,
            'configHistoryElectoral' => $this->configHistoryElectoral,
            'departmentName' => $department ? $department->name : null,
            'cityName' => $city ? $city->name : null,
            'cities' => $cities,
            'places' => $places,
            'place' => $place,
            'placesGeo' => $placesGeo,
            'centerMap' => $centerMap,
            'candidates' => $candidates,
            'candidatesF' => $candidatesF,
            'levelSearch' => $levelSearch,
            'departments' => $departments,
            'categories' => $categories,
            'politicalParties' => $politicalParties,
            'communes' => $communes,
            'zones' => $zones,
            'tables' => $tables,
            'parameters' => [
                'year' => $configHistoryElectoral->year,
                'electoralCategorie' => $electoralCategorieId,
                'department' => $department ? $department->code : null,
                'city' => $city ? $city->code : null,
                'zone' => $zone,
                'placeCode' => $request->placeCode,
                'tableNumber' => $request->tableNumber,
                'navigation' => $navigation,
                'candidates' => $request->candidates,
            ]
        ]);
    }

    public function getStadisticsElectoral(
        Request $request,
        ?string $year = null,
        ?string $yearComparative = null,
        ?ElectoralCategorie $electoralCategorie = null,
        ?Department $department = null,
        ?City $city = null,
    )
    {
        $zone_code = $request->zone_code ?? null;
        $commune_code = $request->commune_code ?? null;
        $place_code = $request->place_code ?? null;

        if(!$year){
            if($this->configHistoryElectoral){
                $newConfigHistoryElectoral = $this->configHistoryElectoral[0];
                return redirect()->route('stadistics_electoral',[$newConfigHistoryElectoral->year]);
            }
        }

        if(!$yearComparative){
            if($this->configHistoryElectoral){
                return redirect()->route('stadistics_electoral',[
                    $this->configHistoryElectoral[0]->year,
                    $this->configHistoryElectoral[1]->year
                ]);
            }
        }

        $filters = [
            ['id' => 'departments','data' => []],
            ['id' => 'cities','data' => []],
            ['id' => 'zones','data' => []],
            ['id' => 'communes','data' => []],
            ['id' => 'places','data' => []]
        ];

        if($year && $electoralCategorie){
            $configHistoryElectoral = ConfigHistoryElectoral::where('year', $year)->first();
            if($configHistoryElectoral){
                $historyElectoralService = new HistoryElectoralService($configHistoryElectoral);
                foreach($filters as $key => $filter)
                {
                    $data = [];
                    $historyElectoralService->filterCategory($electoralCategorie->id);
                    if($filter['id'] == 'departments'){
                        $data = $historyElectoralService->getHistoryDepartments(); 
                    }
                    if($filter['id'] == 'cities' && $department){
                        $historyElectoralService->filterDepartment($department->id);
                        $data = $historyElectoralService->getHistoryCities(); 
                    }

                    if($filter['id'] == 'zones' && $department && $city){
                        $historyElectoralService->filterCity($city->id);
                        $data = $historyElectoralService->getHistoryZones(); 
                    }

                    if($filter['id'] == 'communes' && $department && $city){
                        $historyElectoralService->filterDepartment($department->id);
                        $historyElectoralService->filterCity($city->id);
                        $data = $historyElectoralService->getHistoryCommunes(); 
                    }

                    if($filter['id'] == 'places' && $department && $city && ($zone_code || $commune_code)){
                        $historyElectoralService->filterDepartment($department->id);
                        $historyElectoralService->filterCity($city->id);
                        if($zone_code) $historyElectoralService->filterZone($zone_code);
                        if($commune_code) $historyElectoralService->filterCommune($commune_code);
                        $data = $historyElectoralService->getHistoryPlaces(); 
                    }

                    $filters[$key]['data'] = $data;
                }
            }
        }

        $configHistoryElectoral = ConfigHistoryElectoral::where('year', $year)->first();
        if($configHistoryElectoral){
            $historyElectoralServiceYearOrigin = new HistoryElectoralService($configHistoryElectoral);
        }

        $configHistoryElectoralComparative = ConfigHistoryElectoral::where('year', $year)->first();//ConfigHistoryElectoral::where('year', $yearComparative)->first();//CAMBIAR CUANDO SE SUBA LA DATA DE 2019
        if($configHistoryElectoralComparative){
            $historyElectoralServiceYearComparative = new HistoryElectoralService($configHistoryElectoralComparative);
        }

        if(isset($historyElectoralServiceYearOrigin) && isset($historyElectoralServiceYearComparative)){
            if($electoralCategorie){
                $historyElectoralServiceYearOrigin->filterCategory($electoralCategorie->id);
                $historyElectoralServiceYearComparative->filterCategory($electoralCategorie->id);
            }
            if($department){
                $historyElectoralServiceYearOrigin->filterDepartment($department ? $department->id : null);
                $historyElectoralServiceYearComparative->filterDepartment($department ? $department->id : null);
                $totalElectoralParticipationByLocationYearOrigin = $historyElectoralServiceYearOrigin->getTotalParticipationElectoralByCities();
                $totalElectoralParticipationByLocationYearComparative = $historyElectoralServiceYearComparative->getTotalParticipationElectoralByCities();
            }else{
                $totalElectoralParticipationByLocationYearOrigin = $historyElectoralServiceYearOrigin->getTotalParticipationElectoralByDepartments();
                $totalElectoralParticipationByLocationYearComparative = $historyElectoralServiceYearComparative->getTotalParticipationElectoralByDepartments();
            }
            if($city){
                $historyElectoralServiceYearOrigin->filterCity($city ? $city->id : null);
                $historyElectoralServiceYearComparative->filterCity($city ? $city->id : null);
            }
            if($zone_code){
                $historyElectoralServiceYearOrigin->filterZone($zone_code);
                $historyElectoralServiceYearComparative->filterZone($zone_code);
            }
            if($commune_code){
                $historyElectoralServiceYearOrigin->filterCommune($commune_code);
                $historyElectoralServiceYearComparative->filterCommune($commune_code);
            }
            if($place_code){
                $historyElectoralServiceYearOrigin->filterPlace($place_code);
                $historyElectoralServiceYearComparative->filterPlace($place_code);
            }

            $totalVotesYearOrigin = $historyElectoralServiceYearOrigin->getTotalVotes();
            $totalVotesYearComparative = $historyElectoralServiceYearComparative->getTotalVotes();
            $totalVotesCard = [
                ['year' => $year, 'value' => $totalVotesYearOrigin],
                ['year' => $yearComparative, 'value' => $totalVotesYearComparative]
            ];

            $totalVotingTableYearOrigin = $historyElectoralServiceYearOrigin->getTotalVotingTable();
            $totalVotingTableYearComparative = $historyElectoralServiceYearComparative->getTotalVotingTable();
            $percentageVotingTable = ($totalVotingTableYearOrigin > 0) ? round((($totalVotingTableYearComparative - $totalVotingTableYearOrigin) / $totalVotingTableYearOrigin) * 100,2) : 0;
            $totalVotingTable = [
              ['year' => $year,'value' => $totalVotingTableYearOrigin],
              ['year' => $yearComparative,'value' => $totalVotingTableYearComparative],
            ];
            
            $totalPlacesYearOrigin = $historyElectoralServiceYearOrigin->getTotalPlaces();
            $totalPlacesYearComparative = $historyElectoralServiceYearComparative->getTotalPlaces();
            $percentagePlaces = ($totalPlacesYearOrigin > 0) ? round((($totalPlacesYearComparative - $totalPlacesYearOrigin) / $totalPlacesYearOrigin) * 100,2) : 0;
            $totalPlaces = [
              ['year' => $year,'value' => $totalPlacesYearOrigin],
              ['year' => $yearComparative,'value' => $totalPlacesYearComparative],
            ];

            $totalElectoralCensusYearOrigin = $historyElectoralServiceYearOrigin->getTotalElectoralCensus();
            $totalElectoralCensusYearComparative = $historyElectoralServiceYearComparative->getTotalElectoralCensus();
            $percentageElectoralCensus = ($totalElectoralCensusYearOrigin > 0) ? round((($totalElectoralCensusYearComparative - $totalElectoralCensusYearOrigin) / $totalElectoralCensusYearOrigin) * 100,2) : 0;
            $totalElectoralCensus = [
              ['year' => $year,'value' => $totalElectoralCensusYearOrigin],
              ['year' => $yearComparative,'value' => $totalElectoralCensusYearComparative],
            ];

            $totalParticipationYearOrigin = ($totalElectoralCensusYearOrigin > 0) ? round(($totalVotesYearOrigin / $totalElectoralCensusYearOrigin) * 100,2) : 0;
            $totalParticipationYearComparative = ($totalElectoralCensusYearComparative > 0) ? round(($totalVotesYearComparative / $totalElectoralCensusYearComparative) * 100,2) : 0;
            $percentageParticipation = round($totalParticipationYearComparative - $totalParticipationYearOrigin,2);

            $totalParticipation = [
                ['year' => $year,'value' => $totalParticipationYearOrigin],
                ['year' => $yearComparative,'value' => $totalParticipationYearComparative],
            ];

            $totalAbstention = [
                ['year' => $year,'value' => round((100 - $totalParticipationYearOrigin),2)],
                ['year' => $yearComparative,'value' => round((100 - $totalParticipationYearComparative),2)]
            ];

            $percentageAbstention =  $percentageParticipation * -1;

            $totalVotesBlankYearOrigin = $historyElectoralServiceYearOrigin->getTotalVotesBlank();
            $totalVotesBlankYearComparative = $historyElectoralServiceYearComparative->getTotalVotesBlank();
            $totalVotesNullYearOrigin = $historyElectoralServiceYearOrigin->getTotalVotesNull();
            $totalVotesNullYearComparative = $historyElectoralServiceYearComparative->getTotalVotesNull();
            $totalVotesUnmarkedYearOrigin = $historyElectoralServiceYearOrigin->getTotalVotesUnmarked();
            $totalVotesUnmarkedYearComparative = $historyElectoralServiceYearComparative->getTotalVotesUnmarked();
            $totalVotesFullYearOrigin = ($totalVotesYearOrigin + $totalVotesBlankYearOrigin + $totalVotesNullYearOrigin + $totalVotesUnmarkedYearOrigin);
            $totalVotesFullYearComparative = ($totalVotesYearComparative + $totalVotesBlankYearComparative + $totalVotesNullYearComparative + $totalVotesUnmarkedYearComparative);
            $totalVotesValidYearOrigin = $totalVotesYearOrigin;
            $totalVotesValidYearComparative = $totalVotesYearComparative;
            $percentageVotesBlankYearOrigin = ($totalVotesFullYearOrigin > 0) ? round(($totalVotesBlankYearOrigin / $totalVotesFullYearOrigin) * 100,2) : 0;
            $percentageVotesBlankYearComparative = ($totalVotesFullYearComparative > 0) ? round(($totalVotesBlankYearComparative / $totalVotesFullYearComparative) * 100,2) : 0;
            $percentageVotesNullYearOrigin = ($totalVotesFullYearOrigin > 0) ? round(($totalVotesNullYearOrigin / $totalVotesFullYearOrigin) * 100,2) : 0;
            $percentageVotesNullYearComparative = ($totalVotesFullYearComparative > 0) ? round(($totalVotesNullYearComparative / $totalVotesFullYearComparative) * 100,2) : 0;
            $percentageVotesUnmarkedYearOrigin = ($totalVotesFullYearOrigin > 0) ? round(($totalVotesUnmarkedYearOrigin / $totalVotesFullYearOrigin) * 100,2) : 0;
            $percentageVotesUnmarkedYearComparative = ($totalVotesFullYearComparative > 0) ? round(($totalVotesUnmarkedYearComparative / $totalVotesFullYearComparative) * 100,2) : 0;
            $percentageVotesValidYearOrigin = ($totalVotesFullYearOrigin > 0) ? round(($totalVotesValidYearOrigin / $totalVotesFullYearOrigin) * 100,2) : 0;
            $percentageVotesValidYearComparative = ($totalVotesFullYearComparative > 0) ? round(($totalVotesValidYearComparative / $totalVotesFullYearComparative) * 100,2) : 0;

            $totalVotesMaleYearOrigin = $historyElectoralServiceYearOrigin->getTotalVotesByGender(1);
            $totalVotesMaleYearComparative = $historyElectoralServiceYearComparative->getTotalVotesByGender(1);
            $totalVotesFemaleYearOrigin = $historyElectoralServiceYearOrigin->getTotalVotesByGender(2);
            $totalVotesFemaleYearComparative = $historyElectoralServiceYearComparative->getTotalVotesByGender(2);
            $percentageVotesMaleYearOrigin = ($totalVotesYearOrigin > 0) ? round(($totalVotesMaleYearOrigin / $totalVotesYearOrigin) * 100,2) : 0;
            $percentageVotesMaleYearComparative = ($totalVotesYearComparative > 0) ? round(($totalVotesMaleYearComparative / $totalVotesYearComparative) * 100,2) : 0;
            $percentageVotesFemaleYearOrigin = ($totalVotesYearOrigin > 0) ? round(($totalVotesFemaleYearOrigin / $totalVotesYearOrigin) * 100,2) : 0;
            $percentageVotesFemaleYearComparative = ($totalVotesYearComparative > 0) ? round(($totalVotesFemaleYearComparative / $totalVotesYearComparative) * 100,2) : 0; 

        }

        $report = [
            'cards' => [
                'total_votes' => $totalVotesCard ?? [],
                'total_voting_table' => $totalVotingTable ?? [],
                'percentage_voting_table' => $percentageVotingTable ?? 0,
                'total_places' => $totalPlaces ?? [],
                'percentage_places' => $percentagePlaces ?? 0,
                'total_electoral_census' => $totalElectoralCensus ?? [],
                'percentage_electoral_census' => $percentageElectoralCensus ?? 0,
                'total_participation' => $totalParticipation ?? [],
                'percentage_participation' => $percentageParticipation ?? 0,
                'total_abstention' => $totalAbstention ?? [],
                'percentage_abstention' => $percentageAbstention ?? 0,
            ],
            'participation_by_locations' => [
                'origin' => $totalElectoralParticipationByLocationYearOrigin ?? [],
                'comparative' => $totalElectoralParticipationByLocationYearComparative ?? []
            ],
            'percentage_votes' => [
                'origin' => [
                    ['name' => 'Votos en blanco','total' => $percentageVotesBlankYearOrigin ?? 0],
                    ['name' => 'Votos nulos','total' => $percentageVotesNullYearOrigin ?? 0],
                    ['name' => 'Votos no marcados','total' => $percentageVotesUnmarkedYearOrigin ?? 0],
                    ['name' => 'Votos por candidato o lista','total' => $percentageVotesValidYearOrigin ?? 0]
                ],
                'comparative' => [
                    ['name' => 'Votos en blanco','total' => $percentageVotesBlankYearComparative ?? 0],
                    ['name' => 'Votos nulos','total' => $percentageVotesNullYearComparative ?? 0],
                    ['name' => 'Votos no marcados','total' => $percentageVotesUnmarkedYearComparative ?? 0],
                    ['name' => 'Votos por candidato o lista','total' => $percentageVotesValidYearComparative ?? 0]
                ]
            ],
            'participation_by_gender' => [
                'origin' => [
                    'total_votes_male' => $totalVotesMaleYearOrigin ?? 0,
                    'total_votes_female' => $totalVotesFemaleYearOrigin ?? 0,
                    'percentage_participation_male' => $percentageVotesMaleYearOrigin ?? 0,
                    'percentage_participation_female' => $percentageVotesFemaleYearOrigin ?? 0
                ],
                'comparative' => [
                    'total_votes_male' => $totalVotesMaleYearComparative ?? 0,
                    'total_votes_female' => $totalVotesFemaleYearComparative ?? 0,
                    'percentage_participation_male' => $percentageVotesMaleYearComparative ?? 0,
                    'percentage_participation_female' => $percentageVotesFemaleYearComparative ?? 0
                ],
            ]
        ];

        return Inertia::render('electoral/StadisticsElectoral',[
            'electoralCategories' => $this->electoralCategories,
            'configHistoryElectoral' => $this->configHistoryElectoral,
            'report' => $report,
            'parameters' => [
                'year' => $year,
                'yearComparative' => $yearComparative,
                'electoralCategorie' => $electoralCategorie ? $electoralCategorie->id : null,
                'department' => $department ? $department->code : null,
                'city' => $city ? $city->code : null,
                'zone_code' => $zone_code,
                'commune_code' => $commune_code,
                'place_code' => $place_code
            ],
            'filtersComponents' => $filters
        ]);
    }

    public function searchCandidates(
        Request $request
        )
    {
        $candidates = [];
        $referer = $request->headers->get('referer');
        if($request->input('years') && ($request->input('searchCandidate') || $request->boolean('searchCandidateEmpty',false)))
        {
            foreach($request->input('years') as $year)
            {
                $configHistoryElectoral = ConfigHistoryElectoral::query();
                $validateSubscription = true;
                if(str_contains($referer,'comprar')){
                    $configHistoryElectoral = $configHistoryElectoral->withoutGlobalScopes(['subscription']);
                    $validateSubscription = false;
                }
                $configHistoryElectoral = $configHistoryElectoral->where('year', $year)->first();
                $historyElectoralService = new HistoryElectoralService($configHistoryElectoral,validateSubscription:$validateSubscription);
                if($request->input('electoralCategoriesId')){
                    $historyElectoralService->builder->whereIn('electoral_category_id',$request->input('electoralCategoriesId'));
                }
                if($request->input('departmentsId')){
                    $historyElectoralService->builder->whereIn('departments.id',$request->input('departmentsId'));
                }
                if($request->input('departmentsCode')){
                    $historyElectoralService->builder->whereIn('departments.code',$request->input('departmentsCode'));
                }
                if($request->input('citiesId')){
                    $historyElectoralService->builder->whereIn('cities.id',$request->input('citiesId'));
                }
                if($request->input('citiesCode')){
                    $historyElectoralService->builder->whereIn('cities.code',$request->input('citiesCode'));
                }
                if($request->input('not_candidate_names')){
                    $candidates_code = [];
                    $sqids = new Sqids();
                    foreach($request->input('not_candidate_names') as $notCandidateName){
                        $candidate_code = $sqids->decode($notCandidateName)[0];
                        if($candidate_code){
                            $candidates_code[] = $candidate_code;
                        }
                    }
                    $historyElectoralService->builder->whereNotIn('candidate_code',$candidates_code);
                }
                if($request->limit){
                    $historyElectoralService->builder->limit($request->limit);
                }
                if($request->electoralParties){
                    $historyElectoralService->builder->whereIn('electoral_party_code',$request->electoralParties);
                }
                if($request->input('searchCandidate')){
                    $words = explode(" ",$request->input('searchCandidate'));
                    foreach($words as $word){
                        $historyElectoralService->builder->whereRaw("(candidate_name ILIKE '%".$word."%')");
                    }
                }
                $historyElectoralService->builder->orderBy('candidate_name');
                $getCandidates = $historyElectoralService->getCandidates()->toArray();
                $candidates = array_merge($candidates, $getCandidates);
            }
        }
        return $candidates;
    }

    public function searchElectoralParties(
        Request $request
        )
    {
        $electoralParties = [];
        $referer = $request->headers->get('referer');
        if($request->input('years'))
        {
            foreach($request->input('years') as $year)
            {
                $configHistoryElectoral = ConfigHistoryElectoral::query();
                $validateSubscription = true;
                if(str_contains($referer,'comprar')){
                    $configHistoryElectoral = $configHistoryElectoral->withoutGlobalScopes(['subscription']);
                    $validateSubscription = false;
                }
                $configHistoryElectoral = $configHistoryElectoral->where('year', $year)->first();
                $historyElectoralService = new HistoryElectoralService($configHistoryElectoral,validateSubscription:$validateSubscription);
                if($request->input('electoralCategoriesId')){
                    $historyElectoralService->builder->whereIn('electoral_category_id',$request->input('electoralCategoriesId'));
                }
                if($request->input('departmentsId')){
                    $historyElectoralService->builder->whereIn('departments.id',$request->input('departmentsId'));
                }
                if($request->input('citiesId')){
                    $historyElectoralService->builder->whereIn('cities.id',$request->input('citiesId'));
                }
                if($request->input('zone')){
                    $historyElectoralService->filterZoneComune($request->input('zone'));
                }
                if($request->input('searchPoliticalParty')){
                    $words = explode(" ",$request->input('searchPoliticalParty'));
                    foreach($words as $word){
                        $historyElectoralService->builder->whereRaw("(electoral_party_name ILIKE '%".$word."%')");
                    }
                }
                if($request->limit){
                    $historyElectoralService->builder->limit($request->limit);
                }
                $historyElectoralService->builder->orderBy('electoral_party_name');
                $getElectoralParties = $historyElectoralService->getElectoralParties()->toArray();
                $electoralParties = array_merge($electoralParties, $getElectoralParties);
            }
        }
        return $electoralParties;
    }

    public function searchPlacesCandidates(Request $request)
    {
        $places = [];
        if($request->input('years'))
        {
            foreach($request->input('years') as $year)
            {
                $configHistoryElectoral = ConfigHistoryElectoral::query();
                $configHistoryElectoral = $configHistoryElectoral->where('year', $year)->first();
                $historyElectoralService = new HistoryElectoralService($configHistoryElectoral);
                if($request->input('electoralCategoriesId')){
                    $historyElectoralService->builder->whereIn('electoral_category_id',$request->input('electoralCategoriesId'));
                }
                if($request->input('departmentsId')){
                    $historyElectoralService->builder->whereIn('departments.code',$request->input('departmentsId'));
                }
                if($request->input('citiesId')){
                    $historyElectoralService->builder->whereIn('cities.code',$request->input('citiesId'));
                }
                if($request->input('zone')){
                    $historyElectoralService->filterZoneComune($request->input('zone'));
                }
                if($request->input('candidates')){
                    $historyElectoralService->filterCandidates($request->input('candidates'));
                }
                $getPlaces = $historyElectoralService->getHistoryPlaces()->toArray();
                $places = array_merge($places, $getPlaces);
            }
        }
        return [
            'places' => $places
        ];
    }
}
