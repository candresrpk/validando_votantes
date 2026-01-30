<?php

namespace App\Http\Controllers;

use App\Http\Requests\Voters\CreateGuestVoterRequest;
use App\Http\Requests\Voters\CreateVoterRequest;
use App\Http\Requests\Voters\UpdateVoterRequest;
use App\Models\Voter;
use App\Services\VoterService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Http\Controllers\Admin\SubscriptionPlanController;
use App\Models\Place;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VoterController extends Controller
{
    public $VoterService;

    public function __construct()
    {
        $this->VoterService = new VoterService();
    }

    public function friendsIndex(Request $request){
        $query = $this->VoterService->getVoters(profile: 'friend');
        if($request->sortField){
            $query = $query->sort($request->sortField, $request->sortOrder ?? 'desc');
        }else{
            $query->orderBy('voters.created_at','desc');
        }
        if($request->input('inputSearch')) {
            $query->search($request->input('inputSearch'));
        }
        $friends = $query->paginate($request->get('per_page', 50))
        ->appends($request->all());
        return Inertia::render('voter/friends/Index',[
            'friends' => $friends,
            'filters' => $request->only(['sortField', 'sortOrder']),
        ]);
    }

    public function leadersIndex(Request $request){
        $query = $this->VoterService->getVoters(profile: 'leader');
        if($request->sortField){
            $query = $query->sort($request->sortField, $request->sortOrder ?? 'desc');
        }else{
            $query->orderBy('voters.created_at','desc');
        }
        if($request->input('inputSearch')) {
            $query->search($request->input('inputSearch'));
        }
        $leaders = $query->paginate($request->get('per_page', 50))
        ->appends($request->all());
        $ranking = $this->VoterService->getVoters(profile: 'leader')->orderBy('friends_count','DESC')
        ->limit(10)->get();
        return Inertia::render('voter/leaders/Index',[
            'leaders' => $leaders,
            'filters' => $request->only(['sortField', 'sortOrder']),
            'ranking' => $ranking,
            'totalLeaders' => Voter::isLeader()->count(),
            'totalFriends' => Voter::isFriend()->count(),
        ]);
    }

    public function dynamizersIndex(Request $request){
        $query = $this->VoterService->getVoters(profile: 'dynamizer');
        if($request->sortField){
            $query = $query->sort($request->sortField, $request->sortOrder ?? 'desc');
        }else{
            $query->orderBy('voters.created_at','desc');
        }
        if($request->input('inputSearch')) {
            $query->search($request->input('inputSearch'));
        }
        $dynamizers = $query->paginate($request->get('per_page', 50))
        ->appends($request->all());
        foreach($dynamizers as $dynamizer) {
            $dynamizer->friends_count = $dynamizer->voters()->count();
        }
        return Inertia::render('voter/dynamizers/Index',[
            'dynamizers' => $dynamizers,
            'filters' => $request->only(['sortField', 'sortOrder']),
        ]);
    }

    public function friendsCreate(){
        return Inertia::render('voter/friends/Create');
    }

    public function leadersCreate(){
        return Inertia::render('voter/leaders/Create');
    }

    public function dynamizersCreate(){
        return Inertia::render('voter/dynamizers/Create');
    }

    public function show(Request $request,Voter $voter){
        $getVoter = $this->VoterService->getVoter($voter);
        $getVoter->load([
            'place',
            'place.department:id,name',
            'place.city:id,name',
            'friends:id,first_name,last_name,document,phone,place_id,profile',
            'friends.place',
            'friends.place.city:id,name',
        ]);

        $places = [];
        if($getVoter->place) {
            $places[$getVoter->place->id] = [
                ...(array)$getVoter->place->only(['id', 'place_name', 'place_longitude', 'place_latitude','city_id','zone_code']),
                'count' => 1
            ];
        }
        foreach($getVoter->friends as $friend){
            if($friend->place) {
                $placeId = $friend->place->id;
                if(isset($places[$placeId])) {
                    $places[$placeId]['count']++;
                } else {
                    $places[$placeId] = [
                        ...(array)$friend->place->only(['id', 'place_name', 'place_longitude', 'place_latitude','city_id','zone_code']),
                        'count' => 1
                    ];
                }
            }
        }

        $places = array_values($places);

        return Inertia::render('voter/Show',[
            'voter' => $getVoter,
            'places' => $places
        ]);
    }

    public function store(CreateVoterRequest $request)
    {
        if($request->hasFile('file')){
            $importVoters = $this->VoterService->importVoters($request->file('file'),$request->all());
            $message = 'Votantes creados con éxito!';
        }else{
            $this->VoterService->createVoter($request->all());
        }
        
        if($this->VoterService->status){
            flash()->success($message ?? 'Votante creado con éxito!');
            return redirect()->route(
                $this->VoterService->redirect['name'],
                $this->VoterService->redirect['params'] ?? []
            );
        }else{
            flash()->warning($importVoters['message'] ?? 'Errores al crear votantes.');
            return redirect()->back()->with([
                'extra' => [
                    'download_url' => $importVoters['download_url']
                ]
            ]);
        }
    }

    public function downloadErrors($fileName)
    {
        $filePath = storage_path('app/private/temp/' . $fileName);
        
        if (!file_exists($filePath)) {
            abort(404, 'Archivo no encontrado');
        }
        
        return response()->download($filePath, $fileName)->deleteFileAfterSend(true);
    }

    public function friendsEdit(Request $request,Voter $voter)
    {
        $getVoter = $this->VoterService->getVoter($voter);
        
        if($getVoter->place_id && $getVoter->place_id > 0){
            $places = Place::where([['department_id',$getVoter->department_id],['city_id',$getVoter->city_id]])
            ->select('id as place_id', 'place_name')
            ->orderBy('place_name','ASC')
            ->get();
        }

        return Inertia::render('voter/friends/Edit', [
            'voter' => $getVoter,
            'places' => $places ?? []
        ]);
    }

    public function leadersEdit(Request $request,Voter $voter)
    {
        $getVoter = $this->VoterService->getVoter($voter);

        if($getVoter->place_id && $getVoter->place_id > 0){
            $places = Place::where([['department_id',$getVoter->department_id],['city_id',$getVoter->city_id]])
            ->select('id as place_id', 'place_name')
            ->orderBy('place_name','ASC')
            ->get();
        }

        return Inertia::render('voter/leaders/Edit', [
            'voter' => $getVoter,
            'places' => $places ?? []
        ]);
    }

    public function dynamizersEdit(Request $request,Voter $voter)
    {
        $getVoter = $this->VoterService->getVoter($voter);

        if($getVoter->place_id && $getVoter->place_id > 0){
            $places = Place::where([['department_id',$getVoter->department_id],['city_id',$getVoter->city_id]])
            ->select('id as place_id', 'place_name')
            ->orderBy('place_name','ASC')
            ->get();
        }

        return Inertia::render('voter/dynamizers/Edit', [
            'voter' => $getVoter,
            'places' => $places ?? []
        ]);
    }

    public function update(UpdateVoterRequest $request, Voter $voter)
    {
        $this->VoterService->updateVoter($voter,$request->all());
        if($this->VoterService->status){
            flash()->success('Votante actualizado con exito!');
            return redirect()->route(
                $this->VoterService->redirect['name'],
                $this->VoterService->redirect['params'] ?? []
            );
        }
    }

    public function register(Request $request,string $hashedVoterId)
    {
        return Inertia::render('voter/Register', [
            'hashedVoterId' => $hashedVoterId,
        ]);
    }

    public function storeGuest(CreateGuestVoterRequest $request)
    {
        if($request->hasFile('file') && Auth::guard('web')->check()){
            $importVoters = $this->VoterService->importVoters($request->file('file'),$request->all());
            $message = 'Votantes creados con éxito!';
        }else{
            $this->VoterService->createVoter($request->all());
        }

        if($this->VoterService->status){
            flash()->success($message ?? 'Votante creado con éxito!');
            return redirect()->route(
                $this->VoterService->redirect['name'],
                $this->VoterService->redirect['params'] ?? []
            );
        }else{
            flash()->warning($importVoters['message'] ?? 'Errores al crear votantes.');
            return redirect()->back()->with([
                'extra' => [
                    'download_url' => $importVoters['download_url']
                ]
            ]);
        }
    }

    public function votersMap(Request $request){

        $SuscriptionPlanController = new SubscriptionPlanController();
        $departmentsCities = $SuscriptionPlanController->getDepartmentsCities();

        $departmentId = $request->input('department_id');
        $cityId = $request->input('city_id');
        $zoneCode = $request->input('zone_code');
        $profile = $request->input('profile');

        $mapVoters = $this->VoterService->getMapVoters(
            departmentId: $departmentId,
            cityId: $cityId,
            zoneCode: $zoneCode,
            profile: $profile
        );

        $places = $mapVoters['places'];
        $zones = $mapVoters['zones'];
        $voters = $mapVoters['voters'];
        $centerMap = $mapVoters['centerMap'];

        $countLeaders = $voters->where('profile', 'leader')->count() ?? 0;
        $countDynamizers = $voters->where('profile', 'dynamizer')->count() ?? 0;
        $countFriends = $voters->where('profile', 'friend')->count() ?? 0;
        $countVoters = $voters->count() ?? 0;

        return Inertia::render('voter/VotersMap',[
            'departments' => $departmentsCities->original['departments'],
            'citiesService' => $departmentsCities->original['cities'],
            'centerMap' => $centerMap,
            'places' => $places,
            'zones' => $zones,
            'voters' => $voters,
            'filters' => [
                'department_id' => (int)$departmentId,
                'city_id' => (int)$cityId,
                'zone_code' => (string)$zoneCode,
                'profile' => (string)$profile
            ],
            'counters' => [
                'leaders' => $countLeaders,
                'dynamizers' => $countDynamizers,
                'friends' => $countFriends,
                'voters' => $countVoters
            ]
        ]);
    }

    public function delete(Request $request, Voter $voter)
    {
        $this->VoterService->deleteVoter($voter);
        if($this->VoterService->status){
            flash()->success('Votante eliminado con exito!');
            return redirect()->back();
        }
    }

    public function getVotersWithoutPlace(Request $request){

        $status = match (mb_strtoupper($request->input('status'))) {
            'PROCESSED' => 1,
            'ERROR' => 2,
            'PENDING' => 0,
            default => 0
        };

        $votersWithoutPlace = $this->VoterService->getVotersWithoutPlace(status: $status);

        return response()->json(['data' => $votersWithoutPlace]);
    }

    public function updateVotersWithoutPlace(Request $request){
        
        //Registrar LOG
        Log::channel('info')->info(json_encode($request->all()));

        $votersRequest = $request->input('registros');
        if(!$votersRequest || 
            !is_array($votersRequest) || 
            count($votersRequest) == 0){
            return;
        }

        foreach($votersRequest as $item){
            
            $item = (object)$item;

            $departmentName = mb_strtoupper($item->departamento ?? '');
            $cityName = mb_strtoupper($item->municipio ?? '');
            $placeName = mb_strtoupper($item->puesto ?? '');
            $votingTableNumber = $item->mesa ?? '';

            $placeIdStatus = match (mb_strtoupper($item->status)) {
                'SUCCESS' => 1,  
                'ERROR' => 2,
                default => 2
            };

            $placeIdJsonResponse = json_encode($item);

            $placeId = null;

            if(!$departmentName || !$cityName || !$placeName || !$votingTableNumber || $placeIdStatus == 2){
                $placeIdStatus = 2;
            }else{
                $department = DB::table('departments2')
                ->where('name_mgr','ILIKE','%'.$departmentName.'%')
                ->select('id')->first();
                if($department){
                    $city = DB::table('cities2')
                    ->where([['department_id',$department->id],['name_mgr','ILIKE','%'.$cityName.'%']])
                    ->select('id')->first();
                    if($city){
                        $place = DB::table('places_electoral')
                        ->where([['city_id',$city->id],['place_name','ILIKE','%'.$placeName.'%'],['department_id',$department->id]])
                        ->select('id')->orderBy('place_latitude','ASC')->first();
                        if($place){
                            $placeId = $place->id;
                        }else{
                            $placeIdStatus = 3;
                        }
                    }else{
                        $placeIdStatus = 3;
                    }
                }else{
                    $placeIdStatus = 3;
                }
            }

            Voter::where('document',$item->codigo)
            ->whereNull('place_id')
            ->update([
                'place_id' => $placeId,
                'place_id_status' => $placeIdStatus,
                'place_id_json_response' => $placeIdJsonResponse,
                'voting_table_number' => ($placeId) ? $votingTableNumber : NULL
            ]);
        }
    }

    public function getCommunesByCity(Request $request){

        $request->validate([
            'department_id' => 'required|numeric',
            'city_id' => 'required|numeric'
        ],[
            'department_id.required' => 'El departamento es requerido.',
            'city_id.required' => 'La ciudad es requerida.',
            'department_id.numeric' => 'El departamento debe ser numérico.',
            'city_id.numeric' => 'La ciudad debe ser numérica.'
        ]);

        $departmentId = $request->input('department_id');
        $cityId = $request->input('city_id');

        if(!Cache::has('communes_'.$departmentId.$cityId)){
            $communes = DB::table('communes')
            ->where([['department_id',$departmentId],['city_id',$cityId]])
            ->select('commune_name','neighborhood')
            ->orderBy('neighborhood','ASC')
            ->get();
            if(count($communes) > 0){
                Cache::put('communes_'.$departmentId.$cityId, $communes, now()->addDays(100));
            }
        }else{
            $communes = Cache::get('communes_'.$departmentId.$cityId);
        }

        return response()->json(['communes' => $communes]);
    }

    public function getPlaces(Request $request){

        $request->validate([
            'department_id' => 'required|numeric',
            'city_id' => 'required|numeric'
        ],[
            'department_id.required' => 'El departamento es requerido.',
            'city_id.required' => 'La ciudad es requerida.',
            'department_id.numeric' => 'El departamento debe ser numérico.',
            'city_id.numeric' => 'La ciudad debe ser numérica.'
        ]);

        $departmentId = $request->input('department_id');
        $cityId = $request->input('city_id');

        $places = Place::where('department_id', $departmentId)
            ->where('city_id', $cityId)
            ->select('id as place_id', 'place_name')
            ->orderBy('place_name','ASC')
            ->get();

        return $places;
    }
}
