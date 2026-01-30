<?php

namespace App\Services;

use App\Exports\ErrorsExportVoters;
use App\Imports\VotersImport;
use App\Models\City;
use App\Models\Department;
use App\Models\Place;
use App\Models\Voter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class VoterService{

    public $profile;
    public $redirect;
    public $action;
    public $voter;
    public $status = false;
    public $hashedVoterId;
    public $authUser;
    public bool $userAuthIsVoter = false;
    public $userAuthVoterId;
    public $userAuthLeader;

    public function __construct()
    {
        $this->authUser = Auth::user();
        if($this->authUser && $this->authUser->hasRole('leader')){
            $this->userAuthIsVoter = true;
            $this->userAuthLeader = $this->authUser->leader;
            if($this->userAuthLeader){
                $this->userAuthVoterId = $this->userAuthLeader->id;
            }
        }
    }

    private function setRedirect(string $profile,string $action)
    {
        $this->redirect = match($profile.'.'.$action){
            'friend.create' => [
                'name' => 'friends.index'
            ],
            'leader.create' => [
                'name' => 'leaders.index'
            ],
            'dynamizer.create' => [
                'name' => 'dynamizers.index'
            ],
            'friend.update' => [
                'name' => 'friends.edit',
                'params' => [$this->voter->id]
            ],
            'leader.update' => [
                'name' => 'leaders.edit',
                'params' => [$this->voter->id]
            ],
            'dynamizer.update' => [
                'name' => 'dynamizers.edit',
                'params' => [$this->voter->id]
            ],
            'friend.guestCreate' => [
                'name' => 'voters.register',
                'params' => [$this->hashedVoterId]
            ],
            'friend.delete' => [
                'name' => 'friends.index'
            ],
            'leader.delete' => [
                'name' => 'leaders.index'
            ],
            'dynamizer.delete' => [
                'name' => 'dynamizers.index'
            ],
        };
        $this->status = true;
    }

    public function getVoters(string $profile){
        $voters_query = Voter::query();
        switch($profile){
            case 'friend':
            case 'all':
                $voters_query->onlyAssociateVoters($this->userAuthVoterId);
                $voters_query->leftJoin('places_electoral', 'voters.place_id', '=', 'places_electoral.id');
                $voters_query->leftJoin('cities', 'places_electoral.city_id', '=', 'cities.id');
                $voters_query->select('voters.id',DB::raw("CONCAT(voters.first_name,' ',voters.last_name) AS name"),'voters.document','voters.phone','voters.place_id','places_electoral.place_name','cities.name AS place_city','voters.profile');
                if($profile === 'friend'){
                    $voters_query->isFriend();
                }
                break;
            case 'leader':
                $voters_query->leftJoin('places_electoral', 'voters.place_id', '=', 'places_electoral.id');
                $voters_query->leftJoin('cities', 'places_electoral.city_id', '=', 'cities.id');
                $voters_query->select('voters.id',DB::raw("CONCAT(voters.first_name,' ',voters.last_name) AS name"),'voters.document','voters.phone','voters.place_id','places_electoral.place_name','cities.name AS place_city','voters.profile')
                ->withCount('voters as friends_count')
                ->isLeader();
                break;
            case 'dynamizer':
                $voters_query->leftJoin('places_electoral', 'voters.place_id', '=', 'places_electoral.id');
                $voters_query->leftJoin('cities', 'places_electoral.city_id', '=', 'cities.id');
                $voters_query->select('voters.id',DB::raw("CONCAT(voters.first_name,' ',voters.last_name) AS name"),'voters.document','voters.phone','voters.place_id','places_electoral.place_name','cities.name AS place_city','voters.profile')
                ->isDynamizer();
                break;
        }
        return $voters_query;
    }

    public function createVoter(array $data){
        
        $dataCreate = [
            'profile' => $data['profile'],
            'document' => $data['document'],
            'email' => $data['email'],
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => $data['phone'],
            'birth_date' => $data['birth_date'],
            'gender' => $data['gender'],
            'department_id' => $data['department_id'],
            'city_id' => $data['city_id'],
            'commune' => $data['commune'],
            'neighborhood' => $data['neighborhood'],
            'address' => $data['address'],
            'place_id' => $data['place_id'],
        ];

        if(isset($data['hashedVoterId']) && $data['hashedVoterId']){
            $this->hashedVoterId = $data['hashedVoterId'];
            $parent = Voter::getRegisterHashedRouteBinding($data['hashedVoterId']);
            $action = 'guestCreate';
            if($parent && $parent->user_id_created){
                $user_id_created = $parent->user_id_created;
                $dataCreate['user_id_created'] = $user_id_created;
            }else{
                abort(404);
            }
        }

        $voter = Voter::create($dataCreate);

        if($voter){
            $this->voter = $voter;
            if(isset($data['hashedVoterId']) && $data['hashedVoterId']){
                $this->hashedVoterId = $data['hashedVoterId'];
                if($parent){
                    $parent->addFriend($voter);
                }
            }elseif($this->userAuthLeader && $data['profile'] == 'friend'){
                $this->userAuthLeader->addFriend($voter);
            }
            $this->setRedirect($data['profile'],$action ?? 'create');
        }

        if($data['profile'] == 'leader'){
            Voter::createAuthUser($this->voter);
        }
    }

    public function getVoter(Voter $voter){
        if($this->userAuthIsVoter && 
            $this->userAuthLeader && 
            !$this->userAuthLeader->friends()->where('voters.id',$voter->id)->exists()
        ){
            abort(404);
        }
        switch($voter->profile){
            case 'friend':
                break;
            case 'leader':
                break;
            case 'dynamizer':
                break;
        }
        return $voter;
    }

    public function updateVoter(Voter $voter,array $data)
    {
        $this->voter = $voter;
        if($this->userAuthIsVoter && 
            $this->userAuthLeader && 
            !$this->userAuthLeader->friends()->where('voters.id',$this->voter->id)->exists()
        ){
            abort(404);
        }
        $voter->update([
            'document' => $data['document'],
            'email' => $data['email'],
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => $data['phone'],
            'birth_date' => $data['birth_date'],
            'gender' => $data['gender'],
            'department_id' => $data['department_id'],
            'city_id' => $data['city_id'],
            'commune' => $data['commune'],
            'neighborhood' => $data['neighborhood'],
            'address' => $data['address'],
            'place_id' => $data['place_id'],
        ]);
        $this->voter = $voter;
        $this->setRedirect($voter->profile,'update');
    }

    public function importVoters($file,array $data){

        $voterParent = $this->userAuthLeader;
        if(isset($data['hashedVoterId']) && $data['hashedVoterId']){
            $this->hashedVoterId = $data['hashedVoterId'];
            $voterParent = Voter::getRegisterHashedRouteBinding($data['hashedVoterId']);
        }

        $import = new VotersImport($voterParent,$data);

        try {
            // Procesar el archivo
            Excel::import($import, $file);
            
            // Verificar si hay errores
            if ($import->hasErrors()) {
                // Generar archivo de errores
                $errorFileName = 'errores_importacion_' . now()->format('Y-m-d_H-i-s') . '.xlsx';
                $errorFilePath = 'temp/' . $errorFileName;
                
                // Crear el Excel de errores
                Excel::store(
                    new ErrorsExportVoters($import->getErrors(), $import->getFailures()),
                    $errorFilePath,
                    'local'
                );
                
                // Contar totales
                $totalErrors = count($import->getErrors()) + count($import->getFailures());
                
                return [
                    'message' => "Importación completada con {$totalErrors} errores",
                    'error_file' => $errorFileName,
                    'error_file_path' => Storage::url($errorFilePath),
                    'download_url' => route('voters.import.download-errors', $errorFileName)
                ];
            }
            
            $this->status = true;
            $this->setRedirect($data['profile'],$action ?? 'create');
            
        } catch (\Exception $e) {
            report($e);
            return [
                'status' => 'error',
                'message' => 'Error durante la importación: ' . $e->getMessage()
            ];
        }
    }

    public function getMapVoters(
        ?int $departmentId = null,
        ?int $cityId = null,
        ?string $zoneCode = null,
        ?string $profile = 'all'
    ): array{

        $places_query = Voter::from('voters as v')
        ->join('places_electoral AS p', 'v.place_id', '=', 'p.id')
        ->select(
            'p.id AS place_id',
            'p.place_name',
            'p.place_longitude',
            'p.place_latitude',
            'p.city_id',
            'p.zone_code',
            DB::raw('COUNT(DISTINCT v.id) as count_voters')
        )
        ->whereNotNull('v.place_id')
        ->whereNotNull('p.place_latitude')
        ->whereNotNull('p.place_longitude');

        $zones_query = Voter::from('voters as v')
        ->join('places_electoral AS p', 'v.place_id', '=', 'p.id')
        ->select(
            'zone_code'
        )
        ->whereNotNull('v.place_id')
        ->whereNotNull('p.place_latitude')
        ->whereNotNull('p.place_longitude');

        $voters_query = $this->getVoters(
            profile: $profile ?? 'all',
        )
        ->whereNotNull('voters.place_id')
        ->whereNotNull('places_electoral.place_latitude')
        ->whereNotNull('places_electoral.place_longitude');

        if($departmentId){
            $places_query->where('p.department_id', $departmentId);
            $zones_query->where('p.department_id', $departmentId);
            $voters_query->where('places_electoral.department_id', $departmentId);
            $getDepartment = Department::where('id', $departmentId)
            ->select('latitude', 'longitude')->first();
            if($getDepartment){ 
                $centerMap = [
                    'lng' => $getDepartment->longitude,
                    'lat' => $getDepartment->latitude,
                    'zoom' => 6
                ];
            }
        }
        if($cityId){
            $places_query->where('p.city_id', $cityId);
            $zones_query->where('p.city_id', $cityId);
            $voters_query->where('places_electoral.city_id', $cityId);
            $getCity = City::where('id', $cityId)
            ->select('latitude', 'longitude')->first();
            if($getCity){ 
                $centerMap = [
                    'lng' => $getCity->longitude,
                    'lat' => $getCity->latitude,
                    'zoom' => 12
                ];
            }
            $zones = $zones_query->groupBy('zone_code')->get();
        }
        if($zoneCode){
            $places_query->where('p.zone_code', $zoneCode);
            $voters_query->where('places_electoral.zone_code', $zoneCode);
        }
        $places = $places_query->groupBy('p.id')->get();
        $voters = $voters_query->get();
        
        return [
            'places' => $places,
            'zones' => $zones ?? [],
            'voters' => $voters,
            'centerMap' => $centerMap ?? null
        ];
    }

    public function deleteVoter(Voter $voter){
        
        $this->voter = $voter;
        $profileVoter = $voter->profile;
        if($this->userAuthIsVoter && 
            $this->userAuthLeader && 
            !$this->userAuthLeader->friends()->where('voters.id',$this->voter->id)->exists()
        ){
            abort(404);
        }

        $voter->delete();
        $this->setRedirect($profileVoter,'delete');
    }

    public function getVotersWithoutPlace(int $status = 0){

        $voters_query = Voter::query();
        switch($status){
            case 0://PENDING
            default:
                $voters_query->whereNull('place_id')
                    ->whereRaw('(place_id_status IS NULL OR place_id_status = 0)');
                break;
            case 1://PROCESSED
                $voters_query->where('place_id_status',1);
                break;
            case 2://ERROR
                $voters_query->where('place_id_status',2);
                break;
        }

        $voters = $voters_query->groupBy('document')->pluck('document');

        return $voters;
    }
}