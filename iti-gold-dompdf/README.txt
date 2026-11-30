ITI Certificate System - GOLD certificate (Dompdf)
==================================================

COPY INTO THE PROJECT (same folder structure, overwrite when asked)
  app/views/pdf_templates/_iti_printed.php   -> replaces the old file
  public/assets/img/*.png                    -> new images (8 files)

NOT CHANGED: PdfService.php, completion.php, CertificateController.php, _style.css
(the new template carries its own styles - classes start with "gc-", so _style.css is not needed for this page).

IMAGES (important)
  All 8 PNG files must be in  <project>/public/assets/img/  (next to logo.png / seal.png).
  Without them the PDF shows only a plain gold line frame and no ornaments.

TEST
  1. Certificates -> select an approved certificate -> Print / PDF
  2. If the border is missing, check that public/assets/img/border-gold-a4.png exists (a plain gold frame is drawn as a fallback).

EASY SETTINGS (top of _iti_printed.php, "easy settings" block)
  $paper     page colour. White now. The old test file used cream #F7E9BC.
  $certTitle / $certSub   "Certificate" / "of Completion" (set $certSub = '' to hide)

SEAL
  The new seal is public/assets/img/seal.png. If a seal was uploaded in Settings it is used instead
  (that is the old seal) - upload the new seal.png there, or delete the uploaded one.

VERIFY LINK UNDER THE QR
  Uses config('verify_short') if set, otherwise it is built from verify_url() without the "?hash" part.
  The QR itself still carries the full link.

FINE TUNING
  Every position is in mm at the top of the <style> block (gc-logo-*, gc-flow, gc-sign, gc-qr, gc-seal).
  reference-preview.pdf = how it looks (rendered in Chrome; Dompdf can differ by a millimetre or two).
