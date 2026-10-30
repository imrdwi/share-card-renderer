<?php

use ShareCard\CardData;

/*
 * Fictional campaigns, one per edge case the layout has to survive. The
 * golden-image tests render every one of them in every format, and the
 * README images are rendered from the same list.
 */
return [
    'below-goal' => new CardData(
        title: 'Run for Clean Rivers 2026',
        organiser: 'Maya Hartono',
        cause: 'Riverkeepers Trust',
        raised: 1_450_00,
        goal: 2_500_00,
    ),

    'long-title' => new CardData(
        title: 'Søren and Amélie are cycling 1,200 km from Hanoi to Ho Chi Minh City to fund clean water projects in rural villages, one pedal stroke at a time',
        organiser: 'Søren Kristiansen-Okonkwo and the Tuesday Night Riders Club',
        cause: 'Wells for Tomorrow Foundation International',
        raised: 18_450_00,
        goal: 25_000_00,
        currency: 'NZ$',
        primary: '#0b4f4a',
        accent: '#9be37c',
    ),

    'stretch-active' => new CardData(
        title: 'Shave for the Seals',
        organiser: 'Priya Natarajan',
        cause: 'Coastal Rescue Network',
        raised: 1_800_00,
        goal: 1_000_00,
        stretchGoal: 2_500_00,
        primary: '#14213d',
        accent: '#fca311',
    ),

    'no-goal-zero' => new CardData(
        title: 'Bake sale for the school library',
        organiser: 'Tom',
        cause: 'Greenfield Primary P&C',
        raised: 0,
        primary: '#5b2a86',
        accent: '#ffd23f',
        cta: 'Give now',
    ),

    'huge-amounts' => new CardData(
        title: 'National Appeal for Flood Recovery',
        organiser: 'Disaster Relief Coalition',
        cause: 'Disaster Relief Coalition',
        raised: 123_456_789_00,
        goal: 250_000_000_00,
        currency: 'A$',
        primary: '#1d3557',
        accent: '#e63946',
    ),

    // A pale brand colour and a yellow accent: the text flips to dark ink, the
    // accent darkens until the bar stands out, and the panel gets a border.
    'pale-brand' => new CardData(
        title: 'Lemonade Stand for Lifesavers',
        organiser: 'Ava & Leo Martins',
        cause: 'Surf Life Saving Club',
        raised: 640_00,
        goal: 500_00,
        stretchGoal: 1_000_00,
        primary: '#f7f3e3',
        accent: '#ffe600',
        cta: 'Chip in',
    ),
];
