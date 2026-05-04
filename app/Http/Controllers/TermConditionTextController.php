<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TermConditionText;
use App\Models\TranslateTermConditionText;

class TermConditionTextController extends Controller
{
    public function edit()
    {
        $tercon = TermConditionText::first(); // asumimos que solo hay una fila
        return view('tercon.edit', compact('tercon'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'value' => 'required|string',
        ]);

        $tercon = TermConditionText::first();
        $tercon->update([
            'value' => $request->input('value'),
        ]);

        $translationsController = new TranslationsController();
        $translation = $translationsController->translateTermsAndConditions($request->input('value'));

        return redirect()->back()->with('success', 'Terminos y condiciones actualizados correctamente.');
    }



    public function getTerConTextValue(Request $request)
    {
        $languaje=$request->language_code;
        if($languaje=='en'){
            $pt=TermConditionText::first();
            return $pt;

        }
        else{
            $pt=TranslateTermConditionText::where('language_code',$languaje)->first();
            return $pt;
        }
    }
}
