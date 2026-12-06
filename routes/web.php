<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/login', 'welcome')->name('login');
Route::view('/register', 'welcome');
Route::view('/activation', 'welcome');

Route::view('/member/{page}', 'welcome')->whereIn('page', [
    'home', 'tracker', 'missions', 'rewards', 'profile', 'notifications',
    'profile/edit', 'profile/social', 'profile/privacy', 'profile/data-rights',
]);
Route::view('/admin/{page}', 'welcome')->whereIn('page', [
    'dashboard', 'members', 'missions', 'submissions', 'participation',
    'points', 'reports', 'profile',
]);

Route::get('/kebijakan/{slug}', function (string $slug) {
    $policies = [
        'ketentuan-program' => config('consent_documents.program_terms'),
        'data-progres' => config('consent_documents.progress_data'),
        'leaderboard' => [
            'title' => 'Ketentuan Nama Tampilan Publik Leaderboard',
            'version' => config('hai.policies.leaderboard_display.version') ?: 'v1.0',
            'notice' => 'Dokumen ringkasan operasional Phase 1. Perbarui atau sahkan naskah final bersama tim Legal/PIC sebelum peluncuran produksi.',
            'sections' => [
                [
                    'heading' => 'Visibilitas nama tampilan',
                    'body' => 'Hanya nama tampilan publik yang Anda atur serta persetujuan leaderboard yang aktif yang akan ditampilkan bersama total poin partisipasi mingguan atau bulanan.',
                ],
                [
                    'heading' => 'Pencabutan persetujuan',
                    'body' => 'Anda dapat mencabut persetujuan tampilan leaderboard kapan saja melalui menu Profile tanpa menghapus catatan poin pribadi Anda.',
                ],
            ],
        ],
    ];

    abort_unless(isset($policies[$slug]), 404);

    return view('policies.show', ['policy' => $policies[$slug]]);
})->whereIn('slug', ['ketentuan-program', 'data-progres', 'leaderboard']);
