<?php

require_once 'fpdf/fpdf.php';

class TESDAReport extends FPDF {
    function Header() {
   
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(13, 110, 253); // TESDA Blue
        $this->Cell(0, 10, 'TESDA Alumni Tracker', 0, 1, 'C');
        
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 5, 'Provincial Office - Baler, Aurora', 0, 1, 'C');

        $this->Ln(5);
        
        $this->SetDrawColor(13, 110, 253);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(5);
    }
    
    function Footer() {

        $this->SetY(-15);

        $this->SetDrawColor(13, 110, 253);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        
        $this->Ln(2);
        
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        
        $this->Cell(0, 5, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
        
        $this->SetX(10);
        $this->Cell(0, 5, 'Generated: ' . date('F d, Y h:i A'), 0, 0, 'L');
    }
    
    function ReportTitle($title) {
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(25, 135, 84); // Green
        $this->Cell(0, 10, $title, 0, 1, 'L');
        $this->Ln(5);
    }
    
    function TableHeader($headers, $widths) {
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(13, 110, 253);
        $this->SetTextColor(255, 255, 255);
        
        for ($i = 0; $i < count($headers); $i++) {
            $this->Cell($widths[$i], 8, $headers[$i], 1, 0, 'C', true);
        }
        $this->Ln();
    }
    
    function TableRow($data, $widths, $fill = false) {
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(0, 0, 0);
        
        if ($fill) {
            $this->SetFillColor(240, 240, 240);
        }
        
        for ($i = 0; $i < count($data); $i++) {
            $this->Cell($widths[$i], 7, $data[$i], 1, 0, 'L', $fill);
        }
        $this->Ln();
    }
    
    function SummaryBox($label, $value) {
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(240, 248, 255);
        $this->SetTextColor(13, 110, 253);
        
        $this->Cell(60, 8, $label . ':', 1, 0, 'L', true);
        
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(30, 8, $value, 1, 1, 'C', true);
        
        $this->Ln(2);
    }
}
?>