<?php

use App\Http\Controllers\AttendeeController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\OrganiserController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| The public website. Administration lives in the Filament panels:
| /admin (AdminPanelProvider) and /dashboard (OrganiserPanelProvider).
|
*/

Route::get('/', [PagesController::class, 'home'])->name('home');

Route::view('/join-us', 'pages.split')->name('pages.join-us');
Route::view('/organiser-registration', 'pages.registration')->name('pages.organiser-registration');
Route::get('/events', [PagesController::class, 'events'])->name('events');
Route::view('/contact', 'pages.contact')->name('pages.contact');
Route::view('/about', 'pages.about')->name('pages.about');
Route::view('/split', 'pages.split')->name('pages.split');
Route::post('/contact', [ContactController::class, 'contactFormSent'])->middleware(ProtectAgainstSpam::class)->name('contact-form-sent');

Route::post('organiser', [OrganiserController::class, 'store'])->name('organiser.store');
Route::view('/organiser-submitted', 'organiser.submitted')->name('organiser.submitted');
Route::get('activate', [UserController::class, 'activate'])->name('account.activate');
Route::post('/register-attendee', [RegisteredUserController::class, 'storeAttendee'])->name('register.attendee');

Route::get('fest-event/{slug}', [EventController::class, 'showBySlug'])->name('event.show-by-slug');
Route::get('event-preview/{slug}', [EventController::class, 'preview'])->middleware('auth')->name('event.preview');
Route::get('booking-cancellation/{uuid}', [PagesController::class, 'booking_cancellation'])->name('booking.cancel');
Route::get('attendee/bookings', [AttendeeController::class, 'bookings'])->middleware('auth')->name('attendee.bookings');

// Old backend addresses that live on in bookmarks and sent emails.
Route::redirect('dashboard/index', '/dashboard');
Route::redirect('admin/dashboard', '/admin');
Route::redirect('admin/dashboard/organisers', '/admin/organisers');
Route::redirect('admin/event/{id}', '/admin/events/{id}');
Route::redirect('administrator', '/admin');

require __DIR__.'/auth.php';
