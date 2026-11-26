<?php
/**
 * Rentora — Landing Page Content Source of Truth
 * All user-facing texts, image paths, bullet points, and links are kept here.
 */

return [
    'meta' => [
        'title' => 'Rentora — Discover Better Ways to Find Your Next Home',
        'description' => 'Rentora connects renters and property owners in Tangier. Browse verified listings and arrange visits directly.',
    ],

    'header' => [
        'logo_text' => 'RENTORA',
        'nav_links' => [
            ['label' => 'Home', 'url' => '#hero'],
            ['label' => 'Properties', 'url' => '#explore-properties'],
            ['label' => 'About', 'url' => '#about-rentora'],
            ['label' => 'Services', 'url' => '#our-services'],
            ['label' => 'Contact', 'url' => 'contact.php'],
        ],
        'auth' => [
            'login_label' => 'Log in',
            'login_url' => 'login.php',
            'signup_label' => 'Sign up',
            'signup_url' => 'register.php',
        ]
    ],

    'hero' => [
        'title' => 'Discover Better Ways to Find Your Next Home',
        'text' => 'Rentora connects renters and property owners in Tangier. Browse verified listings and arrange visits directly.',
        'cta_primary' => [
            'label' => 'Explore Properties',
            'url' => '#explore-properties'
        ],
        'cta_secondary' => [
            'label' => 'Learn About Us',
            'url' => '#about-rentora'
        ],
        'bullets' => [
            ['icon' => 'compass', 'text' => 'Key value points'],
            ['icon' => 'shield', 'text' => 'Curated and verified properties'],
            ['icon' => 'user-check', 'text' => 'Accountable profiles'],
        ],
        'images' => [
            'facade' => 'assets/images/landing/hero-facade.jpg',
            'kitchen' => 'assets/images/landing/hero-kitchen.jpg',
            'building' => 'assets/images/landing/hero-building.jpg',
        ],
        'caption' => 'Curated in Tangier',
        'caption_link' => [
            'label' => 'Learn About Listings',
            'url' => '#explore-properties'
        ]
    ],

    'about' => [
        'title' => 'About Rentora',
        'paragraphs' => [
            'Rentora simplifies the rental experience in Tangier. Owners publish their properties and tenants contact them directly, with clear details before every visit.',
            'We provide an authentic, curated approach to real estate across Tangier. Transparent communication and verified property standards eliminate uncertainty, giving you confidence from first inquiry to contract signing.'
        ],
        'grid_images' => [
            'tall_building' => 'assets/images/landing/about-building-tall.jpg',
            'couple' => [
                'src' => 'assets/images/landing/about-couple.jpg',
                'caption' => 'Curated in Tangier'
            ],
            'dining' => 'assets/images/landing/about-dining.jpg',
            'team' => [
                'src' => 'assets/images/landing/about-team.jpg',
                'caption' => 'Learn About Listings'
            ],
        ],
        'dark_block' => [
            'title' => 'About Rentora',
            'text' => 'Rentora simplifies the rental experience in Tangier. Owners publish their properties and tenants contact them directly, with clear details before every visit.',
            'images' => [
                'assets/images/landing/about-woman-window.jpg',
                'assets/images/landing/about-livingroom.jpg',
            ]
        ]
    ],

    'services' => [
        'title' => 'Our Services',
        'items' => [
            [
                'type' => 'image',
                'title' => 'Discover Rental Properties',
                'description' => 'Explore curated homes and apartments across Tangier\'s prime neighborhoods with accurate geographical pinning.',
                'image' => 'assets/images/landing/services-map.jpg',
                'has_map_pin' => true
            ],
            [
                'type' => 'image',
                'title' => 'Browse Property Details',
                'description' => 'Access verified dimensions, interior layouts, room inventories, and high-resolution photography before scheduling visits.',
                'image' => 'assets/images/landing/services-interior.jpg',
                'has_map_pin' => false
            ],
            [
                'type' => 'card',
                'icon' => 'edit-document',
                'title' => 'Publish Rental Properties',
                'description' => 'List residential spaces effortlessly with transparent rental agreements, direct tenant outreach, and administrative oversight.',
                'link_label' => 'List Your Property',
                'link_url' => 'add.php'
            ],
            [
                'type' => 'card',
                'icon' => 'handshake',
                'title' => 'Connect Property Owners and Tenants',
                'description' => 'Arrange direct viewings and conversations with verified homeowners in Tangier without middleman commission delays.',
                'link_label' => null,
                'link_url' => null
            ]
        ]
    ],

    'whats_next' => [
        'title' => 'What\'s Next for Rentora',
        'outlined_tiles' => [
            ['icon' => 'map', 'label' => 'Maps'],
            ['icon' => 'bookmark', 'label' => 'Saved'],
            ['icon' => 'sparkles', 'label' => 'Smart Rec'],
            ['icon' => 'chat', 'label' => 'Direct Msg'],
            ['icon' => 'search-sliders', 'label' => 'Advanced Search'],
        ],
        'cards' => [
            [
                'icon' => 'map-pin-layered',
                'title' => 'Interactive Property Maps',
                'description' => 'Satellite geospatial mapping and neighborhood amenity overlays.'
            ],
            [
                'icon' => 'folder-heart',
                'title' => 'Saved Properties',
                'description' => 'Curated collections to organize, compare, and monitor favorite listings.'
            ],
            [
                'icon' => 'id-gears',
                'title' => 'Smart Recommendations',
                'description' => 'Tailored match alerts aligned with budget, lease terms, and commuting needs.'
            ]
        ]
    ],

    'explore' => [
        'title' => 'Explore Properties',
        'subtitle' => 'Preview selected properties in prime neighborhoods across Tangier.',
        'properties' => [
            [
                'id' => 1,
                'title' => 'Malabata',
                'location' => 'Avenue Ter, Malabata',
                'surface' => '300 m²',
                'rooms' => '4 Rooms • 3 Baths',
                'price' => '7,500 DH/month',
                'image' => 'assets/images/landing/property-1.jpg',
                'details_url' => 'detailsProperty.php?id=84'
            ],
            [
                'id' => 2,
                'title' => 'Iberia',
                'location' => 'Place de France, Iberia',
                'surface' => '200 m²',
                'rooms' => '3 Rooms • 2 Baths',
                'price' => '7,200 DH/month',
                'image' => 'assets/images/landing/property-2.jpg',
                'details_url' => 'detailsProperty.php?id=83'
            ],
            [
                'id' => 3,
                'title' => 'Centre-ville',
                'location' => 'Boulevard Pasteur, Tangier',
                'surface' => '280 m²',
                'rooms' => '4 Rooms • 3 Baths',
                'price' => '7,500 DH/month',
                'image' => 'assets/images/landing/property-3.jpg',
                'details_url' => 'detailsProperty.php?id=82'
            ]
        ],
        'cta' => [
            'label' => 'Properties page',
            'url' => '#explore-properties'
        ]
    ],

    'footer' => [
        'logo_text' => 'RENTORA',
        'bio' => 'Rentora is Tangier\'s premier curated real estate rental platform, connecting tenants directly with verified homeowners for transparent, seamless leases.',
        'columns' => [
            [
                'title' => 'Home',
                'links' => [
                    ['label' => 'Home', 'url' => '#hero'],
                    ['label' => 'Features', 'url' => '#services'],
                    ['label' => 'About', 'url' => '#about-rentora'],
                    ['label' => 'Services', 'url' => '#our-services'],
                    ['label' => 'Recommendations', 'url' => '#whats-next'],
                ]
            ],
            [
                'title' => 'Services',
                'links' => [
                    ['label' => 'Feature', 'url' => '#services'],
                    ['label' => 'Properties', 'url' => '#explore-properties'],
                    ['label' => 'Services', 'url' => '#our-services'],
                    ['label' => 'Contact', 'url' => 'contact.php'],
                ]
            ],
            [
                'title' => 'Contact',
                'links' => [
                    ['label' => 'Contact us', 'url' => 'contact.php'],
                    ['label' => 'Legal Policy', 'url' => 'contact.php'],
                    ['label' => 'Legal Info Information', 'url' => 'contact.php'],
                ]
            ]
        ],
        'social' => [
            ['platform' => 'linkedin', 'url' => '#'],
            ['platform' => 'instagram', 'url' => 'https://instagram.com/Rentora_houses'],
            ['platform' => 'youtube', 'url' => '#'],
            ['platform' => 'twitter', 'url' => '#'],
        ],
        'copyright' => 'Copyright © 2026 Rentora Real Estate. All rights reserved.',
        'legal_link' => ['label' => 'Legal', 'url' => 'contact.php']
    ]
];

