<?php

use App\Http\Controllers\admin\AdminController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\admin\PortfolioContentController;
use App\Http\Controllers\admin\PortfolioProfileController;
use App\Http\Controllers\ClientErrorController;
use App\Http\Controllers\PortfolioPublicController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
Route::prefix('')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/experience', [HomeController::class, 'experience'])->name('experience');
    Route::get('/projects', [HomeController::class, 'projects'])->name('projects');
    Route::get('/education', [HomeController::class, 'education'])->name('education');
    Route::get('/skills', [HomeController::class, 'skills'])->name('skills');
    Route::get('/contact/captcha', [HomeController::class, 'captcha'])
        ->middleware('throttle:contact-captcha')->name('contact.captcha');
    Route::post('/message', [HomeController::class, 'message'])
        ->middleware('throttle:contact-message')->name('message');
    Route::post('/client-errors', [ClientErrorController::class, 'store'])
        ->middleware('throttle:3,1')->name('client-errors');
});

Auth::routes(['register' => false]);

//Admin Side Pages
Route::group(['middleware' => 'auth'], function () {
    Route::prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index']);
        Route::get('index', [AdminController::class, 'index']);
        Route::get('profile', [AdminController::class, 'profile']);
        Route::post('profile/update/{id}', [AdminController::class, 'updateProfile']);
        Route::get('portfolio', [PortfolioProfileController::class, 'edit']);
        Route::post('portfolio', [PortfolioProfileController::class, 'update']);

        foreach (['experience', 'education', 'skill', 'project'] as $kind) {
            Route::get($kind, [PortfolioContentController::class, 'index'])->defaults('kind', $kind);
            Route::get($kind.'/create', [PortfolioContentController::class, 'create'])->defaults('kind', $kind);
            Route::post($kind.'/store', [PortfolioContentController::class, 'store'])->defaults('kind', $kind);
            Route::get($kind.'/edit/{id}', [PortfolioContentController::class, 'edit'])->defaults('kind', $kind);
            Route::post($kind.'/update/{id}', [PortfolioContentController::class, 'update'])->defaults('kind', $kind);
            Route::delete($kind.'/delete/{id}', [PortfolioContentController::class, 'destroy'])->defaults('kind', $kind);
        }
    });

    Route::prefix('admin/portfolios')->name('admin.portfolios.')->group(function () {
        Route::get('/', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'store'])->name('store');
        Route::get('/templates', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'templates'])->name('templates');
        Route::get('/documents', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'documents'])->name('documents');
        Route::get('/analytics', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'analytics'])->name('analytics');
        Route::get('/{portfolio}/edit', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'edit'])->name('edit');
        Route::put('/{portfolio}', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'update'])->name('update');
        Route::get('/{portfolio}/duplicate', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'duplicateForm'])->name('duplicate.form');
        Route::post('/{portfolio}/duplicate', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'duplicate'])->name('duplicate');
        Route::post('/{portfolio}/publish', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'publish'])->name('publish');
        Route::post('/{portfolio}/unpublish', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'unpublish'])->name('unpublish');
        Route::post('/{portfolio}/archive', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'archive'])->name('archive');
        Route::delete('/{portfolio}', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'destroy'])->name('destroy');
        Route::get('/{portfolio}/preview', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'preview'])->name('preview');
        Route::post('/{portfolio}/resume/generate', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'generateResume'])->name('resume.generate');
        Route::post('/{portfolio}/resume/upload', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'uploadResume'])->name('resume.upload');
        Route::delete('/{portfolio}/resume', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'removeResume'])->name('resume.remove');
        Route::get('/{portfolio}/documents/{documentId}', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'downloadDocument'])->whereNumber('documentId')->name('document.download');
        Route::get('/{portfolio}/documents/{documentId}/preview', [\App\Http\Controllers\admin\PortfolioAdminController::class, 'previewDocument'])->whereNumber('documentId')->name('document.preview');
    });
});

Route::get('/sitemap.xml', [PortfolioPublicController::class, 'sitemap'])->name('portfolio.sitemap');
Route::get('/resume.pdf', [PortfolioPublicController::class, 'resumeCurrentDomain'])
    ->middleware('throttle:30,1')
    ->name('portfolios.custom-domain-resume');
Route::get('/{slug}/resume.pdf', [PortfolioPublicController::class, 'resume'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->middleware('throttle:30,1')
    ->name('portfolios.resume');
Route::get('/{slug}', [PortfolioPublicController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->middleware('throttle:60,1')
    ->name('portfolios.show');
