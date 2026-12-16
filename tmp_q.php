<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$pending = App\Models\Aqwa\AqwaOrder::whereNotNull('employee_nik')->where('status','unpaid')
  ->whereExists(function ($q) {
    $q->select(DB::raw(1))->from('aq_employee_links')
      ->whereColumn('aq_employee_links.user_id','aq_orders.user_id')
      ->whereColumn('aq_employee_links.nik','aq_orders.employee_nik')
      ->whereIn('aq_employee_links.status',['pending','approved']);
  })->get();
echo "pending: ".$pending->pluck('reference')->implode(', ')."\n";

$blocked = App\Models\Aqwa\AqwaOrder::whereNotNull('employee_nik')->where('status','unpaid')
  ->whereNotExists(function ($q) {
    $q->select(DB::raw(1))->from('aq_employee_links')
      ->whereColumn('aq_employee_links.user_id','aq_orders.user_id')
      ->whereColumn('aq_employee_links.nik','aq_orders.employee_nik')
      ->whereIn('aq_employee_links.status',['pending','approved']);
  })->get();
echo "blocked: ".$blocked->pluck('reference')->implode(', ')."\n";
