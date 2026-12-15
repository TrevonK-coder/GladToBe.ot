<?php

// Interactive 3D mockups for the product page ("Spin it in 3D").
//
// Keyed by the exact product name. The garment is drawn in the browser with three.js
// (resources/js/mockup3d.js), so nothing here costs money or needs a 3D file.
//
//   garment  tee | crew          crew = long sleeves with rib cuffs and hem
//   color    fabric colour (hex)
//   front    print on the chest, back = print on the back (either may be null)
//
// A print is one of the house designs drawn in code:
//   stack     "GLAD / TO BE / FREE" stacked block letters        (ink, ink2 for a fade)
//   free      "GLAD TO BE" over a collegiate "FREE" and a fist   (ink, outline)
//   monogram  the GB monogram from img/logo.png, recoloured       (ink, size: small|large)
//   script    "Glad / To / Be" in blackletter                     (ink)
// or an image: ['image' => 'img/prints/my-print.png'] (transparent PNG, drawn as is).
//
// Only draw what the real garment carries: a side with no print in the photos stays plain.
// A product not listed here keeps its photo gallery only.
return [
    'products' => [
        'Glad To Be Free Tee — White / Green' => [
            'garment' => 'tee',
            'color' => '#EDEBE6',
            'front' => ['design' => 'stack', 'ink' => '#1FA557', 'ink2' => '#7FD69C'],
            'back' => null,
        ],
        'FREE Tee — Black / Gold' => [
            'garment' => 'tee',
            'color' => '#141316',
            'front' => ['design' => 'free', 'ink' => '#E8C547', 'outline' => '#141316'],
            'back' => null,
        ],
        'Glad To Be Free Tee — Black / Yellow' => [
            'garment' => 'tee',
            'color' => '#141316',
            'front' => ['design' => 'stack', 'ink' => '#F2D43A', 'ink2' => '#FFF3A6'],
            'back' => null,
        ],
        'Glad To Be Free Tee — Pink' => [
            'garment' => 'tee',
            'color' => '#E58A97',
            'front' => ['design' => 'stack', 'ink' => '#F7E9EA', 'ink2' => '#F2C9CF'],
            'back' => null,
        ],
        'GB Monogram Tee — Royal Blue' => [
            'garment' => 'tee',
            'color' => '#4C4FC0',
            'front' => null,
            'back' => ['design' => 'monogram', 'ink' => '#F4F1F8', 'size' => 'large'],
        ],
        'Glad To Be Script Crew — Red' => [
            'garment' => 'crew',
            'color' => '#D8202E',
            'front' => null,
            'back' => ['design' => 'script', 'ink' => '#F7F2F2'],
        ],
    ],
];
