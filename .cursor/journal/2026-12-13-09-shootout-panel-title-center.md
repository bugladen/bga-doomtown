# Shootout panel titles: center alignment

## Symptom
Panel main title ("Shootout" / "Job Shootout") and the job subtitle (or location) looked misaligned — not sharing the same horizontal center.

## WHY
`.dt-shootout-header` reserved only `padding-right: 36px` for the absolute collapse toggle. Flex `justify-content: center` then centered the title in the remaining (asymmetric) box, shifting it ~18px left of the true panel center. `.dt-shootout-job` / `.dt-shootout-location` use full-width `text-align: center`, so they sat on the real center.

## Fix
Mirror padding: `padding-left: 36px` + `padding-right: 36px`. Title still clears the toggle; optical center matches the lines below. Collapsed header still zeros `padding-right` and uses `flex-start` — left padding from the base rule is fine there (collapsed chrome is left-packed with the toggle).

## Not changed
Leader/Mark `.dt-shootout-side-label` stay left-aligned under their columns — those are column headers, not the panel titles the user meant.
