<?php

// Face and ID check at login: how alike two faces must be (0 to 1, the Human library's similarity score).
// The library's own guide says a similarity above 0.5 can be considered a match.
// Too many real people refused? Lower a little (0.50). Want it stricter? Raise (0.65).
// The "Test my face scan" button on the Face and ID page shows real scores for your cameras.
return [
    'face_min' => (float) env('FACE_MATCH_MIN', 0.55),     // live face vs the registered face
    'id_same_min' => (float) env('ID_SAME_MIN', 0.50),     // the ID photo shown at login vs the ID photo registered
    'face_id_min' => (float) env('FACE_ID_MIN', 0.45),     // live face vs the photo on the ID
];
