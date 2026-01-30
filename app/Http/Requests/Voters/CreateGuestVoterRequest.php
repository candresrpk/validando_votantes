<?php

namespace App\Http\Requests\Voters;

use App\Rules\Voters\CreateGuestVoterRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateGuestVoterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected $stopOnFirstFailure = true;

    public function prepareForValidation()
    {
        if(!$this->hasFile('file')){
            $this->merge([
                'email' => mb_strtolower($this->email),
                'email_confirmation' => mb_strtolower($this->email_confirmation),
                'document' => (string) $this->document,
                'phone' => (string) $this->phone,
                'birth_date' => ($this->birth_date) ? date('Y-m-d', strtotime($this->birth_date)) : null,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if($this->hasFile('file')){
            return [
                'file' => ['bail', 'required', 'file', 'mimes:xlsx,xls', 'max:100000'],
            ];
        }
        return [
            'hashedVoterId' => ['bail','required','string','max:255', new CreateGuestVoterRule($this->hashedVoterId)],
            'document' => ['bail','required','string','min:5','max:15','regex:/^[0-9]/u'],
            'email' => ['bail','required','string','email','max:255','confirmed','unique:voters,email','unique:users,email'],
            'first_name' => ['bail','required','string','max:255'],
            'last_name' => ['bail','required','string','max:255'],
            'phone' => ['bail','required','string','min:10','max:10','regex:/^3[0-9]/u'],
            'birth_date' => ['bail','required','date','before:today','date_format:Y-m-d'],
            'gender' => ['bail','required','in:F,M,O'],
            'department_id' => ['bail','required','integer','exists:departments,id'],
            'city_id' => ['bail','required','integer','exists:cities,id'],
            //'commune' => ['bail','required','string','max:255'],
            'neighborhood' => ['bail','required','string','max:255'],
            'address' => ['bail','required','string','max:255'],
            'accept_terms' => ['bail','required','boolean'],
            'profile' => ['bail','required','in:friend,leader,dynamizer'],
            'place_id' => ['bail','required','integer','exists:places_electoral,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'document.required' => 'El documento es requerido.',
            'document.min' => 'El documento debe tener al menos 5 caracteres.',
            'document.max' => 'El documento debe tener menos de 15 caracteres.',
            'document.regex' => 'El documento debe ser numérico.',
            'email.required' => 'El correo es requerido.',
            'email.email' => 'El correo debe ser válido.',
            'email.max' => 'El correo debe tener menos de 255 caracteres.',
            'email.confirmed' => 'El correo debe ser confirmado.',
            'email.unique' => 'El correo ya está registrado.',
            'first_name.required' => 'El nombre es requerido.',
            'first_name.max' => 'El nombre debe tener menos de 255 caracteres.',
            'last_name.required' => 'El apellido es requerido.',
            'last_name.max' => 'El apellido debe tener menos de 255 caracteres.',
            'phone.required' => 'El celular es requerido.',
            'phone.min' => 'El celular debe tener al menos 10 caracteres.',
            'phone.max' => 'El celular debe tener menos de 10 caracteres.',
            'phone.regex' => 'El celular debe ser numérico.',
            'birth_date.required' => 'La fecha de nacimiento es requerida.',
            'birth_date.before' => 'La fecha de nacimiento debe ser anterior a la fecha actual.',
            'birth_date.date_format' => 'La fecha de nacimiento debe tener el formato Y-m-d.',
            'gender.required' => 'El género es requerido.',
            'gender.in' => 'El género debe ser F, M o O.',
            'commune.required' => 'La comuna es requerida.',
            'neighborhood.required' => 'El barrio es requerido.',
            'address.required' => 'La dirección es requerida.',
            'accept_terms.required' => 'Debe aceptar los términos y condiciones.',
            'accept_terms.boolean' => 'Debe aceptar los términos y condiciones.',
            'profile.required' => 'El perfil es requerido.',
            'city_id.required' => 'La ciudad es requerida.',
            'city_id.exists' => 'La ciudad no existe.',
            'department_id.required' => 'El departamento es requerido.',
            'department_id.exists' => 'El departamento no existe.',
            'place_id.required' => 'El puesto de votación es requerido.',
            'place_id.exists' => 'El puesto de votación no existe.',
        ];
    }
}
