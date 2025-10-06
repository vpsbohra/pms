<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\PermissionController as AdminPermissionController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\LeadKanbanController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\FreelancerProfileController;
use App\Http\Controllers\PaymentController;


Route::get('/', function () {
    return redirect()->route('login');
});

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard')
        ->middleware('permission:view dashboard');
    Route::resource('contacts', ContactController::class);

    // Kanban and lead move
    Route::get('/kanban', [LeadKanbanController::class, 'index'])->name('kanban.index');
    Route::patch('/leads/{lead}/move', [LeadKanbanController::class, 'move'])->name('leads.move');

    // Minimal create/store for the "New Lead" button
        // plus bulk:
    Route::delete('/leads/bulk-destroy', [LeadController::class, 'bulkDestroy'])
        ->name('leads.bulk-destroy');
    Route::get('/leads/create', [LeadController::class, 'create'])->name('leads.create');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
    Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');
    Route::resource('portals', PortalController::class);
    Route::resource('profiles', FreelancerProfileController::class);

    Route::get('/payments', [PaymentController::class, 'page'])->name('payments.index');
    Route::get   ('/leads/{lead}/payments',                [PaymentController::class, 'index'])->name('leads.payments.index');
    Route::post  ('/leads/{lead}/payments',                [PaymentController::class, 'store'])->name('leads.payments.store');
    Route::put   ('/leads/{lead}/payments/{payment}',      [PaymentController::class, 'update'])->name('leads.payments.update');
    Route::delete('/leads/{lead}/payments/{payment}',      [PaymentController::class, 'destroy'])->name('leads.payments.destroy');
    

});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('users', AdminUserController::class);
    Route::resource('roles', AdminRoleController::class);
    Route::resource('permissions', AdminPermissionController::class)->only(['index', 'create', 'store', 'destroy']);
});



require __DIR__ . '/auth.php';
