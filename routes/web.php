<?php

use App\Http\Controllers\Account\DataPrivacyController;
use App\Http\Controllers\Auth\AuthPageController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\ComplaintPhotoController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\Owner;
use App\Http\Controllers\PayLinkController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PlaceSuggestController;
use App\Http\Controllers\Public\PropertyController as PublicPropertyController;
use App\Http\Controllers\Public\SearchController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Tenant;
use App\Http\Controllers\Webhooks\XenditWebhookController;
use App\Models\User;
use App\Support\Seo;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
| Publik (TRD 4.1)
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/cari', [SearchController::class, 'index'])->name('search');
Route::get('/lokasi/saran', PlaceSuggestController::class)->middleware('throttle:60,1')->name('places.suggest');
Route::get('/kos/{property:slug}', [PublicPropertyController::class, 'show'])->name('property.show');
Route::get('/area/{area:slug}', [SearchController::class, 'area'])->name('area.show');
Route::get('/kredit-foto', fn () => Inertia::render('public/credits', [
    'seo' => Seo::make('Kredit Foto', 'Daftar fotografer dan lisensi Creative Commons untuk foto kawasan yang dipakai di Seatap.', '/kredit-foto'),
]))->name('credits');
Route::get('/kebijakan-privasi', fn () => Inertia::render('public/privacy', [
    'seo' => Seo::make('Kebijakan Privasi', 'Data pribadi apa yang dikumpulkan Seatap, untuk apa, siapa yang dapat melihatnya, berapa lama disimpan, dan hak Anda sesuai UU Pelindungan Data Pribadi.', '/kebijakan-privasi'),
    'version' => config('seatap.legal.privacy_version'),
    'reviewed' => config('seatap.legal.reviewed'),
]))->name('legal.privacy');
Route::get('/syarat-ketentuan', fn () => Inertia::render('public/terms', [
    'seo' => Seo::make('Syarat & Ketentuan', 'Syarat penggunaan Seatap untuk pencari kos, penghuni, dan pemilik kos: akun, pengajuan sewa, pembayaran, dan penyelesaian sengketa.', '/syarat-ketentuan'),
    'version' => config('seatap.legal.terms_version'),
    'reviewed' => config('seatap.legal.reviewed'),
]))->name('legal.terms');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
// robots.txt dinamis: di luar produksi (staging) seluruh situs ditutup dari mesin pencari.
Route::get('/robots.txt', fn () => response(app()->isProduction()
    ? "User-agent: *\nDisallow: /akun\nDisallow: /pemilik\nDisallow: /admin\nDisallow: /bayar/\nDisallow: /undangan/\nDisallow: /keluhan-foto/\n\nSitemap: ".url('/sitemap.xml')."\n"
    : "User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']))->name('robots');

/*
| Webhook penyedia pembayaran (tanpa CSRF; diverifikasi lewat x-callback-token)
*/
Route::post('/webhooks/xendit/invoice', [XenditWebhookController::class, 'invoice'])->middleware('throttle:300,1')->name('webhooks.xendit.invoice');
// Hak pemilik data (UU PDP): unduh salinan data & hapus akun, untuk penyewa dan pemilik.
Route::middleware(['auth', 'account:penyewa,pemilik'])->group(function () {
    Route::get('/data-saya/unduh', [DataPrivacyController::class, 'export'])->middleware('throttle:5,1')->name('privacy.export');
    Route::post('/data-saya/hapus', [DataPrivacyController::class, 'destroy'])->middleware('throttle:5,1')->name('privacy.destroy');

    // Pendaftaran multi-langkah: langkah 2 dst. setelah akun dibuat. Boleh dilewati.
    Route::get('/mulai', [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('/mulai/preferensi', [OnboardingController::class, 'savePreferences'])->middleware('throttle:30,1')->name('onboarding.preferences');
    Route::post('/mulai/profil', [OnboardingController::class, 'saveProfile'])->middleware('throttle:30,1')->name('onboarding.profile');
    Route::post('/mulai/usaha', [OnboardingController::class, 'saveBusiness'])->middleware('throttle:30,1')->name('onboarding.business');
    Route::post('/mulai/selesai', [OnboardingController::class, 'finish'])->middleware('throttle:30,1')->name('onboarding.finish');
});

// Foto keluhan privat: signed URL 10 menit + cek akses di controller (TRD 11).
Route::get('/keluhan-foto/{photo}', [ComplaintPhotoController::class, 'show'])->middleware(['auth', 'signed'])->name('complaint-photos.show');
Route::post('/webhooks/xendit/account', [XenditWebhookController::class, 'account'])->middleware('throttle:60,1')->name('webhooks.xendit.account');

/*
| Autentikasi: halaman GET memakai URL berbahasa Indonesia; POST ditangani Fortify.
*/
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthPageController::class, 'login'])->name('login');
    Route::get('/daftar', [AuthPageController::class, 'register'])->name('register');
    // Verifikasi OTP setelah daftar; akun belum boleh masuk sebelum kode benar.
    Route::get('/verifikasi', [VerificationController::class, 'show'])->name('otp.show');
    Route::post('/verifikasi', [VerificationController::class, 'verify'])->middleware('throttle:10,1,otp-verify')->name('otp.verify');
    Route::post('/verifikasi/kirim-ulang', [VerificationController::class, 'resend'])->middleware('throttle:6,1,otp-resend')->name('otp.resend');
    Route::get('/lupa-kata-sandi', [AuthPageController::class, 'forgotPassword'])->name('password.request');
    Route::get('/atur-ulang-kata-sandi/{token}', [AuthPageController::class, 'resetPassword'])->name('password.reset');
});
/*
| Undangan penghuni yang ditambahkan pemilik (PRD AUTH-04)
*/
Route::get('/undangan/{token}', [InvitationController::class, 'show'])->name('invitation.show');
Route::post('/undangan/{token}', [InvitationController::class, 'accept'])->middleware('throttle:10,1')->name('invitation.accept');

