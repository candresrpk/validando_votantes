<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DepartmentsSeeder extends Seeder
{
    private $departments = [
        ["code" => "05", "name" => "Antioquia", "latitude" => 6.2442, "longitude" => -75.5812],
        ["code" => "08", "name" => "Atlántico", "latitude" => 10.9685, "longitude" => -74.7813],
        ["code" => "11", "name" => "Bogotá, D.C.", "latitude" => 4.7110, "longitude" => -74.0721],
        ["code" => "13", "name" => "Bolívar", "latitude" => 10.3997, "longitude" => -75.5144],
        ["code" => "15", "name" => "Boyacá", "latitude" => 5.5353, "longitude" => -73.3678],
        ["code" => "17", "name" => "Caldas", "latitude" => 5.0703, "longitude" => -75.5138],
        ["code" => "18", "name" => "Caquetá", "latitude" => 0.8699, "longitude" => -73.8419],
        ["code" => "19", "name" => "Cauca", "latitude" => 2.4448, "longitude" => -76.6147],
        ["code" => "20", "name" => "Cesar", "latitude" => 10.4742, "longitude" => -73.2436],
        ["code" => "23", "name" => "Córdoba", "latitude" => 8.7479, "longitude" => -75.8814],
        ["code" => "25", "name" => "Cundinamarca", "latitude" => 4.8522, "longitude" => -74.1086],
        ["code" => "27", "name" => "Chocó", "latitude" => 5.6947, "longitude" => -76.6610],
        ["code" => "41", "name" => "Huila", "latitude" => 2.9286, "longitude" => -75.2819],
        ["code" => "44", "name" => "La Guajira", "latitude" => 11.5444, "longitude" => -72.9072],
        ["code" => "47", "name" => "Magdalena", "latitude" => 10.4113, "longitude" => -74.4057],
        ["code" => "50", "name" => "Meta", "latitude" => 4.1259, "longitude" => -73.6351],
        ["code" => "52", "name" => "Nariño", "latitude" => 1.2059, "longitude" => -77.2852],
        ["code" => "54", "name" => "Norte de Santander", "latitude" => 7.8939, "longitude" => -72.5078],
        ["code" => "63", "name" => "Quindío", "latitude" => 4.4610, "longitude" => -75.6674],
        ["code" => "66", "name" => "Risaralda", "latitude" => 4.8143, "longitude" => -75.6946],
        ["code" => "68", "name" => "Santander", "latitude" => 6.5513, "longitude" => -73.1310],
        ["code" => "70", "name" => "Sucre", "latitude" => 9.3047, "longitude" => -75.3978],
        ["code" => "73", "name" => "Tolima", "latitude" => 4.4389, "longitude" => -75.2322],
        ["code" => "76", "name" => "Valle del Cauca", "latitude" => 3.4516, "longitude" => -76.5320],
        ["code" => "81", "name" => "Arauca", "latitude" => 7.0902, "longitude" => -70.7617],
        ["code" => "85", "name" => "Casanare", "latitude" => 5.7589, "longitude" => -71.5724],
        ["code" => "86", "name" => "Putumayo", "latitude" => 0.5071, "longitude" => -76.5000],
        ["code" => "88", "name" => "Archipiélago de San Andrés, Providencia y Santa Catalina", "latitude" => 12.5833, "longitude" => -81.7000],
        ["code" => "91", "name" => "Amazonas", "latitude" => -1.2019, "longitude" => -70.1733],
        ["code" => "94", "name" => "Guainía", "latitude" => 3.4667, "longitude" => -67.9239],
        ["code" => "95", "name" => "Guaviare", "latitude" => 2.5729, "longitude" => -72.6459],
        ["code" => "97", "name" => "Vaupés", "latitude" => 0.8554, "longitude" => -70.8120],
        ["code" => "99", "name" => "Vichada", "latitude" => 4.9234, "longitude" => -69.7503],
    ];
    
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach($this->departments as $department)
        {
            Department::create($department);
        }
    }
}
