<?php

namespace App\Services;

use App\Models\ConfigHistoryElectoral;
use App\Traits\AppliesSubscriptionRestrictions;
use App\Traits\QueryCache;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use stdClass;
use Sqids\Sqids;


class HistoryElectoralService
{
    use AppliesSubscriptionRestrictions;
    use QueryCache;

    private ConfigHistoryElectoral $configHistoryElectoral;
    public string $table;
    public string $year;
    public Builder $builder;
    private array $selects;
    private bool $validateSubscription = true;

    public function __construct(ConfigHistoryElectoral $configHistoryElectoral,?bool $validateSubscription = true)
    {
        $this->configHistoryElectoral = $configHistoryElectoral;
        $this->validateSubscription = $validateSubscription;
        $this->table = $this->configHistoryElectoral->table_name_history_electoral;
        $this->year = $this->configHistoryElectoral->year;
        $this->selects = [];
        $this->buildBaseQuery();
    }

    public function buildBaseQuery() {
        $this->builder = DB::table($this->table)
        ->join('electoral_categories',"{$this->table}.electoral_category_id",'=','electoral_categories.id')
        ->join('departments',"{$this->table}.department_id",'=','departments.id')
        ->join('cities',function($join){
            $join->on("{$this->table}.city_id",'=','cities.id');
            $join->on("departments.id",'=','cities.department_id');
        })
        ->join('places_electoral',"{$this->table}.place_id",'=','places_electoral.id');
        if($this->validateSubscription){
            self::applyAccessFilters($this->builder);
        }
    }

    public function setSelects(array $selects){
        $this->selects = array_merge($this->selects,$selects);
        if(count($this->selects) > 0){
            $this->builder->select($this->selects);
        }
    }

    public function getBuilder(){
        return clone $this->builder;
    }

    public function filterDepartment($id)
    {
        $this->builder->where("{$this->table}.department_id",$id);
        return $this;
    }

    public function filterCity(int $id)
    {
        $this->builder->where("{$this->table}.city_id",$id);
        return $this;
    }

    public function filterPlace(string|int $place_id)
    {
        $this->builder->where('places_electoral.id',$place_id);
        return $this;
    }

    public function filterTable(string $code)
    {
        $this->builder->where('voting_table_number',$code);
        return $this;
    }

    public function filterCategory($id)
    {
        if(is_array($id)){
            $this->builder->whereIn("{$this->table}.electoral_category_id",$id);
        }else{
            $this->builder->where("{$this->table}.electoral_category_id",$id);
        }
        return $this;
    }

    public function filterZone(int|string $id)
    {
        $this->builder->where("{$this->table}.zone_code",$id);
        return $this;
    }

    public function filterCommune(int|string $id)
    {
        $this->builder->where("{$this->table}.commune_code",$id);
        return $this;
    }

    public function filterZoneComune(string $code){
        if(str_contains($code,"COM")){
            $this->builder->where('commune_code',str_replace("COM","",$code));
        }
        if(str_contains($code,"ZON")){
            $this->builder->where("{$this->table}.zone_code",str_replace("ZON","",$code));
        }
    }

    public function getHistoryCategories(
        $saveCache = true
    ){
        $query = $this->getBuilder()
        ->groupBy('electoral_categories.id')
        ->orderBy('electoral_categories.order')
        ->select('electoral_categories.id','electoral_categories.description',DB::raw("SUM(total_votes) as total_votes"),
        DB::raw("COUNT(DISTINCT voting_table_code) as count_tables"));
        return $saveCache ? QueryCache::remember($query) : $query->get();
    }

