<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/fpdf/fpdf.php';
date_default_timezone_set('Asia/Kolkata');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$booking_id = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);
$user_id = (int) $_SESSION['user_id'];
if (!$booking_id || $booking_id < 1) {
    http_response_code(400);
    exit('Invalid booking ID.');
}

// Only the owner of a booking may view or download its ticket.
$stmt = $conn->prepare("SELECT bk.*, s.source, s.destination,
    s.departure_time, s.arrival_time, b.bus_name, b.bus_number, b.bus_type
    FROM bookings bk
    JOIN schedules s ON s.schedule_id = bk.schedule_id
    JOIN buses b ON b.bus_id = s.bus_id
    WHERE bk.booking_id = ? AND bk.user_id = ?");
$stmt->bind_param('ii', $booking_id, $user_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}
$stmt = $conn->prepare("SELECT passenger_name, age, gender, seat_number
    FROM passengers WHERE booking_id = ? ORDER BY seat_number");
$stmt->bind_param('i', $booking_id);
$stmt->execute();
$passengers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function ticketText($value) {
    $text = @iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $value);
    return $text === false ? '[Unsupported text]' : $text;
}
function fitText($pdf, $value, $width) {
    $text = ticketText($value);
    if ($pdf->GetStringWidth($text) <= $width) return $text;
    while ($text !== '' && $pdf->GetStringWidth($text . '...') > $width) {
        $text = substr($text, 0, -1);
    }
    return $text . '...';
}
function rule($pdf) {
    $y = $pdf->GetY();
    $pdf->SetDrawColor(220, 225, 231);
    $pdf->SetLineWidth(0.25);
    $pdf->Line(14, $y, 196, $y);
    $pdf->Ln(4);
}
function detailRow($pdf, $label, $value) {
    $pdf->SetX(14);
    $pdf->SetTextColor(16, 36, 62);

    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Write(6, rtrim($label, ': ') . ' : ');

    $pdf->SetFont('Arial', '', 10);
    $pdf->Write(6, ticketText($value));

    $pdf->Ln(6);
}
// Outline bus pictogram drawn as vectors, so no image/font download is needed.
function busIcon($pdf, $x, $y) {
    $pdf->Image(
        __DIR__ . '/bus_icon.png',
        $x, $y, 13, 0, 'PNG'
    );
}
// Draw the rupee sign using lines: Arial's built-in FPDF font lacks this glyph.
function rupee($pdf, $x, $y) {
    $pdf->SetDrawColor(37, 99, 235);
    $pdf->SetLineWidth(0.48);
    $pdf->Line($x, $y, $x+4, $y);
    $pdf->Line($x, $y+1.25, $x+4, $y+1.25);
    $pdf->Line($x+2.05, $y, $x+2.8, $y+0.7);
    $pdf->Line($x+2.8, $y+0.7, $x+2.8, $y+1.7);
    $pdf->Line($x+2.8, $y+1.7, $x+2.05, $y+2.5);
    $pdf->Line($x+2.05, $y+2.5, $x, $y+2.5);
    $pdf->Line($x, $y+2.5, $x+3.65, $y+5.5);
    $pdf->SetLineWidth(0.25);
}
function passengerHeader($pdf) {
    $pdf->SetX(14);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->SetTextColor(16, 36, 62);
    $pdf->Cell(182, 7, 'Passenger Details', 0, 1);
    $pdf->SetX(14);
    $pdf->SetFillColor(37, 99, 235);
    $pdf->SetTextColor(255,255,255);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(88, 8, 'Name', 0, 0, 'L', true);
    $pdf->Cell(22, 8, 'Age', 0, 0, 'C', true);
    $pdf->Cell(36, 8, 'Gender', 0, 0, 'C', true);
    $pdf->Cell(36, 8, 'Seat', 0, 1, 'C', true);
}

$departure = strtotime($booking['departure_time']);
$arrival = strtotime($booking['arrival_time']);
$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetTitle('BusGo Online Ticket');
$pdf->SetMargins(14, 12, 14);
$pdf->SetAutoPageBreak(true, 12);
$pdf->AddPage();

// Navy header and green confirmation, matching the reference design.
$pdf->SetFillColor(16,36,62);
$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial','B',25);
$pdf->Cell(182, 16, 'BusGo', 0, 1, 'C', true);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(182, 10, 'DEMO BUS TICKET', 0, 1, 'C', true);
$pdf->Ln(4);
$pdf->SetTextColor(21,128,61);
$pdf->SetFont('Arial','B',16);
$pdf->Cell(182, 9, 'DEMO BOOKING CONFIRMED', 0, 1, 'C');
$pdf->Ln(2);
detailRow($pdf,'Booking ID:', $booking_id);
detailRow($pdf,'PNR Number:', $booking['pnr_number']);
detailRow($pdf,'Bus Name:', $booking['bus_name']);
detailRow($pdf,'Bus Number:', $booking['bus_number']);
detailRow($pdf,'Bus Type:', $booking['bus_type']);
$pdf->Ln(3);
rule($pdf);

// Route: source on left, destination on right, bus icon in the middle.

// Route details
$y = $pdf->GetY();

// From and To headings
$pdf->SetTextColor(100,116,139);
$pdf->SetFont('Arial','B',10);

$pdf->SetXY(14,$y);
$pdf->Cell(78,6,'From');

$pdf->SetXY(118,$y);
$pdf->Cell(78,6,'To',0,0,'R');

// City names
$pdf->SetTextColor(16,36,62);
$pdf->SetFont('Arial','B',13);

$pdf->SetXY(14,$y+7);
$pdf->Cell(78,7,fitText($pdf,$booking['source'],75));

$pdf->SetXY(118,$y+7);
$pdf->Cell(78,7,fitText($pdf,$booking['destination'],75),0,0,'R');

// Starting and arrival times
$pdf->SetFont('Arial','B',12);

$pdf->SetXY(14,$y+15);
$pdf->Cell(78,8,'Starting : '.date('h:i A',$departure));

$pdf->SetXY(118,$y+15);
$pdf->Cell(78,8,'Arrival : '.date('h:i A',$arrival),0,0,'R');

// Starting date
$pdf->SetFont('Arial','',10);
$pdf->SetTextColor(100,116,139);

$pdf->SetXY(14,$y+24);
$pdf->Cell(78,6,date('d M Y',$departure));

// Arrival date
if (date('Y-m-d',$departure) !== date('Y-m-d',$arrival)) {
    $pdf->SetTextColor(21,128,61);
    $pdf->SetFont('Arial','B',10);
}

$pdf->SetXY(118,$y+24);
$pdf->Cell(78,6,date('d M Y',$arrival),0,0,'R');

// Existing yellow bus symbol
busIcon($pdf,98.5,$y+14);

$pdf->SetXY(14,$y+35);
rule($pdf);


// Passenger table, with headings repeated if a booking spans pages.
passengerHeader($pdf);
foreach ($passengers as $p) {
    if ($pdf->GetY()+8 > 285) {
        $pdf->AddPage();
        passengerHeader($pdf);
    }
    $pdf->SetX(14);
    $pdf->SetFont('Arial','',10);
    $pdf->SetTextColor(16,36,62);
    $pdf->Cell(88,8,fitText($pdf,$p['passenger_name'],84));
    $pdf->Cell(22,8,(string)$p['age'],0,0,'C');
    $pdf->Cell(36,8,fitText($pdf,$p['gender'],32),0,0,'C');
    $pdf->Cell(36,8,fitText($pdf,$p['seat_number'],32),0,1,'C');
}
$pdf->Ln(2);
rule($pdf);

// Total fare, safety instructions and footer stay together on the same page.
if ($pdf->GetY()+91 > 285) $pdf->AddPage();
$pdf->SetX(14);
$pdf->SetFont('Arial','B',12);
$pdf->SetTextColor(16,36,62);
$pdf->Cell(82,10,'Total Fare',0,0);
$pdf->SetFont('Arial','B',17);
$pdf->SetTextColor(37,99,235);
$amount = number_format((float)$booking['total_amount'],2);
$x = 195 - $pdf->GetStringWidth($amount) - 1;
rupee($pdf,$x-6,$pdf->GetY()+2);
$pdf->SetX($x);
$pdf->Cell(196-$x,10,$amount,0,1,'R');
$pdf->Ln(3);

$pdf->SetX(14);
$pdf->SetFillColor(16,36,62);
$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial','B',10);
$pdf->Cell(182,8,'  IMPORTANT PASSENGER INSTRUCTIONS',0,1,'L',true);
$pdf->Ln(2);
$pdf->SetFont('Arial','',10);
$pdf->SetTextColor(51,65,85);
$instructions = [
    'Arrive 30 minutes before departure.',
    'Carry your ticket and a valid photo ID.',
    'Do not put your hands or head outside the window.',
    'Wear a seat belt wherever available.',
    'Smoking and alcohol consumption are prohibited.',
    'Take care of your luggage and personal belongings.',
    'Do not distract the driver.',
    'Maintain cleanliness and follow staff instructions.'
];
foreach ($instructions as $i => $instruction) {
    $pdf->SetX(14);
    $pdf->Cell(6,4.8,($i+1).'.');
    $pdf->MultiCell(176,4.8,$instruction);
}
$pdf->Ln(3);
rule($pdf);
$pdf->SetFont('Arial','B',13);
$pdf->SetTextColor(21,128,61);
$pdf->Cell(182,7,'Have a Safe and Happy Journey!',0,1,'C');
$pdf->SetFont('Arial','',9);
$pdf->SetTextColor(100,116,139);
$pdf->MultiCell(182,4.5,"Thank you for choosing BusGo.\nAcademic demo ticket - not valid for travel.\nNo online payment collected.",0,'C');

// Keep both existing View Ticket and Download PDF buttons working.
$mode = ($_GET['view'] ?? '') === '1' ? 'I' : 'D';
header('Cache-Control: private, no-store, max-age=0');
$filename = 'BusGo_' . preg_replace('/[^A-Za-z0-9_-]/','_', $booking['pnr_number']) . '.pdf';
$pdf->Output($mode,$filename);
exit;
