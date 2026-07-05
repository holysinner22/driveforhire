<?php
/**
 * DriveForHire - PDF Generation using FPDF (lightweight, no Composer needed)
 * Download FPDF from http://www.fpdf.org/ and place in vendor/fpdf/fpdf.php
 * For now this class generates a clean HTML-based invoice fallback if FPDF missing
 */

class PDF {

    public static function generateInvoice(array $invoice, array $booking, array $customer, array $payment = []): string {
        $fpdfPath = VENDOR_PATH . '/fpdf/fpdf.php';
        if (file_exists($fpdfPath)) {
            return self::generateInvoiceFPDF($invoice, $booking, $customer, $payment);
        }
        return self::generateInvoiceHTML($invoice, $booking, $customer, $payment);
    }

    private static function generateInvoiceFPDF(array $inv, array $bk, array $cust, array $pay): string {
        require_once VENDOR_PATH . '/fpdf/fpdf.php';

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetMargins(15, 15, 15);

        // Header bar
        $pdf->SetFillColor(26, 54, 93); // Navy
        $pdf->Rect(0, 0, 210, 40, 'F');
        $pdf->SetTextColor(212, 175, 55); // Gold
        $pdf->SetFont('Helvetica', 'B', 22);
        $pdf->SetXY(15, 10);
        $pdf->Cell(100, 10, 'DriveForHire', 0, 1, 'L');
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetTextColor(200, 200, 200);
        $pdf->SetX(15);
        $pdf->Cell(100, 5, 'Executive Transport Management System', 0, 1, 'L');
        $pdf->SetX(15);
        $pdf->Cell(100, 5, 'Dar es Salaam, Tanzania | support@driveforhire.co.tz', 0, 1, 'L');

        // Invoice title
        $pdf->SetXY(130, 12);
        $pdf->SetTextColor(212, 175, 55);
        $pdf->SetFont('Helvetica', 'B', 18);
        $pdf->Cell(65, 10, 'INVOICE', 0, 1, 'R');
        $pdf->SetXY(130, 22);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetTextColor(220, 220, 220);
        $pdf->Cell(65, 5, $inv['invoice_no'], 0, 1, 'R');

        $pdf->SetY(50);
        $pdf->SetTextColor(0, 0, 0);

        // Bill To
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetFillColor(243, 244, 246);
        $pdf->Cell(90, 7, 'BILL TO:', 0, 0, 'L', true);
        $pdf->Cell(10, 7, '', 0, 0);
        $pdf->Cell(90, 7, 'INVOICE DETAILS:', 0, 1, 'L', true);

        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell(90, 6, $cust['full_name'] ?? '', 0, 0);
        $pdf->Cell(10, 6, '', 0, 0);
        $pdf->Cell(90, 6, 'Invoice No: ' . $inv['invoice_no'], 0, 1);

        $pdf->Cell(90, 6, $cust['email'] ?? '', 0, 0);
        $pdf->Cell(10, 6, '', 0, 0);
        $pdf->Cell(90, 6, 'Issue Date: ' . date('M d, Y', strtotime($inv['issue_date'])), 0, 1);

        $pdf->Cell(90, 6, $cust['phone'] ?? '', 0, 0);
        $pdf->Cell(10, 6, '', 0, 0);
        $pdf->Cell(90, 6, 'Due Date: ' . date('M d, Y', strtotime($inv['due_date'])), 0, 1);

        if (!empty($cust['organization'])) {
            $pdf->Cell(90, 6, $cust['organization'], 0, 0);
            $pdf->Cell(10, 6, '', 0, 0);
        } else {
            $pdf->Cell(100, 6, '', 0, 0);
        }
        $statusLabel = strtoupper($inv['status'] ?? 'PENDING');
        $pdf->Cell(90, 6, 'Status: ' . $statusLabel, 0, 1);

        $pdf->Ln(6);

        // Booking details table header
        $pdf->SetFillColor(26, 54, 93);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->Cell(80, 8, 'DESCRIPTION', 1, 0, 'C', true);
        $pdf->Cell(30, 8, 'DATE', 1, 0, 'C', true);
        $pdf->Cell(30, 8, 'DURATION', 1, 0, 'C', true);
        $pdf->Cell(40, 8, 'AMOUNT', 1, 1, 'C', true);

        // Booking row
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetFillColor(249, 250, 251);
        $typeLabel = match($bk['booking_type']) {
            'driver_only'    => 'Driver Only Service',
            'vehicle_only'   => 'Vehicle Only Service',
            'driver_vehicle' => 'Driver + Vehicle Service',
            default          => $bk['booking_type'],
        };
        $descText = $typeLabel;
        if ($bk['booking_type'] === 'driver_vehicle') {
            $descText .= ' - ' . ($bk['pickup_location'] ?? '') . ' to ' . ($bk['destination'] ?? '');
        }
        $pdf->Cell(80, 7, $descText, 1, 0, 'L', true);
        $pdf->Cell(30, 7, date('M d, Y', strtotime($bk['travel_date'])), 1, 0, 'C', true);
        $unit = (($bk['duration_type'] ?? 'hours') === 'days') ? ' days' : ' hrs';
        $pdf->Cell(30, 7, ($bk['duration_hours'] ?? '1') . $unit, 1, 0, 'C', true);
        $pdf->Cell(40, 7, number_format((float)$inv['subtotal'], 0) . ' TZS', 1, 1, 'R', true);

        // Totals
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell(140, 7, '', 0);
        $pdf->Cell(30, 7, 'Subtotal:', 0, 0, 'R');
        $pdf->Cell(10, 7, number_format((float)$inv['subtotal'], 0) . ' TZS', 0, 1, 'R');

        $pdf->Cell(140, 7, '', 0);
        $pdf->Cell(30, 7, 'VAT (18%):', 0, 0, 'R');
        $pdf->Cell(10, 7, number_format((float)$inv['tax'], 0) . ' TZS', 0, 1, 'R');

        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetFillColor(26, 54, 93);
        $pdf->SetTextColor(212, 175, 55);
        $pdf->Cell(140, 9, '', 0);
        $pdf->SetX($pdf->GetX() + 140);
        $pdf->SetX(15);
        $pdf->Cell(140, 9, '', 0, 0);
        $pdf->Cell(40, 9, 'TOTAL: ' . number_format((float)$inv['total_amount'], 0) . ' TZS', 1, 1, 'R', true);

        $pdf->Ln(8);
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->MultiCell(180, 5, 'Payment Terms: Payment is due within 7 days of invoice issuance. Late payments may incur a 5% surcharge per month. For queries, contact accounts@driveforhire.co.tz or +255 XXX XXX XXX', 0, 'L');
        $pdf->Ln(3);
        $pdf->SetFont('Helvetica', 'I', 8);
        $pdf->Cell(180, 5, 'Thank you for choosing DriveForHire — Your Premier Executive Transport Partner', 0, 1, 'C');

        // Output to file
        $filename = 'invoice_' . $inv['invoice_no'] . '_' . time() . '.pdf';
        $filename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
        $path     = UPLOAD_PATH . '/invoices/' . $filename;
        if (!is_dir(UPLOAD_PATH . '/invoices')) mkdir(UPLOAD_PATH . '/invoices', 0755, true);
        $pdf->Output('F', $path);

        return 'uploads/invoices/' . $filename;
    }

