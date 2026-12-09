<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_ecousp;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/pdflib.php');

/**
 * PDF of a completion certificate: A4 landscape, French with English subtitles, QR code
 * pointing to the public verification page.
 *
 * Style of docs/DESIGN.md: white page, one blue, Inter (fonts/, OFL licence), no decoration
 * but the blue and yellow edge taken from the DRC flag.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class certificate_pdf {
    /** @var int[] Primary blue. */
    protected const BLUE = [10, 88, 202];

    /** @var int[] Titles. */
    protected const INK = [16, 24, 40];

    /** @var int[] Secondary text. */
    protected const MUTED = [71, 84, 103];

    /** @var int[] Hairlines. */
    protected const LINE = [208, 213, 221];

    /** @var int[] Yellow of the DRC flag, accent only. */
    protected const YELLOW = [242, 194, 0];

    /** @var float Left and right margin of the text, in mm. */
    protected const MARGIN = 26;

    /** @var \stdClass */
    protected $certificate;

    /** @var \pdf */
    protected $pdf;

    /** @var string Regular font family registered in TCPDF. */
    protected $regular = 'freesans';

    /** @var string Bold font family registered in TCPDF. */
    protected $bold = 'freesans';

    /**
     * Constructor.
     *
     * @param \stdClass $certificate Record of local_ecousp_certificate.
     */
    public function __construct(\stdClass $certificate) {
        $this->certificate = $certificate;
    }

    /**
     * File name offered to the browser.
     *
     * @return string
     */
    public function filename(): string {
        return 'certificat-ecousp-' . $this->certificate->code . '.pdf';
    }

    /**
     * Send the PDF to the browser as a download.
     */
    public function send(): void {
        $this->render()->Output($this->filename(), 'D');
    }

    /**
     * The PDF as a string.
     *
     * @return string
     */
    public function content(): string {
        return $this->render()->Output($this->filename(), 'S');
    }

    /**
     * Inter, converted once to a TCPDF font in the local cache.
     *
     * @param string $file File name in local/ecousp/fonts.
     * @return string|null Font family, null when it cannot be prepared.
     */
    protected function register_font(string $file): ?string {
        global $CFG;
        $family = strtolower(preg_replace('/[^A-Za-z0-9]/', '', pathinfo($file, PATHINFO_FILENAME)));
        try {
            $dir = make_localcache_directory('local_ecousp/fonts') . '/';
            if (!file_exists($dir . $family . '.php')) {
                $made = \TCPDF_FONTS::addTTFfont($CFG->dirroot . '/local/ecousp/fonts/' . $file, 'TrueTypeUnicode', '', 32, $dir);
                if ($made !== $family) {
                    return null;
                }
            }
            $this->pdf->AddFont($family, '', $dir . $family . '.php');
            return $family;
        } catch (\Throwable $e) {
            debugging('Certificate font unavailable: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return null;
        }
    }

    /**
     * Font to write a text with: Inter when it has every character, FreeSans otherwise
     * (names in Vietnamese, Polish, Arabic...).
     *
     * @param string $text
     * @param bool $bold
     * @return string
     */
    protected function font_for(string $text, bool $bold): string {
        $family = $bold ? $this->bold : $this->regular;
        if ($family === 'freesans') {
            return $family;
        }
        foreach (mb_str_split($text) as $char) {
            if (trim($char) !== '' && !$this->pdf->isCharDefined(\core_text::utf8ord($char), $family)) {
                return 'freesans';
            }
        }
        return $family;
    }

    /**
     * Write one line of text.
     *
     * @param string $text
     * @param float $x
     * @param float $y
     * @param float $size Points.
     * @param int[] $color
     * @param bool $bold
     * @param string $align L, R or C.
     * @param float $width 0 for the rest of the page.
     * @param float $spacing Letter spacing in mm.
     */
    protected function text(
        string $text,
        float $x,
        float $y,
        float $size,
        array $color,
        bool $bold = false,
        string $align = 'L',
        float $width = 0,
        float $spacing = 0
    ): void {
        $this->pdf->SetFont($this->font_for($text, $bold), $bold && $this->bold === 'freesans' ? 'B' : '', $size);
        $this->pdf->setFontSpacing($spacing);
        $this->pdf->SetTextColor(...$color);
        $this->pdf->SetXY($x, $y);
        $this->pdf->Cell($width, 0, $text, 0, 0, $align, false, '', 0, false, 'T', 'T');
        $this->pdf->setFontSpacing(0);
    }

    /**
     * Largest font size, down to a floor, at which a text fits a width.
     *
     * @param string $text
     * @param bool $bold
     * @param float $size Preferred size.
     * @param float $min
     * @param float $width mm
     * @return float
     */
    protected function fit(string $text, bool $bold, float $size, float $min, float $width): float {
        $family = $this->font_for($text, $bold);
        $style = $bold && $family === 'freesans' ? 'B' : '';
        while ($size > $min && $this->pdf->GetStringWidth($text, $family, $style, $size) > $width) {
            $size -= 1;
        }
        return $size;
    }

    /**
     * Strings of the certificate in one language.
     *
     * @param string $identifier
     * @param string $lang
     * @param mixed $a
     * @return string
     */
    protected function str(string $identifier, string $lang, $a = null): string {
        return get_string_manager()->get_string($identifier, 'local_ecousp', $a, $lang);
    }

    /**
     * Date in French, e.g. "23 novembre 2026", in the timezone of the platform.
     *
     * @param int $time
     * @return string
     */
    protected function date_fr(int $time): string {
        $formatter = new \IntlDateFormatter(
            'fr_FR',
            \IntlDateFormatter::LONG,
            \IntlDateFormatter::NONE,
            \core_date::get_server_timezone()
        );
        return $formatter->format($time);
    }

    /**
     * Build the document.
     *
     * @return \pdf
     */
    protected function render(): \pdf {
        global $CFG;
        $cert = $this->certificate;
        $pdf = new \pdf('L', 'mm', 'A4', true, 'UTF-8');
        $this->pdf = $pdf;
        $pdf->SetCreator('e-COUSP RDC');
        $pdf->SetAuthor(get_config('local_ecousp', 'certissuer') ?: 'COUSP RDC');
        $isdiploma = ($cert->doctype ?? '') === certificate::DOCTYPE_DIPLOMA;
        $titlekey = $isdiploma ? 'diploma_title' : 'certificate_title';
        $numberkey = $isdiploma ? 'diploma_number' : 'certificate_number';
        $pdf->SetTitle($this->str($titlekey, 'fr') . ' ' . $cert->code);
        $pdf->SetSubject($cert->coursename);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false);
        $pdf->setCellPaddings(0, 0, 0, 0);
        $this->regular = $this->register_font('inter.ttf') ?? 'freesans';
        $this->bold = $this->register_font('interb.ttf') ?? 'freesans';
        $pdf->AddPage();

        $pagew = $pdf->getPageWidth();
        $pageh = $pdf->getPageHeight();
        $left = self::MARGIN;
        $right = $pagew - self::MARGIN;
        $textw = $right - $left;

        // Edge in the colours of the DRC flag: the only decoration of the page.
        $pdf->Rect(0, 0, 7, $pageh, 'F', [], self::BLUE);
        $pdf->Rect(7, 0, 1.6, $pageh, 'F', [], self::YELLOW);

        // Issuer: INSP logo and name.
        $logo = $CFG->dirroot . '/theme/ecousp/pix/logo.jpg';
        $issuerx = $left;
        if (file_exists($logo)) {
            $pdf->Image($logo, $left, 14, 0, 27, 'JPG');
            $issuerx = $left + 32;
        }
        $issuer = preg_split('/\R/', trim(get_config('local_ecousp', 'certissuer') ?: $this->str('certissuer_default', 'fr')));
        $y = 21;
        foreach ($issuer as $i => $line) {
            $this->text(trim($line), $issuerx, $y, $i ? 9 : 10.5, $i ? self::MUTED : self::INK, $i === 0, 'L', 120);
            $y += $i ? 4.6 : 5.6;
        }

        // Certificate number, top right.
        $this->text(
            $this->str($numberkey, 'fr') . ' / ' . $this->str($numberkey, 'en'),
            $right - 70,
            19,
            8,
            self::MUTED,
            false,
            'R',
            70
        );
        $this->text($cert->code, $right - 70, 23.5, 12, self::INK, true, 'R', 70, 0.3);

        // Title.
        $this->text(\core_text::strtoupper($this->str($titlekey, 'fr')), $left, 56, 12, self::BLUE, true, 'L', 0, 0.9);
        $this->text($this->str($titlekey, 'en'), $left, 62.5, 10, self::MUTED);

        // Holder.
        $this->text(
            $this->str('certificate_awardedto', 'fr') . ' / ' . $this->str('certificate_awardedto', 'en'),
            $left,
            80,
            10,
            self::MUTED
        );
        $size = $this->fit($cert->fullname, true, 34, 20, $textw);
        $this->text($cert->fullname, $left, 86, $size, self::INK, true, 'L', $textw);

        // Course.
        $this->text(
            $this->str('certificate_forcourse', 'fr') . ' / ' . $this->str('certificate_forcourse', 'en'),
            $left,
            108,
            10,
            self::MUTED
        );
        $coursefont = $this->font_for($cert->coursename, true);
        $pdf->SetFont($coursefont, $coursefont === 'freesans' ? 'B' : '', 18);
        $pdf->SetTextColor(...self::INK);
        $pdf->setCellHeightRatio(1.15);
        $pdf->SetXY($left, 114);
        $pdf->MultiCell(min($textw, 200), 0, $cert->coursename, 0, 'L', false, 1, '', '', true, 0, false, true, 18, 'T', true);
        $pdf->setCellHeightRatio(1.25);

        // Facts.
        $factsy = 140;
        $pdf->Line($left, $factsy, $left + 168, $factsy, ['width' => 0.2, 'color' => self::LINE]);
        $facts = [
            ['certificate_date', $this->date_fr((int) $cert->timecompleted)],
            ['certificate_duration', certificate::format_duration((int) $cert->durationminutes)],
            ['certificate_platform', 'e-COUSP RDC'],
        ];
        if (!empty($cert->grade)) {
            // Grade given by the trainer, in place of the platform name.
            $facts[2] = ['certificate_grade', $cert->grade];
        }
        $x = $left;
        foreach ($facts as [$label, $value]) {
            if ($value === '') {
                continue;
            }
            $this->text($this->str($label, 'fr'), $x, $factsy + 4, 8, self::MUTED, false, 'L', 54);
            $this->text($this->str($label, 'en'), $x, $factsy + 8, 7, self::MUTED, false, 'L', 54);
            $this->text($value, $x, $factsy + 13, 11, self::INK, true, 'L', 54);
            $x += 58;
        }

        // Signatory.
        $signy = 186;
        $pdf->Line($left, $signy, $left + 72, $signy, ['width' => 0.3, 'color' => self::INK]);
        $name = get_config('local_ecousp', 'certsignatoryname');
        $name = trim($name === false ? $this->str('certsignatoryname_default', 'fr') : (string) $name);
        $title = trim((string) get_config('local_ecousp', 'certsignatorytitle')) ?: $this->str('certsignatorytitle_default', 'fr');
        $y = $signy + 2.5;
        if ($name !== '') {
            $this->text($name, $left, $y, 10, self::INK, true, 'L', 110);
            $y += 5;
        }
        $this->text($title, $left, $y, 8.5, self::MUTED, false, 'L', 110);

        // Trainer who issued the document: second signature.
        if (!empty($cert->issuername)) {
            $trainerx = $left + 80;
            $pdf->Line($trainerx, $signy, $trainerx + 60, $signy, ['width' => 0.3, 'color' => self::INK]);
            $this->text($cert->issuername, $trainerx, $signy + 2.5, 10, self::INK, true, 'L', 66);
            $this->text(
                $this->str('certificate_trainer', 'fr') . ' / ' . $this->str('certificate_trainer', 'en'),
                $trainerx,
                $signy + 7.5,
                8.5,
                self::MUTED,
                false,
                'L',
                80
            );
        }

        // QR code and how to check the certificate.
        $qr = 30;
        $qrx = $right - $qr;
        $qry = $pageh - 16 - $qr;
        $verifyurl = certificate::verify_url($cert->code)->out(false);
        $pdf->write2DBarcode($verifyurl, 'QRCODE,M', $qrx, $qry, $qr, $qr, [
            'border' => false,
            'padding' => 0,
            'fgcolor' => self::INK,
            'bgcolor' => false,
        ], 'N');
        $blockw = 78;
        $blockx = $qrx - 5 - $blockw;
        $this->text($this->str('certificate_verifyhint', 'fr'), $blockx, $qry + 8, 9, self::INK, true, 'R', $blockw);
        $this->text($this->str('certificate_verifyhint', 'en'), $blockx, $qry + 12.5, 7.5, self::MUTED, false, 'R', $blockw);
        $shorturl = preg_replace('#^https?://#', '', certificate::verify_url()->out(false));
        $this->text($shorturl, $blockx, $qry + 18, 8, self::BLUE, false, 'R', $blockw);
        $this->text($cert->code, $blockx, $qry + 22.5, 8, self::INK, true, 'R', $blockw, 0.2);

        return $pdf;
    }
}
