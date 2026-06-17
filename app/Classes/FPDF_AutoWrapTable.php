<?php

namespace App\Classes;

use Codedge\Fpdf\Fpdf\Fpdf;
use App\Classes\FPDF_WriteTag;
use App\Models\CoreSetting;
use Illuminate\Support\Facades\Auth;

class FPDF_AutoWrapTable extends FPDF_WriteTag
{

    // BEGIN : Auto WrapTable
    private $widths;
    private $aligns;
    private $type_fonts;

    public $site_name           = "SITE NAME";
    public $short_name          = "SHORT NAME";
    public $company_name        = "COMPANY NAME";
    public $company_sector      = "COMPANY SECTOR";
    public $address             = "Pekanbaru";
    public $postal_code         = null;
    public $email               = null;
    public $phone_number        = null;
    public $facsimile           = null;

    public $isUseSignature = false;

    public function __construct($orientation, $unit, $size)
    {
        parent::__construct($orientation, $unit, $size); // Panggil konstruktor class orang tua

        $this->site_name = (config('core.site_name'));
        $this->short_name = (config('core.short_name'));
        $this->company_name = strtoupper(config('core.company_name'));
        $this->company_sector = strtoupper(config('core.company_sector'));
    }

    function SetWidths($w)
    {
        // Set the array of column widths
        $this->widths = $w;
    }

    function SetAligns($a)
    {
        // Set the array of column alignments
        $this->aligns = $a;
    }

    function SetFonts($f)
    {
        // Set the array of column fonts
        $this->type_fonts = $f;
    }

    function Row($data, $head = 5, $checkPageBreak = false)
    {
        // Calculate the height of the row
        $nb = 0;
        for ($i = 0; $i < count($data); $i++) {
            if (isset($this->type_fonts[$i]))
                $this->SetFont($this->type_fonts[$i][0], $this->type_fonts[$i][1], $this->type_fonts[$i][2]);
            $nb = max($nb, $this->NbLines($this->widths[$i], $data[$i]));
        }
        $h = $head * $nb;
        // Issue a page break first if needed
        $this->CheckPageBreak($h, $checkPageBreak);
        // Draw the cells of the row
        for ($i = 0; $i < count($data); $i++) {
            if (isset($this->type_fonts[$i]))
                $this->SetFont($this->type_fonts[$i][0], $this->type_fonts[$i][1], $this->type_fonts[$i][2]);

            $w = $this->widths[$i];
            $a = isset($this->aligns[$i]) ? $this->aligns[$i] : 'L';
            // Save the current position
            $x = $this->GetX();
            $y = $this->GetY();
            // Draw the border
            $this->Rect($x, $y, $w, $h);
            // Print the text
            $this->MultiCell($w, $head, $data[$i], 0, $a);
            // Put the position to the right of the cell
            $this->SetXY($x + $w, $y);
        }
        // Go to the next line
        $this->Ln($h);
    }

    function RowHead($data, $head = 7, $mid = true)
    {
        // Calculate the height of the row
        $nb = 0;
        for ($i = 0; $i < count($data); $i++)
            $nb = max($nb, $this->NbLines($this->widths[$i], $data[$i]));

        $h = $head * $nb;
        // Issue a page break first if needed
        $this->CheckPageBreak($h);
        // Draw the cells of the row
        for ($i = 0; $i < count($data); $i++) {

            if (isset($this->type_fonts[$i])) {
                $this->SetFont($this->type_fonts[$i][0], $this->type_fonts[$i][1], $this->type_fonts[$i][2]);
            }

            // Custom - text to middle vertical
            $nbLines = $this->NbLines($this->widths[$i], $data[$i]);
            $heightColumn = $h / $nbLines;

            $w = $this->widths[$i];
            $a = isset($this->aligns[$i]) ? $this->aligns[$i] : 'L';
            // Save the current position
            $x = $this->GetX();
            $y = $this->GetY();
            // Draw the border
            $this->Rect($x, $y, $w, $h, 'DF');
            // Print the text
            if ($mid == true)
                $this->MultiCell($w, $heightColumn, $data[$i], 0, $a);
            else
                $this->MultiCell($w, $head, $data[$i], 0, $a);
            // Put the position to the right of the cell
            $this->SetXY($x + $w, $y);
        }
        // Go to the next line
        $this->Ln($h);
    }

    // function CheckPageBreak($h) {
    function CheckPageBreak($h, $checkPageBreak = false, $hBreak = 65)
    {
        // If the height h would cause an overflow, add a new page immediately
        if ($this->GetY() + $h > $this->PageBreakTrigger)
            $this->AddPage($this->CurOrientation);

        // Custom Jika Pakai TTD
        // $this->GetY()+$h > $this->PageBreakTrigger // $this->AutoPageBreak
        if ($checkPageBreak and $this->isUseSignature) {
            if ($this->GetY() + $h >= ($this->GetPageHeight() - $hBreak)) {
                $this->AddPage($this->CurOrientation);
            }
        }
    }