    private static function generateInvoiceHTML(array $inv, array $bk, array $cust, array $pay): string {
        // Fallback HTML invoice saved as file
        ob_start();
        ?>
<!DOCTYPE html><html><head><meta charset="UTF-8">
<style>
body{font-family:Arial,sans-serif;color:#333;margin:0;padding:20px;}
.header{background:#1a365d;color:#d4af37;padding:20px 30px;border-radius:8px 8px 0 0;}
.header h1{margin:0;font-size:24px;} .header p{margin:4px 0;font-size:12px;color:rgba(255,255,255,0.7);}
.inv-badge{text-align:right;}.inv-badge h2{font-size:28px;margin:0;color:#d4af37;}
.body{padding:25px;border:1px solid #e5e7eb;border-top:none;border-radius:0 0 8px 8px;}
table{width:100%;border-collapse:collapse;margin:15px 0;}
th{background:#1a365d;color:#fff;padding:8px 12px;text-align:left;}
td{padding:8px 12px;border-bottom:1px solid #e5e7eb;}
.total-row td{font-weight:bold;background:#f3f4f6;}
.grand-total td{background:#1a365d;color:#d4af37;font-size:16px;font-weight:bold;}
</style></head><body>
<div class="header" style="display:flex;justify-content:space-between;align-items:center;">
  <div><h1>DriveForHire</h1><p>Executive Transport Management — Dar es Salaam, Tanzania</p></div>
  <div class="inv-badge"><h2>INVOICE</h2><p style="color:#ccc;margin:0;"><?= e($inv['invoice_no']) ?></p></div>
</div>
<div class="body">
  <table><tr>
    <td style="width:50%;vertical-align:top;">
      <strong>Bill To:</strong><br>
      <?= e($cust['full_name'] ?? '') ?><br>
      <?= e($cust['email'] ?? '') ?><br>
      <?= e($cust['phone'] ?? '') ?><br>
      <?= !empty($cust['organization']) ? e($cust['organization']) . '<br>' : '' ?>
    </td>
    <td style="width:50%;vertical-align:top;text-align:right;">
      <strong>Invoice No:</strong> <?= e($inv['invoice_no']) ?><br>
      <strong>Issue Date:</strong> <?= date('M d, Y', strtotime($inv['issue_date'])) ?><br>
      <strong>Due Date:</strong> <?= date('M d, Y', strtotime($inv['due_date'])) ?><br>
      <strong>Status:</strong> <?= strtoupper(e($inv['status'] ?? 'PENDING')) ?>
    </td>
  </tr></table>

  <table>
    <thead><tr><th>Description</th><th>Date</th><th>Duration</th><th style="text-align:right;">Amount</th></tr></thead>
    <tbody>
      <tr><td><?php
        $typeLabel = match($bk['booking_type']??'') {
            'driver_only'    => 'Driver Only Service',
            'vehicle_only'   => 'Vehicle Only Service',
            'driver_vehicle' => 'Driver + Vehicle Service',
            default          => e($bk['booking_type']??'')
        };
        echo $typeLabel;
        if (($bk['booking_type']??'') === 'driver_vehicle') {
            echo ' — ' . e($bk['pickup_location']??'') . ' → ' . e($bk['destination']??'');
        }
      ?></td>
        <td><?= date('M d, Y', strtotime($bk['travel_date'])) ?></td>
        <td><?= e($bk['duration_hours']??1) ?> <?= (($bk['duration_type'] ?? 'hours') === 'days') ? 'days' : 'hrs' ?></td>
        <td style="text-align:right;"><?= number_format((float)$inv['subtotal'],0) ?> TZS</td></tr>
    </tbody>
    <tfoot>
      <tr class="total-row"><td colspan="3" style="text-align:right;">Subtotal:</td><td style="text-align:right;"><?= number_format((float)$inv['subtotal'],0) ?> TZS</td></tr>
      <tr class="total-row"><td colspan="3" style="text-align:right;">VAT (18%):</td><td style="text-align:right;"><?= number_format((float)$inv['tax'],0) ?> TZS</td></tr>
      <tr class="grand-total"><td colspan="3" style="text-align:right;">TOTAL:</td><td style="text-align:right;"><?= number_format((float)$inv['total_amount'],0) ?> TZS</td></tr>
    </tfoot>
  </table>
  <p style="font-size:11px;color:#777;margin-top:20px;">Payment is due within 7 days. For queries: accounts@driveforhire.co.tz | +255 XXX XXX XXX</p>
  <p style="text-align:center;font-style:italic;color:#999;font-size:11px;">Thank you for choosing DriveForHire — Your Premier Executive Transport Partner</p>
</div></body></html>
        <?php
        $html     = ob_get_clean();
        $filename = 'invoice_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $inv['invoice_no']) . '_' . time() . '.html';
        $dir      = UPLOAD_PATH . '/invoices';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        file_put_contents($dir . '/' . $filename, $html);
        return 'uploads/invoices/' . $filename;
    }

    public static function output(string $filePath): void {
        $full = ROOT_PATH . '/' . $filePath;
        if (!file_exists($full)) {
            http_response_code(404);
            echo 'File not found.';
            return;
        }
        $ext  = strtolower(pathinfo($full, PATHINFO_EXTENSION));
        $mime = $ext === 'pdf' ? 'application/pdf' : 'text/html';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . basename($full) . '"');
        header('Content-Length: ' . filesize($full));
        readfile($full);
        exit;
    }
}
