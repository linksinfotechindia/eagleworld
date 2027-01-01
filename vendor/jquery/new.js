// if(window.location.hostname = 'localhost'){
// var accesspath = "http://localhost/projects/hotelbooking/admin/handlerequest.php";
// }else{
	// var accesspath = "http://linksinfotech.in.net/hotelbooking/admin/handlerequest.php";

// }
var accesspath = "http://localhost/projects/hotelbooking/admin/handlerequest.php";
//var accesspath = "http://linksinfotech.in.net/hotelbooking/admin/handlerequest.php";
 function getroomname(id)
{// swal(id);
	var mainroomtype = document.getElementById('mainroomtype').value;  //swal(mainroomtype);
	if((mainroomtype=='')){
		  swal("Please Select roomtype");
		  $('#mainroomtype').val("");
		  $('#mainroomtype').focus();
		  return false;
		 
	  }
	  var data = '&requestAction=getroomname&id='+mainroomtype; //alert(data);
	  $.ajax({	type : 'POST',	
	  url  : accesspath,	
	  data : data,	success :  function(data)		 {// alert(data);
		  $("#showhotelnames").html(data);	
		  
		  
		  
		  }	});
	
}
$(document).ready(function(){
$('#mobile').blur(function(){ //alert("Hi");
	var mobile = $('#mobile').val();
	//var panLength = $('#panno').length();alert(panVal);
	
var regpan = /^([0-9]){10}?$/;
if(mobile){
if(regpan.test(mobile)){
   //alert();
}else{ $('#mobile').val("");
	swal("Invalid Mobile number");$('#mobile').focus();
	 return false;
	 
	
 }}
	});
	});
