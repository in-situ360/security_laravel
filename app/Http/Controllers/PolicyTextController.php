<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PolicyText;
use App\Models\TranslatePolicyText;

class PolicyTextController extends Controller
{
    public function edit()
    {
        $policy = PolicyText::first(); // asumimos que solo hay una fila
        return view('policy.edit', compact('policy'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'value' => 'required|string',
        ]);

        $policy = PolicyText::first();
        $policy->update([
            'value' => $request->input('value'),
        ]);

        $translationsController = new TranslationsController();
        $translation = $translationsController->translatePolicy($request->input('value'));

        return redirect()->back()->with('success', 'Política actualizada correctamente.');
    }



    public function getPolicyTextValue(Request $request)
    {
        $languaje=$request->language_code;
        if($languaje=='en'){
            $pt=PolicyText::first();
            return $pt;

        }
        else{
            $pt=TranslatePolicyText::where('language_code',$languaje)->first();
            return $pt;
        }
    }
}
