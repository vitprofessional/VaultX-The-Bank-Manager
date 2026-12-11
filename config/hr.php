<?php

return [
    /*
     * হাজিরা অনুযায়ী বেতন কাটার নিয়ম:
     * অনুপস্থিত = মূল বেতন ÷ working_days, দেরি = তার late_penalty_factor, ছুটি = তার leave_penalty_factor।
     * প্রতিজন কর্মীর বেতনে কাটবেন, মাফ করবেন নাকি অন্য অঙ্ক কাটবেন, সেটা অ্যাডমিন বেছে নেন।
     */
    'attendance' => [
        'working_days' => 26,
        'late_penalty_factor' => 0.25,
        'leave_penalty_factor' => 0.5,
    ],
];
