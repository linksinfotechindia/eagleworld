  <?php  
  $ADMINHTTP_SERVER="http://linksinfotech.in.net/techno/";
  ?>
  <link href="<?php echo $ADMINHTTP_SERVER;?>vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <!-- Custom fonts for this template-->
  <link href="<?php echo $ADMINHTTP_SERVER;?>vendor/font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css">
  <!-- Page level plugin CSS-->
  <link href="<?php echo $ADMINHTTP_SERVER;?>vendor/datatables/dataTables.bootstrap4.css" rel="stylesheet">
  <!-- Custom styles for this template-->
  <link href="<?php echo $ADMINHTTP_SERVER;?>css/sb-admin.css" rel="stylesheet">  
  <script src="<?php echo $ADMINHTTP_SERVER;?>js/jquery.min.js">
  </script>  <script src="<?php echo $ADMINHTTP_SERVER;?>js/sweetalert.min.js"></script> 
  </script>  <script src="<?php echo $ADMINHTTP_SERVER;?>js/ascripts.js"></script> 
  <?php echo $sessmsg = isset($_SESSION['msg'])?$_SESSION['msg']:"";?> 
  <script type="text/javascript">
   <?php if((isset($sessmsg))&&($sessmsg!='')){?>	
  swal('<?php echo $sessmsg;?>');	<?	unset($_SESSION['msg']);	}?> 
