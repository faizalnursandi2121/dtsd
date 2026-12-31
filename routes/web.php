<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetPhotoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PmController;
use App\Http\Controllers\PmReportController;
use App\Http\Controllers\PmTemplateController;
use App\Http\Controllers\ServiceTypeController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\WorkInstructionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/lupa-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'forgot'])->middleware('throttle:5,1')->name('password.forgot');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'password'])->name('profile.password');

    // Data Asset: Super Admin dan Admin. Cakupan data dibatasi di server (Asset::visibleTo).
    Route::prefix('asset')->name('assets.')->where(['asset' => '[0-9]+', 'photo' => '[0-9]+'])->group(function () {
        Route::get('/', [AssetController::class, 'index'])->name('index');
        Route::get('/detail', [AssetController::class, 'detail'])->name('detail');
        Route::get('/ekspor', [AssetController::class, 'export'])->name('export');
        Route::get('/tambah', [AssetController::class, 'create'])->name('create');
        Route::post('/', [AssetController::class, 'store'])->name('store');
        Route::get('/{asset}/ubah', [AssetController::class, 'edit'])->name('edit');
        Route::put('/{asset}', [AssetController::class, 'update'])->name('update');
        Route::delete('/{asset}', [AssetController::class, 'destroy'])->name('destroy');
        // Foto bukti pengecekan (audit) untuk kategori APD
        Route::get('/{asset}/foto', [AssetPhotoController::class, 'index'])->name('photos');
        Route::post('/{asset}/foto', [AssetPhotoController::class, 'store'])->name('photos.store');
        Route::get('/foto/{photo}/berkas', [AssetPhotoController::class, 'file'])->name('photos.file');
        Route::delete('/foto/{photo}', [AssetPhotoController::class, 'destroy'])->name('photos.destroy');
    });

    Route::prefix('masuk-keluar')->name('transactions.')->group(function () {
        Route::get('/', [TransactionController::class, 'index'])->name('index');
        Route::get('/ekspor', [TransactionController::class, 'export'])->name('export');
        Route::post('/', [TransactionController::class, 'store'])->name('store');
        Route::post('/{id}/batal', [TransactionController::class, 'void'])->middleware('role:super_admin')->whereNumber('id')->name('void');
    });

    // Data Karyawan: semua user melihat (Admin hanya wilayahnya); ubah data hanya Super Admin.
    Route::prefix('karyawan')->name('employees.')->group(function () {
        Route::get('/', [EmployeeController::class, 'index'])->name('index');
        Route::get('/ekspor', [EmployeeController::class, 'export'])->name('export');
        Route::middleware('role:super_admin')->where(['employee' => '[0-9]+'])->group(function () {
            Route::post('/', [EmployeeController::class, 'store'])->name('store');
            Route::put('/{employee}', [EmployeeController::class, 'update'])->name('update');
            Route::delete('/{employee}', [EmployeeController::class, 'destroy'])->name('destroy');
        });
    });

    // Jadwal PM: semua user melihat jadwal lokasinya; Super Admin membuat jadwal & kuota; Admin pengelola menjadwalkan ulang/merealisasikan.
    Route::prefix('jadwal-pm')->name('pm.')->where(['pm' => '[0-9]+', 'location' => '[0-9]+'])->group(function () {
        Route::get('/', [PmController::class, 'index'])->name('index');
        Route::get('/kuota', [PmController::class, 'quota'])->name('quota');
        Route::get('/kuota/ekspor', [PmController::class, 'quotaExport'])->name('quota.export');
        Route::get('/ekspor', [PmController::class, 'export'])->name('export');
        Route::middleware('role:super_admin')->group(function () {
            Route::get('/tambah', [PmController::class, 'create'])->name('create');
            Route::post('/', [PmController::class, 'store'])->name('store');
            Route::get('/{pm}/ubah', [PmController::class, 'edit'])->name('edit');
            Route::put('/{pm}', [PmController::class, 'update'])->name('update');
            Route::delete('/{pm}', [PmController::class, 'destroy'])->name('destroy');
            Route::post('/{pm}/batal', [PmController::class, 'cancel'])->name('cancel');
            Route::put('/kuota/{location}', [PmController::class, 'interval'])->name('interval');
        });
        Route::get('/{pm}/laporan', [PmController::class, 'report'])->name('report');
    });

    // PM Harian & PM Bulanan: form + dokumentasi foto, diisi Admin (EOS); Super Admin melihat, mencetak, dan membuka kembali.
    // Template PM: hanya Super Admin.
    Route::prefix('pm-template')->name('pmt.')->middleware('role:super_admin')->where(['template' => '[0-9]+'])->group(function () {
        Route::get('/', [PmTemplateController::class, 'index'])->name('index');
        Route::get('/buat', [PmTemplateController::class, 'create'])->name('create');
        Route::match(['post', 'put'], '/pratinjau', [PmTemplateController::class, 'previewDraft'])->name('preview.draft');
        Route::post('/', [PmTemplateController::class, 'store'])->name('store');
        Route::get('/{template}/ubah', [PmTemplateController::class, 'edit'])->name('edit');
        Route::put('/{template}', [PmTemplateController::class, 'update'])->name('update');
        Route::post('/{template}/tampil', [PmTemplateController::class, 'toggle'])->name('toggle');
        Route::post('/{template}/duplikat', [PmTemplateController::class, 'duplicate'])->name('duplicate');
        Route::get('/{template}/pratinjau', [PmTemplateController::class, 'preview'])->name('preview');
        Route::delete('/{template}', [PmTemplateController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('pm-laporan')->name('pmr.')->where(['report' => '[0-9]+', 'type' => 'harian|bulanan', 'slot' => '[a-z0-9_]+'])->group(function () {
        Route::get('/rekap-harian', [PmReportController::class, 'recap'])->name('recap');
        Route::get('/laporan/{report}', [PmReportController::class, 'edit'])->name('edit');
        Route::put('/laporan/{report}', [PmReportController::class, 'update'])->name('update');
        Route::post('/laporan/{report}/final', [PmReportController::class, 'finalize'])->name('finalize');
        Route::post('/laporan/{report}/buka-kembali', [PmReportController::class, 'reopen'])->middleware('role:super_admin')->name('reopen');
        Route::delete('/laporan/{report}', [PmReportController::class, 'destroy'])->name('destroy');
        Route::get('/laporan/{report}/cetak', [PmReportController::class, 'print'])->name('print');
        Route::get('/laporan/{report}/pdf', [PmReportController::class, 'pdf'])->name('pdf');
        Route::post('/laporan/{report}/foto', [PmReportController::class, 'photoStore'])->name('photo.store');
        Route::delete('/laporan/{report}/foto', [PmReportController::class, 'photoDestroy'])->name('photo.destroy');
        Route::get('/laporan/{report}/foto/{slot}', [PmReportController::class, 'photoShow'])->name('photo.show');
        Route::get('/{type}', [PmReportController::class, 'index'])->name('index');
        Route::get('/{type}/buat', [PmReportController::class, 'create'])->name('create');
        Route::post('/{type}', [PmReportController::class, 'store'])->name('store');
    });

    // Data Survei: semua user melihat dan mengunduh; input hanya di lokasi yang dikelola, ubah/hapus hanya milik sendiri (Super Admin semua).
    Route::prefix('survei')->name('surveys.')->where(['survey' => '[0-9]+', 'file' => '[0-9]+'])->group(function () {
        Route::get('/', [SurveyController::class, 'index'])->name('index');
        Route::get('/ekspor', [SurveyController::class, 'export'])->name('export');
        Route::get('/tambah', [SurveyController::class, 'create'])->name('create');
        Route::post('/', [SurveyController::class, 'store'])->name('store');
        Route::get('/berkas/{file}', [SurveyController::class, 'file'])->name('file');
        Route::get('/{survey}', [SurveyController::class, 'show'])->name('show');
        Route::get('/{survey}/ubah', [SurveyController::class, 'edit'])->name('edit');
        Route::put('/{survey}', [SurveyController::class, 'update'])->name('update');
        Route::delete('/{survey}', [SurveyController::class, 'destroy'])->name('destroy');
    });

    // Work Instruction: semua user melihat, mengunduh, mencetak; ubah data hanya Super Admin.
    Route::prefix('work-instruction')->name('wi.')->where(['wi' => '[0-9]+', 'attachment' => '[0-9]+'])->group(function () {
        Route::get('/', [WorkInstructionController::class, 'index'])->name('index');
        Route::get('/lampiran/{attachment}', [WorkInstructionController::class, 'attachment'])->name('attachment');
        Route::get('/gabungan/pdf', [WorkInstructionController::class, 'bulkPdf'])->name('bulk.pdf');
        Route::get('/gabungan/cetak', [WorkInstructionController::class, 'bulkPrint'])->name('bulk.print');
        Route::middleware('role:super_admin')->group(function () {
            Route::get('/tambah', [WorkInstructionController::class, 'create'])->name('create');
            Route::post('/', [WorkInstructionController::class, 'store'])->name('store');
            Route::get('/{wi}/ubah', [WorkInstructionController::class, 'edit'])->name('edit');
            Route::put('/{wi}', [WorkInstructionController::class, 'update'])->name('update');
            Route::delete('/{wi}', [WorkInstructionController::class, 'destroy'])->name('destroy');
        });
        Route::get('/{wi}', [WorkInstructionController::class, 'show'])->name('show');
        Route::get('/{wi}/pdf', [WorkInstructionController::class, 'pdf'])->name('pdf');
    });

    // Form Checklist: diisi oleh Admin dan Super Admin. Admin hanya mengakses miliknya (dicek di controller).
    Route::prefix('checklist')->name('checklists.')->where(['checklist' => '[0-9]+', 'wi' => '[0-9]+'])->group(function () {
        Route::get('/', [ChecklistController::class, 'index'])->name('index');
        Route::get('/riwayat', [ChecklistController::class, 'history'])->name('history');
        Route::get('/form-kosong-gabungan/pdf', [ChecklistController::class, 'blankMultiPdf'])->name('blank.multi.pdf');
        Route::get('/form-kosong-gabungan/cetak', [ChecklistController::class, 'blankMultiPrint'])->name('blank.multi.print');
        Route::get('/form-kosong/{wi}', [ChecklistController::class, 'blankPrint'])->name('blank.print');
        Route::get('/form-kosong/{wi}/pdf', [ChecklistController::class, 'blankPdf'])->name('blank.pdf');
        Route::get('/buat/{wi}', [ChecklistController::class, 'create'])->name('create');
        Route::post('/buat/{wi}', [ChecklistController::class, 'store'])->name('store');
        Route::get('/{checklist}', [ChecklistController::class, 'show'])->name('show');
        Route::put('/{checklist}', [ChecklistController::class, 'update'])->name('update');
        Route::delete('/{checklist}', [ChecklistController::class, 'destroy'])->name('destroy');
        Route::get('/{checklist}/cetak', [ChecklistController::class, 'print'])->name('print');
        Route::get('/{checklist}/pdf', [ChecklistController::class, 'pdf'])->name('pdf');
    });

    // Log Aktivitas: Super Admin melihat semua, Admin hanya wilayahnya (dibatasi di controller).
    Route::get('/log-aktivitas', [ActivityLogController::class, 'index'])->name('logs.index');
    Route::get('/log-aktivitas/ekspor', [ActivityLogController::class, 'export'])->name('logs.export');

    // Hanya Super Admin. Dicek di server oleh middleware "role".
    Route::middleware('role:super_admin')->group(function () {
        Route::prefix('master')->name('master.')
            ->where(['entity' => 'wilayah|kategori|subkategori', 'id' => '[0-9]+', 'customer' => '[0-9]+', 'type' => '[0-9]+'])
            ->group(function () {
                Route::redirect('lokasi', '/master/pelanggan');
                Route::redirect('fieldlayanan', '/master/jenis-layanan');
                Route::get('jenis-layanan', [ServiceTypeController::class, 'index'])->name('jenis.index');
                Route::get('jenis-layanan/tambah', [ServiceTypeController::class, 'create'])->name('jenis.create');
                Route::post('jenis-layanan', [ServiceTypeController::class, 'store'])->name('jenis.store');
                Route::get('jenis-layanan/{type}/ubah', [ServiceTypeController::class, 'edit'])->name('jenis.edit');
                Route::put('jenis-layanan/{type}', [ServiceTypeController::class, 'update'])->name('jenis.update');
                Route::patch('jenis-layanan/{type}/status', [ServiceTypeController::class, 'toggle'])->name('jenis.toggle');
                Route::delete('jenis-layanan/{type}', [ServiceTypeController::class, 'destroy'])->name('jenis.destroy');
                Route::get('pelanggan', [CustomerController::class, 'index'])->name('pelanggan.index');
                Route::get('pelanggan/ekspor', [CustomerController::class, 'export'])->name('pelanggan.export');
                Route::get('pelanggan/tambah', [CustomerController::class, 'create'])->name('pelanggan.create');
                Route::post('pelanggan', [CustomerController::class, 'store'])->name('pelanggan.store');
                Route::get('pelanggan/{customer}/ubah', [CustomerController::class, 'edit'])->name('pelanggan.edit');
                Route::put('pelanggan/{customer}', [CustomerController::class, 'update'])->name('pelanggan.update');
                Route::patch('pelanggan/{customer}/status', [CustomerController::class, 'toggle'])->name('pelanggan.toggle');
                Route::delete('pelanggan/{customer}', [CustomerController::class, 'destroy'])->name('pelanggan.destroy');
                Route::get('{entity}', [MasterDataController::class, 'index'])->name('index');
                Route::post('{entity}', [MasterDataController::class, 'store'])->name('store');
                Route::put('{entity}/{id}', [MasterDataController::class, 'update'])->name('update');
                Route::patch('{entity}/{id}/status', [MasterDataController::class, 'toggle'])->name('toggle');
                Route::delete('{entity}/{id}', [MasterDataController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('user')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
            Route::patch('/{user}/status', [UserController::class, 'toggle'])->name('toggle');
            Route::post('/{user}/reset-password', [UserController::class, 'resetPassword'])->name('reset');
            Route::post('/permintaan/{resetRequest}/tolak', [UserController::class, 'rejectRequest'])->name('reject');
        });
    });
});