    public function getHistoryDepartments(
        $loadPoliticalParty = true,
        $loadStadistics = true
    ){
        $historyDepartmentsBuilder = $this->getBuilder()
        ->groupBy("departments.id")
        ->orderBy('departments.id');
        if($loadStadistics){
            $historyDepartmentsBuilder->select('departments.name as department_name','departments.code as department_code',
            'departments.id as department_id',DB::raw("SUM(total_votes) as total_votes"),DB::raw("COUNT(DISTINCT voting_table_code) as count_tables"));
        }else{
            $historyDepartmentsBuilder->select('departments.name as department_name','departments.code as department_code',
            'departments.id as department_id');
        }
        $historyDepartments = QueryCache::remember($historyDepartmentsBuilder);
        if($loadPoliticalParty){
            $queryPoliticalParties = $this->getBuilder()
            ->where([
                ['electoral_party_code','>',0]
            ])
            ->groupBy('electoral_party_code','electoral_party_name','departments.id')
            ->select(DB::raw("SUM(total_votes) as total_votes"),'electoral_party_name','electoral_party_code','departments.id as department_id')
            ->orderBy('total_votes','desc');
            $politicalParties = QueryCache::remember($queryPoliticalParties);
            foreach($historyDepartments as $history){
                $politicalParty = new stdClass();
                $politicalParty->total_votes = 0;
                foreach($politicalParties as $party){
                    if($party->department_id == $history->department_id && $party->total_votes > $politicalParty->total_votes){
                        $politicalParty->electoral_party_name = $party->electoral_party_name;
                        $politicalParty->electoral_party_code = $party->electoral_party_code;
                        $politicalParty->total_votes = $party->total_votes;
                    }
                }
                $history->politicalParty = $politicalParty;
            }
        }
        return $historyDepartments;
    }

    public function getHistoryCities(
        $loadPoliticalParty = false
    ){
        $queryCities = $this->getBuilder()
        ->select('cities.name as city_name','cities.code as city_code','cities.id as city_id',
        DB::raw("SUM(total_votes) as total_votes"),DB::raw("COUNT(DISTINCT voting_table_code) as count_tables"))
        ->groupBy("cities.id")
        ->orderBy('cities.name');
        $cities = QueryCache::remember($queryCities);

        if($loadPoliticalParty){
            $queryPoliticalParties = $this->getBuilder()
            ->where([
                ['electoral_party_code','>',0]
            ])
            ->groupBy('electoral_party_code','electoral_party_name','cities.id')
            ->select(DB::raw("SUM(total_votes) as total_votes"),'electoral_party_name','electoral_party_code','cities.id as city_id');
            $politicalParties = QueryCache::remember($queryPoliticalParties);
            foreach($cities as $city){
                $politicalParty = new stdClass();
                $politicalParty->total_votes = 0;
                foreach($politicalParties as $party){
                    if($party->city_id == $city->city_id && $party->total_votes > $politicalParty->total_votes){
                        $politicalParty->electoral_party_name = $party->electoral_party_name;
                        $politicalParty->electoral_party_code = $party->electoral_party_code;
                        $politicalParty->total_votes = $party->total_votes;
                    }
                }
                $city->politicalParty = $politicalParty;
            }
        }
        return $cities;
    }

    public function getHistoryCandidates(
        bool $getPlaces = false
    ){
        $candidates = $this->getBuilder()
        ->select('candidate_name','candidate_code',
        DB::raw("SUM(total_votes) as total_votes"))
        ->groupBy("candidate_code","candidate_name")
        ->orderBy("total_votes","DESC")
        ->get();

        $totalVotes = $candidates->sum('total_votes');
        
        foreach($candidates as $key => $candidate){
            $candidate->diffPlus = 0;
            $candidate->diffMin = 0;
            if(isset($candidates[$key+1])){
                $candidate->diffPlus = $candidate->total_votes - $candidates[$key+1]->total_votes;
            }
            if(isset($candidates[$key-1])){
                $candidate->diffMin = $candidates[$key-1]->total_votes - $candidate->total_votes;
            }

            $candidate->percentage = $totalVotes > 0 ? round(($candidate->total_votes / $totalVotes) * 100, 2) : 0;

            if($getPlaces){
                $placesStatistics = $this->getHistoryPlaces(
                    pBuilder: $this->getBuilder()->where('candidate_code',$candidate->candidate_code)
                );
                foreach($placesStatistics as $placeStatistic){
                    $placeStatistic->percentage = $candidate->total_votes > 0 ? round(($placeStatistic->total_votes / $candidate->total_votes) * 100, 2) : 0;
                }
                $candidate->placesStatistics = $placesStatistics;
            }
        }
        return $candidates;
    }

