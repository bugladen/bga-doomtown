# highNoonInHandActionChooseLeader: Confirm disabled, not hidden

`refreshHighNoonInHandActionChooseLeaderButtons` (Setup.js) only added the Pay/Confirm button once a leader was picked, so the status bar jumped around. Now it always adds the button and applies BGA's `disabled` class until `_inHandLeaderSelectedId` is set â€” same pattern as `actJoinPosse-btn` / `actChooseShooter-btn`.

WHY it is safe: `onSelectInHandActionLeader` (PlayerActions.js) already early-returns without a selection, so the class is UX only. No PHP change, no regression suite touched (client-only).

## Follow-up: highNoon24216 (Mugging mark pick)
Same change in OnUpdateActionButtons.dt2.js refreshHighNoon24216Buttons: Confirm always added, disabled until _actinDudeSelectedId. Handler onSelect24216Mark already guards. Boot/Ace sub-states were already always-visible (Done / Boot selected), left alone. 24009/24012/24079 Actin' confirms still hide-until-selected — not asked, mention to user.
