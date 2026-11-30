# ITI Certificate Generation & Ceremony System (PHP + MySQL + Dompdf)

Print-ready A4-landscape certificates, bulk generation, QR verification, ceremony collection tracking, reports.

## Requirements
- PHP 8.1+ with extensions: pdo_mysql, gd, mbstring (XAMPP 8.1+ has them; enable `extension=gd` in php.ini if needed)
- MySQL / MariaDB
- Composer

## Setup (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\iti-certificate-system`
2. In the folder run:  `composer install`
3. Start Apache + MySQL, open phpMyAdmin, import in this order:
   - `database/schema.sql`
   - `database/seed.sql`
4. Check DB user/password in `app/config/database.php` (XAMPP default: root / empty)
5. Edit `app/config/app.php` (institute name, certificate prefix, signatory names)
6. Open: http://localhost/iti-certificate-system/public/

Logins (change after first login / in seed.sql):
- admin@iti.lk / admin123   (can approve, revoke, delete)
- staff@iti.lk / staff123   (can create drafts, print, mark collected)

## Images for the certificate (optional)
Put these in `public/assets/img/` (PNG, 300 DPI, transparent background for signature/seal):
- `logo.png`       institute logo (shown at top, 20mm high)
- `signature.png`  director signature (left)
- `seal.png`       institute seal (right)
If a file is missing, that space is left blank so it can be signed / stamped by hand.

## Workflow
1. Students (add / CSV import) + Courses
2. Certificates -> Single or Bulk generate  (status: Draft)
3. Review drafts: check spelling -> admin Approves
4. Ceremonies -> New -> add approved certificates -> "Print all in call order" (merged PDF, A-Z)
5. Ceremony day: mark each certificate Collected
6. Reports: issued list, uncollected list, print log
7. QR on each certificate opens `public/verify.php?h=...` (valid / revoked / not found)

## Printing tips
- Print the PDF at 100% / "Actual size" (not "Fit to page"), A4 landscape, 250-300 gsm paper.
- Always do a test print on normal paper first.
- QR code uses the URL of the server it was generated on. For a live site set `base_url` in `app/config/app.php`
  (e.g. `https://yourdomain.lk/public`) BEFORE generating final certificates.

## Sinhala / Tamil names
Dompdf cannot shape complex scripts (Sinhala letters will break). Use English names on the PDF.
For Sinhala: open Certificates -> Preview (HTML) and use the browser's Print -> Save as PDF
(install the "Noto Sans Sinhala" font; the template already lists it as fallback).

## Folder notes
- `public/` is the web root. `app/`, `storage/`, `database/`, `vendor/` must NOT be publicly reachable on a live server.
- Routes look like `index.php?r=controller/action`.
