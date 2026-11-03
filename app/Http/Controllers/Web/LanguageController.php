<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RealRashid\SweetAlert\Facades\Alert;

class LanguageController extends Controller
{
    /**
     * Alihkan bahasa aktif aplikasi (ID atau EN).
     */
    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        $allowed = ['id', 'en'];

        if (!in_array($locale, $allowed, true)) {
            $locale = 'id';
        }

        $request->session()->put('locale', $locale);
        app()->setLocale($locale);

        $message = $locale === 'id' 
            ? 'Bahasa antarmuka berhasil diubah ke Bahasa Indonesia.' 
            : 'Interface language successfully changed to English.';

        Alert::success($locale === 'id' ? 'Bahasa Diperbarui' : 'Language Updated', $message);

        return redirect()->back()->with('success', $message);
    }
}