    public function getHistoryPoliticalParties(){
        $queryPoliticalParties = $this->getBuilder()
        ->select('electoral_party_code','electoral_party_name',DB::raw("SUM(total_votes) as total_votes"))
        ->groupBy("electoral_party_code","electoral_party_name")
        ->orderBy("total_votes","DESC");

        $politicalParties = QueryCache::remember($queryPoliticalParties);


        $queryCandidates = $this->getBuilder()
        ->select('candidate_name',DB::raw("SUM(total_votes) as total_votes"),'electoral_party_code','candidate_code')
        ->groupBy('candidate_code','candidate_name','electoral_party_code')
        ->orderBy("total_votes","DESC");

        $candidates = QueryCache::remember($queryCandidates);


        foreach($candidates as $candidate){
            $candidate->candidate_code = $this->encryptCandidateDocument($candidate->candidate_code);
        }
        
        foreach($politicalParties as $party){
            $listCandidates = [];
            foreach($candidates as $candidate){
                if($candidate->electoral_party_code == $party->electoral_party_code){
                    $listCandidates[] = $candidate;
                }
            }
            $party->candidates = $listCandidates;
        }
        return $politicalParties;
    }

    public function getHistoryPlaces(
        ?Builder $pBuilder = null
    ){
        $builder = $pBuilder ?? $this->getBuilder(); 
        $builder
        ->select(DB::raw('SUM(total_votes) as total_votes'),DB::raw('MIN(places_electoral.place_name) as place_name'),DB::raw('MIN(places_electoral.place_longitude) as place_longitude'),DB::raw("COUNT(DISTINCT voting_table_number) as count_tables"),
        DB::raw('MIN(places_electoral.place_latitude) as place_latitude'),DB::raw('MIN(places_electoral.place_code) as place_code'),'places_electoral.id as place_code_un',DB::raw("SUM(total_votes) as total_votes"),'places_electoral.city_id','places_electoral.zone_code')
        ->groupBy('places_electoral.id')
        ->orderBy("places_electoral.place_name");

        $places = QueryCache::remember($builder);
        return $places;
    }

    public function getHistoryZones(?bool $getPlaces = false){
        $zonesBuilder = $this->getBuilder()
        ->select("{$this->table}.zone_code",DB::raw("SUM(total_votes) as total_votes"))
        ->groupBy("{$this->table}.zone_code")
        ->orderBy("{$this->table}.zone_code");
        $zones = QueryCache::remember($zonesBuilder);
        if($getPlaces){
            foreach($zones as $zone){
                $places = $this->getHistoryPlaces(
                    pBuilder: $this->getBuilder()->where("{$this->table}.zone_code",$zone->zone_code)
                );
                foreach($places as $place){
                    $place->percentage = $zone->total_votes > 0 ? round(($place->total_votes / $zone->total_votes) * 100, 2) : 0;
                }
                $zone->places = $places;
            }
        }
        return $zones;
    }

    public function getHistoryCommunes(
        bool $loadPoliticalParty = true
    ){
        $communesBuilder =  $this->getBuilder()
        ->select('commune_name','commune_code',
        DB::raw('SUM(total_votes) as total_votes'),DB::raw("COUNT(DISTINCT voting_table_code) as count_tables"))
        ->groupBy("{$this->table}.commune_code","{$this->table}.commune_name")
        ->orderBy("{$this->table}.commune_name");
        $communes = QueryCache::remember($communesBuilder);

        if(!$loadPoliticalParty) return $communes;

        $politicalParties = $this->getBuilder()
        ->where([
            ['electoral_party_code','>',0]
        ])
        ->groupBy('electoral_party_code','commune_code','electoral_party_name')
        ->select(DB::raw("SUM(total_votes) as total_votes"),'electoral_party_name','electoral_party_code','commune_code')
        ->get();

        foreach($communes as $commune){
            $politicalParty = new stdClass();
            $politicalParty->total_votes = 0;
            foreach($politicalParties as $party){
                if($party->commune_code == $commune->commune_code && $party->total_votes > $politicalParty->total_votes){
                    $politicalParty->electoral_party_name = $party->electoral_party_name;
                    $politicalParty->electoral_party_code = $party->electoral_party_code;
                    $politicalParty->total_votes = $party->total_votes;
                }
            }
            $commune->politicalParty = $politicalParty;
        }
        return $communes;
    }

    public function getHistoryPlace(){
        $place = $this->getBuilder()
        ->select(DB::raw('MIN(places_electoral.place_name) as place_name'),DB::raw('MIN(places_electoral.place_longitude) as place_longitude'),DB::raw('MIN(places_electoral.place_latitude) as place_latitude'),DB::raw('MIN(places_electoral.place_code) as place_code'),DB::raw('MIN(places_electoral.place_address) as place_address'),DB::raw('MIN(places_electoral.zone_code) as zone_code'),
        DB::raw('MIN(cities.name) as city_name'),DB::raw('MIN(departments.name) as department_name'),DB::raw("SUM(total_votes) as total_votes"))
        ->groupBy('places_electoral.id')
        ->first();
        return $place; 
    }

