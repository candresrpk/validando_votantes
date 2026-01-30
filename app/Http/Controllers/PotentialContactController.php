<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PotentialContact;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class PotentialContactController extends Controller
{
    public function index(Request $request)
    {
        $potential_contacts_query = PotentialContact::with(['user','userChecked'])
        ->when($request->search, function ($query, $search) {
            $query->where(function ($query) use ($search) {
                $query->where('candidate_code', 'like', "%{$search}%")
                    ->orWhere('candidate_name', 'like', "%{$search}%");
            });
        });
        if($request->search){
            $potential_contacts_query->orWhereHas('user', function ($query) use ($request) {
                $query->where('name', 'like', "%{$request->search}%");
            });
        }
        if($request->checked){
            $checked = $request->checked == 2 ? true : false;
            $potential_contacts_query->where('checked', $checked);
        }
        $potential_contacts = $potential_contacts_query->orderBy('id','DESC')->paginate(25);

        return Inertia::render('potential_contact/Index',[
            'potential_contacts' => $potential_contacts
        ])->with([
            'search'  => $request->search,
            'checked' => $request->checked
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'candidate_code' => 'required|string|max:10',
            'candidate_name' => 'required|string|max:255',
        ],[
            'candidate_code.required' => 'El código es requerido.',
            'candidate_name.required' => 'El nombre es requerido.',
            'candidate_name.max' => 'El nombre es demasiado largo.',
            'candidate_code.max' => 'El código es demasiado largo.',
        ]);

        PotentialContact::create([
            'candidate_code' => $request->candidate_code,
            'candidate_name' => $request->candidate_name,
            'user_id'        => Auth::user()->id
        ]);

        return response()->json(['success' => true]);
    }

    public function update(Request $request, PotentialContact $PotentialContact)
    {
        if($PotentialContact->checked){
            return to_route('potential_contact.index');
        }

        $PotentialContact->update([
           'user_id_checked' => Auth::user()->id,
           'checked'         => true,
           'checked_at'      => now()
        ]);

        return to_route('potential_contact.index');
    }
}
