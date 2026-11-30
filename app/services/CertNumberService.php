<?php
class CertNumberService
{
    /** Next unique certificate number, e.g. ITI-2324-0001 */
    public static function next(): string
    {
        $prefix = (string)config('cert_prefix', 'ITI-');
        $start = strlen($prefix) + 1;
        $s = db()->prepare("SELECT MAX(CAST(SUBSTRING(cert_no, $start) AS UNSIGNED)) FROM certificates WHERE cert_no LIKE ?");
        $s->execute([$prefix . '%']);
        $n = (int)$s->fetchColumn() + 1;
        return $prefix . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
    }
}
