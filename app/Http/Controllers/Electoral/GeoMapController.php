<?php

namespace App\Http\Controllers\Electoral;

use App\Http\Controllers\Controller;
use App\Models\ConfigHistoryElectoral;
use App\Models\Department;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GeoMapController extends Controller
{
    public $historyElectoral;

    public function __construct()
    {
        $this->historyElectoral = ConfigHistoryElectoral::get();
    }
    
    public function index(
        Request $request,
        ?ConfigHistoryElectoral $configHistoryElectoral = null,
        ?Department $department = null,
    ){
        if(!$configHistoryElectoral){
            if($this->historyElectoral){
                $newConfigHistoryElectoral = $this->historyElectoral[0];
                return redirect()->route('geomap',[$newConfigHistoryElectoral->year]);
            }
        }

        $center = null;
        if($department){
            //return $department;
            $center = [
                'lng' => $department->longitude,
                'lat' => $department->latitude,
                'zoom' => 5
            ];
        }
        return Inertia::render('electoral/GeoMap',[
            'center' => $center
        ]);
    }
}
