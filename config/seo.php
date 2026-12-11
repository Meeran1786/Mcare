<?php

/*
|--------------------------------------------------------------------------
| Website SEO / AI-search details
|--------------------------------------------------------------------------
| One place for the brand facts used in page titles, JSON-LD, llms.txt and the
| sitemap. Only put true facts here: search engines and AI answers quote them.
*/

return [
    'site_url' => rtrim(env('SEO_SITE_URL', 'https://maqsusi.care'), '/'),

    'brand' => 'Mcare+',
    'partner_brand' => 'Mcare Partner',
    'organization' => env('SEO_ORGANIZATION', 'Maqsusi'),

    'phone' => env('SEO_PHONE', '+91 93910 35778'),
    'phone_e164' => env('SEO_PHONE_E164', '+919391035778'),
    'whatsapp_url' => env('SEO_WHATSAPP_URL', 'https://wa.me/919391035778'),
    // Leave empty until a real mailbox exists; pages then show WhatsApp only.
    'email' => env('SEO_EMAIL'),

    'address' => [
        'street' => "16-2-664/1, Yonus Plaza, 2nd Floor, Government Printing Press Rd, above Khurana's, Judges Colony",
        'locality' => 'Malakpet',
        'city' => 'Hyderabad',
        'region' => 'Telangana',
        'postal_code' => '500024',
        'country' => 'IN',
        'full' => "16-2-664/1, Yonus Plaza, 2nd Floor, Government Printing Press Rd, above Khurana's, Judges Colony, Malakpet, Hyderabad, Telangana 500024",
    ],

    'apps' => [
        'patient' => [
            'name' => 'Mcare+',
            'package' => 'com.Mcare',
            'play_url' => 'https://play.google.com/store/apps/details?id=com.Mcare',
            // Set when the iPhone app is live on the App Store.
            'app_store_url' => env('SEO_PATIENT_APP_STORE_URL'),
        ],
        'partner' => [
            'name' => 'Mcare Partner',
            'alternate_name' => 'Mcare+ Partner',
            'package' => 'com.mcarepartner',
            'play_url' => 'https://play.google.com/store/apps/details?id=com.mcarepartner',
            'app_store_url' => env('SEO_PARTNER_APP_STORE_URL'),
        ],
    ],

    // Languages the patient app can be used in (apps/patient/src/i18n/strings).
    'app_languages' => [
        'en' => 'English', 'hi' => 'Hindi', 'te' => 'Telugu', 'ur' => 'Urdu',
        'bn' => 'Bengali', 'mr' => 'Marathi', 'ta' => 'Tamil', 'gu' => 'Gujarati',
        'kn' => 'Kannada', 'or' => 'Odia', 'ml' => 'Malayalam', 'pa' => 'Punjabi',
    ],

    // "Medically reviewed by" block on health pages. Hidden until a name is set.
    'reviewer' => [
        'name' => env('SEO_REVIEWER_NAME'),
        'credential' => env('SEO_REVIEWER_CREDENTIAL'),       // e.g. B.Pharm
        'registration' => env('SEO_REVIEWER_REGISTRATION'),   // State Pharmacy Council no.
        'reviewed_on' => env('SEO_REVIEWED_ON'),              // YYYY-MM-DD
    ],

    // Spellings people type for the same city, mapped to one URL name.
    'city_aliases' => [
        'hyd' => 'hyderabad',
        'secunderabad' => 'hyderabad',
        'bangalore' => 'bengaluru',
        'bombay' => 'mumbai',
        'madras' => 'chennai',
        'calcutta' => 'kolkata',
        'gurgaon' => 'gurugram',
    ],

    // Paths the React site serves, with their own title and description.
    'spa_pages' => [
        '/' => [
            'title' => 'Mcare+ | Medicine reminders, refills and delivery from local pharmacies',
            'description' => 'Mcare+ reminds elderly parents to take their medicines in 12 Indian languages, alerts family when a dose is missed, and gets refills delivered from verified local pharmacies.',
        ],
        '/about' => [
            'title' => 'About Mcare+ | Medicine care for elderly parents',
            'description' => 'Mcare+ by Maqsusi, Malakpet, Hyderabad: medicine reminders, refill alerts and doorstep delivery from verified local pharmacies.',
        ],
        '/services' => [
            'title' => 'Mcare+ services | Reminders, refills, family alerts',
            'description' => 'Medicine reminders and spoken alarms, refill alerts from tablet counts, missed-dose alerts for family, and prescription orders to local pharmacies.',
        ],
        '/contact' => [
            'title' => 'Contact Mcare+ | WhatsApp +91 93910 35778',
            'description' => 'Talk to the Mcare+ team on WhatsApp or visit us in Malakpet, Hyderabad.',
        ],
    ],
];
