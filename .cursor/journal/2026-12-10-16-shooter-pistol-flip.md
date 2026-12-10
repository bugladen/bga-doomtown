# Shooter pistol faces opposing posse

User: shooter icon pistol should point toward the other posse for the left posse.
`img/icons/shooter_sixgun.png` barrel points LEFT natively, so right (mark) posse is already correct.
Left column is `#dt-shootout-leader-posse` (Setup.js renders leader first), so added a CSS `scaleX(-1)` on the
badge's `img` only (not the badge — badge transform is used for centering + boot counter-rotation).
CSS-only, no PHP/tests. Not visually verified in browser; assumes leader is always left column (true in the panel markup).