Route::get('/konfirmasi-kata-sandi', [AuthPageController::class, 'confirmPassword'])->middleware('auth')->name('password.confirm');

/*
| Link bayar tanpa login (PRD PAY-02)
*/
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/bayar/{token}', [PayLinkController::class, 'show'])->name('pay.show');
    Route::post('/bayar/{token}', [PayLinkController::class, 'pay'])->name('pay.start');
    Route::get('/bayar/{token}/selesai', [PayLinkController::class, 'done'])->name('pay.done');
    Route::get('/bayar/{token}/status', [PayLinkController::class, 'status'])->name('pay.status');
    // Checkout simulasi pengganti halaman Xendit selama pengembangan. Tidak didaftarkan di produksi.
    if (! app()->isProduction()) {
        Route::get('/simulasi-bayar/{payment}', [PayLinkController::class, 'simulate'])->name('pay.simulate');
        Route::post('/simulasi-bayar/{payment}', [PayLinkController::class, 'simulateConfirm'])->name('pay.simulate.confirm');
    }
});

/*
| Penyewa: pencari & penghuni
*/
Route::middleware(['auth', 'account:penyewa', 'throttle:300,1,tenant-all'])->prefix('akun')->name('tenant.')->group(function () {
    Route::get('/', [Tenant\HomeController::class, 'index'])->name('home');
    Route::get('/kamar', [Tenant\RoomController::class, 'show'])->name('room');
    Route::get('/tagihan', [Tenant\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/tagihan/{invoice}', [Tenant\InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/tagihan/{invoice}/bayar', [Tenant\InvoiceController::class, 'pay'])->name('invoices.pay');
    Route::get('/riwayat', [Tenant\InvoiceController::class, 'history'])->name('history');
    Route::get('/keluhan', [Tenant\ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/keluhan/buat', [Tenant\ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/keluhan', [Tenant\ComplaintController::class, 'store'])->middleware('throttle:10,1,complaint-new')->name('complaints.store');
    Route::get('/keluhan/{complaint}', [Tenant\ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/keluhan/{complaint}/batal', [Tenant\ComplaintController::class, 'cancel'])->name('complaints.cancel');
    Route::get('/pengajuan', [Tenant\ApplicationController::class, 'index'])->name('applications.index');
    Route::post('/pengajuan', [Tenant\ApplicationController::class, 'store'])->middleware('throttle:10,1,apply')->name('applications.store');
    Route::post('/pengajuan/{application}/batal', [Tenant\ApplicationController::class, 'cancel'])->name('applications.cancel');
    // Chat dengan pemilik kos (terpisah dari pengajuan sewa).
    Route::get('/pesan', [Tenant\ConversationController::class, 'index'])->name('messages.index');
    Route::post('/pesan', [Tenant\ConversationController::class, 'start'])->middleware('throttle:20,1')->name('messages.start');
    Route::get('/pesan/{conversation}', [Tenant\ConversationController::class, 'show'])->name('messages.show');
    Route::post('/pesan/{conversation}', [Tenant\ConversationController::class, 'reply'])->middleware('throttle:30,1')->name('messages.reply');
    Route::get('/cari', [SearchController::class, 'index'])->name('search');
    Route::get('/favorit', [Tenant\FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorit/{property}', [Tenant\FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::get('/profil', [Tenant\ProfileController::class, 'edit'])->name('profile');
    Route::put('/profil', [Tenant\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/preferensi', [Tenant\ProfileController::class, 'updatePreferences'])->name('profile.preferences');
});

/*
| Pemilik kos
*/
Route::middleware(['auth', 'account:pemilik', 'throttle:300,1,owner-all'])->prefix('pemilik')->name('owner.')->group(function () {
    Route::get('/', [Owner\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/properti', [Owner\PropertyController::class, 'index'])->name('properties.index');
    Route::get('/properti/tambah', [Owner\PropertyController::class, 'create'])->name('properties.create');
    Route::post('/properti/tautan-maps', [Owner\AddressLookupController::class, 'fromLink'])->middleware('throttle:20,1')->name('properties.maps-link');
    Route::get('/properti/cari-titik', [Owner\AddressLookupController::class, 'locate'])->middleware('throttle:20,1')->name('properties.locate');
    Route::post('/properti', [Owner\PropertyController::class, 'store'])->name('properties.store');
    Route::get('/properti/{property}', [Owner\PropertyController::class, 'show'])->name('properties.show');
    Route::post('/properti/{property}/foto', [Owner\PropertyController::class, 'storePhotos'])->middleware('throttle:30,1')->name('properties.photos.store');
    Route::delete('/properti/{property}/foto/{photo}', [Owner\PropertyController::class, 'destroyPhoto'])->name('properties.photos.destroy');
    Route::patch('/properti/{property}/foto/{photo}/sampul', [Owner\PropertyController::class, 'coverPhoto'])->name('properties.photos.cover');
    Route::post('/properti/{property}/ajukan', [Owner\PropertyController::class, 'submit'])->name('properties.submit');
    Route::patch('/properti/{property}/pengingat', [Owner\PropertyController::class, 'updateReminders'])->name('properties.reminders');
    Route::post('/properti/{property}/tipe-kamar', [Owner\PropertyController::class, 'storeRoomType'])->name('properties.room-types.store');

    Route::get('/kamar', [Owner\RoomController::class, 'index'])->name('rooms.index');
    Route::post('/kamar', [Owner\RoomController::class, 'store'])->name('rooms.store');
    Route::patch('/kamar/{room}/status', [Owner\RoomController::class, 'updateStatus'])->name('rooms.status');

    Route::get('/pengajuan', [Owner\ApplicationController::class, 'index'])->name('applications.index');
    Route::post('/pengajuan/{application}/setujui', [Owner\ApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('/pengajuan/{application}/tolak', [Owner\ApplicationController::class, 'reject'])->name('applications.reject');

    Route::get('/pesan', [Owner\ConversationController::class, 'index'])->name('messages.index');
    Route::get('/pesan/{conversation}', [Owner\ConversationController::class, 'show'])->name('messages.show');
    Route::post('/pesan/{conversation}', [Owner\ConversationController::class, 'reply'])->middleware('throttle:30,1')->name('messages.reply');
    Route::post('/pesan/{conversation}/blokir', [Owner\ConversationController::class, 'block'])->middleware('throttle:20,1')->name('messages.block');
    Route::delete('/pesan/{conversation}/blokir', [Owner\ConversationController::class, 'unblock'])->middleware('throttle:20,1')->name('messages.unblock');
    Route::post('/pesan/{conversation}/laporan', [Owner\ConversationController::class, 'report'])->middleware('throttle:10,1')->name('messages.report');

    Route::get('/penghuni', [Owner\TenantController::class, 'index'])->name('tenants.index');
    Route::get('/penghuni/ekspor', [Owner\TenantController::class, 'export'])->middleware('throttle:20,1')->name('tenants.export');
    Route::get('/penghuni/impor', [Owner\TenantImportController::class, 'create'])->name('tenants.import');
    Route::get('/penghuni/impor/template', [Owner\TenantImportController::class, 'template'])->name('tenants.import.template');
    Route::post('/penghuni/impor', [Owner\TenantImportController::class, 'preview'])->middleware('throttle:20,1')->name('tenants.import.preview');
    Route::post('/penghuni/impor/simpan', [Owner\TenantImportController::class, 'store'])->middleware('throttle:10,1')->name('tenants.import.store');
    Route::get('/penghuni/tambah', [Owner\TenantController::class, 'create'])->name('tenants.create');
    Route::post('/penghuni', [Owner\TenantController::class, 'store'])->name('tenants.store');
    Route::get('/penghuni/{tenancy}', [Owner\TenantController::class, 'show'])->name('tenants.show');
    Route::post('/penghuni/{tenancy}/akhiri', [Owner\TenantController::class, 'end'])->name('tenants.end');
    Route::post('/penghuni/{tenancy}/pindah-kamar', [Owner\TenantController::class, 'move'])->name('tenants.move');
    Route::post('/penghuni/{tenancy}/tarif', [Owner\TenantController::class, 'changeRate'])->name('tenants.rate');
    Route::patch('/penghuni/{tenancy}/masa-sewa', [Owner\TenantController::class, 'updateTerm'])->name('tenants.term');
    Route::post('/penghuni/{tenancy}/undangan', [Owner\TenantController::class, 'resendInvitation'])->middleware('throttle:6,1,invite-resend')->name('tenants.invite');

    Route::get('/tagihan', [Owner\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/tagihan/ekspor', [Owner\InvoiceController::class, 'export'])->middleware('throttle:20,1')->name('invoices.export');
    Route::post('/tagihan', [Owner\InvoiceController::class, 'store'])->name('invoices.store');
    Route::post('/tagihan/{invoice}/lunas-manual', [Owner\InvoiceController::class, 'markPaid'])->name('invoices.mark-paid');
    Route::post('/tagihan/{invoice}/batal', [Owner\InvoiceController::class, 'cancel'])->name('invoices.cancel');
    Route::post('/tagihan/{invoice}/kirim-ulang', [Owner\InvoiceController::class, 'resend'])->middleware('throttle:6,1,invoice-resend')->name('invoices.resend');

    Route::get('/pengeluaran', [Owner\ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/pengeluaran', [Owner\ExpenseController::class, 'store'])->name('expenses.store');
    Route::delete('/pengeluaran/{expense}', [Owner\ExpenseController::class, 'destroy'])->name('expenses.destroy');

    Route::get('/keluhan', [Owner\ComplaintController::class, 'index'])->name('complaints.index');
    Route::post('/keluhan/{complaint}/status', [Owner\ComplaintController::class, 'updateStatus'])->name('complaints.status');

    Route::get('/laporan', [Owner\ReportController::class, 'index'])->name('reports.index');
    Route::post('/notifikasi/baca-semua', [Owner\NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifikasi/{id}', [Owner\NotificationController::class, 'open'])->name('notifications.open');
    Route::get('/laporan/ekspor', [Owner\ReportController::class, 'export'])->middleware('throttle:20,1')->name('reports.export');
    Route::get('/akun', [Owner\AccountController::class, 'show'])->name('account');
    Route::patch('/akun/kontak', [Owner\AccountController::class, 'updateContact'])->name('account.contact');
    Route::patch('/akun/usaha', [Owner\AccountController::class, 'updateBusiness'])->name('account.business');
    Route::get('/pembayaran', [Owner\PaymentSettingsController::class, 'show'])->name('payments.settings');
    Route::post('/pembayaran/aktifkan', [Owner\PaymentSettingsController::class, 'activate'])->middleware('throttle:6,1')->name('payments.activate');
    Route::post('/pembayaran/perbarui', [Owner\PaymentSettingsController::class, 'refresh'])->middleware('throttle:12,1')->name('payments.refresh');
});

/*
| Masuk cepat untuk akun demo — hanya aktif di lingkungan lokal.
*/
if (app()->isLocal()) {
    Route::get('/_demo/masuk/{email}', function (string $email) {
        // Admin tidak lewat jalan pintas ini: panel admin selalu meminta 2FA.
        $user = User::where('email', $email)->where('email', 'like', '%@seatap.test')->where('account_type', '!=', 'admin')->firstOrFail();
        auth()->login($user);

        $target = request('ke');

        // Hanya path internal: "//situs-lain.com" juga diawali "/" tetapi mengarah ke luar.
        return redirect(is_string($target) && preg_match('#^/(?![/\\\\])#', $target) ? $target : $user->homeRoute());
    })->name('demo.login');
}