    function NbLines($w, $txt)
    {
        // Computes the number of lines a MultiCell of width w will take
        $cw = &$this->CurrentFont['cw'];
        if ($w == 0)
            $w = $this->w - $this->rMargin - $this->x;
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        if ($nb > 0 and $s[$nb - 1] == "\n")
            $nb--;
        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") {
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
                continue;
            }
            if ($c == ' ')
                $sep = $i;
            $l += $cw[$c];
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($i == $j)
                        $i++;
                } else
                    $i = $sep + 1;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
            } else
                $i++;
        }
        return $nl;
    }
    // END : Auto WrapTable


    // BEGIN : Custom Header & Footer

    function data_core()
    {
        // Core info 
        $core = CoreSetting::first();
        if ($core) {
            $address = $core->address ?? $this->address;
            $postal_code = $core->postal_code ?? $this->postal_code;
            $email = $core->email ?? $this->email;
            $phone_number = $core->phone_number ?? $this->phone_number;
            $facsimile = $core->facsimile ?? $this->facsimile;
        }
        $this->address = $address;
        $this->postal_code = $postal_code;
        $this->email = $email;
        $this->phone_number = $phone_number;
        $this->facsimile = $facsimile;
    }

    function image_kop()
    {
        $this->Image(public_path('assets/images/icon.png'), 10, 10, 20, 20);
    }
    function image_kop_ls()
    {
        $this->Image(public_path('assets/images/icon.png'), 10, 10, 20, 20);
    }

    function title_kop()
    {
        $this->SetFont('Times', 'B', '14');
        // $this->SetFontSpacing(0.5);
        $x = 10;
        $wIcon = 24;
        $wText = 170;
        $this->setX($x);
        $this->Cell($wIcon);
        $this->Cell($wText, 5, $this->company_name, 0, 1, 'L');

        $this->SetFont('Times', 'B', '10');
        // $this->SetFontSpacing(0);
        $this->setX($x);
        $this->Cell($wIcon);
        $this->Cell($wText, 6, $this->company_sector, 0, 1, 'L');

        $this->SetFont('Times', '', '10');
        $this->setX($x);
        $this->Cell($wIcon);
        $this->MultiCell($wText, 5, $this->address, 0, 'L');

        $this->SetFont('Times', '', '10');
        $this->setX($x);
        $this->Cell($wIcon);
        $this->Cell($wText, 5, 'Email : ' . $this->email . ' - Telp : ' . $this->phone_number, 0, 1, 'L');
    }
    function title_kop_ls()
    {
        $this->SetFont('Times', 'B', '14');
        // $this->SetFontSpacing(0.5);
        $x = 10;
        $wIcon = 25;
        // $wText = 170;
        $this->setX($x);
        $this->Cell($wIcon);
        $this->Cell(0, 5, $this->company_name, 0, 1, 'L');
        $this->ln(1);
        // $this->SetFontSpacing(0);
        $this->SetFont('Times', 'B', '10');
        $this->setX($x);
        $this->Cell($wIcon);
        $this->Cell(0, 5, $this->company_sector, 0, 1, 'L');
        $this->SetFont('Times', '', '10');
        $this->setX($x);
        $this->Cell($wIcon);
        // $this->MultiCell(0, 5, $this->address, 0, 'L'); 
        $this->Cell(0, 5, trim(preg_replace('/\s+/', ' ', $this->address)), 0, 1, 'L');
        $this->SetFont('Times', '', '10');
        $this->setX($x);
        $this->Cell($wIcon);
        $this->Cell(0, 5, 'Email : ' . $this->email . ' - Telp : ' . $this->phone_number, 0, 1, 'L');
    }

    function line_kop()
    {
        $h = $this->getY();
        $y = $h + 2;
        $this->SetLineWidth(0);
        $this->Line(10, $y, $this->GetPageWidth() - 10, $y);
        $this->SetLineWidth(1);
        $this->Line(10, $y + 1, $this->GetPageWidth() - 10, $y + 1);
    }
    function line_kop_ls()
    {
        $h = $this->getY();
        $y = $h + 2;
        $this->SetLineWidth(0);
        $this->Line(10, $y, $this->GetPageWidth() - 10, $y);
        $this->SetLineWidth(1);
        $this->Line(10, $y + 1, $this->GetPageWidth() - 10, $y + 1);
    }

    function getUsableWidth()
    {
        $pageWidth = $this->GetPageWidth();
        $usableWidth = $pageWidth - $this->lMargin - $this->rMargin;
        return $usableWidth;
    }

    public $skipHeader = false;
    public $skipFooter = false;

    function Header()
    {
        $this->data_core();
        if (!$this->skipHeader) {
            if ($this->DefOrientation == 'P') {
                $this->image_kop();
                $this->title_kop();
                $this->line_kop();
            } else {
                $this->image_kop_ls();
                $this->title_kop_ls();
                $this->line_kop_ls();
            }
            $this->Ln(8);
        }
    }
    function Footer()
    {
        if (!$this->skipFooter) {
            if ($this->DefOrientation == 'P') {
                // Position at 1.5 cm from bottom
                $this->SetY(-10);
                $this->SetX(5);
                $this->SetTextColor(0, 0, 0);
                $this->SetFont('Times', '', 8);

                $widthLR = 2 / 5 * $this->GetPageWidth() - 5;
                $widthC = 1 / 5 * $this->GetPageWidth();
                $this->Cell($widthLR, 10, 'Data di-export melalui ' . $this->site_name, 0, 0, 'L'); // $this->short_name
                // $this->Cell($widthLR, 10, 'Data di-export melalui ' . ucwords(request()->getHttpHost()), 0, 0, 'L'); // $this->short_name
                $this->Cell($widthC, 10, 'Hal ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
                $this->Cell($widthLR, 10, 'Pada : ' . date('d-m-Y H:i:s'), 0, 0, 'R');
            } else {
                // Position at 1.5 cm from bottom
                $this->SetY(-10);
                $this->SetX(5);
                $this->SetTextColor(0, 0, 0);
                $this->SetFont('Times', '', 8);

                $widthLR = 2 / 5 * $this->GetPageWidth() - 5;
                $widthC = 1 / 5 * $this->GetPageWidth();
                $this->Cell($widthLR, 10, 'Data di-export melalui ' . $this->site_name, 0, 0, 'L'); // ucwords(request()->getHttpHost())
                // $this->Cell($widthLR, 10, 'Data di-export melalui ' . ucwords(request()->getHttpHost()), 0, 0, 'L'); // ucwords(request()->getHttpHost())
                $this->Cell($widthC, 10, 'Hal ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
                $this->Cell($widthLR, 10, 'Pada : ' . date('d-m-Y H:i:s'), 0, 0, 'R');
            }
        }
    }
    // END : Custom Header & Footer


    // BEGIN : Character Spacing
    protected $cs; // character spacing

    // Sets character spacing (0 for normal, 0.5 = 50%, 1 = 100%)
    function SetFontSpacing($cs = 0)
    {
        $this->cs = $cs;
        $this->_out(sprintf('BT %.3F Tc ET', $cs * $this->k));
    }
    // protected $FontSpacingPt;      // current font spacing in points
    // protected $FontSpacing;        // current font spacing in user units
    // function SetFontSpacing($size) {
    //     if ($this->FontSpacingPt==$size)
    //         return;
    //     $this->FontSpacingPt = $size;
    //     $this->FontSpacing = $size/$this->k;
    //     if ($this->page>0)
    //         $this->_out(sprintf('BT %.3f Tc ET', $size));
    // }

    // function GetStringWidth($s) {
    //     // Get width of a string in the current font
    //     $s = (string)$s;
    //     $cw = &$this->CurrentFont['cw'];
    //     $w = 0;
    //     $l = strlen($s);
    //     for($i=0;$i<$l;$i++) {
    //         $charw = $cw[$s[$i]];
    //         $wtf = $this->cs/4+1;
    //         $w += $charw*$wtf;
    //     }
    //     return $w*$this->FontSize/1000;
    // }
    // END : Character Spacing


    // BEGIN : Multi Column
    protected $col = 0; // Current column
    protected $y0;      // Ordinate of column start

    function SetCol($col)
    {
        // Set position at a given column
        $this->col = $col;
        $x = 10 + $col * 100; // 65 for 3 column
        $this->SetLeftMargin($x);
        $this->SetX($x);
    }

    function AcceptPageBreak()
    {
        // Method accepting or not automatic page break
        // if($this->col<2) 2 for 3 column
        if ($this->col < 1) // 1 for 2 column
        {
            // Go to next column
            $this->SetCol($this->col + 1);
            // Set ordinate to top
            $this->SetY($this->y0);
            // Keep on page
            return false;
        } else {
            // Go back to first column
            $this->SetCol(0);
            // Page break
            return true;
        }
    }

    function ChapterTitle($num, $label)
    {
        // Title
        $this->SetFont('Arial', '', 12);
        $this->SetFillColor(200, 220, 255);
        $this->Cell(0, 6, "Chapter $num : $label", 0, 1, 'L', true);
        $this->Ln(4);
        // Save ordinate
        $this->y0 = $this->GetY();
    }

    function ChapterBody($file)
    {
        // Read text file
        $txt = file_get_contents($file);
        // Font
        $this->SetFont('Times', '', 12);
        // Output text in a 6 cm width column
        $this->MultiCell(60, 5, $txt); // 60 for 3 column
        $this->Ln();
        // Mention
        $this->SetFont('', 'I');
        $this->Cell(0, 5, '(end of excerpt)');
        // Go back to first column
        $this->SetCol(0);
    }

    function PrintChapter($num, $title, $file)
    {
        // // [Original] Add chapter
        // $this->AddPage();
        // $this->ChapterTitle($num,$title);
        // $this->ChapterBody($file);

        // Add chapter
        $this->AddPage();
        $this->ChapterTitle($num, $title);
        $this->ChapterBody($file);
    }

    function PrintText($txt)
    {
        // Save ordinate
        $this->y0 = $this->GetY();
        // $txt = file_get_contents($txt);
        // Output text in a 6 cm width column
        $this->MultiCell(160 / 2, 5, $txt); // 60 for 3 column
        $this->Ln();
        // Go back to first column
        $this->SetCol(0);
    }
    // END : Multi Column


} // end of class
