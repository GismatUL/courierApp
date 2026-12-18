<?php

use App\Modules\Website\Livewire;
use Illuminate\Support\Facades\Route;

// Sayt. Loaded by WebsiteServiceProvider under /admin, name "admin.", "web" middleware.

Route::middleware(['auth', 'active'])->group(function () {
    Route::livewire('/business-leads', Livewire\BusinessLeads::class)->name('business-leads.index')->can('business_lead_read');
    Route::livewire('/courier-applications', Livewire\CourierApplications::class)->name('courier-applications.index')->can('courier_application_read');
    Route::livewire('/website/cities', Livewire\Cities::class)->name('website.cities')->can('website_content_read');
    Route::livewire('/website/faq', Livewire\Faqs::class)->name('website.faq')->can('website_content_read');
    Route::livewire('/website/solutions', Livewire\Solutions::class)->name('website.solutions')->can('website_content_read');
    Route::livewire('/website/legal', Livewire\LegalPages::class)->name('website.legal')->can('website_content_read');
    Route::livewire('/website/texts', Livewire\SiteTextsPage::class)->name('website.texts')->can('website_content_read');
    Route::livewire('/website/guide', Livewire\SiteGuide::class)->name('website.guide')->can('website_guide_read');
    Route::livewire('/website/contacts', Livewire\SiteContactsPage::class)->name('website.contacts')->can('website_content_read');
});