    public function getHistoryTables(){
        $tables = $this->getBuilder()
        ->select('voting_table_number',DB::raw("SUM(total_votes) as total_votes"))
        ->groupBy('voting_table_number')
        ->orderByRaw('CAST(voting_table_number AS INTEGER)')
        ->get();
        return $tables;
    }

    public function getCandidates(){
        $this->setSelects(['candidate_name','candidate_code']);
        $candidates = $this->getBuilder()
        ->groupBy("{$this->table}.candidate_name","{$this->table}.candidate_code")
        ->get();

        foreach($candidates as $candidate){
            $candidate->candidate_code = $this->encryptCandidateDocument($candidate->candidate_code);
        }

        return $candidates;
    }

    public function filterCandidates($candidates = [])
    {        
        if(is_array($candidates) && count($candidates) > 0){
            $candidates = array_map(function($candidate) {
                return $this->decryptCandidateDocument($candidate);
            }, $candidates);
            $this->builder->whereIn('candidate_code',$candidates);
        }
        return $this;
    }

    public function filterPoliticalParties($parties = [])
    {        
        if(is_array($parties) && count($parties) > 0){
            $this->builder->whereIn('electoral_party_code',$parties);
        }
        return $this;
    }

    public function filterCandidate($search = null)
    {
        if($search){
            $words = explode(" ",$search);
            foreach($words as $word){
                $this->builder->whereRaw("(candidate_name ILIKE '%".$word."%')");
            } 
        }
        return $this;
    }

    public function getCandidateComparisons(){
        $candidateComparisons = $this->getBuilder()
        ->select(
            'candidate_code',
            'candidate_name',
            DB::raw('SUM(total_votes) as total_votes')
        )->groupBy('candidate_code','candidate_name')
        ->get();
        $totalVotes = $candidateComparisons->sum('total_votes');

        foreach($candidateComparisons as $candidate){
            $candidate->percentage = $totalVotes > 0 ? round(($candidate->total_votes / $totalVotes) * 100, 2) : 0;
            $placesStatistics = $this->getBuilder()
            ->select(
                DB::raw('MIN(places_electoral.place_name) as place_name'),
                DB::raw('MIN(departments.id) as department_id'),
                DB::raw('MIN(cities.id) as city_id'),
                DB::raw("MIN({$this->table}.zone_code) as zone_code"),
                DB::raw('MIN(places_electoral.place_code) as place_code'),
                DB::raw("SUM(total_votes) as total_votes"),
            )
            ->where('candidate_code',$candidate->candidate_code)
            ->groupBy('places_electoral.id')
            ->orderBy('total_votes','DESC')
            ->get();
            foreach($placesStatistics as $placeStatistic){
                $placeStatistic->percentage = $candidate->total_votes > 0 ? round(($placeStatistic->total_votes / $candidate->total_votes) * 100, 2) : 0;
            }
            $candidate->placesStatistics = $placesStatistics;
        }

        return $candidateComparisons;
    }

    public function getPlacesComparisons(){
        $places = $this->getBuilder()
        ->select(
            DB::raw('MIN(places_electoral.place_name) as place_name'),
            'places_electoral.id',
            DB::raw('SUM(total_votes) as total_votes')
        )
        ->groupBy('places_electoral.id')
        ->get();
        $totalVotes = $places->sum('total_votes');

        foreach($places as $place){
            $place->percentage = $totalVotes > 0 ? round(($place->total_votes / $totalVotes) * 100, 2) : 0;
            $candidates = $this->getBuilder()
            ->select(
                DB::raw('MIN(candidate_name) as candidate_name',),
                DB::raw('SUM(total_votes) as total_votes')
            )
            ->where('places_electoral.id',$place->id)
            ->groupBy('candidate_code')
            ->get();
            foreach($candidates as $candidate){
                $candidate->percentage = $place->total_votes > 0 ? round(($candidate->total_votes / $place->total_votes) * 100, 2) : 0;
            }
            $place->candidates = $candidates;
        }

        return $places;
    }

