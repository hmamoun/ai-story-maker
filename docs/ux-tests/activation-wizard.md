# UX test: activation wizard

Setup: fresh WordPress site on a public domain, `WP_DEBUG` on.

| # | Step | Expected |
|---|---|---|
| 1 | Activate the plugin | No errors or warnings |
| 2 | Open **AI Story Maker** | Wizard appears, centred |
| 3 | Continue through enrolment | Site is enrolled on the free plan; no email confirmation needed |
| 4 | Generate the first story | Story preview appears |
| 5 | Save it | Post is saved as a draft unless publishing is confirmed |
| 6 | Dismiss and reload | Wizard does not reappear the same day |

Also check: the dashboard loads its JavaScript with no console errors, and the wizard works on a narrow screen.
