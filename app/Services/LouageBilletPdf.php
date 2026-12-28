<?php
declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/../Libs/fpdf/fpdf.php';
require_once __DIR__ . '/../Libs/qrcode/qrcode.php';

/**
 * Dessine le billet de louage au format A5, avec son QR code (code du module Louage de l'équipe).
 * Bibliothèques libres incluses : FPDF (app/Libs/fpdf) et QRCode de Kazuhiko Arase (app/Libs/qrcode, MIT).
 */
class LouageBilletPdf {

    // Renvoie le contenu du fichier PDF
    public static function dessiner(array $b): string {
        $pdf = new \FPDF('P', 'mm', 'A5'); // 148 x 210 mm
        $pdf->SetTitle('Billet Urbix ' . $b['code']);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        // Bandeau
        $pdf->SetFillColor(59, 83, 168);
        $pdf->Rect(0, 0, 148, 30, 'F');
        $pdf->SetTextColor(255, 255, 255);
        self::texte($pdf, 12, 8, 124, 9, 'Urbix', 22, 'B');
        self::texte($pdf, 12, 18, 124, 6, 'Billet de louage', 11);

        // Trajet
        $pdf->SetTextColor(35, 40, 70);
        self::texte($pdf, 12, 37, 124, 9, $b['depart'] . ' vers ' . $b['arrivee'], 18, 'B');

        // Informations sur deux colonnes
        $depart = strtotime($b['depart_at']);
        $total  = $b['prix'] !== null ? number_format((float) $b['prix'] * (int) $b['places'], 3, ',', ' ') . ' TND' : 'Non renseigné';
        $infos  = [
            ['Passager', $b['passager']],            ['Places', (string) (int) $b['places']],
            ['Date', date('d/m/Y', $depart)],        ['Heure de départ', date('H:i', $depart)],
            ['Station de départ', $b['station']],    ['Prix total', $total],
            ['Véhicule', $b['immatriculation'] ?: 'Non assigné'], ['Chauffeur', $b['chauffeur'] ?: 'Non assigné'],
        ];
        foreach ($infos as $i => [$titre, $valeur]) {
            $x = $i % 2 === 0 ? 12 : 82;
            $y = 52 + intdiv($i, 2) * 14;
            $pdf->SetTextColor(110, 118, 150);
            self::texte($pdf, $x, $y, 60, 4, $titre, 8);
            $pdf->SetTextColor(35, 40, 70);
            self::texte($pdf, $x, $y + 4, $x === 12 ? 66 : 54, 6, $valeur, 11, 'B');
        }

        $pdf->SetDrawColor(200, 206, 230);
        $pdf->Line(12, 110, 136, 110);

        self::qr($pdf, $b['code'], 46.5, 115, 55);
        self::texte($pdf, 12, 173, 124, 7, $b['code'], 14, 'B', 'C');
        $pdf->SetTextColor(110, 118, 150);
        self::texte($pdf, 12, 183, 124, 5, 'Présentez ce QR code avant de monter.', 9, '', 'C');
        self::texte($pdf, 12, 188, 124, 5, 'Ce billet ne peut être utilisé qu\'une seule fois.', 9, '', 'C');

        return $pdf->Output('S');
    }

    // Écrit un texte en réduisant sa taille s'il dépasse la largeur
    private static function texte(\FPDF $pdf, float $x, float $y, float $w, float $h, string $texte, float $taille, string $style = '', string $align = 'L'): void {
        // Les polices standard du PDF utilisent l'encodage Windows-1252
        $converti = @iconv('UTF-8', 'windows-1252//TRANSLIT', $texte);
        $texte    = $converti !== false ? $converti : (string) preg_replace('/[^\x20-\x7E]/', '?', $texte);
        do {
            $pdf->SetFont('Helvetica', $style, $taille);
            $taille -= 0.5;
        } while ($taille > 5 && $pdf->GetStringWidth($texte) > $w - 2);
        $pdf->SetXY($x, $y);
        $pdf->Cell($w, $h, $texte, 0, 0, $align);
    }

    // Dessine le QR code en rectangles (pas besoin de l'extension GD)
    private static function qr(\FPDF $pdf, string $contenu, float $x, float $y, float $taille): void {
        $qr = \QRCode::getMinimumQRCode($contenu, QR_ERROR_CORRECT_LEVEL_M);
        $n  = $qr->getModuleCount();
        $m  = $taille / $n;
        $pdf->SetFillColor(0, 0, 0);
        for ($ligne = 0; $ligne < $n; $ligne++) {
            for ($col = 0; $col < $n; $col++) {
                $debut = $col;
                while ($col < $n && $qr->isDark($ligne, $col)) {
                    $col++;
                }
                if ($col > $debut) {
                    $pdf->Rect($x + $debut * $m, $y + $ligne * $m, ($col - $debut) * $m, $m, 'F');
                }
            }
        }
    }
}