    public function getCandidatesComparisonsPlaces(){
        $candidateComparisons = $this->getCandidateComparisons();
        $places = [];
        $candidates = [];
        foreach($candidateComparisons as $candidate){
            foreach($candidate->placesStatistics as $placeStatistic){
                $places[$placeStatistic->department_id.$placeStatistic->city_id.$placeStatistic->zone_code.$placeStatistic->place_code] = [
                    'place_name' => $placeStatistic->place_name,
                    'place_code' => $placeStatistic->place_code,
                    'department_id' => $placeStatistic->department_id,
                    'city_id' => $placeStatistic->city_id,
                    'zone_code' => $placeStatistic->zone_code,
                ];
            }
        }
        //if(count($places) > 150) return null;
        foreach($candidateComparisons as $candidate){
            $candidates[$candidate->candidate_code]['name'] = $candidate->candidate_name;
            foreach($places as $keyPlace => $place){
                $totalVotes = 0;
                foreach($candidate->placesStatistics as $placeStatistic){
                    if($placeStatistic->department_id.$placeStatistic->city_id.$placeStatistic->zone_code.$placeStatistic->place_code == $keyPlace){
                        $totalVotes = $placeStatistic->total_votes;
                    }
                }
                $candidates[$candidate->candidate_code]['votes'][] = $totalVotes;
            }
        }

        return [
            'places' =>  array_values($places),
            'candidates' => array_values($candidates)
        ];
    }

    public function encryptCandidateDocument($candidateDocument){
        if(!$candidateDocument) return $candidateDocument;
        $sqids = new Sqids();
        return $sqids->encode([$candidateDocument]);
    }

    public function decryptCandidateDocument($candidateDocument){
        $sqids = new Sqids();
        return $sqids->decode($candidateDocument)[0];
    }

    public function getTotalVotes(){
        $total = $this->getBuilder()
        ->select(DB::raw('SUM(total_votes) as total'))
        ->first();
        return $total->total;
    }

    public function getTotalVotingTable(){
        $total = $this->getBuilder()
        ->select(DB::raw('COUNT(DISTINCT voting_table_code) as total'))
        ->first();
        return $total->total;
    }

    public function getTotalPlaces(){
        $total = $this->getBuilder()
        ->select(DB::raw('COUNT(DISTINCT '.$this->table.'.place_id) as total'))
        ->first();
        return $total->total;
    }

    public function getElectoralParties(){
        $electoralParties = $this->getBuilder()
        ->select('electoral_party_code',DB::raw('MIN(electoral_party_name) as electoral_party_name'),)
        ->groupBy("{$this->table}.electoral_party_code")
        ->get();

        return $electoralParties;
    }

    public function getTotalElectoralCensus(){
        $total = $this->getBuilder()
        ->select(DB::raw('SUM(electoral_potential) as total'))
        ->first();
        return $total->total;
    }

    public function getTotalParticipationElectoralByDepartments(){
        $departments = $this->getBuilder()
        ->select(
            'departments.name as name',
            DB::raw('
                CASE 
                    WHEN SUM(electoral_potential) = 0 THEN 0 
                    ELSE ROUND((SUM(electoral_participation) / SUM(electoral_potential)) * 100, 2)
                END as total
            ')
        )
        ->groupBy('departments.id')
        ->orderBy('departments.name')
        ->get();
        return $departments;
    }

    public function getTotalParticipationElectoralByCities(){
        $cities = $this->getBuilder()
        ->select(
            'cities.name as name',
            DB::raw('
                CASE 
                    WHEN SUM(electoral_potential) = 0 THEN 0 
                    ELSE ROUND((SUM(electoral_participation) / SUM(electoral_potential)) * 100, 2)
                END as total
            ')
        )
        ->groupBy('cities.id')
        ->orderBy('cities.name')
        ->get();
        return $cities;
    }

    public function getTotalVotesBlank(){
        $total = $this->getBuilder()
        ->select(DB::raw('SUM(total_votes_blank) as total'))
        ->first();
        return $total->total;
    }

    public function getTotalVotesNull(){
        $total = $this->getBuilder()
        ->select(DB::raw('SUM(total_votes_null) as total'))
        ->first();
        return $total->total;
    }

    public function getTotalVotesUnmarked(){
        $total = $this->getBuilder()
        ->select(DB::raw('SUM(total_votes_unmarked) as total'))
        ->first();
        return $total->total;
    }

    public function getTotalVotesByGender(int $gender /** 1 = Masculino, 2 = Femenino */){
        $gender_select = $gender == 1 ? 'total_votes_male' : 'total_votes_female';
        $total = $this->getBuilder()
        ->select(DB::raw('SUM('.$gender_select.') as total'))
        ->first();
        return $total->total;
    }
}
