<?php
function getParentname($conn,$tblName,$id,$colname)
{ 
//require "connect.php";
	$sqlc ="select * from ".$tblName." where id = '".$id."' limit 0,1";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	 $catname = $rows[$colname];
	return $catname;
}function getrooms($conn,$idate,$roomid)
{ 
//require "connect.php";
 $sqlc ="select * from hotel_rates where idate = '".$idate."' AND roomid='".$roomid."' limit 0,1";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$catname = $rows['rooms'];
	return $catname;
}function getroomrate($conn,$idate,$timeslot,$roomid)
{ 
//require "connect.php";
 $sqlc ="select * from hotel_rates where idate = '".$idate."' AND timeslotid = '".$timeslot."' AND roomid='".$roomid."' limit 0,1";
	$resultc= mysqli_query($conn,$sqlc);
	$rows = mysqli_fetch_array($resultc);
	$catname = $rows['rate'];
	return $catname;
}
?>