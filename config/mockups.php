<?php

// Interactive 3D mockups for the product page ("Spin it in 3D").
//
// Keyed by the exact product name. The garment is drawn in the browser with three.js
// (resources/js/mockup3d.js), so nothing here costs money or needs a 3D file.
//
//   garment  tee | crew          crew = long sleeves with rib cuffs and hem
//   color    fabric colour (hex), sampled from the product photos
//   front    print on the chest, back = print on the back (null = plain)
//
// A print is a transparent image of the real artwork:
//   ['image' => 'img/prints/....webp', 'x' => 0, 'top' => 0.36, 'width' => 0.46]
// or the GB monogram from img/logo.png recoloured:
//   ['design' => 'monogram', 'ink' => '#hex', 'x' => 0, 'top' => 0.3, 'width' => 0.56]
// x is the print's centre, top its top edge, width its width, in garment units: the body
// is about 0.92 wide, the shoulder seam sits at y 0.55 and the hem at y -0.67.
//
// The prints in img/prints were cut from the product photos. When the original print files
// arrive, drop them in img/prints under the same names (transparent PNG or WebP).
// Only draw what the real garment carries: a side with no print in the photos stays plain.
// A product with 'video' (a looping turn that starts and ends on the front, 'poster' its
// first frame) gets the photo-real turntable (resources/js/turntable.js) instead of the drawn tee.
// 'start' => 'back' when the clip opens on the printed back; the front is then half-way through.
// Every clip: Higgsfield product shot (gpt_image_2_6, 1 credit) made from the product photo, then a
// 6 s turn (seedance_2_5, 42 credits), trimmed to a clean loop (720x720, keyframe every 4 frames).
// A product not listed here keeps its photo gallery only.
return [
    'products' => [
        'Glad To Be Free Tee — White / Green' => [
            // shot 6bfacd44, turn fb53fda5
            'video' => 'img/turntables/glad-to-be-free-white-green.mp4',
            'poster' => 'img/turntables/glad-to-be-free-white-green.jpg',
            'garment' => 'tee',
            'color' => '#E3E4DF',
            'front' => ['image' => 'img/prints/stack-green.webp', 'x' => 0, 'top' => 0.37, 'width' => 0.46],
            'back' => null,
        ],
        'FREE Tee — Black / Gold' => [
            // Photo-real turntable (Higgsfield: product shot gpt_image_2_6 job 0ff151d6, 1 credit;
            // 6 s turn seedance_2_5 job 3b07df65, 42 credits). The drawn mockup below is the fallback.
            'video' => 'img/turntables/free-black-gold.mp4',
            'poster' => 'img/turntables/free-black-gold.jpg',
            'garment' => 'tee',
            'color' => '#1A1B1D',
            'front' => ['image' => 'img/prints/free-gold.webp', 'x' => 0, 'top' => 0.3, 'width' => 0.58],
            'back' => null,
        ],
        'Glad To Be Free Tee — Black / Yellow' => [
            // shot 261ebffe, turn f94c2719
            'video' => 'img/turntables/glad-to-be-free-black-yellow.mp4',
            'poster' => 'img/turntables/glad-to-be-free-black-yellow.jpg',
            'garment' => 'tee',
            'color' => '#1A1B1D',
            'front' => ['image' => 'img/prints/stack-yellow.webp', 'x' => 0, 'top' => 0.37, 'width' => 0.46],
            'back' => null,
        ],
        'Glad To Be Free Tee — Pink' => [
            // shot f7de47f8, turn 4180f4f8
            'video' => 'img/turntables/glad-to-be-free-pink.mp4',
            'poster' => 'img/turntables/glad-to-be-free-pink.jpg',
            'garment' => 'tee',
            'color' => '#EB9893',
            'front' => ['image' => 'img/prints/stack-white.webp', 'x' => 0, 'top' => 0.37, 'width' => 0.46],
            'back' => null,
        ],
        'GB Monogram Tee — Royal Blue' => [
            // shot c29512c6, turn 10e7c5bb. The model turned only half way (front to back), so the
            // clip plays that half backwards then forwards: back, front, back.
            'video' => 'img/turntables/gb-monogram-royal-blue.mp4',
            'poster' => 'img/turntables/gb-monogram-royal-blue.jpg',
            'start' => 'back',
            'garment' => 'tee',
            'color' => '#5651B5',
            'front' => null,
            'back' => ['design' => 'monogram', 'ink' => '#F1EEF4', 'x' => 0, 'top' => 0.3, 'width' => 0.58],
        ],
        'Glad To Be Script Crew — Red' => [
            // shot 7b325ecc, turn 4aff6cef
            'video' => 'img/turntables/script-crew-red.mp4',
            'poster' => 'img/turntables/script-crew-red.jpg',
            'start' => 'back',
            'garment' => 'crew',
            'color' => '#C8102E',
            'front' => null,
            'back' => ['image' => 'img/prints/script-embroidery.webp', 'x' => -0.1, 'top' => 0.4, 'width' => 0.48],
        ],
    ],
];
