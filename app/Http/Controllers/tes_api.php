<?php
	function send_api_booking_master($id,$nama_penyewa,$no_hp,$total_harga,$status_approval,$status_bayar){
	    $curl = curl_init();
	    $url = "http://103.135.214.11:81/qlp_system/api_sipa/simpan_booking.php";

	    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
	    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
	    // curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($load_data) );
		curl_setopt($curl, CURLOPT_POSTFIELDS, "id=".$id."&nama_penyewa=".$nama_penyewa."&no_hp=".$no_hp."&total_harga=".$total_harga."&status_approval=".$status_approval."&status_bayar=".$status_bayar);
	    curl_setopt($curl, CURLOPT_URL, $url);
	    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
	    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
	    $result = curl_exec($curl);
	    curl_close($curl);

	    echo "<pre>";
	    return ($result);
	}
?>