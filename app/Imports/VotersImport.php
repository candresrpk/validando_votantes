<?php

namespace App\Imports;

use App\Models\City;
use App\Models\Department;
use App\Models\Place;
use App\Models\Voter;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Validators\Failure;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class VotersImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnError, SkipsOnFailure
{
    private $errors = [];
    private $failures = [];
    private $voterParent;
    private $infoUpload = [];

    public function __construct(?Voter $voterParent = null, array $infoUpload = [])
    {
        $this->voterParent = $voterParent;
        $this->infoUpload = $infoUpload;
    }

    public function prepareForValidation(array $row)
    {
        $row['cedula'] = (string) $row['cedula'];
        $row['correo'] = mb_strtolower($row['correo']);
        $row['celular'] = (string) $row['celular'];
        $row['comuna'] = (string) $row['comuna'];
        $row['barrio'] = (string) $row['barrio'];
        $row['direccion'] = (string) $row['direccion'];
        $row['fecha_nacimiento'] = $this->parseDate($row['fecha_nacimiento']);
        $row['perfil'] = $this->infoUpload['profile'] ?? 'friend';

        return $row;
    }

    public function model(array $row)
    {
        $departmentId = $this->getDepartmentId($row['departamento']);
        $cityId = $this->getCityId($row['municipio']);
        $placeId = $this->getPlaceId(
            departmentId: $departmentId, 
            cityId: $cityId, 
            placeName: $row['puesto'] ?? null
        );

        $voter = new Voter([
            'document' => $row['cedula'],
            'email' => $row['correo'] ?? null,
            'first_name' => $row['nombres'] ?? null,
            'last_name' => $row['apellidos'] ?? null,
            'phone' => $row['celular'] ?? null,
            'birth_date' => $row['fecha_nacimiento'],
            'gender' => $row['genero'] ?? null,
            'city_id' => $cityId,
            'department_id' => $departmentId,
            'commune' => $row['comuna'] ?? null,
            'neighborhood' => $row['barrio'] ?? null,
            'address' => $row['direccion'] ?? null,
            'profile' => $row['perfil'] ?? 'friend',
            'place_id' => $placeId,
        ]);
        
        if($this->voterParent){
            $voter->save();
            $this->voterParent->addFriend($voter);
        }

        return $voter;
    }
    
    public function rules(): array
    {
        return [
            'cedula' => ['bail','required','string','min:5','max:15','regex:/^[0-9]/u'],
            'correo' => ['bail','required','string','email','max:255','unique:voters,email','unique:users,email'],
            'nombres' => ['bail','required','string','max:255'],
            'apellidos' => ['bail','required','string','max:255'],
            'celular' => ['bail','required','string','min:10','max:10','regex:/^3[0-9]/u'],
            'fecha_nacimiento' => ['bail','required','date','before:today','date_format:Y-m-d'],
            'genero' => ['bail','required','in:F,M,O'],
            'departamento' => ['bail','required','string','max:255'],
            'municipio' => ['bail','required','string','max:255'],
            //'comuna' => ['bail','required','string','max:255'],
            'barrio' => ['bail','required','string','max:255'],
            'direccion' => ['bail','required','string','max:255'],
            'perfil' => ['bail','required','in:friend,leader,dynamizer'],
        ];
    }

    public function messages(): array
    {
        return [
            'cedula.required' => 'El documento es requerido.',
            'cedula.min' => 'El documento debe tener al menos 5 caracteres.',
            'cedula.max' => 'El documento debe tener menos de 15 caracteres.',
            'cedula.regex' => 'El documento debe ser numérico.',
            'correo.required' => 'El correo es requerido.',
            'correo.email' => 'El correo debe ser válido.',
            'correo.max' => 'El correo debe tener menos de 255 caracteres.',
            'correo.confirmed' => 'El correo debe ser confirmado.',
            'correo.unique' => 'El correo ya está registrado.',
            'nombres.required' => 'El nombre es requerido.',
            'nombres.max' => 'El nombre debe tener menos de 255 caracteres.',
            'apellidos.required' => 'El apellido es requerido.',
            'apellidos.max' => 'El apellido debe tener menos de 255 caracteres.',
            'celular.required' => 'El celular es requerido.',
            'celular.min' => 'El celular debe tener al menos 10 caracteres.',
            'celular.max' => 'El celular debe tener menos de 10 caracteres.',
            'celular.regex' => 'El celular debe ser numérico.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es requerida.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a la fecha actual.',
            'fecha_nacimiento.date_format' => 'La fecha de nacimiento debe tener el formato Y-m-d.',
            'genero.required' => 'El género es requerido.',
            'genero.in' => 'El género debe ser F, M o O.',
            'municipio.required' => 'La ciudad es requerida.',
            'municipio.max' => 'La ciudad debe tener menos de 255 caracteres.',
            'departamento.required' => 'El departamento es requerido.',
            'departamento.max' => 'El departamento debe tener menos de 255 caracteres.',
            'comuna.required' => 'La comuna es requerida.',
            'barrio.required' => 'El barrio es requerido.',
            'direccion.required' => 'La dirección es requerida.',
        ];
    }
    
    public function onError(\Throwable $error)
    {
        $this->errors[] = [
            'row' => 'N/A',
            'error' => $error->getMessage(),
            'type' => 'System Error'
        ];
    }
    
    public function onFailure(Failure ...$failures)
    {
        foreach ($failures as $failure) {
            $this->failures[] = [
                'row' => $failure->row(),
                'attribute' => $failure->attribute(),
                'errors' => implode(', ', $failure->errors()),
                'values' => $failure->values()
            ];
        }
    }
    
    public function getErrors()
    {
        return $this->errors;
    }
    
    public function getFailures()
    {
        return $this->failures;
    }
    
    public function hasErrors()
    {
        return !empty($this->errors) || !empty($this->failures);
    }

    protected function parseDate($value)
    {
        // Si es numérico, es un serial de Excel
        if (is_numeric($value)) {
            try {
                return Date::excelToDateTimeObject($value)->format('Y-m-d');
            } catch (\Exception $e) {
                return null;
            }
        }

        try {
            return \Carbon\Carbon::parse($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    private function getCityId($cityName){
        $cityName = Str::slug($cityName," ");
        $city = City::where('name', 'ilike', "%$cityName%")->select('id')->first();
        return $city ? $city->id : null;
    }

    private function getDepartmentId($departmentName){
        $departmentName = Str::slug($departmentName," ");
        $department = Department::where('name', 'ilike', "%$departmentName%")->select('id')->first();
        return $department ? $department->id : null;
    }

    private function getPlaceId(
        ?int $departmentId = null,
         ?int $cityId = null,
        ?string $placeName = null
    ){

        if(!$departmentId || !$cityId || !$placeName){
            return null;
        }

        $place = Place::where('department_id', $departmentId)
            ->where('city_id', $cityId)
            ->where('place_name', 'ILIKE', "%$placeName%")
            ->select('id')
            ->orderBy('place_latitude','ASC')
            ->first();

        return $place ? $place->id : null;
    }
}
