<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$admin = App\Models\User::where('email','admin@sportainmentrabbani.id')->first();
auth()->login($admin);
$req = Illuminate\Http\Request::create('/admin/aqwa/karyawan','GET');
$req->setUserResolver(fn()=>$admin);
$res = $kernel->handle($req);
echo "status: ".$res->getStatusCode()."\n";
$html = $res->getContent();
foreach (['Pesanan KPK bermasalah','AQW-261216-RJX2U2','KELUARGA DOPI','perlu tindakan'] as $n) {
  echo str_pad($n,28).': '.substr_count($html,$n)."\n";
}