$(document).ready(function(){//alert("Hi");
 /******************* submit indivudual company ***************************/
$('#mystate').change(function(){	
  var mystate =  $('#mystate').val();	//alert(data);
  var data = '&mystate='+mystate;  //	alert(data);
  $.ajax({	type : 'POST',	
  url  : '<?php echo HTTP_SERVER;?>admin/getcities.php',	
  data : data,	success :  function(data)		 { //alert(data);
	  $("#citiesDiv").html(data);	}	});	}); 
	  
	  ///non indivudual company
	  $('#mystatebranch').change(function(){	
  var mystate =  $('#mystatebranch').val();	//alert(data);
  var data = '&mycity=bmycity&mystate='+mystate;  	//alert(data);
  $.ajax({	type : 'POST',	
  url  : 'getcities.php',	
  data : data,	success :  function(data)		 { //alert(data);
	  $("#citiesbranchDiv").html(data);	}	});	}); 
  $('.big').click(function(){ //alert(" inside rtype");
		  var rgst =  $('input[name=rgst]:checked', '#individualForm').val();//alert(rgst);
		  var rtype =  $('input[name=rtype]:checked', '#myForm').val();//alert(ititle);
		  var ctype =  $('input[name=ctype]:checked', '#myForm').val();//alert(ctype);
		  var isdirector =  $('input[name=isdirector]:checked', '#myForm').val();//alert(ctype);
		  var ispartner =  $('input[name=ispartner]:checked', '#myForm').val();//alert(ctype);
		//  var ititle =  $('#rtype').val();alert(ititle);
		  
		  if(rgst=='registered'){
			  $("#gstDiv").css("display", "block");
			  var gstno =  $('#gstno').val();	
			 
		  }else if(rgst=='Not Registered'){
			   $("#gstDiv").css("display", "none");
			   $('#gstno').val("");
		  }
		  if(rtype == 'individual'){// alert(ititle);
			
			$("#details2").css("display", "none");
			$("#details").css("display", "block");
			$("#details1").css("display", "block");
				
		  }else if(rtype == 'corporate'){ //alert(ititle);
			$("#details2").css("display", "none");
			$("#details").css("display", "block");
			$("#details1").css("display", "block");
				
		  }else if(rtype == 'business'){ //alert(ititle);
			$("#details2").css("display", "block");
		}
		///
		
		
		if(ctype == 'Company'){// alert(ititle);
			$("#details").css("display", "block");
			$("#details1").css("display", "block");
			$(".partner").css("display", "none");
			$(".company").css("display", "block");
			
				
		  }else if(ctype == 'LLP'){ //alert(ititle);
			$("#details").css("display", "none");
			$("#details1").css("display", "none");
			$(".company").css("display", "none");
			$(".partner").css("display", "none");
			$(".llp").css("display", "block");
				
		  }else if(ctype == 'Partnership'){ //alert(ititle);
			$("#details").css("display", "none");
			$("#details1").css("display", "none");
			$(".company").css("display", "none");
			$(".llp").css("display", "none");
			$(".partner").css("display", "block");
		}
		
		
		
		
		
	  }); $('#registersubmit').click(function(){ //alert(" inside submitcompany");
		   var rtype =  $('input[name=rtype]:checked', '#registerForm').val();// alert(rtype);
		   var email =  $('#email').val();	
		   var ipassword =  $('#ipassword').val();	
		   var cpassword =  $('#cpassword').val();	
			  var mobile =  $('#mobile').val();
			  if(ipassword!=cpassword){
				  alert("Password not matched"); return false;
			  }

			  if((rtype=='undefined')||(rtype=='')){ alert("Please Select Company"); return false;}
			  if(email==''){ alert("Please enter emailid"); return false;}
			  if(mobile==''){ alert("Please enter Mobile No"); return false;}
			  if(ipassword==''){ alert("Please enter Password"); return false;}
			  if(cpassword==''){ alert("Please confirm Password"); return false;}
		 
	  });
	  $('#existinguser').click(function(){ //alert(" inside submitcompany");
		    $("#forgotform").css("display", "none");
		    $("#registerForm").css("display", "none");
		  $("#login").css("display", "block");
		 
	  });
	   $('#newuser').click(function(){ //alert(" inside submitcompany");
		    $("#forgotform").css("display", "none");
		    $("#login").css("display", "none");
			$("#registerForm").css("display", "block");
		});
	  
	  
	  $('#forgot').click(function(){ //alert(" inside submitcompany");
		  $("#login").css("display", "none");
		  $("#forgotform").css("display", "block");
		 
	  });$('#submitcompany').click(function(){ //alert(" inside submitcompany");
		  var ititle =  $('#ititle').val();alert(ititle);
		  if(ititle == 'MR'){ alert(ititle);
			  $('#gender').val("Male")
		  }
	  });$('#corporatesubmit').click(function(){ //alert(" inside submitcompany");
		  var isdirector =  $('input[name=isdirector]:checked', '#myForm').val();alert(isdirector);
		  if(isdirector == ''){ alert(isdirector);
			  alert("Please select relationship you hold with your organisation");
		  }
	  });
	$('input[type="checkbox"]').click(function(){
            if($(this).prop("checked") == true){
				$('.newTable').show();
				$(".newTable").css("display", "block");
                //alert("Checkbox is checked.");
				
            }
            else if($(this).prop("checked") == false){
				$('.newTable').hide();
				$(".newTable").css("display", "none");
                //alert("Checkbox is unchecked.");
            }
        });

	  $('#ititle').change(function(){ //alert("Hi");
	  var ititle =  $('#ititle').val();	
	  var data = '&requestAction=getgender&ititle='+ititle; //alert(data);	
	  $.ajax({	type : 'POST',	
	  url  : 'handlerequest.php',	
	  data : data,	success :  function(data)		 { //alert(data);
	  $('#gender').val(data);return false;
		  
		  }	});
 }); $('#pincode').blur(function(){// alert("Hi");
	   var pincode = $("#pincode").val();
	  if((!$.isNumeric($("#pincode").val()))&&(pincode!='')){
		  alert("Please enter Numeric values");
		  $('#pincode').val("");
		  $('#pincode').focus();
		  return false;
		 
	  }
	  /*var pincodelen =  $("#pincode").val().length;	alert(pincodelen);
	  if(pincodelen!='6'){alert("Please enter 6 digit number");
		   $('#pincode').val("");
		  $('#pincode').focus();
		  return false;
		  }
	  */
	 
 });
	 $('#submitcompany').click(function(){
	 var cid =  $('#cidselect').val();//alert(cid);
	 var bid =  $('#bid').val();//alert(bid);
	 var elevel =  $('#elevel').val();//alert(bid);
	 var amount =  $('#amount').val();//alert(bid);
	 if(cid=='0'){ alert("Please Select company"); return false;}
	 if(bid==''){ alert("Please Select Branch"); return false;}
	 if(elevel==''){ alert("Please Select expense level"); return false;}
	 if(amount==''){ alert("Please enter amount"); return false;}
 }); 
   $('#ccode').blur(function(){ //alert("Hi");
	  var ccode =  $('#ccode').val();	
	  var data = '&ccode='+ccode; 	
	  $.ajax({	type : 'POST',	
	  url  : 'checkcompcode.php',	
	  data : data,	success :  function(data)		 { //alert(data);
	  $("#showmessage").html(data);
	  if(data=='Code already exists'){
		  $('#ccode').val("");
		  $('#ccode').focus();return false;
	  }
		  
		  }	});
 });  
 $('#panno').blur(function(){ //alert("Hi");
	var panVal = $('#panno').val();
	//var panLength = $('#panno').length();alert(panVal);
	
var regpan = /^([a-zA-Z]){5}([0-9]){4}([a-zA-Z]){1}?$/;
if(panVal){
if(regpan.test(panVal)){
   //alert();
}else{ $('#panno').val("");
	alert("Invalid Pan number");$('#panno').focus();
	 return false;
	 
	
 }}
	});$('#mobile').blur(function(){ //alert("Hi");
	var mobile = $('#mobile').val();
	//var panLength = $('#panno').length();alert(panVal);
	
var regpan = /^([0-9]){10}?$/;
if(mobile){
if(regpan.test(mobile)){
   //alert();
}else{ $('#mobile').val("");
	alert("Invalid Mobile number");$('#mobile').focus();
	 return false;
	 
	
 }}
	});
 
  $('#gstno').blur(function(){ 
	var gstno = $('#gstno').val();//alert(gstno);
	//var gstnoLength = $('#gstno').length();alert(gstnoLength);
	 var pan = gstno.slice(2, 12);//alert(pan);//55ABHGY4582S5E5
	 $('#panno').val(pan);
var regpan = /^([0-9]){2}([a-zA-Z]){5}([0-9]){4}([a-zA-Z]){1}([0-9]){1}([a-zA-Z]){1}([0-9]){1}?$/;
if(gstno){
if(regpan.test(gstno)){
   //alert();
}else{
	  $('#gstno').val(""); 
	 alert("Invalid GST number");$('#gstno').focus();
	return false;
	 
	
	}
}
});
	$('#cinno').blur(function(){ 
	var cinno = $('#cinno').val();	//alert(cinno);
	//var cinnoLength = $('#cinno').length();//alert(cinnoLength);
	
var regpan = /^([a-zA-Z]){1}([0-9]){5}([a-zA-Z]){2}([0-9]){4}([a-zA-Z]){3}([0-9]){6}?$/;
if(cinno){
if(regpan.test(cinno)){
   //alert();
}else{
	  $('#cinno').val("");
	 alert("Invalid CIN number");$('#cinno').focus();
	 return false;
	 
	
}}});
$('#tanno').blur(function(){ 
	var tanno = $('#tanno').val();//alert(gstno);
	//var tannoLength = $('#tanno').length();//alert(cinnoLength);
if(tanno){	
var regpan = /^([a-zA-Z]){5}([0-9]){4}([a-zA-Z]){1}?$/;
if(regpan.test(tanno)){
   //alert();
}else{
	  $('#tanno').val("");
	 alert("Invalid TAN number");('#tanno').focus();
	 return false;
}}
	});
	/*  sir asked to keep pending
	$('#lpin').blur(function(){ 
	var lpin = $('#lpin').val();//alert(gstno);
	//var tannoLength = $('#tanno').length();//alert(cinnoLength);
if(lpin){	
var regpan = /^([a-zA-Z]){5}([0-9]){4}([a-zA-Z]){1}?$/;
if(regpan.test(lpin)){
   //alert();
}else{
	  $('#lpin').val("");
	 alert("Invalid LPIN number");('#lpin').focus();
	 return false;
}}
	});*/
	$('#linno').blur(function(){ 
	var linno = $('#linno').val();//alert(gstno);
	//var tannoLength = $('#tanno').length();//alert(cinnoLength);
	if(linno){
	if($.isNumeric($("#linno").val())){
	
	}else{  $('#linno').val("");  alert ("Invalid LABOUR IDENTIFICATION NUMBER");return false;}}
	});
	$('#esicno').blur(function(){ 
	var esicno = $('#esicno').val();//alert(gstno);
	//var tannoLength = $('#tanno').length();//alert(cinnoLength);
	if(esicno){
	if($.isNumeric($("#esicno").val())){
	
	}else{  $('#esicno').val(""); alert ("Invalid EMPLOYEE STATE INSURANCE");return false;}}
	});
	
	$('#pfno').blur(function(){ 
	var pfno = $('#pfno').val();//alert(gstno);
	//var tannoLength = $('#tanno').length();//alert(cinnoLength);
	if(pfno){	
var regpan = /^([a-zA-Z]){5}([0-9]){10}?$/;
if(regpan.test(pfno)){
   //alert();
}else{
	  $('#pfno').val("");
	 alert("Invalid EPF number");('#pfno').focus();
	 return false;
}}
	
	});
	
	$('#aadharid').blur(function(){ 
	var aadharid = $('#aadharid').val();//alert(aadharid);
	var aadharidLength =  $("#aadharid").val().length;
	//var aadharidLength = $('#aadharid').length();
	//alert(aadharidLength);
	if(aadharid){
	if(aadharidLength=='0'){ return false;}
	if(aadharidLength=='12'){
	if($.isNumeric($("#aadharid").val())){//alert(aadharid);
		
	}else{
		$('#aadharid').val(""); 
		alert("Please enter only numbers");	('#aadharid').focus();
		return false; 
	}}else{ $('#aadharid').val(""); 
		alert("Invalid aadhar number");	('#aadharid').focus();
	return false; }}
	});
 

 
 $('#expencelevelsubmit').click(function(){
	 var cid =  $('#cidselect').val();//alert(cid);
	 var bid =  $('#bid').val();//alert(bid);
	 var elevel =  $('#elevel').val();//alert(bid);
	 var amount =  $('#amount').val();//alert(bid);
	 if(cid=='0'){ alert("Please Select company"); return false;}
	 if(bid==''){ alert("Please Select Branch"); return false;}
	 if(elevel==''){ alert("Please Select expense level"); return false;}
	 if(amount==''){ alert("Please enter amount"); return false;}
 });
 $('#submitaskques').click(function(){ // alert("Hi");

 var questioninfo = $("#questioninfoWidgIframe").contents().find("body").text();
 var ansinfo = $("#ansinfoWidgIframe").contents().find("body").text();
 var qlen = questioninfo.length;
 var alen = ansinfo.length;
 var qflag =  $('#qflag').val();//alert(qlen);
 
 var qflag1 =  $('#qflag1').val();//alert(qflag1);
 if(qflag1==1){
 if((qlen<=0)||(qlen==10)){  
 alert("Please add clause information"); return false; 
 }
 }
// if(qflag=="undefined"){ alert("Hi");alert("Please add clause information"); return false;}
  var question =  $('#question').val();//alert(questioninfo); return false;
   var ans1 =  $('#ans1').val();//alert(ans1);
   var qflag =  $('#qflag').val();//alert(ans1);
  var ans2 =  $('#ans2').val();//alert(line_id);
  var ans3 =  $('#ans3').val();//alert(line_id);
  var ans4 =  $('#ans4').val();//alert(line_id);
  var cans =  $('#cans').val();//alert(cans);
  var ansinfo =  $('#ansinfo').val();//alert(ansinfo);
  var ansinfo1 =  $('#ansinfo').html();//alert(ansinfo1);
  var chkval =  $('#chkval').val();//alert(question);
  //alert("dfdHi");
  if(question!=''){ //alert("dfdHi");
	 if((ans1 == '')&&(cans=='ans1')){
			alert("Option A is Empty");
			return false;
		 } if((ans2 == '')&&(cans=='ans2')){
			alert("Option B is Empty");
			return false;
		 } if((ans3 == '')&&(cans=='ans3')){
			alert("Option C is Empty");
			return false;
		 } if((ans4 == '')&&(cans=='ans4')){
			alert("Option D is Empty");
			return false;
		 }
		 if(cans==''){ 
		 if(ans1==''){ alert("Please fill option");
			return false; }
		 alert("Please Select Answer");
			return false; } 
		/* if(cans!=''){
			 if(ansinfo==''){
				 alert("Please submit clause information");
			return false;
			 }
		 }*/
		 if((alen<=0)||(alen==10)){  
 alert("Please add answer clause information"); return false; 
 }
		 
  }
  //if(!$("#chkval").is(":checked")){ alert("Please accept");return false;}
});
});
		  </script>
  <style>	.navi {
	width: 500px;
	margin: 5px;
	padding:2px 5px;
	border:1px solid #eee;
	}

	.show {
	color: blue;
	margin: 5px 0;
	padding: 3px 5px;
	cursor: pointer;
	font: 15px/19px Arial,Helvetica,sans-serif;
	}
	.show a {
	text-decoration: none;
	}
	.show:hover {
	text-decoration: underline;
	}


	ul.setPaginate li.setPage{
	padding:15px 10px;
	font-size:14px;
	}

	ul.setPaginate{
	margin:0px;
	padding:0px;
	height:100%;
	overflow:hidden;
	font:12px 'Tahoma';
	list-style-type:none;	
	}  

	ul.setPaginate li.dot{padding: 3px 0;}

	ul.setPaginate li{
	float:left;
	margin:0px;
	padding:0px;
	margin-left:5px;
	}



	ul.setPaginate li a
	{
	background: none repeat scroll 0 0 #ffffff;
	border: 1px solid #cccccc;
	color: #999999;
	display: inline-block;
	font: 15px/25px Arial,Helvetica,sans-serif;
	margin: 5px 3px 0 0;
	padding: 0 5px;
	text-align: center;
	text-decoration: none;
	}	

	ul.setPaginate li a:hover,
	ul.setPaginate li a.current_page
	{
	background: none repeat scroll 0 0 #0d92e1;
	border: 1px solid #000000;
	color: #ffffff;
	text-decoration: none;
	}

	ul.setPaginate li a{
	color:black;
	display:block;
	text-decoration:none;
	padding:5px 8px;
	text-decoration: none;
	}
</style>
  </style>