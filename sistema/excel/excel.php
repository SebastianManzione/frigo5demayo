<?php
  include('includes.php');



require './vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();
$activeWorksheet = $spreadsheet->getActiveSheet();
$activeWorksheet->setCellValue('A1', 'Nombre y Apellido');
$activeWorksheet->setCellValue('A2', 'Email');


$writer = new Xlsx($spreadsheet);
$writer->save('hello world.xlsx');