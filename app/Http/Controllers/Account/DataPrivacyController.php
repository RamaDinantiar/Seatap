<?php

namespace App\Http\Controllers\Account;

use App\Actions\Privacy\DeleteAccount;
use App\Actions\Privacy\ExportPersonalData;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Hak pemilik data (UU PDP): unduh salinan data dan hapus akun. Dipakai penyewa dan pemilik kos. */
class DataPrivacyController extends Controller
{
    /**
     * Info untuk bagian "Data & privasi" di halaman profil/akun.
     *
     * @return array{consentedAt: ?string, termsVersion: ?string, deleteBlockers: list<string>}
     */
    public static function panel(DeleteAccount $delete): array
    {
        $user = auth()->user();

        return [
            'consentedAt' => $user->terms_accepted_at?->toIso8601String(),
            'termsVersion' => $user->terms_version,
            'deleteBlockers' => $delete->blockers($user),
        ];
    }

    public function export(Request $request, ExportPersonalData $export): StreamedResponse
    {
        $json = json_encode($export->handle($request->user()), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response()->streamDownload(fn () => print ($json), 'data-saya-seatap-'.today()->format('Y-m-d').'.json', [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function destroy(Request $request, DeleteAccount $delete): RedirectResponse
    {
        $user = $request->user();
        $request->validate([
            'password' => ['required', 'string'],
            'confirmation' => ['required', 'in:HAPUS'],
        ], [
            'password.required' => 'Masukkan kata sandi Anda.',
            'confirmation.in' => 'Ketik HAPUS (huruf besar) untuk mengonfirmasi.',
            'confirmation.required' => 'Ketik HAPUS (huruf besar) untuk mengonfirmasi.',
        ]);

        if (! $user->password || ! Hash::check((string) $request->input('password'), $user->password)) {
            throw ValidationException::withMessages(['password' => 'Kata sandi salah.']);
        }

        if ($blockers = $delete->blockers($user)) {
            throw ValidationException::withMessages(['confirmation' => $blockers[0]]);
        }

        $delete->handle($user);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('toast', ['type' => 'success', 'message' => 'Akun Anda sudah dihapus. Terima kasih telah memakai Seatap.']);
    }
}
