Changelog
=========

1.2.0 (Unreleased)
------------------
- Enh: Date and time pickers of the core namespace instead of the deprecated `ui` module classes
- Fix: Functional test set a past expiration date through the form, which the validation rejects since 1.1.2

1.1.4 (December 8, 2026)
------------------------
- Fix: Breaking news marked as seen on pages that cannot show it, e.g. the 2FA check page after login

1.1.3 (November 30, 2026)
-------------------------
- Enh: Placeholders for profile fields like `{firstname}` in the title and message

1.1.2 (October 26, 2026)
------------------------
- Fix #45: Expiration time zone; Active state of the form; Access to the news modal; Form validation; Escaped title; News modal not shown in 1.19

1.1.1 (July 8, 2026)
--------------------
- Fix #32: Update module resources path

1.1.0 (July 26, 2025)
---------------------
- Enh #42: Migration to Bootstrap 5 for HumHub 1.18

1.0.12 (November 13, 2024)
-------------------------
- Updated translations

1.0.11 (October 28, 2024)
-------------------------
- Enh #35: Use PHP CS Fixer
- Enh #36: Reduce translation message categories
- Enh #37: Rename "Expired at" to "Expire"

1.0.10 (June 19, 2024)
----------------------
- Enh #29: Tests for `next` version
- Enh #33: Add Expiration Date

1.0.9 (June 3, 2023)
--------------------
- Fix #27: Hide news window on must change password page
- Fix #28: Crash on Module Administration page when Breaking news module is installed but not active

1.0.8 (November 14, 2022)
-------------------------
- Enh #20: Display breaking news to only the members of certain groups


1.0.7 (November 14, 2022)
-------------------------
- Enh #24: Show breaking news on any page (not only the dashboard)


1.0.5 (March 25, 2022)
----------------------
- Fix #16: Fix file attaching to news message


1.0.4 (June 18, 2021)
---------------------
- Fix #10: Fix content loading on PJAX request
