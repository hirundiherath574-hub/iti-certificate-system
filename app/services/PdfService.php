<?php
use Dompdf\Dompdf;
use Dompdf\Options;

class PdfService
{
    private ?SettingsService $settings = null;

    /** Templates designed for A4 PORTRAIT. Every other template stays on the A4 landscape set in _style.css. */
    private const PORTRAIT_TEMPLATES = ['completion'];

    /** Settings (DB) service. */
    private function settings(): SettingsService
    {
        if ($this->settings === null) {
            $this->settings = new SettingsService(db());
        }
        return $this->settings;
    }

    /**
     * templates.file_name -> template name that really exists in app/views/pdf_templates/.
     * ("completion" and "completion.php" both work; unknown names fall back to "completion".)
     */
    private function templateName(array $c): string
    {
        $name = preg_replace('/\.php$/i', '', (string)($c['template_file'] ?? ''));
        $name = preg_replace('/[^A-Za-z0-9_-]/', '', $name);
        if ($name === '' || !is_file(APP_PATH . '/views/pdf_templates/' . $name . '.php')) {
            return 'completion';
        }
        return $name;
    }

    /**
     * Portrait only when EVERY certificate in the batch uses a portrait template.
     * One PDF has one orientation, so generate each template's certificates as a separate batch.
     */
    private function isPortrait(array $certs): bool
    {
        if (!$certs) {
            return false;
        }
        foreach ($certs as $c) {
            if (!in_array($this->templateName($c), self::PORTRAIT_TEMPLATES, true)) {
                return false;
            }
        }
        return true;
    }

    /** HTML for one certificate page. */
    public function fragment(array $c, bool $last = false): string
    {
        $file = APP_PATH . '/views/pdf_templates/' . $this->templateName($c) . '.php';

        // QR points to verify.php (base_url from app/config/app.php)
        $qr = QrService::dataUri(verify_url($c['qr_hash']));

        $s   = $this->settings();
        $cfg = require APP_PATH . '/config/app.php';

        // Header logos (uploaded in Settings, otherwise defaults from public/assets/img/)
        $logoLeft   = $s->imageDataUri('logo_left');
        $logoCenter = $s->imageDataUri('logo_center');
        $logoRight  = $s->imageDataUri('logo_right');

        // Old variables (older templates)
        $logo = img_data_uri('logo.png');
        $sign = $s->imageDataUri('signature_1');
        $seal = $s->imageDataUri('seal');

        // Signatories: DB settings first, then app/config/app.php fallback
        $sig1 = [
            'name'  => $s->get('signatory_1_name',  $cfg['signatory_1_name']  ?? ''),
            'title' => $s->get('signatory_1_title', $cfg['signatory_1_title'] ?? ''),
            'img'   => $s->imageDataUri('signature_1'),
        ];
        $sig2 = [
            'name'  => $s->get('signatory_2_name',  $cfg['signatory_2_name']  ?? ''),
            'title' => $s->get('signatory_2_title', $cfg['signatory_2_title'] ?? ''),
            'img'   => $s->imageDataUri('signature_2'),
        ];

        ob_start();
        include $file;
        return ob_get_clean();
    }

    /** Full HTML document, one page per certificate (bulk = one PDF, in the order given). */
    public function html(array $certs): string
    {
        $certs = array_values($certs);
        $n = count($certs);
        $body = '';
        foreach ($certs as $i => $c) {
            $body .= $this->fragment($c, $i === $n - 1);
        }
        $css = file_get_contents(APP_PATH . '/views/pdf_templates/_style.css');
        if ($this->isPortrait($certs)) {
            // drop the landscape @page from _style.css and use A4 portrait
            $css = preg_replace('/@page\s*\{[^}]*\}/', '', $css) . ' @page { size: A4 portrait; margin: 0; }';
        }
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Certificates</title><style>'
            . $css . '</style></head><body>' . $body . '</body></html>';
    }

    /** Render certificates to a PDF binary string. */
    public function render(array $certs): string
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Serif');   // unchanged, so the other templates look the same as before
        $options->setChroot(ROOT_PATH);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->html($certs), 'UTF-8');
        $dompdf->setPaper('A4', $this->isPortrait($certs) ? 'portrait' : 'landscape');
        $dompdf->render();
        return $dompdf->output();
    }
}